<script setup lang="ts">
import { Head, useForm, Link } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Textarea } from '@/components/ui/textarea';
import { ArrowLeft, Save, Truck, FileText } from 'lucide-vue-next';
import { type BreadcrumbItem } from '@/types';

interface FleetType {
    id: number;
    name: string;
    description?: string | null;
}

interface Props {
    fleetType: FleetType;
}

const props = defineProps<Props>();

const breadcrumbItems: BreadcrumbItem[] = [
    {
        title: 'Master Data',
        href: '#',
    },
    {
        title: 'Fleet Types',
        href: '/fleet-types',
    },
    {
        title: props.fleetType.name,
        href: `/fleet-types/${props.fleetType.id}`,
    },
    {
        title: 'Edit',
        href: `/fleet-types/${props.fleetType.id}/edit`,
    },
];

const form = useForm({
    name: props.fleetType.name,
    description: props.fleetType.description || '',
});

const submit = () => {
    form.put(route('fleet-types.update', props.fleetType.id));
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbItems">
        <Head :title="`Edit ${fleetType.name} - Fleet Type`" />

        <!-- Modern Header with Gradient Background -->
        <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-purple-900 to-indigo-900">
            <div class="absolute inset-0 bg-black/20"></div>
            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between space-y-8 lg:space-y-0">
                    <div class="flex items-center space-x-5">
                        <Link :href="route('fleet-types.index')">
                            <Button variant="outline" size="sm" class="bg-white/10 backdrop-blur-sm border-white/20 text-white hover:bg-white/20">
                                <ArrowLeft class="h-4 w-4 mr-2" />
                                Back
                            </Button>
                        </Link>
                        <div class="flex-shrink-0">
                            <div class="relative">
                                <div class="h-16 w-16 rounded-full bg-white/10 backdrop-blur-sm border border-white/20 flex items-center justify-center shadow-lg">
                                    <Truck class="h-8 w-8 text-white" />
                                </div>
                            </div>
                        </div>
                        <div class="text-white">
                            <h1 class="text-4xl font-extrabold tracking-tight sm:text-5xl">Edit Fleet Type</h1>
                            <p class="mt-2 text-lg text-blue-200">Update fleet type information for {{ fleetType.name }}</p>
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
                    <!-- Fleet Type Information Section -->
                    <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl">
                        <CardHeader class="bg-gradient-to-r from-blue-50 to-indigo-50 border-b border-blue-100/50">
                            <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
                                <div class="p-2 bg-blue-100 rounded-lg">
                                    <Truck class="h-5 w-5 text-blue-600" />
                                </div>
                                <span>Fleet Type Information</span>
                            </CardTitle>
                            <CardDescription>Update the details below to modify the fleet type</CardDescription>
                        </CardHeader>
                        <CardContent class="p-6 space-y-6">
                            <div>
                                <Label for="name" class="text-sm font-medium text-gray-700 flex items-center gap-2">
                                    <Truck class="h-4 w-4 text-gray-500" />
                                    Name *
                                </Label>
                                <Input
                                    id="name"
                                    v-model="form.name"
                                    type="text"
                                    required
                                    placeholder="Enter fleet type name"
                                    class="mt-2 rounded-xl border-gray-200 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all duration-300"
                                    :class="{ 'border-red-500 focus:ring-red-500/20': form.errors.name }"
                                />
                                <p v-if="form.errors.name" class="text-red-500 text-sm mt-1 flex items-center gap-1">
                                    {{ form.errors.name }}
                                </p>
                            </div>

                            <div>
                                <Label for="description" class="text-sm font-medium text-gray-700 flex items-center gap-2">
                                    <FileText class="h-4 w-4 text-gray-500" />
                                    Description
                                </Label>
                                <Textarea
                                    id="description"
                                    v-model="form.description"
                                    rows="4"
                                    placeholder="Enter fleet type description (optional)"
                                    class="mt-2 rounded-xl border-gray-200 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all duration-300"
                                    :class="{ 'border-red-500 focus:ring-red-500/20': form.errors.description }"
                                />
                                <p v-if="form.errors.description" class="text-red-500 text-sm mt-1 flex items-center gap-1">
                                    {{ form.errors.description }}
                                </p>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Action Buttons -->
                    <div class="flex justify-end space-x-3 pt-4">
                        <Link :href="route('fleet-types.index')">
                            <Button type="button" variant="outline" class="rounded-xl border-gray-200 hover:border-gray-300 transition-all duration-300">
                                Cancel
                            </Button>
                        </Link>
                        <Button type="submit" :disabled="form.processing" class="rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 transition-all duration-300 shadow-lg hover:shadow-xl">
                            <Save class="h-4 w-4 mr-2" />
                            {{ form.processing ? 'Updating...' : 'Update Fleet Type' }}
                        </Button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
