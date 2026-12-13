<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

class CustomerVerifyEmailNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public User $user,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        if (! $notifiable instanceof User) {
            return (new MailMessage)->line('Invalid recipient.');
        }

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            Carbon::now()->addMinutes(60),
            ['id' => $notifiable->getKey()]
        );

        return (new MailMessage)
            ->subject('Verify Your Email Address - Digital Cafe Online')
            ->greeting('Hello '.$notifiable->name.',')
            ->line('Thank you for registering with Digital Cafe Online.')
            ->line('We have sent a verification link to your registered email address. Please verify your email to activate your account.')
            ->action('Verify Email Address', $verificationUrl)
            ->line('If you did not create an account, you can safely ignore this email.')
            ->line('Regards,<br>Digital Cafe Online Team');
    }

    /**
     * Get the user for the notification.
     */
    public function getUser(): User
    {
        return $this->user;
    }
}
