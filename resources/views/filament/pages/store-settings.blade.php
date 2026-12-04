<x-filament-panels::page>
    <form wire:submit="save" class="space-y-6">
        {{ $this->form }}

        <div class="flex items-center justify-end gap-3">
            <x-filament::button
                tag="a"
                href="{{ route('catalog.index') }}"
                target="_blank"
                rel="noopener noreferrer"
                color="gray"
                icon="heroicon-o-arrow-top-right-on-square"
            >
                Visualizar na Vitrine
            </x-filament::button>

            <x-filament::button type="submit" icon="heroicon-o-check">
                Salvar Configurações
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
