<?php

namespace App\Console\Commands;

use App\Actions\SyncCustomers;
use App\Clients\Shopify\Client;
use Illuminate\Console\Command;

class SyncCustomersCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sync-customers';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync customers from Shopify to local database';

    /**
     * Execute the console command.
     */
    public function handle(Client $shopify, SyncCustomers $syncCustomers): void
    {
        $this->output->title('Syncing customers from Shopify to local database');
        $progressBar = $this->output->createProgressBar($shopify->customerCount());

        $syncCustomers->execute($progressBar);

        $this->output->info('Customers synced successfully');
    }
}
