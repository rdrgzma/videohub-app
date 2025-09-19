@extends('layouts.app')

@section('title', 'Pagamento PIX - VideoHub')

@section('content')
    <div class="max-w-2xl mx-auto px-4 py-8">
        <div class="bg-white/5 backdrop-blur-sm rounded-2xl p-8 border border-white/10">
            <div class="text-center mb-8">
                <h1 class="text-3xl font-bold text-white mb-2">Pagamento PIX</h1>
                <p class="text-purple-200">Utilize o QR Code abaixo ou copie o código PIX</p>
            </div>

            <!-- Resumo do Plano -->
            <div class="bg-purple-600/20 rounded-lg p-6 mb-8 border border-purple-500/30">
                <h3 class="text-lg font-bold text-white mb-4">Resumo do Pedido</h3>
                <div class="flex items-center justify-between">
                    <div>
                        <h4 class="font-medium text-white">{{ $subscription->plan->name }}</h4>
                        <p class="text-purple-200 text-sm">Assinatura #{{ $subscription->id }}</p>
                    </div>
                    <div class="text-right">
                        <div class="text-2xl font-bold text-purple-400">{{ $subscription->formatted_amount }}</div>
                        <div class="text-purple-200 text-sm">PIX</div>
                    </div>
                </div>
            </div>

            @if($qrCodeData && isset($qrCodeData['text']))
                <!-- QR Code e Instruções -->
                <div class="bg-white/5 rounded-lg p-6 mb-6 border border-white/10">
                    <h3 class="text-lg font-bold text-white mb-4 text-center">
                        <i class="fas fa-qrcode text-green-400 mr-2"></i>
                        QR Code PIX
                    </h3>

                    @php
                        $qrCodeImageUrl = '';
                        if (isset($qrCodeData['links'])) {
                            foreach ($qrCodeData['links'] as $link) {
                                if ($link['rel'] === 'QRCODE.PNG') {
                                    $qrCodeImageUrl = $link['href'];
                                    break;
                                }
                            }
                        }
                    @endphp

                    @if($qrCodeImageUrl)
                        <div class="text-center mb-6">
                            <img src="{{ $qrCodeImageUrl }}" alt="QR Code PIX" class="inline-block border-2 border-white/20 rounded-lg p-2 bg-white" style="max-width: 250px;" />
                        </div>
                    @endif

                    <!-- Código Copia e Cola -->
                    <div class="mb-4">
                        <label class="block text-white font-medium mb-2">
                            <i class="fas fa-copy mr-2"></i>
                            Código PIX (Copia e Cola):
                        </label>
                        <div class="relative">
                            <textarea
                                id="pixCode"
                                rows="4"
                                readonly
                                class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-lg text-white font-mono text-sm resize-none focus:border-purple-500 focus:ring-2 focus:ring-purple-500/20"
                            >{{ $qrCodeData['text'] ?? 'Código não disponível' }}</textarea>
                            <button
                                onclick="copyPixCode()"
                                class="absolute top-2 right-2 bg-purple-600 hover:bg-purple-700 text-white px-3 py-1 rounded text-sm transition-colors"
                            >
                                <i class="fas fa-copy mr-1"></i>
                                Copiar
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Instruções -->
                <div class="bg-blue-600/20 rounded-lg p-6 mb-6 border border-blue-500/30">
                    <h4 class="font-bold text-white mb-3">
                        <i class="fas fa-info-circle text-blue-400 mr-2"></i>
                        Como pagar com PIX:
                    </h4>
                    <ol class="text-blue-200 space-y-2 text-sm">
                        <li>1. Abra o aplicativo do seu banco</li>
                        <li>2. Acesse a função PIX</li>
                        <li>3. Escaneie o QR Code acima ou copie e cole o código</li>
                        <li>4. Confirme as informações e finalize o pagamento</li>
                        <li>5. Aguarde a confirmação automática (pode levar alguns minutos)</li>
                    </ol>
                </div>

                <!-- Status -->
                <div class="bg-yellow-600/20 rounded-lg p-4 mb-6 border border-yellow-500/30">
                    <div class="flex items-center">
                        <i class="fas fa-clock text-yellow-400 mr-3"></i>
                        <div>
                            <p class="text-yellow-200 font-medium">Aguardando pagamento</p>
                            <p class="text-yellow-300 text-sm">O PIX será confirmado automaticamente após o pagamento.</p>
                        </div>
                    </div>
                </div>

                <!-- Botão para simular confirmação (apenas para demonstração) -->
                @if(app()->environment('local'))
                    <div class="bg-gray-600/20 rounded-lg p-4 mb-6 border border-gray-500/30">
                        <p class="text-gray-300 text-sm mb-3">
                            <i class="fas fa-code mr-2"></i>
                            <strong>Modo de Desenvolvimento:</strong> Para testar, use o botão abaixo para simular a confirmação do pagamento.
                        </p>
                        <form method="POST" action="{{ route('subscription.confirm-pix', $subscription) }}">
                            @csrf
                            <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-sm transition-colors">
                                <i class="fas fa-check mr-2"></i>
                                Simular Confirmação PIX
                            </button>
                        </form>
                    </div>
                @endif

            @else
                <!-- Erro -->
                <div class="bg-red-600/20 rounded-lg p-6 mb-6 border border-red-500/30">
                    <div class="flex items-center">
                        <i class="fas fa-exclamation-triangle text-red-400 mr-3"></i>
                        <div>
                            <p class="text-red-200 font-medium">Erro ao gerar QR Code</p>
                            <p class="text-red-300 text-sm">Não foi possível gerar o QR Code para pagamento. Tente novamente.</p>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Botões -->
            <div class="flex space-x-3">
                <a href="{{ route('plans') }}" class="flex-1 border-2 border-white/20 hover:border-white/40 text-white font-medium py-3 rounded-lg transition-all duration-300 text-center">
                    <i class="fas fa-arrow-left mr-2"></i>
                    Voltar aos Planos
                </a>
                <a href="{{ route('profile.index') }}" class="flex-1 bg-gradient-to-r from-purple-600 to-purple-700 hover:from-purple-700 hover:to-purple-800 text-white font-bold py-3 rounded-lg transition-all duration-300 text-center">
                    <i class="fas fa-user mr-2"></i>
                    Ir para Perfil
                </a>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            function copyPixCode() {
                const pixCode = document.getElementById('pixCode');
                pixCode.select();
                pixCode.setSelectionRange(0, 99999);

                try {
                    document.execCommand('copy');

                    // Feedback visual
                    const button = event.target.closest('button');
                    const originalContent = button.innerHTML;
                    button.innerHTML = '<i class="fas fa-check mr-1"></i>Copiado!';
                    button.classList.add('bg-green-600');

                    setTimeout(() => {
                        button.innerHTML = originalContent;
                        button.classList.remove('bg-green-600');
                    }, 2000);
                } catch (err) {
                    alert('Erro ao copiar. Selecione o texto manualmente.');
                }
            }

            // Auto-refresh para verificar status do pagamento (opcional)
            @if($subscription->status === 'pending')
            let refreshCount = 0;
            const maxRefresh = 20; // 20 tentativas = 5 minutos

            const checkPaymentStatus = () => {
                if (refreshCount >= maxRefresh) {
                    return;
                }

                refreshCount++;

                fetch(window.location.href, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                    .then(response => {
                        if (response.redirected) {
                            window.location.href = response.url;
                        }
                    })
                    .catch(err => console.log('Verificação de status falhou:', err));
            };

            // Verificar a cada 15 segundos
            setInterval(checkPaymentStatus, 15000);
            @endif
        </script>
    @endpush
@endsection
