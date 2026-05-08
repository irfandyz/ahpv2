<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { BreadcrumbItem } from '@/types';

interface Props {
    sheets: Array<{ value: string; label: string }>;
}

const props = defineProps<Props>();
const page = usePage();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Imports', href: '/imports/logistics' },
    { title: 'Logistics XLSX', href: '/imports/logistics' },
];

const form = useForm({
    sheet: 'Sheet1',
    file: null as File | null,
});

const previewJson = ref<string | null>(null);
const previewLoading = ref(false);
const previewError = ref<string | null>(null);

const csrfToken = () =>
    document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';

const submit = () => {
    form.post(route('imports.logistics.import'), {
        forceFormData: true,
    });
};

const resetForm = () => {
    form.reset();
    previewJson.value = null;
    previewError.value = null;
};

const runPreview = async () => {
    previewError.value = null;
    previewJson.value = null;
    if (!form.file) {
        previewError.value = 'Pilih file .xlsx terlebih dahulu.';

        return;
    }
    previewLoading.value = true;
    const fd = new FormData();
    fd.append('sheet', form.sheet);
    fd.append('file', form.file);
    try {
        const res = await fetch(route('imports.logistics.preview'), {
            method: 'POST',
            body: fd,
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken(),
            },
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) {
            previewError.value =
                typeof data.message === 'string'
                    ? data.message
                    : JSON.stringify(data.errors ?? data, null, 2);

            return;
        }
        previewJson.value = JSON.stringify(data, null, 2);
    } catch (e) {
        previewError.value = e instanceof Error ? e.message : String(e);
    } finally {
        previewLoading.value = false;
    }
};
</script>

<template>
    <Head title="Import Logistics XLSX" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="p-6 space-y-6">
            <div
                v-if="(page.props as any).flash?.success"
                class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"
            >
                {{ (page.props as any).flash?.success }}
            </div>
            <div
                v-if="form.errors.file || form.errors.sheet"
                class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 space-y-1"
            >
                <p v-if="form.errors.file">{{ form.errors.file }}</p>
                <p v-if="form.errors.sheet">{{ form.errors.sheet }}</p>
            </div>
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Import Logistics XLSX</h1>
                <p class="text-sm text-slate-500">Upload file excel dan sistem akan menyesuaikan + membuat master data minimal otomatis.</p>
            </div>

            <Card class="bg-white/80 backdrop-blur-sm border-0 shadow-xl">
                <CardHeader class="bg-gradient-to-r from-blue-50 to-indigo-50 border-b border-blue-100/50">
                    <CardTitle>Upload & Import</CardTitle>
                    <CardDescription>Template: sheet <b>Sheet1</b>. Kolom penomoran Excel (A) hanya untuk file, tidak disimpan di sistem; data trip dimulai kolom B.</CardDescription>
                </CardHeader>
                <CardContent class="space-y-4">
                    <div>
                        <Label>Sheet</Label>
                        <select v-model="form.sheet" class="h-10 w-full rounded-md border border-slate-200 px-3 text-sm">
                            <option v-for="s in props.sheets" :key="s.value" :value="s.value">{{ s.label }}</option>
                        </select>
                    </div>
                    <div>
                        <Label>File (.xlsx)</Label>
                        <Input type="file" accept=".xlsx" @change="form.file = (($event.target as HTMLInputElement).files || [])[0] || null" />
                    </div>
                    <div class="flex flex-wrap justify-end gap-2">
                        <Button variant="outline" type="button" @click="resetForm">Reset</Button>
                        <Button variant="secondary" type="button" @click="runPreview" :disabled="previewLoading || !form.file">
                            {{ previewLoading ? 'Memuat…' : 'Pratinjau sales & cost (JSON)' }}
                        </Button>
                        <Button type="button" @click="submit" :disabled="form.processing || !form.file">Import</Button>
                    </div>
                    <div v-if="previewError" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900 font-mono whitespace-pre-wrap">
                        {{ previewError }}
                    </div>
                    <div v-if="previewJson" class="rounded-lg border border-slate-200 bg-slate-950 p-4 overflow-x-auto max-h-[480px] overflow-y-auto">
                        <pre class="text-xs text-emerald-100 font-mono leading-relaxed">{{ previewJson }}</pre>
                    </div>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>

