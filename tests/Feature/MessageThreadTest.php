<?php

namespace Tests\Feature;

use App\Mail\ContactResponseMail;
use App\Models\Message;
use App\Models\MessageReply;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * A contact message sent by a signed-in student is theirs: it carries their
 * account, an admin answer is kept in the site as well as emailed, and the
 * student can read the whole conversation again from their profile.
 */
class MessageThreadTest extends TestCase
{
    use RefreshDatabase, Support;

    private function sendContactForm(array $overrides = [])
    {
        return $this->post('/contact/message/send', $overrides + [
            'name' => 'Visitor',
            'email' => 'visitor@example.test',
            'subject' => 'A question',
            'body' => 'Hello there',
        ]);
    }

    public function test_a_signed_in_sender_gets_the_message_linked_to_their_account(): void
    {
        $student = $this->makeUser('student');

        $this->actingAs($student)->sendContactForm();

        $message = Message::first();
        $this->assertSame($student->id, $message->user_id);
    }

    public function test_a_message_from_a_visitor_is_not_linked_to_any_account(): void
    {
        $this->sendContactForm();

        $this->assertNull(Message::first()->user_id);
    }

    public function test_an_admin_reply_is_kept_in_the_site_and_marks_the_message_answered(): void
    {
        Mail::fake();
        $admin = $this->makeUser('admin');
        $message = Message::create([
            'name' => 'Visitor',
            'email' => 'visitor@example.test',
            'subject' => 'A question',
            'body' => 'Hello there',
        ]);

        $this->actingAs($admin)
            ->post("/dashboard/messages/response/{$message->id}", [
                'title' => 'Re: A question',
                'body' => 'Here is the answer',
            ])
            ->assertRedirect(url("dashboard/messages/show/{$message->id}"));

        $reply = MessageReply::first();
        $this->assertSame($message->id, $reply->message_id);
        $this->assertSame($admin->id, $reply->user_id);
        $this->assertSame('Here is the answer', $reply->body);
        $this->assertNotNull($message->fresh()->answered_at);
        Mail::assertSent(ContactResponseMail::class);
    }

    public function test_a_second_reply_keeps_the_first_answered_time(): void
    {
        Mail::fake();
        $admin = $this->makeUser('admin');
        $message = Message::create([
            'name' => 'Visitor',
            'email' => 'visitor@example.test',
            'body' => 'Hello there',
        ]);

        $this->actingAs($admin)->post("/dashboard/messages/response/{$message->id}", [
            'title' => 'Re: A question',
            'body' => 'First answer',
        ]);
        $firstAnsweredAt = $message->fresh()->answered_at;

        $this->travel(5)->minutes();

        $this->actingAs($admin)->post("/dashboard/messages/response/{$message->id}", [
            'title' => 'Re: A question',
            'body' => 'Second answer',
        ]);

        $this->assertSame(2, $message->replies()->count());
        $this->assertEquals($firstAnsweredAt, $message->fresh()->answered_at);
    }

    public function test_the_admin_page_shows_the_whole_thread(): void
    {
        $admin = $this->makeUser('admin');
        $message = Message::create([
            'name' => 'Visitor',
            'email' => 'visitor@example.test',
            'body' => 'The original question',
        ]);
        MessageReply::create([
            'message_id' => $message->id,
            'user_id' => $admin->id,
            'body' => 'The answer kept in the site',
        ]);
        $message->update(['answered_at' => now()]);

        $this->actingAs($admin)
            ->get("/dashboard/messages/show/{$message->id}")
            ->assertOk()
            ->assertSee('The original question')
            ->assertSee('The answer kept in the site')
            ->assertSee('data-thread-entry="reply"', false);
    }

    public function test_a_student_sees_their_own_conversation_and_nothing_else(): void
    {
        $student = $this->makeUser('student');
        $other = $this->makeUser('student');
        $admin = $this->makeUser('admin');

        $mine = Message::create([
            'user_id' => $student->id,
            'name' => $student->name,
            'email' => $student->email,
            'subject' => 'My own question',
            'body' => 'Body of my own question',
        ]);
        MessageReply::create([
            'message_id' => $mine->id,
            'user_id' => $admin->id,
            'body' => 'Answer meant for me',
        ]);

        Message::create([
            'user_id' => $other->id,
            'name' => $other->name,
            'email' => $other->email,
            'subject' => 'Somebody else question',
            'body' => 'Body of somebody else question',
        ]);

        $this->actingAs($student)
            ->get('/profile/messages')
            ->assertOk()
            ->assertSee('My own question')
            ->assertSee('Answer meant for me')
            ->assertDontSee('Somebody else question');
    }

    public function test_the_messages_page_is_closed_to_a_guest(): void
    {
        $this->get('/profile/messages')->assertRedirect('/login');
    }

    public function test_a_student_without_messages_sees_the_empty_state(): void
    {
        $student = $this->makeUser('student');

        $this->actingAs($student)
            ->get('/profile/messages')
            ->assertOk()
            ->assertSee(__('web.noMyMessages'));
    }
}
