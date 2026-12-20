<template>
    <section :class="wrapClass">
        <h2 class="px-4 pt-4 text-lg font-semibold text-gray-900 dark:text-white">{{ title }}</h2>

        <table class="mt-2 w-full text-sm">
            <tbody>
                <tr v-if="!section.groups.length">
                    <td class="px-4 py-3 text-gray-500">Nothing to report.</td>
                </tr>

                <template v-for="group in section.groups" :key="group.category">
                    <tr class="bg-gray-50 dark:bg-gray-950">
                        <td colspan="2" class="px-4 py-2 text-xs font-semibold tracking-wide text-gray-500 uppercase">
                            {{ label(group.category) }}
                        </td>
                    </tr>
                    <tr
                        v-for="account in group.accounts"
                        :key="account.account_id"
                        class="border-t border-gray-100 dark:border-gray-800"
                    >
                        <td :class="cellClass">
                            <Link
                                :href="route('reports.financial.general-ledger', account.account_id)"
                                class="text-blue-700 hover:underline dark:text-blue-300"
                            >
                                {{ account.account_code }} · {{ account.account_name }}
                            </Link>
                        </td>
                        <td :class="numClass">{{ money(account.amount) }}</td>
                    </tr>
                    <tr class="border-t border-gray-100 text-gray-600 dark:border-gray-800 dark:text-gray-300">
                        <td :class="cellClass">Total {{ label(group.category).toLowerCase() }}</td>
                        <td :class="numClass">{{ money(group.total) }}</td>
                    </tr>
                </template>

                <slot name="extra" />

                <tr :class="totalRowClass">
                    <td :class="cellClass">{{ totalLabel }}</td>
                    <td :class="numClass">{{ money(total ?? section.total) }}</td>
                </tr>
            </tbody>
        </table>
    </section>
</template>

<script setup lang="ts">
import { cellClass, label, money, numClass, totalRowClass, wrapClass } from '@/lib/reportFormat';
import { Link } from '@inertiajs/vue3';

defineProps<{
    title: string;
    section: {
        groups: {
            category: string;
            total: number;
            accounts: { account_id: number; account_code: string; account_name: string; amount: number }[];
        }[];
        total: number;
    };
    totalLabel: string;
    total?: number;
}>();
</script>
