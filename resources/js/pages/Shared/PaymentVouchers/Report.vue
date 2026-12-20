<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="title" />

        <div class="mx-auto max-w-7xl space-y-6 p-4 sm:p-6 print:max-w-none print:p-0">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <h1 class="text-2xl font-extrabold text-[#0a2342] dark:text-blue-400">{{ title }}</h1>
                    <p class="mt-1 text-sm text-gray-500">
                        {{ vouchers.length }} voucher{{ vouchers.length === 1 ? '' : 's' }} · KES
                        {{ money(totalAmount) }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3 print:hidden">
                    <input
                        v-model="from"
                        type="date"
                        class="rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900"
                        @change="apply"
                    />
                    <span class="text-sm text-gray-500">to</span>
                    <input
                        v-model="to"
                        type="date"
                        class="rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900"
                        @change="apply"
                    />
                    <Link
                        v-for="link in otherReports"
                        :key="link.type"
                        :href="route(`vouchers.reports.${link.type}`)"
                        class="text-sm text-blue-700 hover:underline"
                    >
                        {{ link.label }}
                    </Link>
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

            <div :class="wrapClass">
                <table class="w-full text-sm">
                    <thead :class="headClass">
                        <tr>
                            <th :class="cellClass">Voucher</th>
                            <th :class="cellClass">Payee</th>
                            <th :class="cellClass">Type</th>
                            <th :class="cellClass">Budget line</th>
                            <th :class="[cellClass, 'text-right']">Amount</th>
                            <th :class="cellClass">Created by</th>
                            <th v-if="type !== 'pending'" :class="cellClass">Approved by</th>
                            <th v-if="type === 'paid'" :class="cellClass">Paid by</th>
                            <th :class="cellClass">{{ dateHeading }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="!vouchers.length">
                            <td colspan="9" class="px-4 py-8 text-center text-gray-500">No vouchers in this report.</td>
                        </tr>
                        <tr
                            v-for="voucher in vouchers"
                            :key="voucher.id"
                            class="border-t border-gray-100 dark:border-gray-800"
                        >
                            <td :class="cellClass">
                                <Link
                                    :href="route('vouchers.show', voucher.id)"
                                    class="text-blue-700 hover:underline dark:text-blue-300"
                                    >{{ voucher.voucher_number }}</Link
                                >
                            </td>
                            <td :class="cellClass">{{ voucher.payee_name }}</td>
                            <td :class="cellClass">{{ label(voucher.voucher_type) }}</td>
                            <td :class="cellClass">{{ voucher.budget_item?.item_name ?? '—' }}</td>
                            <td :class="numClass">{{ money(voucher.amount) }}</td>
                            <td :class="cellClass">{{ voucher.creator?.name ?? '—' }}</td>
                            <td v-if="type !== 'pending'" :class="cellClass">{{ voucher.approver?.name ?? '—' }}</td>
                            <td v-if="type === 'paid'" :class="cellClass">{{ voucher.payer?.name ?? '—' }}</td>
                            <td :class="cellClass">{{ dateOf(voucher) }}</td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr :class="totalRowClass">
                            <td :class="cellClass" colspan="4">Total</td>
                            <td :class="numClass">{{ money(totalAmount) }}</td>
                            <td :class="cellClass" :colspan="type === 'paid' ? 4 : type === 'approved' ? 3 : 2"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </AppLayout>
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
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
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps<{
    type: 'pending' | 'approved' | 'paid';
    vouchers: any[];
    totalAmount: number;
    filters: { date_from?: string; date_to?: string };
}>();

const from = ref(props.filters?.date_from ?? '');
const to = ref(props.filters?.date_to ?? '');

const titles = { pending: 'Pending Vouchers', approved: 'Approved Vouchers', paid: 'Paid Vouchers' };
const dateHeadings = { pending: 'Created', approved: 'Approved on', paid: 'Paid on' };

const title = computed(() => titles[props.type]);
const dateHeading = computed(() => dateHeadings[props.type]);
const otherReports = computed(() =>
    (['pending', 'approved', 'paid'] as const)
        .filter((type) => type !== props.type)
        .map((type) => ({ type, label: titles[type] })),
);

const breadcrumbs = computed(() => [
    { title: 'Payment Vouchers', href: route('vouchers.index') },
    { title: title.value },
]);

function dateOf(voucher: any): string {
    const value =
        props.type === 'paid'
            ? voucher.payment_date
            : props.type === 'approved'
              ? voucher.approval_date
              : voucher.created_at;

    return value ? String(value).slice(0, 10) : '—';
}

function apply() {
    router.get(
        route(`vouchers.reports.${props.type}`),
        { date_from: from.value || undefined, date_to: to.value || undefined },
        { preserveState: true, replace: true },
    );
}

function printPage() {
    window.print();
}

function exportCsv() {
    downloadCsv(`vouchers-${props.type}.csv`, [
        [
            'Voucher',
            'Payee',
            'Type',
            'Budget line',
            'Amount',
            'Created by',
            'Approved by',
            'Paid by',
            dateHeading.value,
        ],
        ...props.vouchers.map((v) => [
            v.voucher_number,
            v.payee_name,
            label(v.voucher_type),
            v.budget_item?.item_name ?? '',
            v.amount,
            v.creator?.name ?? '',
            v.approver?.name ?? '',
            v.payer?.name ?? '',
            dateOf(v),
        ]),
    ]);
}
</script>
