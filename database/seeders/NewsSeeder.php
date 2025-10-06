<?php

namespace Database\Seeders;

use App\Models\News;
use App\Models\NewsFile;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class NewsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $newsData = [
            [
                'title' => 'New Logistics Partnership Announced',
                'content' => '<p>We are excited to announce a new strategic partnership with leading logistics companies to enhance our service delivery across Southeast Asia.</p><p>This partnership will allow us to expand our reach and provide better services to our customers in the region.</p>',
                'date' => '2025-10-06',
                'author' => 'John Smith',
                'status' => 'published',
                'is_featured' => true,
            ],
            [
                'title' => 'Fleet Expansion Update',
                'content' => '<p>Our fleet expansion program is progressing well with 15 new vehicles added this quarter.</p><p>These additions will help us meet the growing demand for our transportation services.</p>',
                'date' => '2025-10-05',
                'author' => 'Sarah Johnson',
                'status' => 'published',
                'is_featured' => false,
            ],
            [
                'title' => 'Technology Integration in Logistics',
                'content' => '<p>We are implementing new technology solutions to improve our logistics operations and customer experience.</p><p>This includes real-time tracking, automated scheduling, and digital documentation.</p>',
                'date' => '2025-10-04',
                'author' => 'Mike Chen',
                'status' => 'draft',
                'is_featured' => false,
            ],
            [
                'title' => 'Sustainability Initiatives',
                'content' => '<p>Our company is committed to sustainable logistics practices and reducing our carbon footprint.</p><p>We are investing in eco-friendly vehicles and optimizing routes for better fuel efficiency.</p>',
                'date' => '2025-10-03',
                'author' => 'Lisa Wang',
                'status' => 'published',
                'is_featured' => true,
            ],
            [
                'title' => 'Customer Service Excellence',
                'content' => '<p>We are proud to announce that our customer service team has achieved a 98% satisfaction rating this quarter.</p><p>This reflects our commitment to providing excellent service to all our customers.</p>',
                'date' => '2025-10-02',
                'author' => 'David Lee',
                'status' => 'published',
                'is_featured' => false,
            ],
            [
                'title' => 'New Warehouse Facility',
                'content' => '<p>Construction of our new warehouse facility is complete and operations will begin next month.</p><p>This facility will significantly increase our storage capacity and improve our distribution network.</p>',
                'date' => '2025-10-01',
                'author' => 'Anna Rodriguez',
                'status' => 'draft',
                'is_featured' => false,
            ]
        ];

        foreach ($newsData as $data) {
            $news = News::create($data);
            
            // Add some sample files for featured news
            if ($news->is_featured) {
                $sampleFiles = [
                    [
                        'file' => 'news/images/partnership-announcement.jpg',
                        'original_name' => 'partnership-announcement.jpg',
                        'alt_text' => 'Partnership announcement event',
                        'type' => 'image',
                        'sort_order' => 0,
                    ],
                    [
                        'file' => 'news/documents/partnership-agreement.pdf',
                        'original_name' => 'partnership-agreement.pdf',
                        'alt_text' => 'Partnership agreement document',
                        'type' => 'document',
                        'sort_order' => 1,
                    ]
                ];
                
                foreach ($sampleFiles as $fileData) {
                    $news->files()->create($fileData);
                }
            }
        }
    }
}
