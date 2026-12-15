<?php

namespace Tests\Feature;

use App\Filament\Pages\ChatPage;
use App\Livewire\ChatWidget;
use App\Models\ChatMessage;
use App\Models\User;
use App\Notifications\NewChatMessage;
use App\Services\Chat;
use App\Support\Permissions;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    private Chat $chat;

    private User $ana;

    private User $beto;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        Notification::fake();
        $this->chat = app(Chat::class);
        $this->ana = $this->userWithRole(Permissions::ROLE_SUPERIOR, ['name' => 'Ana']);
        $this->beto = $this->userWithRole(Permissions::ROLE_DRIVER, ['name' => 'Beto']);
    }

    public function test_direct_messages_are_private(): void
    {
        $carla = $this->userWithRole(Permissions::ROLE_ADMIN);
        $this->chat->send($this->ana, $this->beto, 'Solo para vos');

        $this->assertCount(1, $this->chat->messages($this->beto, $this->ana, 50));
        $this->assertCount(0, $this->chat->messages($carla, $this->ana, 50));
        $this->assertCount(0, $this->chat->messages($carla, $this->beto, 50));
        $this->assertCount(0, $this->chat->messages($carla, null, 50));

        $this->actingAs($carla);
        Livewire::test(ChatPage::class)
            ->call('open', $this->beto->id)
            ->assertDontSee('Solo para vos');
    }

    public function test_unread_counts_are_cleared_by_reading(): void
    {
        $this->chat->send($this->ana, $this->beto, 'Uno');
        $this->chat->send($this->ana, null, 'Para todos');

        $this->assertSame([$this->ana->id => 1], $this->chat->unreadBySender($this->beto));
        $this->assertSame(2, $this->chat->unreadTotal($this->beto));
        $this->assertSame(0, $this->chat->unreadTotal($this->ana));

        $this->chat->markRead($this->beto, $this->ana);
        $this->chat->markRead($this->beto, null);

        $this->assertSame(0, $this->chat->unreadTotal($this->beto->refresh()));
        $this->assertNotNull(ChatMessage::query()->whereNotNull('recipient_id')->sole()->read_at);
    }

    public function test_offline_recipient_gets_one_email_until_they_read(): void
    {
        $this->chat->send($this->ana, $this->beto, 'Primero');
        $this->chat->send($this->ana, $this->beto, 'Segundo');
        Notification::assertSentToTimes($this->beto, NewChatMessage::class, 1);

        $this->chat->markRead($this->beto, $this->ana);
        $this->chat->send($this->ana, $this->beto, 'Tercero');
        Notification::assertSentToTimes($this->beto, NewChatMessage::class, 2);
    }

    public function test_no_email_when_online_or_in_the_general_channel(): void
    {
        $this->chat->touchPresence($this->beto);

        $this->chat->send($this->ana, $this->beto->refresh(), 'Estás');
        $this->chat->send($this->ana, null, 'Hola a todos');

        Notification::assertNothingSent();
    }

    public function test_email_does_not_include_the_message(): void
    {
        $mail = (new NewChatMessage($this->ana))->toMail($this->beto);

        $this->assertStringContainsString('/admin/mensajes?with='.$this->ana->id, $mail->actionUrl);
        $this->assertStringContainsString('Ana', $mail->subject);
    }

    public function test_presence_expires_and_ends_on_logout(): void
    {
        $updatedAt = $this->ana->updated_at;
        $this->travel(1)->hours();
        $this->chat->touchPresence($this->ana);

        $this->assertTrue($this->ana->refresh()->isOnline());
        $this->assertEquals($updatedAt, $this->ana->updated_at);

        $this->travel(2)->minutes();
        $this->assertFalse($this->ana->isOnline());

        $this->chat->touchPresence($this->ana);
        $this->actingAs($this->ana);
        Auth::logout();
        $this->assertFalse($this->ana->refresh()->isOnline());
    }

    public function test_inactive_users_cannot_send_or_receive(): void
    {
        $gone = $this->userWithRole(Permissions::ROLE_DRIVER, ['is_active' => false]);

        $this->assertNotContains($gone->id, $this->chat->contacts($this->ana)->pluck('id')->all());
        $this->assertThrows(fn () => $this->chat->send($this->ana, $gone, 'Hola'), ValidationException::class);
        $this->assertThrows(fn () => $this->chat->send($gone, $this->ana, 'Hola'), AuthorizationException::class);
        $this->assertThrows(fn () => $this->chat->send(User::factory()->create(), null, 'Hola'), AuthorizationException::class);
    }

    public function test_messages_are_limited_in_size_and_rate(): void
    {
        $this->assertThrows(fn () => $this->chat->send($this->ana, null, '   '), ValidationException::class);
        $this->assertThrows(fn () => $this->chat->send($this->ana, null, str_repeat('a', 2001)), ValidationException::class);

        for ($i = 0; $i < Chat::MESSAGES_PER_MINUTE; $i++) {
            $this->chat->send($this->ana, null, "Mensaje {$i}");
        }

        $this->assertThrows(fn () => $this->chat->send($this->ana, null, 'Uno más'), ValidationException::class);
    }

    public function test_sending_and_receiving_from_the_page(): void
    {
        $this->actingAs($this->ana);

        Livewire::test(ChatPage::class)
            ->assertSee('Canal general')
            ->call('open', $this->beto->id)
            ->set('body', '<b>Hola</b> Beto')
            ->call('send')
            ->assertHasNoErrors()
            ->assertSet('body', '')
            ->assertSee('<b>Hola</b> Beto')
            ->assertDontSeeHtml('<b>Hola</b>');

        $this->actingAs($this->beto);

        Livewire::withQueryParams(['with' => $this->ana->id])
            ->test(ChatPage::class)
            ->assertSee('Beto');

        $this->assertSame(0, $this->chat->unreadTotal($this->beto->refresh()));
    }

    public function test_unknown_recipient_never_falls_back_to_the_general_channel(): void
    {
        $this->actingAs($this->ana);

        Livewire::test(ChatPage::class)
            ->set('with', 999999)
            ->set('body', 'Algo privado')
            ->call('send')
            ->assertHasErrors('body');

        $this->assertSame(0, ChatMessage::query()->count());
    }

    public function test_floating_window_marks_presence_and_shows_unread(): void
    {
        $this->chat->send($this->ana, $this->beto, 'Hola');
        $this->actingAs($this->beto);

        Livewire::test(ChatWidget::class)
            ->assertSee('Chat (1 sin leer)')
            ->assertDontSee('Canal general');

        $this->assertTrue($this->beto->refresh()->isOnline());
        $this->get('/admin/reparaciones')->assertOk()->assertSee('Chat (1 sin leer)');
    }

    public function test_floating_window_reads_only_what_it_shows(): void
    {
        $this->chat->send($this->ana, $this->beto, 'Hola Beto');
        $this->actingAs($this->beto);

        $widget = Livewire::test(ChatWidget::class)
            ->call('toggle')
            ->assertSee('Canal general')
            ->assertDontSee('Hola Beto')
            ->call('refreshChat');
        $this->assertSame(1, $this->chat->unreadTotal($this->beto->refresh()));

        $widget->call('open', $this->ana->id)->assertSee('Hola Beto');
        $this->assertSame(0, $this->chat->unreadTotal($this->beto->refresh()));

        $widget->call('toggle')->assertDontSee('Hola Beto');
        $this->chat->send($this->ana, $this->beto, 'Seguís ahí');
        $widget->call('refreshChat')->assertSee('Chat (1 sin leer)');

        $widget->call('toggle')
            ->set('body', 'Sí')
            ->call('send')
            ->assertHasNoErrors()
            ->assertSee('Seguís ahí');
        $this->assertSame(1, $this->chat->unreadTotal($this->ana->refresh()));
    }

    public function test_floating_window_stays_open_between_pages(): void
    {
        $this->actingAs($this->beto);
        Livewire::test(ChatWidget::class)->call('open', $this->ana->id)->call('toggle');

        Livewire::test(ChatWidget::class)
            ->assertSet('isOpen', true)
            ->assertSet('inConversation', true)
            ->assertSet('with', $this->ana->id);
    }

    public function test_messages_page_has_no_floating_window_but_keeps_presence(): void
    {
        $this->actingAs($this->beto);

        $this->get('/admin/mensajes')->assertOk()->assertSeeLivewire(ChatWidget::class)->assertDontSee('chat-toggle');

        $this->assertTrue($this->beto->refresh()->isOnline());
    }
}
