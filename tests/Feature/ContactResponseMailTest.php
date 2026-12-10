<?php

namespace Tests\Feature;

use App\Mail\ContactResponseMail;
use App\Models\Message;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * An admin answering a contact message writes a title for the reply. It reached
 * the body and never the subject line, so every reply went out under the default
 * subject and the admin's own words were buried in the body.
 */
class ContactResponseMailTest extends TestCase
{
    use RefreshDatabase, Support;

    public function test_the_admin_title_is_the_subject_line(): void
    {
        $mail = new ContactResponseMail('Nadia', 'Your question about the exam', 'Here is the answer.');
        $mail->build();

        $this->assertSame('Your question about the exam', $mail->subject);
    }

    public function test_the_reply_still_shows_the_title_and_body_in_the_message(): void
    {
        $mail = new ContactResponseMail('Nadia', 'Your question about the exam', 'Here is the answer.');
        $html = $mail->render();

        $this->assertStringContainsString('Your question about the exam', $html);
        $this->assertStringContainsString('Here is the answer.', $html);
        $this->assertStringContainsString('Nadia', $html);
    }

    public function test_sending_a_reply_from_the_dashboard_uses_the_typed_title_as_the_subject(): void
    {
        Mail::fake();
        $admin = $this->makeUser('admin');
        $message = Message::create([
            'name' => 'Nadia',
            'email' => 'nadia@example.test',
            'subject' => 'Question',
            'body' => 'When is the next exam?',
        ]);

        $this->actingAs($admin)->post('/dashboard/messages/response/'.$message->id, [
            'title' => 'Answer to your question',
            'body' => 'It is next Sunday.',
        ])->assertRedirect();

        Mail::assertSent(ContactResponseMail::class, function (ContactResponseMail $mail) {
            $mail->build();

            return $mail->subject === 'Answer to your question'
                && $mail->hasTo('nadia@example.test');
        });
    }
}
