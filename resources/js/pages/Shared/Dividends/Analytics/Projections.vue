<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Dividend projections" />

        <div class="mx-auto max-w-6xl space-y-6 p-4 sm:p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-extrabold text-[#0a2342] dark:text-blue-400">Dividend projections</h1>
                    <p class="mt-1 text-sm text-gray-500">
                        Estimates for the next {{ projectionYears }} years, from your last
                        {{ historicalData.length }} dividends
                    </p>
                </div>
                <div class="flex items-center gap-3">
                    <select
                        v-model="selected"
                        class="rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900"
                        @change="apply"
                    >
                        <option v-for="count in [1, 2, 3, 4, 5]" :key="count" :value="count">
                            Next {{ count }} year{{ count === 1 ? '' : 's' }}
                        </option>
                    </select>
                    <Link
                        :href="route('dividends.analytics.history')"
                        class="rounded-xl bg-slate-100 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-200"
                        >History</Link
                    >
                </div>
            </div>

            <div
                class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200"
            >
                These are rough estimates that extend past years' trends. They assume average past profit growth, 10%
                more members a year and 5% more share capital a year. They are not a forecast of the surplus you will
                actually certify.
            </div>

            <div v-if="!projections.length" :class="[wrapClass, 'p-6 text-sm text-gray-500']">
                At least two declared dividends are needed before projections can be made.
            </div>

            <div v-else :class="wrapClass">
                <table class="w-full text-sm">
                    <thead :class="headClass">
                        <tr>
                            <th :class="cellClass">Year</th>
                            <th :class="[cellClass, 'text-right']">Surplus</th>
                            <th :class="[cellClass, 'text-right']">Rate</th>
                            <th :class="[cellClass, 'text-right']">Share capital</th>
                            <th :class="[cellClass, 'text-right']">Dividends</th>
                            <th :class="[cellClass, 'text-right']">Members</th>
                            <th :class="[cellClass, 'text-right']">Average</th>
                            <th :class="[cellClass, 'text-right']">Payout</th>
                            <th :class="[cellClass, 'text-right']">Confidence</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="row in projections"
                            :key="row.year"
                            class="border-t border-gray-100 dark:border-gray-800"
                        >
                            <td :class="cellClass">{{ row.year }}</td>
                            <td :class="numClass">{{ money(row.projected_profit) }}</td>
                            <td :class="numClass">{{ row.projected_dividend_rate }}%</td>
                            <td :class="numClass">{{ money(row.projected_total_shares) }}</td>
                            <td :class="numClass">{{ money(row.projected_total_dividends) }}</td>
                            <td :class="numClass">{{ row.projected_member_count }}</td>
                            <td :class="numClass">{{ money(row.projected_avg_dividend) }}</td>
                            <td :class="numClass">{{ row.dividend_payout_ratio }}%</td>
                            <td :class="numClass">{{ row.confidence_level }}%</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { cellClass, headClass, money, numClass, wrapClass } from '@/lib/reportFormat';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps<{
    projections: any[];
    historicalData: any[];
    currentYear: number;
    projectionYears: number | string;
}>();

const selected = ref(Number(props.projectionYears));
const breadcrumbs = [{ title: 'Dividends', href: route('dividends.index') }, { title: 'Projections' }];

function apply() {
    router.get(
        route('dividends.analytics.projections'),
        { projection_years: selected.value },
        { preserveState: true, replace: true },
    );
}
</script>
