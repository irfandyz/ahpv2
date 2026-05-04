<?php

namespace Database\Seeders;

use App\Models\Overhead;
use App\Models\OverheadAttachment;
use App\Models\OverheadCategory;
use App\Models\User;
use Illuminate\Database\Seeder;

class OverheadSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $financeOrDeveloper = User::whereIn('role', ['finance', 'developer'])->first();
        $defaultUser = User::first();

        if (! $financeOrDeveloper && ! $defaultUser) {
            return;
        }

        $creatorId = ($financeOrDeveloper ?? $defaultUser)->id;

        $categoryMap = OverheadCategory::pluck('id', 'name');

        $rows = [
            [
                'date' => now()->subDays(18)->toDateString(),
                'category' => 'BBM',
                'amount' => 850000,
                'description' => 'Pengisian BBM armada minggu pertama.',
                'attachments' => [
                    ['file_path' => 'overhead_attachments/sample_bbm_001.pdf', 'original_name' => 'nota_bbm_001.pdf', 'mime_type' => 'application/pdf', 'file_size' => 245120],
                ],
            ],
            [
                'date' => now()->subDays(14)->toDateString(),
                'category' => 'Sewa Kendaraan',
                'amount' => 2750000,
                'description' => 'Pembayaran sewa unit pickup untuk proyek distribusi.',
                'attachments' => [
                    ['file_path' => 'overhead_attachments/sample_rental_001.pdf', 'original_name' => 'invoice_sewa_pickup.pdf', 'mime_type' => 'application/pdf', 'file_size' => 382191],
                    ['file_path' => 'overhead_attachments/sample_rental_002.jpg', 'original_name' => 'bukti_transfer_sewa.jpg', 'mime_type' => 'image/jpeg', 'file_size' => 198442],
                ],
            ],
            [
                'date' => now()->subDays(10)->toDateString(),
                'category' => 'Perbaikan & Sparepart',
                'amount' => 1320000,
                'description' => 'Penggantian kampas rem dan oli kendaraan operasional.',
                'attachments' => [
                    ['file_path' => 'overhead_attachments/sample_repair_001.pdf', 'original_name' => 'nota_bengkel_mekar.pdf', 'mime_type' => 'application/pdf', 'file_size' => 274331],
                ],
            ],
            [
                'date' => now()->subDays(7)->toDateString(),
                'category' => 'Tol & Parkir',
                'amount' => 465000,
                'description' => 'Akumulasi biaya tol dan parkir pengantaran area Jabodetabek.',
                'attachments' => [
                    ['file_path' => 'overhead_attachments/sample_toll_001.xlsx', 'original_name' => 'rekap_tol_parkir.xlsx', 'mime_type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'file_size' => 92014],
                ],
            ],
            [
                'date' => now()->subDays(3)->toDateString(),
                'category' => 'Biaya Makan',
                'amount' => 390000,
                'description' => 'Konsumsi tim lapangan saat loading malam.',
                'attachments' => [],
            ],
            [
                'date' => now()->subDay()->toDateString(),
                'category' => 'Administrasi',
                'amount' => 250000,
                'description' => 'Biaya ATK dan kebutuhan operasional kantor.',
                'attachments' => [
                    ['file_path' => 'overhead_attachments/sample_admin_001.pdf', 'original_name' => 'nota_atk_april.pdf', 'mime_type' => 'application/pdf', 'file_size' => 144802],
                ],
            ],
        ];

        foreach ($rows as $row) {
            $categoryId = $categoryMap[$row['category']] ?? null;
            if (! $categoryId) {
                continue;
            }

            $overhead = Overhead::create([
                'date' => $row['date'],
                'overhead_category_id' => $categoryId,
                'amount' => $row['amount'],
                'description' => $row['description'],
                'created_by' => $creatorId,
            ]);

            foreach ($row['attachments'] as $attachment) {
                OverheadAttachment::create([
                    'overhead_id' => $overhead->id,
                    'file_path' => $attachment['file_path'],
                    'original_name' => $attachment['original_name'],
                    'mime_type' => $attachment['mime_type'],
                    'file_size' => $attachment['file_size'],
                ]);
            }
        }
    }
}
