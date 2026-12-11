<?php

namespace Tests\Feature;

use App\Models\Message;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A contact message is unread until an admin opens it.
 *
 * The badge in the sidebar counts them and disappears when there are none, the
 * list marks them, and opening one is what clears it.
 */
class MessageBadgeTest extends TestCase
{
    use RefreshDatabase, Support;

    private function message(array $overrides = []): Message
    {
        return Message::create($overrides + [
            'name' => 'Visitor',
            'email' => 'visitor@example.test',
            'subject' => 'A question',
            'body' => 'Hello',
        ]);
    }

    public function test_the_sidebar_badge_counts_the_unread_messages(): void
    {
        $admin = $this->makeUser('admin');
        $this->message();
        $this->message();

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('data-unread-messages="2"', false);
    }

    public function test_opening_a_message_marks_it_read_and_the_badge_drops(): void
    {
        $admin = $this->makeUser('admin');
        $first = $this->message();
        $this->message();

        $this->assertNull($first->fresh()->read_at);

        $this->actingAs($admin)->get('/dashboard/messages/show/'.$first->id)->assertOk();

        $this->assertNotNull($first->fresh()->read_at, 'opening the message marked it read');

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('data-unread-messages="1"', false);
    }

    public function test_there_is_no_badge_when_every_message_is_read(): void
    {
        $admin = $this->makeUser('admin');
        $message = $this->message();

        $this->actingAs($admin)->get('/dashboard/messages/show/'.$message->id)->assertOk();

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertDontSee('data-unread-messages', false);
    }

    public function test_the_list_marks_the_unread_rows(): void
    {
        $admin = $this->makeUser('admin');
        $unread = $this->message();
        $read = $this->message(['name' => 'Earlier', 'subject' => 'Old one']);
        $read->update(['read_at' => now()]);

        $page = $this->actingAs($admin)->get('/dashboard/messages')->assertOk();

        $page->assertSee('data-unread-message="'.$unread->id.'"', false);
        $page->assertDontSee('data-unread-message="'.$read->id.'"', false);
    }

    public function test_the_demo_reset_leaves_no_unread_messages(): void
    {
        config(['demo.enabled' => true]);
        $this->makeSettings();
        $this->message();

        $this->artisan('skills-hub:demo-reset')->assertExitCode(0);

        $this->assertSame(0, Message::count());
        $this->assertSame(0, Message::unread()->count());
    }
}
