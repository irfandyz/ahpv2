<script setup lang="ts">
import { Head, useForm, Link } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Textarea } from '@/components/ui/textarea';
import { ArrowLeft, Save, Building2, Mail, Phone, MapPin, User, FileText, CreditCard } from 'lucide-vue-next';
import { type BreadcrumbItem } from '@/types';

interface Customer {
    id: number;
    name: string;
    address?: string | null;
    phone?: string | null;
    email?: string | null;
    npwp?: string | null;
    pic_name?: string | null;
    pic_phone?: string | null;
    due_date?: number | null;
}

interface Props {
    customer: Customer;
}

const props = defineProps<Props>();

const breadcrumbItems: BreadcrumbItem[] = [
    {
        title: 'Master Data',
        href: '#',
    },
    {
        title: 'Customers',
        href: '/customers',
    },
    {
        title: props.customer.name,
        href: `/customers/${props.customer.id}`,
    },
    {
        title: 'Edit',
        href: `/customers/${props.customer.id}/edit`,
    },
];

const form = useForm({
    name: props.customer.name,
    address: props.customer.address || '',
    phone: props.customer.phone || '',
    email: props.customer.email || '',
    npwp: props.customer.npwp || '',
    pic_name: props.customer.pic_name || '',
    pic_phone: props.customer.pic_phone || '',
    due_date: props.customer.due_date ?? undefined,
});

const submit = () => {
    form.put(route('customers.update', props.customer.id));
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbItems">
        <Head :title="`Edit ${customer.name} - Customer`" />

        <!-- Modern Header with Gradient Background -->
        <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-purple-900 to-indigo-900">
            <div class="absolute inset-0 bg-black/20"></div>
            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between space-y-8 lg:space-y-0">
                    <div class="flex items-center space-x-5">
                        <Link :href="route('customers.show', customer.id)">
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
                            <h1 class="text-4xl font-extrabold tracking-tight sm:text-5xl">Edit Customer</h1>
                            <p class="mt-2 text-lg text-blue-200">Update customer information for {{ customer.name }}</p>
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
                    <!-- Basic Information Section -->
                    <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl">
                        <CardHeader class="bg-gradient-to-r from-blue-50 to-indigo-50 border-b border-blue-100/50">
                            <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
                                <div class="p-2 bg-blue-100 rounded-lg">
                                    <Building2 class="h-5 w-5 text-blue-600" />
                                </div>
                                <span>Basic Information</span>
                            </CardTitle>
                            <CardDescription>Company details and identification</CardDescription>
                        </CardHeader>
                        <CardContent class="p-6 space-y-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <Label for="name" class="text-sm font-medium text-gray-700 flex items-center gap-2">
                                        <Building2 class="h-4 w-4 text-gray-500" />
                                        Company Name *
                                    </Label>
                                    <Input
                                        id="name"
                                        v-model="form.name"
                                        type="text"
                                        required
                                        placeholder="Enter company name"
                                        class="mt-2 rounded-xl border-gray-200 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all duration-300"
                                        :class="{ 'border-red-500 focus:ring-red-500/20': form.errors.name }"
                                    />
                                    <p v-if="form.errors.name" class="text-red-500 text-sm mt-1 flex items-center gap-1">
                                        {{ form.errors.name }}
                                    </p>
                                </div>

                                <div>
                                    <Label for="npwp" class="text-sm font-medium text-gray-700 flex items-center gap-2">
                                        <FileText class="h-4 w-4 text-gray-500" />
                                        NPWP
                                    </Label>
                                    <Input
                                        id="npwp"
                                        v-model="form.npwp"
                                        type="text"
                                        placeholder="Enter NPWP number"
                                        class="mt-2 rounded-xl border-gray-200 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all duration-300"
                                        :class="{ 'border-red-500 focus:ring-red-500/20': form.errors.npwp }"
                                    />
                                    <p v-if="form.errors.npwp" class="text-red-500 text-sm mt-1 flex items-center gap-1">
                                        {{ form.errors.npwp }}
                                    </p>
                                </div>
                            </div>

                            <div>
                                <Label for="address" class="text-sm font-medium text-gray-700 flex items-center gap-2">
                                    <MapPin class="h-4 w-4 text-gray-500" />
                                    Address
                                </Label>
                                <Textarea
                                    id="address"
                                    v-model="form.address"
                                    :rows="3"
                                    placeholder="Enter company address"
                                    :class="`mt-2 rounded-xl border-gray-200 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all duration-300 ${form.errors.address ? 'border-red-500 focus:ring-red-500/20' : ''}`"
                                />
                                <p v-if="form.errors.address" class="text-red-500 text-sm mt-1 flex items-center gap-1">
                                    {{ form.errors.address }}
                                </p>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Contact Information Section -->
                    <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl">
                        <CardHeader class="bg-gradient-to-r from-green-50 to-emerald-50 border-b border-green-100/50">
                            <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
                                <div class="p-2 bg-green-100 rounded-lg">
                                    <Mail class="h-5 w-5 text-green-600" />
                                </div>
                                <span>Contact Information</span>
                            </CardTitle>
                            <CardDescription>Contact details for communication</CardDescription>
                        </CardHeader>
                        <CardContent class="p-6 space-y-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <Label for="phone" class="text-sm font-medium text-gray-700 flex items-center gap-2">
                                        <Phone class="h-4 w-4 text-gray-500" />
                                        Phone Number
                                    </Label>
                                    <Input
                                        id="phone"
                                        v-model="form.phone"
                                        type="tel"
                                        placeholder="Enter phone number"
                                        class="mt-2 rounded-xl border-gray-200 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all duration-300"
                                        :class="{ 'border-red-500 focus:ring-red-500/20': form.errors.phone }"
                                    />
                                    <p v-if="form.errors.phone" class="text-red-500 text-sm mt-1 flex items-center gap-1">
                                        {{ form.errors.phone }}
                                    </p>
                                </div>

                                <div>
                                    <Label for="email" class="text-sm font-medium text-gray-700 flex items-center gap-2">
                                        <Mail class="h-4 w-4 text-gray-500" />
                                        Email Address
                                    </Label>
                                    <Input
                                        id="email"
                                        v-model="form.email"
                                        type="email"
                                        placeholder="Enter email address"
                                        class="mt-2 rounded-xl border-gray-200 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all duration-300"
                                        :class="{ 'border-red-500 focus:ring-red-500/20': form.errors.email }"
                                    />
                                    <p v-if="form.errors.email" class="text-red-500 text-sm mt-1 flex items-center gap-1">
                                        {{ form.errors.email }}
                                    </p>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Person in Charge (PIC) Section -->
                    <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl">
                        <CardHeader class="bg-gradient-to-r from-purple-50 to-pink-50 border-b border-purple-100/50">
                            <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
                                <div class="p-2 bg-purple-100 rounded-lg">
                                    <User class="h-5 w-5 text-purple-600" />
                                </div>
                                <span>Person in Charge (PIC)</span>
                            </CardTitle>
                            <CardDescription>Optional information about the contact person</CardDescription>
                        </CardHeader>
                        <CardContent class="p-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <Label for="pic_name" class="text-sm font-medium text-gray-700 flex items-center gap-2">
                                        <User class="h-4 w-4 text-gray-500" />
                                        PIC Name
                                    </Label>
                                    <Input
                                        id="pic_name"
                                        v-model="form.pic_name"
                                        type="text"
                                        placeholder="Enter PIC name"
                                        class="mt-2 rounded-xl border-gray-200 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all duration-300"
                                        :class="{ 'border-red-500 focus:ring-red-500/20': form.errors.pic_name }"
                                    />
                                    <p v-if="form.errors.pic_name" class="text-red-500 text-sm mt-1 flex items-center gap-1">
                                        {{ form.errors.pic_name }}
                                    </p>
                                </div>

                                <div>
                                    <Label for="pic_phone" class="text-sm font-medium text-gray-700 flex items-center gap-2">
                                        <Phone class="h-4 w-4 text-gray-500" />
                                        PIC Phone
                                    </Label>
                                    <Input
                                        id="pic_phone"
                                        v-model="form.pic_phone"
                                        type="tel"
                                        placeholder="Enter PIC phone number"
                                        class="mt-2 rounded-xl border-gray-200 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all duration-300"
                                        :class="{ 'border-red-500 focus:ring-red-500/20': form.errors.pic_phone }"
                                    />
                                    <p v-if="form.errors.pic_phone" class="text-red-500 text-sm mt-1 flex items-center gap-1">
                                        {{ form.errors.pic_phone }}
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
                            <CardDescription>Default payment terms for this customer</CardDescription>
                        </CardHeader>
                        <CardContent class="p-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <Label for="due_date" class="text-sm font-medium text-gray-700 flex items-center gap-2">
                                        <CreditCard class="h-4 w-4 text-gray-500" />
                                        Default Debit Due Date (Days)
                                    </Label>
                                    <Input
                                        id="due_date"
                                        v-model.number="form.due_date"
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
                                        Number of days for default debit payment due date
                                    </p>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Action Buttons -->
                    <div class="flex justify-end space-x-3 pt-4">
                        <Link :href="route('customers.show', customer.id)">
                            <Button type="button" variant="outline" class="rounded-xl border-gray-200 hover:border-gray-300 transition-all duration-300">
                                Cancel
                            </Button>
                        </Link>
                        <Button type="submit" :disabled="form.processing" class="rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 transition-all duration-300 shadow-lg hover:shadow-xl">
                            <Save class="h-4 w-4 mr-2" />
                            {{ form.processing ? 'Updating...' : 'Update Customer' }}
                        </Button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
