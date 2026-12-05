
<script setup lang="ts">
import PublicLayout from '@/layouts/PublicLayout.vue';
import { Head } from '@inertiajs/vue3';
import {
    CreditCard,
    FileWarning,
    Phone,
    RefreshCcw,
    Shield,
    Users,
    Mail,
    FileText,
    ChevronRight,
} from 'lucide-vue-next';

const sections = [
    {
        title: 'Membership Eligibility',
        icon: Users,
        intro: 'Membership is open to individuals who meet the SACCO’s eligibility criteria. All members must:',
        points: [
            'Provide accurate personal and financial details during registration.',
            'Maintain only one active membership account.',
            'Promptly update any changes in their personal information.',
        ],
    },
    {
        title: 'Savings and Loan Policies',
        icon: CreditCard,
        intro: 'Members agree to comply with SACCO policies regarding savings contributions and loan management. This includes:',
        points: [
            'Making regular contributions as per agreed schedules.',
            'Submitting truthful loan applications.',
            'Repaying loans on time to avoid penalties or suspension.',
            'Accepting SACCO’s right to recover overdue loans through guarantors or other lawful means.',
        ],
    },
    {
        title: 'Data Privacy & Security',
        icon: Shield,
        intro: 'SEPU SACCO values your privacy. We commit to:',
        points: [
            'Safeguarding your personal and financial information.',
            'Not sharing data without your consent except where required by law.',
            'Using secure systems to prevent unauthorized access.',
        ],
    },
    {
        title: 'Amendments to Terms',
        icon: RefreshCcw,
        intro: 'We may revise these terms to reflect policy updates, legal requirements, or service improvements. Continued use of our services constitutes acceptance of the revised terms.',
    },
    {
        title: 'Termination & Disputes',
        icon: FileWarning,
        intro: 'SEPU SACCO reserves the right to suspend or terminate membership in cases of:',
        points: [
            'Fraudulent activities or misrepresentation.',
            'Persistent default on loan obligations.',
            'Violation of SACCO by-laws or policies.',
            'Unresolved disputes may be referred to the relevant cooperative tribunal.',
        ],
    },
];
</script>

<template>
    <PublicLayout>
        <Head title="Terms of Service | SEPU SACCO" />

        <main class="relative overflow-hidden bg-slate-50 dark:bg-gray-950">
            <!-- Background accents -->
            <div class="pointer-events-none absolute -right-40 -top-40 h-96 w-96 rounded-full bg-blue-300/20 blur-3xl dark:bg-blue-700/10"></div>
            <div class="pointer-events-none absolute -bottom-40 -left-40 h-96 w-96 rounded-full bg-orange-300/20 blur-3xl dark:bg-orange-700/10"></div>

            <div class="relative mx-auto max-w-5xl space-y-12 px-4 py-14 sm:px-6 sm:py-20 lg:px-8">

                <!-- Header -->
                <section class="mx-auto max-w-3xl space-y-5 text-center">
                    <span class="inline-flex items-center gap-2 rounded-full border border-orange-200 bg-orange-50 px-4 py-2 text-xs font-semibold uppercase tracking-wider text-orange-700 dark:border-orange-900/50 dark:bg-orange-950/30 dark:text-orange-400">
                        <FileText class="h-4 w-4" />
                        SEPU SACCO Policies
                    </span>

                    <h1 class="text-4xl font-extrabold tracking-tight text-gray-900 sm:text-5xl dark:text-white">
                        Terms of
                        <span class="bg-gradient-to-r from-blue-700 to-orange-500 bg-clip-text text-transparent dark:from-blue-400 dark:to-orange-400">
                            Service
                        </span>
                    </h1>

                    <p class="mx-auto max-w-2xl text-base leading-8 text-gray-600 sm:text-lg dark:text-gray-300">
                        These terms govern your use of SEPU SACCO’s services.
                        Please review them carefully to understand your rights
                        and obligations as a member.
                    </p>
                </section>

                <!-- Introduction -->
                <section class="rounded-2xl border border-blue-100 bg-blue-50/70 p-6 sm:p-8 dark:border-blue-900/40 dark:bg-blue-950/20">
                    <div class="mb-4 flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-100 text-blue-700 dark:bg-blue-500/10 dark:text-blue-400">
                            <FileText class="h-5 w-5" />
                        </div>

                        <h2 class="text-lg font-bold text-gray-900 dark:text-white">
                            Introduction
                        </h2>
                    </div>

                    <p class="text-sm leading-7 text-gray-700 dark:text-gray-300">
                        By joining SEPU SACCO and using our services, you agree
                        to abide by the following terms and conditions. These
                        provisions are designed to protect both our members
                        and the SACCO as a whole. If you do not agree, you may
                        choose not to use our services.
                    </p>
                </section>

                <!-- Terms sections -->
                <section class="space-y-5">
                    <article
                        v-for="(item, index) in sections"
                        :key="item.title"
                        class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm transition duration-300 hover:border-orange-200 hover:shadow-md sm:p-8 dark:border-gray-800 dark:bg-gray-900 dark:hover:border-orange-900"
                    >
                        <div class="flex items-start gap-4">
                            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-orange-50 text-orange-600 dark:bg-orange-500/10 dark:text-orange-400">
                                <component :is="item.icon" class="h-5 w-5" />
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="mb-3 flex flex-wrap items-center gap-2">
                                    <span class="text-xs font-bold text-orange-600 dark:text-orange-400">
                                        {{ String(index + 1).padStart(2, '0') }}
                                    </span>

                                    <h2 class="text-lg font-bold text-gray-900 sm:text-xl dark:text-white">
                                        {{ item.title }}
                                    </h2>
                                </div>

                                <p class="text-sm leading-7 text-gray-600 dark:text-gray-300">
                                    {{ item.intro }}
                                </p>

                                <ul
                                    v-if="item.points"
                                    class="mt-4 space-y-3"
                                >
                                    <li
                                        v-for="(point, i) in item.points"
                                        :key="i"
                                        class="flex items-start gap-3 text-sm leading-6 text-gray-600 dark:text-gray-400"
                                    >
                                        <ChevronRight class="mt-1 h-4 w-4 shrink-0 text-orange-500" />
                                        <span>{{ point }}</span>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </article>
                </section>

                <!-- Contact -->
                <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#0A2342] via-blue-900 to-blue-800 px-6 py-10 text-white shadow-xl sm:px-10 sm:py-12">
                    <div class="pointer-events-none absolute -right-16 -top-20 h-64 w-64 rounded-full bg-orange-500/20 blur-3xl"></div>

                    <div class="relative mx-auto max-w-2xl text-center">
                        <div class="mx-auto mb-5 flex h-12 w-12 items-center justify-center rounded-xl bg-white/10 text-orange-400">
                            <Phone class="h-6 w-6" />
                        </div>

                        <h2 class="text-2xl font-bold sm:text-3xl">
                            Need Clarification?
                        </h2>

                        <p class="mt-3 text-sm leading-7 text-blue-100">
                            If you have any questions regarding these terms,
                            please contact us through the details below.
                        </p>

                        <div class="mt-7 grid gap-4 text-sm sm:grid-cols-2">
                            <div class="flex items-center justify-center gap-3 rounded-xl border border-white/10 bg-white/5 p-4">
                                <Mail class="h-5 w-5 shrink-0 text-orange-400" />
                                <a
                                    href="mailto:support@sepusacco.co.ke"
                                    class="break-all text-blue-100 underline decoration-orange-400 underline-offset-4 hover:text-white"
                                >
                                    support@sepusacco.co.ke
                                </a>
                            </div>

                            <div class="flex items-center justify-center gap-3 rounded-xl border border-white/10 bg-white/5 p-4">
                                <Phone class="h-5 w-5 shrink-0 text-orange-400" />
                                <span class="text-blue-100">+254 712 345 678</span>
                            </div>
                        </div>

                        <p class="mt-5 text-sm text-blue-200">
                            Office: SEPU SACCO HQ, Nairobi, Kenya
                        </p>
                    </div>
                </section>

                <!-- Last updated -->
                <div class="border-t border-gray-200 pt-6 text-center dark:border-gray-800">
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Last updated: July 2025
                    </p>
                </div>
            </div>
        </main>
    </PublicLayout>
</template>
