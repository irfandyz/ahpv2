<script setup lang="ts">
import { Head, useForm, Link } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Textarea } from '@/components/ui/textarea';
import { ArrowLeft, Save, Truck, Hash, FileText } from 'lucide-vue-next';
import { type BreadcrumbItem } from '@/types';

interface FleetType {
    id: number;
    name: string;
}

interface Fleet {
    id: number;
    fleet_type_id: number;
    plate_number: string;
    description?: string | null;
}

interface Props {
    fleet: Fleet;
    fleetTypes: FleetType[];
}

const props = defineProps<Props>();

const breadcrumbItems: BreadcrumbItem[] = [
    {
        title: 'Master Data',
        href: '#',
    },
    {
        title: 'Fleets',
        href: '/fleets',
    },
    {
        title: props.fleet.plate_number,
        href: `/fleets/${props.fleet.id}`,
    },
    {
        title: 'Edit',
        href: `/fleets/${props.fleet.id}/edit`,
    },
];

const form = useForm({
    fleet_type_id: props.fleet.fleet_type_id.toString(),
    plate_number: props.fleet.plate_number,
    description: props.fleet.description || '',
});

const submit = () => {
    form.put(route('fleets.update', props.fleet.id));
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbItems">
        <Head :title="`Edit ${fleet.plate_number} - Fleet Vehicle`" />

        <!-- Modern Header with Gradient Background -->
        <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-purple-900 to-indigo-900">
            <div class="absolute inset-0 bg-black/20"></div>
            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between space-y-8 lg:space-y-0">
                    <div class="flex items-center space-x-5">
                        <Link :href="route('fleets.show', fleet.id)">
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
                            <h1 class="text-4xl font-extrabold tracking-tight sm:text-5xl">Edit Fleet Vehicle</h1>
                            <p class="mt-2 text-lg text-blue-200">Update vehicle information for {{ fleet.plate_number }}</p>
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
                    <!-- Vehicle Information Section -->
                    <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl">
                        <CardHeader class="bg-gradient-to-r from-blue-50 to-indigo-50 border-b border-blue-100/50">
                            <CardTitle class="flex items-center space-x-3 text-xl font-semibold text-gray-800">
                                <div class="p-2 bg-blue-100 rounded-lg">
                                    <Truck class="h-5 w-5 text-blue-600" />
                                </div>
                                <span>Vehicle Information</span>
                            </CardTitle>
                            <CardDescription>Update the vehicle details below</CardDescription>
                        </CardHeader>
                        <CardContent class="p-6 space-y-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <Label for="fleet_type_id" class="text-sm font-medium text-gray-700 flex items-center gap-2">
                                        <Truck class="h-4 w-4 text-gray-500" />
                                        Fleet Type *
                                    </Label>
                                    <select
                                        id="fleet_type_id"
                                        v-model="form.fleet_type_id"
                                        required
                                        class="mt-2 flex h-10 w-full rounded-xl border border-gray-200 bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/20 focus-visible:border-blue-500 transition-all duration-300"
                                        :class="{ 'border-red-500 focus-visible:ring-red-500/20': form.errors.fleet_type_id }"
                                    >
                                        <option value="">Select fleet type</option>
                                        <option 
                                            v-for="fleetType in fleetTypes" 
                                            :key="fleetType.id" 
                                            :value="fleetType.id.toString()"
                                        >
                                            {{ fleetType.name }}
                                        </option>
                                    </select>
                                    <p v-if="form.errors.fleet_type_id" class="text-red-500 text-sm mt-1 flex items-center gap-1">
                                        {{ form.errors.fleet_type_id }}
                                    </p>
                                </div>

                                <div>
                                    <Label for="plate_number" class="text-sm font-medium text-gray-700 flex items-center gap-2">
                                        <Hash class="h-4 w-4 text-gray-500" />
                                        Plate Number *
                                    </Label>
                                    <Input
                                        id="plate_number"
                                        v-model="form.plate_number"
                                        type="text"
                                        required
                                        placeholder="Enter plate number"
                                        class="mt-2 rounded-xl border-gray-200 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all duration-300"
                                        :class="{ 'border-red-500 focus:ring-red-500/20': form.errors.plate_number }"
                                    />
                                    <p v-if="form.errors.plate_number" class="text-red-500 text-sm mt-1 flex items-center gap-1">
                                        {{ form.errors.plate_number }}
                                    </p>
                                </div>

                                <div class="md:col-span-2">
                                    <Label for="description" class="text-sm font-medium text-gray-700 flex items-center gap-2">
                                        <FileText class="h-4 w-4 text-gray-500" />
                                        Description
                                    </Label>
                                    <Textarea
                                        id="description"
                                        v-model="form.description"
                                        placeholder="Enter vehicle description (optional)"
                                        rows="3"
                                        class="mt-2 rounded-xl border-gray-200 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all duration-300"
                                        :class="{ 'border-red-500 focus:ring-red-500/20': form.errors.description }"
                                    />
                                    <p v-if="form.errors.description" class="text-red-500 text-sm mt-1 flex items-center gap-1">
                                        {{ form.errors.description }}
                                    </p>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Action Buttons -->
                    <div class="flex justify-end space-x-3 pt-4">
                        <Link :href="route('fleets.show', fleet.id)">
                            <Button type="button" variant="outline" class="rounded-xl border-gray-200 hover:border-gray-300 transition-all duration-300">
                                Cancel
                            </Button>
                        </Link>
                        <Button type="submit" :disabled="form.processing" class="rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 transition-all duration-300 shadow-lg hover:shadow-xl">
                            <Save class="h-4 w-4 mr-2" />
                            {{ form.processing ? 'Updating...' : 'Update Vehicle' }}
                        </Button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
