<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\ContactResponseMail;
use App\Models\Message;
use App\Models\MessageReply;
use Illuminate\Http\Request;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use App\Notifications\MessageAnswered;
use App\Support\NotificationAudience;

class MessageController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->get('q', ''));

        $messages = Message::query();

        if ($search !== '') {
            $messages->where(function ($query) use ($search) {
                $query->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')
                    ->orWhere('subject', 'like', '%'.$search.'%');
            });
        }

        $data['messages'] = $messages->orderBy('id', 'DESC')->paginate(10)->withQueryString();
        $data['search'] = $search;

        return view('admin.messages.index')->with($data);
    }

    public function show(Message $message)
    {
        // opening the message is what marks it read; the badge and the list
        // both read this column
        if ($message->isUnread()) {
            $message->update(['read_at' => now()]);
        }

        $data['messages'] = $message;
        return view('admin.messages.show')->with($data);
    }

    public function response(Message $message, Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'body' => 'required|string',
        ]);

        $receiverName = $message->name;
        $receiverMail = $message->email;

        // the same words are kept in the site as well as sent, so the student
        // can read the answer again on their own page
        MessageReply::create([
            'message_id' => $message->id,
            'user_id' => $request->user() ? $request->user()->id : null,
            'body' => $request->body,
        ]);

        // answered is set on the first reply and then left alone, so it means
        // "somebody answered this", not "the last thing that happened"
        if (! $message->isAnswered()) {
            $message->update(['answered_at' => now()]);
        }

        // the bell: the answer is on the site, so the student who wrote the message
        // is told it is there. A visitor who wrote without signing in has no account
        // to tell, and is answered by email alone.
        if ($message->user_id) {
            NotificationAudience::send(\App\Models\User::find($message->user_id), new MessageAnswered($message));
        }

        Mail::to($receiverMail)->send(new ContactResponseMail
        ($receiverName, $request->title, $request->body));

        return redirect(url("dashboard/messages/show/{$message->id}"))
            ->with('success', __('admin.replyStored'));
    }
}
