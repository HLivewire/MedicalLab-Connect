<?php

namespace App\Notifications;

use App\Models\JobApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ApplicationStatusChangedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public JobApplication $application,
        public ?string $note = null,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $vacancy = $this->application->jobVacancy?->title ?? 'Job Vacancy';
        $statusLabel = $this->application->status->label();

        $mail = (new MailMessage)
            ->subject("Application Update: {$vacancy} ({$statusLabel})")
            ->greeting('Hello '.$notifiable->name.',')
            ->line("Your application for {$vacancy} has been updated to: {$statusLabel}.");

        if (filled($this->note)) {
            $mail->line('Note: '.$this->note);
        }

        return $mail->action('Track My Applications', route('professional.applications'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $vacancy = $this->application->jobVacancy?->title ?? 'Job Vacancy';
        $statusLabel = $this->application->status->label();

        return [
            'title' => 'Application Status Updated',
            'message' => "{$vacancy} is now {$statusLabel}.".($this->note ? " — {$this->note}" : ''),
            'url' => route('professional.applications'),
            'status' => $this->application->status->badgeClass(),
            'application_id' => $this->application->id,
        ];
    }
}
