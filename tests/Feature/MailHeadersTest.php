<?php

namespace Tests\Feature;

use App\Mail\ContactResponseMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/**
 * What a mail actually carries in its headers.
 *
 * The contact reply puts the admin's own title on the subject line, and that
 * title is often Arabic. The header has to leave as a proper RFC 2047 encoded
 * word, or the client shows a row of boxes. Every mail also has to name the
 * site as its sender, not the framework default.
 */
class MailHeadersTest extends TestCase
{
    use RefreshDatabase, Support;

    protected function setUp(): void
    {
        parent::setUp();
        $this->makeSettings();
    }

    /**
     * The last message that was sent, as Symfony Mailer hands it over.
     *
     * Laravel 9 dropped SwiftMailer, so the test reads the sent message from the
     * array transport instead: the transport keeps Symfony's SentMessage, and the
     * original message inside it is where the headers live.
     *
     * @return \Symfony\Component\Mime\Email
     */
    private function lastMessage()
    {
        $messages = app('mailer')->getSymfonyTransport()->messages();
        $messages = is_array($messages) ? $messages : $messages->all();
        $this->assertNotEmpty($messages, 'no mail was sent');

        return end($messages)->getOriginalMessage();
    }

    /** The From header as [address => name], the shape the old assertion used. */
    private function fromPairs($message): array
    {
        $pairs = [];
        foreach ($message->getFrom() as $address) {
            $pairs[$address->getAddress()] = $address->getName();
        }

        return $pairs;
    }

    public function test_an_arabic_subject_leaves_as_an_encoded_word(): void
    {
        $title = 'عنوان عربي للاختبار';

        Mail::to('student@example.test')->send(new ContactResponseMail('Noura Saad', $title, 'نص الرسالة'));

        // the header as it leaves: Symfony encodes the Arabic subject on the way
        // out, which is exactly what the mail client reads
        $body = $this->lastMessage()->getHeaders()->get('Subject')->getBodyAsString();

        $this->assertStringContainsString('=?utf-8?', strtolower($body), 'the subject is not an encoded word');
        $this->assertSame($title, iconv_mime_decode($body, 0, 'UTF-8'), 'the encoded subject does not decode back to the title');

        // it is encoded once, not twice
        $this->assertStringNotContainsString('=?utf-8?Q?=3D=3Futf-8', $body);
    }

    public function test_the_contact_reply_is_sent_from_the_site_name(): void
    {
        Mail::to('student@example.test')->send(new ContactResponseMail('Noura Saad', 'Reply', 'Body'));

        $from = $this->fromPairs($this->lastMessage());

        $this->assertSame([config('mail.from.address') => config('app.name')], $from);
        $this->assertNotContains(config('app.name'), ['Laravel', 'Example'], 'the sender name is still a framework default');
    }

    public function test_the_verification_mail_is_sent_from_the_site_name(): void
    {
        $this->post('/register', [
            'name' => 'New Student',
            'email' => 'new.student@example.test',
            'password' => 'Student-Pass-2026',
            'password_confirmation' => 'Student-Pass-2026',
        ])->assertSessionHasNoErrors();

        $from = $this->fromPairs($this->lastMessage());

        $this->assertSame([config('mail.from.address') => config('app.name')], $from);
        $this->assertNotContains(config('app.name'), ['Laravel', 'Example'], 'the sender name is still a framework default');
    }

    public function test_the_password_reset_mail_is_sent_from_the_site_name(): void
    {
        $user = $this->makeUser('student');

        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHasNoErrors();

        $from = $this->fromPairs($this->lastMessage());

        $this->assertSame([config('mail.from.address') => config('app.name')], $from);
        $this->assertNotContains(config('app.name'), ['Laravel', 'Example'], 'the sender name is still a framework default');
    }
}
