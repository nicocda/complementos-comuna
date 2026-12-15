<?php

namespace App\Filament\Pages;

use App\Livewire\Concerns\HandlesConversation;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;

class ChatPage extends Page
{
    use HandlesConversation;

    protected static ?string $slug = 'mensajes';

    protected static ?string $title = 'Mensajes';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?int $navigationSort = -1;

    protected string $view = 'filament.pages.chat';

    /** Id of the person being written to; null is the general channel. */
    #[Url(as: 'with')]
    public ?int $with = null;

    public function mount(): void
    {
        $this->markRead();
    }
}
