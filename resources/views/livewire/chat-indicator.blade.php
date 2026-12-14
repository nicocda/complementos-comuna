{{-- keep-alive: someone with the panel open in a background tab is still connected. --}}
<div wire:poll.30s.keep-alive>
    <x-filament::icon-button
        tag="a"
        color="gray"
        icon="heroicon-o-chat-bubble-left-right"
        label="Mensajes{{ $unread > 0 ? ' ('.$unread.' sin leer)' : '' }}"
        :href="\App\Filament\Pages\ChatPage::getUrl()"
        :badge="$unread > 0 ? $unread : null"
    />
</div>
