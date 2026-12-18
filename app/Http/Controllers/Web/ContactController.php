<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Models\Setting;
use \Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;
use App\Notifications\MessageReceived;
use App\Support\NotificationAudience;

class ContactController extends Controller
{
    public function index()
    {
        $data['sett'] = Setting::select('email', 'phone')->first();
        return view('web.contact.index')->with($data);
    }

    public function send(Request $request)
    {
        $validator =  Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'subject' => 'nullable|string|max:255',
            'body' => 'required|string|max:5000'
        ]);
        if ($validator->fails()) {
            $errors = $validator->errors();
            return redirect(url('contact'))->withErrors($errors)->withInput();
        }
        $message = Message::create([
            // a signed-in sender keeps the message in their own thread; a
            // visitor stays anonymous and is answered by email only
            'user_id' => $request->user() ? $request->user()->id : null,
            'name' => $request->name,
            'email' => $request->email,
            'subject' => $request->subject,
            'body' => $request->body,
        ]);
        // the bell: the people who answer the site's messages are told one arrived
        NotificationAudience::send(NotificationAudience::admins(), new MessageReceived($message));

        $request->session()->flash('success', __('web.msgSent'));
        return back();
    }
}
