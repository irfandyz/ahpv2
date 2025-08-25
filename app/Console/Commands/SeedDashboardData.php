<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Database\Seeders\DashboardSeeder;

class SeedDashboardData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'dashboard:seed {--fresh : Fresh migration before seeding}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Seed database with sample data for dashboard';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting dashboard data seeding...');

        if ($this->option('fresh')) {
            $this->info('Running fresh migrations...');
            $this->call('migrate:fresh');
        }

        $this->info('Seeding dashboard data...');
        
        try {
            $seeder = new DashboardSeeder();
            $seeder->run();
            
            $this->info('✅ Dashboard data seeded successfully!');
            $this->info('');
            $this->info('Sample data created:');
            $this->info('- 5 Industry Sectors');
            $this->info('- 5 Routes');
            $this->info('- 3 Fleet Types');
            $this->info('- 5 Customers');
            $this->info('- 5 Vendors');
            $this->info('- 5 Fleets');
            $this->info('- 5 Drivers');
            $this->info('- 100 Expeditions with costs');
            $this->info('');
            $this->info('You can now access the dashboard with real data!');
            
        } catch (\Exception $e) {
            $this->error('❌ Error seeding dashboard data: ' . $e->getMessage());
            $this->error('Check your database connection and migrations.');
            return 1;
        }

        return 0;
    }
}
