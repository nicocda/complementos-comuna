{{-- keep-alive: someone with the panel open in a background tab is still connected. --}}
<div wire:poll.15s.keep-alive>
    @if ($visible)
        @include('filament.chat.styles')

        <style>
            .chat-widget { position: fixed; right: 1rem; bottom: 1rem; z-index: 30; display: flex; flex-direction: column; align-items: flex-end; gap: .75rem; }
            .chat-panel { display: flex; flex-direction: column; width: min(22rem, calc(100vw - 2rem)); height: min(30rem, calc(100vh - 10rem)); background: #fff; box-shadow: 0 .75rem 2rem rgb(0 0 0 / .25); }
            .dark .chat-panel { background: rgb(24 24 27); }
            .chat-panel .chat-header { display: flex; align-items: center; gap: .5rem; padding: .5rem .75rem; }
            .chat-panel .chat-list { flex: 1; min-height: 0; }
            .chat-panel .chat-messages { min-height: 0; }
            .chat-toggle { position: relative; display: grid; place-items: center; width: 3.25rem; height: 3.25rem; border-radius: 50%; background: rgb(37 99 235); color: #fff; box-shadow: 0 .5rem 1.25rem rgb(0 0 0 / .3); }
            .chat-toggle .chat-unread { position: absolute; top: -.2rem; right: -.2rem; background: rgb(220 38 38); line-height: 1.25rem; }
            /* Room to scroll the last row of a page above the button. */
            .fi-main { padding-bottom: 5rem; }
        </style>

        <div class="chat-widget">
            @if ($isOpen)
                <section class="chat-box chat-panel" aria-label="Chat" wire:key="chat-panel"
                    x-data="{
                        timer: null,
                        refresh() { document.visibilityState === 'visible' && $wire.refreshChat() },
                        init() { this.refresh(); this.timer = setInterval(() => this.refresh(), 4000) },
                        destroy() { clearInterval(this.timer) },
                    }"
                    x-on:keydown.escape="$wire.toggle()">
                    <header class="chat-header">
                        @if ($inConversation)
                            <x-filament::icon-button color="gray" icon="heroicon-o-arrow-left" label="Ver conversaciones" wire:click="showList" />
                            <span class="chat-name">@include('filament.chat.title')</span>
                        @else
                            <span class="chat-name">Mensajes</span>
                        @endif

                        <x-filament::icon-button color="gray" icon="heroicon-o-arrows-pointing-out" label="Abrir en grande" tag="a"
                            :href="\App\Filament\Pages\ChatPage::getUrl($inConversation && $this->with !== null ? ['with' => $this->with] : [])" />
                        <x-filament::icon-button color="gray" icon="heroicon-o-minus" label="Minimizar" wire:click="toggle" />
                    </header>

                    @if ($inConversation)
                        @include('filament.chat.conversation')
                    @else
                        <div class="chat-list">
                            @include('filament.chat.contacts', ['current' => false])
                        </div>
                    @endif
                </section>
            @endif

            <button type="button" class="chat-toggle" wire:click="toggle" aria-expanded="{{ $isOpen ? 'true' : 'false' }}"
                aria-label="Chat{{ $unread > 0 ? ' ('.$unread.' sin leer)' : '' }}">
                <x-filament::icon icon="heroicon-o-chat-bubble-left-right" style="width: 1.5rem; height: 1.5rem;" />
                @if ($unread > 0)
                    <span class="chat-unread">{{ $unread }}</span>
                @endif
            </button>
        </div>
    @endif
</div>
