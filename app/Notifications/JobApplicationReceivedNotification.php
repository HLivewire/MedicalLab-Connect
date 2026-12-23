<?php

namespace App\Notifications;

use App\Models\JobApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class JobApplicationReceivedNotification extends Notification
{
    use Queueable;

    public function __construct(public JobApplication $application) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $applicant = $this->application->professionalProfile?->user?->name ?? 'A candidate';
        $vacancy = $this->application->jobVacancy?->title ?? 'your job vacancy';

        return (new MailMessage)
            ->subject('New Application: '.$vacancy)
            ->greeting('Hello '.$notifiable->name.',')
            ->line("{$applicant} has applied for {$vacancy}.")
            ->action('Review Applications', route('employer.applications'))
            ->line('Clinical Lab Connect Recruitment Portal');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $applicant = $this->application->professionalProfile?->user?->name ?? 'A candidate';
        $vacancy = $this->application->jobVacancy?->title ?? 'Job Vacancy';

        return [
            'title' => 'New Job Application',
            'message' => "{$applicant} applied for {$vacancy}.",
            'url' => route('employer.applications'),
            'status' => 'info',
            'application_id' => $this->application->id,
        ];
    }
}
