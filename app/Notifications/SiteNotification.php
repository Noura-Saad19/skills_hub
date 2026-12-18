<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * A notice one reader is sent, in the two languages the site speaks.
 *
 * The words are stored twice, as the catalogue names already are, so the same row
 * reads correctly in whichever language the reader opens the panel in. What the
 * row says is decided here and nowhere else: the panel, the page and the pushed
 * event all read this one array.
 *
 * Every notice goes to the database first and to the browser second. A reader
 * who is not looking at the site still finds it when they come back, and a failed
 * push costs nothing because the row is already written.
 */
abstract class SiteNotification extends Notification
{
    use Queueable;

    /**
     * @return array<int, string>
     */
    public function via($notifiable): array
    {
        return ['database', 'broadcast'];
    }

    /**
     * What the panel and the page draw.
     *
     * @return array<string, mixed>
     */
    public function toArray($notifiable): array
    {
        return [
            'title' => $this->title(),
            'body' => $this->body(),
            'icon' => $this->icon(),
            'url' => $this->url(),
        ];
    }

    /**
     * @return array{en: string, ar: string}
     */
    abstract protected function title(): array;

    /**
     * @return array{en: string, ar: string}
     */
    abstract protected function body(): array;

    /**
     * The name of the icon the panel draws beside it.
     */
    abstract protected function icon(): string;

    abstract protected function url(): string;

    /**
     * A model's name in both languages, for the catalogue rows that store it as
     * JSON. A model without a name() reads its plain name column twice.
     *
     * @return array{en: string, ar: string}
     */
    protected static function bilingual($model, string $column = 'name'): array
    {
        if (method_exists($model, 'name')) {
            return ['en' => (string) $model->name('en'), 'ar' => (string) $model->name('ar')];
        }

        return ['en' => (string) $model->{$column}, 'ar' => (string) $model->{$column}];
    }
}
