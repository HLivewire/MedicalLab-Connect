<?php

namespace App\Console\Commands;

use App\Enums\JobStatus;
use App\Models\JobVacancy;
use Illuminate\Console\Command;

class CloseExpiredVacanciesCommand extends Command
{
    protected $signature = 'vacancies:close-expired';

    protected $description = 'Close open job vacancies whose application deadline has passed';

    public function handle(): int
    {
        $closed = JobVacancy::query()
            ->where('status', JobStatus::Open)
            ->whereDate('application_deadline', '<', today())
            ->update(['status' => JobStatus::Closed]);

        $this->info("Closed {$closed} expired job vacancy(ies).");

        return self::SUCCESS;
    }
}
