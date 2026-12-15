<x-filament-panels::page>
    @include('filament.chat.styles')

    <style>
        .chat { display: grid; grid-template-columns: 16rem 1fr; gap: 1rem; height: calc(100vh - 14rem); min-height: 24rem; }
        @media (max-width: 48rem) { .chat { grid-template-columns: 1fr; grid-template-rows: 10rem 1fr; } }
    </style>

    {{-- Refreshes only while the tab is visible, so messages are not marked as read unseen. --}}
    <div class="chat"
        x-data="{ timer: null }"
        x-init="timer = setInterval(() => document.visibilityState === 'visible' && $wire.refreshChat(), 4000)"
        x-on:livewire:navigating.window="clearInterval(timer)">
        <aside class="chat-box chat-list" aria-label="Conversaciones">
            @include('filament.chat.contacts', ['current' => true])
        </aside>

        <section class="chat-box">
            <header class="chat-header">
                @include('filament.chat.title')
            </header>

            @include('filament.chat.conversation')
        </section>
    </div>
</x-filament-panels::page>
