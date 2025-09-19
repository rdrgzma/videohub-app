<?php
// ARQUIVO: app/Http/Controllers/PaymentController.php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\PagSeguroService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    protected PagSeguroService $pagSeguroService;

    public function __construct(PagSeguroService $pagSeguroService)
    {
        $this->pagSeguroService = $pagSeguroService;
    }

    public function showCreditCardForm()
    {
        $publicKey = $this->pagSeguroService->getPublicKey();
        if (!$publicKey) {
            abort(503, 'Serviço de pagamento indisponível. Tente novamente mais tarde.');
        }

        return view('payments.credit-card', [
            'publicKey' => $publicKey,
            'total_pagar_centavos' => 1000,
            'parcelas' =>1,
        ]);
    }

    public function getInstallments(Request $request)
    {
        $total = $request->input('total', 1000);
        $installments = $this->pagSeguroService->calculateInstallments((int)$total);

        if (is_null($installments)) {
            return response()->json(['error' => 'Não foi possível calcular as parcelas.'], 500);
        }

        return view('payments.partials.installments', ['installments' => 1]);
    }

    public function processCreditCard(Request $request)
    {
        $validated = $request->validate([
            'encrypted' => 'required|string',
            'cardName' => 'required|string',
            'cardNemail' => 'required|email',
            'cardNparcelas' => 'required|integer',
            'cardNcpf' => 'required|string',
        ]);

        $referenceId = 'cc-' . uniqid();
        $totalPagar = 1000;

        $paymentData = [
            'reference_id' => $referenceId,
            'customer' => [
                'name' => $validated['cardName'],
                'email' => $validated['cardNemail'],
                'tax_id' => preg_replace('/\D/', '', $validated['cardNcpf']),
            ],
            'items' => [['name' => 'Produto Exemplo', 'quantity' => 1, 'unit_amount' => $totalPagar]],
            'charges' => [[
                'reference_id' => $referenceId,
                'description' => 'Pagamento do pedido ' . $referenceId,
                'amount' => ['value' => $totalPagar, 'currency' => 'BRL'],
                'payment_method' => [
                    'type' => 'CREDIT_CARD',
                    'installments' => 1,
                    'capture' => true,
                    'soft_descriptor' => "VIDEOHUB",
                    'card' => ['encrypted' => $validated['encrypted']]
                ]
            ]],
            'notification_urls' => [route('webhooks.pagseguro')]
        ];

        Transaction::create([
            'reference_id' => $referenceId,
            'payment_method' => 'credit_card',
            'status' => 'processing',
            'amount' => $totalPagar,
            'customer_data' => json_encode($paymentData['customer'])
        ]);

        $response = $this->pagSeguroService->processCreditCardPayment($paymentData);

        $transaction = Transaction::where('reference_id', $referenceId)->first();
        $transaction->api_response = $response->body();
        $transaction->pagseguro_order_id = $response->json('id');
        $transaction->save();

        return $response->json();
    }

    public function showPixPage()
    {
        $totalPagar = 10000;
        $referenceId = "pix-" . uniqid();

        $pixData = [
            "reference_id" => $referenceId,
            "customer" => ["name" => "Cliente Teste PIX", "email" => "cliente@teste.com", "tax_id" => "12345678909"],
            "items" => [["name" => "Produto PIX", "quantity" => 1, "unit_amount" => $totalPagar]],
            "qr_codes" => [["amount" => ["value" => $totalPagar]]],
            "notification_urls" => [route('webhooks.pagseguro')]
        ];

        $response = $this->pagSeguroService->createPixPayment($pixData);

        if (!$response->successful()) {
            Log::error('Erro ao gerar PIX PagSeguro: ' . $response->body());
            abort(503, "Erro ao gerar o PIX.");
        }

        Transaction::create([
            'reference_id' => $referenceId,
            'pagseguro_order_id' => $response->json('id'),
            'payment_method' => 'pix',
            'amount' => $totalPagar,
            'customer_data' => json_encode($pixData['customer']),
            'api_response' => $response->body(),
        ]);

        return view('payments.pix', [
            'dadosEnviados' => $pixData,
            'retornoApi' => $response->json()
        ]);
    }
}
