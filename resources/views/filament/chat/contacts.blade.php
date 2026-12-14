{{-- "$current" tells whether one of these conversations is the one on screen. --}}
@php
    $chat = app(\App\Services\Chat::class);
    $unread = $chat->unreadBySender(auth()->user());
    $unreadGeneral = $chat->unreadInGeneral(auth()->user());
@endphp

<button type="button" class="chat-contact" wire:click="open(null)" aria-current="{{ $current && $this->with === null ? 'true' : 'false' }}">
    <x-filament::icon icon="heroicon-o-user-group" style="width: 1rem; height: 1rem;" />
    <span class="chat-name">Canal general</span>
    @if ($unreadGeneral > 0)
        <span class="chat-unread">{{ $unreadGeneral }}</span>
    @endif
</button>

@foreach ($this->getContacts() as $contact)
    <button type="button" class="chat-contact" wire:key="contact-{{ $contact->id }}"
        wire:click="open({{ $contact->id }})" aria-current="{{ $current && $this->with === $contact->id ? 'true' : 'false' }}">
        <span @class(['chat-dot', 'online' => $contact->isOnline()]) title="{{ $contact->isOnline() ? 'Conectado' : 'Desconectado' }}"></span>
        <span class="chat-name">{{ $contact->name }}</span>
        @if ($unread[$contact->id] ?? 0)
            <span class="chat-unread">{{ $unread[$contact->id] }}</span>
        @endif
    </button>
@endforeach
