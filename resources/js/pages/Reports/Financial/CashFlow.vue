<template>
    <FinancialReportLayout
        title="Cash and Bank Movement"
        :subtitle="`${report.start_date} to ${report.end_date}`"
        :breadcrumbs="breadcrumbs"
        :balanced="report.reconciles"
        balanced-label="The sources of cash add up to the net movement"
        unbalanced-label="The sources of cash do not add up to the net movement"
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
        </template>

        <section :class="wrapClass">
            <h2 class="px-4 pt-4 text-lg font-semibold text-gray-900 dark:text-white">Cash and bank accounts</h2>
            <table class="mt-2 w-full text-sm">
                <thead :class="headClass">
                    <tr>
                        <th :class="cellClass">Account</th>
                        <th :class="[cellClass, 'text-right']">Opening</th>
                        <th :class="[cellClass, 'text-right']">Receipts</th>
                        <th :class="[cellClass, 'text-right']">Payments</th>
                        <th :class="[cellClass, 'text-right']">Closing</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="account in report.accounts"
                        :key="account.account_code"
                        class="border-t border-gray-100 dark:border-gray-800"
                    >
                        <td :class="cellClass">{{ account.account_code }} · {{ account.account_name }}</td>
                        <td :class="numClass">{{ money(account.opening) }}</td>
                        <td :class="numClass">{{ money(account.receipts) }}</td>
                        <td :class="numClass">{{ money(account.payments) }}</td>
                        <td :class="numClass">{{ money(account.closing) }}</td>
                    </tr>
                    <tr :class="totalRowClass">
                        <td :class="cellClass">Total</td>
                        <td :class="numClass">{{ money(report.totals.opening) }}</td>
                        <td :class="numClass" colspan="2">Net movement {{ money(report.totals.net_movement) }}</td>
                        <td :class="numClass">{{ money(report.totals.closing) }}</td>
                    </tr>
                </tbody>
            </table>
        </section>

        <section :class="wrapClass">
            <h2 class="px-4 pt-4 text-lg font-semibold text-gray-900 dark:text-white">
                Where the cash came from and went
            </h2>
            <p class="px-4 text-xs text-gray-500">Positive amounts brought cash in. Negative amounts took cash out.</p>

            <table class="mt-2 w-full text-sm">
                <tbody>
                    <tr v-if="!report.sources.length">
                        <td class="px-4 py-3 text-gray-500">No cash movement in this period.</td>
                    </tr>
                    <template v-for="source in report.sources" :key="source.source">
                        <tr class="bg-gray-50 dark:bg-gray-950">
                            <td
                                colspan="2"
                                class="px-4 py-2 text-xs font-semibold tracking-wide text-gray-500 uppercase"
                            >
                                {{ sourceLabels[source.source] ?? label(source.source) }}
                            </td>
                        </tr>
                        <tr
                            v-for="account in source.accounts"
                            :key="account.account_code"
                            class="border-t border-gray-100 dark:border-gray-800"
                        >
                            <td :class="cellClass">{{ account.account_code }} · {{ account.account_name }}</td>
                            <td :class="numClass">{{ money(account.amount) }}</td>
                        </tr>
                        <tr class="border-t border-gray-100 text-gray-600 dark:border-gray-800">
                            <td :class="cellClass">Subtotal</td>
                            <td :class="numClass">{{ money(source.total) }}</td>
                        </tr>
                    </template>
                    <tr :class="totalRowClass">
                        <td :class="cellClass">Net cash movement</td>
                        <td :class="numClass">{{ money(report.totals.net_movement) }}</td>
                    </tr>
                </tbody>
            </table>
        </section>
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
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps<{ report: any; start_date: string; end_date: string }>();

const start = ref(props.start_date);
const end = ref(props.end_date);
const breadcrumbs = [
    { title: 'Financial Reports', href: route('reports.financial.index') },
    { title: 'Cash and Bank Movement' },
];

const sourceLabels: Record<string, string> = {
    asset: 'Loans and other assets',
    contra_asset: 'Contra assets',
    liability: 'Member deposits and other liabilities',
    equity: 'Share capital and equity',
    income_and_expenses: 'Income and expenses',
};

function apply() {
    router.get(
        route('reports.financial.cash-flow'),
        { start_date: start.value, end_date: end.value },
        { preserveState: true, replace: true },
    );
}

function exportCsv() {
    const rows: (string | number)[][] = [['Account', 'Opening', 'Receipts', 'Payments', 'Closing']];

    for (const account of props.report.accounts) {
        rows.push([
            `${account.account_code} ${account.account_name}`,
            account.opening,
            account.receipts,
            account.payments,
            account.closing,
        ]);
    }

    rows.push(
        ['Total', props.report.totals.opening, '', '', props.report.totals.closing],
        [],
        ['Source', 'Account', 'Amount'],
    );

    for (const source of props.report.sources) {
        for (const account of source.accounts) {
            rows.push([
                sourceLabels[source.source] ?? source.source,
                `${account.account_code} ${account.account_name}`,
                account.amount,
            ]);
        }
    }

    rows.push(['Net cash movement', '', props.report.totals.net_movement]);

    downloadCsv(`cash-movement-${props.report.start_date}-${props.report.end_date}.csv`, rows);
}
</script>
