<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TransactionResource\Pages;
use App\Models\Transaction;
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

class TransactionResource extends Resource
{
    protected static ?string $model = Transaction::class;

    protected static ?string $navigationIcon = 'heroicon-o-credit-card';

    protected static ?string $navigationLabel = 'Transações';

    protected static ?string $modelLabel = 'Transação';

    protected static ?string $pluralModelLabel = 'Transações';

    protected static ?string $navigationGroup = 'Pagamentos';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informações da Transação')
                    ->schema([
                        Forms\Components\TextInput::make('reference_id')
                            ->label('Referência')
                            ->disabled(),
                        Forms\Components\TextInput::make('pagseguro_order_id')
                            ->label('ID PagSeguro')
                            ->disabled(),
                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options([
                                'processing' => 'Processando',
                                'approved' => 'Aprovada',
                                'pending' => 'Pendente',
                                'declined' => 'Negada',
                                'cancelled' => 'Cancelada',
                            ])
                            ->required(),
                        Forms\Components\Select::make('payment_method')
                            ->label('Método de Pagamento')
                            ->options([
                                'credit_card' => 'Cartão de Crédito',
                                'pix' => 'PIX',
                            ])
                            ->disabled(),
                        Forms\Components\TextInput::make('amount')
                            ->label('Valor (centavos)')
                            ->numeric()
                            ->disabled(),
                    ])->columns(2),

                Forms\Components\Section::make('Usuário')
                    ->schema([
                        Forms\Components\Select::make('user_id')
                            ->label('Usuário')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->disabled(),
                    ]),

                Forms\Components\Section::make('Observações Admin')
                    ->schema([
                        Forms\Components\Textarea::make('admin_notes')
                            ->label('Observações')
                            ->placeholder('Adicione observações administrativas...')
                            ->rows(3),
                    ])
                    ->collapsible(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('ID')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('user.name')
                    ->label('Usuário')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('user.email')
                    ->label('Email')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('reference_id')
                    ->label('Referência')
                    ->fontFamily('mono')
                    ->copyable()
                    ->tooltip('Clique para copiar'),

                Tables\Columns\TextColumn::make('pagseguro_order_id')
                    ->label('PagSeguro ID')
                    ->fontFamily('mono')
                    ->limit(20)
                    ->tooltip(fn ($record) => $record->pagseguro_order_id)
                    ->copyable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\BadgeColumn::make('payment_method')
                    ->label('Método')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'credit_card' => 'Cartão',
                        'pix' => 'PIX',
                        default => $state,
                    })
                    ->colors([
                        'primary' => 'credit_card',
                        'success' => 'pix',
                    ])
                    ->icons([
                        'heroicon-o-credit-card' => 'credit_card',
                        'heroicon-o-qr-code' => 'pix',
                    ]),

                Tables\Columns\TextColumn::make('amount')
                    ->label('Valor')
                    ->formatStateUsing(fn ($state) => 'R$ ' . number_format($state / 100, 2, ',', '.'))
                    ->sortable()
                    ->weight(FontWeight::Bold),

                Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'processing' => 'Processando',
                        'approved' => 'Aprovada',
                        'pending' => 'Pendente',
                        'declined' => 'Negada',
                        'cancelled' => 'Cancelada',
                        default => $state,
                    })
                    ->colors([
                        'success' => 'approved',
                        'warning' => 'pending',
                        'primary' => 'processing',
                        'danger' => ['declined', 'cancelled'],
                    ])
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Criada em')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Atualizada em')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('payment_method')
                    ->label('Método de Pagamento')
                    ->options([
                        'credit_card' => 'Cartão de Crédito',
                        'pix' => 'PIX',
                    ]),

                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'processing' => 'Processando',
                        'approved' => 'Aprovada',
                        'pending' => 'Pendente',
                        'declined' => 'Negada',
                        'cancelled' => 'Cancelada',
                    ]),

                Tables\Filters\Filter::make('amount_range')
                    ->form([
                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\TextInput::make('amount_from')
                                    ->label('Valor mínimo (R$)')
                                    ->numeric(),
                                Forms\Components\TextInput::make('amount_to')
                                    ->label('Valor máximo (R$)')
                                    ->numeric(),
                            ]),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['amount_from'],
                                fn (Builder $query, $amount): Builder => $query->where('amount', '>=', $amount * 100),
                            )
                            ->when(
                                $data['amount_to'],
                                fn (Builder $query, $amount): Builder => $query->where('amount', '<=', $amount * 100),
                            );
                    }),

                Tables\Filters\Filter::make('created_at')
                    ->form([
                        Forms\Components\DatePicker::make('created_from')
                            ->label('Data inicial'),
                        Forms\Components\DatePicker::make('created_until')
                            ->label('Data final'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['created_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date),
                            )
                            ->when(
                                $data['created_until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date),
                            );
                    }),
            ])
            ->headerActions([
                Tables\Actions\Action::make('refresh')
                    ->label('Atualizar')
                    ->icon('heroicon-o-arrow-path')
                    ->action(fn () => null), // Força refresh da tabela
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->label('Ver')
                    ->icon('heroicon-o-eye'),

                Tables\Actions\EditAction::make()
                    ->label('Editar')
                    ->icon('heroicon-o-pencil')
                    ->visible(fn ($record) => $record->status !== 'approved'),

                Action::make('approve')
                    ->label('Aprovar')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn ($record) => $record->status === 'pending')
                    ->requiresConfirmation()
                    ->modalHeading('Aprovar Transação')
                    ->modalDescription('Tem certeza que deseja aprovar esta transação?')
                    ->action(function ($record) {
                        $record->update(['status' => 'approved']);

                        // Se for PIX, ativar assinatura relacionada
                        if ($record->payment_method === 'pix' && $record->reference_id) {
                            $subscription = \App\Models\Subscription::where('payment_reference', $record->reference_id)->first();
                            if ($subscription && $subscription->status === 'pending') {
                                $subscription->activate();
                            }
                        }

                        Notification::make()
                            ->title('Transação aprovada com sucesso!')
                            ->success()
                            ->send();
                    }),

                Action::make('decline')
                    ->label('Negar')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn ($record) => in_array($record->status, ['pending', 'processing']))
                    ->requiresConfirmation()
                    ->modalHeading('Negar Transação')
                    ->modalDescription('Tem certeza que deseja negar esta transação?')
                    ->action(function ($record) {
                        $record->update(['status' => 'declined']);

                        Notification::make()
                            ->title('Transação negada!')
                            ->warning()
                            ->send();
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),

                    Tables\Actions\BulkAction::make('approve_selected')
                        ->label('Aprovar Selecionadas')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Aprovar Transações Selecionadas')
                        ->modalDescription('Tem certeza que deseja aprovar todas as transações selecionadas?')
                        ->action(function ($records) {
                            $count = 0;
                            foreach ($records as $record) {
                                if ($record->status === 'pending') {
                                    $record->update(['status' => 'approved']);
                                    $count++;

                                    // Ativar assinaturas PIX
                                    if ($record->payment_method === 'pix' && $record->reference_id) {
                                        $subscription = \App\Models\Subscription::where('payment_reference', $record->reference_id)->first();
                                        if ($subscription && $subscription->status === 'pending') {
                                            $subscription->activate();
                                        }
                                    }
                                }
                            }

                            Notification::make()
                                ->title("{$count} transações aprovadas com sucesso!")
                                ->success()
                                ->send();
                        }),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Components\Section::make('Informações da Transação')
                    ->schema([
                        Components\Grid::make(2)
                            ->schema([
                                Components\TextEntry::make('id')
                                    ->label('ID'),
                                Components\TextEntry::make('reference_id')
                                    ->label('Referência')
                                    ->copyable(),
                                Components\TextEntry::make('pagseguro_order_id')
                                    ->label('ID PagSeguro')
                                    ->copyable(),
                                Components\TextEntry::make('payment_method')
                                    ->label('Método')
                                    ->formatStateUsing(fn (string $state): string => match ($state) {
                                        'credit_card' => 'Cartão de Crédito',
                                        'pix' => 'PIX',
                                        default => $state,
                                    })
                                    ->badge()
                                    ->color(fn (string $state): string => match ($state) {
                                        'credit_card' => 'primary',
                                        'pix' => 'success',
                                        default => 'gray',
                                    }),
                                Components\TextEntry::make('amount')
                                    ->label('Valor')
                                    ->formatStateUsing(fn ($state) => 'R$ ' . number_format($state / 100, 2, ',', '.'))
                                    ->weight(FontWeight::Bold),
                                Components\TextEntry::make('status')
                                    ->label('Status')
                                    ->formatStateUsing(fn (string $state): string => match ($state) {
                                        'processing' => 'Processando',
                                        'approved' => 'Aprovada',
                                        'pending' => 'Pendente',
                                        'declined' => 'Negada',
                                        'cancelled' => 'Cancelada',
                                        default => $state,
                                    })
                                    ->badge()
                                    ->color(fn (string $state): string => match ($state) {
                                        'approved' => 'success',
                                        'pending' => 'warning',
                                        'processing' => 'primary',
                                        'declined' => 'danger',
                                        'cancelled' => 'danger',
                                        default => 'gray',
                                    }),
                            ]),
                    ]),

                Components\Section::make('Dados do Usuário')
                    ->schema([
                        Components\Grid::make(2)
                            ->schema([
                                Components\TextEntry::make('user.name')
                                    ->label('Nome'),
                                Components\TextEntry::make('user.email')
                                    ->label('Email')
                                    ->copyable(),
                            ]),
                    ]),

                Components\Section::make('Dados do Cliente')
                    ->schema([
                        Components\ViewEntry::make('customer_data')
                            ->label('Dados Enviados')
                            ->view('filament.infolists.json-viewer')
                            ->viewData([
                                'data' => fn ($record) => json_decode($record->customer_data, true)
                            ]),
                    ])
                    ->collapsible(),

                Components\Section::make('Resposta da API')
                    ->schema([
                        Components\ViewEntry::make('api_response')
                            ->label('Resposta PagSeguro')
                            ->view('filament.infolists.json-viewer')
                            ->viewData([
                                'data' => fn ($record) => $record->api_response ? json_decode($record->api_response, true) : null
                            ]),
                    ])
                    ->collapsible()
                    ->collapsed(),

                Components\Section::make('Datas')
                    ->schema([
                        Components\Grid::make(2)
                            ->schema([
                                Components\TextEntry::make('created_at')
                                    ->label('Criada em')
                                    ->dateTime('d/m/Y H:i:s'),
                                Components\TextEntry::make('updated_at')
                                    ->label('Atualizada em')
                                    ->dateTime('d/m/Y H:i:s'),
                            ]),
                    ]),

                Components\Section::make('Observações Admin')
                    ->schema([
                        Components\TextEntry::make('admin_notes')
                            ->label('Observações')
                            ->placeholder('Nenhuma observação')
                            ->markdown(),
                    ])
                    ->visible(fn ($record) => !empty($record->admin_notes)),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTransactions::route('/'),
            'create' => Pages\CreateTransaction::route('/create'),
           'view' => Pages\ViewTransaction::route('/{record}'),
            'edit' => Pages\EditTransaction::route('/{record}/edit'),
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
        return parent::getEloquentQuery()->with(['user']);
    }
}
