<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\ContactResponseMail;
use App\Models\Message;
use App\Models\MessageReply;
use Illuminate\Http\Request;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;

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

        Mail::to($receiverMail)->send(new ContactResponseMail
        ($receiverName, $request->title, $request->body));

        return redirect(url("dashboard/messages/show/{$message->id}"))
            ->with('success', __('admin.replyStored'));
    }
}
