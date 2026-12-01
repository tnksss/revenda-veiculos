<?php

namespace App\Filament\Widgets;

use App\Models\Vehicle;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class TopVehiclesTable extends BaseWidget
{
    protected static ?int $sort = 2;

    protected int | string | array $columnSpan = 'full';

    protected static ?string $heading = 'Veículos Mais Acessados (Últimos 30 dias)';

    public function table(Table $table): Table
    {
        $since = now()->subDays(30);

        return $table
            ->query(
                Vehicle::query()
                    ->withCount([
                        'siteEvents as views_count' => fn ($q) =>$q
                            ->where('event_type', 'vehicle_view')
                            ->where('created_at', '>=', $since),
                        'siteEvents as whatsapp_count' => fn ($q) =>$q
                            ->where('event_type', 'whatsapp_click')
                            ->where('created_at', '>=', $since),
                    ])
                    ->orderByDesc('views_count')
                    ->limit(10)
            )
            ->columns([
                Tables\Columns\TextColumn::make('brand')
                    ->label('Marca')
                    ->searchable(),
                Tables\Columns\TextColumn::make('model')
                    ->label('Modelo')
                    ->searchable(),
                Tables\Columns\TextColumn::make('year_model')
                    ->label('Ano'),
                Tables\Columns\TextColumn::make('views_count')
                    ->label('Visualizações')
                    ->badge()
                    ->color('info')
                    ->sortable(),
                Tables\Columns\TextColumn::make('whatsapp_count')
                    ->label('Cliques WhatsApp')
                    ->badge()
                    ->color('success')
                    ->sortable(),
            ])
            ->paginated(false);
    }
}
