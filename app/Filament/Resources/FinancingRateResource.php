<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\FinancingRateResource\Pages;
use App\Models\FinancingInstitutionRate;
use App\Services\Financing\OpenFinanceFinancingService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class FinancingRateResource extends Resource
{
    protected static ?string $model = FinancingInstitutionRate::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationGroup = 'Configurações & Site';

    protected static ?string $navigationLabel = 'Taxas Financiamento';

    protected static ?string $modelLabel = 'Taxa Bancária';

    protected static ?string $pluralModelLabel = 'Taxas de Financiamento';

    protected static ?int $navigationSort = 50;

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Instituição Financeira (Open Finance / Parceiro)')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('bank_code')
                            ->label('Código COMPE')
                            ->required()
                            ->maxLength(20),
                        Forms\Components\TextInput::make('bank_name')
                            ->label('Instituição Financeira')
                            ->required()
                            ->maxLength(120),
                        Forms\Components\TextInput::make('min_monthly_rate')
                            ->label('Taxa Mínima (% a.m.)')
                            ->numeric()
                            ->step(0.01)
                            ->required(),
                        Forms\Components\TextInput::make('avg_monthly_rate')
                            ->label('Taxa Média (% a.m.)')
                            ->numeric()
                            ->step(0.01)
                            ->required(),
                        Forms\Components\TextInput::make('max_monthly_rate')
                            ->label('Taxa Máxima (% a.m.)')
                            ->numeric()
                            ->step(0.01)
                            ->required(),
                        Forms\Components\TextInput::make('tac_amount')
                            ->label('Tarifa de Cadastro / TAC (R$)')
                            ->numeric()
                            ->prefix('R$')
                            ->default(890.00)
                            ->required(),
                        Forms\Components\Select::make('source')
                            ->label('Origem da Atualização')
                            ->options([
                                'open_finance' => 'Automática (Open Finance Brasil)',
                                'manual' => 'Manual (Não sobrescrever no sync)',
                            ])
                            ->default('open_finance')
                            ->required(),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Exibir no simulador da vitrine')
                            ->default(true),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('avg_monthly_rate', 'asc')
            ->headerActions([
                Tables\Actions\Action::make('syncOpenFinance')
                    ->label('Sincronizar Open Finance')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->action(function (OpenFinanceFinancingService $service): void {
                        $result = $service->syncFromOpenFinance();

                        Notification::make()
                            ->title('Sincronização Open Finance concluída')
                            ->body("Verificados: {$result['checked']} bancos | Atualizados: {$result['updated']}.")
                            ->success()
                            ->send();
                    }),
            ])
            ->columns([
                Tables\Columns\TextColumn::make('bank_code')
                    ->label('Cód.')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('bank_name')
                    ->label('Banco / Financeira')
                    ->searchable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('min_monthly_rate')
                    ->label('Mínima')
                    ->formatStateUsing(fn ($state): string => number_format((float) $state, 2, ',', '.') . '% a.m.')
                    ->sortable(),
                Tables\Columns\TextColumn::make('avg_monthly_rate')
                    ->label('Média')
                    ->formatStateUsing(fn ($state): string => number_format((float) $state, 2, ',', '.') . '% a.m.')
                    ->badge()
                    ->color('info')
                    ->sortable(),
                Tables\Columns\TextColumn::make('max_monthly_rate')
                    ->label('Máxima')
                    ->formatStateUsing(fn ($state): string => number_format((float) $state, 2, ',', '.') . '% a.m.')
                    ->sortable(),
                Tables\Columns\TextColumn::make('tac_amount')
                    ->label('TAC Est.')
                    ->money('BRL'),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Ativo')
                    ->boolean(),
                Tables\Columns\TextColumn::make('synced_at')
                    ->label('Último Sync')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFinancingRates::route('/'),
            'create' => Pages\CreateFinancingRate::route('/create'),
            'edit' => Pages\EditFinancingRate::route('/{record}/edit'),
        ];
    }
}
