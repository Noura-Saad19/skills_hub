<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ContactResponseMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     *
     * @return void
     */

    public $name,$title,$body;

    public function __construct($name,$title,$body)
    {
        $this->name=$name;
        $this->title=$title;
        $this->body=$body;

    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {

        // the admin writes a title for the reply, so that is the subject line; it
        // used to reach the body only and every reply arrived with the default
        return $this->subject($this->title)->view('emails.contact-response');
    }
}
