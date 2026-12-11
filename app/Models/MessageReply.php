<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One answer an admin wrote to a contact message.
 *
 * The conversation is read oldest first, so the reply order is the write order.
 */
class MessageReply extends Model
{
    protected $guarded = [
        'id',
        'created_at',
        'updated_at',
    ];

    public function message()
    {
        return $this->belongsTo(Message::class);
    }

    /**
     * The admin who wrote it. Null once that account is gone, which is why the
     * thread falls back to a plain label instead of a name.
     */
    public function author()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
