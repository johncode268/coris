<?php

namespace App\Console\Commands;

use App\Models\Order;
use Illuminate\Console\Command;

/**
 * Export CSV des ordres à transmettre (repli manuel du connecteur courtier).
 * Les colonnes sont stables et documentées dans docs/API.md.
 */
class OrdersExport extends Command
{
    protected $signature = 'coris:orders-export {--path= : Fichier de sortie (sinon stdout)} {--status=pending : Statut à exporter}';

    protected $description = 'Exporte les ordres à transmettre au courtier au format CSV.';

    public function handle(): int
    {
        $status = (string) $this->option('status');

        $orders = Order::query()
            ->with('instrument')
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->orderBy('id')
            ->get();

        $handle = fopen('php://temp', 'r+');

        if ($handle === false) {
            $this->error('Impossible de préparer le fichier CSV.');

            return self::FAILURE;
        }

        fputcsv($handle, [
            'order_reference', 'symbol', 'side', 'order_type', 'quantity',
            'limit_price_xof', 'reference_price_xof', 'estimated_fee_xof',
            'status', 'created_at',
        ]);

        foreach ($orders as $order) {
            fputcsv($handle, [
                $order->public_reference,
                strtoupper((string) $order->instrument?->symbol),
                $order->side?->value,
                $order->order_type?->value,
                (int) $order->quantity,
                $order->limit_price_xof === null ? '' : (int) $order->limit_price_xof,
                (int) $order->reference_price_xof,
                (int) $order->estimated_fee_xof,
                $order->status?->value,
                $order->created_at?->toIso8601String(),
            ]);
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        $path = trim((string) $this->option('path'));

        if ($path === '') {
            $this->line($csv);

            return self::SUCCESS;
        }

        $directory = dirname($path);

        if (! is_dir($directory) && ! @mkdir($directory, 0750, true) && ! is_dir($directory)) {
            $this->error('Le dossier de destination est introuvable.');

            return self::FAILURE;
        }

        if (file_put_contents($path, $csv) === false) {
            $this->error('Le fichier CSV n’a pas pu être écrit.');

            return self::FAILURE;
        }

        $this->info($orders->count().' ordre(s) exporté(s) vers '.$path);

        return self::SUCCESS;
    }
}
