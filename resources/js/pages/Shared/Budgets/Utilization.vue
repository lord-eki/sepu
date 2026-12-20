<template>
    <AppLayout
        :breadcrumbs="[{ title: 'Budgets', href: '/budgets' }, { title: `Budget Utilization - ${budget.title}` }]"
    >
        <Head :title="`Budget Utilization - ${budget.title}`" />

        <!-- Header -->
        <div class="mt-2 mb-4 flex items-center space-x-4 p-2">
            <Link :href="route('budgets.show', budget.id)" class="text-slate-500 transition hover:text-[#f97316]">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                </svg>
            </Link>
            <div>
                <h2 class="text-xl font-semibold text-[#102a54] sm:text-2xl">Budget Utilization Analysis</h2>
                <p class="text-sm text-slate-500">{{ budget.title }} ({{ budget.budget_year }})</p>
            </div>
        </div>

        <div class="px-4 py-6">
            <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                <!-- Quick Actions -->
                <div class="flex justify-end gap-3">
                    <Link
                        :href="route('budgets.show', budget.id)"
                        class="inline-flex items-center rounded-lg border border-gray-300 bg-gray-100 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-200"
                    >
                        <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M15 19l-7-7 7-7"
                            ></path>
                        </svg>
                        Back to Budget
                    </Link>
                    <Link
                        :href="route('budgets.variance', budget.id)"
                        class="inline-flex items-center rounded-lg border border-transparent bg-blue-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-blue-800"
                    >
                        View Variance Analysis
                        <svg class="ml-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M9 5l7 7-7 7"
                            ></path>
                        </svg>
                    </Link>
                </div>

                <!-- Overall Utilization Metrics -->
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-md transition hover:shadow-lg">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div class="flex h-12 w-12 items-center justify-center rounded-full bg-blue-500">
                                    <svg class="h-6 w-6 text-white" fill="currentColor" viewBox="0 0 20 20">
                                        <path
                                            d="M4 4a2 2 0 00-2 2v4a2 2 0 002 2V6h10a2 2 0 00-2-2H4zm2 6a2 2 0 012-2h8a2 2 0 012 2v4a2 2 0 01-2 2H8a2 2 0 01-2-2v-4zm6 4a2 2 0 100-4 2 2 0 000 4z"
                                        />
                                    </svg>
                                </div>
                            </div>
                            <div class="ml-5 flex-1">
                                <p class="text-sm font-medium text-gray-500">Total Budget</p>
                                <p class="text-lg font-semibold text-gray-900">
                                    {{ formatCurrency(utilization.total_budgeted) }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-md transition hover:shadow-lg">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div class="flex h-12 w-12 items-center justify-center rounded-full bg-green-500">
                                    <svg class="h-6 w-6 text-white" fill="currentColor" viewBox="0 0 20 20">
                                        <path
                                            fill-rule="evenodd"
                                            d="M4 2a1 1 0 011 1v2.101a7.002 7.002 0 0111.601 2.566 1 1 0 11-1.885.666A5.002 5.002 0 005.999 7H9a1 1 0 010 2H4a1 1 0 01-1-1V3a1 1 0 011-1zm.008 9.057a1 1 0 011.276.61A5.002 5.002 0 0014.001 13H11a1 1 0 110-2h5a1 1 0 011 1v5a1 1 0 11-2 0v-2.101a7.002 7.002 0 01-11.601-2.566 1 1 0 01.61-1.276z"
                                            clip-rule="evenodd"
                                        />
                                    </svg>
                                </div>
                            </div>
                            <div class="ml-5 flex-1">
                                <p class="text-sm font-medium text-gray-500">Total Spent</p>
                                <p class="text-lg font-semibold text-gray-900">
                                    {{ formatCurrency(utilization.total_spent) }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-md transition hover:shadow-lg">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div class="flex h-12 w-12 items-center justify-center rounded-full bg-orange-500">
                                    <svg class="h-6 w-6 text-white" fill="currentColor" viewBox="0 0 20 20">
                                        <path
                                            fill-rule="evenodd"
                                            d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z"
                                            clip-rule="evenodd"
                                        />
                                    </svg>
                                </div>
                            </div>
                            <div class="ml-5 flex-1">
                                <p class="text-sm font-medium text-gray-500">Remaining</p>
                                <p class="text-lg font-semibold text-gray-900">
                                    {{ formatCurrency(utilization.total_remaining) }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-md transition hover:shadow-lg">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div class="flex h-12 w-12 items-center justify-center rounded-full bg-purple-500">
                                    <svg class="h-6 w-6 text-white" fill="currentColor" viewBox="0 0 20 20">
                                        <path
                                            fill-rule="evenodd"
                                            d="M3 3a1 1 0 000 2v8a2 2 0 002 2h2.586l-1.293 1.293a1 1 0 101.414 1.414L10 15.414l2.293 2.293a1 1 0 001.414-1.414L12.414 15H15a2 2 0 002-2V5a1 1 0 100-2H3zm11.707 4.707a1 1 0 00-1.414-1.414L10 9.586 8.707 8.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                            clip-rule="evenodd"
                                        />
                                    </svg>
                                </div>
                            </div>
                            <div class="ml-5 flex-1">
                                <p class="text-sm font-medium text-gray-500">Utilization %</p>
                                <p class="text-lg font-semibold text-gray-900">
                                    {{ utilization.utilization_percentage.toFixed(1) }}%
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Utilization Progress Bar -->
                <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-md">
                    <h3 class="mb-4 text-lg font-semibold text-gray-900">Overall Budget Utilization</h3>
                    <div class="mb-4 h-4 w-full rounded-full bg-gray-200">
                        <div
                            class="h-4 rounded-full transition-all duration-500"
                            :class="getUtilizationColorClass(utilization.utilization_percentage)"
                            :style="{ width: Math.min(utilization.utilization_percentage, 100) + '%' }"
                        ></div>
                    </div>
                    <div class="flex justify-between text-sm text-gray-600">
                        <span>0%</span>
                        <span class="font-medium">{{ utilization.utilization_percentage.toFixed(1) }}% utilized</span>
                        <span>100%</span>
                    </div>
                </div>

                <!-- Search / Filter Bar -->
                <div
                    class="mb-6 flex flex-col gap-4 rounded-2xl border border-gray-100 bg-white p-4 shadow-sm sm:flex-row sm:items-center sm:justify-between"
                >
                    <!-- Search -->
                    <div class="relative w-full sm:w-1/2">
                        <input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Search category..."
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

                    <!-- Filter: Utilization Level -->
                    <div class="w-full sm:w-1/3">
                        <select
                            v-model="selectedLevel"
                            class="w-full rounded-xl border border-gray-300 px-3 py-2 focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">All Utilization Levels</option>
                            <option value="low">0% - 50% (On Track)</option>
                            <option value="mid">51% - 75% (Good Progress)</option>
                            <option value="high">76% - 90% (High Utilization)</option>
                            <option value="full">91% - 100% (Fully Utilized)</option>
                            <option value="over">Over Budget</option>
                        </select>
                    </div>
                </div>

                <!-- Category Utilization -->
                <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-md">
                    <h3 class="mb-6 text-lg font-semibold text-gray-900">Category-wise Utilization</h3>
                    <div class="space-y-6">
                        <div
                            v-for="category in filteredCategories"
                            :key="category.category"
                            class="rounded-xl border border-gray-200 p-5 transition hover:shadow-md"
                        >
                            <div class="mb-3 flex items-center justify-between">
                                <div>
                                    <h4 class="text-base font-semibold text-gray-900">{{ category.category }}</h4>
                                    <p class="text-sm text-gray-500">{{ category.items_count }} item(s)</p>
                                </div>
                                <div class="text-right">
                                    <div class="text-sm font-semibold text-gray-900">
                                        {{ category.utilization_percentage.toFixed(1) }}%
                                    </div>
                                    <div class="text-sm text-gray-500">
                                        {{ formatCurrency(category.spent) }} / {{ formatCurrency(category.budgeted) }}
                                    </div>
                                </div>
                            </div>

                            <div class="mb-2 h-3 w-full rounded-full bg-gray-200">
                                <div
                                    class="h-3 rounded-full transition-all duration-500"
                                    :class="getUtilizationColorClass(category.utilization_percentage)"
                                    :style="{ width: Math.min(category.utilization_percentage, 100) + '%' }"
                                ></div>
                            </div>

                            <div class="flex justify-between text-xs text-gray-500">
                                <span>Remaining: {{ formatCurrency(category.remaining) }}</span>
                                <span
                                    :class="getUtilizationTextColorClass(category.utilization_percentage)"
                                    class="font-medium"
                                >
                                    {{ getUtilizationStatus(category.utilization_percentage) }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Spending Trends Chart -->
                <div
                    v-if="spending_trends && spending_trends.length > 0"
                    class="rounded-2xl border border-gray-100 bg-white p-6 shadow-md"
                >
                    <h3 class="mb-6 text-lg font-semibold text-gray-900">Monthly Spending Trends</h3>
                    <div class="h-64">
                        <canvas ref="spendingChart"></canvas>
                    </div>
                </div>

                <!-- Budget Summary Stats -->
                <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                    <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-md">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div class="flex h-10 w-10 items-center justify-center rounded-full bg-indigo-500">
                                    <svg class="h-5 w-5 text-white" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </div>
                            </div>
                            <div class="ml-5 flex-1">
                                <p class="text-sm font-medium text-gray-500">Budget Items</p>
                                <p class="text-lg font-semibold text-gray-900">{{ utilization.items_count }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-md">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div class="flex h-10 w-10 items-center justify-center rounded-full bg-pink-500">
                                    <svg class="h-5 w-5 text-white" fill="currentColor" viewBox="0 0 20 20">
                                        <path
                                            fill-rule="evenodd"
                                            d="M3 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm0 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm0 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1z"
                                            clip-rule="evenodd"
                                        />
                                    </svg>
                                </div>
                            </div>
                            <div class="ml-5 flex-1">
                                <p class="text-sm font-medium text-gray-500">Categories</p>
                                <p class="text-lg font-semibold text-gray-900">{{ utilization.categories_count }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-md">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div class="flex h-10 w-10 items-center justify-center rounded-full bg-yellow-500">
                                    <svg class="h-5 w-5 text-white" fill="currentColor" viewBox="0 0 20 20">
                                        <path
                                            fill-rule="evenodd"
                                            d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z"
                                            clip-rule="evenodd"
                                        />
                                    </svg>
                                </div>
                            </div>
                            <div class="ml-5 flex-1">
                                <p class="text-sm font-medium text-gray-500">Budget Year</p>
                                <p class="text-lg font-semibold text-gray-900">{{ budget.budget_year }}</p>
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
import { Head, Link } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';

const props = defineProps({
    budget: Object,
    utilization: Object,
    spending_trends: Array,
    category_utilization: Array,
});

const spendingChart = ref(null);

const searchQuery = ref('');
const selectedLevel = ref('');

const filteredCategories = computed(() => {
    return props.category_utilization.filter((cat) => {
        const matchesSearch = cat.category.toLowerCase().includes(searchQuery.value.toLowerCase());

        let matchesLevel = true;

        const p = cat.utilization_percentage;

        if (selectedLevel.value === 'low') matchesLevel = p <= 50;
        if (selectedLevel.value === 'mid') matchesLevel = p > 50 && p <= 75;
        if (selectedLevel.value === 'high') matchesLevel = p > 75 && p <= 90;
        if (selectedLevel.value === 'full') matchesLevel = p > 90 && p <= 100;
        if (selectedLevel.value === 'over') matchesLevel = p > 100;

        return matchesSearch && matchesLevel;
    });
});

const formatCurrency = (amount) => {
    return new Intl.NumberFormat('en-KE', {
        style: 'currency',
        currency: 'KES',
    }).format(amount || 0);
};

const getUtilizationColorClass = (percentage) => {
    if (percentage <= 50) return 'bg-green-500';
    if (percentage <= 75) return 'bg-yellow-500';
    if (percentage <= 90) return 'bg-orange-500';
    if (percentage <= 100) return 'bg-red-500';
    return 'bg-red-700';
};

const getUtilizationTextColorClass = (percentage) => {
    if (percentage <= 50) return 'text-green-600';
    if (percentage <= 75) return 'text-yellow-600';
    if (percentage <= 90) return 'text-orange-600';
    if (percentage <= 100) return 'text-red-600';
    return 'text-red-700';
};

const getUtilizationStatus = (percentage) => {
    if (percentage <= 50) return 'On Track';
    if (percentage <= 75) return 'Good Progress';
    if (percentage <= 90) return 'High Utilization';
    if (percentage <= 100) return 'Fully Utilized';
    return 'Over Budget';
};

onMounted(() => {
    if (props.spending_trends && props.spending_trends.length > 0 && spendingChart.value) {
        initializeSpendingChart();
    }
});

const initializeSpendingChart = async () => {
    try {
        // Load Chart.js from CDN if not already loaded
        if (typeof Chart === 'undefined') {
            await loadChartJS();
        }

        const ctx = spendingChart.value.getContext('2d');

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: props.spending_trends.map((trend) => trend.month),
                datasets: [
                    {
                        label: 'Monthly Spending (KES)',
                        data: props.spending_trends.map((trend) => trend.total_spent),
                        borderColor: 'rgb(30, 41, 59)',
                        backgroundColor: 'rgba(30, 41, 59, 0.1)',
                        tension: 0.4,
                        fill: true,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function (value) {
                                return 'KES ' + value.toLocaleString();
                            },
                        },
                    },
                },
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                    },
                    tooltip: {
                        callbacks: {
                            label: function (context) {
                                return 'KES ' + context.parsed.y.toLocaleString();
                            },
                        },
                    },
                },
            },
        });
    } catch (error) {
        console.error('Error loading Chart.js:', error);
    }
};

const loadChartJS = () => {
    return new Promise((resolve, reject) => {
        if (typeof Chart !== 'undefined') {
            resolve();
            return;
        }

        const script = document.createElement('script');
        script.src = 'https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js';
        script.onload = () => resolve();
        script.onerror = () => reject(new Error('Failed to load Chart.js'));
        document.head.appendChild(script);
    });
};
</script>
