
<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    AlertCircle,
    ArrowRight,
    Building2,
    CheckCircle2,
    Clock,
    Copy,
    CreditCard,
    Landmark,
    Loader2,
    LogOut,
    ShieldCheck,
    Smartphone,
    Wallet,
    X,
    Check,
    Info,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import { route } from 'ziggy-js';

const page = usePage();

const selectedPaymentMethod = ref('');
const loading = ref(false);
const finishLoading = ref(false);
const waitingForActivation = ref(false);

const showSuccess = ref(false);
const showError = ref(false);

const flash = computed(() => page.props.flash || {});

const paymentItems = [
    {
        title: 'Registration Fee',
        description: 'One-time membership registration',
        amount: 2500,
        icon: CreditCard,
    },
    {
        title: 'Share Capital',
        description: 'Minimum required share capital',
        amount: 5000,
        icon: ShieldCheck,
    },
    {
        title: 'Share Deposits',
        description: 'Minimum initial share deposits',
        amount: 5000,
        icon: Wallet,
    },
];

const totalAmount = computed(() =>
    paymentItems.reduce((total, item) => total + item.amount, 0)
);

const formatCurrency = (amount: number) =>
    new Intl.NumberFormat('en-KE').format(amount);

watch(
    () => flash.value,
    (val) => {
        showError.value = false;
        showSuccess.value = false;

        if (val?.error) {
            showError.value = true;
            setTimeout(() => (showError.value = false), 5000);
        }

        if (val?.success) {
            showSuccess.value = true;

            if (val?.activated === false) {
                waitingForActivation.value = true;
            } else if (val?.activated === true) {
                waitingForActivation.value = false;
            }

            setTimeout(() => (showSuccess.value = false), 5000);
        }
    },
    { immediate: true }
);

function confirmPayment() {
    if (loading.value) return;

    loading.value = true;

    router.post(
        route('members.confirm-payment'),
        {},
        {
            preserveState: true,
            preserveScroll: true,

            onSuccess: (response) => {
                const flashProps = response.props.flash || {};

                if (flashProps.success) showSuccess.value = true;
                if (flashProps.error) showError.value = true;

                if (flashProps.success?.includes('Click Finish')) {
                    waitingForActivation.value = true;
                }

                if (flashProps.activated === false) {
                    waitingForActivation.value = true;
                }

                if (flashProps.activated === true) {
                    waitingForActivation.value = false;
                }
            },

            onFinish: () => {
                loading.value = false;
            },
        }
    );
}

function finish() {
    if (finishLoading.value) return;

    finishLoading.value = true;

    router.post(
        route('members.check-activation'),
        {},
        {
            preserveState: true,
            preserveScroll: true,

            onSuccess: (response) => {
                const flashProps = response.props.flash || {};

                if (flashProps.success) showSuccess.value = true;
                if (flashProps.error) showError.value = true;

                if (flashProps.activated === true) {
                    waitingForActivation.value = false;
                } else {
                    waitingForActivation.value = true;
                }
            },

            onFinish: () => {
                finishLoading.value = false;
            },
        }
    );
}
</script>

<template>
    <Head title="Complete Membership Payment" />

    <AppLayout>
        <main class="min-h-screen bg-slate-50 px-3 py-8 dark:bg-slate-950 sm:px-6 lg:px-8">

            <div class="mx-auto max-w-5xl space-y-7">

                <!-- PAGE HEADER -->
                <div class="text-center">
                    <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-orange-50 text-orange-600 dark:bg-orange-500/10 dark:text-orange-400">
                        <CreditCard class="h-8 w-8" />
                    </div>

                    <div class="mb-3 inline-flex items-center gap-2 rounded-full border border-orange-200 bg-orange-50 px-3 py-1 text-xs font-semibold text-orange-700 dark:border-orange-500/20 dark:bg-orange-500/10 dark:text-orange-400">
                        <Clock class="h-3.5 w-3.5" />
                        MEMBERSHIP PAYMENT REQUIRED
                    </div>

                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-3xl">
                        Complete Your Membership
                    </h1>

                    <p class="mx-auto mt-3 max-w-xl text-sm leading-relaxed text-slate-500 dark:text-slate-400 sm:text-base">
                        Your membership application has been approved. Complete the minimum payments below to proceed with account activation.
                    </p>
                </div>

                <!-- FLASH NOTIFICATIONS -->
                <Transition
                    enter-active-class="transition duration-300"
                    enter-from-class="opacity-0 -translate-y-2"
                    enter-to-class="opacity-100 translate-y-0"
                    leave-active-class="transition duration-200"
                    leave-to-class="opacity-0"
                >
                    <div
                        v-if="showError && flash.error"
                        class="flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-rose-800 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300"
                    >
                        <AlertCircle class="mt-0.5 h-5 w-5 shrink-0" />

                        <p class="flex-1 text-sm font-medium">
                            {{ flash.error }}
                        </p>

                        <button @click="showError = false">
                            <X class="h-4 w-4" />
                        </button>
                    </div>
                </Transition>

                <Transition
                    enter-active-class="transition duration-300"
                    enter-from-class="opacity-0 -translate-y-2"
                    enter-to-class="opacity-100 translate-y-0"
                    leave-active-class="transition duration-200"
                    leave-to-class="opacity-0"
                >
                    <div
                        v-if="showSuccess && flash.success"
                        class="flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-800 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300"
                    >
                        <CheckCircle2 class="mt-0.5 h-5 w-5 shrink-0" />

                        <p class="flex-1 text-sm font-medium">
                            {{ flash.success }}
                        </p>

                        <button @click="showSuccess = false">
                            <X class="h-4 w-4" />
                        </button>
                    </div>
                </Transition>

                <!-- MAIN CONTENT -->
                <div class="grid items-start gap-6 lg:grid-cols-[1fr_340px]">

                    <!-- LEFT COLUMN -->
                    <div class="space-y-6">

                        <!-- PAYMENT REQUIREMENTS -->
                        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">

                            <div class="border-b border-slate-100 px-5 py-5 dark:border-slate-800 sm:px-6">
                                <h2 class="text-lg font-bold text-slate-900 dark:text-white">
                                    Membership Payment Breakdown
                                </h2>

                                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                                    Minimum amounts required for membership.
                                </p>
                            </div>

                            <div class="divide-y divide-slate-100 dark:divide-slate-800">
                                <div
                                    v-for="(item, index) in paymentItems"
                                    :key="item.title"
                                    class="flex items-center gap-4 px-5 py-5 transition hover:bg-slate-50/70 dark:hover:bg-slate-800/40 sm:px-6"
                                >
                                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-[#0A2342] dark:bg-slate-800 dark:text-blue-300">
                                        <component :is="item.icon" class="h-5 w-5" />
                                    </div>

                                    <div class="min-w-0 flex-1">
                                        <p class="font-semibold text-slate-900 dark:text-white">
                                            {{ item.title }}
                                        </p>

                                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                            {{ item.description }}
                                        </p>
                                    </div>

                                    <div class="shrink-0 text-right">
                                        <p class="font-bold text-slate-900 dark:text-white">
                                            KES {{ formatCurrency(item.amount) }}
                                        </p>

                                        <span class="text-xs text-slate-400">
                                            Minimum
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- TOTAL -->
                            <div class="flex items-center justify-between gap-3 bg-slate-50 px-5 py-5 dark:bg-slate-800/60 sm:px-6">
                                <div>
                                    <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">
                                        Total Minimum Payment
                                    </p>
                                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                        Registration + Capital + Deposits
                                    </p>
                                </div>

                                <p class="text-xl font-extrabold text-[#0A2342] dark:text-white sm:text-2xl">
                                    KES {{ formatCurrency(totalAmount) }}
                                </p>
                            </div>
                        </section>

                        <!-- PAYMENT METHOD -->
                        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-6">

                            <div class="mb-5">
                                <h2 class="text-lg font-bold text-slate-900 dark:text-white">
                                    Choose Payment Method
                                </h2>

                                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                                    Select how you would like to make your payment.
                                </p>
                            </div>

                            <div class="grid gap-3 sm:grid-cols-2">

                                <!-- MPESA OPTION -->
                                <button
                                    type="button"
                                    @click="selectedPaymentMethod = 'mpesa'"
                                    class="relative flex items-center gap-3 rounded-xl border p-4 text-left transition-all"
                                    :class="selectedPaymentMethod === 'mpesa'
                                        ? 'border-orange-500 bg-orange-50 ring-2 ring-orange-500/10 dark:border-orange-500 dark:bg-orange-500/10'
                                        : 'border-slate-200 hover:border-orange-300 dark:border-slate-700 dark:hover:border-orange-500'"
                                >
                                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                                        <Smartphone class="h-6 w-6" />
                                    </div>

                                    <div class="flex-1">
                                        <p class="font-bold text-slate-900 dark:text-white">M-Pesa</p>
                                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Paybill payment</p>
                                    </div>

                                    <CheckCircle2
                                        v-if="selectedPaymentMethod === 'mpesa'"
                                        class="h-5 w-5 text-orange-500"
                                    />
                                </button>

                                <!-- BANK OPTION -->
                                <button
                                    type="button"
                                    @click="selectedPaymentMethod = 'bank'"
                                    class="relative flex items-center gap-3 rounded-xl border p-4 text-left transition-all"
                                    :class="selectedPaymentMethod === 'bank'
                                        ? 'border-orange-500 bg-orange-50 ring-2 ring-orange-500/10 dark:border-orange-500 dark:bg-orange-500/10'
                                        : 'border-slate-200 hover:border-orange-300 dark:border-slate-700 dark:hover:border-orange-500'"
                                >
                                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-50 text-blue-700 dark:bg-blue-500/10 dark:text-blue-400">
                                        <Landmark class="h-6 w-6" />
                                    </div>

                                    <div class="flex-1">
                                        <p class="font-bold text-slate-900 dark:text-white">Bank Deposit</p>
                                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Co-operative Bank</p>
                                    </div>

                                    <CheckCircle2
                                        v-if="selectedPaymentMethod === 'bank'"
                                        class="h-5 w-5 text-orange-500"
                                    />
                                </button>
                            </div>

                            <!-- MPESA DETAILS -->
                            <Transition
                                enter-active-class="transition duration-300"
                                enter-from-class="opacity-0 translate-y-2"
                                enter-to-class="opacity-100 translate-y-0"
                            >
                                <div
                                    v-if="selectedPaymentMethod === 'mpesa'"
                                    class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50/70 p-5 dark:border-emerald-500/20 dark:bg-emerald-500/5"
                                >
                                    <div class="mb-4 flex items-center gap-3">
                                        <div class="rounded-lg bg-emerald-100 p-2 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">
                                            <Smartphone class="h-5 w-5" />
                                        </div>

                                        <div>
                                            <h3 class="font-bold text-emerald-950 dark:text-emerald-300">
                                                M-Pesa Paybill Instructions
                                            </h3>
                                            <p class="text-xs text-emerald-800/70 dark:text-emerald-400/70">
                                                Use the following payment details.
                                            </p>
                                        </div>
                                    </div>

                                    <div class="space-y-3">
                                        <div class="flex items-center justify-between gap-3 rounded-lg bg-white p-3 dark:bg-slate-900">
                                            <div>
                                                <p class="text-xs text-slate-500">Paybill Number</p>
                                                <p class="mt-1 font-bold tracking-wide text-slate-900 dark:text-white">400200</p>
                                            </div>
                                            <button @click="() => navigator.clipboard?.writeText('400200')" class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-emerald-600 dark:hover:bg-slate-800" title="Copy Paybill">
                                                <Copy class="h-4 w-4" />
                                            </button>
                                        </div>

                                        <div class="rounded-lg bg-white p-3 dark:bg-slate-900">
                                            <p class="text-xs text-slate-500">Account Number</p>
                                            <p class="mt-1 font-bold tracking-wide text-slate-900 dark:text-white">01***********00</p>
                                        </div>
                                    </div>
                                </div>
                            </Transition>

                            <!-- BANK DETAILS -->
                            <Transition
                                enter-active-class="transition duration-300"
                                enter-from-class="opacity-0 translate-y-2"
                                enter-to-class="opacity-100 translate-y-0"
                            >
                                <div
                                    v-if="selectedPaymentMethod === 'bank'"
                                    class="mt-5 rounded-xl border border-blue-200 bg-blue-50/70 p-5 dark:border-blue-500/20 dark:bg-blue-500/5"
                                >
                                    <div class="mb-4 flex items-center gap-3">
                                        <div class="rounded-lg bg-blue-100 p-2 text-blue-700 dark:bg-blue-500/10 dark:text-blue-400">
                                            <Building2 class="h-5 w-5" />
                                        </div>

                                        <div>
                                            <h3 class="font-bold text-blue-950 dark:text-blue-300">
                                                Bank Deposit Instructions
                                            </h3>
                                            <p class="text-xs text-blue-800/70 dark:text-blue-400/70">
                                                Deposit to the SACCO bank account.
                                            </p>
                                        </div>
                                    </div>

                                    <div class="space-y-3">
                                        <div class="rounded-lg bg-white p-3 dark:bg-slate-900">
                                            <p class="text-xs text-slate-500">Bank Name</p>
                                            <p class="mt-1 font-bold text-slate-900 dark:text-white">Co-operative Bank</p>
                                        </div>

                                        <div class="rounded-lg bg-white p-3 dark:bg-slate-900">
                                            <p class="text-xs text-slate-500">Account Number</p>
                                            <p class="mt-1 font-bold tracking-wide text-slate-900 dark:text-white">01***********000</p>
                                        </div>
                                    </div>
                                </div>
                            </Transition>

                            <div class="mt-5 flex items-start gap-3 rounded-xl bg-amber-50 p-4 dark:bg-amber-500/10">
                                <Info class="mt-0.5 h-5 w-5 shrink-0 text-amber-600 dark:text-amber-400" />

                                <p class="text-xs leading-relaxed text-amber-800 dark:text-amber-300">
                                    After making your payment, click the
                                    <strong>I've Paid</strong> button below to check your payment status.
                                </p>
                            </div>
                        </section>
                    </div>

                    <!-- RIGHT COLUMN -->
                    <aside class="space-y-5">

                        <!-- ACTIVATION STATUS -->
                        <section class="overflow-hidden rounded-2xl bg-[#0A2342] text-white shadow-xl">

                            <div class="border-b border-white/10 p-5">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <p class="text-xs font-semibold tracking-wider text-blue-200 uppercase">
                                            Account Status
                                        </p>

                                        <h3 class="mt-2 text-xl font-bold">
                                            {{ waitingForActivation ? 'Awaiting Activation' : 'Payment Pending' }}
                                        </h3>
                                    </div>

                                    <div class="rounded-xl bg-white/10 p-3">
                                        <component
                                            :is="waitingForActivation ? Clock : Wallet"
                                            class="h-6 w-6 text-orange-400"
                                        />
                                    </div>
                                </div>
                            </div>

                            <div class="space-y-4 p-5">

                                <div class="flex items-start gap-3">
                                    <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-500/20 text-emerald-300">
                                        <Check class="h-4 w-4" />
                                    </div>

                                    <div>
                                        <p class="text-sm font-semibold">Membership Approved</p>
                                        <p class="mt-1 text-xs text-blue-200/70">Your application has been approved.</p>
                                    </div>
                                </div>

                                <div class="flex items-start gap-3">
                                    <div
                                        class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full"
                                        :class="waitingForActivation
                                            ? 'bg-emerald-500/20 text-emerald-300'
                                            : 'bg-orange-500/20 text-orange-300'"
                                    >
                                        <Check v-if="waitingForActivation" class="h-4 w-4" />
                                        <Clock v-else class="h-4 w-4" />
                                    </div>

                                    <div>
                                        <p class="text-sm font-semibold">Payment Verification</p>
                                        <p class="mt-1 text-xs text-blue-200/70">
                                            {{ waitingForActivation ? 'Payment verified.' : 'Awaiting payment verification.' }}
                                        </p>
                                    </div>
                                </div>

                                <div class="flex items-start gap-3">
                                    <div
                                        class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full"
                                        :class="waitingForActivation
                                            ? 'bg-orange-500/20 text-orange-300'
                                            : 'bg-white/10 text-blue-200/50'"
                                    >
                                        <Clock class="h-4 w-4" />
                                    </div>

                                    <div>
                                        <p class="text-sm font-semibold">Account Activation</p>
                                        <p class="mt-1 text-xs text-blue-200/70">
                                            Awaiting SACCO administrator approval.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <!-- PAYMENT ACTIONS -->
                        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">

                            <h3 class="font-bold text-slate-900 dark:text-white">
                                Payment Confirmation
                            </h3>

                            <p class="mt-2 text-sm leading-relaxed text-slate-500 dark:text-slate-400">
                                {{ waitingForActivation
                                    ? 'Your payment has been verified. Check whether your account has been activated.'
                                    : 'Once you have completed the required payments, confirm below.' }}
                            </p>

                            <button
                                v-if="!waitingForActivation"
                                @click="confirmPayment"
                                :disabled="loading"
                                class="mt-5 flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-orange-500 px-4 text-sm font-bold text-white shadow-lg shadow-orange-500/20 transition hover:bg-orange-600 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <Loader2 v-if="loading" class="h-4 w-4 animate-spin" />
                                <CheckCircle2 v-else class="h-4 w-4" />

                                {{ loading ? 'Checking Payment...' : "I've Paid" }}
                                <ArrowRight v-if="!loading" class="h-4 w-4" />
                            </button>

                            <button
                                v-else
                                @click="finish"
                                :disabled="finishLoading"
                                class="mt-5 flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-[#0A2342] px-4 text-sm font-bold text-white transition hover:bg-[#12365D] disabled:cursor-not-allowed disabled:opacity-60 dark:bg-blue-600 dark:hover:bg-blue-500"
                            >
                                <Loader2 v-if="finishLoading" class="h-4 w-4 animate-spin" />
                                <CheckCircle2 v-else class="h-4 w-4" />

                                {{ finishLoading ? 'Checking Activation...' : 'Check Activation' }}
                                <ArrowRight v-if="!finishLoading" class="h-4 w-4" />
                            </button>

                            <div v-if="waitingForActivation" class="mt-4 rounded-xl border border-blue-100 bg-blue-50 p-3 dark:border-blue-500/20 dark:bg-blue-500/10">
                                <p class="text-xs leading-relaxed text-blue-800 dark:text-blue-300">
                                    <Clock class="mr-1 inline h-3.5 w-3.5" />
                                    Payment verified. Waiting for account activation by SACCO administration.
                                </p>
                            </div>

                            <div class="mt-5 border-t border-slate-100 pt-4 dark:border-slate-800">
                                <Link
                                    :href="route('logout')"
                                    method="post"
                                    as="button"
                                    class="flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                                >
                                    <LogOut class="h-4 w-4" />
                                    Logout
                                </Link>
                            </div>
                        </section>

                        <!-- SUPPORT -->
                        <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                            <div class="flex items-center gap-3">
                                <div class="rounded-xl bg-slate-100 p-2.5 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                    <Info class="h-5 w-5" />
                                </div>

                                <div>
                                    <p class="text-sm font-bold text-slate-900 dark:text-white">
                                        Need Assistance?
                                    </p>
                                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                        Contact SACCO administration for payment support.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </aside>
                </div>

                <!-- FOOTER -->
                <div class="border-t border-slate-200 pt-5 text-center dark:border-slate-800">
                    <p class="text-xs text-slate-400">
                        SEPU SACCO · Secure Membership Registration
                    </p>
                </div>

            </div>
        </main>
    </AppLayout>
</template>
