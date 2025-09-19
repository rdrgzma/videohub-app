<?php
namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Models\ActivityLog;
use App\Services\PagSeguroService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;

class SubscriptionController extends Controller
{
    protected PagSeguroService $pagSeguroService;

    public function __construct(PagSeguroService $pagSeguroService)
    {
        $this->pagSeguroService = $pagSeguroService;
    }

    public function checkout(Plan $plan)
    {
        // Verificar se usuário está logado
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        // Verificar se usuário já tem plano ativo
        if (Auth::user()->hasActivePlan()) {
            return redirect()->route('profile.index')
                ->with('info', 'Você já possui um plano ativo.');
        }

        // Obter chave pública do PagSeguro
        $publicKey = $this->pagSeguroService->getPublicKey();
        if (!$publicKey) {
            return back()->with('error', 'Serviço de pagamento indisponível. Tente novamente mais tarde.');
        }

        return view('subscriptions.checkout', compact('plan', 'publicKey'));
    }

    public function processCreditCard(Request $request, Plan $plan)
    {
        try {
            if (!Auth::check()) {
                return response()->json(['error' => 'Usuário não autenticado'], 401);
            }

            $validated = $request->validate([
                'encrypted' => 'required|string',
                'cardName' => 'required|string|max:255',
                'cardNemail' => 'required|email|max:255',
                'cardNparcelas' => 'required|integer|min:1|max:12',
                'cardNcpf' => 'required|string|min:11',
            ]);

            DB::beginTransaction();

            $referenceId = 'sub-cc-' . time() . '-' . uniqid();
            $totalPagar = (int)($plan->price * 100); // Converter para centavos

            $paymentData = [
                'reference_id' => $referenceId,
                'customer' => [
                    'name' => $validated['cardName'],
                    'email' => $validated['cardNemail'],
                    'tax_id' => preg_replace('/\D/', '', $validated['cardNcpf']),
                ],
                'items' => [[
                    'reference_id' => 'item-' . time(),
                    'name' => $plan->name . ' - VideoHub',
                    'quantity' => 1,
                    'unit_amount' => $totalPagar
                ]],
                'charges' => [[
                    'reference_id' => $referenceId,
                    'description' => "Assinatura {$plan->name} - VideoHub",
                    'amount' => ['value' => $totalPagar, 'currency' => 'BRL'],
                    'payment_method' => [
                        'type' => 'CREDIT_CARD',
                        'installments' => (int)$validated['cardNparcelas'],
                        'capture' => true,
                        'soft_descriptor' => "VIDEOHUB",
                        'card' => ['encrypted' => $validated['encrypted']]
                    ]
                ]],
                'notification_urls' => [route('webhooks.pagseguro')]
            ];

            // Criar transação no banco antes da chamada
            $transaction = Transaction::create([
                'reference_id' => $referenceId,
                'user_id' => Auth::id(),
                'payment_method' => 'credit_card',
                'status' => 'processing',
                'amount' => $totalPagar,
                'customer_data' => json_encode($paymentData['customer'])
            ]);

            // Processar pagamento no PagSeguro
            $response = $this->pagSeguroService->processCreditCardPayment($paymentData);
            $responseData = $response->json();

            // Atualizar transação com resposta
            $transaction->update([
                'api_response' => $response->body(),
                'pagseguro_order_id' => $responseData['id'] ?? null
            ]);

            if ($response->successful() && !isset($responseData['error_messages'])) {
                // Criar assinatura
                $subscription = Subscription::create([
                    'user_id' => Auth::id(),
                    'plan_id' => $plan->id,
                    'amount_paid' => $plan->price,
                    'payment_method' => 'credit_card',
                    'status' => 'active',
                    'starts_at' => now(),
                    'expires_at' => now()->addMonths($plan->duration_months),
                    'payment_reference' => $referenceId,
                    'payment_data' => [
                        'pagseguro_order_id' => $responseData['id'] ?? null,
                        'card_last_four' => substr(str_replace(' ', '', $request->get('card_number', '')), -4) ?: '****',
                        'card_brand' => $this->detectCardBrand($request->get('card_number', '')),
                        'installments' => $validated['cardNparcelas']
                    ],
                ]);

                // Ativar assinatura
                $subscription->activate();

                // Atualizar status da transação
                $transaction->update(['status' => 'approved']);

                // Log da atividade
                if (class_exists(ActivityLog::class)) {
                    ActivityLog::log(
                        'subscription_created',
                        "Assinatura criada com cartão de crédito para o plano: {$plan->name}",
                        Auth::user(),
                        [
                            'plan_id' => $plan->id,
                            'subscription_id' => $subscription->id,
                            'payment_method' => 'credit_card',
                            'amount' => $plan->price,
                            'pagseguro_order_id' => $responseData['id'] ?? null
                        ]
                    );
                }

                DB::commit();

                return response()->json([
                    'success' => true,
                    'id' => $responseData['id'] ?? $referenceId,
                    'message' => 'Pagamento aprovado com sucesso!',
                    'subscription_id' => $subscription->id,
                    'redirect_url' => route('subscription.success', $subscription)
                ]);
            }

            // Erro no pagamento
            $transaction->update(['status' => 'declined']);
            DB::rollBack();

            return response()->json([
                'error_messages' => $responseData['error_messages'] ?? [['description' => 'Falha no processamento do pagamento']]
            ], 400);

        } catch (Exception $e) {
            DB::rollBack();

            Log::error('Erro no processamento de cartão de crédito: ' . $e->getMessage(), [
                'user_id' => Auth::id() ?? null,
                'plan_id' => $plan->id ?? null,
                'exception' => $e->getTraceAsString(),
                'request_data' => $request->except(['encrypted', 'cardNcpf']) // Não logar dados sensíveis
            ]);

            return response()->json([
                'error_messages' => [['description' => 'Erro interno do servidor. Tente novamente.']]
            ], 500);
        }
    }

    public function processPix(Request $request, Plan $plan)
    {
        try {
            if (!Auth::check()) {
                return response()->json(['error' => 'Usuário não autenticado'], 401);
            }

            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email|max:255',
                'cpf' => 'required|string|min:11',
            ]);

            DB::beginTransaction();

            $referenceId = 'sub-pix-' . time() . '-' . uniqid();
            $totalPagar = (int)($plan->price * 100); // Converter para centavos

            $pixData = [
                'reference_id' => $referenceId,
                'customer' => [
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'tax_id' => preg_replace('/\D/', '', $validated['cpf']),
                ],
                'items' => [[
                    'reference_id' => 'item-pix-' . time(),
                    'name' => $plan->name . ' - VideoHub',
                    'quantity' => 1,
                    'unit_amount' => $totalPagar
                ]],
                'qr_codes' => [[
                    'amount' => ['value' => $totalPagar],
                    'expiration_date' => now()->addHours(24)->toISOString()
                ]],
                'notification_urls' => [route('webhooks.pagseguro')]
            ];

            // Criar transação
            $transaction = Transaction::create([
                'reference_id' => $referenceId,
                'user_id' => Auth::id(),
                'payment_method' => 'pix',
                'status' => 'processing',
                'amount' => $totalPagar,
                'customer_data' => json_encode($pixData['customer'])
            ]);

            $response = $this->pagSeguroService->createPixPayment($pixData);
            $responseData = $response->json();

            // Atualizar transação
            $transaction->update([
                'api_response' => $response->body(),
                'pagseguro_order_id' => $responseData['id'] ?? null
            ]);

            if ($response->successful() && isset($responseData['qr_codes'])) {
                // Criar assinatura pendente
                $subscription = Subscription::create([
                    'user_id' => Auth::id(),
                    'plan_id' => $plan->id,
                    'amount_paid' => $plan->price,
                    'payment_method' => 'pix',
                    'status' => 'pending',
                    'starts_at' => now(),
                    'expires_at' => now()->addMonths($plan->duration_months),
                    'payment_reference' => $referenceId,
                    'payment_data' => [
                        'pagseguro_order_id' => $responseData['id'] ?? null,
                        'qr_code_data' => $responseData['qr_codes'][0] ?? null
                    ],
                ]);

                $transaction->update(['status' => 'pending']);

                // Log da atividade
                if (class_exists(ActivityLog::class)) {
                    ActivityLog::log(
                        'subscription_pix_created',
                        "PIX criado para assinatura do plano: {$plan->name}",
                        Auth::user(),
                        [
                            'plan_id' => $plan->id,
                            'subscription_id' => $subscription->id,
                            'payment_method' => 'pix',
                            'amount' => $plan->price,
                            'pagseguro_order_id' => $responseData['id'] ?? null
                        ]
                    );
                }

                DB::commit();

                return response()->json([
                    'success' => true,
                    'subscription_id' => $subscription->id,
                    'qr_codes' => $responseData['qr_codes'] ?? [],
                    'redirect_url' => route('subscription.pix-payment', $subscription)
                ]);
            }

            $transaction->update(['status' => 'declined']);
            DB::rollBack();
            return response()->json(['error' => 'Erro ao gerar PIX'], 500);

        } catch (Exception $e) {
            DB::rollBack();

            Log::error('Erro no processamento PIX: ' . $e->getMessage(), [
                'user_id' => Auth::id() ?? null,
                'plan_id' => $plan->id ?? null,
                'exception' => $e->getTraceAsString()
            ]);

            return response()->json(['error' => 'Erro interno. Tente novamente.'], 500);
        }
    }

    public function pixPayment(Subscription $subscription)
    {
        if (!Auth::check() || $subscription->user_id !== Auth::id()) {
            abort(403);
        }

        if ($subscription->status !== 'pending') {
            return redirect()->route('profile.index')
                ->with('info', 'Esta assinatura já foi processada.');
        }

        $qrCodeData = $subscription->payment_data['qr_code_data'] ?? null;

        return view('subscriptions.pix-payment', compact('subscription', 'qrCodeData'));
    }

    public function success(Subscription $subscription)
    {
        if (!Auth::check() || $subscription->user_id !== Auth::id()) {
            abort(403);
        }

        return view('subscriptions.success', compact('subscription'));
    }

    public function confirmPix(Subscription $subscription)
    {
        if (!Auth::check() || $subscription->user_id !== Auth::id()) {
            abort(403);
        }

        if ($subscription->status !== 'pending') {
            return redirect()->route('profile.index')
                ->with('info', 'Esta assinatura já foi processada.');
        }

        try {
            DB::beginTransaction();

            // Ativar assinatura
            $subscription->activate();

            // Atualizar transação relacionada
            if ($subscription->payment_reference) {
                Transaction::where('reference_id', $subscription->payment_reference)
                    ->update(['status' => 'approved']);
            }

            // Log da atividade
            if (class_exists(ActivityLog::class)) {
                ActivityLog::log(
                    'pix_payment_confirmed',
                    "Pagamento PIX confirmado para assinatura #{$subscription->id}",
                    Auth::user(),
                    ['subscription_id' => $subscription->id]
                );
            }

            DB::commit();

            return redirect()->route('subscription.success', $subscription)
                ->with('success', 'Pagamento PIX confirmado com sucesso!');

        } catch (Exception $e) {
            DB::rollBack();

            Log::error('Erro ao confirmar PIX: ' . $e->getMessage());

            return back()->with('error', 'Erro ao confirmar pagamento. Tente novamente.');
        }
    }

    // Métodos do sistema antigo (manter para compatibilidade)
    public function process(Request $request, Plan $plan)
    {
        // Redirecionar para os novos métodos baseado no payment_method
        if ($request->payment_method === 'credit_card') {
            return $this->processCreditCard($request, $plan);
        } elseif ($request->payment_method === 'pix') {
            return $this->processPix($request, $plan);
        }

        return back()->with('error', 'Método de pagamento inválido.');
    }

    private function detectCardBrand(string $cardNumber): string
    {
        $number = preg_replace('/\D/', '', $cardNumber);

        if (preg_match('/^4/', $number)) {
            return 'Visa';
        } elseif (preg_match('/^5[1-5]/', $number)) {
            return 'Mastercard';
        } elseif (preg_match('/^3[47]/', $number)) {
            return 'American Express';
        }

        return 'Outros';
    }
}
