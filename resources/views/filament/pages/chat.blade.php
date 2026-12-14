<x-filament-panels::page>
    {{-- Plain CSS: the panel ships precompiled styles, so new utility classes would not exist. --}}
    <style>
        .chat { display: grid; grid-template-columns: 16rem 1fr; gap: 1rem; height: calc(100vh - 14rem); min-height: 24rem; }
        @media (max-width: 48rem) { .chat { grid-template-columns: 1fr; grid-template-rows: 10rem 1fr; } }
        .chat-box { display: flex; flex-direction: column; min-height: 0; border: 1px solid rgb(127 127 127 / .25); border-radius: .75rem; }
        .chat-list { overflow-y: auto; padding: .5rem; }
        .chat-contact { display: flex; width: 100%; align-items: center; gap: .5rem; padding: .5rem .75rem; border-radius: .5rem; text-align: start; font-size: .875rem; }
        .chat-contact:hover { background: rgb(127 127 127 / .12); }
        .chat-contact[aria-current="true"] { background: rgb(59 130 246 / .18); font-weight: 600; }
        .chat-name { flex: 1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .chat-dot { flex: none; width: .6rem; height: .6rem; border-radius: 50%; background: rgb(161 161 170 / .5); }
        .chat-dot.online { background: rgb(34 197 94); }
        .chat-unread { min-width: 1.25rem; padding: 0 .35rem; border-radius: 1rem; background: rgb(37 99 235); color: #fff; font-size: .75rem; text-align: center; }
        .chat-header { padding: .75rem 1rem; border-bottom: 1px solid rgb(127 127 127 / .25); font-weight: 600; }
        .chat-messages { flex: 1; overflow-y: auto; display: flex; flex-direction: column; gap: .5rem; padding: 1rem; }
        .chat-message { align-self: flex-start; max-width: min(34rem, 85%); padding: .5rem .75rem; border-radius: .75rem; background: rgb(127 127 127 / .14); font-size: .875rem; }
        .chat-message.mine { align-self: flex-end; background: rgb(59 130 246 / .22); }
        .chat-body { white-space: pre-wrap; overflow-wrap: anywhere; }
        .chat-meta { opacity: .65; font-size: .7rem; }
        .chat-form { display: flex; gap: .5rem; align-items: flex-end; padding: .75rem; border-top: 1px solid rgb(127 127 127 / .25); }
        .chat-form textarea { flex: 1; resize: none; border-radius: .5rem; border: 1px solid rgb(127 127 127 / .4); background: transparent; padding: .5rem .75rem; font-size: .875rem; }
        .chat-error { padding: 0 .75rem .5rem; color: rgb(220 38 38); font-size: .8rem; }
    </style>

    @php
        $chat = app(\App\Services\Chat::class);
        $me = auth()->user();
        $other = $this->other();
        $unread = $chat->unreadBySender($me);
        $unreadGeneral = $chat->unreadInGeneral($me);
    @endphp

    {{-- Refreshes only while the tab is visible, so messages are not marked as read unseen. --}}
    <div class="chat"
        x-data="{ timer: null }"
        x-init="timer = setInterval(() => document.visibilityState === 'visible' && $wire.refreshChat(), 4000)"
        x-on:livewire:navigating.window="clearInterval(timer)">
        <aside class="chat-box chat-list" aria-label="Conversaciones">
            <button type="button" class="chat-contact" wire:click="open(null)" aria-current="{{ $with === null ? 'true' : 'false' }}">
                <x-filament::icon icon="heroicon-o-user-group" style="width: 1rem; height: 1rem;" />
                <span class="chat-name">Canal general</span>
                @if ($unreadGeneral > 0)
                    <span class="chat-unread">{{ $unreadGeneral }}</span>
                @endif
            </button>

            @foreach ($this->getContacts() as $contact)
                <button type="button" class="chat-contact" wire:key="contact-{{ $contact->id }}"
                    wire:click="open({{ $contact->id }})" aria-current="{{ $with === $contact->id ? 'true' : 'false' }}">
                    <span @class(['chat-dot', 'online' => $contact->isOnline()]) title="{{ $contact->isOnline() ? 'Conectado' : 'Desconectado' }}"></span>
                    <span class="chat-name">{{ $contact->name }}</span>
                    @if ($unread[$contact->id] ?? 0)
                        <span class="chat-unread">{{ $unread[$contact->id] }}</span>
                    @endif
                </button>
            @endforeach
        </aside>

        <section class="chat-box">
            <header class="chat-header">
                @if ($with === null)
                    Canal general
                @else
                    {{ $other?->name ?? 'Usuario inexistente' }}
                    <span class="chat-meta">{{ $other?->isOnline() ? 'conectado' : 'desconectado' }}</span>
                @endif
            </header>

            @php($messages = $this->getMessages())

            {{-- Stays at the bottom for new messages unless the reader scrolled up. --}}
            <div class="chat-messages" aria-live="polite"
                x-data="{ stick: true, toBottom() { this.$el.scrollTop = this.$el.scrollHeight } }"
                x-init="toBottom(); new MutationObserver(() => stick && toBottom()).observe($el, { childList: true, subtree: true })"
                x-on:scroll="stick = $el.scrollHeight - $el.scrollTop - $el.clientHeight < 40"
                x-on:chat-scroll.window="stick = true; $nextTick(() => toBottom())">
                @if ($messages->count() >= $limit)
                    <x-filament::link tag="button" wire:click="loadOlder">Ver mensajes anteriores</x-filament::link>
                @endif

                @forelse ($messages as $message)
                    <div wire:key="message-{{ $message->id }}" @class(['chat-message', 'mine' => $message->sender_id === $me->id])>
                        @if ($with === null && $message->sender_id !== $me->id)
                            <div class="chat-meta">{{ $message->sender->name }}</div>
                        @endif
                        <div class="chat-body">{{ $message->body }}</div>
                        <div class="chat-meta">
                            {{ $message->created_at->format('d/m H:i') }}
                            @if ($with !== null && $message->sender_id === $me->id)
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
        </section>
    </div>
</x-filament-panels::page>
