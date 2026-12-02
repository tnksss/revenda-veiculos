<x-mail::message>
# {{ $assignee ? "Novo atendimento para {$assignee->name}" : 'Nova proposta recebida na vitrine' }}

@if($assignee)
Olá, **{{ $assignee->name }}**! Este cliente foi direcionado para você pela distribuição automática da **Tobias Veículos**.
@else
Um cliente acabou de enviar interesse pelo site da **Tobias Veículos**.
@endif

<x-mail::panel>
**Cliente:** {{ $lead->name }}  
**Telefone / WhatsApp:** {{ $lead->phone }}  
@if($lead->email)
**E-mail:** {{ $lead->email }}  
@endif
@if($assignee)
**Consultor responsável:** {{ $assignee->name }}  
@endif
**Veículo de interesse:** {{ $vehicle ? "{$vehicle->brand} {$vehicle->model} ({$vehicle->year_model})" : 'Contato Geral' }}  
@if($vehicle?->price)
**Valor anunciado:** R$ {{ number_format((float) $vehicle->price, 2, ',', '.') }}  
@endif
**Simulação de financiamento:** {{ $lead->wants_financing ? 'Sim' : 'Não' }}  
**Veículo na troca:** {{ $lead->has_trade_in ? 'Sim' : 'Não' }}
</x-mail::panel>

@if($lead->message)
**Mensagem do cliente:**
> {{ $lead->message }}
@endif

<x-mail::button :url="$whatsappUrl" color="success">
Chamar Cliente no WhatsApp Agora
</x-mail::button>

<x-mail::button :url="$adminUrl">
Abrir Lead no Painel Administrativo
</x-mail::button>

Atenciosamente,  
**{{ config('app.name', 'Tobias Veículos') }}**
</x-mail::message>
