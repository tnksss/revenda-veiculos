<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\UserRole;
use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use App\Services\Leads\LeadDistributionService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Hash;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationLabel = 'Equipe & Usuários';

    protected static ?string $modelLabel = 'Usuário';

    protected static ?string $pluralModelLabel = 'Equipe & Usuários';

    protected static ?string $navigationGroup = 'Administração';

    protected static ?int $navigationSort = 10;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Dados de Acesso e Perfil')
                    ->columns(2)
                    ->schema([
                        Forms\Components\FileUpload::make('photo_path')
                            ->label('Foto (Opcional)')
                            ->image()
                            ->avatar()
                            ->imageEditor()
                            ->disk('public')
                            ->directory('team')
                            ->maxSize(2048)
                            ->helperText('Exibida na página Sobre do site. Se não enviada, serão mostradas as iniciais.')
                            ->columnSpanFull(),

                        Forms\Components\TextInput::make('name')
                            ->label('Nome Completo')
                            ->required()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('email')
                            ->label('E-mail')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),

                        Forms\Components\TextInput::make('phone')
                            ->label('WhatsApp')
                            ->tel()
                            ->maxLength(25)
                            ->placeholder('(42) 99999-9999')
                            ->helperText('Usado para enviar os dados dos leads atribuídos a este consultor.'),

                        Forms\Components\Select::make('role')
                            ->label('Perfil de Acesso')
                            ->options(UserRole::class)
                            ->required()
                            ->default(UserRole::Seller),

                        Forms\Components\TextInput::make('password')
                            ->label('Senha')
                            ->password()
                            ->revealable()
                            ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? Hash::make($state) : null)
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->helperText('Na edição, deixe em branco para manter a senha atual.'),

                        Forms\Components\Toggle::make('receives_leads')
                            ->label('Participa da Fila de Leads (Rodízio)')
                            ->default(true)
                            ->visible(fn (Forms\Get $get): bool => ($get('role') instanceof UserRole ? $get('role')->value : $get('role')) === UserRole::Seller->value)
                            ->helperText('Desmarque para pausar temporariamente o recebimento de novos leads (férias/folga).')
                            ->columnSpanFull(),

                        Forms\Components\Toggle::make('is_active')
                            ->label('Usuário Ativo')
                            ->default(true)
                            ->disabled(fn (?User $record): bool => $record !== null && $record->id === auth()->id())
                            ->helperText('Usuários inativos perdem imediatamente o acesso ao painel administrativo.')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                Tables\Columns\ImageColumn::make('photo_path')
                    ->label('Foto')
                    ->disk('public')
                    ->circular(),

                Tables\Columns\TextColumn::make('name')
                    ->label('Nome')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('email')
                    ->label('E-mail')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('phone')
                    ->label('WhatsApp')
                    ->searchable()
                    ->placeholder('Não informado'),

                Tables\Columns\TextColumn::make('role')
                    ->label('Perfil')
                    ->badge(),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('Ativo')
                    ->boolean()
                    ->sortable(),

                Tables\Columns\ToggleColumn::make('receives_leads')
                    ->label('Na Fila de Leads')
                    ->disabled(fn (User $record): bool => $record->role !== UserRole::Seller || ! $record->is_active),

                Tables\Columns\TextColumn::make('queue_status')
                    ->label('Status Rodízio')
                    ->state(function (User $record): string {
                        if ($record->role !== UserRole::Seller || ! $record->is_active || ! $record->receives_leads) {
                            return 'Fora da fila';
                        }

                        $next = app(LeadDistributionService::class)->resolveNextAssignee();

                        return $next?->id === $record->id ? 'Próximo da fila' : 'Na fila';
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Próximo da fila' => 'success',
                        'Na fila' => 'info',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('assigned_leads_count')
                    ->label('Leads Atribuídos')
                    ->counts('assignedLeads')
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Cadastrado em')
                    ->dateTime('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('role')
                    ->label('Perfil')
                    ->options(UserRole::class),

                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Status da Conta')
                    ->trueLabel('Somente Ativos')
                    ->falseLabel('Somente Inativos'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn (User $record): bool => $record->id !== auth()->id()),
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
