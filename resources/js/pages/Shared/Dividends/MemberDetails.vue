<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="`Dividend ${dividend.dividend_year}: ${memberName}`" />

        <div class="mx-auto max-w-6xl space-y-6 p-4 sm:p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-extrabold text-[#0a2342] dark:text-blue-400">{{ memberName }}</h1>
                    <p class="mt-1 text-sm text-gray-500">
                        {{ memberDividend.member?.membership_id }} · {{ dividend.dividend_year }} dividend
                    </p>
                </div>
                <span
                    class="w-fit rounded-full px-4 py-1.5 text-sm font-semibold"
                    :class="
                        memberDividend.status === 'paid'
                            ? 'bg-emerald-100 text-emerald-800'
                            : 'bg-amber-100 text-amber-800'
                    "
                >
                    {{
                        memberDividend.status === 'paid'
                            ? `Paid on ${String(memberDividend.payment_date).slice(0, 10)}`
                            : 'Pending payment'
                    }}
                </span>
            </div>

            <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                <div v-for="card in cards" :key="card.label" :class="[wrapClass, 'p-4']">
                    <p class="text-xs text-gray-500">{{ card.label }}</p>
                    <p class="mt-1 text-lg font-bold text-gray-900 tabular-nums dark:text-white">
                        {{ money(card.value) }}
                    </p>
                </div>
            </div>

            <section :class="wrapClass">
                <h2 class="px-4 pt-4 text-lg font-semibold text-gray-900 dark:text-white">
                    How the amount was worked out
                </h2>
                <table class="mt-2 w-full text-sm">
                    <tbody>
                        <tr
                            v-for="row in workings"
                            :key="row.label"
                            class="border-t border-gray-100 dark:border-gray-800"
                            :class="row.bold ? 'font-semibold' : ''"
                        >
                            <td :class="cellClass">{{ row.label }}</td>
                            <td :class="numClass">{{ money(row.value) }}</td>
                        </tr>
                    </tbody>
                </table>
            </section>

            <section v-if="months.length" :class="wrapClass">
                <h2 class="px-4 pt-4 text-lg font-semibold text-gray-900 dark:text-white">Monthly deposit interest</h2>
                <p class="px-4 text-xs text-gray-500">
                    Each month's closing deposit balance, counted for the days in that month.
                </p>
                <table class="mt-2 w-full text-sm">
                    <thead :class="headClass">
                        <tr>
                            <th :class="cellClass">Month</th>
                            <th :class="[cellClass, 'text-right']">Days</th>
                            <th :class="[cellClass, 'text-right']">Closing balance</th>
                            <th :class="[cellClass, 'text-right']">Qualifying deposit</th>
                            <th :class="[cellClass, 'text-right']">Interest</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="month in months"
                            :key="month.month"
                            class="border-t border-gray-100 dark:border-gray-800"
                        >
                            <td :class="cellClass">{{ monthName(month.month) }}</td>
                            <td :class="numClass">{{ month.days }}</td>
                            <td :class="numClass">{{ money(month.balance) }}</td>
                            <td :class="numClass">{{ money(month.qualifying_deposit) }}</td>
                            <td :class="numClass">{{ money(month.monthly_interest) }}</td>
                        </tr>
                    </tbody>
                </table>
            </section>

            <section :class="wrapClass">
                <h2 class="px-4 pt-4 text-lg font-semibold text-gray-900 dark:text-white">
                    Deposit transactions in {{ dividend.dividend_year }}
                </h2>
                <table class="mt-2 w-full text-sm">
                    <thead :class="headClass">
                        <tr>
                            <th :class="cellClass">Date</th>
                            <th :class="cellClass">Description</th>
                            <th :class="cellClass">Type</th>
                            <th :class="[cellClass, 'text-right']">Amount</th>
                            <th :class="[cellClass, 'text-right']">Balance after</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="!depositTransactions.length">
                            <td colspan="5" class="px-4 py-6 text-center text-gray-500">
                                No deposit transactions this year.
                            </td>
                        </tr>
                        <tr
                            v-for="transaction in depositTransactions"
                            :key="transaction.id"
                            class="border-t border-gray-100 dark:border-gray-800"
                        >
                            <td :class="cellClass">
                                {{ String(transaction.processed_at ?? transaction.created_at).slice(0, 10) }}
                            </td>
                            <td :class="cellClass">{{ transaction.description }}</td>
                            <td :class="cellClass">{{ label(transaction.transaction_type) }}</td>
                            <td :class="numClass">{{ money(transaction.amount) }}</td>
                            <td :class="numClass">{{ money(transaction.balance_after) }}</td>
                        </tr>
                    </tbody>
                </table>
            </section>
        </div>
    </AppLayout>
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { cellClass, headClass, label, money, numClass, wrapClass } from '@/lib/reportFormat';
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    dividend: any;
    memberDividend: any;
    breakdown: any;
    depositTransactions: any[];
}>();

const memberName = computed(() =>
    `${props.memberDividend.member?.first_name ?? ''} ${props.memberDividend.member?.last_name ?? ''}`.trim(),
);
const months = computed<any[]>(() => props.breakdown?.monthly_breakdown ?? []);

const breadcrumbs = [
    { title: 'Dividends', href: route('dividends.index') },
    { title: String(props.dividend.dividend_year), href: route('dividends.show', props.dividend.id) },
    { title: 'Members', href: route('dividends.members', props.dividend.id) },
    { title: memberName.value },
];

const cards = computed(() => [
    { label: 'Share capital at year end', value: props.breakdown?.share_capital },
    { label: 'Gross dividend', value: props.breakdown?.gross },
    {
        label: 'Deductions',
        value:
            Number(props.breakdown?.tax ?? 0) +
            Number(props.breakdown?.processing_fee ?? 0) +
            Number(props.breakdown?.excise_duty ?? 0),
    },
    { label: 'Net payable', value: props.memberDividend.dividend_amount },
]);

const workings = computed(() => [
    { label: 'Dividend on share capital', value: props.breakdown?.share_dividend },
    { label: 'Interest on deposits', value: props.breakdown?.deposit_interest },
    { label: 'Gross dividend', value: props.breakdown?.gross, bold: true },
    { label: 'Less withholding tax', value: props.breakdown?.tax },
    { label: 'Less processing fee', value: props.breakdown?.processing_fee },
    { label: 'Less excise duty', value: props.breakdown?.excise_duty },
    { label: 'Deductions not collected (dividend too small)', value: props.breakdown?.uncollected_deductions },
    { label: 'Net payable', value: props.breakdown?.net_payable ?? props.memberDividend.dividend_amount, bold: true },
]);

function monthName(month: number): string {
    return new Date(2000, month - 1, 1).toLocaleString('en-KE', { month: 'long' });
}
</script>
