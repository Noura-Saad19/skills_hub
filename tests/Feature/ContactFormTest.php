<?php

namespace Tests\Feature;

use App\Models\Message;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactFormTest extends TestCase
{
    use RefreshDatabase;

    private function valid(): array
    {
        return [
            'name' => 'Sample Visitor',
            'email' => 'visitor@example.test',
            'subject' => 'Hello',
            'body' => 'A synthetic message for the test.',
        ];
    }

    public function test_a_valid_message_is_stored_without_an_account()
    {
        $this->post('/contact/message/send', $this->valid())->assertRedirect();

        $this->assertDatabaseHas('messages', [
            'email' => 'visitor@example.test',
            'body' => 'A synthetic message for the test.',
        ]);
    }

    public function test_an_invalid_message_is_rejected_and_nothing_is_stored()
    {
        $data = $this->valid();
        $data['email'] = 'not-an-email';
        $data['body'] = '';

        $this->post('/contact/message/send', $data)
            ->assertRedirect(url('contact'))
            ->assertSessionHasErrors(['email', 'body']);

        $this->assertSame(0, Message::count());
    }

    public function test_the_form_is_rate_limited()
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/contact/message/send', $this->valid())->assertRedirect();
        }

        $this->post('/contact/message/send', $this->valid())->assertStatus(429);
    }
}
