<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Monthly report packs" />

        <div class="mx-auto max-w-5xl space-y-6 p-4 sm:p-6">
            <FlashBanner />

            <div>
                <h1 class="text-2xl font-extrabold text-[#0a2342] dark:text-blue-400">Monthly report packs</h1>
                <p class="mt-1 text-sm text-gray-500">
                    Excel workbooks with the month's financial reports. They are prepared in the background.
                </p>
            </div>

            <div :class="[wrapClass, 'flex flex-wrap items-end gap-3 p-4']">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200" for="month"
                        >Month</label
                    >
                    <input
                        id="month"
                        v-model="month"
                        type="month"
                        :max="currentMonth"
                        class="rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900"
                    />
                </div>
                <button
                    type="button"
                    :disabled="generating || !month"
                    class="rounded-xl bg-orange-500 px-5 py-2 text-sm font-semibold text-white shadow hover:bg-orange-600 disabled:opacity-50"
                    @click="generate"
                >
                    {{ generating ? 'Queuing...' : 'Generate pack' }}
                </button>
                <p v-if="page.props.errors?.month" class="text-sm text-rose-600">{{ page.props.errors.month }}</p>
            </div>

            <div :class="wrapClass">
                <table class="w-full text-sm">
                    <thead :class="headClass">
                        <tr>
                            <th :class="cellClass">Month</th>
                            <th :class="cellClass">Status</th>
                            <th :class="cellClass">Size</th>
                            <th :class="cellClass">Prepared</th>
                            <th :class="cellClass"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="!reports.length">
                            <td colspan="5" class="px-4 py-8 text-center text-gray-500">No report packs yet.</td>
                        </tr>
                        <tr
                            v-for="report in reports"
                            :key="report.id"
                            class="border-t border-gray-100 align-top dark:border-gray-800"
                        >
                            <td :class="cellClass">{{ String(report.period_start).slice(0, 7) }}</td>
                            <td :class="cellClass">
                                <span
                                    class="rounded-full px-2 py-0.5 text-xs font-medium"
                                    :class="statusClass(report.status)"
                                    >{{ statusText(report.status) }}</span
                                >
                                <p v-if="report.error" class="mt-1 max-w-xs text-xs text-rose-600">
                                    {{ report.error }}
                                </p>
                            </td>
                            <td :class="cellClass">{{ report.file_size ? size(report.file_size) : '—' }}</td>
                            <td :class="cellClass">
                                {{
                                    report.generated_at
                                        ? String(report.generated_at).slice(0, 16).replace('T', ' ')
                                        : '—'
                                }}
                            </td>
                            <td :class="cellClass">
                                <a
                                    v-if="report.status === 'completed'"
                                    :href="route('reports.generated.download', report.id)"
                                    class="text-blue-700 hover:underline dark:text-blue-300"
                                    >Download</a
                                >
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>

<script setup lang="ts">
import FlashBanner from '@/components/FlashBanner.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { cellClass, headClass, wrapClass } from '@/lib/reportFormat';
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps<{ reports: any[] }>();

const page = usePage<any>();
const generating = ref(false);
const breadcrumbs = [{ title: 'Reports', href: route('reports.index') }, { title: 'Monthly report packs' }];

const now = new Date();
const currentMonth = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`;
const previous = new Date(now.getFullYear(), now.getMonth() - 1, 1);
const month = ref(`${previous.getFullYear()}-${String(previous.getMonth() + 1).padStart(2, '0')}`);

const inProgress = computed(() => props.reports.some((report) => !['completed', 'failed'].includes(report.status)));

let timer: ReturnType<typeof setInterval> | null = null;

function statusClass(status: string) {
    if (status === 'completed') return 'bg-emerald-100 text-emerald-800';
    if (status === 'failed') return 'bg-rose-100 text-rose-800';

    return 'bg-blue-100 text-blue-800';
}

function statusText(status: string) {
    if (status === 'completed') return 'Ready';
    if (status === 'failed') return 'Failed';

    return 'Being prepared';
}

function size(bytes: number) {
    return bytes > 1048576 ? `${(bytes / 1048576).toFixed(1)} MB` : `${Math.max(1, Math.round(bytes / 1024))} KB`;
}

function generate() {
    generating.value = true;
    router.post(
        route('reports.generated.generate'),
        { month: month.value },
        { preserveScroll: true, onFinish: () => (generating.value = false) },
    );
}

onMounted(() => {
    timer = setInterval(() => {
        if (inProgress.value) router.reload({ only: ['reports'] });
    }, 8000);
});

onBeforeUnmount(() => {
    if (timer) clearInterval(timer);
});
</script>
