@extends('layouts.app')

@section('title', 'Checkout - VideoHub')

@section('content')
    <div class="max-w-2xl mx-auto px-4 py-8">
        <div class="bg-white/5 backdrop-blur-sm rounded-2xl p-8 border border-white/10">
            <div class="text-center mb-8">
                <h1 class="text-3xl font-bold text-white mb-2">Finalizar Compra</h1>
                <p class="text-purple-200">Complete seu cadastro e escolha a forma de pagamento</p>
            </div>

            <!-- Resumo do Plano -->
            <div class="bg-purple-600/20 rounded-lg p-6 mb-8 border border-purple-500/30">
                <h3 class="text-lg font-bold text-white mb-4">Resumo do Pedido</h3>
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h4 class="font-medium text-white">{{ $plan->name }}</h4>
                        <p class="text-purple-200 text-sm">{{ $plan->description }}</p>
                    </div>
                    <div class="text-right">
                        <div class="text-2xl font-bold text-purple-400">{{ $plan->formatted_price }}</div>
                        <div class="text-purple-200 text-sm">{{ $plan->billing_cycle_text }}</div>
                    </div>
                </div>

                <div class="border-t border-purple-500/30 pt-4">
                    <div class="flex justify-between items-center">
                        <span class="text-white font-bold">Total</span>
                        <span class="text-2xl font-bold text-purple-400">{{ $plan->formatted_price }}</span>
                    </div>
                </div>
            </div>

            <!-- Método de Pagamento -->
            <div class="mb-6">
                <h3 class="text-lg font-bold text-white mb-4">Forma de Pagamento</h3>

                <!-- Cartão de Crédito -->
                <label class="flex items-center p-4 bg-white/5 rounded-lg border border-white/10 hover:border-purple-500/50 cursor-pointer transition-all mb-3 payment-method-option">
                    <input type="radio" name="payment_method" value="credit_card" class="mr-3" checked>
                    <div class="flex items-center">
                        <i class="fas fa-credit-card text-purple-400 text-xl mr-3"></i>
                        <span class="text-white font-medium">Cartão de Crédito</span>
                    </div>
                </label>

                <!-- Formulário de Cartão de Crédito -->
                <div id="creditCardForm" class="ml-8 space-y-3 mb-4">
                    <input
                        type="text"
                        id="cardName"
                        name="card_name"
                        placeholder="Nome no cartão"
                        class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-lg text-white placeholder-purple-300 focus:border-purple-500 focus:ring-2 focus:ring-purple-500/20 transition-all"
                        required
                    >
                    <input
                        type="text"
                        id="cardNumber"
                        name="card_number"
                        placeholder="Número do cartão"
                        maxlength="19"
                        class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-lg text-white placeholder-purple-300 focus:border-purple-500 focus:ring-2 focus:ring-purple-500/20 transition-all"
                        oninput="formatCardNumber(this)"
                        required
                    >
                    <div class="grid grid-cols-2 gap-3">
                        <input
                            type="text"
                            id="cardExpiry"
                            name="card_expiry"
                            placeholder="MM/AA"
                            maxlength="5"
                            class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-lg text-white placeholder-purple-300 focus:border-purple-500 focus:ring-2 focus:ring-purple-500/20 transition-all"
                            oninput="formatExpiry(this)"
                            required
                        >
                        <input
                            type="text"
                            id="cardCvv"
                            name="card_cvv"
                            placeholder="CVV"
                            maxlength="4"
                            class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-lg text-white placeholder-purple-300 focus:border-purple-500 focus:ring-2 focus:ring-purple-500/20 transition-all"
                            required
                        >
                    </div>
                    <input
                        type="text"
                        id="cardCpf"
                        name="card_cpf"
                        placeholder="CPF"
                        maxlength="14"
                        class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-lg text-white placeholder-purple-300 focus:border-purple-500 focus:ring-2 focus:ring-purple-500/20 transition-all"
                        oninput="formatCpf(this)"
                        required
                    >
                    <input
                        type="email"
                        id="cardEmail"
                        name="card_email"
                        placeholder="E-mail"
                        class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-lg text-white placeholder-purple-300 focus:border-purple-500 focus:ring-2 focus:ring-purple-500/20 transition-all"
                        required
                    >
                </div>

                <!-- PIX -->
                <label class="flex items-center p-4 bg-white/5 rounded-lg border border-white/10 hover:border-purple-500/50 cursor-pointer transition-all payment-method-option">
                    <input type="radio" name="payment_method" value="pix" class="mr-3">
                    <div class="flex items-center">
                        <i class="fas fa-qrcode text-green-400 text-xl mr-3"></i>
                        <div>
                            <span class="text-white font-medium">PIX</span>
                            <p class="text-purple-200 text-sm">Pagamento instantâneo</p>
                        </div>
                    </div>
                </label>

                <!-- Formulário PIX -->
                <div id="pixForm" class="ml-8 space-y-3 mb-4 hidden">
                    <input
                        type="text"
                        id="pixName"
                        name="pix_name"
                        placeholder="Nome completo"
                        class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-lg text-white placeholder-purple-300 focus:border-purple-500 focus:ring-2 focus:ring-purple-500/20 transition-all"
                    >
                    <input
                        type="email"
                        id="pixEmail"
                        name="pix_email"
                        placeholder="E-mail"
                        class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-lg text-white placeholder-purple-300 focus:border-purple-500 focus:ring-2 focus:ring-purple-500/20 transition-all"
                    >
                    <input
                        type="text"
                        id="pixCpf"
                        name="pix_cpf"
                        placeholder="CPF"
                        maxlength="14"
                        class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-lg text-white placeholder-purple-300 focus:border-purple-500 focus:ring-2 focus:ring-purple-500/20 transition-all"
                        oninput="formatCpf(this)"
                    >
                </div>
            </div>

            <!-- Área de Resultado -->
            <div id="paymentResult" class="mb-6 hidden"></div>

            <!-- Botões -->
            <div class="flex space-x-3">
                <a href="{{ route('plans') }}" class="flex-1 border-2 border-white/20 hover:border-white/40 text-white font-medium py-3 rounded-lg transition-all duration-300 text-center">
                    Voltar
                </a>
                <button
                    type="button"
                    id="processPaymentBtn"
                    class="flex-1 bg-gradient-to-r from-green-600 to-green-700 hover:from-green-700 hover:to-green-800 text-white font-bold py-3 rounded-lg transition-all duration-300"
                >
                    <span class="submit-text">
                        <i class="fas fa-check mr-2"></i>
                        Finalizar Compra
                    </span>
                    <span class="loading-text hidden">
                        <i class="fas fa-spinner fa-spin mr-2"></i>
                        Processando...
                    </span>
                </button>
            </div>
        </div>
    </div>

    @push('scripts')
        <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
        <script src="https://assets.pagseguro.com.br/checkout-sdk-js/rc/dist/browser/pagseguro.min.js"></script>

        <script>
            // Variáveis globais
            const planPrice = {{ $plan->price * 100 }}; // Preço em centavos
            const publicKey = "{{ $publicKey }}";
            const csrfToken = "{{ csrf_token() }}";

            // Formatação de campos
            function formatCardNumber(input) {
                let value = input.value.replace(/\s/g, '').replace(/[^0-9]/gi, '');
                let formattedValue = value.match(/.{1,4}/g)?.join(' ') || '';
                if (formattedValue.length > 19) {
                    formattedValue = formattedValue.substr(0, 19);
                }
                input.value = formattedValue;
            }

            function formatExpiry(input) {
                let value = input.value.replace(/\D/g, '');
                if (value.length >= 2) {
                    value = value.substring(0, 2) + '/' + value.substring(2, 4);
                }
                input.value = value;
            }

            function formatCpf(input) {
                let value = input.value.replace(/\D/g, '');
                value = value.replace(/(\d{3})(\d)/, '$1.$2');
                value = value.replace(/(\d{3})(\d)/, '$1.$2');
                value = value.replace(/(\d{3})(\d{1,2})$/, '$1-$2');
                input.value = value;
            }

            // Toggle de formulários
            document.addEventListener('change', function(e) {
                if (e.target.name === 'payment_method') {
                    const creditCardForm = document.getElementById('creditCardForm');
                    const pixForm = document.getElementById('pixForm');
                    const paymentResult = document.getElementById('paymentResult');

                    // Limpar resultado anterior
                    paymentResult.classList.add('hidden');
                    paymentResult.innerHTML = '';

                    if (e.target.value === 'credit_card') {
                        creditCardForm.style.display = 'block';
                        pixForm.style.display = 'none';
                        creditCardForm.querySelectorAll('input').forEach(input => input.required = true);
                        pixForm.querySelectorAll('input').forEach(input => input.required = false);
                    } else {
                        creditCardForm.style.display = 'none';
                        pixForm.style.display = 'block';
                        creditCardForm.querySelectorAll('input').forEach(input => input.required = false);
                        pixForm.querySelectorAll('input').forEach(input => input.required = true);
                    }
                }
            });

            // Processamento de pagamento
            document.getElementById('processPaymentBtn').addEventListener('click', function() {
                const paymentMethod = document.querySelector('input[name="payment_method"]:checked').value;
                const submitBtn = document.getElementById('processPaymentBtn');
                const submitText = submitBtn.querySelector('.submit-text');
                const loadingText = submitBtn.querySelector('.loading-text');

                // Mostrar loading
                submitBtn.disabled = true;
                submitText.classList.add('hidden');
                loadingText.classList.remove('hidden');

                if (paymentMethod === 'credit_card') {
                    processCreditCardPayment();
                } else {
                    processPixPayment();
                }
            });

            // Função para processar cartão de crédito
            function processCreditCardPayment() {
                const card = PagSeguro.encryptCard({
                    publicKey: publicKey,
                    holder: $('#cardName').val(),
                    number: $('#cardNumber').val().replace(/\s/g, ''),
                    expMonth: $('#cardExpiry').val().split('/')[0],
                    expYear: '20' + $('#cardExpiry').val().split('/')[1],
                    securityCode: $('#cardCvv').val()
                });

                if (card.hasErrors) {
                    let errorMsgs = '';
                    card.errors.forEach(err => {
                        errorMsgs += `<p class="text-red-400 mb-2">${err.message}</p>`;
                    });
                    showResult(`<div class="bg-red-500/20 border border-red-500/30 rounded-lg p-4">${errorMsgs}</div>`);
                    resetButton();
                    return;
                }

                const planSlug = "{{ $plan->slug }}";
                $.ajax({
                    type: "POST",
                    url: `/checkout/${planSlug}/credit-card`,
                    data: {
                        _token: csrfToken,
                        encrypted: card.encryptedCard,
                        cardName: $('#cardName').val(),
                        cardNemail: $('#cardEmail').val(),
                        cardNparcelas: 1,
                        cardNcpf: $('#cardCpf').val().replace(/\D/g, ''),
                    },
                    success: function(response) {
                        if (response.error_messages) {
                            showResult(`<div class="bg-red-500/20 border border-red-500/30 rounded-lg p-4">
                                <p class="text-red-400"><strong>Falha:</strong> ${response.error_messages[0].description}</p>
                            </div>`);
                        } else {
                            showResult(`<div class="bg-green-500/20 border border-green-500/30 rounded-lg p-4">
                                <p class="text-green-400"><strong>Sucesso!</strong> Pagamento aprovado. ID: ${response.id}</p>
                                <p class="text-green-300 text-sm mt-2">Redirecionando para área do usuário...</p>
                            </div>`);

                            // Redirecionar após 3 segundos
                            setTimeout(() => {
                                window.location.href = "{{ route('profile.index') }}";
                            }, 3000);
                        }
                    },
                    error: function(xhr) {
                        let errorMsg = 'Erro inesperado. Tente novamente.';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMsg = xhr.responseJSON.message;
                        }
                        showResult(`<div class="bg-red-500/20 border border-red-500/30 rounded-lg p-4">
                            <p class="text-red-400">${errorMsg}</p>
                        </div>`);
                        console.error(xhr.responseText);
                    },
                    complete: function() {
                        resetButton();
                    }
                });
            }

            // Função para processar PIX
            function processPixPayment() {
                const pixData = {
                    _token: csrfToken,
                    name: $('#pixName').val() || 'Cliente PIX',
                    email: $('#pixEmail').val() || 'cliente@exemplo.com',
                    cpf: $('#pixCpf').val().replace(/\D/g, '') || '12345678909',
                };

                const planSlug = "{{ $plan->slug }}";
                $.ajax({
                    type: "POST",
                    url: `/checkout/${planSlug}/pix`,
                    data: pixData,
                    success: function(response) {
                        // Assumindo que o retorno seja HTML da página PIX
                        if (response.includes('QR Code') || response.includes('qr_codes')) {
                            showResult(`<div class="bg-blue-500/20 border border-blue-500/30 rounded-lg p-4">
                                <p class="text-blue-400"><strong>PIX gerado com sucesso!</strong></p>
                                <p class="text-blue-300 text-sm mt-2">Redirecionando para página de pagamento...</p>
                            </div>`);

                            // Redirecionar para a página PIX
                            setTimeout(() => {
                                window.location.href = "{{ route('payment.pix.show') }}";
                            }, 2000);
                        } else {
                            showResult(`<div class="bg-red-500/20 border border-red-500/30 rounded-lg p-4">
                                <p class="text-red-400">Erro ao gerar PIX. Tente novamente.</p>
                            </div>`);
                        }
                    },
                    error: function(xhr) {
                        let errorMsg = 'Erro inesperado ao processar PIX.';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMsg = xhr.responseJSON.message;
                        }
                        showResult(`<div class="bg-red-500/20 border border-red-500/30 rounded-lg p-4">
                            <p class="text-red-400">${errorMsg}</p>
                        </div>`);
                        console.error(xhr.responseText);
                    },
                    complete: function() {
                        resetButton();
                    }
                });
            }

            // Função para mostrar resultado
            function showResult(html) {
                const paymentResult = document.getElementById('paymentResult');
                paymentResult.innerHTML = html;
                paymentResult.classList.remove('hidden');

                // Scroll para o resultado
                paymentResult.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }

            // Função para resetar botão
            function resetButton() {
                const submitBtn = document.getElementById('processPaymentBtn');
                const submitText = submitBtn.querySelector('.submit-text');
                const loadingText = submitBtn.querySelector('.loading-text');

                submitBtn.disabled = false;
                submitText.classList.remove('hidden');
                loadingText.classList.add('hidden');
            }

            // Validação em tempo real
            document.addEventListener('input', function(e) {
                if (e.target.id === 'cardNumber') {
                    const value = e.target.value.replace(/\s/g, '');
                    const isValid = value.length >= 13;
                    e.target.classList.toggle('border-red-500', !isValid && value.length > 0);
                    e.target.classList.toggle('border-green-500', isValid);
                }
            });
        </script>
    @endpush
@endsection
