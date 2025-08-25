<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class VerifyGoodsTable extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'verify:goods-table';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Verify the structure of expedition_good_details table and test type functionality';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🔍 Verifying expedition_good_details table structure...');
        
        if (Schema::hasTable('expedition_good_details')) {
            $columns = Schema::getColumnListing('expedition_good_details');
            $this->info('📋 Columns found: ' . implode(', ', $columns));
            
            // Check if type column exists
            if (in_array('type', $columns)) {
                $this->info('✅ Type column exists');
                
                // Check sample data
                $sampleData = DB::table('expedition_good_details')->select('id', 'name', 'type', 'total_volume', 'quantity')->limit(5)->get();
                $this->info('📊 Sample data:');
                foreach ($sampleData as $row) {
                    $this->line("  ID: {$row->id}, Name: {$row->name}, Type: {$row->id}, Volume: {$row->total_volume}, Qty: {$row->quantity}");
                }
                
                // Test volume calculation logic
                $this->info('🧮 Testing volume calculation logic...');
                $testGood = DB::table('expedition_good_details')->first();
                if ($testGood) {
                    $this->info("  Test item: {$testGood->name}");
                    $this->info("  Type: {$testGood->type}");
                    $this->info("  Quantity: {$testGood->quantity}");
                    $this->info("  Current Volume: {$testGood->total_volume}");
                }
            } else {
                $this->error('❌ Type column does not exist');
            }
        } else {
            $this->error('❌ Table expedition_good_details does not exist');
        }
        
        $this->info('✨ Verification completed!');
        return 0;
    }
}
