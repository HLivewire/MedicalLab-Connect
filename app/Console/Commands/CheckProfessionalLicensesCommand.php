<?php

namespace App\Console\Commands;

use App\Enums\LicenseStatus;
use App\Models\ProfessionalLicense;
use App\Notifications\LicenseExpiryReminderNotification;
use Illuminate\Console\Command;

class CheckProfessionalLicensesCommand extends Command
{
    protected $signature = 'licenses:check-expiry';

    protected $description = 'Mark expired professional licences and send automated 90/60/30/7-day expiry reminders';

    public function handle(): int
    {
        $expiredCount = 0;
        $remindedCount = 0;

        // 1. Auto-expire active licences past expiry_date
        $pastDue = ProfessionalLicense::query()
            ->with('professionalProfile.user')
            ->where('status', LicenseStatus::Active)
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<', today())
            ->get();

        foreach ($pastDue as $license) {
            $license->update([
                'status' => LicenseStatus::Expired,
                'last_reminder_days' => 0,
            ]);

            $license->professionalProfile?->update(['is_verified' => false]);

            if ($user = $license->professionalProfile?->user) {
                $user->notify(new LicenseExpiryReminderNotification($license, 0));
            }

            $expiredCount++;
        }

        // 2. Send tiered reminders (90, 60, 30, 7 days remaining)
        $thresholds = [90, 60, 30, 7];

        $activeUpcoming = ProfessionalLicense::query()
            ->with('professionalProfile.user')
            ->where('status', LicenseStatus::Active)
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '>=', today())
            ->whereDate('expiry_date', '<=', today()->addDays(90))
            ->get();

        foreach ($activeUpcoming as $license) {
            $daysLeft = $license->daysUntilExpiry();
            if ($daysLeft === null) {
                continue;
            }

            $matchedThreshold = null;
            foreach ($thresholds as $t) {
                if ($daysLeft <= $t) {
                    $matchedThreshold = $t;
                }
            }

            if ($matchedThreshold !== null && ($license->last_reminder_days === null || $license->last_reminder_days > $matchedThreshold)) {
                if ($user = $license->professionalProfile?->user) {
                    $user->notify(new LicenseExpiryReminderNotification($license, $daysLeft));
                }

                $license->update(['last_reminder_days' => $matchedThreshold]);
                $remindedCount++;
            }
        }

        $this->info("Processed licences: {$expiredCount} expired, {$remindedCount} reminders sent.");

        return self::SUCCESS;
    }
}
