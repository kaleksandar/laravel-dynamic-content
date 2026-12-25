<?php

namespace DynamicContent\Notifications;

use DynamicContent\Support\LinkManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class UserInvitation extends Notification
{
    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(Model $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(Model $notifiable): MailMessage
    {
        $app = config('app.name');

        return (new MailMessage)
            ->subject(__('dynamic-content::mail.invitation.subject', ['app' => $app]))
            ->greeting(__('dynamic-content::mail.invitation.greeting', ['name' => $notifiable->name]))
            ->line(__('dynamic-content::mail.invitation.intro', ['app' => $app]))
            ->action(__('dynamic-content::mail.invitation.action'), $notifiable->invitationUrl())
            ->line(trans_choice('dynamic-content::mail.invitation.expires', LinkManager::userModel()::invitationDays()))
            ->line(__('dynamic-content::mail.invitation.ignore'));
    }
}
