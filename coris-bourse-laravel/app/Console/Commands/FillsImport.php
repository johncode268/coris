<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\OrderExecutionService;
use Illuminate\Console\Command;
use Throwable;

/**
 * Import CSV des exécutions constatées auprès du courtier.
 *
 * Idempotent par référence d'exécution : rejouer le même fichier ne crée pas
 * de doublon. Sans `--confirm`, le fichier est seulement lu et compté.
 */
class FillsImport extends Command
{
    protected $signature = 'coris:fills-import {--path= : Fichier CSV à importer} {--actor= : E-mail du personnel exécutant} {--confirm : Écrit réellement les exécutions}';

    protected $description = 'Importe les exécutions du courtier (CSV) via le service d’exécution.';

    public function handle(OrderExecutionService $executions): int
    {
        $path = trim((string) $this->option('path'));

        if ($path === '' || ! is_file($path)) {
            $this->error('Fichier CSV introuvable.');

            return self::FAILURE;
        }

        $handle = fopen($path, 'r');

        if ($handle === false) {
            $this->error('Le fichier CSV ne peut pas être lu.');

            return self::FAILURE;
        }

        $header = fgetcsv($handle);

        if ($header === false) {
            fclose($handle);
            $this->error('Le fichier CSV est vide.');

            return self::FAILURE;
        }

        $columns = array_map(fn ($value) => strtolower(trim((string) $value)), $header);
        $required = ['order_reference', 'fill_reference', 'quantity', 'price_xof', 'fee_xof', 'executed_at'];

        foreach ($required as $column) {
            if (! in_array($column, $columns, true)) {
                fclose($handle);
                $this->error('Colonne obligatoire manquante : '.$column);

                return self::FAILURE;
            }
        }

        $confirm = (bool) $this->option('confirm');
        $actor = $confirm ? $this->resolveActor((string) $this->option('actor')) : null;

        if ($confirm && $actor === null) {
            fclose($handle);
            $this->error('Aucun compte administrateur disponible pour signer l’import.');

            return self::FAILURE;
        }

        $rows = 0;
        $imported = 0;
        $duplicates = 0;
        $errors = 0;

        while (($line = fgetcsv($handle)) !== false) {
            if ($line === [null] || $line === []) {
                continue;
            }

            $rows++;
            $record = array_combine($columns, array_pad(array_slice($line, 0, count($columns)), count($columns), null));

            if ($record === false) {
                $errors++;
                $this->warn('Ligne '.$rows.' illisible.');

                continue;
            }

            if (! $confirm) {
                continue;
            }

            try {
                $result = $executions->record($actor, [
                    'order_reference' => (string) $record['order_reference'],
                    'fill_reference' => (string) $record['fill_reference'],
                    'quantity' => (int) $record['quantity'],
                    'price_xof' => (int) $record['price_xof'],
                    'fee_xof' => (int) $record['fee_xof'],
                    'executed_at' => (string) $record['executed_at'],
                ]);

                $result['duplicate'] ? $duplicates++ : $imported++;
            } catch (Throwable $error) {
                $errors++;
                $this->warn('Ligne '.$rows.' ('.$record['fill_reference'].') : '.$error->getMessage());
            }
        }

        fclose($handle);

        if (! $confirm) {
            $this->info($rows.' ligne(s) lue(s). Mode lecture seule : relancer avec --confirm pour écrire.');

            return $errors === 0 ? self::SUCCESS : self::FAILURE;
        }

        $this->info("Lignes : {$rows} · importées : {$imported} · doublons : {$duplicates} · erreurs : {$errors}");

        return $errors === 0 ? self::SUCCESS : self::FAILURE;
    }

    private function resolveActor(string $email): ?User
    {
        $email = strtolower(trim($email));

        if ($email !== '') {
            return User::query()
                ->where('email', $email)
                ->whereIn('role', ['admin', 'super_admin'])
                ->where('status', 'active')
                ->first();
        }

        return User::query()
            ->whereIn('role', ['super_admin', 'admin'])
            ->where('status', 'active')
            ->orderByRaw("CASE WHEN role = 'super_admin' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->first();
    }
}
