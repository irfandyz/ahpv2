<script setup lang="ts">
import { Head, useForm, Link } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Car, Plane, Ship, ArrowLeft, Save, Building2, Phone, MapPin, User, Truck, Map, CreditCard } from 'lucide-vue-next';
import { type BreadcrumbItem } from '@/types';

interface Vendor {
    id: number;
    company: string;
    type: string;
    address: string;
    city: string;
    pic: string;
    title_pic: string;
    phone: string;
    moda: string | string[];
    fleet: string;
    area_service_coverage: string;
    due_date?: number | null;
}

interface Props {
    vendor: Vendor;
}

const props = defineProps<Props>();

const breadcrumbItems: BreadcrumbItem[] = [
    {
        title: 'Master Data',
        href: '#',
    },
    {
        title: 'Vendors',
        href: '/vendors',
    },
    {
        title: props.vendor.company,
        href: `/vendors/${props.vendor.id}`,
    },
    {
        title: 'Edit',
        href: `/vendors/${props.vendor.id}/edit`,
    },
];

const form = useForm({
    company: props.vendor.company,
    type: props.vendor.type,
    address: props.vendor.address,
    city: props.vendor.city,
    pic: props.vendor.pic,
    title_pic: props.vendor.title_pic,
    phone: props.vendor.phone,
    moda: Array.isArray(props.vendor.moda) ? props.vendor.moda : (props.vendor.moda ? [props.vendor.moda] : []),
    fleet: props.vendor.fleet,
    area_service_coverage: props.vendor.area_service_coverage,
    due_date: props.vendor.due_date || undefined,
});

const modaOptions = [
    { value: 'land', label: 'Land', icon: Car },
    { value: 'air', label: 'Air', icon: Plane },
    { value: 'sea', label: 'Sea', icon: Ship },
];

const typeOptions = [
    { value: 'Perseroan Terbatas', label: 'Perseroan Terbatas (PT)' },
    { value: 'Perorangan/CV', label: 'Perorangan/CV' },
];

const submit = () => {
    form.put(`/vendors/${props.vendor.id}`);
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbItems">
        <Head :title="`Edit ${vendor.company} - Vendor`" />

        <!-- Modern Header with Gradient Background -->
        <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-purple-900 to-indigo-900">
            <div class="absolute inset-0 bg-black/20"></div>
            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between space-y-8 lg:space-y-0">
                    <div class="flex items-center space-x-5">
                        <Link :href="route('vendors.show', vendor.id)">
                            <Button variant="outline" size="sm" class="bg-white/10 backdrop-blur-sm border-white/20 text-white hover:bg-white/20">
                                <ArrowLeft class="h-4 w-4 mr-2" />
                                Back
                            </Button>
                        </Link>
                        <div class="flex-shrink-0">
                            <div class="relative">
                                <div class="h-16 w-16 rounded-full bg-white/10 backdrop-blur-sm border border-white/20 flex items-center justify-center shadow-lg">
                                    <Building2 class="h-8 w-8 text-white" />
                                </div>
                            </div>
                        </div>
                        <div class="text-white">
                            <h1 class="text-4xl font-extrabold tracking-tight sm:text-5xl">Edit Vendor</h1>
                            <p class="mt-2 text-lg text-blue-200">Update vendor information for {{ vendor.company }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="p-6">
            <!-- Form -->
            <div class="w-full">
                <form @submit.prevent="submit" class="space-y-6">
                    <!-- Company Information Section -->
                    <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl">
                        <CardHeader class="bg-gradient-to-r from-blue-50 to-indigo-50 border-b border-blue-100/50">
                            <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
                                <div class="p-2 bg-blue-100 rounded-lg">
                                    <Building2 class="h-5 w-5 text-blue-600" />
                                </div>
                                <span>Company Information</span>
                            </CardTitle>
                            <CardDescription>Basic information about the vendor company</CardDescription>
                        </CardHeader>
                        <CardContent class="p-6 space-y-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <Label for="company" class="text-sm font-medium text-gray-700 flex items-center gap-2">
                                        <Building2 class="h-4 w-4 text-gray-500" />
                                        Company Name *
                                    </Label>
                                    <Input
                                        id="company"
                                        v-model="form.company"
                                        type="text"
                                        required
                                        placeholder="Enter company name"
                                        class="mt-2 rounded-xl border-gray-200 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all duration-300"
                                        :class="{ 'border-red-500 focus:ring-red-500/20': form.errors.company }"
                                    />
                                    <p v-if="form.errors.company" class="text-red-500 text-sm mt-1 flex items-center gap-1">
                                        {{ form.errors.company }}
                                    </p>
                                </div>

                                <div>
                                    <Label for="type" class="text-sm font-medium text-gray-700 flex items-center gap-2">
                                        <Building2 class="h-4 w-4 text-gray-500" />
                                        Company Type *
                                    </Label>
                                    <select
                                        id="type"
                                        v-model="form.type"
                                        required
                                        class="mt-2 flex h-10 w-full rounded-xl border border-gray-200 bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/20 focus-visible:border-blue-500 transition-all duration-300"
                                        :class="{ 'border-red-500 focus-visible:ring-red-500/20': form.errors.type }"
                                    >
                                        <option value="">Select company type</option>
                                        <option 
                                            v-for="option in typeOptions" 
                                            :key="option.value" 
                                            :value="option.value"
                                        >
                                            {{ option.label }}
                                        </option>
                                    </select>
                                    <p v-if="form.errors.type" class="text-red-500 text-sm mt-1 flex items-center gap-1">
                                        {{ form.errors.type }}
                                    </p>
                                </div>

                                <div>
                                    <Label for="address" class="text-sm font-medium text-gray-700 flex items-center gap-2">
                                        <MapPin class="h-4 w-4 text-gray-500" />
                                        Address *
                                    </Label>
                                    <Input
                                        id="address"
                                        v-model="form.address"
                                        type="text"
                                        required
                                        placeholder="Enter company address"
                                        class="mt-2 rounded-xl border-gray-200 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all duration-300"
                                        :class="{ 'border-red-500 focus:ring-red-500/20': form.errors.address }"
                                    />
                                    <p v-if="form.errors.address" class="text-red-500 text-sm mt-1 flex items-center gap-1">
                                        {{ form.errors.address }}
                                    </p>
                                </div>

                                <div>
                                    <Label for="city" class="text-sm font-medium text-gray-700 flex items-center gap-2">
                                        <MapPin class="h-4 w-4 text-gray-500" />
                                        City *
                                    </Label>
                                    <Input
                                        id="city"
                                        v-model="form.city"
                                        type="text"
                                        required
                                        placeholder="Enter city"
                                        class="mt-2 rounded-xl border-gray-200 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all duration-300"
                                        :class="{ 'border-red-500 focus:ring-red-500/20': form.errors.city }"
                                    />
                                    <p v-if="form.errors.city" class="text-red-500 text-sm mt-1 flex items-center gap-1">
                                        {{ form.errors.city }}
                                    </p>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Contact & PIC Information Section -->
                    <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl">
                        <CardHeader class="bg-gradient-to-r from-green-50 to-emerald-50 border-b border-green-100/50">
                            <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
                                <div class="p-2 bg-green-100 rounded-lg">
                                    <Phone class="h-5 w-5 text-green-600" />
                                </div>
                                <span>Contact & PIC Information</span>
                            </CardTitle>
                            <CardDescription>Contact details and person in charge</CardDescription>
                        </CardHeader>
                        <CardContent class="p-6 space-y-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <Label for="phone" class="text-sm font-medium text-gray-700 flex items-center gap-2">
                                        <Phone class="h-4 w-4 text-gray-500" />
                                        Phone Number *
                                    </Label>
                                    <Input
                                        id="phone"
                                        v-model="form.phone"
                                        type="text"
                                        required
                                        placeholder="Enter phone number"
                                        class="mt-2 rounded-xl border-gray-200 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all duration-300"
                                        :class="{ 'border-red-500 focus:ring-red-500/20': form.errors.phone }"
                                    />
                                    <p v-if="form.errors.phone" class="text-red-500 text-sm mt-1 flex items-center gap-1">
                                        {{ form.errors.phone }}
                                    </p>
                                </div>

                                <div>
                                    <Label for="pic" class="text-sm font-medium text-gray-700 flex items-center gap-2">
                                        <User class="h-4 w-4 text-gray-500" />
                                        PIC (Person In Charge) *
                                    </Label>
                                    <Input
                                        id="pic"
                                        v-model="form.pic"
                                        type="text"
                                        required
                                        placeholder="Enter PIC name"
                                        class="mt-2 rounded-xl border-gray-200 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all duration-300"
                                        :class="{ 'border-red-500 focus:ring-red-500/20': form.errors.pic }"
                                    />
                                    <p v-if="form.errors.pic" class="text-red-500 text-sm mt-1 flex items-center gap-1">
                                        {{ form.errors.pic }}
                                    </p>
                                </div>

                                <div>
                                    <Label for="title_pic" class="text-sm font-medium text-gray-700 flex items-center gap-2">
                                        <User class="h-4 w-4 text-gray-500" />
                                        PIC Title *
                                    </Label>
                                    <Input
                                        id="title_pic"
                                        v-model="form.title_pic"
                                        type="text"
                                        required
                                        placeholder="Enter PIC title/position"
                                        class="mt-2 rounded-xl border-gray-200 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all duration-300"
                                        :class="{ 'border-red-500 focus:ring-red-500/20': form.errors.title_pic }"
                                    />
                                    <p v-if="form.errors.title_pic" class="text-red-500 text-sm mt-1 flex items-center gap-1">
                                        {{ form.errors.title_pic }}
                                    </p>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Service Information Section -->
                    <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl">
                        <CardHeader class="bg-gradient-to-r from-purple-50 to-pink-50 border-b border-purple-100/50">
                            <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
                                <div class="p-2 bg-purple-100 rounded-lg">
                                    <Truck class="h-5 w-5 text-purple-600" />
                                </div>
                                <span>Service Information</span>
                            </CardTitle>
                            <CardDescription>Service capabilities and coverage</CardDescription>
                        </CardHeader>
                        <CardContent class="p-6 space-y-6">
                            <div>
                                <Label class="text-sm font-medium text-gray-700 flex items-center gap-2 mb-2">
                                    <Truck class="h-4 w-4 text-gray-500" />
                                    Moda *
                                </Label>
                                <div class="mt-2 grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <label
                                        v-for="opt in modaOptions"
                                        :key="opt.value"
                                        class="cursor-pointer rounded-xl border p-4 flex items-center space-x-3 transition-all duration-300 hover:shadow-md"
                                        :class="form.moda.includes(opt.value) ? 'border-blue-500 bg-blue-50 shadow-sm' : 'border-gray-200 hover:bg-gray-50'"
                                    >
                                        <input type="checkbox" class="hidden" :value="opt.value" v-model="form.moda" />
                                        <component :is="opt.icon" class="h-5 w-5" :class="form.moda.includes(opt.value) ? 'text-blue-600' : 'text-gray-600'" />
                                        <span class="text-sm font-medium" :class="form.moda.includes(opt.value) ? 'text-blue-900' : 'text-gray-700'">{{ opt.label }}</span>
                                    </label>
                                </div>
                                <p v-if="form.errors.moda" class="text-red-500 text-sm mt-1 flex items-center gap-1">
                                    {{ form.errors.moda }}
                                </p>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <Label for="fleet" class="text-sm font-medium text-gray-700 flex items-center gap-2">
                                        <Truck class="h-4 w-4 text-gray-500" />
                                        Fleet/Service *
                                    </Label>
                                    <Input
                                        id="fleet"
                                        v-model="form.fleet"
                                        type="text"
                                        required
                                        placeholder="e.g., Train, Truck, Ship, Aircraft"
                                        class="mt-2 rounded-xl border-gray-200 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all duration-300"
                                        :class="{ 'border-red-500 focus:ring-red-500/20': form.errors.fleet }"
                                    />
                                    <p v-if="form.errors.fleet" class="text-red-500 text-sm mt-1 flex items-center gap-1">
                                        {{ form.errors.fleet }}
                                    </p>
                                </div>

                                <div>
                                    <Label for="area_service_coverage" class="text-sm font-medium text-gray-700 flex items-center gap-2">
                                        <Map class="h-4 w-4 text-gray-500" />
                                        Service Coverage Area *
                                    </Label>
                                    <Input
                                        id="area_service_coverage"
                                        v-model="form.area_service_coverage"
                                        type="text"
                                        required
                                        placeholder="e.g., Jakarta, Surabaya, Bandung"
                                        class="mt-2 rounded-xl border-gray-200 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all duration-300"
                                        :class="{ 'border-red-500 focus:ring-red-500/20': form.errors.area_service_coverage }"
                                    />
                                    <p v-if="form.errors.area_service_coverage" class="text-red-500 text-sm mt-1 flex items-center gap-1">
                                        {{ form.errors.area_service_coverage }}
                                    </p>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Payment Terms Section -->
                    <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl">
                        <CardHeader class="bg-gradient-to-r from-amber-50 to-orange-50 border-b border-amber-100/50">
                            <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
                                <div class="p-2 bg-amber-100 rounded-lg">
                                    <CreditCard class="h-5 w-5 text-amber-600" />
                                </div>
                                <span>Payment Terms</span>
                            </CardTitle>
                            <CardDescription>Default payment terms for this vendor</CardDescription>
                        </CardHeader>
                        <CardContent class="p-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <Label for="due_date" class="text-sm font-medium text-gray-700 flex items-center gap-2">
                                        <CreditCard class="h-4 w-4 text-gray-500" />
                                        Default Credit Due Date (Days)
                                    </Label>
                                    <Input
                                        id="due_date"
                                        v-model="form.due_date"
                                        type="number"
                                        min="0"
                                        max="365"
                                        placeholder="e.g., 30"
                                        class="mt-2 rounded-xl border-gray-200 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all duration-300"
                                        :class="{ 'border-red-500 focus:ring-red-500/20': form.errors.due_date }"
                                    />
                                    <p v-if="form.errors.due_date" class="text-red-500 text-sm mt-1 flex items-center gap-1">
                                        {{ form.errors.due_date }}
                                    </p>
                                    <p class="mt-1 text-sm text-gray-500">
                                        Number of days for default credit payment due date
                                    </p>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Action Buttons -->
                    <div class="flex justify-end space-x-3 pt-4">
                        <Link :href="route('vendors.show', vendor.id)">
                            <Button type="button" variant="outline" class="rounded-xl border-gray-200 hover:border-gray-300 transition-all duration-300">
                                Cancel
                            </Button>
                        </Link>
                        <Button type="submit" :disabled="form.processing" class="rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 transition-all duration-300 shadow-lg hover:shadow-xl">
                            <Save class="h-4 w-4 mr-2" />
                            {{ form.processing ? 'Updating...' : 'Update Vendor' }}
                        </Button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
