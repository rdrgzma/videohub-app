<?php
// ARQUIVO: app/Services/PagSeguroService.php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\Response;

class PagSeguroService
{
    protected string $baseUrl;
    protected string $token;

    public function __construct()
    {
        $this->baseUrl = config('pagseguro.url');
        $this->token = config('pagseguro.token');
    }

    private function buildRequest(): \Illuminate\Http\Client\PendingRequest
    {
        return Http::withToken($this->token)
            ->withHeaders(['Content-Type' => 'application/json']);
    }

    /**
     * Lógica do arquivo: auth.php
     */
    public function getPublicKey(): ?string
    {
        $response = $this->buildRequest()->post($this->baseUrl . '/public-keys', ['type' => 'card']);
        return $response->successful() ? $response->json('public_key') : null;
    }

    /**
     * Lógica do arquivo: parcelas.php
     */
    public function calculateInstallments(int $totalInCents): ?array
    {
        $response = $this->buildRequest()->get($this->baseUrl . '/charges/fees/calculate', [
            'payment_methods' => 'CREDIT_CARD',
            'value' => $totalInCents,
            'max_installments' => 12,
            'max_installments_no_interest' => 2, // Exemplo: até 2x sem juros
        ]);
        return $response->successful() ? $response->json('payment_methods.credit_card.mastercard.installment_plans') : null;
    }

    /**
     * Lógica do arquivo: processa.php
     */
    public function processCreditCardPayment(array $data): Response
    {
        return $this->buildRequest()->post($this->baseUrl . '/orders', $data);
    }

    /**
     * Lógica do arquivo: pix.php
     */
    public function createPixPayment(array $data): Response
    {
        return $this->buildRequest()->post($this->baseUrl . '/orders', $data);
    }
}
