@extends('layouts.app')

@section('title', 'Assinatura Ativada - VideoHub')

@section('content')
    <div class="max-w-2xl mx-auto px-4 py-8">
        <div class="bg-white/5 backdrop-blur-sm rounded-2xl p-8 border border-white/10">
            <!-- Header de Sucesso -->
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-20 h-20 bg-green-600/20 rounded-full border-2 border-green-500/30 mb-4">
                    <i class="fas fa-check text-green-400 text-2xl"></i>
                </div>
                <h1 class="text-3xl font-bold text-white mb-2">Assinatura Ativada!</h1>
                <p class="text-purple-200">Parabéns! Sua assinatura foi processada com sucesso.</p>
            </div>

            <!-- Informações da Assinatura -->
            <div class="bg-green-600/20 rounded-lg p-6 mb-8 border border-green-500/30">
                <h3 class="text-lg font-bold text-white mb-4">
                    <i class="fas fa-crown text-yellow-400 mr-2"></i>
                    Detalhes da Assinatura
                </h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <p class="text-green-200 text-sm mb-1">Plano</p>
                        <p class="text-white font-medium">{{ $subscription->plan->name }}</p>
                    </div>
                    <div>
                        <p class="text-green-200 text-sm mb-1">Valor Pago</p>
                        <p class="text-white font-medium">{{ $subscription->formatted_amount }}</p>
                    </div>
                    <div>
                        <p class="text-green-200 text-sm mb-1">Método de Pagamento</p>
                        <p class="text-white font-medium">{{ $subscription->payment_method_text }}</p>
                    </div>
                    <div>
                        <p class="text-green-200 text-sm mb-1">Status</p>
                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                            <i class="fas fa-circle text-green-500 mr-1" style="font-size: 6px;"></i>
                            {{ $subscription->status_text }}
                        </span>
                    </div>
                </div>

                <div class="border-t border-green-500/30 pt-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <p class="text-green-200 text-sm mb-1">Data de Início</p>
                            <p class="text-white font-medium">{{ $subscription->starts_at->format('d/m/Y H:i') }}</p>
                        </div>
                        <div>
                            <p class="text-green-200 text-sm mb-1">Válido até</p>
                            <p class="text-white font-medium">{{ $subscription->expires_at->format('d/m/Y H:i') }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Benefícios do Plano -->
            <div class="bg-purple-600/20 rounded-lg p-6 mb-8 border border-purple-500/30">
                <h3 class="text-lg font-bold text-white mb-4">
                    <i class="fas fa-star text-purple-400 mr-2"></i>
                    Seus Benefícios
                </h3>
                <div class="space-y-2">
                    @foreach($subscription->plan->features_list as $feature)
                        <div class="flex items-center text-purple-200">
                            <i class="fas fa-check-circle text-green-400 mr-3"></i>
                            <span>{{ $feature }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Informações Adicionais -->
            <div class="bg-blue-600/20 rounded-lg p-6 mb-8 border border-blue-500/30">
                <h4 class="font-bold text-white mb-3">
                    <i class="fas fa-info-circle text-blue-400 mr-2"></i>
                    O que acontece agora?
                </h4>
                <div class="space-y-3 text-blue-200 text-sm">
                    <div class="flex items-start">
                        <i class="fas fa-play-circle text-blue-400 mr-3 mt-0.5"></i>
                        <div>
                            <p class="font-medium text-blue-100">Acesso Total Liberado</p>
                            <p>Você já pode assistir todos os vídeos e conteúdos premium da plataforma.</p>
                        </div>
                    </div>
                    <div class="flex items-start">
                        <i class="fas fa-bell text-blue-400 mr-3 mt-0.5"></i>
                        <div>
                            <p class="font-medium text-blue-100">Notificações</p>
                            <p>Você receberá avisos sobre novos conteúdos e lembretes antes do vencimento.</p>
                        </div>
                    </div>
                    <div class="flex items-start">
                        <i class="fas fa-headset text-blue-400 mr-3 mt-0.5"></i>
                        <div>
                            <p class="font-medium text-blue-100">Suporte Premium</p>
                            <p>Acesso prioritário ao nosso suporte técnico e equipe de atendimento.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Referência de Pagamento -->
            @if($subscription->payment_reference)
                <div class="bg-gray-600/20 rounded-lg p-4 mb-8 border border-gray-500/30">
                    <p class="text-gray-300 text-sm">
                        <i class="fas fa-receipt mr-2"></i>
                        <strong>Referência do Pagamento:</strong>
                        <span class="font-mono">{{ $subscription->payment_reference }}</span>
                    </p>
                </div>
            @endif

            <!-- Botões de Ação -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <a href="{{ route('home') }}" class="bg-gradient-to-r from-purple-600 to-purple-700 hover:from-purple-700 hover:to-purple-800 text-white font-bold py-3 rounded-lg transition-all duration-300 text-center">
                    <i class="fas fa-play mr-2"></i>
                    Começar a Assistir
                </a>
                <a href="{{ route('profile.index') }}" class="border-2 border-white/20 hover:border-white/40 text-white font-medium py-3 rounded-lg transition-all duration-300 text-center">
                    <i class="fas fa-user mr-2"></i>
                    Ver Meu Perfil
                </a>
            </div>

            <!-- Mensagem de Agradecimento -->
            <div class="text-center mt-8 pt-8 border-t border-white/10">
                <p class="text-purple-200">
                    <i class="fas fa-heart text-red-400 mr-2"></i>
                    Obrigado por escolher o VideoHub! Esperamos que você tenha uma experiência incrível.
                </p>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            // Celebração com confetti (opcional)
            document.addEventListener('DOMContentLoaded', function() {
                // Simples animação de sucesso
                const successIcon = document.querySelector('.fa-check');
                if (successIcon) {
                    successIcon.style.transform = 'scale(0)';
                    setTimeout(() => {
                        successIcon.style.transition = 'transform 0.5s ease-out';
                        successIcon.style.transform = 'scale(1)';
                    }, 500);
                }

                // Auto-redirect após um tempo (opcional)
                @if(request()->has('auto_redirect'))
                setTimeout(() => {
                    window.location.href = "{{ route('home') }}";
                }, 10000); // 10 segundos
                @endif
            });
        </script>
    @endpush
@endsection
