<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="`Records ${batch.batch_number}`" />

        <div class="mx-auto max-w-7xl space-y-6 p-4 sm:p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
                        Records · {{ batch.batch_number }}
                    </h1>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        {{ records.total }} loan{{ records.total === 1 ? '' : 's' }}
                    </p>
                </div>
                <div v-if="editable" class="flex gap-3">
                    <Link :href="route('loan-migration.import', batch.id)" :class="secondaryButton"
                        >Import spreadsheet</Link
                    >
                    <Link :href="route('loan-migration.records.create', batch.id)" :class="primaryButton"
                        >Add record</Link
                    >
                </div>
            </div>

            <div
                class="grid grid-cols-1 gap-3 rounded-3xl border border-slate-200/70 bg-white/90 p-4 md:grid-cols-4 dark:border-slate-800 dark:bg-slate-900/80"
            >
                <input
                    v-model="filter.search"
                    type="text"
                    placeholder="Search loan or member number"
                    :class="inputClass"
                    @keyup.enter="apply"
                />
                <select v-model="filter.validation" :class="inputClass" @change="apply">
                    <option value="">All validation results</option>
                    <option value="pending">Not validated</option>
                    <option value="valid">Valid</option>
                    <option value="invalid">Invalid</option>
                    <option value="corrected">Corrected</option>
                </select>
                <select v-model="filter.processing" :class="inputClass" @change="apply">
                    <option value="">All processing results</option>
                    <option value="pending">Pending</option>
                    <option value="processed">Processed</option>
                    <option value="failed">Failed</option>
                </select>
                <button type="button" :class="secondaryButton" @click="apply">Apply</button>
            </div>

            <div
                class="overflow-x-auto rounded-3xl border border-slate-200/70 bg-white/90 shadow-sm dark:border-slate-800 dark:bg-slate-900/80"
            >
                <table class="min-w-full text-sm">
                    <thead
                        class="bg-slate-50 text-left text-xs tracking-wide text-slate-500 uppercase dark:bg-slate-900 dark:text-slate-400"
                    >
                        <tr>
                            <th class="px-4 py-3">Loan</th>
                            <th class="px-4 py-3">Member</th>
                            <th class="px-4 py-3">Product</th>
                            <th class="px-4 py-3 text-right">Original</th>
                            <th class="px-4 py-3 text-right">Paid</th>
                            <th class="px-4 py-3 text-right">Outstanding</th>
                            <th class="px-4 py-3">Validation</th>
                            <th class="px-4 py-3">Processing</th>
                            <th v-if="editable" class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <tr v-if="!records.data.length">
                            <td colspan="9" class="px-4 py-8 text-center text-slate-500">No records match.</td>
                        </tr>
                        <tr v-for="record in records.data" :key="record.id" class="align-top">
                            <td class="px-4 py-3">
                                <p class="font-medium text-slate-900 dark:text-white">{{ record.loan_number }}</p>
                                <p v-if="record.is_top_up" class="text-xs text-blue-600">
                                    Top-up of {{ record.parent_loan_number || '—' }}
                                </p>
                                <p class="text-xs text-slate-500">{{ record.loan_status }}</p>
                            </td>
                            <td class="px-4 py-3">{{ record.member_number }}</td>
                            <td class="px-4 py-3">{{ record.loan_product?.name ?? '—' }}</td>
                            <td class="px-4 py-3 text-right">{{ money(record.original_loan_amount) }}</td>
                            <td class="px-4 py-3 text-right">{{ money(record.total_amount_paid) }}</td>
                            <td class="px-4 py-3 text-right">{{ money(record.outstanding_balance) }}</td>
                            <td class="px-4 py-3">
                                <span
                                    class="rounded-full px-2 py-0.5 text-xs font-medium"
                                    :class="validationClass(record.validation_status)"
                                >
                                    {{ record.validation_status }}
                                </span>
                                <ul v-if="messages(record).length" class="mt-1 list-disc pl-4 text-xs text-rose-600">
                                    <li v-for="message in messages(record)" :key="message">{{ message }}</li>
                                </ul>
                            </td>
                            <td class="px-4 py-3">
                                <span
                                    class="rounded-full px-2 py-0.5 text-xs font-medium"
                                    :class="processingClass(record.processing_status)"
                                >
                                    {{ record.processing_status }}
                                </span>
                                <p v-if="record.processing_error" class="mt-1 text-xs text-rose-600">
                                    {{ record.processing_error }}
                                </p>
                            </td>
                            <td v-if="editable" class="space-x-3 px-4 py-3 text-right whitespace-nowrap">
                                <Link
                                    :href="route('loan-migration.records.edit', [batch.id, record.id])"
                                    class="text-blue-600 hover:underline"
                                    >Edit</Link
                                >
                                <button type="button" class="text-rose-600 hover:underline" @click="remove(record)">
                                    Delete
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination :data="records" />
        </div>
    </AppLayout>
</template>

<script setup lang="ts">
import Pagination from '@/components/Pagination.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, reactive } from 'vue';

const props = defineProps<{
    batch: any;
    records: any;
    filters: { validation?: string | null; processing?: string | null; search?: string | null };
}>();

const secondaryButton =
    'rounded-xl bg-slate-100 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-200';
const primaryButton = 'rounded-xl bg-orange-500 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-orange-600';
const inputClass =
    'w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950';

const filter = reactive({
    search: props.filters?.search ?? '',
    validation: props.filters?.validation ?? '',
    processing: props.filters?.processing ?? '',
});

const editable = computed(() => ['draft', 'validation_failed'].includes(props.batch.status));

const breadcrumbs = [
    { title: 'Loan Migration', href: route('loan-migration.index') },
    { title: props.batch.batch_number, href: route('loan-migration.show', props.batch.id) },
    { title: 'Records' },
];

// Formats an amount with thousands separators and two decimals.
function money(value: number | string | null | undefined) {
    return new Intl.NumberFormat('en-KE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(
        Number(value ?? 0),
    );
}

// Flattens a record's validation errors into a list of messages.
function messages(record: any): string[] {
    return Object.values(record.validation_errors ?? {}).flat() as string[];
}

// Picks the badge colour for a validation result.
function validationClass(status: string) {
    if (status === 'invalid') return 'bg-rose-100 text-rose-800';
    if (status === 'valid' || status === 'corrected') return 'bg-emerald-100 text-emerald-800';

    return 'bg-slate-100 text-slate-700';
}

// Picks the badge colour for a processing result.
function processingClass(status: string) {
    if (status === 'failed') return 'bg-rose-100 text-rose-800';
    if (status === 'processed') return 'bg-emerald-100 text-emerald-800';
    if (status === 'processing') return 'bg-blue-100 text-blue-800';

    return 'bg-slate-100 text-slate-700';
}

// Reloads the list with the chosen filters.
function apply() {
    router.get(
        route('loan-migration.records.index', props.batch.id),
        {
            search: filter.search || undefined,
            validation: filter.validation || undefined,
            processing: filter.processing || undefined,
        },
        { preserveState: true, replace: true },
    );
}

// Deletes a record after confirmation.
function remove(record: any) {
    if (!confirm(`Delete loan ${record.loan_number} from this batch?`)) return;

    router.delete(route('loan-migration.records.destroy', [props.batch.id, record.id]), { preserveScroll: true });
}
</script>
