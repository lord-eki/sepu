<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="`Dividend ${dividend.dividend_year} report`" />

        <div class="mx-auto max-w-6xl space-y-6 p-4 sm:p-6 print:max-w-none print:p-0">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-extrabold text-[#0a2342] dark:text-blue-400">
                        {{ dividend.dividend_year }} dividend report
                    </h1>
                    <p class="mt-1 text-sm text-gray-500">
                        Rate {{ dividend.dividend_rate }}% · status {{ dividend.status }}
                    </p>
                </div>
                <div class="flex gap-3 print:hidden">
                    <button
                        type="button"
                        class="rounded-xl bg-green-600 px-4 py-2 text-sm text-white shadow hover:bg-green-700"
                        @click="exportCsv"
                    >
                        Download CSV
                    </button>
                    <button
                        type="button"
                        class="rounded-xl bg-slate-700 px-4 py-2 text-sm text-white shadow hover:bg-slate-800"
                        @click="printPage"
                    >
                        Print
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                <div v-for="card in cards" :key="card.label" :class="[wrapClass, 'p-4']">
                    <p class="text-xs text-gray-500">{{ card.label }}</p>
                    <p class="mt-1 text-lg font-bold text-gray-900 tabular-nums dark:text-white">{{ card.text }}</p>
                </div>
            </div>

            <div :class="[wrapClass, 'p-4']">
                <div class="mb-2 flex justify-between text-sm">
                    <span>Paid KES {{ money(stats.paid_amount) }} ({{ stats.paid_count }})</span>
                    <span>Pending KES {{ money(stats.pending_amount) }} ({{ stats.pending_count }})</span>
                </div>
                <div class="h-3 overflow-hidden rounded-full bg-amber-100">
                    <div class="h-full bg-emerald-500" :style="{ width: `${paidPercent}%` }"></div>
                </div>
            </div>

            <div :class="wrapClass">
                <table class="w-full text-sm">
                    <thead :class="headClass">
                        <tr>
                            <th :class="cellClass">Member</th>
                            <th :class="[cellClass, 'text-right']">Share capital</th>
                            <th :class="[cellClass, 'text-right']">Gross</th>
                            <th :class="[cellClass, 'text-right']">Net payable</th>
                            <th :class="cellClass">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="row in memberDividends"
                            :key="row.id"
                            class="border-t border-gray-100 dark:border-gray-800"
                        >
                            <td :class="cellClass">
                                {{ row.member?.first_name }} {{ row.member?.last_name }} ({{
                                    row.member?.membership_id
                                }})
                            </td>
                            <td :class="numClass">{{ money(row.shares_balance) }}</td>
                            <td :class="numClass">{{ money(row.metadata?.gross) }}</td>
                            <td :class="numClass">{{ money(row.dividend_amount) }}</td>
                            <td :class="cellClass">{{ row.status }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { cellClass, downloadCsv, headClass, money, numClass, wrapClass } from '@/lib/reportFormat';
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{ dividend: any; memberDividends: any[]; stats: any }>();

const breadcrumbs = [
    { title: 'Dividends', href: route('dividends.index') },
    { title: String(props.dividend.dividend_year), href: route('dividends.show', props.dividend.id) },
    { title: 'Report' },
];

const cards = computed(() => [
    { label: 'Members', text: String(props.stats.total_members) },
    { label: 'Total net dividends', text: money(props.stats.total_dividends) },
    { label: 'Average per member', text: money(props.stats.average_dividend) },
    {
        label: 'Highest / lowest',
        text: `${money(props.stats.highest_dividend)} / ${money(props.stats.lowest_dividend)}`,
    },
]);

const paidPercent = computed(() => {
    const total = Number(props.stats.paid_amount ?? 0) + Number(props.stats.pending_amount ?? 0);

    return total > 0 ? Math.round((Number(props.stats.paid_amount) / total) * 100) : 0;
});

// Opens the browser's print dialog, which can also save the report as a PDF.
function printPage() {
    window.print();
}

// Downloads the member dividends as a CSV file.
function exportCsv() {
    downloadCsv(`dividend-${props.dividend.dividend_year}.csv`, [
        [
            'Membership ID',
            'Member',
            'Share capital',
            'Gross',
            'Tax',
            'Processing fee',
            'Excise duty',
            'Net payable',
            'Status',
        ],
        ...props.memberDividends.map((row) => [
            row.member?.membership_id,
            `${row.member?.first_name} ${row.member?.last_name}`,
            row.shares_balance,
            row.metadata?.gross,
            row.metadata?.tax,
            row.metadata?.processing_fee,
            row.metadata?.excise_duty,
            row.dividend_amount,
            row.status,
        ]),
    ]);
}
</script>
