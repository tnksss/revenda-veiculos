<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\StoreSetting;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

/** @property Form $form */
class StoreSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-building-storefront';

    protected static ?string $navigationLabel = 'Dados da Loja';

    protected static ?string $title = 'Configurações & Localização da Loja';

    protected static ?string $navigationGroup = 'Administração';

    protected static ?int $navigationSort = 90;

    protected static string $view = 'filament.pages.store-settings';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function mount(): void
    {
        $setting = StoreSetting::query()->first() ?? StoreSetting::fromDefaults();

        $this->form->fill($setting->attributesToArray());
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Identidade & Contato')
                    ->description('Informações principais exibidas no cabeçalho, rodapé e botões de atendimento da vitrine.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nome da Loja')
                            ->required()
                            ->maxLength(120),
                        TextInput::make('email')
                            ->label('E-mail de Contato')
                            ->email()
                            ->maxLength(150),
                        TextInput::make('phone')
                            ->label('Telefone Fixo / Comercial')
                            ->placeholder('(41) 3333-4444')
                            ->maxLength(30),
                        TextInput::make('whatsapp')
                            ->label('WhatsApp Principal da Loja (com DDD)')
                            ->placeholder('41999998888')
                            ->helperText('Usado nos botões gerais de contato do cabeçalho, rodapé e localização.')
                            ->maxLength(30),
                        Textarea::make('tagline')
                            ->label('Frase de Apresentação (Rodapé / Sobre)')
                            ->rows(2)
                            ->columnSpanFull()
                            ->maxLength(300),
                    ]),

                Section::make('Fachada / Foto da Loja')
                    ->description('Essa imagem aparece em destaque na seção "Visite Nossa Loja" para transmitir confiança e facilitar a identificação.')
                    ->schema([
                        FileUpload::make('facade_photo')
                            ->label('Foto da Fachada ou Showroom')
                            ->image()
                            ->disk('public')
                            ->directory('store')
                            ->imageEditor()
                            ->maxSize(5120)
                            ->helperText('Recomendado: foto horizontal em boa resolução (JPG, PNG ou WebP até 5 MB).'),
                    ]),

                Section::make('Localização, Horários & Rotas')
                    ->description('Dados usados no bloco de localização da vitrine pública e nos botões de GPS.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('address')
                            ->label('Endereço (Rua e Número)')
                            ->placeholder('Av. Presidente Kennedy, 1500')
                            ->maxLength(200),
                        TextInput::make('neighborhood')
                            ->label('Bairro')
                            ->placeholder('Água Verde')
                            ->maxLength(120),
                        TextInput::make('city_state')
                            ->label('Cidade / UF')
                            ->placeholder('Curitiba - PR')
                            ->maxLength(120),
                        TextInput::make('zip_code')
                            ->label('CEP')
                            ->placeholder('80610-010')
                            ->maxLength(20),
                        TextInput::make('hours')
                            ->label('Horário de Atendimento')
                            ->placeholder('Segunda a Sexta: 08h30 às 18h30 • Sábado: 08h30 às 13h')
                            ->columnSpanFull()
                            ->maxLength(200),
                        TextInput::make('maps_url')
                            ->label('Link Direto do Google Maps (Opcional)')
                            ->url()
                            ->placeholder('https://maps.google.com/...')
                            ->helperText('Se deixar em branco, o sistema gera automaticamente a busca pelo endereço acima.'),
                        TextInput::make('waze_url')
                            ->label('Link Direto do Waze (Opcional)')
                            ->url()
                            ->placeholder('https://waze.com/ul/...')
                            ->helperText('Se deixar em branco, o botão Waze abre a navegação direto para o endereço cadastrado.'),
                        Textarea::make('maps_embed_url')
                            ->label('URL de Incorporação do Mapa — iframe src (Opcional)')
                            ->rows(2)
                            ->columnSpanFull()
                            ->placeholder('https://www.google.com/maps/embed?pb=...')
                            ->helperText('No Google Maps, clique em Compartilhar > Incorporar um mapa e cole apenas o endereço que fica dentro de src="...".'),
                    ]),

                Section::make('Redes Sociais')
                    ->columns(2)
                    ->collapsed()
                    ->schema([
                        TextInput::make('instagram_url')
                            ->label('Instagram (URL)')
                            ->url()
                            ->placeholder('https://instagram.com/tobiasveiculos'),
                        TextInput::make('facebook_url')
                            ->label('Facebook (URL)')
                            ->url()
                            ->placeholder('https://facebook.com/tobiasveiculos'),
                    ]),
            ])
            ->statePath('data');
    }

    /** @return array<int, Action> */
    protected function getFormActions(): array
    {
        return [
            Action::make('save')
                ->label('Salvar Configurações da Loja')
                ->submit('save'),
        ];
    }

    public function save(): void
    {
        $state = $this->form->getState();

        $setting = StoreSetting::query()->first();

        if ($setting) {
            $setting->update($state);
        } else {
            StoreSetting::query()->create($state);
        }

        Notification::make()
            ->title('Configurações da loja atualizadas!')
            ->body('As alterações já estão visíveis na vitrine pública.')
            ->success()
            ->send();
    }
}
