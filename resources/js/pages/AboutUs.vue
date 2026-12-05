
<script setup lang="ts">
import PublicLayout from '@/layouts/PublicLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    ShieldCheck,
    Users,
    Lightbulb,
    Handshake,
    Award,
    Target,
    BookOpen,
    ArrowRight,
    PiggyBank,
} from 'lucide-vue-next';

const values = [
    {
        title: 'Integrity',
        desc: 'We act with honesty, fairness, and transparency in every transaction.',
        icon: ShieldCheck,
    },
    {
        title: 'Teamwork',
        desc: 'We work together, share knowledge, and build success as a unified community.',
        icon: Users,
    },
    {
        title: 'Innovation',
        desc: 'We continuously improve and embrace technology to serve members better.',
        icon: Lightbulb,
    },
    {
        title: 'Accountability',
        desc: 'We take full responsibility for the trust our members place in us.',
        icon: Handshake,
    },
    {
        title: 'Excellence',
        desc: 'We deliver outstanding services and continuously raise our standards.',
        icon: Award,
    },
    {
        title: 'Community Empowerment',
        desc: 'We support the social and economic growth of our members and society.',
        icon: Users,
    },
];
</script>

<template>
    <PublicLayout>
        <Head title="About Us | SEPU SACCO" />

        <main class="relative overflow-hidden bg-slate-50 dark:bg-gray-950">
            <!-- Background accents -->
            <div class="pointer-events-none absolute -right-40 -top-40 h-96 w-96 rounded-full bg-blue-300/20 blur-3xl dark:bg-blue-700/10"></div>
            <div class="pointer-events-none absolute -bottom-40 -left-40 h-96 w-96 rounded-full bg-orange-300/20 blur-3xl dark:bg-orange-700/10"></div>

            <div class="relative mx-auto max-w-7xl space-y-16 px-4 py-14 sm:px-6 sm:py-20 lg:space-y-24 lg:px-8">

                <!-- Hero -->
                <section class="mx-auto max-w-3xl space-y-5 text-center">
                    <span class="inline-flex items-center gap-2 rounded-full border border-orange-200 bg-orange-50 px-4 py-2 text-xs font-semibold uppercase tracking-wider text-orange-700 dark:border-orange-900/50 dark:bg-orange-950/30 dark:text-orange-400">
                        <span class="h-2 w-2 rounded-full bg-orange-500"></span>
                        Who We Are
                    </span>

                    <h1 class="text-4xl font-extrabold tracking-tight text-gray-900 sm:text-5xl lg:text-6xl dark:text-white">
                        About
                        <span class="bg-gradient-to-r from-blue-700 to-orange-500 bg-clip-text text-transparent dark:from-blue-400 dark:to-orange-400">
                            SEPU SACCO
                        </span>
                    </h1>

                    <p class="mx-auto max-w-2xl text-base leading-8 text-gray-600 sm:text-lg dark:text-gray-300">
                        Empowering our members through innovative savings solutions,
                        affordable credit, and financial education — building a secure
                        and prosperous community, one member at a time.
                    </p>
                </section>

                <!-- Mission and Vision -->
                <section class="grid gap-6 md:grid-cols-2">
                    <div class="group rounded-2xl border border-gray-200 bg-white p-7 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl sm:p-9 dark:border-gray-800 dark:bg-gray-900">
                        <div class="mb-6 flex h-14 w-14 items-center justify-center rounded-xl bg-orange-100 text-orange-600 dark:bg-orange-500/10 dark:text-orange-400">
                            <Target class="h-7 w-7" />
                        </div>

                        <h2 class="mb-4 text-2xl font-bold text-gray-900 dark:text-white">
                            Our Mission
                        </h2>

                        <p class="leading-7 text-gray-600 dark:text-gray-300">
                            To provide reliable, innovative, and affordable financial
                            solutions that promote savings, responsible borrowing,
                            and sustainable community development.
                        </p>
                    </div>

                    <div class="group rounded-2xl border border-gray-200 bg-white p-7 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl sm:p-9 dark:border-gray-800 dark:bg-gray-900">
                        <div class="mb-6 flex h-14 w-14 items-center justify-center rounded-xl bg-blue-100 text-blue-700 dark:bg-blue-500/10 dark:text-blue-400">
                            <BookOpen class="h-7 w-7" />
                        </div>

                        <h2 class="mb-4 text-2xl font-bold text-gray-900 dark:text-white">
                            Our Vision
                        </h2>

                        <p class="leading-7 text-gray-600 dark:text-gray-300">
                            To be the most trusted SACCO transforming lives through
                            inclusive, innovative, and ethical financial services.
                        </p>
                    </div>
                </section>

                <!-- Core Values -->
                <section>
                    <div class="mb-10 text-center">
                        <span class="text-xs font-bold uppercase tracking-[0.2em] text-orange-600 dark:text-orange-400">
                            What Guides Us
                        </span>

                        <h2 class="mt-3 text-3xl font-extrabold text-gray-900 sm:text-4xl dark:text-white">
                            Our Core Values
                        </h2>

                        <p class="mx-auto mt-3 max-w-xl text-sm leading-7 text-gray-600 dark:text-gray-400">
                            The principles that shape our culture, decisions, and commitment to our members.
                        </p>
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        <article
                            v-for="value in values"
                            :key="value.title"
                            class="rounded-2xl border border-gray-200 bg-white p-6 transition duration-300 hover:-translate-y-1 hover:border-orange-200 hover:shadow-lg dark:border-gray-800 dark:bg-gray-900 dark:hover:border-orange-900"
                        >
                            <div class="mb-5 flex h-12 w-12 items-center justify-center rounded-xl bg-orange-50 text-orange-600 dark:bg-orange-500/10 dark:text-orange-400">
                                <component :is="value.icon" class="h-6 w-6" />
                            </div>

                            <h3 class="mb-2 text-lg font-bold text-gray-900 dark:text-white">
                                {{ value.title }}
                            </h3>

                            <p class="text-sm leading-7 text-gray-600 dark:text-gray-400">
                                {{ value.desc }}
                            </p>
                        </article>
                    </div>
                </section>

                <!-- CTA -->
                <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#0A2342] via-blue-900 to-blue-800 px-6 py-12 text-center shadow-xl sm:px-12 sm:py-16">
                    <div class="pointer-events-none absolute -right-16 -top-20 h-64 w-64 rounded-full bg-orange-500/20 blur-3xl"></div>
                    <div class="pointer-events-none absolute -bottom-24 -left-16 h-64 w-64 rounded-full bg-blue-400/20 blur-3xl"></div>

                    <div class="relative mx-auto max-w-2xl">
                        <div class="mx-auto mb-5 flex h-14 w-14 items-center justify-center rounded-2xl bg-white/10 text-orange-400">
                            <PiggyBank class="h-8 w-8" />
                        </div>

                        <h2 class="text-3xl font-extrabold text-white sm:text-4xl">
                            Join SEPU SACCO Today
                        </h2>

                        <p class="mt-4 leading-7 text-blue-100">
                            Be part of a growing financial community. Save smart,
                            borrow responsibly, and secure your future with confidence.
                        </p>

                        <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                            <Link
                                :href="route('register')"
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-orange-500 px-7 py-3.5 text-sm font-bold text-white transition hover:bg-orange-600"
                            >
                                Become a Member
                                <ArrowRight class="h-4 w-4" />
                            </Link>

                            <Link
                                :href="route('login')"
                                class="inline-flex items-center justify-center rounded-xl border border-white/30 bg-white/10 px-7 py-3.5 text-sm font-bold text-white transition hover:bg-white/20"
                            >
                                Member Login
                            </Link>
                        </div>
                    </div>
                </section>
            </div>
        </main>
    </PublicLayout>
</template>
