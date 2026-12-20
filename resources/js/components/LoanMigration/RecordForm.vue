<template>
    <form @submit.prevent="submit" class="space-y-6">
        <div v-if="form.errors.batch" class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">
            {{ form.errors.batch }}
        </div>

        <section :class="cardClass">
            <h2 :class="headingClass">Loan</h2>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label :class="labelClass">Borrower</label>
                    <MemberSelect
                        v-model="form.member_id"
                        :members="members"
                        placeholder="Search by member number or name"
                    />
                    <p v-if="form.errors.member_id" :class="errorClass">{{ form.errors.member_id }}</p>
                </div>

                <div>
                    <label :class="labelClass">Loan number</label>
                    <input v-model="form.loan_number" type="text" maxlength="50" :class="inputClass" />
                    <p v-if="form.errors.loan_number" :class="errorClass">{{ form.errors.loan_number }}</p>
                </div>

                <div>
                    <label :class="labelClass">Loan product</label>
                    <select v-model="form.loan_product_id" :class="inputClass">
                        <option value="" disabled>Select a product</option>
                        <option v-for="product in loanProducts" :key="product.id" :value="String(product.id)">
                            {{ product.name }}{{ product.code ? ` (${product.code})` : '' }}
                        </option>
                    </select>
                    <p v-if="form.errors.loan_product_id" :class="errorClass">{{ form.errors.loan_product_id }}</p>
                </div>

                <div>
                    <label :class="labelClass">Loan status</label>
                    <select v-model="form.loan_status" :class="inputClass">
                        <option value="active">Active</option>
                        <option value="cleared">Cleared</option>
                    </select>
                    <p v-if="form.errors.loan_status" :class="errorClass">{{ form.errors.loan_status }}</p>
                </div>

                <div class="flex items-center gap-2 md:col-span-2">
                    <input
                        id="is_top_up"
                        v-model="form.is_top_up"
                        type="checkbox"
                        class="h-4 w-4 rounded border-slate-300"
                    />
                    <label for="is_top_up" class="text-sm text-slate-700 dark:text-slate-200"
                        >This loan is a top-up of an earlier loan</label
                    >
                </div>

                <div v-if="form.is_top_up" class="md:col-span-2">
                    <label :class="labelClass">Parent loan number</label>
                    <input v-model="form.parent_loan_number" type="text" maxlength="50" :class="inputClass" />
                    <p v-if="form.errors.parent_loan_number" :class="errorClass">
                        {{ form.errors.parent_loan_number }}
                    </p>
                </div>
            </div>
        </section>

        <section :class="cardClass">
            <h2 :class="headingClass">Terms and balances</h2>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div v-for="field in fields" :key="field.key">
                    <label :class="labelClass">{{ field.label }}</label>
                    <input
                        v-model="form[field.key]"
                        :type="field.type"
                        :step="field.step"
                        :min="field.min"
                        :disabled="isCleared && lockedWhenCleared.includes(field.key)"
                        :class="[inputClass, 'disabled:opacity-60']"
                    />
                    <p v-if="field.hint" class="mt-1 text-xs text-slate-500">{{ field.hint }}</p>
                    <p v-if="form.errors[field.key]" :class="errorClass">{{ form.errors[field.key] }}</p>
                </div>
            </div>
        </section>

        <section v-if="!isCleared" :class="cardClass">
            <div class="mb-3 flex items-center justify-between">
                <h2 :class="headingClass">Guarantors</h2>
                <button
                    v-if="form.guarantors.length < maxGuarantors"
                    type="button"
                    class="rounded-xl bg-slate-100 px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-200"
                    @click="addGuarantor"
                >
                    Add guarantor
                </button>
            </div>

            <p class="mb-3 text-xs text-slate-500">
                Optional. Each guarantor's deposits are locked for the amount while the loan is open. The guarantor must
                have enough free deposits, and the total cannot exceed the outstanding balance.
            </p>

            <p v-if="!form.guarantors.length" class="text-sm text-slate-500">No guarantors listed.</p>

            <div
                v-for="(row, index) in form.guarantors"
                :key="index"
                class="mb-3 grid grid-cols-1 gap-3 md:grid-cols-[2fr_1fr_auto]"
            >
                <div>
                    <MemberSelect v-model="row.member_id" :members="members" placeholder="Search guarantor" />
                    <p v-if="form.errors[`guarantors.${index}.member_id`]" :class="errorClass">
                        {{ form.errors[`guarantors.${index}.member_id`] }}
                    </p>
                </div>
                <div>
                    <input
                        v-model="row.amount"
                        type="number"
                        step="0.01"
                        min="0.01"
                        placeholder="Amount (KES)"
                        :class="inputClass"
                    />
                    <p v-if="form.errors[`guarantors.${index}.amount`]" :class="errorClass">
                        {{ form.errors[`guarantors.${index}.amount`] }}
                    </p>
                </div>
                <button
                    type="button"
                    class="rounded-xl px-3 py-2 text-sm text-rose-600 hover:bg-rose-50"
                    @click="removeGuarantor(index)"
                >
                    Remove
                </button>
            </div>

            <p v-if="form.errors.guarantors" :class="errorClass">{{ form.errors.guarantors }}</p>
        </section>

        <section :class="cardClass">
            <label :class="labelClass">Remarks</label>
            <textarea v-model="form.remarks" rows="3" maxlength="1000" :class="inputClass"></textarea>
            <p v-if="form.errors.remarks" :class="errorClass">{{ form.errors.remarks }}</p>
        </section>

        <div class="flex justify-end gap-3">
            <Link
                :href="route('loan-migration.records.index', batch.id)"
                class="rounded-xl bg-slate-100 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-200"
            >
                Cancel
            </Link>
            <button
                type="submit"
                :disabled="form.processing"
                class="rounded-xl bg-orange-500 px-5 py-2 text-sm font-semibold text-white shadow hover:bg-orange-600 disabled:opacity-50"
            >
                {{ form.processing ? 'Saving...' : record ? 'Save changes' : 'Add record' }}
            </button>
        </div>
    </form>
</template>

<script setup lang="ts">
import MemberSelect from '@/components/LoanMigration/MemberSelect.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';

interface Member {
    id: number;
    member_number: string;
    name: string;
}

interface LoanProduct {
    id: number;
    name: string;
    code?: string | null;
    interest_rate?: number | string | null;
}

interface MigrationRecord {
    id: number;
    member_id: number;
    loan_number: string;
    loan_product_id: number;
    original_loan_amount: number | string;
    date_disbursed: string;
    interest_rate: number | string;
    repayment_period: number | string;
    remaining_period: number | string;
    outstanding_balance: number | string;
    total_amount_paid: number | string;
    last_repayment_date?: string | null;
    next_due_date?: string | null;
    loan_status: string;
    is_top_up: boolean;
    parent_loan_number?: string | null;
    remarks?: string | null;
    guarantors?: { guarantor_member_id: number | null; amount: number | string }[];
}

const props = defineProps<{
    batch: { id: number; batch_number: string };
    record?: MigrationRecord | null;
    members: Member[];
    loanProducts: LoanProduct[];
}>();

const maxGuarantors = 5;
const lockedWhenCleared = ['outstanding_balance', 'remaining_period'];

const cardClass =
    'rounded-3xl border border-slate-200/70 bg-white/90 p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900/80';
const headingClass = 'mb-3 text-base font-semibold text-slate-900 dark:text-white';
const labelClass = 'mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200';
const inputClass =
    'w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950';
const errorClass = 'mt-1 text-xs text-rose-600';

const fields = [
    { key: 'original_loan_amount', label: 'Original loan amount (KES)', type: 'number', step: '0.01', min: '0.01' },
    { key: 'date_disbursed', label: 'Date disbursed', type: 'date' },
    { key: 'interest_rate', label: 'Annual interest rate (%)', type: 'number', step: '0.0001', min: '0' },
    { key: 'repayment_period', label: 'Repayment period (months)', type: 'number', step: '1', min: '1' },
    { key: 'remaining_period', label: 'Remaining period (months)', type: 'number', step: '1', min: '0' },
    { key: 'total_amount_paid', label: 'Total amount paid (KES)', type: 'number', step: '0.01', min: '0' },
    {
        key: 'outstanding_balance',
        label: 'Outstanding principal (KES)',
        type: 'number',
        step: '0.01',
        min: '0',
        hint: 'Principal still owed. Interest on the remaining term is calculated from this.',
    },
    { key: 'last_repayment_date', label: 'Last repayment date', type: 'date' },
    { key: 'next_due_date', label: 'Next due date', type: 'date' },
] as const;

const dateValue = (value?: string | null) => (value ? String(value).slice(0, 10) : '');
const textValue = (value?: number | string | null) => (value === null || value === undefined ? '' : String(value));

const form = useForm({
    member_id: props.record ? props.record.member_id : ('' as number | string),
    loan_number: props.record?.loan_number ?? '',
    loan_product_id: props.record ? String(props.record.loan_product_id) : '',
    loan_status: props.record?.loan_status ?? 'active',
    is_top_up: props.record?.is_top_up ?? false,
    parent_loan_number: props.record?.parent_loan_number ?? '',
    original_loan_amount: textValue(props.record?.original_loan_amount),
    date_disbursed: dateValue(props.record?.date_disbursed),
    interest_rate: textValue(props.record?.interest_rate),
    repayment_period: textValue(props.record?.repayment_period),
    remaining_period: textValue(props.record?.remaining_period),
    total_amount_paid: textValue(props.record?.total_amount_paid),
    outstanding_balance: textValue(props.record?.outstanding_balance),
    last_repayment_date: dateValue(props.record?.last_repayment_date),
    next_due_date: dateValue(props.record?.next_due_date),
    remarks: props.record?.remarks ?? '',
    guarantors: (props.record?.guarantors ?? []).map((guarantor) => ({
        member_id: (guarantor.guarantor_member_id ?? '') as number | string,
        amount: textValue(guarantor.amount),
    })),
});

const isCleared = computed(() => form.loan_status === 'cleared');

watch(isCleared, (cleared) => {
    if (cleared) {
        form.outstanding_balance = '0';
        form.remaining_period = '0';
        form.guarantors = [];
    }
});

watch(
    () => form.loan_product_id,
    (id) => {
        const product = props.loanProducts.find((item) => String(item.id) === String(id));

        if (!form.interest_rate && product?.interest_rate !== null && product?.interest_rate !== undefined) {
            form.interest_rate = String(product.interest_rate);
        }
    },
);

function addGuarantor() {
    form.guarantors.push({ member_id: '', amount: '' });
}

function removeGuarantor(index: number) {
    form.guarantors.splice(index, 1);
}

function submit() {
    form.transform((data) => ({
        ...data,
        parent_loan_number: data.is_top_up ? data.parent_loan_number : '',
        guarantors: isCleared.value ? [] : data.guarantors.filter((row) => row.member_id && row.amount),
    }));

    if (props.record) {
        form.put(route('loan-migration.records.update', [props.batch.id, props.record.id]));

        return;
    }

    form.post(route('loan-migration.records.store', props.batch.id));
}
</script>
