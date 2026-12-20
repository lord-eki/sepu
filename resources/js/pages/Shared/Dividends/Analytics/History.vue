<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Dividend history" />

        <div class="mx-auto max-w-6xl space-y-6 p-4 sm:p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-extrabold text-[#0a2342] dark:text-blue-400">Dividend history</h1>
                    <p class="mt-1 text-sm text-gray-500">The last {{ years }} years of dividends</p>
                </div>
                <div class="flex items-center gap-3">
                    <select
                        v-model="selected"
                        class="rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900"
                        @change="apply"
                    >
                        <option v-for="count in [3, 5, 10]" :key="count" :value="count">Last {{ count }} years</option>
                    </select>
                    <Link
                        :href="route('dividends.analytics.projections')"
                        class="rounded-xl bg-slate-100 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-200"
                        >Projections</Link
                    >
                </div>
            </div>

            <div v-if="!rows.length" :class="[wrapClass, 'p-6 text-sm text-gray-500']">
                No dividends have been declared yet.
            </div>

            <template v-else>
                <section :class="wrapClass">
                    <h2 class="px-4 pt-4 text-lg font-semibold text-gray-900 dark:text-white">Year by year</h2>
                    <table class="mt-2 w-full text-sm">
                        <thead :class="headClass">
                            <tr>
                                <th :class="cellClass">Year</th>
                                <th :class="[cellClass, 'text-right']">Rate</th>
                                <th :class="[cellClass, 'text-right']">Surplus</th>
                                <th :class="[cellClass, 'text-right']">Dividends</th>
                                <th :class="[cellClass, 'text-right']">Retained</th>
                                <th :class="[cellClass, 'text-right']">Members paid</th>
                                <th :class="[cellClass, 'text-right']">Average</th>
                                <th :class="cellClass">Payout ratio</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="row in rows"
                                :key="row.year"
                                class="border-t border-gray-100 dark:border-gray-800"
                            >
                                <td :class="cellClass">
                                    <Link
                                        :href="route('dividends.show', row.id)"
                                        class="text-blue-700 hover:underline dark:text-blue-300"
                                        >{{ row.year }}</Link
                                    >
                                </td>
                                <td :class="numClass">{{ row.rate }}%</td>
                                <td :class="numClass">{{ money(row.profit) }}</td>
                                <td :class="numClass">{{ money(row.dividends) }}</td>
                                <td :class="numClass">{{ money(row.retained) }}</td>
                                <td :class="numClass">{{ row.participating }} of {{ row.members }}</td>
                                <td :class="numClass">{{ money(row.average) }}</td>
                                <td :class="cellClass">
                                    <div class="h-2 w-28 overflow-hidden rounded-full bg-gray-200">
                                        <div
                                            class="h-full bg-orange-500"
                                            :style="{ width: `${Math.min(100, row.payout)}%` }"
                                        ></div>
                                    </div>
                                    <span class="text-xs text-gray-500">{{ row.payout.toFixed(1) }}%</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </section>

                <p class="text-xs text-gray-500">
                    Surplus and payout ratio use the profit recorded when each dividend was calculated.
                </p>
            </template>
        </div>
    </AppLayout>
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { cellClass, headClass, money, numClass, wrapClass } from '@/lib/reportFormat';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps<{
    dividends: any[];
    analytics: { yearly_trends: any[]; rate_trends: any[]; member_participation: any[]; profit_vs_dividends: any[] };
    years: number | string;
}>();

const selected = ref(Number(props.years));
const breadcrumbs = [{ title: 'Dividends', href: route('dividends.index') }, { title: 'History' }];

const rows = computed(() =>
    props.dividends.map((dividend, index) => {
        const trend = props.analytics.yearly_trends[index] ?? {};
        const participation = props.analytics.member_participation[index] ?? {};
        const profit = props.analytics.profit_vs_dividends[index] ?? {};

        return {
            id: dividend.id,
            year: dividend.dividend_year,
            rate: Number(dividend.dividend_rate ?? 0),
            profit: Number(profit.profit ?? 0),
            dividends: Number(trend.total_dividends ?? 0),
            retained: Number(profit.retained_earnings ?? 0),
            participating: participation.participating_members ?? 0,
            members: participation.total_members ?? 0,
            average: Number(trend.average_dividend ?? 0),
            payout: Number(profit.dividend_payout_ratio ?? 0),
        };
    }),
);

function apply() {
    router.get(route('dividends.analytics.history'), { years: selected.value }, { preserveState: true, replace: true });
}
</script>
