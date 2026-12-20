<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="`Edit Transaction #${transaction.id}`" />

        <div class="mx-auto max-w-3xl space-y-6 p-4 sm:p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
                    Edit Transaction #{{ transaction.id }}
                </h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ transaction.member?.first_name }} {{ transaction.member?.last_name }} ·
                    {{ transaction.account?.account_number }} ·
                    {{ typeLabel }}
                </p>
            </div>

            <div
                v-if="transaction.status !== 'pending'"
                class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200"
            >
                Only pending transactions can be edited.
            </div>

            <template v-else>
                <div
                    class="rounded-2xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-800 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-200"
                >
                    Saving changes makes you the maker of this transaction, so another user must approve it.
                </div>

                <div
                    v-if="form.errors.error"
                    class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-200"
                >
                    {{ form.errors.error }}
                </div>

                <form
                    @submit.prevent="submit"
                    class="space-y-5 rounded-3xl border border-slate-200/70 bg-white/90 p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900/80"
                >
                    <div>
                        <label for="amount" class="text-sm font-medium text-slate-700 dark:text-slate-200"
                            >Amount (KES)</label
                        >
                        <input
                            id="amount"
                            v-model="form.amount"
                            type="number"
                            step="0.01"
                            min="0.01"
                            class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 dark:border-slate-700 dark:bg-slate-950"
                        />
                        <p v-if="form.errors.amount" class="mt-1 text-xs text-rose-600">{{ form.errors.amount }}</p>
                    </div>

                    <div>
                        <label for="payment_method" class="text-sm font-medium text-slate-700 dark:text-slate-200"
                            >Payment method</label
                        >
                        <select
                            id="payment_method"
                            v-model="form.payment_method"
                            class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 dark:border-slate-700 dark:bg-slate-950"
                        >
                            <option v-for="method in methods" :key="method.value" :value="method.value">
                                {{ method.label }}
                            </option>
                        </select>
                        <p v-if="form.errors.payment_method" class="mt-1 text-xs text-rose-600">
                            {{ form.errors.payment_method }}
                        </p>
                    </div>

                    <div>
                        <label for="payment_reference" class="text-sm font-medium text-slate-700 dark:text-slate-200"
                            >Payment reference</label
                        >
                        <input
                            id="payment_reference"
                            v-model="form.payment_reference"
                            type="text"
                            maxlength="255"
                            class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 dark:border-slate-700 dark:bg-slate-950"
                        />
                        <p v-if="form.errors.payment_reference" class="mt-1 text-xs text-rose-600">
                            {{ form.errors.payment_reference }}
                        </p>
                    </div>

                    <div>
                        <label for="description" class="text-sm font-medium text-slate-700 dark:text-slate-200"
                            >Description</label
                        >
                        <textarea
                            id="description"
                            v-model="form.description"
                            rows="3"
                            maxlength="500"
                            class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 dark:border-slate-700 dark:bg-slate-950"
                        ></textarea>
                        <p v-if="form.errors.description" class="mt-1 text-xs text-rose-600">
                            {{ form.errors.description }}
                        </p>
                    </div>

                    <div class="flex justify-end gap-3">
                        <Link
                            :href="route('transactions.index')"
                            class="rounded-xl bg-slate-100 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-200"
                        >
                            Cancel
                        </Link>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="rounded-xl bg-orange-500 px-5 py-2 text-sm font-semibold text-white shadow hover:bg-orange-600 disabled:opacity-50"
                        >
                            {{ form.processing ? 'Saving...' : 'Save changes' }}
                        </button>
                    </div>
                </form>
            </template>
        </div>
    </AppLayout>
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    transaction: any;
}>();

const methods = [
    { value: 'cash', label: 'Cash' },
    { value: 'mobile_money', label: 'Mobile money (M-Pesa)' },
    { value: 'bank_transfer', label: 'Bank transfer' },
    { value: 'cheque', label: 'Cheque' },
];

const breadcrumbs = [
    { title: 'Transactions', href: route('transactions.index') },
    { title: `Edit #${props.transaction.id}` },
];

const typeLabel = computed(() => String(props.transaction.transaction_type ?? '').replace(/_/g, ' '));

const form = useForm({
    amount: props.transaction.amount,
    payment_method: methods.some((m) => m.value === props.transaction.payment_method)
        ? props.transaction.payment_method
        : 'cash',
    payment_reference: props.transaction.payment_reference ?? '',
    description: props.transaction.description ?? '',
});

const submit = () => {
    form.put(route('transactions.update', props.transaction.id));
};
</script>
