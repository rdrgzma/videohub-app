<?php

use App\Http\Controllers\Auth\CustomAuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\VideoController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

// Página inicial
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/plans', [HomeController::class, 'plans'])->name('plans');

// Autenticação customizada
Route::middleware('guest')->group(function () {
    Route::get('/login', [CustomAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [CustomAuthController::class, 'login']);
    Route::get('/register', [CustomAuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [CustomAuthController::class, 'register']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [CustomAuthController::class, 'logout'])->name('logout');
});

// Vídeos (middleware aplicado na rota, não no controller)
Route::middleware('auth')->group(function () {
    Route::get('/videos/{video:slug}', [VideoController::class, 'watch'])->name('videos.watch');
    Route::post('/videos/{video}/progress', [VideoController::class, 'updateProgress'])->name('videos.progress');
    Route::post('/videos/{video}/comments', [VideoController::class, 'addComment'])->name('videos.comments.store');
    Route::delete('/videos/{video}/comments/{comment}', [VideoController::class, 'deleteComment'])->name('videos.comments.destroy');
});

// Assinaturas com PagSeguro integrado (middleware aplicado na rota)
Route::middleware('auth')->group(function () {
    // Checkout integrado
    Route::get('/checkout/{plan:slug}', [SubscriptionController::class, 'checkout'])->name('subscription.checkout');

    // Processamento de pagamentos
    Route::post('/checkout/{plan:slug}/credit-card', [SubscriptionController::class, 'processCreditCard'])->name('subscription.process.credit-card');
    Route::post('/checkout/{plan:slug}/pix', [SubscriptionController::class, 'processPix'])->name('subscription.process.pix');

    // Páginas de resultado
    Route::get('/subscription/{subscription}/pix-payment', [SubscriptionController::class, 'pixPayment'])->name('subscription.pix-payment');
    Route::get('/subscription/{subscription}/success', [SubscriptionController::class, 'success'])->name('subscription.success');
    Route::post('/subscription/{subscription}/confirm-pix', [SubscriptionController::class, 'confirmPix'])->name('subscription.confirm-pix');

    // Rotas antigas para compatibilidade (podem ser removidas posteriormente)
    Route::post('/checkout/{plan:slug}', [SubscriptionController::class, 'process'])->name('subscription.process');
});

// Perfil do usuário (middleware aplicado na rota)
Route::middleware('auth')->prefix('profile')->name('profile.')->group(function () {
    Route::get('/', [ProfileController::class, 'index'])->name('index');
    Route::get('/edit', [ProfileController::class, 'edit'])->name('edit');
    Route::patch('/update', [ProfileController::class, 'update'])->name('update');
    Route::patch('/password', [ProfileController::class, 'updatePassword'])->name('password');
    Route::delete('/delete', [ProfileController::class, 'destroy'])->name('destroy');
});

// Rotas do PagSeguro (mantidas para compatibilidade e testes)
Route::group(['prefix' => 'pagamento'], function () {
    // Rota para exibir o formulário de cartão de crédito (standalone)
    Route::get('/cartao', [PaymentController::class, 'showCreditCardForm'])->name('payment.credit_card.form');

    // Rota para processar o pagamento com cartão (chamada via AJAX)
    Route::post('/cartao/processar', [PaymentController::class, 'processCreditCard'])->name('payment.credit_card.process');

    // Rota para exibir a página de pagamento PIX (standalone)
    Route::get('/pix', [PaymentController::class, 'showPixPage'])->name('payment.pix.show');

    // Rota de API para buscar as parcelas dinamicamente
    Route::get('/parcelas', [PaymentController::class, 'getInstallments'])->name('api.installments');
});

// Rota para notificações (webhook) do PagSeguro
Route::post('/webhooks/pagseguro', [WebhookController::class, 'handle'])->name('webhooks.pagseguro');

// Rotas adicionais para APIs (se necessário)
Route::prefix('api')->name('api.')->group(function () {
    Route::get('/installments', [PaymentController::class, 'getInstallments'])->name('installments');

    // Rota para verificar status de pagamento via AJAX
    Route::middleware('auth')->get('/subscription/{subscription}/status', function ($subscription) {
        $subscription = \App\Models\Subscription::findOrFail($subscription);

        // Verificar se o usuário tem permissão
        if (!auth()->check() || $subscription->user_id !== auth()->id()) {
            abort(403);
        }

        return response()->json([
            'status' => $subscription->status,
            'is_active' => $subscription->isActive(),
            'expires_at' => $subscription->expires_at?->toISOString(),
        ]);
    })->name('subscription.status');
});

// Redirect para manter compatibilidade com links antigos
Route::redirect('/plans/{plan}/checkout', '/checkout/{plan}');
Route::redirect('/subscription/checkout/{plan}', '/checkout/{plan}');
