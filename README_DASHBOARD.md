# Dashboard Setup Guide

## Overview
Dashboard ini sekarang akan selalu mencoba mengambil data sebenarnya dari database. Jika tidak ada data atau terjadi error, dashboard akan menampilkan nilai 0 atau array kosong (bukan data dummy).

## Setup Database

### 1. Jalankan Migrasi
```bash
php artisan migrate
```

### 2. Jalankan Seeder untuk Data Sample
```bash
php artisan db:seed --class=DashboardSeeder
```

Seeder ini akan membuat:
- 5 industry sectors
- 5 routes (rute pengiriman)
- 3 fleet types (jenis kendaraan)
- 5 customers (pelanggan)
- 5 vendors (vendor)
- 5 fleets (kendaraan)
- 5 drivers (supir)
- 100 expeditions (ekspedisi) dengan data biaya

### 3. Verifikasi Data
```bash
php artisan tinker
```

```php
// Cek jumlah data di setiap tabel
App\Models\Expedition::count();
App\Models\Customer::count();
App\Models\Vendor::count();
App\Models\Fleet::count();
```

## Fitur Dashboard

### KPIs (Key Performance Indicators)
- Total Expeditions: Jumlah total ekspedisi
- Total Revenue: Total pendapatan
- Total Cost: Total biaya
- Profit Margin: Margin keuntungan
- On-Time Delivery: Persentase pengiriman tepat waktu
- Fleet Utilization: Persentase penggunaan armada

### Grafik dan Analisis
- Revenue vs Cost Trend: Trend pendapatan vs biaya per bulan
- Cost Breakdown: Breakdown biaya per kategori
- Expedition Status: Status ekspedisi (in progress, completed, delayed, cancelled)
- Top Performing Routes: Rute terbaik berdasarkan volume dan revenue
- Customer Analytics: Analisis pelanggan terbaik
- Vendor Performance: Performa vendor
- Fleet Utilization Details: Detail penggunaan armada

### Alerts dan Notifications
- ETA approaching: Peringatan ETA yang mendekati
- Cost overrun: Peringatan biaya yang melebihi batas
- Recent completions: Ekspedisi yang baru selesai

## Troubleshooting

### Dashboard Menampilkan Data Kosong
1. Pastikan seeder sudah dijalankan:
   ```bash
   php artisan db:seed --class=DashboardSeeder
   ```

2. Cek log Laravel untuk error:
   ```bash
   tail -f storage/logs/laravel.log
   ```

3. Verifikasi koneksi database di `.env`

### Error Database
1. Pastikan semua tabel sudah dibuat:
   ```bash
   php artisan migrate:status
   ```

2. Jika ada error, reset database:
   ```bash
   php artisan migrate:fresh --seed
   ```

### Performance Issues
1. Tambahkan index pada kolom yang sering diquery:
   ```sql
   CREATE INDEX idx_expeditions_created_at ON expeditions(created_at);
   CREATE INDEX idx_expeditions_eta ON expeditions(eta);
   ```

2. Gunakan eager loading untuk relationship:
   ```php
   Expedition::with(['customer', 'vendor', 'fleet'])->get();
   ```

## Customization

### Menambah Data Baru
Untuk menambah data baru, edit file `database/seeders/DashboardSeeder.php` dan jalankan:
```bash
php artisan db:seed --class=DashboardSeeder
```

### Mengubah Query Dashboard
Edit method di `app/Http/Controllers/DashboardController.php` sesuai kebutuhan.

### Menambah KPI Baru
1. Tambahkan field baru di method `getKPIs()`
2. Update frontend di `resources/js/pages/Dashboard.vue`
3. Update TypeScript interface jika diperlukan

## Monitoring

### Log Dashboard
Dashboard akan mencatat log untuk:
- Data fetching success/failure
- Error details dengan stack trace
- Performance metrics

### Real-time Updates
Dashboard saat ini menggunakan data real-time. Untuk update otomatis, bisa ditambahkan:
- WebSocket untuk real-time updates
- Cron job untuk refresh data berkala
- AJAX polling untuk update otomatis

## Security

### Authentication
Dashboard memerlukan user yang sudah login (middleware auth).

### Data Access
Pastikan user hanya bisa mengakses data yang sesuai dengan role/permission mereka.

## Support

Jika ada masalah:
1. Cek log Laravel di `storage/logs/laravel.log`
2. Verifikasi data database dengan `php artisan tinker`
3. Pastikan semua dependency sudah terinstall
4. Cek versi PHP dan Laravel compatibility
