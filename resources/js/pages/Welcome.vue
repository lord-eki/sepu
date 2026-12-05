
<script setup lang="ts">
import PublicLayout from '@/layouts/PublicLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { onMounted, onUnmounted, ref } from 'vue';
import {
    ArrowRight,
    ShieldCheck,
    Wallet,
    Users,
    TrendingUp,
    Landmark,
    CreditCard,
    ChartNoAxesCombined,
    CheckCircle2,
} from 'lucide-vue-next';

const members = ref(0);
const loans = ref(0);
const years = ref(0);

let timers: ReturnType<typeof setInterval>[] = [];

const animateValue = (
    target: number,
    duration: number,
    callback: (value: number) => void,
) => {
    const startTime = Date.now();

    const timer = setInterval(() => {
        const progress = Math.min((Date.now() - startTime) / duration, 1);
        const eased = 1 - Math.pow(1 - progress, 3);

        callback(Math.floor(target * eased));

        if (progress >= 1) {
            callback(target);
            clearInterval(timer);
        }
    }, 16);

    timers.push(timer);
};

onMounted(() => {
    animateValue(100, 1800, value => members.value = value);
    animateValue(500, 2200, value => loans.value = value);
    animateValue(30, 1600, value => years.value = value);
});

onUnmounted(() => {
    timers.forEach(clearInterval);
});
</script>

<template>
    <PublicLayout>
        <Head title="Welcome to SEPU SACCO" />

        <main class="relative min-h-screen overflow-hidden bg-[#f7f9fc] text-slate-900 dark:bg-[#071525] dark:text-white">

            <!-- Background -->
            <div class="pointer-events-none absolute inset-0 overflow-hidden">
                <div class="absolute -top-40 right-0 h-[500px] w-[500px] rounded-full bg-blue-500/[0.07] blur-[120px]"></div>
                <div class="absolute bottom-0 left-0 h-[450px] w-[450px] rounded-full bg-orange-500/[0.06] blur-[120px]"></div>

                <div class="absolute inset-0 opacity-[0.025] dark:opacity-[0.04]"
                    style="background-image: radial-gradient(#64748b 1px, transparent 1px); background-size: 25px 25px;">
                </div>
            </div>

            <!-- Hero -->
            <section class="relative mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8 lg:py-24">

                <div class="grid items-center gap-14 lg:grid-cols-[1.05fr_0.95fr] lg:gap-16">

                    <!-- LEFT CONTENT -->
                    <div class="relative z-10 order-2 lg:order-1">

                        <!-- Badge -->
                        <div class="inline-flex items-center gap-2 rounded-full border border-blue-200/70 bg-blue-50 px-4 py-2 text-xs font-bold tracking-wide text-[#0A2342] dark:border-blue-400/20 dark:bg-blue-400/10 dark:text-blue-300">
                            <span class="relative flex h-2 w-2">
                                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-500 opacity-60"></span>
                                <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-500"></span>
                            </span>
                            YOUR FINANCIAL GROWTH PARTNER
                        </div>

                        <!-- Heading -->
                        <h1 class="mt-7 max-w-2xl text-[2.7rem] leading-[1.12] font-black tracking-tight sm:text-5xl lg:text-6xl xl:text-[4.4rem]">
                            Together We
                            <span class="block text-[#0A2342] dark:text-blue-400">
                                Save More.
                            </span>
                            <span class="block text-[#F97316]">
                                Achieve More.
                            </span>
                        </h1>

                        <!-- Description -->
                        <p class="mt-7 max-w-xl text-base leading-8 text-slate-600 sm:text-lg dark:text-slate-300">
                            Empowering members through a culture of saving, accessible
                            credit and responsible financial growth. Your journey
                            towards a stronger financial future starts with SEPU SACCO.
                        </p>

                        <!-- Benefits -->
                        <div class="mt-7 flex flex-wrap gap-x-6 gap-y-3">
                            <div class="flex items-center gap-2 text-sm font-medium text-slate-600 dark:text-slate-300">
                                <CheckCircle2 class="h-4 w-4 text-emerald-500" />
                                Secure Savings
                            </div>

                            <div class="flex items-center gap-2 text-sm font-medium text-slate-600 dark:text-slate-300">
                                <CheckCircle2 class="h-4 w-4 text-emerald-500" />
                                Flexible Loans
                            </div>

                            <div class="flex items-center gap-2 text-sm font-medium text-slate-600 dark:text-slate-300">
                                <CheckCircle2 class="h-4 w-4 text-emerald-500" />
                                Member Focused
                            </div>
                        </div>

                        <!-- Buttons -->
                        <div class="mt-9 flex flex-col gap-3 sm:flex-row">

                            <Link
                                :href="route('register')"
                                class="group inline-flex items-center justify-center gap-3 rounded-xl bg-[#0A2342] px-8 py-4 text-sm font-bold text-white shadow-lg shadow-blue-950/15 transition-all duration-300 hover:-translate-y-1 hover:bg-[#12365f] dark:bg-blue-600 dark:hover:bg-blue-500"
                            >
                                Become a Member
                                <ArrowRight class="h-4 w-4 transition-transform group-hover:translate-x-1" />
                            </Link>

                            <Link
                                :href="route('login')"
                                class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-8 py-4 text-sm font-bold text-slate-700 transition-all duration-300 hover:border-[#F97316] hover:text-[#F97316] dark:border-slate-700 dark:bg-slate-900 dark:text-white"
                            >
                                <ShieldCheck class="h-4 w-4" />
                                Member Login
                            </Link>

                        </div>

                        <!-- Stats -->
                        <div class="mt-14 grid grid-cols-3 divide-x divide-slate-200 rounded-2xl border border-slate-200/80 bg-white/80 py-6 shadow-sm backdrop-blur-xl dark:divide-slate-700 dark:border-slate-700 dark:bg-slate-900/70">

                            <div class="px-3 text-center sm:px-5">
                                <Users class="mx-auto mb-2 h-5 w-5 text-blue-600 dark:text-blue-400" />
                                <h3 class="text-2xl font-black tracking-tight sm:text-3xl">{{ members }}+</h3>
                                <p class="mt-1 text-[10px] font-semibold text-slate-500 sm:text-xs dark:text-slate-400">Members</p>
                            </div>

                            <div class="px-3 text-center sm:px-5">
                                <Wallet class="mx-auto mb-2 h-5 w-5 text-[#F97316]" />
                                <h3 class="text-2xl font-black tracking-tight sm:text-3xl">{{ loans }}M+</h3>
                                <p class="mt-1 text-[10px] font-semibold text-slate-500 sm:text-xs dark:text-slate-400">Loans (KES)</p>
                            </div>

                            <div class="px-3 text-center sm:px-5">
                                <TrendingUp class="mx-auto mb-2 h-5 w-5 text-emerald-500" />
                                <h3 class="text-2xl font-black tracking-tight sm:text-3xl">{{ years }}+</h3>
                                <p class="mt-1 text-[10px] font-semibold text-slate-500 sm:text-xs dark:text-slate-400">Years of Trust</p>
                            </div>

                        </div>
                    </div>

                    <!-- RIGHT IMAGE -->
                    <div class="relative order-1 mx-auto w-full max-w-xl lg:order-2">

                        <!-- Decorative background -->
                        <div class="absolute -right-5 -top-5 h-32 w-32 rounded-full border-[18px] border-[#F97316]/10"></div>
                        <div class="absolute -bottom-6 -left-6 h-36 w-36 rounded-full bg-blue-500/10 blur-2xl"></div>

                        <!-- Image card -->
                        <div class="relative overflow-hidden rounded-[2rem] border border-white/70 bg-white p-2 shadow-[0_30px_80px_rgba(10,35,66,0.16)] dark:border-slate-700 dark:bg-slate-900">

                            <div class="relative overflow-hidden rounded-[1.5rem]">
                                <img
                                    src="/sacco.png"
                                    alt="SEPU SACCO financial empowerment"
                                    class="h-[300px] w-full object-cover sm:h-[440px] lg:h-[490px]"
                                />

                                <div class="absolute inset-0 bg-gradient-to-t from-[#071525]/80 via-transparent to-transparent"></div>

                                <!-- Image label -->
                                <div class="absolute bottom-6 left-6 right-6">
                                    <div class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-xs font-semibold text-white backdrop-blur-xl">
                                        <Landmark class="h-4 w-4 text-orange-400" />
                                        SEPU SACCO
                                    </div>

                                    <h2 class="mt-3 max-w-sm text-2xl leading-tight font-bold text-white sm:text-3xl">
                                        Growing Together, Building Tomorrow.
                                    </h2>
                                </div>
                            </div>
                        </div>

                       <!-- Floating card 1 -->
                        <div class="absolute -left-3 top-5 flex items-center gap-3 rounded-2xl border border-white/10 bg-white/5 p-3 shadow-lg backdrop-blur-[2px] sm:-left-8 sm:p-4 dark:border-white/5 dark:bg-slate-900/5">
                            <div class="rounded-xl bg-orange-100/20 p-3 text-[#F97316] dark:bg-orange-500/10">
                                <CreditCard class="h-5 w-5" />
                            </div>
                            <div>
                                <p class="text-[10px] font-medium text-slate-600 dark:text-slate-300">Financial Services</p>
                                <p class="text-sm font-bold text-slate-900 dark:text-white">Made Easier</p>
                            </div>
                        </div>

                        <!-- Floating card 2 -->
                        <div class="absolute -bottom-5 right-3 flex items-center gap-3 rounded-2xl border border-white/10 bg-white/5 p-3 shadow-lg backdrop-blur-[2px] sm:right-0 sm:p-4 dark:border-white/5 dark:bg-slate-900/5">
                            <div class="rounded-xl bg-emerald-100/20 p-3 text-emerald-600 dark:bg-emerald-500/10">
                                <ChartNoAxesCombined class="h-5 w-5" />
                            </div>
                            <div>
                                <p class="text-[10px] font-medium text-slate-600 dark:text-slate-300">Your Future</p>
                                <p class="text-sm font-bold text-slate-900 dark:text-white">Our Priority</p>
                            </div>
                        </div>

                    </div>
                </div>
            </section>
        </main>
    </PublicLayout>
</template>
