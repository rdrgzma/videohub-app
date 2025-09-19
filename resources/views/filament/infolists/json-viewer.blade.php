@if($data)
    <div class="bg-gray-50 dark:bg-gray-900 rounded-lg p-4 border border-gray-200 dark:border-gray-700">
        <div class="flex items-center justify-between mb-3">
            <h4 class="text-sm font-medium text-gray-700 dark:text-gray-300">
                Dados JSON
            </h4>
            <div class="flex space-x-2">
                <button
                    type="button"
                    onclick="copyToClipboard('json-content-{{ $getId() }}')"
                    class="text-xs px-2 py-1 bg-blue-100 dark:bg-blue-900 text-blue-600 dark:text-blue-300 rounded hover:bg-blue-200 dark:hover:bg-blue-800 transition-colors"
                >
                    <svg class="w-3 h-3 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
                    </svg>
                    Copiar
                </button>
                <button
                    type="button"
                    onclick="toggleJsonFormat('json-content-{{ $getId() }}')"
                    class="text-xs px-2 py-1 bg-green-100 dark:bg-green-900 text-green-600 dark:text-green-300 rounded hover:bg-green-200 dark:hover:bg-green-800 transition-colors"
                >
                    <svg class="w-3 h-3 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4a1 1 0 011-1h4m0 0l-3 3m3-3v4M20 16v4a1 1 0 01-1 1h-4m0 0l3-3m-3 3v-4"></path>
                    </svg>
                    Formatar
                </button>
            </div>
        </div>

        <pre id="json-content-{{ $getId() }}" class="text-xs text-gray-800 dark:text-gray-200 bg-white dark:bg-gray-800 p-3 rounded border overflow-x-auto max-h-96 whitespace-pre-wrap"><code class="language-json">{{ json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</code></pre>
    </div>

    @once
        @push('scripts')
            <script>
                function copyToClipboard(elementId) {
                    const element = document.getElementById(elementId);
                    const textContent = element.textContent || element.innerText;

                    if (navigator.clipboard && window.isSecureContext) {
                        navigator.clipboard.writeText(textContent).then(() => {
                            showNotification('JSON copiado para a área de transferência!', 'success');
                        }).catch(() => {
                            fallbackCopy(textContent);
                        });
                    } else {
                        fallbackCopy(textContent);
                    }
                }

                function fallbackCopy(text) {
                    const textArea = document.createElement('textarea');
                    textArea.value = text;
                    textArea.style.position = 'absolute';
                    textArea.style.left = '-9999px';
                    document.body.appendChild(textArea);
                    textArea.select();
                    document.execCommand('copy');
                    document.body.removeChild(textArea);
                    showNotification('JSON copiado!', 'success');
                }

                function toggleJsonFormat(elementId) {
                    const element = document.getElementById(elementId);
                    const codeElement = element.querySelector('code');

                    try {
                        const currentText = codeElement.textContent || codeElement.innerText;
                        const jsonData = JSON.parse(currentText);

                        if (currentText.includes('\n')) {
                            // Está formatado, comprimir
                            codeElement.textContent = JSON.stringify(jsonData);
                        } else {
                            // Está comprimido, formatar
                            codeElement.textContent = JSON.stringify(jsonData, null, 2);
                        }
                    } catch (e) {
                        showNotification('Erro ao formatar JSON: ' + e.message, 'error');
                    }
                }

                function showNotification(message, type = 'info') {
                    // Usar o sistema de notificações do Filament se disponível
                    if (window.$wire && window.$wire.call) {
                        window.$wire.call('$notify', message);
                    } else {
                        // Fallback para alert simples
                        alert(message);
                    }
                }
            </script>
        @endpush

        @push('styles')
            <style>
                .language-json {
                    color: #d1d5db;
                }
                .dark .language-json {
                    color: #9ca3af;
                }

                /* Syntax highlighting básico */
                .language-json .token.string {
                    color: #10b981;
                }
                .language-json .token.number {
                    color: #f59e0b;
                }
                .language-json .token.boolean {
                    color: #8b5cf6;
                }
                .language-json .token.null {
                    color: #ef4444;
                }
                .language-json .token.property {
                    color: #3b82f6;
                }
            </style>
        @endpush
    @endonce
@else
    <div class="text-sm text-gray-500 dark:text-gray-400 italic p-3 bg-gray-50 dark:bg-gray-900 rounded-lg border border-gray-200 dark:border-gray-700">
        Nenhum dado JSON disponível
    </div>
@endif
