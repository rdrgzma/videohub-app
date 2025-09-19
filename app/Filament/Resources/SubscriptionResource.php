<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SubscriptionResource\Pages;
use App\Models\Subscription;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Infolists\Infolist;
use Filament\Infolists\Components;
use Illuminate\Database\Eloquent\Builder;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Actions\Action;
use Filament\Notifications\Notification;

class SubscriptionResource extends Resource
{
    protected static ?string $model = Subscription::class;

    protected static ?string $navigationIcon = 'heroicon-o-pencil';

    protected static ?string $navigationLabel = 'Assinaturas';

    protected static ?string $modelLabel = 'Assinatura';

    protected static ?string $pluralModelLabel = 'Assinaturas';

    protected static ?string $navigationGroup = 'Pagamentos';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informações da Assinatura')
                    ->schema([
                        Forms\Components\Select::make('user_id')
                            ->label('Usuário')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->required(),

                        Forms\Components\Select::make('plan_id')
                            ->label('Plano')
                            ->relationship('plan', 'name')
                            ->required(),

                        Forms\Components\TextInput::make('amount_paid')
                            ->label('Valor Pago')
                            ->numeric()
                            ->prefix('R$')
                            ->required(),

                        Forms\Components\Select::make('payment_method')
                            ->label('Método de Pagamento')
                            ->options([
                                'credit_card' => 'Cartão de Crédito',
                                'pix' => 'PIX',
                                'boleto' => 'Boleto',
                            ])
                            ->required(),

                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options([
                                'active' => 'Ativa',
                                'pending' => 'Pendente',
                                'cancelled' => 'Cancelada',
                                'expired' => 'Expirada',
                            ])
                            ->required(),
                    ])->columns(2),

                Forms\Components\Section::make('Datas')
                    ->schema([
                        Forms\Components\DateTimePicker::make('starts_at')
                            ->label('Data de Início'),

                        Forms\Components\DateTimePicker::make('expires_at')
                            ->label('Data de Expiração'),

                        Forms\Components\DateTimePicker::make('cancelled_at')
                            ->label('Data de Cancelamento'),
                    ])->columns(3),

                Forms\Components\Section::make('Pagamento')
                    ->schema([
                        Forms\Components\TextInput::make('payment_reference')
                            ->label('Referência de Pagamento')
                            ->disabled(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),

                Tables\Columns\TextColumn::make('user.name')
                    ->label('Usuário')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('user.email')
                    ->label('Email')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('plan.name')
                    ->label('Plano')
                    ->sortable(),

                Tables\Columns\TextColumn::make('amount_paid')
                    ->label('Valor')
                    ->formatStateUsing(fn ($state) => 'R$ ' . number_format($state, 2, ',', '.'))
                    ->sortable()
                    ->weight(FontWeight::Bold),

                Tables\Columns\BadgeColumn::make('payment_method')
                    ->label('Método')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'credit_card' => 'Cartão',
                        'pix' => 'PIX',
                        'boleto' => 'Boleto',
                        default => $state,
                    })
                    ->colors([
                        'primary' => 'credit_card',
                        'success' => 'pix',
                        'warning' => 'boleto',
                    ]),

                Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'active' => 'Ativa',
                        'pending' => 'Pendente',
                        'cancelled' => 'Cancelada',
                        'expired' => 'Expirada',
                        default => $state,
                    })
                    ->colors([
                        'success' => 'active',
                        'warning' => 'pending',
                        'danger' => ['cancelled', 'expired'],
                    ])
                    ->sortable(),

                Tables\Columns\TextColumn::make('starts_at')
                    ->label('Início')
                    ->dateTime('d/m/Y')
                    ->sortable(),

                Tables\Columns\TextColumn::make('expires_at')
                    ->label('Expira')
                    ->dateTime('d/m/Y')
                    ->sortable()
                    ->color(fn ($record) => $record->expires_at && $record->expires_at->isPast() ? 'danger' : null),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Criada em')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'active' => 'Ativa',
                        'pending' => 'Pendente',
                        'cancelled' => 'Cancelada',
                        'expired' => 'Expirada',
                    ]),

                Tables\Filters\SelectFilter::make('payment_method')
                    ->label('Método de Pagamento')
                    ->options([
                        'credit_card' => 'Cartão de Crédito',
                        'pix' => 'PIX',
                        'boleto' => 'Boleto',
                    ]),

                Tables\Filters\Filter::make('expires_soon')
                    ->label('Expira em 7 dias')
                    ->query(fn (Builder $query): Builder => $query->where('expires_at', '<=', now()->addDays(7))),

                Tables\Filters\Filter::make('active_subscriptions')
                    ->label('Apenas Ativas')
                    ->query(fn (Builder $query): Builder => $query->where('status', 'active')),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),

                Tables\Actions\EditAction::make(),

                Action::make('activate')
                    ->label('Ativar')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn ($record) => $record->status === 'pending')
                    ->action(function ($record) {
                        $record->activate();

                        Notification::make()
                            ->title('Assinatura ativada com sucesso!')
                            ->success()
                            ->send();
                    }),

                Action::make('cancel')
                    ->label('Cancelar')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn ($record) => $record->status === 'active')
                    ->requiresConfirmation()
                    ->action(function ($record) {
                        $record->cancel();

                        Notification::make()
                            ->title('Assinatura cancelada!')
                            ->warning()
                            ->send();
                    }),

                Action::make('view_transaction')
                    ->label('Ver Transação')
                    ->icon('heroicon-o-credit-card')
                    ->action(function ($record) {
                        $transaction = \App\Models\Transaction::where('reference_id', $record->payment_reference)->first();
                        if ($transaction) {
                            return redirect()->route('filament.admin.resources.transactions.view', $transaction);
                        }

                        Notification::make()
                            ->title('Transação não encontrada')
                            ->warning()
                            ->send();
                    })
                    ->visible(fn ($record) => $record->payment_reference),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Components\Section::make('Informações da Assinatura')
                    ->schema([
                        Components\Grid::make(3)
                            ->schema([
                                Components\TextEntry::make('id')
                                    ->label('ID'),
                                Components\TextEntry::make('payment_reference')
                                    ->label('Referência')
                                    ->copyable(),
                                Components\TextEntry::make('status')
                                    ->label('Status')
                                    ->badge()
                                    ->color(fn (string $state): string => match ($state) {
                                        'active' => 'success',
                                        'pending' => 'warning',
                                        'cancelled' => 'danger',
                                        'expired' => 'danger',
                                        default => 'gray',
                                    }),
                            ]),
                    ]),

                Components\Section::make('Usuário e Plano')
                    ->schema([
                        Components\Grid::make(2)
                            ->schema([
                                Components\TextEntry::make('user.name')
                                    ->label('Usuário'),
                                Components\TextEntry::make('user.email')
                                    ->label('Email'),
                                Components\TextEntry::make('plan.name')
                                    ->label('Plano'),
                                Components\TextEntry::make('amount_paid')
                                    ->label('Valor Pago')
                                    ->formatStateUsing(fn ($state) => 'R$ ' . number_format($state, 2, ',', '.'))
                                    ->weight(FontWeight::Bold),
                            ]),
                    ]),

                Components\Section::make('Pagamento')
                    ->schema([
                        Components\Grid::make(2)
                            ->schema([
                                Components\TextEntry::make('payment_method')
                                    ->label('Método')
                                    ->formatStateUsing(fn (string $state): string => match ($state) {
                                        'credit_card' => 'Cartão de Crédito',
                                        'pix' => 'PIX',
                                        'boleto' => 'Boleto',
                                        default => $state,
                                    })
                                    ->badge(),
                                Components\TextEntry::make('payment_data')
                                    ->label('Dados do Pagamento')
                                    ->view('filament.infolists.json-viewer')
                                    ->viewData([
                                        'data' => fn ($record) => $record->payment_data
                                    ]),
                            ]),
                    ]),

                Components\Section::make('Datas')
                    ->schema([
                        Components\Grid::make(3)
                            ->schema([
                                Components\TextEntry::make('starts_at')
                                    ->label('Início')
                                    ->dateTime('d/m/Y H:i:s'),
                                Components\TextEntry::make('expires_at')
                                    ->label('Expiração')
                                    ->dateTime('d/m/Y H:i:s')
                                    ->color(fn ($record) => $record->expires_at && $record->expires_at->isPast() ? 'danger' : null),
                                Components\TextEntry::make('cancelled_at')
                                    ->label('Cancelamento')
                                    ->dateTime('d/m/Y H:i:s')
                                    ->visible(fn ($record) => $record->cancelled_at),
                            ]),
                    ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSubscriptions::route('/'),
            'create' => Pages\CreateSubscription::route('/create'),
           // 'view' => Pages\ViewSubscription::route('/{record}'),
            'edit' => Pages\EditSubscription::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::where('status', 'pending')->count() ?: null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['user', 'plan']);
    }
}
