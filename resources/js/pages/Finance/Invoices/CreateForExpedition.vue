<template>
    <AppLayout title="Create Invoice">

        <div class="py-12">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <!-- Page Header (Dashboard style) -->
                <div class="flex items-center justify-between mb-8">
                    <div>
                        <h2 class="text-2xl font-semibold leading-tight text-gray-900 dark:text-white tracking-tight">
                            Create Invoice
                        </h2>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                            Create invoice for expedition {{ expedition.order_number }}
                        </p>
                    </div>
                    <Link
                        :href="route('invoices.create')"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-gradient-to-r from-gray-700 to-gray-900 text-white shadow-sm hover:shadow transition-all duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-gray-600"
                    >
                        <ArrowLeft class="w-4 h-4" />
                        <span class="font-medium">Back to Selection</span>
                    </Link>
                </div>
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    <!-- Expedition Summary -->
                    <div class="lg:col-span-1 space-y-6">
                        <!-- Basic Expedition Info -->
                        <div class="bg-white/80 dark:bg-gray-800/80 backdrop-blur overflow-hidden shadow-sm sm:rounded-2xl border border-gray-200 dark:border-gray-700">
                            <div class="p-6">
                                <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">
                                    Expedition Summary
                                </h3>
                                
                                <div class="space-y-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                            Order Number
                                        </label>
                                        <p class="mt-1 text-sm text-gray-900 dark:text-white">
                                            {{ expedition.order_number }}
                                        </p>
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                            Customer
                                        </label>
                                        <p class="mt-1 text-sm text-gray-900 dark:text-white">
                                            {{ expedition.customer?.name || 'N/A' }}
                                        </p>
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                            Route
                                        </label>
                                        <p class="mt-1 text-sm text-gray-900 dark:text-white">
                                            {{ expedition.route?.name || 'N/A' }}
                                        </p>
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                            Type
                                        </label>
                                        <p class="mt-1 text-sm text-gray-900 dark:text-white">
                                            <span v-if="expedition.expedition_type === 'fleet'">
                                                Own Fleet
                                            </span>
                                            <span v-else-if="expedition.expedition_type === 'vendor'">
                                                Vendor
                                            </span>
                                            <span v-else>N/A</span>
                                        </p>
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                            Input Date
                                        </label>
                                        <p class="mt-1 text-sm text-gray-900 dark:text-white">
                                            {{ formatDate(expedition.input_date) }}
                                        </p>
                                    </div>

                                    <div class="border-t pt-4">
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                            Total Cost
                                        </label>
                                        <p class="mt-1 text-lg font-semibold text-gray-900 dark:text-white">
                                            {{ formatCurrency(totalCost) }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Vendor Summary (if expedition uses vendor) -->
                        <div v-if="expedition.expedition_type === 'vendor'" class="bg-white/80 dark:bg-gray-800/80 backdrop-blur overflow-hidden shadow-sm sm:rounded-2xl border border-gray-200 dark:border-gray-700">
                            <div class="p-6">
                                <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">
                                    Vendor Summary
                                </h3>
                                
                                <div class="space-y-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                            Company
                                        </label>
                                        <p class="mt-1 text-sm text-gray-900 dark:text-white">
                                            {{ expedition.vendor?.company || 'N/A' }}
                                        </p>
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                            PIC
                                        </label>
                                        <p class="mt-1 text-sm text-gray-900 dark:text-white">
                                            {{ expedition.vendor?.pic || 'N/A' }}
                                        </p>
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                            Phone
                                        </label>
                                        <p class="mt-1 text-sm text-gray-900 dark:text-white">
                                            {{ expedition.vendor?.phone || 'N/A' }}
                                        </p>
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                            Moda
                                        </label>
                                        <p class="mt-1 text-sm text-gray-900 dark:text-white">
                                            {{ expedition.vendor?.moda || 'N/A' }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Fleet Summary (if expedition uses own fleet) -->
                        <div v-if="expedition.expedition_type === 'fleet'" class="bg-white/80 dark:bg-gray-800/80 backdrop-blur overflow-hidden shadow-sm sm:rounded-2xl border border-gray-200 dark:border-gray-700">
                            <div class="p-6">
                                <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">
                                    Fleet Summary
                                </h3>
                                
                                <div class="space-y-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                            Plate Number
                                        </label>
                                        <p class="mt-1 text-sm text-gray-900 dark:text-white">
                                            {{ expedition.fleet?.plate_number || 'N/A' }}
                                        </p>
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                            Fleet Type
                                        </label>
                                        <p class="mt-1 text-sm text-gray-900 dark:text-white">
                                            {{ expedition.fleet?.fleet_type?.name || 'N/A' }}
                                        </p>
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                            Description
                                        </label>
                                        <p class="mt-1 text-sm text-gray-900 dark:text-white">
                                            {{ expedition.fleet?.description || 'N/A' }}
                                        </p>
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                            Driver
                                        </label>
                                        <p class="mt-1 text-sm text-gray-900 dark:text-white">
                                            {{ expedition.driver?.name || 'N/A' }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Invoice Form -->
                    <div class="lg:col-span-2 space-y-6">
                        <!-- Financial Summary -->
                        <div class="bg-white/80 dark:bg-gray-800/80 backdrop-blur overflow-hidden shadow-sm sm:rounded-2xl border border-gray-200 dark:border-gray-700">
                            <div class="p-6">
                                <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">
                                    Financial Summary
                                </h3>
                                
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <!-- Cost Breakdown -->
                                    <div>
                                        <h4 class="text-md font-medium text-gray-900 dark:text-white mb-3">
                                            Cost Breakdown
                                        </h4>
                                        <div class="space-y-2">
                                            <!-- Vendor Cost Details (if expedition uses vendor) -->
                                            <template v-if="expedition.expedition_type === 'vendor' && expedition.vendor_costs">
                                                <div class="flex justify-between text-sm">
                                                    <span class="text-gray-600 dark:text-gray-400">Origin Cost:</span>
                                                    <span class="text-gray-900 dark:text-white">{{ formatCurrency(expedition.vendor_costs.origin_cost || 0) }}</span>
                                                </div>
                                                <div class="flex justify-between text-sm">
                                                    <span class="text-gray-600 dark:text-gray-400">Freight Cost:</span>
                                                    <span class="text-gray-900 dark:text-white">{{ formatCurrency(expedition.vendor_costs.freight_cost || 0) }}</span>
                                                </div>
                                                <div class="flex justify-between text-sm">
                                                    <span class="text-gray-600 dark:text-gray-400">Destination Cost:</span>
                                                    <span class="text-gray-900 dark:text-white">{{ formatCurrency(expedition.vendor_costs.destination_cost || 0) }}</span>
                                                </div>
                                                <div class="flex justify-between text-sm">
                                                    <span class="text-gray-600 dark:text-gray-400">Insurance Cost:</span>
                                                    <span class="text-gray-900 dark:text-white">{{ formatCurrency(expedition.vendor_costs.insurance_cost || 0) }}</span>
                                                </div>
                                                <div class="flex justify-between text-sm">
                                                    <span class="text-gray-600 dark:text-gray-400">Other Cost:</span>
                                                    <span class="text-gray-900 dark:text-white">{{ formatCurrency(expedition.vendor_costs.other_cost || 0) }}</span>
                                                </div>
                                                <div class="border-t pt-2 mt-2">
                                                    <div class="flex justify-between text-sm font-semibold">
                                                        <span class="text-gray-900 dark:text-white">Vendor Total:</span>
                                                        <span class="text-gray-900 dark:text-white">{{ formatCurrency(expedition.vendor_costs.total_cost || 0) }}</span>
                                                    </div>
                                                </div>
                                            </template>

                                            <!-- Fleet Cost Details (if expedition uses own fleet) -->
                                            <template v-if="expedition.expedition_type === 'fleet' && expedition.fleet_costs">
                                                <div class="flex justify-between text-sm">
                                                    <span class="text-gray-600 dark:text-gray-400">Transportation Cost:</span>
                                                    <span class="text-gray-900 dark:text-white">{{ formatCurrency(expedition.fleet_costs.transportation_cost || 0) }}</span>
                                                </div>
                                                <div class="flex justify-between text-sm">
                                                    <span class="text-gray-600 dark:text-gray-400">Fuel Cost:</span>
                                                    <span class="text-gray-900 dark:text-white">{{ formatCurrency(expedition.fleet_costs.fuel_cost || 0) }}</span>
                                                </div>
                                                <div class="flex justify-between text-sm">
                                                    <span class="text-gray-600 dark:text-gray-400">Tolling Cost:</span>
                                                    <span class="text-gray-900 dark:text-white">{{ formatCurrency(expedition.fleet_costs.tolling_cost || 0) }}</span>
                                                </div>
                                                <div class="flex justify-between text-sm">
                                                    <span class="text-gray-600 dark:text-gray-400">Port Cost:</span>
                                                    <span class="text-gray-900 dark:text-white">{{ formatCurrency(expedition.fleet_costs.port_cost || 0) }}</span>
                                                </div>
                                                <div class="flex justify-between text-sm">
                                                    <span class="text-gray-600 dark:text-gray-400">Insurance Cost:</span>
                                                    <span class="text-gray-900 dark:text-white">{{ formatCurrency(expedition.fleet_costs.insurance_cost || 0) }}</span>
                                                </div>
                                                <div class="flex justify-between text-sm">
                                                    <span class="text-gray-600 dark:text-gray-400">Driver Cost:</span>
                                                    <span class="text-gray-900 dark:text-white">{{ formatCurrency(expedition.fleet_costs.driver_cost || 0) }}</span>
                                                </div>
                                                <div class="flex justify-between text-sm">
                                                    <span class="text-gray-600 dark:text-gray-400">Other Cost:</span>
                                                    <span class="text-gray-900 dark:text-white">{{ formatCurrency(expedition.fleet_costs.other_cost || 0) }}</span>
                                                </div>
                                                <div class="border-t pt-2 mt-2">
                                                    <div class="flex justify-between text-sm font-semibold">
                                                        <span class="text-gray-900 dark:text-white">Total Cost:</span>
                                                        <span class="text-gray-900 dark:text-white">{{ formatCurrency(expedition.fleet_costs.total_cost || 0) }}</span>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>
                                    </div>

                                    <!-- Revenue Breakdown -->
                                    <div>
                                        <h4 class="text-md font-medium text-gray-900 dark:text-white mb-3">
                                            Revenue Breakdown
                                        </h4>
                                        <div class="space-y-2">
                                            <!-- Vendor Revenue Details (if expedition uses vendor) -->
                                            <template v-if="expedition.expedition_type === 'vendor' && expedition.vendor_costs">
                                                <div class="flex justify-between text-sm">
                                                    <span class="text-gray-600 dark:text-gray-400">Total Cost:</span>
                                                    <span class="text-gray-900 dark:text-white">{{ formatCurrency(expedition.vendor_costs.total_cost || 0) }}</span>
                                                </div>
                                                <div class="flex justify-between text-sm">
                                                    <span class="text-gray-600 dark:text-gray-400">Sales Amount:</span>
                                                    <span class="text-gray-900 dark:text-white">{{ formatCurrency(expedition.vendor_costs.sales_amount || 0) }} <span class="text-xs text-gray-500">({{ calculateSalesPercentage(expedition.vendor_costs.sales_amount || 0, expedition.vendor_costs.total_cost || 0) }}%)</span></span>
                                                </div>
                                                <div class="border-t pt-2 mt-2">
                                                    <div class="flex justify-between text-sm font-semibold">
                                                        <span class="text-gray-900 dark:text-white">Total Sales:</span>
                                                        <span class="text-gray-900 dark:text-white">{{ formatCurrency((expedition.vendor_costs.total_cost || 0) + (expedition.vendor_costs.sales_amount || 0)) }}</span>
                                                    </div>
                                                </div>
                                            </template>

                                            <!-- Fleet Revenue Details (if expedition uses own fleet) -->
                                            <template v-else-if="expedition.expedition_type === 'fleet' && expedition.fleet_costs">
                                                <div class="flex justify-between text-sm">
                                                    <span class="text-gray-600 dark:text-gray-400">Total Cost:</span>
                                                    <span class="text-gray-900 dark:text-white">{{ formatCurrency(expedition.fleet_costs.total_cost || 0) }}</span>
                                                </div>
                                                <div class="flex justify-between text-sm">
                                                    <span class="text-gray-600 dark:text-gray-400">Sales Amount:</span>
                                                    <span class="text-gray-900 dark:text-white">{{ formatCurrency(expedition.fleet_costs.sales_amount || 0) }} <span class="text-xs text-gray-500">({{ calculateSalesPercentage(expedition.fleet_costs.sales_amount || 0, expedition.fleet_costs.total_cost || 0) }}%)</span></span>
                                                </div>
                                                <div class="border-t pt-2 mt-2">
                                                    <div class="flex justify-between text-sm font-semibold">
                                                        <span class="text-gray-900 dark:text-white">Total Sales:</span>
                                                        <span class="text-gray-900 dark:text-white">{{ formatCurrency((expedition.fleet_costs.total_cost || 0) + (expedition.fleet_costs.sales_amount || 0)) }}</span>
                                                    </div>
                                                </div>
                                            </template>

                                            <!-- Fallback for other expedition types -->
                                            <template v-else>
                                                <div class="flex justify-between text-sm">
                                                    <span class="text-gray-600 dark:text-gray-400">Sales Amount:</span>
                                                    <span class="text-gray-900 dark:text-white">{{ formatCurrency(expedition.sales_amount || 0) }}</span>
                                                </div>
                                                <div class="border-t pt-2 mt-2">
                                                    <div class="flex justify-between text-sm font-semibold">
                                                        <span class="text-gray-900 dark:text-white">Total Revenue:</span>
                                                        <span class="text-gray-900 dark:text-white">{{ formatCurrency(expedition.sales_amount || 0) }}</span>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Invoice Form -->
                        <div class="bg-white/80 dark:bg-gray-800/80 backdrop-blur overflow-hidden shadow-sm sm:rounded-2xl border border-gray-200 dark:border-gray-700">
                            <div class="p-6">
                                <form @submit.prevent="submitForm">
                                    <div class="space-y-6">
                                        <!-- Invoice Number -->
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                                Invoice Number *
                                            </label>
                                            <input
                                                v-model="form.invoice_number"
                                                type="text"
                                                readonly
                                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm bg-gray-50 dark:bg-gray-700 text-gray-500 dark:text-gray-400"
                                            />
                                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                                Auto-generated invoice number
                                            </p>
                                        </div>

                                        <!-- Invoice Date -->
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                                Invoice Date *
                                            </label>
                                            <input
                                                v-model="form.invoice_date"
                                                type="date"
                                                required
                                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                                            />
                                        </div>

                                        <!-- Revenue -->
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                                Revenue *
                                            </label>
                                            <div class="relative">
                                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                                    <span class="text-gray-500 dark:text-gray-400 sm:text-sm">IDR</span>
                                                </div>
                                                <input
                                                    v-model="form.revenue"
                                                    type="number"
                                                    min="0"
                                                    required
                                                    class="w-full pl-12 pr-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                                                    placeholder="0"
                                                />
                                            </div>
                                        </div>

                                        <!-- Cost -->
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                                Cost *
                                            </label>
                                            <div class="relative">
                                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                                    <span class="text-gray-500 dark:text-gray-400 sm:text-sm">IDR</span>
                                                </div>
                                                <input
                                                    v-model="form.cost"
                                                    type="number"
                                                    min="0"
                                                    required
                                                    class="w-full pl-12 pr-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                                                    placeholder="0"
                                                />
                                            </div>
                                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                                Default: {{ formatCurrency(totalCost) }}
                                            </p>
                                        </div>

                                        <!-- Type Credit -->
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                                Credit Payment Type *
                                            </label>
                                            <select
                                                v-model="form.type_credit"
                                                required
                                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                                            >
                                                <option value="">Select payment type</option>
                                                <option value="cash">Cash</option>
                                                <option value="top">Terms of Payment (TOP)</option>
                                            </select>
                                        </div>

                                         <!-- Due Date Credit (conditional if type_credit is TOP) -->
                                         <div v-if="form.type_credit === 'top'">
                                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                                Credit Due Date (Days) *
                                            </label>
                                            <input
                                                v-model="form.due_date_credit"
                                                type="number"
                                                min="1"
                                                required
                                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                                                :placeholder="defaultDueDateCredit.toString()"
                                            />
                                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                                Number of days for credit payment terms (Default: {{ defaultDueDateCredit }} days from vendor)
                                            </p>
                                        </div>

                                        <!-- Type Debit -->
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                                Debit Payment Type *
                                            </label>
                                            <select
                                                v-model="form.type_debit"
                                                required
                                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                                            >
                                                <option value="">Select payment type</option>
                                                <option value="cash">Cash</option>
                                                <option value="top">Terms of Payment (TOP)</option>
                                            </select>
                                        </div>

                                        <!-- Due Date Debit (conditional if type_debit is TOP) -->
                                        <div v-if="form.type_debit === 'top'">
                                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                                Debit Due Date (Days) *
                                            </label>
                                            <input
                                                v-model="form.due_date_debit"
                                                type="number"
                                                min="1"
                                                required
                                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                                                :placeholder="defaultDueDateDebit.toString()"
                                            />
                                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                                Number of days for debit payment terms (Default: {{ defaultDueDateDebit }} days from customer)
                                            </p>
                                        </div>


                                        
                                    </div>

                                    <!-- Form Actions -->
                                    <div class="mt-8 flex justify-end space-x-3">
                                        <Link
                                            :href="route('invoices.create')"
                                            class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-xl shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-gray-300 dark:border-gray-600 dark:hover:bg-gray-600"
                                        >
                                            Cancel
                                        </Link>
                                        <button
                                            type="submit"
                                            :disabled="processing"
                                            class="px-4 py-2 text-sm font-medium text-white rounded-xl shadow-sm bg-gradient-to-r from-blue-600 to-indigo-600 hover:shadow focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 disabled:opacity-50 disabled:cursor-not-allowed"
                                        >
                                            {{ processing ? 'Creating...' : 'Create Invoice' }}
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<script setup lang="ts">
import { reactive, computed, watch } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { ArrowLeft } from 'lucide-vue-next';

interface Expedition {
    id: number;
    order_number: string;
    input_date: string;
    expedition_type: 'vendor' | 'fleet';
    sales_amount?: number;
    customer?: {
        name: string;
    };
    route?: {
        name: string;
    };
    fleet?: {
        plate_number: string;
        description?: string;
        fleet_type?: {
            name: string;
        };
    };
    vendor?: {
        company: string;
        pic?: string;
        phone?: string;
        moda?: string;
    };
    driver?: {
        name: string;
    };
    vendor_costs?: {
        origin_cost?: number;
        freight_cost?: number;
        destination_cost?: number;
        insurance_cost?: number;
        other_cost?: number;
        total_cost?: number;
        sales_amount?: number;
        sales_percentage?: number;
        sales_total?: number;
    };
    fleet_costs?: {
        transportation_cost?: number;
        fuel_cost?: number;
        tolling_cost?: number;
        port_cost?: number;
        insurance_cost?: number;
        driver_cost?: number;
        other_cost?: number;
        total_cost?: number;
        sales_amount?: number;
        sales_percentage?: number;
        sales_total?: number;
    };
    other_costs?: Array<{
        amount?: number;
    }>;
}

interface Props {
    expedition: Expedition;
    totalCost: number;
    invoiceNumber: string;
    defaultDueDateCredit: number;
    defaultDueDateDebit: number;
}

const props = defineProps<Props>();

const getTotalSales = () => {
    if (props.expedition.expedition_type === 'vendor' && props.expedition.vendor_costs) {
        return (props.expedition.vendor_costs.total_cost || 0) + (props.expedition.vendor_costs.sales_amount || 0);
    }
    if (props.expedition.expedition_type === 'fleet' && props.expedition.fleet_costs) {
        return (props.expedition.fleet_costs.total_cost || 0) + (props.expedition.fleet_costs.sales_amount || 0);
    }
    return props.expedition.sales_amount || 0;
};

const form = useForm({
    expedition_id: props.expedition.id,
    invoice_number: props.invoiceNumber,
    invoice_date: new Date().toISOString().split('T')[0],
    revenue: getTotalSales(),
    cost: props.totalCost,
    type_credit: '',
    type_debit: '',
    due_date_credit: null as number | null,
    due_date_debit: null as number | null,
});

const processing = computed(() => form.processing);

// Watchers to auto-fill default due dates when payment type changes to 'top'
watch(() => form.type_credit, (newValue) => {
    if (newValue === 'top' && props.defaultDueDateCredit > 0) {
        form.due_date_credit = props.defaultDueDateCredit;
    } else if (newValue === 'cash') {
        form.due_date_credit = null;
    }
});

watch(() => form.type_debit, (newValue) => {
    if (newValue === 'top' && props.defaultDueDateDebit > 0) {
        form.due_date_debit = props.defaultDueDateDebit;
    } else if (newValue === 'cash') {
        form.due_date_debit = null;
    }
});

const estimatedProfit = computed(() => {
    return form.revenue - props.totalCost;
});

const submitForm = () => {
    form.post(route('invoices.store'), {
        onSuccess: () => {
            // Redirect will be handled by the controller
        },
    });
};

const formatDate = (date: string) => {
    return new Date(date).toLocaleDateString('id-ID', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
    });
};

const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    }).format(amount);
};

const calculateSalesPercentage = (salesAmount: number, totalCost: number) => {
    if (totalCost === 0) return 0;
    return ((salesAmount / totalCost) * 100).toFixed(2);
};
</script>
