<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    use HasFactory;
    protected $guarded = [
        'id',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'read_at' => 'datetime',
        'answered_at' => 'datetime',
    ];

    /**
     * The account that sent the message, when it was sent while signed in. A
     * visitor who is not signed in leaves this null and is answered by email
     * only, which is how the form worked before the thread existed.
     */
    public function sender()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * The admin answers, oldest first, which is the order they are read in.
     */
    public function replies()
    {
        return $this->hasMany(MessageReply::class)->orderBy('id');
    }

    /**
     * Messages nobody has opened yet: what the dashboard badge counts and what
     * the list marks.
     */
    public function scopeUnread($query)
    {
        return $query->whereNull('read_at');
    }

    public function isUnread(): bool
    {
        return $this->read_at === null;
    }

    /**
     * Answered means an admin wrote at least one reply inside the site. It is a
     * separate column from read_at on purpose: opening a message is not the
     * same act as answering it.
     */
    public function isAnswered(): bool
    {
        return $this->answered_at !== null;
    }
}
