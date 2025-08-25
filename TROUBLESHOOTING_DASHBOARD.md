# Dashboard Troubleshooting Guide

## Common Issues & Solutions

### 1. SQL Error: "Column 'created_at' in where clause is ambiguous"

**Problem**: Database query fails because multiple tables have `created_at` column.

**Solution**: Always specify table name when using `created_at`:
```php
// ❌ Wrong
->whereMonth('created_at', $month)

// ✅ Correct  
->whereMonth('expeditions.created_at', $month)
```

**Fixed in**: DashboardController.php - all queries now use explicit table names.

### 2. "Call to a member function where() on array"

**Problem**: Trying to use collection methods on array.

**Solution**: Convert array to collection first:
```php
// ❌ Wrong
$monthlyData = $this->getMonthlyRevenue($year)->where('month', $month)->first();

// ✅ Correct
$monthlyRevenue = $this->getMonthlyRevenue($year);
$monthlyData = collect($monthlyRevenue)->where('month', $month)->first();
```

**Fixed in**: DashboardController.php - method getKPIs().

### 3. Dashboard Shows No Data

**Possible Causes**:
- Database is empty
- Database connection issues
- Missing relationships between tables

**Solutions**:
1. Check if tables have data:
```bash
php artisan tinker
>>> App\Models\Expedition::count()
>>> App\Models\Customer::count()
```

2. Verify database connection in `.env`

3. Check if migrations ran successfully:
```bash
php artisan migrate:status
```

### 4. Performance Issues

**Symptoms**: Dashboard loads slowly

**Solutions**:
1. Add database indexes:
```sql
-- Add to migrations if needed
CREATE INDEX idx_expeditions_created_at ON expeditions(created_at);
CREATE INDEX idx_expeditions_eta ON expeditions(eta);
```

2. Use eager loading for relationships:
```php
Expedition::with(['customer', 'vendor', 'fleet'])->get();
```

### 5. Authentication Errors

**Problem**: "Unauthorized" when accessing dashboard

**Solution**: Ensure user is logged in and route has auth middleware:
```php
Route::get('dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth'])  // This line is required
    ->name('dashboard');
```

### 6. Missing Models Error

**Problem**: "Class not found" errors

**Solution**: Check if models exist and are properly imported:
```php
use App\Models\Expedition;
use App\Models\Customer;
use App\Models\Vendor;
// ... etc
```

### 7. Dashboard Shows Dummy Data

**Cause**: Exception occurred during data retrieval

**Solution**: Check Laravel logs:
```bash
tail -f storage/logs/laravel.log
```

Look for specific error messages and fix the underlying issue.

### 8. Chart Not Rendering

**Problem**: Revenue/Cost charts show empty

**Possible Causes**:
- No expedition data in current month/year
- Missing cost data
- Database relationship issues

**Debug Steps**:
1. Check if expeditions exist:
```php
Expedition::whereMonth('created_at', 1)->whereYear('created_at', 2025)->count()
```

2. Check if cost data exists:
```php
ExpeditionCostFleet::count()
```

3. Verify relationships in models

## Quick Fix Commands

```bash
# Clear all caches
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear

# Regenerate autoload files
composer dump-autoload

# Check database connection
php artisan tinker
>>> DB::connection()->getPdo()

# Verify routes
php artisan route:list | grep dashboard
```

## Testing Dashboard

1. **Create Test Data**:
```bash
php artisan db:seed
```

2. **Check Dashboard Route**:
```bash
php artisan route:list | grep dashboard
```

3. **Test Database Queries**:
```bash
php artisan tinker
>>> app(App\Http\Controllers\DashboardController::class)->getKPIs(1, 2025)
```

## Common Database Issues

### Missing Tables
```bash
php artisan migrate
```

### Missing Data
```bash
php artisan db:seed
```

### Wrong Database
Check `.env` file:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_database_name
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

## Still Having Issues?

1. Check Laravel logs: `storage/logs/laravel.log`
2. Enable debug mode in `.env`: `APP_DEBUG=true`
3. Check browser console for JavaScript errors
4. Verify all required packages are installed: `composer install && npm install`

## Support

- Create issue in repository
- Check existing issues for similar problems
- Review Laravel documentation for specific error messages
