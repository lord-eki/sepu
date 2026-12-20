<template>
    <FinancialReportLayout
        title="Income Statement"
        :subtitle="`${report.start_date} to ${report.end_date}`"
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
        </template>

        <StatementSection title="Income" :section="report.revenue" total-label="Total income" />
        <StatementSection title="Expenses" :section="report.expenses" total-label="Total expenses" />

        <div
            :class="[
                wrapClass,
                'flex justify-between px-4 py-3 text-lg font-bold',
                report.totals.net_surplus >= 0 ? 'text-emerald-700' : 'text-rose-700',
            ]"
        >
            <span>{{ report.totals.net_surplus >= 0 ? 'Net surplus' : 'Net deficit' }}</span>
            <span class="tabular-nums">KES {{ money(Math.abs(report.totals.net_surplus)) }}</span>
        </div>
    </FinancialReportLayout>
</template>

<script setup lang="ts">
import FinancialReportLayout from '@/components/Reports/FinancialReportLayout.vue';
import StatementSection from '@/components/Reports/StatementSection.vue';
import { downloadCsv, label, money, wrapClass } from '@/lib/reportFormat';
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps<{ report: any; start_date: string; end_date: string }>();

const start = ref(props.start_date);
const end = ref(props.end_date);
const breadcrumbs = [
    { title: 'Financial Reports', href: route('reports.financial.index') },
    { title: 'Income Statement' },
];

function apply() {
    router.get(
        route('reports.financial.income-statement'),
        { start_date: start.value, end_date: end.value },
        { preserveState: true, replace: true },
    );
}

function rowsOf(title: string, section: any): (string | number)[][] {
    const rows: (string | number)[][] = [];

    for (const group of section.groups) {
        for (const account of group.accounts) {
            rows.push([
                title,
                label(group.category),
                `${account.account_code} ${account.account_name}`,
                account.amount,
            ]);
        }
    }

    rows.push([`Total ${title.toLowerCase()}`, '', '', section.total]);

    return rows;
}

function exportCsv() {
    downloadCsv(`income-statement-${props.report.start_date}-${props.report.end_date}.csv`, [
        ['Section', 'Category', 'Account', 'Amount'],
        ...rowsOf('Income', props.report.revenue),
        ...rowsOf('Expenses', props.report.expenses),
        ['Net surplus or deficit', '', '', props.report.totals.net_surplus],
    ]);
}
</script>
