<template>
    <AppLayout :breadcrumbs="[{ title: 'Budgets', href: '/budgets' }, { title: `Budget - ${budget.title}` }]">
        <div class="mt-4 mb-6 flex items-center gap-4">
            <!-- Back Button -->
            <Link
                :href="route('budgets.show', budget.id)"
                class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-gray-200 bg-white shadow-sm transition hover:bg-gray-50"
            >
                <svg class="h-5 w-5 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                </svg>
            </Link>

            <!-- Title + Subtitle -->
            <div>
                <h2 class="text-2xl font-semibold text-gray-800">Budget Variance Analysis - {{ budget.title }}</h2>
                <p class="mt-0.5 text-sm text-gray-500">{{ budget.budget_year }} Budget</p>
            </div>
        </div>

        <div class="pt-5 pb-10">
            <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                <!-- Summary Cards -->
                <div class="grid grid-cols-1 gap-6 md:grid-cols-4">
                    <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div class="rounded-full bg-blue-500 p-3">
                                        <svg
                                            class="h-6 w-6 text-white"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"
                                            ></path>
                                        </svg>
                                    </div>
                                </div>
                                <div class="ml-4">
                                    <p class="text-sm font-medium text-gray-600">Total Budgeted</p>
                                    <p class="text-2xl font-semibold text-gray-900">
                                        {{ formatCurrency(totals.budgeted) }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div class="rounded-full bg-red-500 p-3">
                                        <svg
                                            class="h-6 w-6 text-white"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"
                                            ></path>
                                        </svg>
                                    </div>
                                </div>
                                <div class="ml-4">
                                    <p class="text-sm font-medium text-gray-600">Total Spent</p>
                                    <p class="text-2xl font-semibold text-gray-900">
                                        {{ formatCurrency(totals.spent) }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div
                                        class="rounded-full p-3"
                                        :class="totals.variance >= 0 ? 'bg-green-500' : 'bg-red-500'"
                                    >
                                        <svg
                                            class="h-6 w-6 text-white"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"
                                            ></path>
                                        </svg>
                                    </div>
                                </div>
                                <div class="ml-4">
                                    <p class="text-sm font-medium text-gray-600">Total Variance</p>
                                    <p
                                        class="text-2xl font-semibold"
                                        :class="totals.variance >= 0 ? 'text-green-600' : 'text-red-600'"
                                    >
                                        {{ formatCurrency(totals.variance) }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div
                                        class="rounded-full p-3"
                                        :class="totals.variance_percentage >= 0 ? 'bg-green-500' : 'bg-red-500'"
                                    >
                                        <svg
                                            class="h-6 w-6 text-white"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"
                                            ></path>
                                        </svg>
                                    </div>
                                </div>
                                <div class="ml-4">
                                    <p class="text-sm font-medium text-gray-600">Variance %</p>
                                    <p
                                        class="text-2xl font-semibold"
                                        :class="totals.variance_percentage >= 0 ? 'text-green-600' : 'text-red-600'"
                                    >
                                        {{ totals.variance_percentage.toFixed(1) }}%
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Search & Filters -->
                <div
                    class="mb-6 flex flex-col gap-4 rounded-2xl border border-gray-100 bg-white p-4 shadow-sm sm:flex-row sm:items-center sm:justify-between"
                >
                    <!-- Search -->
                    <div class="relative w-full sm:w-1/2">
                        <input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Search item or category..."
                            class="w-full rounded-xl border border-gray-300 py-2 pr-4 pl-10 focus:border-indigo-500 focus:ring-indigo-500"
                        />
                        <svg
                            class="absolute top-2.5 left-3 h-5 w-5 text-gray-400"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M21 21l-4.35-4.35M11 18a7 7 0 100-14 7 7 0 000 14z"
                            />
                        </svg>
                    </div>

                    <!-- Category Filter -->
                    <div class="w-full sm:w-1/3">
                        <select
                            v-model="selectedCategory"
                            class="w-full rounded-xl border border-gray-300 px-3 py-2 focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">All Categories</option>
                            <option v-for="cat in availableCategories" :key="cat" :value="cat">
                                {{ cat }}
                            </option>
                        </select>
                    </div>
                </div>

                <!-- Variance Analysis Table -->
                <div class="bg-white shadow-sm sm:rounded-lg">
                    <div class="border-b border-gray-200 px-6 py-4">
                        <h3 class="text-lg font-medium text-gray-900">Detailed Variance Analysis</h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase"
                                    >
                                        Category
                                    </th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase"
                                    >
                                        Item
                                    </th>
                                    <th
                                        class="px-6 py-3 text-right text-xs font-medium tracking-wider text-gray-500 uppercase"
                                    >
                                        Budgeted
                                    </th>
                                    <th
                                        class="px-6 py-3 text-right text-xs font-medium tracking-wider text-gray-500 uppercase"
                                    >
                                        Spent
                                    </th>
                                    <th
                                        class="px-6 py-3 text-right text-xs font-medium tracking-wider text-gray-500 uppercase"
                                    >
                                        Variance
                                    </th>
                                    <th
                                        class="px-6 py-3 text-right text-xs font-medium tracking-wider text-gray-500 uppercase"
                                    >
                                        Variance %
                                    </th>
                                    <th
                                        class="px-6 py-3 text-center text-xs font-medium tracking-wider text-gray-500 uppercase"
                                    >
                                        Status
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                <tr
                                    v-for="item in filteredData"
                                    :key="`${item.category}-${item.item_name}`"
                                    class="hover:bg-gray-50"
                                >
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span
                                            class="inline-flex rounded-full bg-gray-100 px-2 py-1 text-xs font-medium text-gray-800"
                                        >
                                            {{ item.category }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900">{{ item.item_name }}</div>
                                    </td>
                                    <td class="px-6 py-4 text-right text-sm whitespace-nowrap text-gray-900">
                                        {{ formatCurrency(item.budgeted_amount) }}
                                    </td>
                                    <td class="px-6 py-4 text-right text-sm whitespace-nowrap text-gray-900">
                                        {{ formatCurrency(item.spent_amount) }}
                                    </td>
                                    <td
                                        class="px-6 py-4 text-right text-sm whitespace-nowrap"
                                        :class="item.variance >= 0 ? 'text-green-600' : 'text-red-600'"
                                    >
                                        {{ formatCurrency(item.variance) }}
                                    </td>
                                    <td
                                        class="px-6 py-4 text-right text-sm font-medium whitespace-nowrap"
                                        :class="item.variance_percentage >= 0 ? 'text-green-600' : 'text-red-600'"
                                    >
                                        {{ item.variance_percentage.toFixed(1) }}%
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <span
                                            :class="getVarianceStatusClass(item.status)"
                                            class="inline-flex rounded-full px-2 py-1 text-xs font-semibold"
                                        >
                                            {{ getVarianceStatusLabel(item.status) }}
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Variance Summary by Status -->
                <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                    <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div class="rounded-full bg-green-500 p-3">
                                        <svg
                                            class="h-6 w-6 text-white"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M5 13l4 4L19 7"
                                            ></path>
                                        </svg>
                                    </div>
                                </div>
                                <div class="ml-4">
                                    <p class="text-sm font-medium text-gray-600">Under Budget</p>
                                    <p class="text-2xl font-semibold text-green-600">
                                        {{ getItemsByStatus('under_budget').length }}
                                    </p>
                                    <p class="text-xs text-gray-500">
                                        {{
                                            (
                                                (getItemsByStatus('under_budget').length / variance_data.length) *
                                                100
                                            ).toFixed(0)
                                        }}% of items
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div class="rounded-full bg-yellow-500 p-3">
                                        <svg
                                            class="h-6 w-6 text-white"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                                            ></path>
                                        </svg>
                                    </div>
                                </div>
                                <div class="ml-4">
                                    <p class="text-sm font-medium text-gray-600">On Track</p>
                                    <p class="text-2xl font-semibold text-yellow-600">
                                        {{ getItemsByStatus('on_track').length }}
                                    </p>
                                    <p class="text-xs text-gray-500">
                                        {{
                                            (
                                                (getItemsByStatus('on_track').length / variance_data.length) *
                                                100
                                            ).toFixed(0)
                                        }}% of items
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div class="rounded-full bg-red-500 p-3">
                                        <svg
                                            class="h-6 w-6 text-white"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"
                                            ></path>
                                        </svg>
                                    </div>
                                </div>
                                <div class="ml-4">
                                    <p class="text-sm font-medium text-gray-600">Over Budget</p>
                                    <p class="text-2xl font-semibold text-red-600">
                                        {{ getItemsByStatus('over_budget').length }}
                                    </p>
                                    <p class="text-xs text-gray-500">
                                        {{
                                            (
                                                (getItemsByStatus('over_budget').length / variance_data.length) *
                                                100
                                            ).toFixed(0)
                                        }}% of items
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
const searchQuery = ref('');
const selectedCategory = ref('');

const props = defineProps({
    budget: Object,
    variance_data: Array,
    totals: Object,
});

const formatCurrency = (amount) => {
    return new Intl.NumberFormat('en-KE', {
        style: 'currency',
        currency: 'KES',
    }).format(amount || 0);
};

const availableCategories = computed(() => {
    const cats = props.variance_data.map((item) => item.category);
    return [...new Set(cats)];
});

const filteredData = computed(() => {
    return props.variance_data.filter((item) => {
        const matchesCategory = selectedCategory.value === '' || item.category === selectedCategory.value;
        const matchesSearch =
            item.item_name.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
            item.category.toLowerCase().includes(searchQuery.value.toLowerCase());

        return matchesCategory && matchesSearch;
    });
});

const getVarianceStatusClass = (status) => {
    const classes = {
        under_budget: 'bg-green-100 text-green-800',
        on_track: 'bg-yellow-100 text-yellow-800',
        over_budget: 'bg-red-100 text-red-800',
    };
    return classes[status] || 'bg-gray-100 text-gray-800';
};

const getVarianceStatusLabel = (status) => {
    const labels = {
        under_budget: 'Under Budget',
        on_track: 'On Track',
        over_budget: 'Over Budget',
    };
    return labels[status] || status;
};

const getItemsByStatus = (status) => {
    return props.variance_data.filter((item) => item.status === status);
};
</script>
