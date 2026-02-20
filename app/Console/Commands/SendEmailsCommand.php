<?php

namespace App\Console\Commands;

use App\Services\UserActivityService;
use Illuminate\Console\Command;

class SendEmailsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'send:activity-email';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send activity emails to users';

    public function __construct(protected UserActivityService $service)
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->service->processActivityUsers();

        $this->info('Email send successfully.');
    }
}
