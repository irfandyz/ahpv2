# RANCANGAN DASHBOARD AHP (AHP Logistics Management System)

## 📊 ANALISIS FITUR YANG ADA

### 1. **Orders Management**
- Status: `delivery_order`, `pick_up`, `on_going`, `delivered`, `cancelled`
- Payment Status: `pending`, `invoiced`, `paid`, `partially_paid`
- Data: Sales Amount, Total Cost (dari order_cost_details), Profit/Margin
- Route Type: `one_way`, `round_trip`, `daily`

### 2. **Invoices**
- Status: `pending`, `paid`, `partially_paid`
- Type: `cash`, `term_of_payment`
- Data: Total Amount, Invoice Orders

### 3. **Master Data**
- Customers, Vendors, Consignees
- Fleets, Drivers, Fleet Types
- Industry Sectors, Price Lists

---

## 🎯 RANCANGAN DASHBOARD

### **SECTION 1: FILTER PERIODE** (Di bagian atas)
- **Filter Period**: Dropdown untuk memilih periode
  - Options: `This Month`, `Last Month`, `This Year`, `Last Year`, `All Time`, `Custom Range`
  - Default: `This Month`
  - Jika Custom Range: Date picker untuk Start Date dan End Date

---

### **SECTION 2: KEY PERFORMANCE INDICATORS (KPI Cards)** 
Grid 4 kolom dengan kartu statistik utama:

#### **Card 1: Total Sales (Penjualan)**
- **Icon**: DollarSign (hijau)
- **Value**: Total `sales_amount` dari semua orders (sesuai filter periode)
- **Label**: "Total Sales"
- **Color**: Green gradient (bg-green-50 to emerald-50)
- **Trend Indicator**: (opsional) % perubahan vs periode sebelumnya

#### **Card 2: Total Profit (Profit)**
- **Icon**: TrendingUp (biru)
- **Value**: Total Sales - Total Cost
- **Label**: "Total Profit"
- **Color**: Blue gradient (bg-blue-50 to indigo-50)
- **Sub-label**: Margin % (Profit/Sales * 100)

#### **Card 3: Total Outstanding (Piutang)**
- **Icon**: AlertCircle (kuning/merah)
- **Value**: Outstanding dari Invoices (pending + partially_paid)
- **Label**: "Total Outstanding"
- **Color**: Amber/Red gradient (bg-amber-50 to red-50)

#### **Card 4: Total Orders (Jumlah Order)**
- **Icon**: ShoppingCart (ungu)
- **Value**: Total count orders (sesuai filter periode)
- **Label**: "Total Orders"
- **Color**: Purple gradient (bg-purple-50 to violet-50)
- **Sub-label**: Breakdown by status (delivered, on_going, dll)

---

### **SECTION 3: ORDER STATISTICS** (Grid 2 kolom)

#### **Chart 1: Order Status Distribution (Pie Chart / Donut Chart)**
- **Title**: "Order Status Distribution"
- **Data**: 
  - Delivery Order (count)
  - Pick Up (count)
  - On Going (count)
  - Delivered (count)
  - Cancelled (count)
- **Color Scheme**: Sesuai dengan badge color yang sudah ada
- **Interactive**: Click untuk filter ke status tertentu

#### **Chart 2: Order Revenue Trend (Line Chart)**
- **Title**: "Sales Trend (Per Bulan)"
- **X-Axis**: Bulan (Last 6-12 months)
- **Y-Axis**: Sales Amount (IDR)
- **Lines**: 
  - Sales Amount
  - Total Cost (optional)
  - Profit (optional, bisa di-toggle)
- **Tooltip**: Menampilkan detail per bulan

---

### **SECTION 4: FINANCIAL OVERVIEW** (Grid 2 kolom)

#### **Chart 3: Revenue vs Cost Analysis (Bar Chart)**
- **Title**: "Revenue vs Cost Analysis"
- **Type**: Grouped Bar Chart
- **Bars**:
  - Sales Amount (bar 1)
  - Total Cost (bar 2)
  - Profit (bar 3, bisa negative)
- **Period**: Per bulan (Last 6 months)
- **Color**: 
  - Sales: Blue
  - Cost: Red/Orange
  - Profit: Green (positive) / Red (negative)

#### **Chart 4: Payment Status Overview (Stacked Bar Chart)**
- **Title**: "Payment Status Overview"
- **Type**: Stacked Bar Chart horizontal
- **Stacks**:
  - Paid (green)
  - Partially Paid (yellow)
  - Pending (red)
- **Data Source**: 
  - Orders (payment_status)
  - Invoices (status)

---

### **SECTION 5: VENDOR & CUSTOMER INSIGHTS** (Grid 2 kolom)

#### **Table/Chart 5: Top 5 Customers by Sales**
- **Title**: "Top 5 Customers by Sales"
- **Type**: Horizontal Bar Chart atau Table
- **Columns**: Customer Name, Total Sales, Order Count
- **Color**: Blue gradient
- **Action**: Click untuk ke detail customer

#### **Table/Chart 6: Top 5 Vendors by Order Count**
- **Title**: "Top 5 Vendors by Order Count"
- **Type**: Horizontal Bar Chart atau Table
- **Columns**: Vendor Name, Order Count, Total Cost
- **Color**: Orange gradient
- **Action**: Click untuk ke detail vendor
- **Data**: Vendor yang paling banyak digunakan dalam orders

---

### **SECTION 6: RECENT ACTIVITIES** (Grid 1 kolom full width)

#### **Recent Orders Table**
- **Title**: "Recent Orders"
- **Columns**: 
  - Order Number
  - Customer
  - Status Badge
  - Sales Amount
  - Date
  - Action (View)
- **Rows**: 5-10 recent orders
- **Filter**: Latest first

---

### **SECTION 7: QUICK STATISTICS** (Grid 4 kolom)

#### **Card 5: Active Orders**
- **Icon**: Clock (kuning)
- **Value**: Count orders dengan status `on_going` + `pick_up`
- **Color**: Yellow/Amber

#### **Card 6: Delivered Orders**
- **Icon**: CheckCircle (hijau)
- **Value**: Count orders dengan status `delivered`
- **Color**: Green

#### **Card 7: Pending Invoices**
- **Icon**: FileText (biru)
- **Value**: Count invoices dengan status `pending`
- **Color**: Blue

#### **Card 8: Pending Orders**
- **Icon**: Clock (biru)
- **Value**: Count orders dengan status `delivery_order` + `pick_up`
- **Color**: Blue

---

### **SECTION 8: QUICK ACTIONS** (Optional - untuk user dengan permission)
- Button: "Create New Order" (jika canManageOrders)
- Button: "Create Invoice" (jika canAccessInvoices)

---

## 📈 DIAGRAM DATA YANG DISARANKAN

### **1. Pie/Donut Chart**
- Order Status Distribution
- Payment Status Distribution

### **2. Line Chart**
- Sales Trend (Monthly)
- Profit Trend (Monthly)

### **3. Bar Chart**
- Revenue vs Cost (Grouped)
- Top Customers/Vendors (Horizontal)

### **4. Stacked Bar Chart**
- Payment Status Overview

### **5. Area Chart** (Optional)
- Cumulative Sales/Cost

---

## 🎨 COLOR SCHEME

### **Status Colors** (konsisten dengan yang sudah ada):
- **Unpaid/Pending**: Red (bg-red-50, text-red-800)
- **Pending Approval**: Amber/Yellow (bg-amber-50, text-amber-800)
- **Partially Paid**: Blue (bg-blue-50, text-blue-800)
- **Paid/Delivered**: Green (bg-green-100, text-green-800)
- **On Going**: Blue (bg-blue-50, text-blue-800)
- **Cancelled**: Gray (bg-gray-50, text-gray-800)

---

## 📅 FILTER PERIODE

### **Options**:
1. **This Month** - Data bulan ini
2. **Last Month** - Data bulan lalu
3. **This Year** - Data tahun ini
4. **Last Year** - Data tahun lalu
5. **Last 6 Months** - 6 bulan terakhir
6. **Last 12 Months** - 12 bulan terakhir
7. **All Time** - Semua data
8. **Custom Range** - Date picker untuk range custom

---

## 🔧 DATA YANG PERLU DIHITUNG DI BACKEND

### **Perhitungan untuk Filter Periode**:
```php
// Total Sales
$totalSales = Order::whereBetween('created_at', [$startDate, $endDate])
    ->sum('sales_amount');

// Total Cost
$totalCost = OrderCost::whereHas('order', function($q) use ($startDate, $endDate) {
        $q->whereBetween('created_at', [$startDate, $endDate]);
    })
    ->with('orderCostDetails')
    ->get()
    ->sum(function($oc) {
        return $oc->orderCostDetails->sum('amount');
    });

// Total Profit
$totalProfit = $totalSales - $totalCost;

// Order Status Count
$orderStatusCount = Order::whereBetween('created_at', [$startDate, $endDate])
    ->selectRaw('status, COUNT(*) as count')
    ->groupBy('status')
    ->pluck('count', 'status');

// Sales Trend (Monthly)
$salesTrend = Order::whereBetween('created_at', [$startDate, $endDate])
    ->selectRaw('DATE_FORMAT(created_at, "%Y-%m") as month, SUM(sales_amount) as total')
    ->groupBy('month')
    ->orderBy('month')
    ->get();

// Top Customers
$topCustomers = Customer::withSum(['orders' => function($q) use ($startDate, $endDate) {
        $q->whereBetween('created_at', [$startDate, $endDate]);
    }], 'sales_amount')
    ->orderBy('orders_sum_sales_amount', 'desc')
    ->take(5)
    ->get();

// Outstanding
$invoiceOutstanding = Invoice::whereIn('status', ['pending', 'partially_paid'])
    ->whereBetween('date', [$startDate, $endDate])
    ->sum('total_amount');

```

---

## 📱 RESPONSIVE DESIGN

- **Mobile**: 1 kolom
- **Tablet**: 2 kolom
- **Desktop**: 4 kolom untuk KPI, 2 kolom untuk charts

---

## ✅ SUMMARY

Dashboard akan menampilkan:
1. ✅ **KPI Cards** - Total Sales, Profit, Outstanding, Orders
2. ✅ **Order Statistics** - Status distribution, Revenue trend
3. ✅ **Financial Overview** - Revenue vs Cost, Payment status
4. ✅ **Top Performers** - Top Customers & Vendors
5. ✅ **Recent Activities** - Recent orders
6. ✅ **Quick Stats** - Active orders, Delivered, Pending invoices
7. ✅ **Filter Period** - Flexible time filtering

---

**Apakah rancangan ini sesuai dengan kebutuhan Anda?**
**Adakah bagian yang perlu ditambahkan atau diubah?**
