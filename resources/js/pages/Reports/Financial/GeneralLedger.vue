<template>
    <FinancialReportLayout
        :title="`${report.account.code} · ${report.account.name}`"
        :subtitle="`General ledger, ${report.start_date} to ${report.end_date}`"
        :breadcrumbs="breadcrumbs"
        @csv="exportCsv"
    >
        <template #filters>
            <input
                type="date"
                v-model="start"
                class="rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900"
                @change="apply"
            />
            <span class="text-sm text-gray-500">to</span>
            <input
                type="date"
                v-model="end"
                class="rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900"
                @change="apply"
            />
            <Link
                :href="route('reports.financial.trial-balance')"
                class="text-sm text-blue-700 hover:underline dark:text-blue-300"
                >Trial balance</Link
            >
        </template>

        <div :class="wrapClass">
            <table class="w-full text-sm">
                <thead :class="headClass">
                    <tr>
                        <th :class="cellClass">Date</th>
                        <th :class="cellClass">Entry</th>
                        <th :class="cellClass">Description</th>
                        <th :class="[cellClass, 'text-right']">Debit</th>
                        <th :class="[cellClass, 'text-right']">Credit</th>
                        <th :class="[cellClass, 'text-right']">Balance</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="border-t border-gray-100 text-gray-600 dark:border-gray-800">
                        <td :class="cellClass" colspan="5">
                            Opening balance ({{ report.account.normal_balance }} account)
                        </td>
                        <td :class="numClass">{{ money(report.opening_balance) }}</td>
                    </tr>
                    <tr v-if="!report.lines.length">
                        <td colspan="6" class="px-4 py-6 text-center text-gray-500">No postings in this period.</td>
                    </tr>
                    <tr
                        v-for="(line, index) in report.lines"
                        :key="index"
                        class="border-t border-gray-100 dark:border-gray-800"
                    >
                        <td :class="cellClass">{{ line.date }}</td>
                        <td :class="cellClass">{{ line.entry_number }}</td>
                        <td :class="cellClass">{{ line.description }}</td>
                        <td :class="numClass">{{ line.debit ? money(line.debit) : '' }}</td>
                        <td :class="numClass">{{ line.credit ? money(line.credit) : '' }}</td>
                        <td :class="numClass">{{ money(line.balance) }}</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr :class="totalRowClass">
                        <td :class="cellClass" colspan="3">Totals and closing balance</td>
                        <td :class="numClass">{{ money(report.total_debit) }}</td>
                        <td :class="numClass">{{ money(report.total_credit) }}</td>
                        <td :class="numClass">{{ money(report.closing_balance) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </FinancialReportLayout>
</template>

<script setup lang="ts">
import FinancialReportLayout from '@/components/Reports/FinancialReportLayout.vue';
import { cellClass, downloadCsv, headClass, money, numClass, totalRowClass, wrapClass } from '@/lib/reportFormat';
import { Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps<{ report: any }>();

const start = ref(props.report.start_date);
const end = ref(props.report.end_date);
const breadcrumbs = [
    { title: 'Financial Reports', href: route('reports.financial.index') },
    { title: 'Trial Balance', href: route('reports.financial.trial-balance') },
    { title: props.report.account.name },
];

function apply() {
    router.get(
        route('reports.financial.general-ledger', props.report.account.id),
        { start_date: start.value, end_date: end.value },
        { preserveState: true, replace: true },
    );
}

function exportCsv() {
    downloadCsv(`ledger-${props.report.account.code}-${props.report.start_date}-${props.report.end_date}.csv`, [
        ['Date', 'Entry', 'Description', 'Debit', 'Credit', 'Balance'],
        ['', '', 'Opening balance', '', '', props.report.opening_balance],
        ...props.report.lines.map((line: any) => [
            line.date,
            line.entry_number,
            line.description,
            line.debit,
            line.credit,
            line.balance,
        ]),
        [
            '',
            '',
            'Totals and closing balance',
            props.report.total_debit,
            props.report.total_credit,
            props.report.closing_balance,
        ],
    ]);
}
</script>
