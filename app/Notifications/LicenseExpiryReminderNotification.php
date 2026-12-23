<?php

namespace App\Notifications;

use App\Models\ProfessionalLicense;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LicenseExpiryReminderNotification extends Notification
{
    use Queueable;

    public function __construct(
        public ProfessionalLicense $license,
        public int $daysRemaining,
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
        $subject = $this->daysRemaining <= 0
            ? 'Action Required: Your Professional Licence Has Expired'
            : "Reminder: Your Professional Licence Expires in {$this->daysRemaining} Day(s)";

        $line = $this->daysRemaining <= 0
            ? "Your licence ({$this->license->registration_number}) expired on {$this->license->expiry_date?->format('d M Y')}. Please upload your renewed licence to keep your verified status active."
            : "Your licence ({$this->license->registration_number}) will expire on {$this->license->expiry_date?->format('d M Y')} ({$this->daysRemaining} day(s) remaining). Renew early to avoid disruption to job applications.";

        return (new MailMessage)
            ->subject($subject)
            ->greeting('Hello '.$notifiable->name.',')
            ->line($line)
            ->action('Update Licence Details', route('professional.licenses'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $isExpired = $this->daysRemaining <= 0;

        return [
            'title' => $isExpired ? 'Professional Licence Expired' : 'Licence Expiry Reminder',
            'message' => $isExpired
                ? "Licence {$this->license->registration_number} has expired. Upload your renewed licence."
                : "Licence {$this->license->registration_number} expires in {$this->daysRemaining} day(s) ({$this->license->expiry_date?->format('d M Y')}).",
            'url' => route('professional.licenses'),
            'status' => $isExpired ? 'er' : 'wr',
            'license_id' => $this->license->id,
        ];
    }
}
