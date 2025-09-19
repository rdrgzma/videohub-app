<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Models\Subscription;
use App\Models\Transaction;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;
use Filament\Notifications\Notification;
use Filament\Infolists\Infolist;
use Filament\Infolists\Components;
use Filament\Support\Enums\FontWeight;

class ViewUser extends ViewRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make()
                ->icon('heroicon-o-pencil'),

            Actions\Action::make('toggle_admin')
                ->label(fn() => $this->record->is_admin ? 'Remover Admin' : 'Tornar Admin')
                ->icon(fn() => $this->record->is_admin ? 'heroicon-o-user-minus' : 'heroicon-o-user-plus')
                ->color(fn() => $this->record->is_admin ? 'warning' : 'success')
                ->requiresConfirmation()
                ->modalHeading(fn() => $this->record->is_admin ? 'Remover Privilégios de Administrador' : 'Conceder Privilégios de Administrador')
                ->modalDescription(fn() => $this->record->is_admin
                    ? 'Tem certeza que deseja remover os privilégios de administrador deste usuário?'
                    : 'Tem certeza que deseja tornar este usuário um administrador?')
                ->action(function () {
                    $this->record->update(['is_admin' => !$this->record->is_admin]);

                    Notification::make()
                        ->title($this->record->is_admin ? 'Usuário promovido a administrador!' : 'Privilégios de admin removidos!')
                        ->success()
                        ->send();
                })
                ->visible(fn() => auth()->user()->is_admin),

            Actions\Action::make('toggle_status')
                ->label(fn() => $this->record->is_active ? 'Desativar' : 'Ativar')
                ->icon(fn() => $this->record->is_active ? 'heroicon-o-no-symbol' : 'heroicon-o-check-circle')
                ->color(fn() => $this->record->is_active ? 'danger' : 'success')
                ->requiresConfirmation()
                ->modalHeading(fn() => $this->record->is_active ? 'Desativar Usuário' : 'Ativar Usuário')
                ->modalDescription(fn() => $this->record->is_active
                    ? 'Tem certeza que deseja desativar este usuário? Ele não poderá mais acessar o sistema.'
                    : 'Tem certeza que deseja ativar este usuário?')
                ->action(function () {
                    $this->record->update(['is_active' => !$this->record->is_active]);

                    Notification::make()
                        ->title($this->record->is_active ? 'Usuário ativado!' : 'Usuário desativado!')
                        ->success()
                        ->send();
                }),

            Actions\Action::make('view_subscriptions')
                ->label('Ver Assinaturas')
                ->icon('heroicon-o-pencil')
                ->url(fn() => route('filament.admin.resources.subscriptions.index', [
                    'tableFilters[user][value]' => $this->record->id
                ]))
                ->visible(fn() => class_exists(\App\Filament\Resources\SubscriptionResource::class)),

            Actions\Action::make('view_transactions')
                ->label('Ver Transações')
                ->icon('heroicon-o-credit-card')
                ->url(fn() => route('filament.admin.resources.transactions.index', [
                    'tableSearch' => $this->record->email
                ]))
                ->visible(fn() => class_exists(\App\Filament\Resources\TransactionResource::class)),

            Actions\Action::make('reset_password')
                ->label('Redefinir Senha')
                ->icon('heroicon-o-key')
                ->color('warning')
                ->form([
                    \Filament\Forms\Components\TextInput::make('new_password')
                        ->label('Nova Senha')
                        ->password()
                        ->required()
                        ->minLength(8)
                        ->maxLength(255),
                    \Filament\Forms\Components\TextInput::make('new_password_confirmation')
                        ->label('Confirmar Nova Senha')
                        ->password()
                        ->required()
                        ->same('new_password'),
                ])
                ->action(function (array $data) {
                    $this->record->update([
                        'password' => bcrypt($data['new_password'])
                    ]);

                    Notification::make()
                        ->title('Senha redefinida com sucesso!')
                        ->body('O usuário precisará usar a nova senha no próximo login.')
                        ->success()
                        ->send();
                }),

            Actions\DeleteAction::make()
                ->requiresConfirmation()
                ->modalHeading('Excluir Usuário')
                ->modalDescription('Tem certeza que deseja excluir este usuário? Esta ação não pode ser desfeita e todos os dados relacionados serão perdidos.')
                ->successNotificationTitle('Usuário excluído com sucesso!')
        ];
    }

    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Components\Section::make('Informações do Usuário')
                    ->schema([
                        Components\Split::make([
                            Components\Grid::make(2)
                                ->schema([
                                    Components\Group::make([
                                        Components\ImageEntry::make('avatar_url')
                                            ->label('Avatar')
                                            ->circular()
                                            ->size(80),
                                    ]),
                                    Components\Group::make([
                                        Components\TextEntry::make('name')
                                            ->label('Nome')
                                            ->weight(FontWeight::Bold)
                                            ->size('lg'),
                                        Components\TextEntry::make('email')
                                            ->label('E-mail')
                                            ->copyable()
                                            ->icon('heroicon-m-envelope'),
                                        Components\TextEntry::make('bio')
                                            ->label('Biografia')
                                            ->placeholder('Nenhuma biografia informada')
                                            ->limit(100),
                                    ]),
                                ]),
                        ]),
                    ]),

                Components\Section::make('Status e Permissões')
                    ->schema([
                        Components\Grid::make(4)
                            ->schema([
                                Components\TextEntry::make('is_active')
                                    ->label('Status')
                                    ->formatStateUsing(fn (bool $state): string => $state ? 'Ativo' : 'Inativo')
                                    ->badge()
                                    ->color(fn (bool $state): string => $state ? 'success' : 'danger')
                                    ->icon(fn (bool $state): string => $state ? 'heroicon-m-check-circle' : 'heroicon-m-x-circle'),

                                Components\TextEntry::make('is_admin')
                                    ->label('Tipo')
                                    ->formatStateUsing(fn (bool $state): string => $state ? 'Administrador' : 'Usuário')
                                    ->badge()
                                    ->color(fn (bool $state): string => $state ? 'warning' : 'primary')
                                    ->icon(fn (bool $state): string => $state ? 'heroicon-m-shield-check' : 'heroicon-m-user'),

                                Components\TextEntry::make('subscription_status')
                                    ->label('Assinatura')
                                    ->formatStateUsing(fn (string $state): string => match ($state) {
                                        'active' => 'Ativa',
                                        'expiring' => 'Expirando',
                                        'admin' => 'Administrador',
                                        'free' => 'Gratuita',
                                        default => 'Desconhecido',
                                    })
                                    ->badge()
                                    ->color(fn (string $state): string => match ($state) {
                                        'active' => 'success',
                                        'expiring' => 'warning',
                                        'admin' => 'info',
                                        'free' => 'gray',
                                        default => 'gray',
                                    }),

                                Components\TextEntry::make('days_remaining')
                                    ->label('Dias Restantes')
                                    ->formatStateUsing(fn (?int $state): string => $state > 0 ? $state . ' dias' : 'Expirado')
                                    ->badge()
                                    ->color(fn (?int $state): string => match (true) {
                                        $state === null || $state <= 0 => 'danger',
                                        $state <= 7 => 'danger',
                                        $state <= 30 => 'warning',
                                        default => 'success',
                                    })
                                    ->visible(fn () => $this->record->hasActivePlan()),
                            ]),
                    ]),

                Components\Section::make('Plano Atual')
                    ->schema([
                        Components\Grid::make(3)
                            ->schema([
                                Components\TextEntry::make('currentPlan.name')
                                    ->label('Plano')
                                    ->placeholder('Nenhum plano ativo')
                                    ->badge()
                                    ->color('info'),

                                Components\TextEntry::make('plan_started_at')
                                    ->label('Iniciado em')
                                    ->dateTime('d/m/Y H:i')
                                    ->placeholder('N/A'),

                                Components\TextEntry::make('plan_expires_at')
                                    ->label('Expira em')
                                    ->dateTime('d/m/Y H:i')
                                    ->placeholder('N/A')
                                    ->color(fn () => $this->record->plan_expires_at && $this->record->plan_expires_at->isPast() ? 'danger' : null),
                            ]),
                    ])
                    ->visible(fn () => $this->record->current_plan_id),

                Components\Section::make('Estatísticas de Uso')
                    ->schema([
                        Components\Grid::make(4)
                            ->schema([
                                Components\TextEntry::make('videos_watched')
                                    ->label('Vídeos Assistidos')
                                    ->getStateUsing(fn () => $this->record->videoViews()->count())
                                    ->badge()
                                    ->color('primary')
                                    ->icon('heroicon-m-play'),

                                Components\TextEntry::make('comments_count')
                                    ->label('Comentários')
                                    ->getStateUsing(fn () => $this->record->comments()->count())
                                    ->badge()
                                    ->color('success')
                                    ->icon('heroicon-m-chat-bubble-left'),

                                Components\TextEntry::make('total_watch_time')
                                    ->label('Tempo Assistido')
                                    ->getStateUsing(fn () => $this->record->formatWatchTime($this->record->videoViews()->sum('watch_time')))
                                    ->badge()
                                    ->color('warning')
                                    ->icon('heroicon-m-clock'),

                                Components\TextEntry::make('completed_videos')
                                    ->label('Vídeos Completos')
                                    ->getStateUsing(fn () => $this->record->videoViews()->where('completed', true)->count())
                                    ->badge()
                                    ->color('success')
                                    ->icon('heroicon-m-check-circle'),
                            ]),
                    ]),

                Components\Section::make('Histórico Financeiro')
                    ->schema([
                        Components\ViewEntry::make('financial_summary')
                            ->label('')
                            ->view('filament.infolists.user-financial-summary')
                            ->viewData([
                                'user' => $this->record
                            ]),
                    ])
                    ->collapsible()
                    ->collapsed(),

                Components\Section::make('Atividade Recente')
                    ->schema([
                        Components\ViewEntry::make('recent_activity')
                            ->label('')
                            ->view('filament.infolists.user-recent-activity')
                            ->viewData([
                                'user' => $this->record
                            ]),
                    ])
                    ->collapsible()
                    ->collapsed(),

                Components\Section::make('Informações do Sistema')
                    ->schema([
                        Components\Grid::make(3)
                            ->schema([
                                Components\TextEntry::make('created_at')
                                    ->label('Cadastrado em')
                                    ->dateTime('d/m/Y H:i:s'),

                                Components\TextEntry::make('updated_at')
                                    ->label('Atualizado em')
                                    ->dateTime('d/m/Y H:i:s'),

                                Components\TextEntry::make('last_activity_at')
                                    ->label('Última Atividade')
                                    ->dateTime('d/m/Y H:i:s')
                                    ->placeholder('Nunca')
                                    ->color(fn () => $this->record->last_activity_at && $this->record->last_activity_at->diffInDays() > 30 ? 'warning' : null),
                            ]),
                    ]),
            ]);
    }
}
