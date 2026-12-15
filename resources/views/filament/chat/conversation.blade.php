@php($messages = $this->getMessages())

{{-- Stays at the bottom for new messages unless the reader scrolled up. --}}
<div class="chat-messages" aria-live="polite"
    x-data="{ stick: true, toBottom() { this.$el.scrollTop = this.$el.scrollHeight } }"
    x-init="toBottom(); new MutationObserver(() => stick && toBottom()).observe($el, { childList: true, subtree: true })"
    x-on:scroll="stick = $el.scrollHeight - $el.scrollTop - $el.clientHeight < 40"
    x-on:chat-scroll.window="stick = true; $nextTick(() => toBottom())">
    @if ($messages->count() >= $this->limit)
        <x-filament::link tag="button" wire:click="loadOlder">Ver mensajes anteriores</x-filament::link>
    @endif

    @forelse ($messages as $message)
        <div wire:key="message-{{ $message->id }}" @class(['chat-message', 'mine' => $message->sender_id === auth()->id()])>
            @if ($this->with === null && $message->sender_id !== auth()->id())
                <div class="chat-meta">{{ $message->sender->name }}</div>
            @endif
            <div class="chat-body">{{ $message->body }}</div>
            <div class="chat-meta">
                {{ $message->created_at->format('d/m H:i') }}
                @if ($this->with !== null && $message->sender_id === auth()->id())
                    · {{ $message->read_at ? 'Leído' : 'Enviado' }}
                @endif
            </div>
        </div>
    @empty
        <span class="chat-meta">Todavía no hay mensajes.</span>
    @endforelse
</div>

<form class="chat-form" wire:submit="send">
    <textarea wire:model="body" rows="2" maxlength="{{ \App\Services\Chat::MAX_LENGTH }}"
        aria-label="Mensaje" placeholder="Escribí un mensaje (Enter para enviar)"
        x-on:keydown.enter="if (! $event.shiftKey && ! $event.isComposing) { $event.preventDefault(); $wire.send() }"></textarea>
    <x-filament::button type="submit" icon="heroicon-o-paper-airplane">Enviar</x-filament::button>
</form>
@error('body')
    <div class="chat-error" role="alert">{{ $message }}</div>
@enderror
