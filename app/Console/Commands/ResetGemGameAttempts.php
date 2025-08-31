<?php

namespace App\Console\Commands;

use App\Models\UserGemGame;
use Illuminate\Console\Command;

class ResetGemGameAttempts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'gem-game:reset-attempts';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Reset the daily attempts for the gem game for all users.';

    /**
     * Execute the console command.
     */
    public function handle(): void
    {
        UserGemGame::resetAllDailyAttempts();
        $this->info('Daily gem game attempts have been reset for all users.');
    }
}
