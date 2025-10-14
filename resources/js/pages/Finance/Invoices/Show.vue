<template>
    <AppLayout title="Invoice Detail">
        <div class="py-12">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <!-- Page Header -->
                <div class="flex items-center justify-between mb-8">
                    <div>
                        <h2 class="text-2xl font-semibold leading-tight text-gray-900 dark:text-white tracking-tight">
                            Invoice Detail
                        </h2>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                            {{ invoice.invoice_number }}
                        </p>
                    </div>
                    <Link
                        :href="route('invoices.index')"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-gradient-to-r from-gray-700 to-gray-900 text-white shadow-sm hover:shadow transition-all duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-gray-600"
                    >
                        <ArrowLeft class="w-4 h-4" />
                        <span class="font-medium">Back to Invoices</span>
                    </Link>
                </div>

                <!-- Modern Hero Section -->
                <div class="bg-gradient-to-br from-blue-50 via-white to-indigo-50 dark:from-gray-800 dark:via-gray-900 dark:to-gray-800 rounded-3xl p-8 mb-8 border border-gray-200 dark:border-gray-700 shadow-lg">
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
                        <!-- Invoice Header -->
                        <div class="flex-1">
                            <div class="flex items-center gap-4 mb-4">
                                <div class="p-3 bg-blue-100 dark:bg-blue-900 rounded-2xl">
                                    <DollarSign class="w-6 h-6 text-blue-600 dark:text-blue-400" />
                                </div>
                                <div>
                                    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">
                                        {{ invoice.invoice_number }}
                                    </h1>
                                    <p class="text-sm text-gray-600 dark:text-gray-400">
                                        Invoice Date: {{ formatDate(invoice.invoice_date) }}
                                    </p>
                                </div>
                            </div>
                            
                            <!-- Quick Info Cards -->
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div class="bg-white/60 dark:bg-gray-800/60 backdrop-blur rounded-xl p-4 border border-gray-200 dark:border-gray-700">
                                    <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Revenue</p>
                                    <p class="text-lg font-semibold text-gray-900 dark:text-white">{{ formatCurrency(invoice.revenue) }}</p>
                                </div>
                                <div class="bg-white/60 dark:bg-gray-800/60 backdrop-blur rounded-xl p-4 border border-gray-200 dark:border-gray-700">
                                    <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Cost</p>
                                    <p class="text-lg font-semibold text-gray-900 dark:text-white">{{ formatCurrency(invoice.cost) }}</p>
                                </div>
                                <div class="bg-white/60 dark:bg-gray-800/60 backdrop-blur rounded-xl p-4 border border-gray-200 dark:border-gray-700">
                                    <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Profit</p>
                                    <p class="text-lg font-semibold text-green-600 dark:text-green-400">{{ formatCurrency(invoice.revenue - invoice.cost) }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Status & Actions -->
                        <div class="flex flex-col sm:flex-row lg:flex-col gap-4">
                            <div class="flex items-center gap-3">
                                <span
                                    :class="[
                                        'inline-flex px-3 py-1 text-sm font-semibold rounded-full',
                                        invoice.is_credit_paid && invoice.is_debit_paid ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-800 dark:text-emerald-100' : 'bg-yellow-100 text-yellow-800 dark:bg-yellow-800 dark:text-yellow-100'
                                    ]"
                                >
                                    {{ invoice.is_credit_paid && invoice.is_debit_paid ? 'Fully Paid' : 'Pending Payment' }}
                                </span>
                            </div>
                            <div class="text-right lg:text-left">
                                <p class="text-xs text-gray-500 dark:text-gray-400">Created by</p>
                                <p class="text-sm font-medium text-gray-900 dark:text-white">{{ invoice.creator?.name || 'N/A' }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Modern Grid Layout -->
                <div class="grid grid-cols-1 xl:grid-cols-3 gap-8">
                    <!-- Left Column: Information Cards -->
                    <div class="xl:col-span-1 space-y-6">
                        <!-- Invoice Details Card -->
                        <div class="bg-white/80 dark:bg-gray-800/80 backdrop-blur overflow-hidden shadow-sm rounded-2xl border border-gray-200 dark:border-gray-700 hover:shadow-md transition-shadow">
                            <div class="p-6">
                                <div class="flex items-center gap-3 mb-6">
                                    <div class="p-2 bg-blue-100 dark:bg-blue-900 rounded-lg">
                                        <Calendar class="w-5 h-5 text-blue-600 dark:text-blue-400" />
                                    </div>
                                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Invoice Details</h3>
                                </div>
                                
                                <div class="space-y-4">
                                    <div class="flex justify-between items-center py-2 border-b border-gray-100 dark:border-gray-700">
                                        <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Payment Type (Credit)</span>
                                        <span
                                            :class="[
                                                'inline-flex px-2 py-1 text-xs font-semibold rounded-full',
                                                invoice.type_credit === 'cash' ? 'bg-blue-100 text-blue-800 dark:bg-blue-800 dark:text-blue-100' : 'bg-orange-100 text-orange-800 dark:bg-orange-800 dark:text-orange-100'
                                            ]"
                                        >
                                            {{ invoice.type_credit === 'cash' ? 'Cash' : 'TOP' }}
                                        </span>
                                    </div>

                                    <div v-if="invoice.type_credit === 'top' && invoice.due_date_credit" class="flex justify-between items-center py-2 border-b border-gray-100 dark:border-gray-700">
                                        <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Credit Due Date</span>
                                        <span class="text-sm text-gray-900 dark:text-white">{{ invoice.due_date_credit }} days</span>
                                    </div>

                                    <div class="flex justify-between items-center py-2 border-b border-gray-100 dark:border-gray-700">
                                        <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Payment Type (Debit)</span>
                                        <span
                                            :class="[
                                                'inline-flex px-2 py-1 text-xs font-semibold rounded-full',
                                                invoice.type_debit === 'cash' ? 'bg-blue-100 text-blue-800 dark:bg-blue-800 dark:text-blue-100' : 'bg-orange-100 text-orange-800 dark:bg-orange-800 dark:text-orange-100'
                                            ]"
                                        >
                                            {{ invoice.type_debit === 'cash' ? 'Cash' : 'TOP' }}
                                        </span>
                                    </div>

                                    <div v-if="invoice.type_debit === 'top' && invoice.due_date_debit" class="flex justify-between items-center py-2">
                                        <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Debit Due Date</span>
                                        <span class="text-sm text-gray-900 dark:text-white">{{ invoice.due_date_debit }} days</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Order Information Card -->
                        <div class="bg-white/80 dark:bg-gray-800/80 backdrop-blur overflow-hidden shadow-sm rounded-2xl border border-gray-200 dark:border-gray-700 hover:shadow-md transition-shadow">
                            <div class="p-6">
                                <div class="flex items-center gap-3 mb-6">
                                    <div class="p-2 bg-green-100 dark:bg-green-900 rounded-lg">
                                        <Package class="w-5 h-5 text-green-600 dark:text-green-400" />
                                    </div>
                                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Order Information</h3>
                                </div>
                                
                                <div class="space-y-4">
                                    <div class="flex justify-between items-center py-2 border-b border-gray-100 dark:border-gray-700">
                                        <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Order Number</span>
                                        <span class="text-sm text-gray-900 dark:text-white font-mono">{{ invoice.expedition?.order_number || 'N/A' }}</span>
                                    </div>

                                    <div class="flex justify-between items-center py-2 border-b border-gray-100 dark:border-gray-700">
                                        <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Customer</span>
                                        <span class="text-sm text-gray-900 dark:text-white">{{ invoice.expedition?.customer?.name || 'N/A' }}</span>
                                    </div>

                                    <div class="flex justify-between items-center py-2 border-b border-gray-100 dark:border-gray-700">
                                        <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Route</span>
                                        <span class="text-sm text-gray-900 dark:text-white">{{ invoice.expedition?.origin || 'N/A' }} → {{ invoice.expedition?.destination || 'N/A' }}</span>
                                    </div>

                                    <div class="flex justify-between items-center py-2 border-b border-gray-100 dark:border-gray-700">
                                        <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Type</span>
                                        <span
                                            :class="[
                                                'inline-flex px-2 py-1 text-xs font-semibold rounded-full',
                                                invoice.expedition?.expedition_type === 'vendor' ? 'bg-blue-100 text-blue-800 dark:bg-blue-800 dark:text-blue-100' : 'bg-green-100 text-green-800 dark:bg-green-800 dark:text-green-100'
                                            ]"
                                        >
                                            {{ invoice.expedition?.expedition_type === 'vendor' ? 'Vendor' : 'Own Fleet' }}
                                        </span>
                                    </div>

                                    <div v-if="invoice.expedition?.expedition_type === 'vendor' && invoice.expedition?.vendor" class="flex justify-between items-center py-2 border-b border-gray-100 dark:border-gray-700">
                                        <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Vendor</span>
                                        <span class="text-sm text-gray-900 dark:text-white">{{ invoice.expedition.vendor.company || 'N/A' }}</span>
                                    </div>

                                    <div v-if="invoice.expedition?.expedition_type === 'fleet' && invoice.expedition?.fleet" class="flex justify-between items-center py-2 border-b border-gray-100 dark:border-gray-700">
                                        <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Fleet</span>
                                        <span class="text-sm text-gray-900 dark:text-white font-mono">{{ invoice.expedition.fleet.plate_number || 'N/A' }}</span>
                                    </div>

                                    <div v-if="invoice.expedition?.driver" class="flex justify-between items-center py-2">
                                        <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Driver</span>
                                        <span class="text-sm text-gray-900 dark:text-white">{{ invoice.expedition.driver.name || 'N/A' }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Customer Information Card -->
                        <div class="bg-white/80 dark:bg-gray-800/80 backdrop-blur overflow-hidden shadow-sm rounded-2xl border border-gray-200 dark:border-gray-700 hover:shadow-md transition-shadow">
                            <div class="p-6">
                                <div class="flex items-center gap-3 mb-6">
                                    <div class="p-2 bg-purple-100 dark:bg-purple-900 rounded-lg">
                                        <User class="w-5 h-5 text-purple-600 dark:text-purple-400" />
                                    </div>
                                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Customer Information</h3>
                                </div>
                                
                                <div class="space-y-4">
                                    <div class="flex justify-between items-center py-2 border-b border-gray-100 dark:border-gray-700">
                                        <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Company</span>
                                        <span class="text-sm text-gray-900 dark:text-white">{{ invoice.expedition?.customer?.name || 'N/A' }}</span>
                                    </div>

                                    <div v-if="invoice.expedition?.customer?.address" class="flex justify-between items-center py-2 border-b border-gray-100 dark:border-gray-700">
                                        <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Address</span>
                                        <span class="text-sm text-gray-900 dark:text-white">{{ invoice.expedition.customer.address }}</span>
                                    </div>

                                    <div v-if="invoice.expedition?.customer?.phone" class="flex justify-between items-center py-2 border-b border-gray-100 dark:border-gray-700">
                                        <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Phone</span>
                                        <span class="text-sm text-gray-900 dark:text-white">{{ invoice.expedition.customer.phone }}</span>
                                    </div>

                                    <div v-if="invoice.expedition?.customer?.email" class="flex justify-between items-center py-2 border-b border-gray-100 dark:border-gray-700">
                                        <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Email</span>
                                        <span class="text-sm text-gray-900 dark:text-white">{{ invoice.expedition.customer.email }}</span>
                                    </div>

                                    <div v-if="invoice.expedition?.customer?.npwp" class="flex justify-between items-center py-2 border-b border-gray-100 dark:border-gray-700">
                                        <span class="text-sm font-medium text-gray-500 dark:text-gray-400">NPWP</span>
                                        <span class="text-sm text-gray-900 dark:text-white font-mono">{{ invoice.expedition.customer.npwp }}</span>
                                    </div>

                                    <div v-if="invoice.expedition?.customer?.pic_name" class="flex justify-between items-center py-2 border-b border-gray-100 dark:border-gray-700">
                                        <span class="text-sm font-medium text-gray-500 dark:text-gray-400">PIC Name</span>
                                        <span class="text-sm text-gray-900 dark:text-white">{{ invoice.expedition.customer.pic_name }}</span>
                                    </div>

                                    <div v-if="invoice.expedition?.customer?.pic_phone" class="flex justify-between items-center py-2 border-b border-gray-100 dark:border-gray-700">
                                        <span class="text-sm font-medium text-gray-500 dark:text-gray-400">PIC Phone</span>
                                        <span class="text-sm text-gray-900 dark:text-white">{{ invoice.expedition.customer.pic_phone }}</span>
                                    </div>

                                    <div v-if="invoice.expedition?.customer?.due_date" class="flex justify-between items-center py-2">
                                        <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Default Due Date</span>
                                        <span class="text-sm text-gray-900 dark:text-white">{{ invoice.expedition.customer.due_date }} days</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Payment Management -->
                    <div class="xl:col-span-2 space-y-6">
                        <!-- Credit Section -->
                        <div class="bg-white/80 dark:bg-gray-800/80 backdrop-blur overflow-hidden shadow-sm sm:rounded-2xl border border-gray-200 dark:border-gray-700">
                            <div class="p-6">
                                <!-- Header -->
                                <div class="flex items-center justify-between mb-6">
                                    <div class="flex items-center space-x-3">
                                        <div class="p-2 bg-blue-100 dark:bg-blue-900 rounded-lg">
                                            <DollarSign class="w-5 h-5 text-blue-600 dark:text-blue-400" />
                                        </div>
                                        <div>
                                            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                                                Credit Management
                                            </h3>
                                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                                Cost Payment Tracking
                                            </p>
                                        </div>
                                    </div>
                                    <div class="flex items-center space-x-3">
                                        <div class="text-right">
                                            <p class="text-sm text-gray-500 dark:text-gray-400">Remaining</p>
                                            <p class="text-lg font-semibold text-gray-900 dark:text-white">
                                                {{ formatCurrency(invoice.remaining_credit) }}
                                            </p>
                                        </div>
                                        <span
                                            :class="[
                                                'inline-flex px-3 py-1 text-sm font-semibold rounded-full',
                                                invoice.is_credit_paid ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-800 dark:text-emerald-100' : 'bg-yellow-100 text-yellow-800 dark:bg-yellow-800 dark:text-yellow-100'
                                            ]"
                                        >
                                            {{ invoice.is_credit_paid ? 'Paid' : 'Unpaid' }}
                                        </span>
                                    </div>
                                </div>

                                <!-- Add Credit Form -->
                                <form v-if="!invoice.is_credit_paid" @submit.prevent="submitCredit" class="mb-6 p-6 bg-gradient-to-r from-blue-50 to-indigo-50 dark:from-gray-700 dark:to-gray-600 rounded-xl border border-blue-200 dark:border-gray-600">
                                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                                Payment Date *
                                            </label>
                                            <input
                                                v-model="creditForm.date"
                                                type="date"
                                                required
                                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white transition-colors"
                                            />
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                                Amount *
                                            </label>
                                            <div class="relative">
                                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                                    <span class="text-gray-500 dark:text-gray-400 text-sm">IDR</span>
                                                </div>
                                                <input
                                                    v-model="creditForm.amount"
                                                    type="number"
                                                    min="1"
                                                    :max="invoice.remaining_credit"
                                                    :readonly="isCreditCash"
                                                    :disabled="isCreditCash"
                                                    required
                                                    class="w-full pl-12 pr-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white transition-colors disabled:opacity-60 disabled:cursor-not-allowed"
                                                    placeholder="0"
                                                />
                                            </div>
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                                Description
                                            </label>
                                            <input
                                                v-model="creditForm.description"
                                                type="text"
                                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white transition-colors"
                                                placeholder="Payment description"
                                            />
                                        </div>
                                        <div class="flex items-end">
                                            <button
                                                type="submit"
                                                :disabled="creditForm.processing || invoice.is_credit_paid"
                                                class="w-full px-4 py-2 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 text-white font-semibold text-sm hover:shadow focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-blue-500 transition-all duration-200 disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2"
                                            >
                                                <Plus v-if="!creditForm.processing" class="w-4 h-4" />
                                                <Loader2 v-else class="w-4 h-4 animate-spin" />
                                                <span>{{ creditForm.processing ? 'Adding...' : 'Add Credit' }}</span>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- File Upload Section -->
                                    <div class="mt-4">
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                            Payment Proof (Optional)
                                        </label>
                                        <div class="relative">
                                                <input
                                                    ref="creditFileInput"
                                                type="file"
                                                @change="onCreditFileChange"
                                                accept=".jpg,.jpeg,.png,.pdf"
                                                class="hidden"
                                            />
                                            <div
                                                @click="triggerCreditFile"
                                                @dragover.prevent
                                                @dragenter.prevent
                                                @drop.prevent="onCreditFileDrop"
                                                class="border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-xl p-6 text-center hover:border-blue-400 dark:hover:border-blue-500 cursor-pointer transition-colors"
                                                :class="{ 'border-blue-400 dark:border-blue-500 bg-blue-50 dark:bg-blue-900/20': creditForm.attachment }"
                                            >
                                                <div v-if="!creditForm.attachment" class="space-y-2">
                                                    <Upload class="w-8 h-8 text-gray-400 mx-auto" />
                                                    <p class="text-sm text-gray-600 dark:text-gray-400">
                                                        Click to upload or drag and drop
                                                    </p>
                                                    <p class="text-xs text-gray-500 dark:text-gray-500">
                                                        JPG, PNG, PDF (max 5MB)
                                                    </p>
                                                </div>
                                                <div v-else class="space-y-2">
                                                    <FileText class="w-8 h-8 text-blue-500 mx-auto" />
                                                    <p class="text-sm text-blue-600 dark:text-blue-400 font-medium">
                                                        {{ creditForm.attachment.name }}
                                                    </p>
                                                    <p class="text-xs text-gray-500 dark:text-gray-500">
                                                        {{ formatFileSize(creditForm.attachment.size) }}
                                                    </p>
                                                    <button
                                                        type="button"
                                                        @click.stop="removeCreditFile"
                                                        class="text-red-500 hover:text-red-700 text-xs"
                                                    >
                                                        Remove
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Error Messages -->
                                    <div v-if="creditForm.errors.amount" class="mt-3 p-3 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-xl">
                                        <p class="text-sm text-red-600 dark:text-red-400">{{ creditForm.errors.amount }}</p>
                                    </div>
                                </form>

                                <!-- Credit History -->
                                <div v-if="invoice.credits && invoice.credits.length > 0">
                                    <div class="flex items-center space-x-2 mb-4">
                                        <div class="p-1 bg-blue-100 dark:bg-blue-900 rounded">
                                            <Clock class="w-4 h-4 text-blue-600 dark:text-blue-400" />
                                        </div>
                                        <h4 class="text-md font-semibold text-gray-900 dark:text-white">
                                            Payment History
                                        </h4>
                                    </div>
                                    <div class="space-y-3">
                                        <div
                                            v-for="credit in invoice.credits"
                                            :key="credit.id"
                                            class="flex items-center justify-between p-4 bg-white dark:bg-gray-700 rounded-xl border border-gray-200 dark:border-gray-600 shadow-sm hover:shadow-md transition-shadow"
                                        >
                                            <div class="flex-1">
                                                <div class="flex items-center space-x-4">
                                                    <div class="p-2 bg-blue-100 dark:bg-blue-900 rounded-lg">
                                                        <DollarSign class="w-4 h-4 text-blue-600 dark:text-blue-400" />
                                                    </div>
                                                    <div>
                                                        <div class="flex items-center space-x-3">
                                                            <span class="text-lg font-semibold text-gray-900 dark:text-white">
                                                                {{ formatCurrency(credit.amount) }}
                                                            </span>
                                                            <span class="text-sm text-gray-500 dark:text-gray-400">
                                                                {{ formatDate(credit.date) }}
                                                            </span>
                                                        </div>
                                                        <p v-if="credit.description" class="text-sm text-gray-600 dark:text-gray-300 mt-1">
                                                            {{ credit.description }}
                                                        </p>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="flex items-center space-x-3">
                                                <div class="text-right">
                                                    <p class="text-xs text-gray-500 dark:text-gray-400">Created by</p>
                                                    <p class="text-sm font-medium text-gray-900 dark:text-white">
                                                        {{ credit.creator?.name || 'N/A' }}
                                                    </p>
                                                </div>
                                                <a
                                                    v-if="credit.attachment_url"
                                                    :href="credit.attachment_url"
                                                    target="_blank"
                                                    class="p-2 bg-gray-100 dark:bg-gray-600 rounded-lg text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300 transition-colors"
                                                >
                                                    <Eye class="w-4 h-4" />
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Debit Section -->
                        <div class="bg-white/80 dark:bg-gray-800/80 backdrop-blur overflow-hidden shadow-sm sm:rounded-2xl border border-gray-200 dark:border-gray-700">
                            <div class="p-6">
                                <!-- Header -->
                                <div class="flex items-center justify-between mb-6">
                                    <div class="flex items-center space-x-3">
                                        <div class="p-2 bg-green-100 dark:bg-green-900 rounded-lg">
                                            <TrendingUp class="w-5 h-5 text-green-600 dark:text-green-400" />
                                        </div>
                                        <div>
                                            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                                                Debit Management
                                            </h3>
                                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                                Revenue Payment Tracking
                                            </p>
                                        </div>
                                    </div>
                                    <div class="flex items-center space-x-3">
                                        <div class="text-right">
                                            <p class="text-sm text-gray-500 dark:text-gray-400">Remaining</p>
                                            <p class="text-lg font-semibold text-gray-900 dark:text-white">
                                                {{ formatCurrency(invoice.remaining_debit) }}
                                            </p>
                                        </div>
                                        <span
                                            :class="[
                                                'inline-flex px-3 py-1 text-sm font-semibold rounded-full',
                                                invoice.is_debit_paid ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-800 dark:text-emerald-100' : 'bg-yellow-100 text-yellow-800 dark:bg-yellow-800 dark:text-yellow-100'
                                            ]"
                                        >
                                            {{ invoice.is_debit_paid ? 'Paid' : 'Unpaid' }}
                                        </span>
                                    </div>
                                </div>

                                <!-- Add Debit Form -->
                                <form v-if="!invoice.is_debit_paid" @submit.prevent="submitDebit" class="mb-6 p-6 bg-gradient-to-r from-green-50 to-emerald-50 dark:from-gray-700 dark:to-gray-600 rounded-xl border border-green-200 dark:border-gray-600">
                                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                                Payment Date *
                                            </label>
                                            <input
                                                v-model="debitForm.date"
                                                type="date"
                                                required
                                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 dark:bg-gray-700 dark:text-white transition-colors"
                                            />
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                                Amount *
                                            </label>
                                            <div class="relative">
                                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                                    <span class="text-gray-500 dark:text-gray-400 text-sm">IDR</span>
                                                </div>
                                                <input
                                                    v-model="debitForm.amount"
                                                    type="number"
                                                    min="1"
                                                    :max="invoice.remaining_debit"
                                                    :readonly="isDebitCash"
                                                    :disabled="isDebitCash"
                                                    required
                                                    class="w-full pl-12 pr-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 dark:bg-gray-700 dark:text-white transition-colors disabled:opacity-60 disabled:cursor-not-allowed"
                                                    placeholder="0"
                                                />
                                            </div>
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                                Description
                                            </label>
                                            <input
                                                v-model="debitForm.description"
                                                type="text"
                                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 dark:bg-gray-700 dark:text-white transition-colors"
                                                placeholder="Payment description"
                                            />
                                        </div>
                                        <div class="flex items-end">
                                            <button
                                                type="submit"
                                                :disabled="debitForm.processing || invoice.is_debit_paid"
                                                class="w-full px-4 py-2 rounded-xl bg-gradient-to-r from-green-600 to-emerald-600 text-white font-semibold text-sm hover:shadow focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-green-500 transition-all duration-200 disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2"
                                            >
                                                <Plus v-if="!debitForm.processing" class="w-4 h-4" />
                                                <Loader2 v-else class="w-4 h-4 animate-spin" />
                                                <span>{{ debitForm.processing ? 'Adding...' : 'Add Debit' }}</span>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- File Upload Section -->
                                    <div class="mt-4">
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                            Payment Proof (Optional)
                                        </label>
                                        <div class="relative">
                                                <input
                                                    ref="debitFileInput"
                                                type="file"
                                                @change="onDebitFileChange"
                                                accept=".jpg,.jpeg,.png,.pdf"
                                                class="hidden"
                                            />
                                            <div
                                                @click="triggerDebitFile"
                                                @dragover.prevent
                                                @dragenter.prevent
                                                @drop.prevent="onDebitFileDrop"
                                                class="border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-xl p-6 text-center hover:border-green-400 dark:hover:border-green-500 cursor-pointer transition-colors"
                                                :class="{ 'border-green-400 dark:border-green-500 bg-green-50 dark:bg-green-900/20': debitForm.attachment }"
                                            >
                                                <div v-if="!debitForm.attachment" class="space-y-2">
                                                    <Upload class="w-8 h-8 text-gray-400 mx-auto" />
                                                    <p class="text-sm text-gray-600 dark:text-gray-400">
                                                        Click to upload or drag and drop
                                                    </p>
                                                    <p class="text-xs text-gray-500 dark:text-gray-500">
                                                        JPG, PNG, PDF (max 5MB)
                                                    </p>
                                                </div>
                                                <div v-else class="space-y-2">
                                                    <FileText class="w-8 h-8 text-green-500 mx-auto" />
                                                    <p class="text-sm text-green-600 dark:text-green-400 font-medium">
                                                        {{ debitForm.attachment.name }}
                                                    </p>
                                                    <p class="text-xs text-gray-500 dark:text-gray-500">
                                                        {{ formatFileSize(debitForm.attachment.size) }}
                                                    </p>
                                                    <button
                                                        type="button"
                                                        @click.stop="removeDebitFile"
                                                        class="text-red-500 hover:text-red-700 text-xs"
                                                    >
                                                        Remove
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Error Messages -->
                                    <div v-if="debitForm.errors.amount" class="mt-3 p-3 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-xl">
                                        <p class="text-sm text-red-600 dark:text-red-400">{{ debitForm.errors.amount }}</p>
                                    </div>
                                </form>

                                <!-- Debit History -->
                                <div v-if="invoice.debits && invoice.debits.length > 0">
                                    <div class="flex items-center space-x-2 mb-4">
                                        <div class="p-1 bg-green-100 dark:bg-green-900 rounded">
                                            <Clock class="w-4 h-4 text-green-600 dark:text-green-400" />
                                        </div>
                                        <h4 class="text-md font-semibold text-gray-900 dark:text-white">
                                            Payment History
                                        </h4>
                                    </div>
                                    <div class="space-y-3">
                                        <div
                                            v-for="debit in invoice.debits"
                                            :key="debit.id"
                                            class="flex items-center justify-between p-4 bg-white dark:bg-gray-700 rounded-xl border border-gray-200 dark:border-gray-600 shadow-sm hover:shadow-md transition-shadow"
                                        >
                                            <div class="flex-1">
                                                <div class="flex items-center space-x-4">
                                                    <div class="p-2 bg-green-100 dark:bg-green-900 rounded-lg">
                                                        <TrendingUp class="w-4 h-4 text-green-600 dark:text-green-400" />
                                                    </div>
                                                    <div>
                                                        <div class="flex items-center space-x-3">
                                                            <span class="text-lg font-semibold text-gray-900 dark:text-white">
                                                                {{ formatCurrency(debit.amount) }}
                                                            </span>
                                                            <span class="text-sm text-gray-500 dark:text-gray-400">
                                                                {{ formatDate(debit.date) }}
                                                            </span>
                                                        </div>
                                                        <p v-if="debit.description" class="text-sm text-gray-600 dark:text-gray-300 mt-1">
                                                            {{ debit.description }}
                                                        </p>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="flex items-center space-x-3">
                                                <div class="text-right">
                                                    <p class="text-xs text-gray-500 dark:text-gray-400">Created by</p>
                                                    <p class="text-sm font-medium text-gray-900 dark:text-white">
                                                        {{ debit.creator?.name || 'N/A' }}
                                                    </p>
                                                </div>
                                                <a
                                                    v-if="debit.attachment_url"
                                                    :href="debit.attachment_url"
                                                    target="_blank"
                                                    class="p-2 bg-gray-100 dark:bg-gray-600 rounded-lg text-green-600 hover:text-green-800 dark:text-green-400 dark:hover:text-green-300 transition-colors"
                                                >
                                                    <Eye class="w-4 h-4" />
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<script setup lang="ts">
import { ref, reactive, computed, watch } from 'vue';
import { Link, useForm, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { ArrowLeft, Eye, DollarSign, TrendingUp, Plus, Loader2, Upload, FileText, Clock, Calendar, Package, User } from 'lucide-vue-next';

interface InvoiceCredit {
    id: number;
    date: string;
    amount: number;
    description?: string;
    attachment_url?: string;
    creator?: {
        name: string;
    };
}

interface InvoiceDebit {
    id: number;
    date: string;
    amount: number;
    description?: string;
    attachment_url?: string;
    creator?: {
        name: string;
    };
}

interface Invoice {
    id: number;
    invoice_number: string;
    invoice_date: string;
    revenue: number;
    cost: number;
    type_credit: string;
    type_debit: string;
    due_date_credit?: number;
    due_date_debit?: number;
    remaining_credit: number;
    remaining_debit: number;
    is_credit_paid: boolean;
    is_debit_paid: boolean;
    creator?: {
        name: string;
    };
    expedition?: {
        order_number: string;
        origin: string;
        destination: string;
        expedition_type: string;
        customer?: {
            name: string;
            address?: string;
            phone?: string;
            email?: string;
            npwp?: string;
            pic_name?: string;
            pic_phone?: string;
            due_date?: number;
        };
        vendor?: {
            company: string;
        };
        fleet?: {
            plate_number: string;
        };
        driver?: {
            name: string;
        };
    };
    credits: InvoiceCredit[];
    debits: InvoiceDebit[];
}

interface Props {
    invoice: Invoice;
}

const props = defineProps<Props>();

const creditForm = useForm({
    date: new Date().toISOString().split('T')[0],
    amount: null as number | null,
    description: '',
    attachment: null as File | null,
});

const debitForm = useForm({
    date: new Date().toISOString().split('T')[0],
    amount: null as number | null,
    description: '',
    attachment: null as File | null,
});

// Template refs for file inputs
const creditFileInput = ref<HTMLInputElement | null>(null);
const debitFileInput = ref<HTMLInputElement | null>(null);

const triggerCreditFile = () => {
    creditFileInput.value?.click();
};

const triggerDebitFile = () => {
    debitFileInput.value?.click();
};

// Cash handling: auto-fill and lock amount
const isCreditCash = computed(() => props.invoice.type_credit === 'cash');
const isDebitCash = computed(() => props.invoice.type_debit === 'cash');

watch(
    () => [props.invoice.type_credit, props.invoice.remaining_credit],
    () => {
        if (isCreditCash.value) {
            creditForm.amount = props.invoice.remaining_credit;
        }
    },
    { immediate: true }
);

watch(
    () => [props.invoice.type_debit, props.invoice.remaining_debit],
    () => {
        if (isDebitCash.value) {
            debitForm.amount = props.invoice.remaining_debit;
        }
    },
    { immediate: true }
);

const submitCredit = () => {
    creditForm.post(route('invoices.store-credit', props.invoice.id), {
        forceFormData: true,
        onSuccess: () => {
            creditForm.reset();
            creditForm.date = new Date().toISOString().split('T')[0];
            creditForm.attachment = null;
        },
    });
};

const submitDebit = () => {
    debitForm.post(route('invoices.store-debit', props.invoice.id), {
        forceFormData: true,
        onSuccess: () => {
            debitForm.reset();
            debitForm.date = new Date().toISOString().split('T')[0];
            debitForm.attachment = null;
        },
    });
};

// File upload functions for credit
const onCreditFileChange = (event: Event) => {
    const target = event.target as HTMLInputElement;
    if (target.files && target.files[0]) {
        creditForm.attachment = target.files[0];
    }
};

const onCreditFileDrop = (event: DragEvent) => {
    if (event.dataTransfer && event.dataTransfer.files[0]) {
        creditForm.attachment = event.dataTransfer.files[0];
    }
};

const removeCreditFile = () => {
    creditForm.attachment = null;
};

// File upload functions for debit
const onDebitFileChange = (event: Event) => {
    const target = event.target as HTMLInputElement;
    if (target.files && target.files[0]) {
        debitForm.attachment = target.files[0];
    }
};

const onDebitFileDrop = (event: DragEvent) => {
    if (event.dataTransfer && event.dataTransfer.files[0]) {
        debitForm.attachment = event.dataTransfer.files[0];
    }
};

const removeDebitFile = () => {
    debitForm.attachment = null;
};

// Utility function
const formatFileSize = (bytes: number): string => {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
};

const formatDate = (date: string) => {
    return new Date(date).toLocaleDateString('id-ID', {
        year: 'numeric',
        month: 'short',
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
</script>