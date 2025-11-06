<script setup lang="ts">
import { Head, useForm, Link } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { ArrowLeft, Save, Building2, Mail, Phone, MapPin, User } from 'lucide-vue-next';
import { type BreadcrumbItem } from '@/types';

interface Consignee {
    id: number;
    company: string;
    address: string;
    phone: string;
    email: string;
    pic?: string | null;
    title_pic?: string | null;
}

interface Props {
    consignee: Consignee;
}

const props = defineProps<Props>();

const breadcrumbItems: BreadcrumbItem[] = [
    {
        title: 'Master Data',
        href: '#',
    },
    {
        title: 'Consignees',
        href: '/consignees',
    },
    {
        title: props.consignee.company,
        href: `/consignees/${props.consignee.id}`,
    },
    {
        title: 'Edit',
        href: `/consignees/${props.consignee.id}/edit`,
    },
];

const form = useForm({
    company: props.consignee.company,
    address: props.consignee.address,
    phone: props.consignee.phone,
    email: props.consignee.email,
    pic: props.consignee.pic || '',
    title_pic: props.consignee.title_pic || '',
});

const submit = () => {
    form.put(`/consignees/${props.consignee.id}`);
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbItems">
        <Head :title="`Edit ${consignee.company} - Consignee`" />

        <!-- Modern Header with Gradient Background -->
        <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-purple-900 to-indigo-900">
            <div class="absolute inset-0 bg-black/20"></div>
            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between space-y-8 lg:space-y-0">
                    <div class="flex items-center space-x-5">
                        <Link :href="route('consignees.show', consignee.id)">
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
                            <h1 class="text-4xl font-extrabold tracking-tight sm:text-5xl">Edit Consignee</h1>
                            <p class="mt-2 text-lg text-blue-200">Update consignee information for {{ consignee.company }}</p>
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
                            <CardDescription>Basic information about the consignee company</CardDescription>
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
                                    <Label for="email" class="text-sm font-medium text-gray-700 flex items-center gap-2">
                                        <Mail class="h-4 w-4 text-gray-500" />
                                        Email Address *
                                    </Label>
                                    <Input
                                        id="email"
                                        v-model="form.email"
                                        type="email"
                                        required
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

                    <!-- PIC Information Section -->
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
                                    <Label for="pic" class="text-sm font-medium text-gray-700 flex items-center gap-2">
                                        <User class="h-4 w-4 text-gray-500" />
                                        PIC Name
                                    </Label>
                                    <Input
                                        id="pic"
                                        v-model="form.pic"
                                        type="text"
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
                                        PIC Title
                                    </Label>
                                    <Input
                                        id="title_pic"
                                        v-model="form.title_pic"
                                        type="text"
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

                    <!-- Action Buttons -->
                    <div class="flex justify-end space-x-3 pt-4">
                        <Link :href="route('consignees.show', consignee.id)">
                            <Button type="button" variant="outline" class="rounded-xl border-gray-200 hover:border-gray-300 transition-all duration-300">
                                Cancel
                            </Button>
                        </Link>
                        <Button type="submit" :disabled="form.processing" class="rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 transition-all duration-300 shadow-lg hover:shadow-xl">
                            <Save class="h-4 w-4 mr-2" />
                            {{ form.processing ? 'Updating...' : 'Update Consignee' }}
                        </Button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
