<?php

namespace Database\Seeders;

use App\Models\Experience;
use App\Models\ExperienceFile;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class ExperienceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create sample experiences for the last 12 months
        for ($i = 0; $i < 12; $i++) {
            $date = Carbon::now()->subMonths($i);
            $startDate = $date->copy()->startOfMonth();
            $endDate = $date->copy()->endOfMonth();
            
            $experience = Experience::create([
                'month' => $date->month,
                'year' => $date->year,
                'date_start' => $startDate,
                'date_end' => $endDate,
                'title' => 'Experience ' . $date->format('F Y'),
                'description' => 'Sample experience description for ' . $date->format('F Y'),
            ]);

            // Add some sample files for each experience
            $sampleFiles = [
                [
                    'file' => 'experiences/images/experience-' . $experience->id . '-1.jpg',
                    'type' => 'image',
                ],
                [
                    'file' => 'experiences/videos/experience-' . $experience->id . '-1.mp4',
                    'type' => 'video',
                ],
            ];

            foreach ($sampleFiles as $fileData) {
                ExperienceFile::create([
                    'experience_id' => $experience->id,
                    'file' => $fileData['file'],
                    'type' => $fileData['type'],
                ]);
            }
        }
    }
}
