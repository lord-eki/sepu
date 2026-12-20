<template>
    <AppLayout :breadcrumbs="[{ title: 'Accounts', href: route('accounts.index') }, { title: 'Edit' }]">
        <div class="bg-gray-50 px-5 py-5">
            <div class="mx-auto max-w-4xl sm:px-6 lg:px-8">
                <!-- Header -->
                <div class="flex items-center justify-between border-b pb-6">
                    <div>
                        <h2 class="text-lg leading-tight font-semibold text-blue-900 sm:text-xl">Edit Account</h2>
                        <p class="mt-1 text-sm text-gray-500">
                            {{ account.account_number }} - {{ account.member.first_name }}
                            {{ account.member.last_name }}
                        </p>
                    </div>
                    <Link
                        :href="route('accounts.show', account.id)"
                        class="inline-flex items-center rounded-lg bg-orange-600 px-4 py-2 text-xs font-semibold tracking-widest text-white uppercase shadow transition duration-150 ease-in-out hover:bg-orange-700"
                    >
                        Back<span class="max-sm:hidden">&nbsp;to Account</span>
                    </Link>
                </div>

                <!-- Form Card -->
                <div class="mt-8 overflow-hidden rounded-xl bg-white shadow-md">
                    <div class="p-6">
                        <form @submit.prevent="submit" class="space-y-6">
                            <!-- Current Account Information -->
                            <div class="rounded-xl border border-blue-100 bg-blue-50 p-4">
                                <h3 class="mb-4 text-lg font-semibold text-blue-900">Current Account Information</h3>
                                <div class="grid grid-cols-2 gap-4 text-sm text-gray-700">
                                    <div>
                                        <span class="font-medium">Account Number:</span> {{ account.account_number }}
                                    </div>
                                    <div>
                                        <span class="font-medium">Member:</span> {{ account.member.first_name }}
                                        {{ account.member.last_name }}
                                    </div>
                                    <div>
                                        <span class="font-medium">Current Type:</span>
                                        {{ getAccountTypeLabel(account.account_type) }}
                                    </div>
                                    <div>
                                        <span class="font-medium">Current Balance:</span>
                                        {{ formatCurrency(account.balance) }}
                                    </div>
                                    <div>
                                        <span class="font-medium">Status:</span>
                                        <span :class="account.is_active ? 'text-green-600' : 'text-red-600'">
                                            {{ account.is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </div>
                                    <div>
                                        <span class="font-medium">Created:</span> {{ formatDate(account.created_at) }}
                                    </div>
                                </div>
                            </div>

                            <!-- Account Type -->
                            <div>
                                <label for="account_type" class="block text-sm font-medium text-blue-900">
                                    Account Type *
                                </label>
                                <select
                                    id="account_type"
                                    v-model="form.account_type"
                                    class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                    required
                                >
                                    <option v-for="(label, value) in accountTypes" :key="value" :value="value">
                                        {{ label }}
                                    </option>
                                </select>
                                <div v-if="form.errors.account_type" class="mt-2 text-sm text-red-600">
                                    {{ form.errors.account_type }}
                                </div>
                            </div>

                            <!-- Account Status -->
                            <div>
                                <label class="block text-sm font-medium text-blue-900">Account Status</label>
                                <div class="mt-2">
                                    <label class="inline-flex items-center">
                                        <input
                                            v-model="form.is_active"
                                            type="checkbox"
                                            class="focus:ring-opacity-50 rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-400 focus:ring focus:ring-blue-200"
                                        />
                                        <span class="ml-2 text-sm text-gray-600">Account is active</span>
                                    </label>
                                </div>
                                <div v-if="form.errors.is_active" class="mt-2 text-sm text-red-600">
                                    {{ form.errors.is_active }}
                                </div>
                            </div>

                            <!-- Warning for Account Type Change -->
                            <div
                                v-if="form.account_type !== account.account_type"
                                class="rounded-xl border border-orange-200 bg-orange-50 p-4 shadow-sm"
                            >
                                <div class="flex">
                                    <div class="flex-shrink-0">
                                        <svg class="h-5 w-5 text-orange-500" viewBox="0 0 20 20" fill="currentColor">
                                            <path
                                                fill-rule="evenodd"
                                                d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z"
                                                clip-rule="evenodd"
                                            />
                                        </svg>
                                    </div>
                                    <div class="ml-3">
                                        <h3 class="text-sm font-semibold text-orange-800">
                                            Account Type Change Warning
                                        </h3>
                                        <p class="mt-2 text-sm text-orange-700">
                                            You are changing the account type from
                                            <strong>{{ getAccountTypeLabel(account.account_type) }}</strong>
                                            to
                                            <strong>{{ getAccountTypeLabel(form.account_type) }}</strong
                                            >. This change may affect account functionality and reporting. Please ensure
                                            this change is intentional.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- Warning for Status Change -->
                            <div
                                v-if="form.is_active !== account.is_active && !form.is_active"
                                class="rounded-xl border border-red-200 bg-red-50 p-4 shadow-sm"
                            >
                                <div class="flex">
                                    <div class="flex-shrink-0">
                                        <svg class="h-5 w-5 text-red-500" viewBox="0 0 20 20" fill="currentColor">
                                            <path
                                                fill-rule="evenodd"
                                                d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z"
                                                clip-rule="evenodd"
                                            />
                                        </svg>
                                    </div>
                                    <div class="ml-3">
                                        <h3 class="text-sm font-semibold text-red-800">Account Deactivation Warning</h3>
                                        <p class="mt-2 text-sm text-red-700">
                                            You are about to deactivate this account. Deactivated accounts cannot
                                            perform transactions and will be excluded from most operations. This action
                                            can be reversed later if needed.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- Account Type Description -->
                            <div
                                v-if="form.account_type !== account.account_type"
                                class="rounded-xl border border-blue-100 bg-blue-50 p-4"
                            >
                                <div class="flex">
                                    <div class="flex-shrink-0">
                                        <svg class="h-5 w-5 text-blue-500" viewBox="0 0 20 20" fill="currentColor">
                                            <path
                                                fill-rule="evenodd"
                                                d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z"
                                                clip-rule="evenodd"
                                            />
                                        </svg>
                                    </div>
                                    <div class="ml-3 flex-1">
                                        <p class="text-sm text-blue-700">
                                            <strong>{{ getAccountTypeLabel(form.account_type) }}:</strong>
                                            {{ getAccountTypeDescription(form.account_type) }}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- Form Actions -->
                            <div class="flex items-center justify-between border-t pt-6">
                                <Link
                                    :href="route('accounts.show', account.id)"
                                    class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50 focus:ring-2 focus:ring-blue-500"
                                >
                                    Cancel
                                </Link>
                                <button
                                    type="submit"
                                    :disabled="form.processing || !form.isDirty"
                                    class="ml-3 inline-flex justify-center rounded-lg border border-transparent bg-blue-900 px-4 py-2 text-sm font-medium text-white shadow-md hover:bg-blue-800 focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    <svg
                                        v-if="form.processing"
                                        class="mr-3 -ml-1 h-5 w-5 animate-spin text-white"
                                        xmlns="http://www.w3.org/2000/svg"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                    >
                                        <circle
                                            class="opacity-25"
                                            cx="12"
                                            cy="12"
                                            r="10"
                                            stroke="currentColor"
                                            stroke-width="4"
                                        />
                                        <path
                                            class="opacity-75"
                                            fill="currentColor"
                                            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                                        />
                                    </svg>
                                    {{ form.processing ? 'Updating...' : 'Update Account' }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    account: Object,
    accountTypes: Object,
});

const form = useForm({
    account_type: props.account.account_type,
    is_active: props.account.is_active,
});

const formatCurrency = (amount) => {
    return new Intl.NumberFormat('en-KE', {
        style: 'currency',
        currency: 'KES',
    }).format(amount || 0);
};

const formatDate = (date) => {
    return new Date(date).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
    });
};

const getAccountTypeLabel = (type) => {
    const labels = {
        share_capital: 'Share Capital',
        share_deposits: 'Share Deposits',
    };
    return labels[type] || type;
};

const getAccountTypeDescription = (type) => {
    const descriptions = {
        share_capital:
            'Share Capital account - Paid once on registration and when purchasing shares from exiting members. Represents your ownership stake in the SACCO.',
        share_deposits:
            'Share Deposits account - For monthly share deposits. SEPU staff contributions are automatically deducted from payroll. Non-staff members can make deposits manually.',
    };
    return descriptions[type] || '';
};

const submit = () => {
    form.put(route('accounts.update', props.account.id));
};
</script>
