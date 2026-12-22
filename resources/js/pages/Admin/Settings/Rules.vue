<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Membership and loan rules" />

        <div class="mx-auto max-w-3xl space-y-6 p-4 sm:p-6">
            <FlashBanner />

            <div>
                <h1 class="text-2xl font-extrabold text-[#0a2342] dark:text-blue-400">Membership and loan rules</h1>
                <p class="mt-1 text-sm text-gray-500">
                    These amounts decide who can be activated and who can borrow. Changes apply straight away.
                </p>
            </div>

            <form
                @submit.prevent="submit"
                class="space-y-8 rounded-3xl border border-slate-200/70 bg-white/90 p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900/80"
            >
                <section>
                    <h2 class="mb-3 text-base font-semibold text-gray-900 dark:text-white">Activating a member</h2>
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div v-for="field in activation" :key="field.key">
                            <label :class="labelClass" :for="field.key">{{ field.label }}</label>
                            <input
                                :id="field.key"
                                v-model="form[field.key]"
                                type="number"
                                step="0.01"
                                min="0"
                                :class="inputClass"
                            />
                            <p class="mt-1 text-xs text-gray-500">{{ field.hint }}</p>
                            <p v-if="form.errors[field.key]" :class="errorClass">{{ form.errors[field.key] }}</p>
                        </div>
                    </div>
                </section>

                <section>
                    <h2 class="mb-3 text-base font-semibold text-gray-900 dark:text-white">Borrowing</h2>
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div v-for="field in borrowing" :key="field.key">
                            <label :class="labelClass" :for="field.key">{{ field.label }}</label>
                            <input
                                :id="field.key"
                                v-model="form[field.key]"
                                type="number"
                                :step="field.step"
                                :min="field.min"
                                :max="field.max"
                                :class="inputClass"
                            />
                            <p class="mt-1 text-xs text-gray-500">{{ field.hint }}</p>
                            <p v-if="form.errors[field.key]" :class="errorClass">{{ form.errors[field.key] }}</p>
                        </div>
                    </div>
                </section>

                <div class="flex justify-end">
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="rounded-xl bg-orange-500 px-5 py-2 text-sm font-semibold text-white shadow hover:bg-orange-600 disabled:opacity-50"
                    >
                        {{ form.processing ? 'Saving...' : 'Save rules' }}
                    </button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>

<script setup lang="ts">
import FlashBanner from '@/components/FlashBanner.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps<{ rules: Record<string, number> }>();

const labelClass = 'mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200';
const inputClass =
    'w-full rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-950';
const errorClass = 'mt-1 text-xs text-rose-600';

const breadcrumbs = [{ title: 'Settings' }, { title: 'Membership and loan rules' }];

const activation = [
    {
        key: 'activation_min_deposits',
        label: 'Deposits required (KES)',
        hint: 'Available deposits a new member must hold before they can be activated.',
    },
    {
        key: 'activation_min_share_capital',
        label: 'Share capital required (KES)',
        hint: 'Available share capital a new member must hold before they can be activated.',
    },
] as const;

const borrowing = [
    {
        key: 'loan_min_share_capital',
        label: 'Share capital to borrow (KES)',
        step: '0.01',
        min: '0',
        max: undefined,
        hint: 'Least share capital a member needs to be eligible for a loan.',
    },
    {
        key: 'loan_min_membership_months',
        label: 'Months of membership to borrow',
        step: '1',
        min: '0',
        max: '120',
        hint: 'How long someone must have been a member before they can borrow.',
    },
    {
        key: 'loan_max_deduction_percent',
        label: 'Largest deduction from income (%)',
        step: '1',
        min: '1',
        max: '100',
        hint: "Loan repayments may take at most this share of a member's monthly income.",
    },
] as const;

const form = useForm({
    activation_min_deposits: props.rules.activation_min_deposits,
    activation_min_share_capital: props.rules.activation_min_share_capital,
    loan_min_share_capital: props.rules.loan_min_share_capital,
    loan_min_membership_months: props.rules.loan_min_membership_months,
    loan_max_deduction_percent: props.rules.loan_max_deduction_percent,
});

const submit = () => {
    form.post(route('admin.settings.update-rules'), { preserveScroll: true });
};
</script>
