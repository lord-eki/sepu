<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="`Guarantees: ${memberName}`" />

        <div class="mx-auto max-w-6xl space-y-6 p-4 sm:p-6">
            <div>
                <h1 class="text-2xl font-extrabold text-[#0a2342] dark:text-blue-400">
                    Loans guaranteed by {{ memberName }}
                </h1>
                <p class="mt-1 text-sm text-gray-500">{{ member.membership_id }}</p>
            </div>

            <div class="grid grid-cols-2 gap-4 lg:grid-cols-3">
                <div v-for="card in cards" :key="card.label" :class="[wrapClass, 'p-4']">
                    <p class="text-xs text-gray-500">{{ card.label }}</p>
                    <p class="mt-1 text-lg font-bold text-gray-900 tabular-nums dark:text-white">{{ card.text }}</p>
                </div>
            </div>

            <div :class="wrapClass">
                <table class="w-full text-sm">
                    <thead :class="headClass">
                        <tr>
                            <th :class="cellClass">Loan</th>
                            <th :class="cellClass">Borrower</th>
                            <th :class="cellClass">Product</th>
                            <th :class="[cellClass, 'text-right']">Guaranteed</th>
                            <th :class="[cellClass, 'text-right']">Loan balance</th>
                            <th :class="cellClass">Loan status</th>
                            <th :class="cellClass">Guarantee</th>
                            <th :class="cellClass">Deposits</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="!guarantees.length">
                            <td colspan="8" class="px-4 py-8 text-center text-gray-500">
                                This member has not guaranteed any loans.
                            </td>
                        </tr>
                        <tr
                            v-for="guarantee in guarantees"
                            :key="guarantee.id"
                            class="border-t border-gray-100 dark:border-gray-800"
                        >
                            <td :class="cellClass">
                                <Link
                                    :href="route('loans.show', guarantee.loan_id)"
                                    class="text-blue-700 hover:underline dark:text-blue-300"
                                    >{{ guarantee.loan?.loan_number }}</Link
                                >
                            </td>
                            <td :class="cellClass">
                                {{ guarantee.loan?.member?.first_name }} {{ guarantee.loan?.member?.last_name }}
                            </td>
                            <td :class="cellClass">{{ guarantee.loan?.loan_product?.name ?? '—' }}</td>
                            <td :class="numClass">{{ money(guarantee.guaranteed_amount) }}</td>
                            <td :class="numClass">{{ money(guarantee.loan?.outstanding_balance) }}</td>
                            <td :class="cellClass">{{ guarantee.loan?.status }}</td>
                            <td :class="cellClass">{{ guarantee.status }}</td>
                            <td :class="cellClass">
                                <span
                                    v-if="guarantee.lock"
                                    class="rounded-full px-2 py-0.5 text-xs font-medium"
                                    :class="
                                        guarantee.lock.status === 'active'
                                            ? 'bg-amber-100 text-amber-800'
                                            : 'bg-slate-100 text-slate-700'
                                    "
                                >
                                    {{ guarantee.lock.status === 'active' ? 'Locked' : 'Released' }}
                                </span>
                                <span v-else class="text-gray-400">—</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { cellClass, headClass, money, numClass, wrapClass } from '@/lib/reportFormat';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{ member: any; guarantees: any[] }>();

const memberName = computed(() => `${props.member.first_name} ${props.member.last_name}`);

const locked = computed(() => props.guarantees.filter((guarantee) => guarantee.lock?.status === 'active'));

const breadcrumbs = [
    { title: 'Members', href: route('members.index') },
    { title: memberName.value, href: route('members.show', props.member.id) },
    { title: 'Guarantees' },
];

const cards = computed(() => [
    { label: 'Guarantees given', text: String(props.guarantees.length) },
    { label: 'Currently locked', text: String(locked.value.length) },
    {
        label: 'Deposits locked (KES)',
        text: money(locked.value.reduce((sum, guarantee) => sum + Number(guarantee.lock?.amount ?? 0), 0)),
    },
]);
</script>
