
<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import {
    ArrowDownLeft,
    ArrowUpRight,
    BadgeDollarSign,
    Bell,
    CalendarDays,
    CheckCircle2,
    Clock3,
    Eye,
    EyeOff,
    Landmark,
    Receipt,
    TrendingUp,
    Wallet,
    X,
} from 'lucide-vue-next';
import { computed, onUnmounted, ref, watch } from 'vue';

interface Member {
    id: number;
    first_name: string;
    last_name: string;
}

interface Stats {
    accounts: {
        share_deposits_balance: number;
        share_capital_balance: number;
    };
    loans: {
        active_loans: number;
        total_outstanding: number;
        next_payment_due: string | null;
    };
}

interface Account {
    id: number;
    account_type: 'share_deposits' | 'share_capital';
    balance: number;
}

interface RecentTransaction {
    id: number;
    transaction_type: string;
    amount: number;
    created_at: string;
    account?: Account;
}

interface LoanProduct {
    id: number;
    name: string;
}

interface Loan {
    id: number;
    status: string;
    outstanding_balance: number;
    disbursed_amount?: number;
    first_repayment_date?: string | null;
    loanProduct?: LoanProduct;
}

interface NotificationItem {
    id: number;
    message: string;
    created_at: string;
    metadata?: Record<string, any>;
    data?: Record<string, any>;
    type?: string;
}

const props = defineProps<{
    member: Member;
    stats: Stats;
    accounts: Account[];
    recentTransactions: RecentTransaction[];
    activeLoans: Loan[];
    notifications: NotificationItem[];
}>();

const page = usePage();

const notificationCounts = computed(() => {
    return page.props.notificationCounts ?? {
        unread_notifications: 0,
        pending_transactions: 0,
        pending_vouchers: 0,
    };
});

const notificationCount = computed(() =>
    Number(notificationCounts.value.unread_notifications || 0) +
    Number(notificationCounts.value.pending_transactions || 0) +
    Number(notificationCounts.value.pending_vouchers || 0)
);

const flash = computed(() => page.props.flash || {});

const showFlash = ref(false);
const flashType = ref<'success' | 'error'>('success');
const flashMessage = ref('');
let flashTimeout: ReturnType<typeof setTimeout> | undefined;

const clearFlashTimeout = () => {
    if (flashTimeout) clearTimeout(flashTimeout);
};

watch(
    () => [flash.value?.success, flash.value?.error],
    ([success, error]) => {
        const message = success || error;

        if (!message) return;

        clearFlashTimeout();
        flashType.value = success ? 'success' : 'error';
        flashMessage.value = String(message);
        showFlash.value = true;

        flashTimeout = setTimeout(() => {
            showFlash.value = false;
        }, 5000);
    },
    { immediate: true },
);

onUnmounted(clearFlashTimeout);

const fmtMoney = (value: number | string | null | undefined) =>
    new Intl.NumberFormat('en-KE', {
        style: 'currency',
        currency: 'KES',
        maximumFractionDigits: 0,
    }).format(Number(value) || 0);

const fmtDate = (date?: string | null) =>
    date ? new Date(date).toLocaleDateString('en-KE', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    }) : '—';

const fullName = computed(() =>
    `${props.member.first_name} ${props.member.last_name}`
);

const totalBalance = computed(() =>
    Number(props.stats?.accounts?.share_deposits_balance || 0)
);

const showBalances = ref(true);
const showNotifications = ref(false);

const toggleBalances = () => {
    showBalances.value = !showBalances.value;
};

const toggleNotifications = () => {
    showNotifications.value = !showNotifications.value;
};

const recentTx = computed(() =>
    props.recentTransactions.slice(0, 5)
);

const statsCards = computed(() => [
    {
        title: 'Share Deposits',
        value: fmtMoney(props.stats?.accounts?.share_deposits_balance),
        icon: Wallet,
        iconStyle: 'bg-blue-50 text-blue-700 dark:bg-blue-500/10 dark:text-blue-300',
        description: 'Your member deposits',
    },
    {
        title: 'Share Capital',
        value: fmtMoney(props.stats?.accounts?.share_capital_balance),
        icon: BadgeDollarSign,
        iconStyle: 'bg-orange-50 text-orange-600 dark:bg-orange-500/10 dark:text-orange-300',
        description: 'Your share capital',
    },
    {
        title: 'Active Loans',
        value: String(props.stats?.loans?.active_loans || 0),
        icon: TrendingUp,
        iconStyle: 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300',
        description: 'Current loan facilities',
        isCount: true,
    },
]);

const creditTypes = [
    'deposit',
    'loan_disbursement',
    'dividend_payment',
    'interest_payment',
    'share_capital_contribution',
];

const openNotification = (notification: NotificationItem) => {
    const data = notification.metadata || notification.data || {};

    axios.post(`/notifications/${notification.id}/read`).catch(() => {});

    showNotifications.value = false;

    if (notification.type === 'guarantor_request' && data.loan_id) {
        router.visit(`/guarantor-requests/${data.loan_id}`);
        return;
    }

    if (data.loan_id) {
        router.visit(`/guarantor-requests/${data.loan_id}`);
    }
};
</script>

<template>
    <AppLayout
        :breadcrumbs="[
            { title: 'Dashboard', href: '/dashboard' },
        ]"
    >
        <Head title="Dashboard" />

        <div class="min-h-screen overflow-x-hidden bg-slate-50 px-4 py-5 sm:px-6 sm:py-7 lg:px-8 dark:bg-slate-950">
            <div class="mx-auto w-full max-w-7xl space-y-8">

                <!-- Flash notification -->
                <Transition
                    enter-active-class="transition duration-300 ease-out"
                    enter-from-class="-translate-y-2 opacity-0"
                    enter-to-class="translate-y-0 opacity-100"
                    leave-active-class="transition duration-200 ease-in"
                    leave-from-class="translate-y-0 opacity-100"
                    leave-to-class="-translate-y-2 opacity-0"
                >
                    <div
                        v-if="showFlash"
                        class="flex items-start justify-between gap-3 rounded-2xl border p-4 shadow-sm"
                        :class="flashType === 'success'
                            ? 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300'
                            : 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-300'"
                    >
                        <div class="flex items-center gap-3">
                            <CheckCircle2 v-if="flashType === 'success'" class="h-5 w-5 shrink-0" />
                            <X v-else class="h-5 w-5 shrink-0" />
                            <p class="text-sm font-medium">{{ flashMessage }}</p>
                        </div>

                        <button @click="showFlash = false" class="shrink-0 rounded-lg p-1 hover:bg-black/5">
                            <X class="h-4 w-4" />
                        </button>
                    </div>
                </Transition>

                <!-- Welcome header -->
                <section class="relative isolate overflow-hidden rounded-3xl bg-[#0A2342] p-5 shadow-xl shadow-slate-900/10 sm:p-8 lg:p-9">
                    <div class="absolute -right-20 -top-24 -z-10 h-72 w-72 rounded-full bg-blue-400/15 blur-3xl"></div>
                    <div class="absolute -bottom-32 right-1/3 -z-10 h-64 w-64 rounded-full bg-orange-500/10 blur-3xl"></div>

                    <div class="flex flex-col gap-7 lg:flex-row lg:items-center lg:justify-between">
                        <div class="min-w-0">
                            <div class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1.5">
                                <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
                                <span class="text-[11px] font-semibold tracking-[0.16em] text-white/90 uppercase">
                                    SEPU SACCO
                                </span>
                            </div>

                            <h1 class="mt-5 text-2xl font-bold tracking-tight text-white sm:text-3xl">
                                Welcome back,
                                <span class="text-orange-400">{{ fullName }}</span>
                            </h1>

                            <p class="mt-2 max-w-lg text-sm leading-6 text-blue-100/75 sm:text-base">
                                Your financial overview, accounts and loan activities — all in one place.
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-3">
                            <!-- Balance display -->
                            <div class="min-w-0 flex-1 rounded-2xl border border-white/15 bg-white/10 px-4 py-3 backdrop-blur sm:min-w-[210px] sm:flex-none">
                                <p class="text-[11px] font-medium tracking-wider text-blue-100/70 uppercase">
                                    Share Deposits Balance
                                </p>

                                <div class="mt-2 flex items-center gap-2">
                                    <h2 class="text-xl font-bold tracking-tight text-white sm:text-2xl">
                                        {{ showBalances ? fmtMoney(totalBalance) : '••••••••' }}
                                    </h2>
                                    <span class="hidden items-center gap-1 text-xs font-medium text-emerald-300 sm:inline-flex">
                                        <ArrowUpRight class="h-4 w-4" />
                                        Active
                                    </span>
                                </div>
                            </div>

                            <!-- Toggle balance -->
                            <button
                                @click="toggleBalances"
                                :aria-label="showBalances ? 'Hide balances' : 'Show balances'"
                                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-white/15 bg-white/10 text-white transition hover:bg-white/20"
                            >
                                <Eye v-if="showBalances" class="h-5 w-5" />
                                <EyeOff v-else class="h-5 w-5" />
                            </button>

                            <!-- Notifications -->
                            <div class="relative">
                                <button
                                    @click="toggleNotifications"
                                    aria-label="Notifications"
                                    :aria-expanded="showNotifications"
                                    class="relative flex h-12 w-12 items-center justify-center rounded-2xl border border-white/15 bg-white/10 text-white transition hover:bg-white/20"
                                >
                                    <Bell class="h-5 w-5" />

                                    <span
                                        v-if="notificationCount > 0"
                                        class="absolute -right-1.5 -top-1.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-orange-500 px-1 text-[10px] font-bold text-white ring-2 ring-[#0A2342]"
                                    >
                                        {{ notificationCount > 99 ? '99+' : notificationCount }}
                                    </span>
                                </button>

                                <!-- Dropdown backdrop -->
                                <div
                                    v-if="showNotifications"
                                    @click="showNotifications = false"
                                    class="fixed inset-0 z-40 bg-slate-950/20 sm:bg-transparent"
                                ></div>

                                <!-- Dropdown -->
                                <div
                                    v-if="showNotifications"
                                    class="fixed left-1/2 top-24 z-50 w-[calc(100vw-2rem)] max-w-md -translate-x-1/2 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl sm:absolute sm:left-auto sm:right-0 sm:top-14 sm:w-96 sm:translate-x-0 dark:border-slate-700 dark:bg-slate-900"
                                >
                                    <div class="flex items-center justify-between border-b border-slate-100 px-4 py-4 dark:border-slate-800">
                                        <div>
                                            <h3 class="font-semibold text-slate-900 dark:text-white">Notifications</h3>
                                            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                                Your latest account updates
                                            </p>
                                        </div>

                                        <button
                                            @click="showNotifications = false"
                                            aria-label="Close notifications"
                                            class="rounded-xl p-2 text-slate-500 transition hover:bg-slate-100 dark:hover:bg-slate-800"
                                        >
                                            <X class="h-4 w-4" />
                                        </button>
                                    </div>

                                    <div v-if="notifications?.length" class="max-h-[65vh] overflow-y-auto">
                                        <button
                                            v-for="notification in notifications"
                                            :key="notification.id"
                                            @click="openNotification(notification)"
                                            class="flex w-full gap-3 border-b border-slate-100 p-4 text-left transition last:border-0 hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-800/60"
                                        >
                                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-orange-50 text-orange-600 dark:bg-orange-500/10 dark:text-orange-300">
                                                <Bell class="h-4 w-4" />
                                            </span>

                                            <span class="min-w-0 flex-1">
                                                <span class="block text-sm leading-5 text-slate-700 dark:text-slate-200">
                                                    {{ notification.message }}
                                                </span>
                                                <span class="mt-1.5 flex items-center gap-1 text-xs text-slate-400">
                                                    <Clock3 class="h-3 w-3" />
                                                    {{ fmtDate(notification.created_at) }}
                                                </span>
                                            </span>
                                        </button>
                                    </div>

                                    <div v-else class="px-6 py-10 text-center">
                                        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800">
                                            <Bell class="h-5 w-5" />
                                        </span>
                                        <p class="mt-3 text-sm font-semibold text-slate-700 dark:text-slate-200">
                                            You're all caught up
                                        </p>
                                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                            No new notifications at the moment.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Financial overview -->
                <section>
                    <div class="mb-4 flex flex-wrap items-end justify-between gap-2">
                        <div>
                            <p class="text-xs font-semibold tracking-[0.16em] text-orange-600 uppercase dark:text-orange-400">
                                Account summary
                            </p>
                            <h2 class="mt-1 text-xl font-bold tracking-tight text-slate-900 dark:text-white">
                                Financial Overview
                            </h2>
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Your account at a glance
                        </p>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        <Card
                            v-for="stat in statsCards"
                            :key="stat.title"
                            class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-lg dark:border-slate-800 dark:bg-slate-900"
                        >
                            <CardContent class="p-5 sm:p-6">
                                <div class="flex items-start justify-between gap-4">
                                    <div class="min-w-0">
                                        <p class="text-sm font-medium text-slate-500 dark:text-slate-400">
                                            {{ stat.title }}
                                        </p>

                                        <h3 class="mt-3 text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
                                            {{ stat.isCount ? stat.value : (showBalances ? stat.value : '••••••••') }}
                                        </h3>

                                        <p class="mt-2 text-xs text-slate-400 dark:text-slate-500">
                                            {{ stat.description }}
                                        </p>
                                    </div>

                                    <div
                                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl"
                                        :class="stat.iconStyle"
                                    >
                                        <component :is="stat.icon" class="h-5 w-5" />
                                    </div>
                                </div>
                            </CardContent>
                        </Card>
                    </div>
                </section>

                <!-- Main content -->
                <section>
                    <div class="mb-5">
                        <p class="text-xs font-semibold tracking-[0.16em] text-orange-600 uppercase dark:text-orange-400">
                            Account activity
                        </p>
                        <h2 class="mt-1 text-xl font-bold tracking-tight text-slate-900 dark:text-white">
                            Your SACCO Activities
                        </h2>
                    </div>

                    <Tabs default-value="loans" class="w-full">
                        <div class="overflow-x-auto pb-1">
                            <TabsList class="inline-flex h-auto min-w-max rounded-xl border border-slate-200 bg-white p-1 dark:border-slate-800 dark:bg-slate-900">
                                <TabsTrigger
                                    value="loans"
                                    class="rounded-lg px-5 py-2.5 text-sm data-[state=active]:bg-[#0A2342] data-[state=active]:text-white dark:data-[state=active]:bg-blue-700"
                                >
                                    <Landmark class="mr-2 h-4 w-4" />
                                    Loans
                                    <span class="ml-2 rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                        {{ activeLoans?.length || 0 }}
                                    </span>
                                </TabsTrigger>

                                <TabsTrigger
                                    value="transactions"
                                    class="rounded-lg px-5 py-2.5 text-sm data-[state=active]:bg-[#0A2342] data-[state=active]:text-white dark:data-[state=active]:bg-blue-700"
                                >
                                    <Receipt class="mr-2 h-4 w-4" />
                                    Transactions
                                </TabsTrigger>
                            </TabsList>
                        </div>

                        <!-- Loans -->
                        <TabsContent value="loans" class="mt-5">
                            <div v-if="activeLoans?.length" class="grid gap-4 lg:grid-cols-2">
                                <Card
                                    v-for="loan in activeLoans"
                                    :key="loan.id"
                                    class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:shadow-lg dark:border-slate-800 dark:bg-slate-900"
                                >
                                    <CardContent class="p-5 sm:p-6">
                                        <div class="flex flex-wrap items-start justify-between gap-3">
                                            <div class="min-w-0">
                                                <div class="flex items-center gap-2">
                                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-[#0A2342] dark:bg-blue-500/10 dark:text-blue-300">
                                                        <Landmark class="h-4 w-4" />
                                                    </span>
                                                    <h3 class="font-semibold text-slate-900 dark:text-white">
                                                        {{ loan.loanProduct?.name || 'Loan Facility' }}
                                                    </h3>
                                                </div>

                                                <p class="mt-2 text-xs font-medium capitalize text-slate-500 dark:text-slate-400">
                                                    {{ loan.status.replaceAll('_', ' ') }}
                                                </p>
                                            </div>

                                            <Badge class="rounded-lg border-0 bg-orange-50 px-3 py-1.5 font-semibold text-orange-700 dark:bg-orange-500/10 dark:text-orange-300">
                                                {{ fmtMoney(loan.outstanding_balance || 0) }}
                                            </Badge>
                                        </div>

                                        <div class="my-5 grid grid-cols-2 gap-3 rounded-xl bg-slate-50 p-4 dark:bg-slate-800/60">
                                            <div>
                                                <div class="flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400">
                                                    <CalendarDays class="h-3.5 w-3.5" />
                                                    Next Payment
                                                </div>
                                                <p class="mt-2 text-sm font-semibold text-slate-800 dark:text-slate-100">
                                                    {{ fmtDate(loan.first_repayment_date) }}
                                                </p>
                                            </div>

                                            <div>
                                                <div class="flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400">
                                                    <Wallet class="h-3.5 w-3.5" />
                                                    Disbursed
                                                </div>
                                                <p class="mt-2 text-sm font-semibold text-slate-800 dark:text-slate-100">
                                                    {{ fmtMoney(loan.disbursed_amount || 0) }}
                                                </p>
                                            </div>
                                        </div>

                                        <div class="flex flex-wrap gap-2">
                                            <Button as-child class="rounded-xl bg-[#0A2342] px-5 hover:bg-[#12365f]">
                                                <Link :href="route('loans.show', loan.id)">
                                                    View Details
                                                    <ArrowUpRight class="ml-2 h-4 w-4" />
                                                </Link>
                                            </Button>

                                            <Button as-child variant="outline" class="rounded-xl border-slate-200 px-5 dark:border-slate-700">
                                                <Link :href="route('loans.repayments', loan.id)">
                                                    <Receipt class="mr-2 h-4 w-4" />
                                                    Repay
                                                </Link>
                                            </Button>
                                        </div>
                                    </CardContent>
                                </Card>
                            </div>

                            <!-- Empty loans -->
                            <div
                                v-else
                                class="rounded-2xl border border-dashed border-slate-300 bg-white px-5 py-12 text-center dark:border-slate-700 dark:bg-slate-900"
                            >
                                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-blue-50 text-[#0A2342] dark:bg-blue-500/10 dark:text-blue-300">
                                    <Landmark class="h-6 w-6" />
                                </span>

                                <h3 class="mt-4 text-lg font-bold text-slate-900 dark:text-white">
                                    No Active Loans
                                </h3>

                                <p class="mx-auto mt-2 max-w-sm text-sm leading-6 text-slate-500 dark:text-slate-400">
                                    You currently don't have any active loan facilities. When you apply and receive a loan, it will appear here.
                                </p>

                                <Button as-child class="mt-5 rounded-xl bg-[#0A2342] hover:bg-[#12365f]">
                                    <Link :href="route('my-loans')">
                                        Explore Loan Options
                                        <ArrowUpRight class="ml-2 h-4 w-4" />
                                    </Link>
                                </Button>
                            </div>
                        </TabsContent>

                        <!-- Transactions -->
                        <TabsContent value="transactions" class="mt-5">
                            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-4 sm:px-6 dark:border-slate-800">
                                    <div>
                                        <h3 class="font-semibold text-slate-900 dark:text-white">
                                            Recent Transactions
                                        </h3>
                                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                            Your latest account activity
                                        </p>
                                    </div>

                                    <Button as-child variant="outline" size="sm" class="rounded-xl border-slate-200 dark:border-slate-700">
                                        <Link :href="route('members.transactions', member.id)">
                                            View All
                                            <ArrowUpRight class="ml-2 h-4 w-4" />
                                        </Link>
                                    </Button>
                                </div>

                                <div class="overflow-x-auto">
                                    <table class="w-full min-w-[650px] text-sm">
                                        <thead class="bg-slate-50 dark:bg-slate-800/70">
                                            <tr class="text-xs font-semibold tracking-wide text-slate-500 uppercase dark:text-slate-400">
                                                <th class="px-5 py-4 text-left">Date</th>
                                                <th class="px-5 py-4 text-left">Transaction</th>
                                                <th class="px-5 py-4 text-left">Account</th>
                                                <th class="px-5 py-4 text-right">Amount</th>
                                                <th class="px-5 py-4 text-right">Type</th>
                                            </tr>
                                        </thead>

                                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                            <tr
                                                v-for="transaction in recentTx"
                                                :key="transaction.id"
                                                class="transition hover:bg-slate-50/80 dark:hover:bg-slate-800/40"
                                            >
                                                <td class="whitespace-nowrap px-5 py-4 text-slate-500 dark:text-slate-400">
                                                    {{ fmtDate(transaction.created_at) }}
                                                </td>

                                                <td class="px-5 py-4 font-medium capitalize text-slate-800 dark:text-slate-200">
                                                    {{ transaction.transaction_type.replaceAll('_', ' ') }}
                                                </td>

                                                <td class="px-5 py-4 text-slate-500 dark:text-slate-400">
                                                    {{ transaction.account?.account_type?.replaceAll('_', ' ') || '—' }}
                                                </td>

                                                <td class="whitespace-nowrap px-5 py-4 text-right font-semibold text-slate-900 dark:text-white">
                                                    {{ fmtMoney(transaction.amount) }}
                                                </td>

                                                <td class="px-5 py-4 text-right">
                                                    <Badge
                                                        v-if="creditTypes.includes(transaction.transaction_type)"
                                                        class="border-0 bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300"
                                                    >
                                                        <ArrowDownLeft class="mr-1 h-3 w-3" />
                                                        Credit
                                                    </Badge>

                                                    <Badge
                                                        v-else
                                                        class="border-0 bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-300"
                                                    >
                                                        <ArrowUpRight class="mr-1 h-3 w-3" />
                                                        Debit
                                                    </Badge>
                                                </td>
                                            </tr>

                                            <tr v-if="!recentTx.length">
                                                <td colspan="5" class="px-5 py-12 text-center">
                                                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-slate-100 text-slate-400 dark:bg-slate-800">
                                                        <Receipt class="h-5 w-5" />
                                                    </span>
                                                    <p class="mt-3 text-sm font-medium text-slate-600 dark:text-slate-300">
                                                        No transactions found
                                                    </p>
                                                    <p class="mt-1 text-xs text-slate-400">
                                                        Your recent transactions will appear here.
                                                    </p>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </TabsContent>
                    </Tabs>
                </section>
            </div>
        </div>
    </AppLayout>
</template>
