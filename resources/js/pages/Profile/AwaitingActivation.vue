
<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import {
    AlertCircle,
    CheckCircle2,
    Clock,
    LogOut,
    ShieldCheck,
} from 'lucide-vue-next';

const page = usePage();

const flash = ref<Record<string, any>>({
    ...((page.props as any).flash ?? {}),
});

const flashMessage = computed(
    () => flash.value.success || flash.value.error,
);

const flashType = computed(
    () => (flash.value.success ? 'success' : 'error'),
);

let flashTimer: ReturnType<typeof setTimeout> | undefined;

watch(
    () => (page.props as any).flash,
    (newFlash) => {
        flash.value = { ...(newFlash ?? {}) };

        if (flashTimer) {
            clearTimeout(flashTimer);
        }

        if (flash.value.success || flash.value.error) {
            flashTimer = setTimeout(() => {
                flash.value = {};
            }, 5000);
        }
    },
    { immediate: true },
);

onBeforeUnmount(() => {
    if (flashTimer) {
        clearTimeout(flashTimer);
    }
});
</script>

<template>
    <AppLayout>
        <Head title="Awaiting Approval" />

        <div class="min-h-[calc(100vh-4rem)] bg-slate-50 px-4 py-10 dark:bg-gray-950 sm:px-6 lg:py-16">

            <!-- Flash messages -->
            <div class="mx-auto max-w-2xl">
                <transition
                    enter-active-class="transition duration-300 ease-out"
                    enter-from-class="-translate-y-2 opacity-0"
                    enter-to-class="translate-y-0 opacity-100"
                    leave-active-class="transition duration-200 ease-in"
                    leave-from-class="translate-y-0 opacity-100"
                    leave-to-class="-translate-y-2 opacity-0"
                >
                    <div
                        v-if="flashMessage"
                        class="mb-6 flex items-start gap-3 rounded-xl border px-4 py-3 text-sm shadow-sm"
                        :class="
                            flashType === 'success'
                                ? 'border-green-200 bg-green-50 text-green-800 dark:border-green-900 dark:bg-green-950/30 dark:text-green-300'
                                : 'border-red-200 bg-red-50 text-red-800 dark:border-red-900 dark:bg-red-950/30 dark:text-red-300'
                        "
                    >
                        <CheckCircle2
                            v-if="flashType === 'success'"
                            class="mt-0.5 h-5 w-5 shrink-0"
                        />
                        <AlertCircle
                            v-else
                            class="mt-0.5 h-5 w-5 shrink-0"
                        />

                        <p class="flex-1">{{ flashMessage }}</p>

                        <button
                            type="button"
                            aria-label="Dismiss notification"
                            class="text-current opacity-70 hover:opacity-100"
                            @click="flash = {}"
                        >
                            &times;
                        </button>
                    </div>
                </transition>
            </div>

            <!-- Main status card -->
            <div class="mx-auto max-w-2xl overflow-hidden rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">

                <!-- Status banner -->
                <div class="relative overflow-hidden bg-gradient-to-br from-[#0A2342] to-blue-900 px-6 py-10 text-center sm:px-10">
                    <div class="pointer-events-none absolute -right-16 -top-20 h-56 w-56 rounded-full bg-orange-500/20 blur-3xl"></div>

                    <div class="relative">
                        <div class="mx-auto flex h-20 w-20 items-center justify-center rounded-full border border-white/20 bg-white/10 text-orange-400">
                            <Clock class="h-10 w-10" />
                        </div>

                        <span class="mt-5 inline-flex items-center gap-2 rounded-full border border-orange-400/30 bg-orange-400/10 px-4 py-1.5 text-xs font-semibold uppercase tracking-wider text-orange-300">
                            <span class="h-2 w-2 animate-pulse rounded-full bg-orange-400"></span>
                            Pending Approval
                        </span>

                        <h1 class="mt-5 text-2xl font-extrabold text-white sm:text-3xl">
                            Your Profile is Awaiting Approval
                        </h1>

                        <p class="mx-auto mt-4 max-w-lg text-sm leading-7 text-blue-100">
                            Thank you for completing your registration with SEPU SACCO.
                            Your details are currently being reviewed by our administration team.
                        </p>
                    </div>
                </div>

                <!-- Main content -->
                <div class="space-y-8 p-6 sm:p-10">

                    <!-- Progress -->
                    <section>
                        <h2 class="mb-5 text-sm font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                            Registration Status
                        </h2>

                        <div class="space-y-5">
                            <!-- Completed -->
                            <div class="flex items-start gap-4">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400">
                                    <CheckCircle2 class="h-5 w-5" />
                                </div>

                                <div class="flex-1 pt-1">
                                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white">
                                        Registration Completed
                                    </h3>
                                    <p class="mt-1 text-xs leading-5 text-gray-500 dark:text-gray-400">
                                        Your registration details have been submitted successfully.
                                    </p>
                                </div>

                                <span class="text-xs font-semibold text-green-600 dark:text-green-400">
                                    Completed
                                </span>
                            </div>

                            <div class="ml-4 h-6 border-l-2 border-dashed border-gray-200 dark:border-gray-700"></div>

                            <!-- Pending -->
                            <div class="flex items-start gap-4">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-orange-100 text-orange-600 dark:bg-orange-900/30 dark:text-orange-400">
                                    <Clock class="h-5 w-5" />
                                </div>

                                <div class="flex-1 pt-1">
                                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white">
                                        Administrative Review
                                    </h3>
                                    <p class="mt-1 text-xs leading-5 text-gray-500 dark:text-gray-400">
                                        Our team is reviewing your membership information and documents.
                                    </p>
                                </div>

                                <span class="text-xs font-semibold text-orange-600 dark:text-orange-400">
                                    Pending
                                </span>
                            </div>

                            <div class="ml-4 h-6 border-l-2 border-dashed border-gray-200 dark:border-gray-700"></div>

                            <!-- Next step -->
                            <div class="flex items-start gap-4">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gray-100 text-gray-400 dark:bg-gray-800 dark:text-gray-500">
                                    <ShieldCheck class="h-5 w-5" />
                                </div>

                                <div class="flex-1 pt-1">
                                    <h3 class="text-sm font-semibold text-gray-700 dark:text-gray-300">
                                        Account Approval
                                    </h3>
                                    <p class="mt-1 text-xs leading-5 text-gray-500 dark:text-gray-400">
                                        You will be able to access member services once your account is approved.
                                    </p>
                                </div>

                                <span class="text-xs font-medium text-gray-400">
                                    Upcoming
                                </span>
                            </div>
                        </div>
                    </section>

                    <!-- Information box -->
                    <section class="rounded-2xl border border-blue-100 bg-blue-50/70 p-5 dark:border-blue-900/40 dark:bg-blue-950/20">
                        <div class="flex items-start gap-3">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-100 text-blue-700 dark:bg-blue-500/10 dark:text-blue-400">
                                <AlertCircle class="h-5 w-5" />
                            </div>

                            <div>
                                <h3 class="text-sm font-bold text-gray-900 dark:text-white">
                                    What happens next?
                                </h3>

                                <p class="mt-2 text-sm leading-6 text-gray-600 dark:text-gray-300">
                                    Our administration team will review your submitted information.
                                    You will be notified once your membership application has been reviewed.
                                </p>

                                <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">
                                    Estimated processing time:
                                    <span class="font-semibold text-gray-700 dark:text-gray-300">
                                        24–48 hours
                                    </span>
                                </p>
                            </div>
                        </div>
                    </section>

                    <!-- Logout -->
                    <div class="border-t border-gray-100 pt-6 text-center dark:border-gray-800">
                        <Link
                            :href="route('logout')"
                            method="post"
                            as="button"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#0A2342] px-7 py-3 text-sm font-semibold text-white transition hover:bg-blue-900 focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 dark:bg-gray-200 dark:text-gray-900 dark:hover:bg-gray-300 dark:focus:ring-offset-gray-900"
                        >
                            <LogOut class="h-4 w-4" />
                            Logout
                        </Link>

                        <p class="mt-4 text-xs text-gray-400">
                            Thank you for choosing SEPU SACCO.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
