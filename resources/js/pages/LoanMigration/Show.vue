<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="`Migration ${batch.batch_number}`" />

        <div class="mx-auto max-w-6xl space-y-6 p-4 sm:p-6">
            <div
                v-if="banner"
                class="rounded-2xl border px-5 py-3 text-sm"
                :class="
                    banner.error
                        ? 'border-rose-200 bg-rose-50 text-rose-700'
                        : 'border-emerald-200 bg-emerald-50 text-emerald-700'
                "
            >
                {{ banner.text }}
            </div>

            <section
                class="rounded-3xl bg-gradient-to-br from-slate-950 via-blue-950 to-slate-900 p-6 shadow-xl sm:p-8"
            >
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 class="text-2xl font-bold tracking-tight text-white sm:text-3xl">
                            {{ batch.batch_number }}
                        </h1>
                        <p v-if="batch.description" class="mt-1 text-sm text-slate-300">{{ batch.description }}</p>
                    </div>
                    <span class="w-fit rounded-full px-4 py-1.5 text-sm font-semibold" :class="statusClass">{{
                        statusLabel
                    }}</span>
                </div>

                <ol class="mt-6 grid grid-cols-2 gap-2 sm:grid-cols-6">
                    <li
                        v-for="(step, index) in steps"
                        :key="step.key"
                        class="rounded-xl px-3 py-2 text-center text-xs font-medium"
                        :class="index <= stepIndex ? 'bg-orange-500 text-white' : 'bg-white/10 text-slate-300'"
                    >
                        {{ step.label }}
                    </li>
                </ol>
            </section>

            <section
                v-if="batch.status === 'rejected'"
                class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-200"
            >
                <p class="font-semibold">This batch was rejected.</p>
                <p v-if="batch.remarks" class="mt-1">{{ batch.remarks }}</p>
                <p class="mt-1">Create a new batch to resubmit the loans.</p>
            </section>

            <section class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                <div v-for="card in countCards" :key="card.label" :class="cardClass">
                    <p class="text-sm text-slate-500 dark:text-slate-400">{{ card.label }}</p>
                    <p class="mt-1 text-2xl font-bold text-slate-900 dark:text-white">{{ card.value }}</p>
                </div>
            </section>

            <section class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div v-for="card in amountCards" :key="card.label" :class="cardClass">
                    <p class="text-sm text-slate-500 dark:text-slate-400">{{ card.label }}</p>
                    <p class="mt-1 text-xl font-bold text-slate-900 dark:text-white">KES {{ money(card.value) }}</p>
                </div>
            </section>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <section :class="cardClass">
                    <h2 class="mb-3 text-base font-semibold text-slate-900 dark:text-white">Actions</h2>

                    <div class="flex flex-wrap gap-3">
                        <Link :href="route('loan-migration.records.index', batch.id)" :class="secondaryButton"
                            >View records</Link
                        >
                        <a :href="route('loan-migration.export', batch.id)" :class="secondaryButton">Export</a>
                        <a :href="route('loan-migration.template.download')" :class="secondaryButton"
                            >Download template</a
                        >
                        <Link
                            v-if="batch.invalid_records > 0"
                            :href="route('loan-migration.validation-errors', batch.id)"
                            :class="warnButton"
                        >
                            View errors ({{ batch.invalid_records }})
                        </Link>
                    </div>

                    <div v-if="isEditable && can.capture" class="mt-4 flex flex-wrap gap-3">
                        <Link :href="route('loan-migration.records.create', batch.id)" :class="secondaryButton"
                            >Add record</Link
                        >
                        <Link :href="route('loan-migration.import', batch.id)" :class="secondaryButton"
                            >Import spreadsheet</Link
                        >
                        <button
                            type="button"
                            :disabled="working || batch.total_records === 0"
                            :class="primaryButton"
                            @click="validateBatch"
                        >
                            {{ working ? 'Validating...' : 'Validate batch' }}
                        </button>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-3">
                        <button
                            v-if="batch.status === 'validated' && can.capture"
                            type="button"
                            :class="primaryButton"
                            @click="openDialog('submit')"
                        >
                            Submit for verification
                        </button>
                        <button
                            v-if="batch.status === 'submitted' && can.verify"
                            type="button"
                            :class="primaryButton"
                            @click="openDialog('verify')"
                        >
                            Verify accounts
                        </button>
                        <button
                            v-if="batch.status === 'accounts_verified' && can.approve"
                            type="button"
                            :class="primaryButton"
                            @click="openDialog('approve')"
                        >
                            Approve
                        </button>
                        <button
                            v-if="batch.status === 'approved' && can.process"
                            type="button"
                            :class="primaryButton"
                            @click="openDialog('process')"
                        >
                            Process batch
                        </button>
                        <button
                            v-if="['submitted', 'accounts_verified'].includes(batch.status) && can.reject"
                            type="button"
                            class="rounded-xl border border-rose-300 px-4 py-2 text-sm font-medium text-rose-700 hover:bg-rose-50"
                            @click="openDialog('reject')"
                        >
                            Reject
                        </button>
                    </div>

                    <p v-if="waitingNote" class="mt-4 text-sm text-slate-500 dark:text-slate-400">{{ waitingNote }}</p>
                    <p v-if="batch.status === 'processed'" class="mt-4 text-sm text-emerald-700 dark:text-emerald-300">
                        All approved records have been turned into loans with their schedules, ledger entries and
                        guarantor locks.
                    </p>
                </section>

                <section :class="cardClass">
                    <h2 class="mb-3 text-base font-semibold text-slate-900 dark:text-white">History</h2>
                    <dl class="space-y-2 text-sm">
                        <div v-for="row in history" :key="row.label" class="flex justify-between gap-4">
                            <dt class="text-slate-500 dark:text-slate-400">{{ row.label }}</dt>
                            <dd class="text-right font-medium text-slate-900 dark:text-white">{{ row.value }}</dd>
                        </div>
                    </dl>
                </section>
            </div>
        </div>

        <div v-if="dialog" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4">
            <div class="w-full max-w-lg rounded-3xl bg-white p-6 shadow-2xl dark:bg-slate-900">
                <h2 class="text-xl font-bold text-slate-900 dark:text-white">{{ dialogs[dialog].title }}</h2>
                <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ dialogs[dialog].text }}</p>

                <textarea
                    v-if="dialogs[dialog].field"
                    v-model="note"
                    rows="3"
                    class="mt-4 w-full rounded-2xl border p-3 text-sm dark:border-slate-700 dark:bg-slate-950"
                    :placeholder="dialogs[dialog].placeholder"
                ></textarea>
                <p v-if="dialogError" class="mt-1 text-sm text-rose-600">{{ dialogError }}</p>

                <div class="mt-5 flex justify-end gap-3">
                    <button type="button" class="rounded-xl border px-4 py-2 text-sm" @click="closeDialog">
                        Cancel
                    </button>
                    <button
                        type="button"
                        :disabled="working || (dialog === 'reject' && note.trim().length < 5)"
                        class="rounded-xl px-5 py-2 text-sm font-semibold text-white disabled:opacity-50"
                        :class="
                            dialog === 'reject' ? 'bg-rose-600 hover:bg-rose-700' : 'bg-orange-500 hover:bg-orange-600'
                        "
                        @click="runStep"
                    >
                        {{ working ? 'Working...' : dialogs[dialog].button }}
                    </button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

type Step = 'submit' | 'verify' | 'approve' | 'reject' | 'process';

const props = defineProps<{
    batch: any;
    can: { capture: boolean; verify: boolean; approve: boolean; reject: boolean; process: boolean };
}>();

const page = usePage<any>();

const cardClass =
    'rounded-3xl border border-slate-200/70 bg-white/90 p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900/80';
const primaryButton =
    'rounded-xl bg-orange-500 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-orange-600 disabled:opacity-50';
const secondaryButton =
    'rounded-xl bg-slate-100 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-200';
const warnButton = 'rounded-xl bg-amber-100 px-4 py-2 text-sm font-medium text-amber-800 hover:bg-amber-200';

const steps = [
    { key: 'draft', label: 'Capture' },
    { key: 'validated', label: 'Validated' },
    { key: 'submitted', label: 'Submitted' },
    { key: 'accounts_verified', label: 'Verified' },
    { key: 'approved', label: 'Approved' },
    { key: 'processed', label: 'Processed' },
];

const stepByStatus: Record<string, number> = {
    draft: 0,
    validating: 0,
    validation_failed: 0,
    rejected: 0,
    validated: 1,
    submitted: 2,
    accounts_verified: 3,
    approved: 4,
    processed: 5,
};

const labelByStatus: Record<string, string> = {
    draft: 'Draft',
    validating: 'Validating',
    validation_failed: 'Validation failed',
    validated: 'Validated',
    submitted: 'Submitted',
    accounts_verified: 'Accounts verified',
    approved: 'Approved',
    rejected: 'Rejected',
    processed: 'Processed',
};

const dialogs: Record<
    Step,
    {
        title: string;
        text: string;
        button: string;
        route: string;
        field: 'remarks' | 'reason' | null;
        placeholder?: string;
    }
> = {
    submit: {
        title: 'Submit for verification',
        text: 'An Accounts Officer will check the figures. The records cannot be edited after this.',
        button: 'Submit',
        route: 'loan-migration.submit',
        field: 'remarks',
        placeholder: 'Remarks (optional)',
    },
    verify: {
        title: 'Verify accounts',
        text: 'Confirm that the balances and amounts in this batch are financially accurate.',
        button: 'Verify',
        route: 'loan-migration.verify-accounts',
        field: 'remarks',
        placeholder: 'Remarks (optional)',
    },
    approve: {
        title: 'Approve batch',
        text: 'Approval allows the batch to be processed into loans.',
        button: 'Approve',
        route: 'loan-migration.approve',
        field: 'remarks',
        placeholder: 'Remarks (optional)',
    },
    reject: {
        title: 'Reject batch',
        text: 'The batch is turned down and cannot be processed. Give the reason.',
        button: 'Reject',
        route: 'loan-migration.reject',
        field: 'reason',
        placeholder: 'Reason for rejection (at least 5 characters)',
    },
    process: {
        title: 'Process batch',
        text: 'This creates the loans, their remaining repayment schedules, the opening ledger entries and the guarantor locks. Records that fail are reported and can be corrected.',
        button: 'Process now',
        route: 'loan-migration.process',
        field: null,
    },
};

const dialog = ref<Step | null>(null);
const note = ref('');
const dialogError = ref('');
const working = ref(false);

const stepIndex = computed(() => stepByStatus[props.batch.status] ?? 0);
const statusLabel = computed(() => labelByStatus[props.batch.status] ?? props.batch.status);
const isEditable = computed(() => ['draft', 'validation_failed'].includes(props.batch.status));

const statusClass = computed(() => {
    if (props.batch.status === 'rejected' || props.batch.status === 'validation_failed')
        return 'bg-rose-100 text-rose-800';
    if (props.batch.status === 'processed') return 'bg-emerald-100 text-emerald-800';

    return 'bg-blue-100 text-blue-800';
});

const banner = computed(() => {
    const error = page.props.errors?.batch;
    const success = page.props.flash?.success;

    if (error) return { error: true, text: error };
    if (success) return { error: false, text: success };

    return null;
});

const countCards = computed(() => [
    { label: 'Records', value: props.batch.total_records },
    { label: 'Valid', value: props.batch.valid_records },
    { label: 'Invalid', value: props.batch.invalid_records },
    { label: 'Processed', value: props.batch.processed_records },
]);

const amountCards = computed(() => [
    { label: 'Original loan amounts', value: props.batch.total_original_amount },
    { label: 'Total paid', value: props.batch.total_amount_paid },
    { label: 'Outstanding balance', value: props.batch.total_outstanding_balance },
]);

const waitingNote = computed(() => {
    const { status } = props.batch;

    if (status === 'submitted' && !props.can.verify) {
        return 'Waiting for an Accounts Officer to verify. The person who created or submitted the batch cannot do this step.';
    }

    if (status === 'accounts_verified' && !props.can.approve) {
        return 'Waiting for approval by an admin or loan officer who did not create, submit or verify the batch.';
    }

    if (status === 'approved' && !props.can.process) {
        return 'Waiting for an admin or loan officer to process the batch.';
    }

    return '';
});

const history = computed(() => [
    { label: 'Created', value: `${props.batch.creator?.name ?? '—'}` },
    { label: 'Submitted', value: stamp(props.batch.submitter?.name, props.batch.submitted_at) },
    { label: 'Verified', value: stamp(props.batch.verifier?.name, props.batch.verified_at) },
    { label: 'Approved', value: stamp(props.batch.approver?.name, props.batch.approved_at) },
    { label: 'Processed', value: props.batch.processed_at ? formatDate(props.batch.processed_at) : '—' },
]);

const breadcrumbs = [
    { title: 'Loan Migration', href: route('loan-migration.index') },
    { title: props.batch.batch_number },
];

function money(value: number | string | null | undefined) {
    return new Intl.NumberFormat('en-KE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(
        Number(value ?? 0),
    );
}

function formatDate(value: string) {
    return new Date(value).toLocaleString('en-KE', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

function stamp(name?: string, at?: string | null) {
    return name && at ? `${name}, ${formatDate(at)}` : '—';
}

function validateBatch() {
    working.value = true;
    router.post(
        route('loan-migration.validate', props.batch.id),
        {},
        { preserveScroll: true, onFinish: () => (working.value = false) },
    );
}

function openDialog(step: Step) {
    note.value = '';
    dialogError.value = '';
    dialog.value = step;
}

function closeDialog() {
    dialog.value = null;
}

function runStep() {
    if (!dialog.value) return;

    const config = dialogs[dialog.value];
    working.value = true;
    dialogError.value = '';

    router.post(route(config.route, props.batch.id), config.field ? { [config.field]: note.value } : {}, {
        preserveScroll: true,
        onSuccess: closeDialog,
        onError: (errors) => {
            if (errors.reason || errors.remarks) {
                dialogError.value = errors.reason ?? errors.remarks;

                return;
            }

            closeDialog();
        },
        onFinish: () => (working.value = false),
    });
}
</script>
