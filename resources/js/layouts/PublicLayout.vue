
<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';
import {
    Menu,
    X,
    ArrowRight,
    Landmark,
    ShieldCheck,
    ChevronRight,
} from 'lucide-vue-next';

const menuOpen = ref(false);
const page = usePage();

const navigation = [
    { label: 'Home', href: '/' },
    { label: 'About Us', href: '/about' },
    { label: 'Terms', href: '/terms' },
    { label: 'Contact', href: '/contact' },
];

const isActive = (url: string) => {
    if (url === '/') return page.url === '/';
    return page.url === url || page.url.startsWith(`${url}/`);
};

const currentYear = computed(() => new Date().getFullYear());

watch(() => page.url, () => {
    menuOpen.value = false;
});
</script>

<template>
    <div class="flex min-h-screen flex-col overflow-x-hidden bg-[#f7f9fc] text-slate-900 dark:bg-[#071525] dark:text-white">

        <!-- NAVBAR -->
        <header class="fixed inset-x-0 top-0 z-50 border-b border-slate-200/70 bg-white/90 backdrop-blur-xl transition-colors duration-300 dark:border-slate-800/80 dark:bg-[#071525]/90">

            <div class="mx-auto flex h-[76px] max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">

                <!-- BRAND -->
                <Link
                    href="/"
                    class="group flex shrink-0 items-center gap-3"
                    @click="menuOpen = false"
                >
                    <div class="relative">
                        <img
                            src="/apple-touch-icon1.png"
                            alt="SEPU SACCO Logo"
                            class="h-11 w-11 rounded-xl object-cover shadow-md transition duration-300 group-hover:scale-105"
                        />
                    </div>

                    <div class="leading-tight">
                        <h1 class="text-lg font-black tracking-tight text-[#0A2342] dark:text-white sm:text-xl">
                            SEPU <span class="text-[#F97316]">SACCO</span>
                        </h1>

                        <p class="mt-1 text-[10px] font-medium tracking-[0.12em] text-slate-500 dark:text-slate-400">
                            GROWING TOGETHER
                        </p>
                    </div>
                </Link>

                <!-- DESKTOP NAVIGATION -->
                <nav class="hidden items-center gap-1 md:flex">
                    <Link
                        v-for="item in navigation"
                        :key="item.href"
                        :href="item.href"
                        :class="[
                            'relative rounded-xl px-4 py-2.5 text-sm font-semibold transition-all duration-200',
                            isActive(item.href)
                                ? 'bg-blue-50 text-[#0A2342] dark:bg-blue-500/10 dark:text-blue-400'
                                : 'text-slate-600 hover:bg-slate-100 hover:text-[#0A2342] dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white'
                        ]"
                    >
                        {{ item.label }}

                        <span
                            v-if="isActive(item.href)"
                            class="absolute bottom-0 left-1/2 h-0.5 w-5 -translate-x-1/2 rounded-full bg-[#F97316]"
                        ></span>
                    </Link>
                </nav>

                <!-- DESKTOP ACTIONS -->
                <div class="hidden items-center gap-3 md:flex">

                    <Link
                        href="/login"
                        class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-bold text-[#0A2342] shadow-sm transition-all duration-200 hover:border-[#0A2342] hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-white dark:hover:border-blue-500"
                    >
                        <ShieldCheck class="h-4 w-4" />
                        Login
                    </Link>

                    <Link
                        href="/register"
                        class="group inline-flex items-center gap-2 rounded-xl bg-[#0A2342] px-5 py-2.5 text-sm font-bold text-white shadow-lg shadow-blue-950/15 transition-all duration-300 hover:-translate-y-0.5 hover:bg-[#12365f] dark:bg-blue-600 dark:hover:bg-blue-500"
                    >
                        Become a Member
                        <ArrowRight class="h-4 w-4 transition-transform group-hover:translate-x-1" />
                    </Link>

                </div>

                <!-- MOBILE MENU BUTTON -->
                <button
                    type="button"
                    @click="menuOpen = !menuOpen"
                    :aria-expanded="menuOpen"
                    aria-label="Toggle navigation menu"
                    class="flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-[#0A2342] transition hover:bg-slate-100 md:hidden dark:border-slate-700 dark:bg-slate-900 dark:text-white dark:hover:bg-slate-800"
                >
                    <X v-if="menuOpen" class="h-5 w-5" />
                    <Menu v-else class="h-5 w-5" />
                </button>

            </div>

            <!-- MOBILE NAVIGATION -->
            <Transition name="fade-slide">
                <div
                    v-if="menuOpen"
                    class="border-t border-slate-200 bg-white px-4 pb-5 pt-3 shadow-xl md:hidden dark:border-slate-800 dark:bg-[#071525]"
                >
                    <nav class="mx-auto flex max-w-7xl flex-col gap-1">

                        <Link
                            v-for="item in navigation"
                            :key="item.href"
                            :href="item.href"
                            class="flex items-center justify-between rounded-xl px-4 py-3.5 text-sm font-semibold transition"
                            :class="isActive(item.href)
                                ? 'bg-blue-50 text-[#0A2342] dark:bg-blue-500/10 dark:text-blue-400'
                                : 'text-slate-600 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-slate-900'"
                        >
                            {{ item.label }}

                            <ChevronRight
                                v-if="isActive(item.href)"
                                class="h-4 w-4 text-[#F97316]"
                            />
                        </Link>

                    </nav>

                    <div class="mx-auto mt-4 flex max-w-7xl flex-col gap-3 border-t border-slate-200 pt-4 dark:border-slate-800">

                        <Link
                            href="/login"
                            class="flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 py-3.5 text-sm font-bold text-[#0A2342] transition hover:bg-slate-50 dark:border-slate-700 dark:text-white dark:hover:bg-slate-900"
                        >
                            <ShieldCheck class="h-4 w-4" />
                            Member Login
                        </Link>

                        <Link
                            href="/register"
                            class="flex w-full items-center justify-center gap-2 rounded-xl bg-[#0A2342] py-3.5 text-sm font-bold text-white shadow-lg transition hover:bg-[#12365f] dark:bg-blue-600 dark:hover:bg-blue-500"
                        >
                            Become a Member
                            <ArrowRight class="h-4 w-4" />
                        </Link>

                    </div>
                </div>
            </Transition>
        </header>

        <!-- MAIN CONTENT -->
        <main class="min-w-0 flex-1 pt-[76px]">
            <slot />
        </main>

        <!-- FOOTER -->
        <footer class="relative overflow-hidden border-t border-slate-200 bg-white dark:border-slate-800 dark:bg-[#071525]">

            <!-- Footer decoration -->
            <div class="pointer-events-none absolute -right-20 -top-32 h-72 w-72 rounded-full bg-blue-500/[0.05] blur-3xl"></div>

            <div class="relative mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">

                <div class="grid gap-10 md:grid-cols-[1.5fr_1fr_1fr]">

                    <!-- BRAND INFO -->
                    <div>
                        <Link href="/" class="inline-flex items-center gap-3">
                            <img
                                src="/apple-touch-icon1.png"
                                alt="SEPU SACCO"
                                class="h-11 w-11 rounded-xl"
                            />

                            <div>
                                <h3 class="text-lg font-black text-[#0A2342] dark:text-white">
                                    SEPU <span class="text-[#F97316]">SACCO</span>
                                </h3>
                                <p class="text-[10px] font-medium tracking-widest text-slate-500 dark:text-slate-400">
                                    GROWING TOGETHER
                                </p>
                            </div>
                        </Link>

                        <p class="mt-4 max-w-sm text-sm leading-7 text-slate-500 dark:text-slate-400">
                            Empowering members through savings, accessible credit
                            and responsible financial growth. Together, we build
                            stronger financial futures.
                        </p>
                    </div>

                    <!-- QUICK LINKS -->
                    <div>
                        <h4 class="mb-4 text-sm font-black tracking-wide text-slate-900 dark:text-white">
                            QUICK LINKS
                        </h4>

                        <div class="flex flex-col gap-3">
                            <Link
                                v-for="item in navigation"
                                :key="item.href"
                                :href="item.href"
                                class="w-fit text-sm text-slate-500 transition hover:translate-x-1 hover:text-[#F97316] dark:text-slate-400"
                            >
                                {{ item.label }}
                            </Link>
                        </div>
                    </div>

                    <!-- MEMBER ACCESS -->
                    <div>
                        <h4 class="mb-4 text-sm font-black tracking-wide text-slate-900 dark:text-white">
                            MEMBER ACCESS
                        </h4>

                        <div class="flex flex-col gap-3">
                            <Link
                                href="/login"
                                class="flex w-fit items-center gap-2 text-sm text-slate-500 transition hover:text-[#F97316] dark:text-slate-400"
                            >
                                <ShieldCheck class="h-4 w-4" />
                                Member Login
                            </Link>

                            <Link
                                href="/register"
                                class="flex w-fit items-center gap-2 text-sm text-slate-500 transition hover:text-[#F97316] dark:text-slate-400"
                            >
                                <Landmark class="h-4 w-4" />
                                Join SEPU SACCO
                            </Link>
                        </div>
                    </div>

                </div>

                <!-- BOTTOM BAR -->
                <div class="mt-10 flex flex-col items-center justify-between gap-4 border-t border-slate-200 pt-6 text-center sm:flex-row sm:text-left dark:border-slate-800">

                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        © {{ currentYear }} SEPU SACCO. All rights reserved.
                    </p>

                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">
                        Together We Save. Together We Grow.
                    </p>

                </div>

            </div>
        </footer>

    </div>
</template>

<style scoped>
.fade-slide-enter-active,
.fade-slide-leave-active {
    transition: opacity 0.2s ease, transform 0.2s ease;
}

.fade-slide-enter-from,
.fade-slide-leave-to {
    opacity: 0;
    transform: translateY(-8px);
}

@media (prefers-reduced-motion: reduce) {
    .fade-slide-enter-active,
    .fade-slide-leave-active {
        transition: none;
    }
}
</style>
