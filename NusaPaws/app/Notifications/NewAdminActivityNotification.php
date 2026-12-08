<?php

namespace App\Notifications;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as NotificationFacade;

class NewAdminActivityNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public string $title,
        public string $message,
        public string $code,
        public string $activityType,
        public string $url,
        public float $amount,
    ) {
        //
    }

    /**
     * Dispatch a new activity notification to all administrator accounts.
     */
    public static function notifyAdmins(
        string $title,
        string $message,
        string $code,
        string $activityType,
        string $url,
        float $amount,
    ): void {
        $admins = User::query()
            ->where('role', UserRole::Admin)
            ->get();

        if ($admins->isEmpty()) {
            return;
        }

        NotificationFacade::send(
            $admins,
            new self($title, $message, $code, $activityType, $url, $amount)
        );
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'code' => $this->code,
            'activity_type' => $this->activityType,
            'url' => $this->url,
            'amount' => $this->amount,
        ];
    }
}
