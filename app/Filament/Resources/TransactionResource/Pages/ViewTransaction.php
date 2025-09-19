<?php

namespace App\Filament\Resources\TransactionResource\Pages;

use App\Filament\Resources\TransactionResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;
use Filament\Notifications\Notification;

class ViewTransaction extends ViewRecord
{
    protected static string $resource = TransactionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make()
                ->visible(fn () => $this->record->status !== 'approved'),

            Actions\Action::make('approve')
                ->label('Aprovar Transação')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->visible(fn () => $this->record->status === 'pending')
                ->requiresConfirmation()
                ->modalHeading('Aprovar Transação')
                ->modalDescription('Tem certeza que deseja aprovar esta transação? Esta ação não pode ser desfeita.')
                ->action(function () {
                    $this->record->update(['status' => 'approved']);

                    // Se for PIX, ativar assinatura relacionada
                    if ($this->record->payment_method === 'pix' && $this->record->reference_id) {
                        $subscription = \App\Models\Subscription::where('payment_reference', $this->record->reference_id)->first();
                        if ($subscription && $subscription->status === 'pending') {
                            $subscription->activate();

                            Notification::make()
                                ->title('Transação aprovada e assinatura ativada!')
                                ->body('A assinatura do usuário foi ativada automaticamente.')
                                ->success()
                                ->send();
                        }
                    } else {
                        Notification::make()
                            ->title('Transação aprovada com sucesso!')
                            ->success()
                            ->send();
                    }
                }),

            Actions\Action::make('decline')
                ->label('Negar Transação')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->visible(fn () => in_array($this->record->status, ['pending', 'processing']))
                ->requiresConfirmation()
                ->modalHeading('Negar Transação')
                ->modalDescription('Tem certeza que deseja negar esta transação?')
                ->action(function () {
                    $this->record->update(['status' => 'declined']);

                    Notification::make()
                        ->title('Transação negada!')
                        ->warning()
                        ->send();
                }),

            Actions\Action::make('view_user')
                ->label('Ver Usuário')
                ->icon('heroicon-o-user')
                ->url(fn () => route('filament.admin.resources.users.view', $this->record->user))
                ->visible(fn () => $this->record->user_id && class_exists(\App\Filament\Resources\UserResource::class)),

            Actions\Action::make('view_subscription')
                ->label('Ver Assinatura')
                ->icon('heroicon-o-pencil')
                ->action(function () {
                    $subscription = \App\Models\Subscription::where('payment_reference', $this->record->reference_id)->first();
                    if ($subscription) {
                        return redirect()->route('filament.admin.resources.subscriptions.view', $subscription);
                    }

                    Notification::make()
                        ->title('Assinatura não encontrada')
                        ->body('Não foi possível encontrar uma assinatura relacionada a esta transação.')
                        ->warning()
                        ->send();
                })
                ->visible(fn () => $this->record->reference_id && class_exists(\App\Filament\Resources\SubscriptionResource::class)),
        ];
    }
}
