<template>
    <FinancialReportLayout
        title="Trial Balance"
        :subtitle="`As at ${report.as_of}`"
        :breadcrumbs="breadcrumbs"
        :balanced="report.balanced"
        :unbalanced-label="`Out of balance by KES ${money(report.totals.difference)}`"
        @csv="exportCsv"
    >
        <template #filters>
            <input
                type="date"
                v-model="date"
                class="rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900"
                @change="apply"
            />
            <label class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300">
                <input type="checkbox" v-model="includeZero" @change="apply" /> Include zero balances
            </label>
        </template>

        <div :class="wrapClass">
            <table class="w-full text-sm">
                <thead :class="headClass">
                    <tr>
                        <th :class="cellClass">Code</th>
                        <th :class="cellClass">Account</th>
                        <th :class="cellClass">Type</th>
                        <th :class="[cellClass, 'text-right']">Debit</th>
                        <th :class="[cellClass, 'text-right']">Credit</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-if="!report.accounts.length">
                        <td colspan="5" class="px-4 py-8 text-center text-gray-500">No postings up to this date.</td>
                    </tr>
                    <tr
                        v-for="row in report.accounts"
                        :key="row.account_id"
                        class="border-t border-gray-100 dark:border-gray-800"
                    >
                        <td :class="cellClass">{{ row.account_code }}</td>
                        <td :class="cellClass">
                            <Link
                                :href="route('reports.financial.general-ledger', row.account_id)"
                                class="text-blue-700 hover:underline dark:text-blue-300"
                            >
                                {{ row.account_name }}
                            </Link>
                        </td>
                        <td :class="cellClass">{{ label(row.account_type) }}</td>
                        <td :class="numClass">{{ row.debit ? money(row.debit) : '' }}</td>
                        <td :class="numClass">{{ row.credit ? money(row.credit) : '' }}</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr :class="totalRowClass">
                        <td :class="cellClass" colspan="3">Total</td>
                        <td :class="numClass">{{ money(report.totals.debits) }}</td>
                        <td :class="numClass">{{ money(report.totals.credits) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </FinancialReportLayout>
</template>

<script setup lang="ts">
import FinancialReportLayout from '@/components/Reports/FinancialReportLayout.vue';
import {
    cellClass,
    downloadCsv,
    headClass,
    label,
    money,
    numClass,
    totalRowClass,
    wrapClass,
} from '@/lib/reportFormat';
import { Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps<{ report: any; date: string }>();

const date = ref(props.date);
const includeZero = ref(new URLSearchParams(window.location.search).has('include_zero'));
const breadcrumbs = [
    { title: 'Financial Reports', href: route('reports.financial.index') },
    { title: 'Trial Balance' },
];

function apply() {
    router.get(
        route('reports.financial.trial-balance'),
        { date: date.value, include_zero: includeZero.value ? 1 : undefined },
        { preserveState: true, replace: true },
    );
}

function exportCsv() {
    downloadCsv(`trial-balance-${props.report.as_of}.csv`, [
        ['Code', 'Account', 'Type', 'Debit', 'Credit'],
        ...props.report.accounts.map((row: any) => [
            row.account_code,
            row.account_name,
            label(row.account_type),
            row.debit,
            row.credit,
        ]),
        ['', 'Total', '', props.report.totals.debits, props.report.totals.credits],
    ]);
}
</script>
