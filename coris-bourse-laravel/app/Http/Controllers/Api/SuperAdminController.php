<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Models\AdminPermissionGrant;
use App\Models\Setting;
use App\Models\SettingHistory;
use App\Models\User;
use App\Services\AuditService;
use App\Services\AuthService;
use App\Support\Crypto;
use App\Support\Totp;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Throwable;

/**
 * Opérations réservées au SUPER_ADMIN. Toutes les routes qui utilisent ce
 * contrôleur exigent le rôle super_admin et une élévation TOTP récente.
 */
class SuperAdminController
{
    /**
     * Réglages modifiables et bornes historiques.
     *
     * @var array<string, array{0: 'integer'|'decimal', 1: int|float, 2: int|float}>
     */
    private const SETTINGS = [
        'activation_deposit_xof' => ['integer', 10000, 10000000],
        'withdrawal_deposit_cumulative_xof' => ['integer', 0, 100000000],
        'withdrawal_wait_days' => ['integer', 0, 3650],
        'deposit_min_xof' => ['integer', 1, 10000000],
        'deposit_max_xof' => ['integer', 1, 100000000],
        'withdrawal_min_xof' => ['integer', 1, 100000000],
        'trading_fee_bps' => ['integer', 0, 10000],
        'xof_xaf_rate' => ['decimal', 0.000001, 1000000],
    ];

    public function __construct(
        private readonly AuditService $audit,
        private readonly AuthService $auth,
    ) {}

    public function updateSetting(Request $request): JsonResponse
    {
        $data = $request->validate([
            'setting_key' => ['required', 'string', 'max:100'],
            'setting_value' => ['required'],
            'reason' => ['required', 'string', 'min:8', 'max:1000'],
        ]);

        $key = (string) $data['setting_key'];
        $reason = trim((string) $data['reason']);

        if (! isset(self::SETTINGS[$key])) {
            return $this->error('invalid_setting', 'Seuls les réglages autorisés peuvent être modifiés ici.', 422);
        }

        [$type, $minimum, $maximum] = self::SETTINGS[$key];
        $rawValue = is_string($data['setting_value']) || is_int($data['setting_value']) || is_float($data['setting_value'])
            ? trim((string) $data['setting_value'])
            : '';

        if ($type === 'integer') {
            if (preg_match('/^[0-9]{1,12}$/', $rawValue) !== 1) {
                return $this->error('setting_out_of_range', 'La valeur doit être un entier dans la plage autorisée.', 422);
            }

            $value = (string) (int) $rawValue;
            $numeric = (int) $value;

            if ($numeric < $minimum || $numeric > $maximum) {
                return $this->error('setting_out_of_range', 'La valeur est hors de la plage autorisée.', 422);
            }
        } else {
            if (preg_match('/^[0-9]{1,7}(?:\.[0-9]{1,6})?$/', $rawValue) !== 1) {
                return $this->error('setting_out_of_range', 'La valeur décimale est invalide.', 422);
            }

            $numeric = (float) $rawValue;

            if ($numeric < $minimum || $numeric > $maximum) {
                return $this->error('setting_out_of_range', 'La valeur décimale est hors limites.', 422);
            }

            $value = number_format($numeric, 6, '.', '');
        }

        try {
            DB::transaction(function () use ($request, $key, $type, $value, $reason) {
                $setting = Setting::query()->whereKey($key)->lockForUpdate()->first();

                if (! $setting || $setting->value_type !== $type) {
                    throw new \DomainException('setting_not_found');
                }

                if ($key === 'deposit_min_xof' || $key === 'deposit_max_xof') {
                    $otherKey = $key === 'deposit_min_xof' ? 'deposit_max_xof' : 'deposit_min_xof';
                    $other = (int) Setting::query()->whereKey($otherKey)->value('setting_value');
                    $min = $key === 'deposit_min_xof' ? (int) $value : $other;
                    $max = $key === 'deposit_max_xof' ? (int) $value : $other;

                    if ($min > $max) {
                        throw new \DomainException('inconsistent_deposit_limits');
                    }
                }

                $oldValue = (string) $setting->setting_value;

                $setting->forceFill([
                    'setting_value' => $value,
                    'updated_by' => $request->user()->id,
                    'updated_at' => now(),
                ])->save();

                SettingHistory::query()->create([
                    'setting_key' => $key,
                    'old_value' => $oldValue,
                    'new_value' => $value,
                    'changed_by' => $request->user()->id,
                    'reason' => $reason,
                    'changed_at' => now(),
                ]);

                $this->audit->record(
                    'settings.updated',
                    'setting',
                    $key,
                    ['value' => $oldValue],
                    ['value' => $value, 'reason' => $reason],
                    $request->user()->id,
                    $request->user()->role?->value,
                );
            });
        } catch (\DomainException $error) {
            if ($error->getMessage() === 'inconsistent_deposit_limits') {
                return $this->error('inconsistent_deposit_limits', 'Le minimum de dépôt ne peut pas dépasser le maximum.', 422);
            }

            return $this->error('setting_not_found', 'Le réglage n’existe pas ou son type est incompatible.', 404);
        } catch (Throwable $error) {
            report($error);

            return $this->error('settings_update_failed', 'Le réglage n’a pas pu être modifié.', 503);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Réglage enregistré, historisé et journalisé.',
        ]);
    }

    public function staff(Request $request): JsonResponse
    {
        $action = (string) $request->input('action', '');

        if ($action === 'create') {
            return $this->createStaff($request);
        }

        $data = $request->validate([
            'action' => ['required', 'string', 'in:update,update_role,suspend,activate'],
            'user_id' => ['required', 'integer', 'min:1'],
            'role' => ['nullable', 'string', 'in:admin,back_office'],
            'full_name' => ['nullable', 'string', 'min:3', 'max:160'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $reason = trim((string) ($data['reason'] ?? ''));

        try {
            $result = DB::transaction(function () use ($request, $data, $reason) {
                $target = User::query()
                    ->whereKey((int) $data['user_id'])
                    ->whereIn('role', [Role::BackOffice->value, Role::Admin->value])
                    ->lockForUpdate()
                    ->first();

                if (! $target) {
                    throw new \DomainException('staff_not_found');
                }

                $beforeRole = $target->role?->value;
                $beforeStatus = $target->status?->value;
                $afterRole = $beforeRole;
                $afterStatus = $beforeStatus;

                if ($data['action'] === 'suspend') {
                    $target->forceFill(['status' => 'suspended'])->save();
                    $this->auth->revokeAllSessions($target->id);
                    $afterStatus = 'suspended';
                } elseif ($data['action'] === 'activate') {
                    $target->forceFill(['status' => 'active'])->save();
                    $afterStatus = 'active';
                } else {
                    $newRole = $data['role'] ?? $beforeRole;

                    if (! in_array($newRole, [Role::Admin->value, Role::BackOffice->value], true)) {
                        throw new \DomainException('invalid_staff_role');
                    }

                    $name = trim((string) ($data['full_name'] ?? $target->full_name));

                    if (mb_strlen($name) < 3 || mb_strlen($name) > 160) {
                        throw new \DomainException('invalid_staff_name');
                    }

                    $target->forceFill([
                        'full_name' => $name,
                        'role' => $newRole,
                    ])->save();

                    if ($newRole !== $beforeRole) {
                        $this->auth->revokeAllSessions($target->id);
                    }

                    $afterRole = $newRole;
                }

                $this->audit->record(
                    'staff.admin_'.$data['action'],
                    'user',
                    $target->id,
                    ['role' => $beforeRole, 'status' => $beforeStatus],
                    ['role' => $afterRole, 'status' => $afterStatus, 'reason' => $reason !== '' ? $reason : null],
                    $request->user()->id,
                    $request->user()->role?->value,
                );

                return $data['action'];
            });
        } catch (\DomainException $error) {
            return match ($error->getMessage()) {
                'staff_not_found' => $this->error('staff_not_found', 'Ce compte administrateur n’existe pas ou ne peut pas être géré ici.', 404),
                'invalid_staff_role' => $this->error('invalid_staff_role', 'Un compte géré ici ne peut jamais recevoir le rôle super_admin.', 422),
                'invalid_staff_name' => $this->error('invalid_staff_name', 'Le nom doit contenir entre 3 et 160 caractères.', 422),
                default => $this->error('invalid_staff_action', 'Action de gestion du personnel invalide.', 422),
            };
        } catch (Throwable $error) {
            report($error);

            return $this->error('staff_update_failed', 'La modification du compte a échoué.', 503);
        }

        $message = match ($result) {
            'suspend' => 'Compte suspendu et sessions révoquées.',
            'activate' => 'Compte réactivé.',
            default => 'Compte administrateur modifié.',
        };

        return response()->json(['ok' => true, 'message' => $message]);
    }

    public function permissions(Request $request): JsonResponse
    {
        $data = $request->validate([
            'admin_user_id' => ['required', 'integer', 'min:1'],
            'permission_code' => ['required', 'string', 'in:admin.financial.deposit,admin.financial.withdrawal'],
            'max_amount_xof' => ['required', 'integer', 'min:1', 'max:100000000'],
            'enabled' => ['required', 'boolean'],
            'expires_at' => ['nullable', 'date'],
            'reason' => ['required', 'string', 'min:8', 'max:1000'],
        ]);

        $expiresAt = null;

        if (! empty($data['expires_at'])) {
            $expiresAt = Carbon::parse($data['expires_at']);

            if ($expiresAt->isPast()) {
                return $this->error('invalid_expiry', 'La date d’expiration doit être une date future valide.', 422);
            }

            $expiresAt = $expiresAt->utc();
        }

        try {
            DB::transaction(function () use ($request, $data, $expiresAt) {
                $target = User::query()
                    ->whereKey((int) $data['admin_user_id'])
                    ->lockForUpdate()
                    ->first();

                if (! $target || $target->role !== Role::Admin) {
                    throw new \DomainException('admin_target_required');
                }

                AdminPermissionGrant::query()->updateOrCreate(
                    [
                        'admin_user_id' => $target->id,
                        'permission_code' => $data['permission_code'],
                    ],
                    [
                        'max_amount_xof' => (int) $data['max_amount_xof'],
                        'enabled' => (bool) $data['enabled'],
                        'expires_at' => $expiresAt,
                        'granted_by' => $request->user()->id,
                    ],
                );

                $this->audit->record(
                    'rbac.admin_permission.updated',
                    'user',
                    $target->id,
                    null,
                    [
                        'permission' => $data['permission_code'],
                        'max_amount_xof' => (int) $data['max_amount_xof'],
                        'enabled' => (bool) $data['enabled'],
                        'expires_at' => $expiresAt?->format('Y-m-d H:i:s'),
                        'reason' => trim((string) $data['reason']),
                    ],
                    $request->user()->id,
                    $request->user()->role?->value,
                );
            });
        } catch (\DomainException) {
            return $this->error('admin_target_required', 'Les permissions déléguées ne peuvent être attribuées qu’à un compte ADMIN.', 422);
        } catch (Throwable $error) {
            report($error);

            return $this->error('permission_update_failed', 'La permission n’a pas pu être enregistrée.', 503);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Permission enregistrée avec son plafond et son échéance éventuelle.',
        ]);
    }

    private function createStaff(Request $request): JsonResponse
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'min:3', 'max:160'],
            'email' => ['required', 'email:rfc', 'max:254'],
            'username' => ['required', 'string', 'regex:/^[a-z0-9][a-z0-9._-]{2,59}$/'],
            'country_code' => ['required', 'string', 'regex:/^[A-Za-z]{2}$/'],
            'role' => ['required', 'string', 'in:admin,back_office'],
        ]);

        $email = strtolower(trim($data['email']));
        $username = strtolower(trim($data['username']));
        $temporaryPassword = rtrim(strtr(base64_encode(random_bytes(30)), '+/', 'AZ'), '=').'7!';
        $totpSecret = Totp::generateSecret();

        try {
            $staff = DB::transaction(function () use ($request, $data, $email, $username, $temporaryPassword, $totpSecret) {
                $user = User::query()->create([
                    'full_name' => trim($data['full_name']),
                    'email' => $email,
                    'username' => $username,
                    'country_code' => strtoupper($data['country_code']),
                    'preferred_language' => 'fr',
                    'password' => Hash::make($temporaryPassword),
                    'role' => $data['role'],
                    'status' => 'active',
                    'totp_secret_ciphertext' => Crypto::encrypt($totpSecret),
                    'totp_enabled' => true,
                    'totp_confirmed_at' => now(),
                    'contact_verified_at' => now(),
                ]);

                $this->audit->record(
                    'staff.admin_created',
                    'user',
                    $user->id,
                    null,
                    ['username' => $username, 'role' => $data['role'], 'totp_enabled' => true],
                    $request->user()->id,
                    $request->user()->role?->value,
                );

                return $user;
            });
        } catch (QueryException $error) {
            return $this->error('staff_creation_failed', 'Le compte n’a pas été créé. Vérifie que l’e-mail et l’identifiant sont disponibles.', 409);
        } catch (Throwable $error) {
            report($error);

            return $this->error('staff_creation_failed', 'Le compte n’a pas pu être créé.', 503);
        }

        return response()->json([
            'ok' => true,
            'staff' => ['id' => $staff->id, 'username' => $staff->username],
            'initial_password' => $temporaryPassword,
            'totp_secret' => $totpSecret,
            'totp_uri' => Totp::provisioningUri($totpSecret, $staff->email),
            'message' => 'Ces identifiants sont affichés une seule fois. Transmets-les séparément par un canal privé.',
        ], 201);
    }

    private function error(string $code, string $message, int $status): JsonResponse
    {
        return response()->json(['error' => $code, 'message' => $message], $status);
    }
}
