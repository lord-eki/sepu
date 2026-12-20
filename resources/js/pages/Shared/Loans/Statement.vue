<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="`Statement ${loan.loan_number}`" />

        <div class="mx-auto max-w-6xl space-y-6 p-4 sm:p-6 print:max-w-none print:p-0">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h1 class="text-2xl font-extrabold text-[#0a2342] dark:text-blue-400">
                        Loan statement · {{ loan.loan_number }}
                    </h1>
                    <p class="mt-1 text-sm text-gray-500">
                        {{ loan.member_name }} ({{ loan.membership_id }}) · {{ loan.product }}
                    </p>
                    <p class="text-sm text-gray-500">
                        {{ loan.interest_rate }}% a year · {{ loan.term_months }} months · disbursed
                        {{ loan.disbursement_date ?? '—' }} · matures
                        {{ loan.maturity_date ?? '—' }}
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

            <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
                <div v-for="card in cards" :key="card.label" :class="[wrapClass, 'p-4']">
                    <p class="text-xs text-gray-500">{{ card.label }}</p>
                    <p class="mt-1 text-lg font-bold text-gray-900 tabular-nums dark:text-white">
                        {{ money(card.value) }}
                    </p>
                </div>
            </div>

            <section :class="wrapClass">
                <h2 class="px-4 pt-4 text-lg font-semibold text-gray-900 dark:text-white">Account entries</h2>
                <table class="mt-2 w-full text-sm">
                    <thead :class="headClass">
                        <tr>
                            <th :class="cellClass">Date</th>
                            <th :class="cellClass">Description</th>
                            <th :class="[cellClass, 'text-right']">Disbursed</th>
                            <th :class="[cellClass, 'text-right']">Principal</th>
                            <th :class="[cellClass, 'text-right']">Interest</th>
                            <th :class="[cellClass, 'text-right']">Penalty</th>
                            <th :class="[cellClass, 'text-right']">Fees</th>
                            <th :class="[cellClass, 'text-right']">Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="!entries.length">
                            <td colspan="8" class="px-4 py-6 text-center text-gray-500">No postings yet.</td>
                        </tr>
                        <tr
                            v-for="entry in entries"
                            :key="entry.entry_number"
                            class="border-t border-gray-100 dark:border-gray-800"
                            :class="entry.status === 'reversed' ? 'text-gray-400 line-through' : ''"
                        >
                            <td :class="cellClass">{{ entry.date }}</td>
                            <td :class="cellClass">
                                {{ entry.description }}
                                <span
                                    class="ml-1 rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-600 no-underline"
                                    >{{ entry.type }}</span
                                >
                            </td>
                            <td :class="numClass">{{ entry.disbursed ? money(entry.disbursed) : '' }}</td>
                            <td :class="numClass">{{ entry.principal ? money(entry.principal) : '' }}</td>
                            <td :class="numClass">{{ entry.interest ? money(entry.interest) : '' }}</td>
                            <td :class="numClass">{{ entry.penalty ? money(entry.penalty) : '' }}</td>
                            <td :class="numClass">{{ entry.fees ? money(entry.fees) : '' }}</td>
                            <td :class="numClass">{{ money(entry.balance) }}</td>
                        </tr>
                    </tbody>
                </table>
            </section>

            <section :class="wrapClass">
                <h2 class="px-4 pt-4 text-lg font-semibold text-gray-900 dark:text-white">Repayment schedule</h2>
                <table class="mt-2 w-full text-sm">
                    <thead :class="headClass">
                        <tr>
                            <th :class="cellClass">Due date</th>
                            <th :class="[cellClass, 'text-right']">Instalment</th>
                            <th :class="[cellClass, 'text-right']">Principal</th>
                            <th :class="[cellClass, 'text-right']">Interest</th>
                            <th :class="[cellClass, 'text-right']">Penalty</th>
                            <th :class="[cellClass, 'text-right']">Paid</th>
                            <th :class="[cellClass, 'text-right']">Outstanding</th>
                            <th :class="cellClass">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="instalment in instalments"
                            :key="instalment.id"
                            class="border-t border-gray-100 dark:border-gray-800"
                        >
                            <td :class="cellClass">{{ String(instalment.due_date).slice(0, 10) }}</td>
                            <td :class="numClass">{{ money(instalment.expected_amount) }}</td>
                            <td :class="numClass">{{ money(instalment.principal_amount) }}</td>
                            <td :class="numClass">{{ money(instalment.interest_amount) }}</td>
                            <td :class="numClass">{{ money(instalment.penalty_amount) }}</td>
                            <td :class="numClass">{{ money(instalment.paid_amount) }}</td>
                            <td :class="numClass">{{ money(instalment.outstanding_amount) }}</td>
                            <td :class="cellClass">
                                <span
                                    class="rounded-full px-2 py-0.5 text-xs font-medium"
                                    :class="statusClass(instalment.status)"
                                    >{{ instalment.status }}</span
                                >
                            </td>
                        </tr>
                    </tbody>
                </table>
            </section>
        </div>
    </AppLayout>
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { cellClass, downloadCsv, headClass, money, numClass, wrapClass } from '@/lib/reportFormat';
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    loan: any;
    summary: any;
    instalments: any[];
    entries: any[];
}>();

const breadcrumbs = [
    { title: 'Loans', href: route('loans.index') },
    { title: props.loan.loan_number, href: route('loans.show', props.loan.id) },
    { title: 'Statement' },
];

const cards = computed(() => [
    { label: 'Disbursed', value: props.summary.disbursed },
    { label: 'Principal repaid', value: props.summary.principal_repaid },
    { label: 'Interest paid', value: props.summary.interest_paid },
    { label: 'Penalty paid', value: props.summary.penalty_paid },
    { label: 'Outstanding balance', value: props.summary.outstanding_balance },
]);

function statusClass(status: string) {
    if (status === 'paid') return 'bg-emerald-100 text-emerald-800';
    if (status === 'overdue') return 'bg-rose-100 text-rose-800';
    if (status === 'partial') return 'bg-amber-100 text-amber-800';

    return 'bg-slate-100 text-slate-700';
}

function printPage() {
    window.print();
}

function exportCsv() {
    downloadCsv(`loan-statement-${props.loan.loan_number}.csv`, [
        [
            'Date',
            'Entry',
            'Description',
            'Type',
            'Status',
            'Disbursed',
            'Principal',
            'Interest',
            'Penalty',
            'Fees',
            'Balance',
        ],
        ...props.entries.map((e) => [
            e.date,
            e.entry_number,
            e.description,
            e.type,
            e.status,
            e.disbursed,
            e.principal,
            e.interest,
            e.penalty,
            e.fees,
            e.balance,
        ]),
    ]);
}
</script>
