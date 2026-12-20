<template>
    <FinancialReportLayout
        title="Balance Sheet"
        :subtitle="`As at ${report.as_of}`"
        :breadcrumbs="breadcrumbs"
        :balanced="report.balanced"
        balanced-label="Assets equal liabilities plus equity"
        :unbalanced-label="`Does not balance: assets ${money(report.totals.assets)} vs liabilities and equity ${money(report.totals.liabilities_and_equity)}`"
        @csv="exportCsv"
    >
        <template #filters>
            <input
                type="date"
                v-model="date"
                class="rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900"
                @change="apply"
            />
        </template>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <StatementSection title="Assets" :section="report.assets" total-label="Total assets" />

            <div class="space-y-6">
                <StatementSection title="Liabilities" :section="report.liabilities" total-label="Total liabilities" />

                <StatementSection
                    title="Equity"
                    :section="report.equity"
                    total-label="Total equity"
                    :total="report.totals.equity"
                >
                    <template #extra>
                        <tr class="border-t border-gray-100 dark:border-gray-800">
                            <td :class="cellClass">Surplus for the period not yet closed to equity</td>
                            <td :class="numClass">{{ money(report.unclosed_surplus) }}</td>
                        </tr>
                    </template>
                </StatementSection>

                <div :class="[wrapClass, 'flex justify-between px-4 py-3 font-semibold']">
                    <span>Total liabilities and equity</span>
                    <span class="tabular-nums">{{ money(report.totals.liabilities_and_equity) }}</span>
                </div>
            </div>
        </div>
    </FinancialReportLayout>
</template>

<script setup lang="ts">
import FinancialReportLayout from '@/components/Reports/FinancialReportLayout.vue';
import StatementSection from '@/components/Reports/StatementSection.vue';
import { cellClass, downloadCsv, label, money, numClass, wrapClass } from '@/lib/reportFormat';
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps<{ report: any; date: string }>();

const date = ref(props.date);
const breadcrumbs = [
    { title: 'Financial Reports', href: route('reports.financial.index') },
    { title: 'Balance Sheet' },
];

// Reloads the report for the chosen date.
function apply() {
    router.get(route('reports.financial.balance-sheet'), { date: date.value }, { preserveState: true, replace: true });
}

// Lists every account of a section as CSV rows, with a total row.
function rowsOf(title: string, section: any): (string | number)[][] {
    const rows: (string | number)[][] = [[title, '', '']];

    for (const group of section.groups) {
        for (const account of group.accounts) {
            rows.push([label(group.category), `${account.account_code} ${account.account_name}`, account.amount]);
        }
    }

    rows.push([`Total ${title.toLowerCase()}`, '', section.total]);

    return rows;
}

// Downloads the balance sheet as a CSV file.
function exportCsv() {
    downloadCsv(`balance-sheet-${props.report.as_of}.csv`, [
        ['Section', 'Account', 'Amount'],
        ...rowsOf('Assets', props.report.assets),
        ...rowsOf('Liabilities', props.report.liabilities),
        ...rowsOf('Equity', props.report.equity),
        ['Surplus not yet closed', '', props.report.unclosed_surplus],
        ['Total liabilities and equity', '', props.report.totals.liabilities_and_equity],
    ]);
}
</script>
