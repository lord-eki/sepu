<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="`Dividend ${dividend.dividend_year} members`" />

        <div class="mx-auto max-w-7xl space-y-6 p-4 sm:p-6">
            <FlashBanner />

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-extrabold text-[#0a2342] dark:text-blue-400">
                        {{ dividend.dividend_year }} dividend · members
                    </h1>
                    <p class="mt-1 text-sm text-gray-500">
                        {{ memberDividends.total }} member{{ memberDividends.total === 1 ? '' : 's' }} · status
                        <span class="font-medium">{{ dividend.status }}</span>
                    </p>
                </div>
                <div class="flex gap-3">
                    <Link
                        :href="route('dividends.report', dividend.id)"
                        class="rounded-xl bg-slate-100 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-200"
                        >Report</Link
                    >
                    <Link
                        :href="route('dividends.show', dividend.id)"
                        class="rounded-xl bg-slate-100 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-200"
                    >
                        Back to dividend
                    </Link>
                </div>
            </div>

            <div :class="wrapClass">
                <table class="w-full text-sm">
                    <thead :class="headClass">
                        <tr>
                            <th :class="cellClass">Member</th>
                            <th :class="[cellClass, 'text-right']">Share capital</th>
                            <th :class="[cellClass, 'text-right']">Gross</th>
                            <th :class="[cellClass, 'text-right']">Deductions</th>
                            <th :class="[cellClass, 'text-right']">Net payable</th>
                            <th :class="cellClass">Status</th>
                            <th :class="cellClass">Paid on</th>
                            <th v-if="canPay" :class="cellClass"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="!memberDividends.data.length">
                            <td colspan="8" class="px-4 py-8 text-center text-gray-500">No member dividends.</td>
                        </tr>
                        <tr
                            v-for="row in memberDividends.data"
                            :key="row.id"
                            class="border-t border-gray-100 dark:border-gray-800"
                        >
                            <td :class="cellClass">
                                <Link
                                    :href="route('dividends.member-details', [dividend.id, row.member_id])"
                                    class="text-blue-700 hover:underline dark:text-blue-300"
                                >
                                    {{ row.member?.first_name }} {{ row.member?.last_name }}
                                </Link>
                                <p class="text-xs text-gray-500">{{ row.member?.membership_id }}</p>
                            </td>
                            <td :class="numClass">{{ money(row.shares_balance) }}</td>
                            <td :class="numClass">{{ money(row.metadata?.gross) }}</td>
                            <td :class="numClass">{{ money(deductions(row)) }}</td>
                            <td :class="[numClass, 'font-semibold']">{{ money(row.dividend_amount) }}</td>
                            <td :class="cellClass">
                                <span
                                    class="rounded-full px-2 py-0.5 text-xs font-medium"
                                    :class="
                                        row.status === 'paid'
                                            ? 'bg-emerald-100 text-emerald-800'
                                            : 'bg-amber-100 text-amber-800'
                                    "
                                >
                                    {{ row.status }}
                                </span>
                            </td>
                            <td :class="cellClass">
                                {{ row.payment_date ? String(row.payment_date).slice(0, 10) : '—' }}
                            </td>
                            <td v-if="canPay" :class="cellClass">
                                <button
                                    v-if="row.status === 'pending'"
                                    type="button"
                                    class="text-sm text-orange-600 hover:underline"
                                    @click="pay(row)"
                                >
                                    Pay now
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination :data="memberDividends" />
        </div>
    </AppLayout>
</template>

<script setup lang="ts">
import FlashBanner from '@/components/FlashBanner.vue';
import Pagination from '@/components/Pagination.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { cellClass, headClass, money, numClass, wrapClass } from '@/lib/reportFormat';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{ dividend: any; memberDividends: any }>();

const page = usePage<any>();

const canPay = computed(
    () => props.dividend.status === 'approved' && ['admin', 'accountant'].includes(page.props.auth?.user?.role),
);

const breadcrumbs = [
    { title: 'Dividends', href: route('dividends.index') },
    { title: String(props.dividend.dividend_year), href: route('dividends.show', props.dividend.id) },
    { title: 'Members' },
];

function deductions(row: any): number {
    const meta = row.metadata ?? {};

    return Number(meta.tax ?? 0) + Number(meta.processing_fee ?? 0) + Number(meta.excise_duty ?? 0);
}

function pay(row: any) {
    if (!confirm(`Pay KES ${money(row.dividend_amount)} to ${row.member?.first_name} ${row.member?.last_name} now?`))
        return;

    router.post(route('dividends.pay-member', [props.dividend.id, row.member_id]), {}, { preserveScroll: true });
}
</script>
