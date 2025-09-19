<?php
// ARQUIVO: app/Jobs/ProcessPagSeguroWebhook.php

namespace App\Jobs;

use App\Models\Transaction;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessPagSeguroWebhook implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public array $payload;

    public function __construct(array $payload)
    {
        $this->payload = $payload;
    }

    public function handle(): void
    {
        Log::info('Processando webhook PagSeguro', $this->payload);

        $orderId = $this->payload['id'] ?? null;
        $status = $this->payload['charges'][0]['status'] ?? null;

        if (!$orderId || !$status) {
            Log::warning('Webhook PagSeguro recebido sem order_id ou status.', $this->payload);
            return;
        }

        $transaction = Transaction::where('pagseguro_order_id', $orderId)->first();

        if ($transaction) {
            $transaction->status = strtolower($status); // PAID, DECLINED, etc.
            $transaction->save();
            Log::info("Transação {$transaction->reference_id} atualizada para {$transaction->status}.");

            // AQUI: Você pode disparar eventos para sua lógica de negócio.
            // Ex: event(new PaymentApproved($transaction));
        } else {
            Log::warning("Transação com pagseguro_order_id {$orderId} não encontrada.", $this->payload);
        }
    }
}
