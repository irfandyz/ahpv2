<template>
  <AppLayout title="Cost & Sales Analytics">
    <template #header>
      <h2 class="font-semibold text-xl text-gray-800 leading-tight">
        Cost & Sales Analytics
      </h2>
    </template>

    <div class="py-12">
      <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                 <!-- Enhanced Filter Section -->
         <div class="bg-gradient-to-br from-white to-gray-50 overflow-hidden shadow-xl sm:rounded-xl mb-6 border border-gray-100">
           <div class="p-6">
             <!-- Header with enhanced styling -->
             <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-6">
               <div class="flex items-center space-x-3 mb-4 sm:mb-0">
                 <div class="p-2 bg-indigo-100 rounded-lg">
                   <svg class="w-6 h-6 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                     <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path>
                   </svg>
                 </div>
                 <div>
                   <h3 class="text-xl font-semibold text-gray-900">Filter Data</h3>
                   <p class="text-sm text-gray-500">Customize your analytics view</p>
                 </div>
               </div>
               
               <!-- Enhanced status display -->
               <div class="flex items-center space-x-3">
                 <div class="flex items-center space-x-2 px-3 py-2 bg-green-50 border border-green-200 rounded-lg">
                   <div class="w-2 h-2 bg-green-500 rounded-full animate-pulse"></div>
                   <span class="text-sm font-medium text-green-700">Live</span>
                 </div>
                 <div class="flex items-center space-x-2 text-sm text-gray-500">
                   <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                     <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                   </svg>
                   <span>Last updated: {{ new Date().toLocaleTimeString('id-ID') }}</span>
                 </div>
               </div>
             </div>
             
             <!-- Enhanced filter grid -->
             <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
               <!-- Period Filter with enhanced styling -->
               <div class="space-y-2">
                 <label class="block text-sm font-semibold text-gray-700 flex items-center">
                   <svg class="w-4 h-4 mr-2 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                     <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                   </svg>
                   Period
                 </label>
                 <div class="relative">
                                       <select 
                      v-model="filters.period" 
                      @change="handleFilterChange"
                      class="w-full appearance-none border-2 border-gray-200 rounded-xl px-4 py-3 bg-white shadow-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-all duration-200 hover:border-gray-300"
                    >
                      <option value="month">📅 This Month</option>
                      <option value="year">📊 This Year</option>
                      <option value="select_month">📆 Select Month</option>
                      <option value="select_year">📅 Select Year</option>
                      <option value="all">⏰ All Time</option>
                      <option value="custom">🎯 Custom Range</option>
                    </select>
                   <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                     <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                       <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                     </svg>
                   </div>
                 </div>
               </div>
               
               <!-- Start Date Filter with enhanced styling -->
               <div v-if="filters.period === 'custom'" class="space-y-2">
                 <label class="block text-sm font-semibold text-gray-700 flex items-center">
                   <svg class="w-4 h-4 mr-2 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                     <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                   </svg>
                   Start Date
                 </label>
                 <div class="relative">
                   <input 
                     type="date" 
                     v-model="filters.startDate"
                     @change="handleFilterChange"
                     class="w-full border-2 border-gray-200 rounded-xl px-4 py-3 bg-white shadow-sm focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all duration-200 hover:border-gray-300"
                   />
                   <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                     <svg class="w-5 h-5 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                       <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                     </svg>
                   </div>
                 </div>
               </div>
               
               <!-- End Date Filter with enhanced styling -->
               <div v-if="filters.period === 'custom'" class="space-y-2">
                 <label class="block text-sm font-semibold text-gray-700 flex items-center">
                   <svg class="w-4 h-4 mr-2 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                     <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                   </svg>
                   End Date
                 </label>
                 <div class="relative">
                   <input 
                     type="date" 
                     v-model="filters.endDate"
                     @change="handleFilterChange"
                     class="w-full border-2 border-gray-200 rounded-xl px-4 py-3 bg-white shadow-sm focus:ring-2 focus:ring-red-500 focus:border-red-500 transition-all duration-200 hover:border-gray-300"
                   />
                   <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                     <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                       <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                     </svg>
                   </div>
                 </div>
               </div>

               <!-- Select Month Filter -->
               <div v-if="filters.period === 'select_month'" class="space-y-2">
                 <label class="block text-sm font-semibold text-gray-700 flex items-center">
                   <svg class="w-4 h-4 mr-2 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                     <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                   </svg>
                   Select Month
                 </label>
                 <div class="relative">
                   <input 
                     type="month" 
                     v-model="filters.selectedMonth"
                     @change="handleFilterChange"
                     class="w-full border-2 border-gray-200 rounded-xl px-4 py-3 bg-white shadow-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200 hover:border-gray-300"
                   />
                   <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                     <svg class="w-4 h-4 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                       <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                     </svg>
                   </div>
                 </div>
               </div>

               <!-- Select Year Filter -->
               <div v-if="filters.period === 'select_year'" class="space-y-2">
                 <label class="block text-sm font-semibold text-gray-700 flex items-center">
                   <svg class="w-4 h-4 mr-2 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                     <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                   </svg>
                   Select Year
                 </label>
                 <div class="relative">
                   <select 
                     v-model="filters.selectedYear"
                     @change="handleFilterChange"
                     class="w-full appearance-none border-2 border-gray-200 rounded-xl px-4 py-3 bg-white shadow-sm focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-all duration-200 hover:border-gray-300"
                   >
                     <option value="">Select Year</option>
                     <option value="2024">2024</option>
                     <option value="2025">2025</option>
                   </select>
                   <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                     <svg class="w-4 h-4 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                       <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                     </svg>
                   </div>
                 </div>
               </div>
               
                               <!-- Smart placeholder with animation -->
                <div v-if="filters.period !== 'custom' && filters.period !== 'select_month' && filters.period !== 'select_year'" class="space-y-2">
                  <label class="block text-sm font-semibold text-gray-700 opacity-0">
                    Placeholder
                  </label>
                  <div class="w-full h-12 bg-gradient-to-r from-gray-50 to-gray-100 border-2 border-dashed border-gray-200 rounded-xl flex items-center justify-center">
                    <div class="flex items-center space-x-2 text-gray-400">
                      <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                      </svg>
                      <span class="text-sm">Select custom range</span>
                    </div>
                  </div>
                </div>
               
               <!-- Enhanced Refresh Button -->
               <div class="flex items-end">
                 <button 
                   @click="refreshData"
                   :disabled="loading"
                   class="w-full bg-gradient-to-r from-indigo-600 via-purple-600 to-indigo-700 text-white px-6 py-3 rounded-xl hover:from-indigo-700 hover:via-purple-700 hover:to-indigo-800 disabled:opacity-50 disabled:cursor-not-allowed transition-all duration-300 shadow-lg hover:shadow-xl transform hover:-translate-y-1 hover:scale-105"
                 >
                   <div class="flex items-center justify-center space-x-2">
                     <svg v-if="loading" class="animate-spin -ml-1 mr-2 h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                       <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                       <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                     </svg>
                     <svg v-else class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                       <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                     </svg>
                     <span v-if="loading" class="font-medium">Loading...</span>
                     <span v-else class="font-medium">Refresh Data</span>
                   </div>
                 </button>
               </div>
             </div>
             
                           <!-- Enhanced Active Filters Display -->
              <div v-if="(filters.period === 'custom' && filters.startDate && filters.endDate) || (filters.period === 'select_month' && filters.selectedMonth) || (filters.period === 'select_year' && filters.selectedYear)" class="mt-6 p-4 bg-gradient-to-r from-indigo-50 to-purple-50 border border-indigo-200 rounded-xl">
                <div class="flex items-center justify-between">
                  <div class="flex items-center space-x-3 text-indigo-700">
                    <div class="p-2 bg-indigo-100 rounded-lg">
                      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                      </svg>
                    </div>
                    <div>
                      <span class="text-sm font-medium">Active Filter:</span>
                      <span class="text-sm ml-2">
                        <span v-if="filters.period === 'custom'">{{ formatDate(filters.startDate) }} - {{ formatDate(filters.endDate) }}</span>
                        <span v-else-if="filters.period === 'select_month'">{{ formatMonth(filters.selectedMonth) }}</span>
                        <span v-else-if="filters.period === 'select_year'">{{ filters.selectedYear }}</span>
                      </span>
                    </div>
                  </div>
                  <button 
                    @click="clearCustomFilter"
                    class="text-indigo-600 hover:text-indigo-800 transition-colors duration-200"
                  >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                  </button>
                </div>
              </div>
             
             <!-- Quick Actions Row -->
             <div class="mt-6 pt-4 border-t border-gray-200">
               <div class="flex flex-wrap items-center justify-between">
                 <div class="flex items-center space-x-4">
                   <span class="text-sm font-medium text-gray-700">Quick Actions:</span>
                   <button 
                     @click="setQuickFilter('today')"
                     class="px-3 py-1.5 text-xs font-medium text-gray-600 bg-gray-100 rounded-lg hover:bg-gray-200 transition-colors duration-200"
                   >
                     Today
                   </button>
                   <button 
                     @click="setQuickFilter('week')"
                     class="px-3 py-1.5 text-xs font-medium text-gray-600 bg-gray-100 rounded-lg hover:bg-gray-200 transition-colors duration-200"
                   >
                     This Week
                   </button>
                                       <button 
                      @click="setQuickFilter('month')"
                      class="px-3 py-1.5 text-xs font-medium text-gray-600 bg-gray-100 rounded-lg hover:bg-gray-200 transition-colors duration-200"
                    >
                      This Month
                    </button>
                    <button 
                      @click="setQuickFilter('all')"
                      class="px-3 py-1.5 text-xs font-medium text-gray-600 bg-gray-100 rounded-lg hover:bg-gray-200 transition-colors duration-200"
                    >
                      All Time
                    </button>
                 </div>
                 
                 <div class="flex items-center space-x-2 text-sm text-gray-500">
                   <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                     <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                   </svg>
                   <span>Data refreshes automatically every 5 minutes</span>
                 </div>
               </div>
             </div>
           </div>
         </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
          <div class="bg-white/80 supports-[backdrop-filter]:bg-white/60 backdrop-blur overflow-hidden shadow-lg hover:shadow-2xl sm:rounded-2xl border border-gray-100 transition transform hover:-translate-y-0.5 group">
            <div class="p-6">
              <div class="flex items-center">
                <div class="flex-shrink-0">
                  <div class="w-10 h-10 bg-green-100 rounded-xl flex items-center justify-center ring-8 ring-green-50 group-hover:ring-green-100 transition">
                    <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                    </svg>
                  </div>
                </div>
                <div class="ml-4 min-w-0">
                  <p class="text-sm font-medium text-gray-500">Total Sales</p>
                  <p class="text-xl sm:text-2xl font-semibold text-gray-900 break-words leading-tight tracking-tight">{{ formatCurrency(summary.total_sales) }}</p>
                  
                </div>
              </div>
            </div>
          </div>

          <div class="bg-white/80 supports-[backdrop-filter]:bg-white/60 backdrop-blur overflow-hidden shadow-lg hover:shadow-2xl sm:rounded-2xl border border-gray-100 transition transform hover:-translate-y-0.5 group">
            <div class="p-6">
              <div class="flex items-center">
                <div class="flex-shrink-0">
                  <div class="w-10 h-10 bg-red-100 rounded-xl flex items-center justify-center ring-8 ring-red-50 group-hover:ring-red-100 transition">
                    <svg class="w-5 h-5 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                  </div>
                </div>
                <div class="ml-4 min-w-0">
                  <p class="text-sm font-medium text-gray-500">Total Cost</p>
                  <p class="text-xl sm:text-2xl font-semibold text-gray-900 break-words leading-tight tracking-tight">{{ formatCurrency(summary.total_cost) }}</p>
                </div>
              </div>
            </div>
          </div>

          <div class="bg-white/80 supports-[backdrop-filter]:bg-white/60 backdrop-blur overflow-hidden shadow-lg hover:shadow-2xl sm:rounded-2xl border border-gray-100 transition transform hover:-translate-y-0.5 group">
            <div class="p-6">
              <div class="flex items-center">
                <div class="flex-shrink-0">
                  <div class="w-10 h-10 bg-blue-100 rounded-xl flex items-center justify-center ring-8 ring-blue-50 group-hover:ring-blue-100 transition">
                    <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2m0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                    </svg>
                  </div>
                </div>
                <div class="ml-4 min-w-0">
                  <p class="text-sm font-medium text-gray-500">Profit</p>
                  <p class="text-xl sm:text-2xl font-semibold text-gray-900 break-words leading-tight tracking-tight" :class="summary.profit >= 0 ? 'text-green-600' : 'text-red-600'">
                    {{ formatCurrency(summary.profit) }}
                  </p>
                  <div class="mt-1.5">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-amber-50/70 text-amber-700 text-[11px] font-medium ring-1 ring-amber-200 shadow-inner" title="Calculated from profit (sales − cost)">
                      <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                      </svg>
                      Tax (on profit): {{ formatCurrency(summary.total_tax || 0) }}
                    </span>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="bg-white/80 supports-[backdrop-filter]:bg-white/60 backdrop-blur overflow-hidden shadow-lg hover:shadow-2xl sm:rounded-2xl border border-gray-100 transition transform hover:-translate-y-0.5 group">
            <div class="p-6">
              <div class="flex items-center">
                <div class="flex-shrink-0">
                  <div class="w-10 h-10 bg-purple-100 rounded-xl flex items-center justify-center ring-8 ring-purple-50 group-hover:ring-purple-100 transition">
                    <svg class="w-5 h-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                    </svg>
                  </div>
                </div>
                <div class="ml-4 min-w-0">
                  <p class="text-sm font-medium text-gray-500">Profit Margin</p>
                  <p class="text-xl sm:text-2xl font-semibold text-gray-900 break-words leading-tight tracking-tight" :class="summary.profit_margin >= 0 ? 'text-green-600' : 'text-red-600'">
                    {{ summary.profit_margin }}%
                  </p>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Charts Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-1 gap-6 mb-6">
          <!-- Cost vs Sales Chart -->
          <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
            <div class="p-6">
              <h3 class="text-lg font-medium text-gray-900 mb-4">Cost vs Sales Overview</h3>
              <CostVsSalesChart 
                :data="costVsSalesData" 
                :loading="loading"
                :period="filters.period"
              />
            </div>
          </div>

          <!-- Trend Chart -->
          <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
            <div class="p-6">
              <h3 class="text-lg font-medium text-gray-900 mb-4">Sales & Cost Trend</h3>
              <TrendChart 
                :data="trendData" 
                :loading="loading"
                :period="filters.period"
              />
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
          <!-- Vendor Cost Comparison -->
          <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
            <div class="p-6">
              <h3 class="text-lg font-medium text-gray-900 mb-4">Top Vendors by Cost</h3>
              <VendorFleetChart 
                :data="vendorData" 
                :loading="loading"
                type="vendor"
              />
            </div>
          </div>

          <!-- Fleet Cost Comparison -->
          <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
            <div class="p-6">
              <h3 class="text-lg font-medium text-gray-900 mb-4">Top Fleets by Cost</h3>
              <VendorFleetChart 
                :data="fleetData" 
                :loading="loading"
                type="fleet"
              />
            </div>
          </div>
        </div>

        <!-- Customer Sales Ranking -->
        <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
          <div class="p-6">
            <h3 class="text-lg font-medium text-gray-900 mb-4">Top Customers by Sales</h3>
            <CustomerSalesChart 
              :data="customerData" 
              :loading="loading"
            />
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup lang="ts">
import { ref, onMounted, computed } from 'vue'
import AppLayout from '@/layouts/AppLayout.vue'
import CostVsSalesChart from '@/components/Analytics/CostVsSalesChart.vue'
import TrendChart from '@/components/Analytics/TrendChart.vue'
import VendorFleetChart from '@/components/Analytics/VendorFleetChart.vue'
import CustomerSalesChart from '@/components/Analytics/CustomerSalesChart.vue'
import axios from 'axios'

// State
const loading = ref(false)
const summary = ref({
  total_sales: 0,
  total_cost: 0,
  total_tax: 0,
  profit: 0,
  profit_margin: 0
})

const costVsSalesData = ref([])
const trendData = ref([])
const vendorData = ref([])
const fleetData = ref([])
const customerData = ref([])

// Filters
const filters = ref({
  period: 'all',
  startDate: '',
  endDate: '',
  selectedMonth: '',
  selectedYear: ''
})

// Computed
const queryParams = computed(() => {
  const params: any = { period: filters.value.period }
  
  if (filters.value.period === 'custom' && filters.value.startDate && filters.value.endDate) {
    params.start_date = filters.value.startDate
    params.end_date = filters.value.endDate
  } else if (filters.value.period === 'select_month' && filters.value.selectedMonth) {
    params.selected_month = filters.value.selectedMonth
  } else if (filters.value.period === 'select_year' && filters.value.selectedYear) {
    params.selected_year = filters.value.selectedYear
  }
  
  return params
})

// Methods
const formatCurrency = (amount: number) => {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0
  }).format(amount)
}

const formatDate = (dateString: string) => {
  if (!dateString) return ''
  const date = new Date(dateString)
  return date.toLocaleDateString('id-ID', {
    day: 'numeric',
    month: 'long',
    year: 'numeric'
  })
}

const formatMonth = (monthString: string) => {
  if (!monthString) return ''
  const [year, month] = monthString.split('-')
  const date = new Date(parseInt(year), parseInt(month) - 1)
  return date.toLocaleDateString('id-ID', {
    month: 'long',
    year: 'numeric'
  })
}

const fetchData = async () => {
  loading.value = true
  
  try {
    // Fetch all data in parallel using axios
    const [costVsSalesRes, vendorFleetRes, customerRes, trendRes] = await Promise.all([
      axios.get('/analytics/cost-vs-sales', { params: queryParams.value }),
      axios.get('/analytics/vendor-fleet-comparison', { params: queryParams.value }),
      axios.get('/analytics/customer-sales-ranking', { params: queryParams.value }),
      axios.get('/analytics/trend-data', { params: queryParams.value })
    ])

    // Access data from axios response
    if (costVsSalesRes.data?.data) {
      summary.value = costVsSalesRes.data.data.summary
      costVsSalesData.value = costVsSalesRes.data.data.monthly_data || costVsSalesRes.data.data.yearly_data
    }
    
    if (vendorFleetRes.data?.data) {
      vendorData.value = vendorFleetRes.data.data.vendors || []
      fleetData.value = vendorFleetRes.data.data.fleets || []
    }
    
    if (customerRes.data?.data) {
      customerData.value = customerRes.data.data.customers || []
    }
    
    if (trendRes.data?.data) {
      trendData.value = trendRes.data.data.trend_data || []
    }
    
  } catch (error) {
    console.error('Error fetching analytics data:', error)
  } finally {
    loading.value = false
  }
}

const handleFilterChange = () => {
  fetchData()
}

const refreshData = () => {
  fetchData()
}

const clearCustomFilter = () => {
  filters.value.period = 'all'
  filters.value.startDate = ''
  filters.value.endDate = ''
  filters.value.selectedMonth = ''
  filters.value.selectedYear = ''
  fetchData()
}

const setQuickFilter = (type: string) => {
  const today = new Date()
  
  // Reset all filter values first
  filters.value.startDate = ''
  filters.value.endDate = ''
  filters.value.selectedMonth = ''
  filters.value.selectedYear = ''
  
  switch (type) {
    case 'today':
      filters.value.period = 'custom'
      filters.value.startDate = today.toISOString().split('T')[0]
      filters.value.endDate = today.toISOString().split('T')[0]
      break
    case 'week':
      filters.value.period = 'custom'
      const weekStart = new Date(today)
      weekStart.setDate(today.getDate() - today.getDay())
      const weekEnd = new Date(weekStart)
      weekEnd.setDate(weekStart.getDate() + 6)
      filters.value.startDate = weekStart.toISOString().split('T')[0]
      filters.value.endDate = weekEnd.toISOString().split('T')[0]
      break
    case 'month':
      filters.value.period = 'month'
      break
    case 'all':
      filters.value.period = 'all'
      break
  }
  
  fetchData()
}

// Lifecycle
onMounted(() => {
  fetchData()
})
</script>
