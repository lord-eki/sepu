<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Edit Legacy Loan" />

        <div class="mx-auto max-w-5xl space-y-6 p-4 sm:p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
                    Edit loan {{ record.loan_number }}
                </h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Batch {{ batch.batch_number }}</p>
            </div>

            <RecordForm :batch="batch" :record="record" :members="members" :loan-products="loanProducts" />
        </div>
    </AppLayout>
</template>

<script setup lang="ts">
import RecordForm from '@/components/LoanMigration/RecordForm.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head } from '@inertiajs/vue3';

const props = defineProps<{
    batch: { id: number; batch_number: string };
    record: any;
    members: { id: number; member_number: string; name: string }[];
    loanProducts: { id: number; name: string; code?: string | null; interest_rate?: number | string | null }[];
}>();

const breadcrumbs = [
    { title: 'Loan Migration', href: route('loan-migration.index') },
    { title: props.batch.batch_number, href: route('loan-migration.show', props.batch.id) },
    { title: 'Records', href: route('loan-migration.records.index', props.batch.id) },
    { title: props.record.loan_number },
];
</script>
