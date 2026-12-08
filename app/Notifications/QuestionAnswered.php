<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class QuestionAnswered extends Notification
{
    public function __construct(
        public readonly string $actor,
        public readonly string $title,
        public readonly string $url,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, string>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'your_question',
            'actor' => $this->actor,
            'title' => $this->title,
            'url' => $this->url,
            'label' => __('site.notify.kinds.your_question', ['name' => $this->actor]),
        ];
    }
}
