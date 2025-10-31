<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';
import { Construction } from 'lucide-vue-next';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
    },
];
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex items-center justify-center min-h-[60vh]">
            <div class="text-center max-w-md mx-auto px-6">
                <div class="mb-6 flex justify-center">
                    <div class="w-24 h-24 bg-gradient-to-br from-amber-100 to-orange-100 rounded-full flex items-center justify-center shadow-lg">
                        <Construction class="h-12 w-12 text-amber-600" />
                    </div>
                </div>
                <h1 class="text-4xl font-bold text-gray-900 mb-4">Under Construction</h1>
                <p class="text-lg text-gray-600 mb-2">
                    Dashboard is currently under development
                </p>
                <p class="text-sm text-gray-500">
                    This page will be available soon with more complete features
                </p>
            </div>
        </div>
    </AppLayout>
</template>