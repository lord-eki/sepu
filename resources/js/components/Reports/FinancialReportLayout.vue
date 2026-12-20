<template>
    <Head :title="title" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto max-w-6xl space-y-6 p-4 sm:p-6 print:max-w-none print:p-0">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <h1 class="text-2xl font-extrabold text-[#0a2342] dark:text-blue-400">{{ title }}</h1>
                    <p v-if="subtitle" class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ subtitle }}</p>
                </div>

                <div class="flex flex-wrap items-center gap-3 print:hidden">
                    <slot name="filters" />
                    <button
                        type="button"
                        class="rounded-xl bg-green-600 px-4 py-2 text-sm text-white shadow hover:bg-green-700"
                        @click="emit('csv')"
                    >
                        Download CSV
                    </button>
                    <button
                        type="button"
                        class="rounded-xl bg-slate-700 px-4 py-2 text-sm text-white shadow hover:bg-slate-800"
                        @click="printPage"
                    >
                        Print
                    </button>
                </div>
            </div>

            <p
                v-if="balanced !== null && balanced !== undefined"
                class="w-fit rounded-full px-4 py-1.5 text-sm font-semibold"
                :class="balanced ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'"
            >
                {{ balanced ? balancedLabel : unbalancedLabel }}
            </p>

            <slot />
        </div>
    </AppLayout>
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head } from '@inertiajs/vue3';

withDefaults(
    defineProps<{
        title: string;
        subtitle?: string;
        breadcrumbs: { title: string; href?: string }[];
        balanced?: boolean | null;
        balancedLabel?: string;
        unbalancedLabel?: string;
    }>(),
    { subtitle: '', balanced: null, balancedLabel: 'Balanced', unbalancedLabel: 'Does not balance' },
);

const emit = defineEmits<{ csv: [] }>();

function printPage() {
    window.print();
}
</script>
