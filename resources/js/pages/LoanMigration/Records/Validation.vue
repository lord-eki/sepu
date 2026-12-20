<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="`Validation errors ${batch.batch_number}`" />

        <div class="mx-auto max-w-6xl space-y-6 p-4 sm:p-6">
            <div
                v-if="banner"
                class="rounded-2xl border px-5 py-3 text-sm"
                :class="
                    banner.error
                        ? 'border-rose-200 bg-rose-50 text-rose-700'
                        : 'border-emerald-200 bg-emerald-50 text-emerald-700'
                "
            >
                {{ banner.text }}
            </div>

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
                        Validation errors · {{ batch.batch_number }}
                    </h1>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        {{ records.total }} invalid record{{ records.total === 1 ? '' : 's' }} out of
                        {{ batch.total_records }}
                    </p>
                </div>

                <div class="flex flex-wrap gap-3">
                    <Link :href="route('loan-migration.show', batch.id)" :class="secondaryButton">Back to batch</Link>
                    <Link :href="route('loan-migration.records.index', batch.id)" :class="secondaryButton"
                        >All records</Link
                    >
                    <button
                        v-if="editable"
                        type="button"
                        :disabled="working"
                        :class="primaryButton"
                        @click="revalidate"
                    >
                        {{ working ? 'Validating...' : 'Validate again' }}
                    </button>
                </div>
            </div>

            <div
                v-if="!records.data.length"
                class="rounded-3xl border border-emerald-200 bg-emerald-50 p-6 text-sm text-emerald-800"
            >
                No invalid records. If you changed records since the last run, validate the batch again.
            </div>

            <div v-else class="space-y-3">
                <div
                    v-for="record in records.data"
                    :key="record.id"
                    class="rounded-3xl border border-slate-200/70 bg-white/90 p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900/80"
                >
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <p class="font-semibold text-slate-900 dark:text-white">
                            {{ record.loan_number }}
                            <span class="ml-2 text-sm font-normal text-slate-500"
                                >Member {{ record.member_number }}</span
                            >
                        </p>
                        <Link
                            v-if="editable"
                            :href="route('loan-migration.records.edit', [batch.id, record.id])"
                            class="text-sm text-blue-600 hover:underline"
                        >
                            Fix this record
                        </Link>
                    </div>

                    <ul class="mt-3 list-disc space-y-1 pl-5 text-sm text-rose-700 dark:text-rose-300">
                        <li v-for="message in messages(record)" :key="message">{{ message }}</li>
                    </ul>
                </div>
            </div>

            <Pagination :data="records" />
        </div>
    </AppLayout>
</template>

<script setup lang="ts">
import Pagination from '@/components/Pagination.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps<{
    batch: any;
    records: any;
}>();

const page = usePage<any>();
const working = ref(false);

const secondaryButton =
    'rounded-xl bg-slate-100 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-200';
const primaryButton =
    'rounded-xl bg-orange-500 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-orange-600 disabled:opacity-50';

const editable = computed(() => ['draft', 'validation_failed'].includes(props.batch.status));

const banner = computed(() => {
    const error = page.props.errors?.batch;
    const success = page.props.flash?.success;

    if (error) return { error: true, text: error };
    if (success) return { error: false, text: success };

    return null;
});

const breadcrumbs = [
    { title: 'Loan Migration', href: route('loan-migration.index') },
    { title: props.batch.batch_number, href: route('loan-migration.show', props.batch.id) },
    { title: 'Validation errors' },
];

function messages(record: any): string[] {
    return Object.values(record.errors ?? {}).flat() as string[];
}

function revalidate() {
    working.value = true;
    router.post(
        route('loan-migration.validate', props.batch.id),
        {},
        { preserveScroll: true, onFinish: () => (working.value = false) },
    );
}
</script>
