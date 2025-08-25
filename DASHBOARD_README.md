# Dashboard Expedition Management System

## Overview
Dashboard komprehensif untuk sistem manajemen ekspedisi yang menyediakan visibilitas 360° terhadap seluruh operasi bisnis. Dashboard ini dirancang dengan desain yang simple namun elegant, menggunakan Vue.js 3 dengan TypeScript dan Tailwind CSS.

## Fitur Utama

### 1. Key Performance Indicators (KPIs)
- **Total Expeditions**: Jumlah total ekspedisi dalam sistem
- **Total Revenue**: Total pendapatan dari ekspedisi
- **Profit Margin**: Margin keuntungan dalam persentase
- **On-Time Delivery**: Tingkat pengiriman tepat waktu
- **Fleet Utilization**: Tingkat pemanfaatan armada
- **Active Users**: Jumlah pengguna aktif

### 2. Visual Analytics
- **Revenue vs Cost Trend**: Grafik tren pendapatan vs biaya (6 bulan terakhir)
- **Cost Breakdown**: Breakdown biaya berdasarkan kategori dengan pie chart visual
- **Expedition Status**: Status ekspedisi (In Progress, Completed, Delayed, Cancelled)
- **Top Performing Routes**: Rute dengan performa terbaik

### 3. Business Intelligence
- **Customer Analytics**: 
  - Total dan active customers
  - Top customers berdasarkan volume dan revenue
- **Vendor Performance**:
  - Total dan active vendors
  - Top vendors berdasarkan jumlah ekspedisi
- **Fleet Utilization Details**:
  - Total, active, dan utilization rate
  - Breakdown berdasarkan tipe armada

### 4. Real-time Monitoring
- **Recent Alerts**: Notifikasi real-time untuk:
  - ETA approaching
  - Cost overrun detection
  - Expedition completion
- **Quick Actions**: Link cepat ke fitur utama sistem

## Teknologi yang Digunakan

### Frontend
- **Vue.js 3**: Framework JavaScript modern
- **TypeScript**: Type safety dan developer experience
- **Tailwind CSS**: Utility-first CSS framework
- **Lucide Vue**: Icon library yang elegant
- **Inertia.js**: SPA-like experience tanpa kompleksitas SPA

### Backend
- **Laravel**: PHP framework untuk backend
- **MySQL/SQLite**: Database management
- **Eloquent ORM**: Database query builder
- **Carbon**: Date/time manipulation

## Struktur Komponen

### DashboardController
Controller utama yang menyediakan data real-time untuk dashboard:

```php
class DashboardController extends Controller
{
    public function index(): Response
    {
        $kpis = $this->getKPIs($currentMonth, $currentYear);
        $expeditionStatus = $this->getExpeditionStatus();
        $monthlyRevenue = $this->getMonthlyRevenue($currentYear);
        $topRoutes = $this->getTopRoutes($currentMonth, $currentYear);
        $costBreakdown = $this->getCostBreakdown($currentMonth, $currentYear);
        $recentAlerts = $this->getRecentAlerts();
        $fleetUtilization = $this->getFleetUtilization();
        $customerAnalytics = $this->getCustomerAnalytics($currentMonth, $currentYear);
        $vendorPerformance = $this->getVendorPerformance($currentMonth, $currentYear);
        
        return Inertia::render('Dashboard', [
            'kpis' => $kpis,
            'expeditionStatus' => $expeditionStatus,
            'monthlyRevenue' => $monthlyRevenue,
            'topRoutes' => $topRoutes,
            'costBreakdown' => $costBreakdown,
            'recentAlerts' => $recentAlerts,
            'fleetUtilization' => $fleetUtilization,
            'customerAnalytics' => $customerAnalytics,
            'vendorPerformance' => $vendorPerformance,
        ]);
    }
}
```

### Dashboard.vue
Component Vue utama dengan layout responsive:

```vue
<template>
  <AppLayout :breadcrumbs="breadcrumbs">
    <!-- Header Section -->
    <!-- KPI Cards -->
    <!-- Charts and Analytics -->
    <!-- Expedition Status and Top Routes -->
    <!-- Recent Alerts and Quick Actions -->
    <!-- Additional Analytics -->
    <!-- Fleet Utilization Details -->
  </AppLayout>
</template>
```

## Data Sources

### Database Tables
- `expeditions`: Data ekspedisi utama
- `expedition_cost_fleets`: Biaya operasional armada
- `expedition_cost_vendors`: Biaya vendor
- `customers`: Data pelanggan
- `vendors`: Data vendor
- `fleets`: Data armada
- `routes`: Data rute
- `industry_sectors`: Sektor industri

### Real-time Calculations
- **KPIs**: Dihitung berdasarkan data bulan/ tahun berjalan
- **Status**: Real-time berdasarkan ETA dan completion status
- **Alerts**: Otomatis berdasarkan threshold dan kondisi bisnis
- **Utilization**: Dihitung berdasarkan aktivitas 30 hari terakhir

## Responsive Design

Dashboard dirancang dengan responsive design yang optimal untuk berbagai ukuran layar:

- **Mobile**: Single column layout dengan scroll horizontal
- **Tablet**: 2-column grid untuk analytics
- **Desktop**: Full 6-column KPI grid dan multi-column analytics
- **Large Screen**: Optimal spacing dan readability

## Dark Mode Support

Dashboard mendukung dark mode dengan:
- Color scheme yang konsisten
- Proper contrast ratios
- Smooth transitions
- User preference detection

## Performance Optimizations

- **Lazy Loading**: Data dimuat sesuai kebutuhan
- **Efficient Queries**: Database queries yang dioptimasi
- **Caching**: Implementasi cache untuk data statis
- **Minimal Re-renders**: Vue.js reactivity yang efisien

## Security Features

- **Authentication Required**: Middleware auth untuk semua routes
- **Data Validation**: Input validation dan sanitization
- **SQL Injection Protection**: Eloquent ORM protection
- **XSS Prevention**: Vue.js built-in protection

## Customization

Dashboard dapat dikustomisasi dengan mudah:

### Adding New KPIs
```php
private function getNewKPI(): array
{
    // Custom KPI logic
    return [
        'name' => 'Custom Metric',
        'value' => $calculatedValue,
        'format' => 'currency|percentage|number'
    ];
}
```

### Adding New Charts
```vue
<template>
  <div class="chart-container">
    <!-- Custom chart component -->
  </div>
</template>
```

### Modifying Alerts
```php
private function getCustomAlerts(): array
{
    // Custom alert logic
    return [
        'type' => 'custom',
        'message' => 'Custom alert message',
        'time' => Carbon::now()->diffForHumans()
    ];
}
```

## Installation & Setup

1. **Clone Repository**
```bash
git clone <repository-url>
cd ahp
```

2. **Install Dependencies**
```bash
composer install
npm install
```

3. **Environment Setup**
```bash
cp .env.example .env
php artisan key:generate
```

4. **Database Setup**
```bash
php artisan migrate
php artisan db:seed
```

5. **Build Assets**
```bash
npm run build
```

6. **Start Development Server**
```bash
php artisan serve
npm run dev
```

## Usage

1. **Access Dashboard**: Navigate to `/dashboard`
2. **Authentication**: Login required for access
3. **Real-time Data**: Data updates automatically
4. **Interactive Elements**: Click on charts and cards for details
5. **Quick Actions**: Use quick action buttons for navigation

## Monitoring & Maintenance

### Regular Checks
- Database performance monitoring
- Query optimization
- Cache hit rates
- User activity patterns

### Updates
- Regular dependency updates
- Security patches
- Performance improvements
- Feature enhancements

## Troubleshooting

### Common Issues
1. **Data Not Loading**: Check database connections
2. **Performance Issues**: Review query optimization
3. **Layout Issues**: Verify responsive breakpoints
4. **Authentication Errors**: Check middleware configuration

### Debug Mode
Enable debug mode in `.env`:
```env
APP_DEBUG=true
LOG_LEVEL=debug
```

## Contributing

1. Fork the repository
2. Create feature branch
3. Make changes with proper testing
4. Submit pull request
5. Code review process

## License

This project is licensed under the MIT License.

## Support

For support and questions:
- Create an issue in the repository
- Contact development team
- Check documentation and FAQs

---

**Dashboard Version**: 1.0.0  
**Last Updated**: January 2025  
**Compatibility**: Laravel 10+, Vue.js 3+, PHP 8.1+
