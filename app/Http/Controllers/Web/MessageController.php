<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Message;
use Illuminate\Http\Request;

/**
 * The student's own side of the conversation.
 *
 * Only messages sent while signed in are linked to an account, so this page
 * shows exactly those, newest first, with the admin answers inside them.
 */
class MessageController extends Controller
{
    public function index(Request $request)
    {
        $data['messages'] = Message::with('replies')
            ->where('user_id', $request->user()->id)
            ->orderByDesc('id')
            ->get();

        return view('web.profile.messages')->with($data);
    }
}
