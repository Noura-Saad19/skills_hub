<?php

namespace App\Events;

use App\Models\Exam;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ExamAddedEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * The exam the admin just published.
     *
     * @var \App\Models\Exam
     */
    public $exam;

    /**
     * Create a new event instance.
     *
     * @return void
     */
    public function __construct(Exam $exam)
    {
        $this->exam = $exam;
    }

    /**
     * The channel is private: only a signed-in student is authorized to
     * subscribe, so an anonymous visitor cannot listen in.
     *
     * @return \Illuminate\Broadcasting\PrivateChannel
     */
    public function broadcastOn()
    {
        return new PrivateChannel('notifications-channel');
    }

    public function broadcastAs()
    {
        return 'exam-added';
    }

    /**
     * What the public site needs to show the toast and open the exam.
     *
     * @return array
     */
    public function broadcastWith()
    {
        return [
            'id' => $this->exam->id,
            'url' => url("exams/show/{$this->exam->id}"),
            'title' => [
                'en' => $this->exam->name('en'),
                'ar' => $this->exam->name('ar'),
            ],
        ];
    }
}
