@php
    $recentActivities = collect([]);

    // Verificar se o modelo ActivityLog existe
    if (class_exists(\App\Models\ActivityLog::class)) {
        $recentActivities = \App\Models\ActivityLog::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->limit(15)
            ->get();
    }

    // Se não houver ActivityLog, criar atividades baseadas em outros modelos
    if ($recentActivities->isEmpty()) {
        $activities = collect();

        // Adicionar assinaturas
        $subscriptions = $user->subscriptions()->orderBy('created_at', 'desc')->limit(5)->get();
        foreach ($subscriptions as $subscription) {
            $activities->push((object)[
                'action' => 'subscription_created',
                'description' => 'Assinatura criada: ' . $subscription->plan->name,
                'created_at' => $subscription->created_at,
                'icon' => 'heroicon-m-crown',
                'color' => 'text-yellow-500'
            ]);
        }

        // Adicionar transações se existir o modelo
        if (class_exists(\App\Models\Transaction::class)) {
            $transactions = \App\Models\Transaction::where('user_id', $user->id)
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get();
            foreach ($transactions as $transaction) {
                $activities->push((object)[
                    'action' => 'transaction_created',
                    'description' => 'Transação ' . $transaction->payment_method . ': R$ ' . number_format($transaction->amount / 100, 2, ',', '.'),
                    'created_at' => $transaction->created_at,
                    'icon' => $transaction->payment_method === 'pix' ? 'heroicon-m-qr-code' : 'heroicon-m-credit-card',
                    'color' => $transaction->status === 'approved' ? 'text-green-500' : 'text-yellow-500'
                ]);
            }
        }

        // Adicionar login se existir
        if ($user->last_activity_at) {
            $activities->push((object)[
                'action' => 'last_activity',
                'description' => 'Última atividade registrada',
                'created_at' => $user->last_activity_at,
                'icon' => 'heroicon-m-user',
                'color' => 'text-blue-500'
            ]);
        }

        // Adicionar data de cadastro
        $activities->push((object)[
            'action' => 'user_registered',
            'description' => 'Usuário se cadastrou na plataforma',
            'created_at' => $user->created_at,
            'icon' => 'heroicon-m-user-plus',
            'color' => 'text-green-500'
        ]);

        $recentActivities = $activities->sortByDesc('created_at')->take(15);
    }

    function getActivityIcon($action) {
        return match($action) {
            'login' => 'heroicon-m-arrow-right-end-on-rectangle',
            'logout' => 'heroicon-m-arrow-left-on-rectangle',
            'subscription_created' => 'heroicon-m-crown',
            'subscription_updated' => 'heroicon-m-pencil-square',
            'transaction_created' => 'heroicon-m-credit-card',
            'profile_updated' => 'heroicon-m-user',
            'password_updated' => 'heroicon-m-key',
            'video_watched' => 'heroicon-m-play',
            'comment_created' => 'heroicon-m-chat-bubble-left',
            'user_registered' => 'heroicon-m-user-plus',
            'last_activity' => 'heroicon-m-clock',
            default => 'heroicon-m-information-circle'
        };
    }

    function getActivityColor($action) {
        return match($action) {
            'login', 'user_registered' => 'text-green-500',
            'logout' => 'text-red-500',
            'subscription_created', 'subscription_updated' => 'text-yellow-500',
            'transaction_created' => 'text-blue-500',
            'profile_updated', 'password_updated' => 'text-purple-500',
            'video_watched' => 'text-indigo-500',
            'comment_created' => 'text-pink-500',
            'last_activity' => 'text-gray-500',
            default => 'text-gray-400'
        };
    }
@endphp

<div class="space-y-4">
    @if($recentActivities->count() > 0)
        <!-- Timeline de Atividades -->
        <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700">
            <div class="px-4 py-3 border-b border-gray-200 dark:border-gray-700">
                <h4 class="text-sm font-medium text-gray-900 dark:text-white flex items-center">
                    <svg class="w-4 h-4 mr-2 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    Atividades Recentes
                </h4>
            </div>
            <div class="p-4">
                <div class="flow-root">
                    <ul role="list" class="-mb-8">
                        @foreach($recentActivities as $index => $activity)
                            <li>
                                <div class="relative pb-8">
                                    @if(!$loop->last)
                                        <span class="absolute top-4 left-4 -ml-px h-full w-0.5 bg-gray-200 dark:bg-gray-600" aria-hidden="true"></span>
                                    @endif
                                    <div class="relative flex space-x-3">
                                        <div>
                                            <span class="h-8 w-8 rounded-full flex items-center justify-center ring-8 ring-white dark:ring-gray-800 bg-gray-100 dark:bg-gray-700">
                                                @if(isset($activity->icon))
                                                    <svg class="w-4 h-4 {{ $activity->color ?? getActivityColor($activity->action) }}" fill="currentColor" viewBox="0 0 24 24">
                                                        <!-- Ícone dinâmico -->
                                                    </svg>
                                                @else
                                                    <svg class="w-4 h-4 {{ getActivityColor($activity->action) }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                    </svg>
                                                @endif
                                            </span>
                                        </div>
                                        <div class="min-w-0 flex-1 pt-1.5 flex justify-between space-x-4">
                                            <div>
                                                <p class="text-sm text-gray-900 dark:text-white">
                                                    {{ $activity->description }}
                                                </p>
                                                @if(isset($activity->metadata) && $activity->metadata)
                                                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                                        @if(is_string($activity->metadata))
                                                            {{ $activity->metadata }}
                                                        @elseif(is_array($activity->metadata))
                                                            {{ implode(', ', array_filter($activity->metadata)) }}
                                                        @endif
                                                    </div>
                                                @endif
                                            </div>
                                            <div class="text-right text-sm whitespace-nowrap text-gray-500 dark:text-gray-400">
                                                <time datetime="{{ $activity->created_at->toISOString() }}">
                                                    {{ $activity->created_at->diffForHumans() }}
                                                </time>
                                                <div class="text-xs">
                                                    {{ $activity->created_at->format('d/m/Y H:i') }}
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>

        <!-- Resumo de Atividade -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="bg-blue-50 dark:bg-blue-900/20 p-4 rounded-lg border border-blue-200 dark:border-blue-800">
                <div class="flex items-center">
                    <div class="p-2 bg-blue-100 dark:bg-blue-800 rounded-lg">
                        <svg class="w-5 h-5 text-blue-600 dark:text-blue-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-gray-600 dark:text-gray-400">Atividades</p>
                        <p class="text-lg font-semibold text-gray-900 dark:text-white">
                            {{ $recentActivities->count() }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="bg-green-50 dark:bg-green-900/20 p-4 rounded-lg border border-green-200 dark:border-green-800">
                <div class="flex items-center">
                    <div class="p-2 bg-green-100 dark:bg-green-800 rounded-lg">
                        <svg class="w-5 h-5 text-green-600 dark:text-green-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-gray-600 dark:text-gray-400">Última Atividade</p>
                        <p class="text-sm font-semibold text-gray-900 dark:text-white">
                            @if($user->last_activity_at)
                                {{ $user->last_activity_at->diffForHumans() }}
                            @else
                                Nunca
                            @endif
                        </p>
                    </div>
                </div>
            </div>

            <div class="bg-purple-50 dark:bg-purple-900/20 p-4 rounded-lg border border-purple-200 dark:border-purple-800">
                <div class="flex items-center">
                    <div class="p-2 bg-purple-100 dark:bg-purple-800 rounded-lg">
                        <svg class="w-5 h-5 text-purple-600 dark:text-purple-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-gray-600 dark:text-gray-400">Membro há</p>
                        <p class="text-sm font-semibold text-gray-900 dark:text-white">
                            {{ $user->created_at->diffForHumans() }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="text-center py-8">
            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-white">Nenhuma atividade registrada</h3>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Não há atividades recentes para exibir.</p>
        </div>
    @endif
</div>
