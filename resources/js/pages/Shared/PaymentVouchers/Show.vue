<template>
    <Head :title="`Voucher ${voucher.voucher_number}`" />

    <AppLayout :breadcrumbs="[{ title: 'Vouchers', href: '/vouchers' }, { title: `${voucher.voucher_number}` }]">
        <div ref="flashBox" class="mx-auto mt-4 max-w-3xl px-4">
            <transition
                enter-active-class="transition ease-out duration-300"
                enter-from-class="opacity-0 -translate-y-2"
                enter-to-class="opacity-100 translate-y-0"
                leave-active-class="transition ease-in duration-200"
                leave-from-class="opacity-100 translate-y-0"
                leave-to-class="opacity-0 -translate-y-2"
            >
                <div
                    v-if="flashMessage"
                    class="flex gap-3"
                    :class="[
                        flashType === 'success'
                            ? 'border border-green-200 bg-green-50 text-green-700'
                            : 'border border-red-200 bg-red-50 text-red-700',
                        'mb-4 flex items-center rounded-md p-4 shadow',
                    ]"
                >
                    <component
                        :is="flashType === 'success' ? CheckCircle : AlertCircle"
                        class="h-5 w-5"
                        :class="flashType === 'success' ? 'text-green-600' : 'text-red-600'"
                    />
                    <p class="ml-3 text-sm">{{ flashMessage }}</p>
                    <button
                        type="button"
                        class="ml-auto text-gray-500 hover:text-gray-700"
                        @click="flashMessage = null"
                    >
                        ✕
                    </button>
                </div>
            </transition>
        </div>
        <div
            class="mx-4 mb-8 flex flex-col gap-4 rounded-xl bg-[#0A2342] px-5 py-5 text-white shadow md:flex-row md:items-center md:justify-between"
        >
            <div>
                <h1 class="text-2xl font-semibold">Payment Voucher • {{ voucher.voucher_number }}</h1>
                <p class="mt-1 text-sm opacity-80">
                    Created on {{ formatDate(voucher.created_at) }} by
                    <span class="font-medium">{{ voucher.creator?.name || '—' }}</span>
                </p>
            </div>

            <div class="flex items-center gap-3">
                <Link
                    :href="route('vouchers.index')"
                    class="inline-flex items-center gap-2 rounded-lg bg-white px-3 py-2 text-[#0A2342] shadow-sm hover:opacity-95"
                >
                    <ArrowLeft class="h-4 w-4" /> Back
                </Link>

                <div class="relative" ref="actionsRoot">
                    <button
                        @click="toggleActionsMenu"
                        class="inline-flex items-center gap-2 rounded-lg bg-[#FB8500] px-3 py-2 text-white shadow hover:brightness-95"
                    >
                        <Cog class="h-4 w-4" />
                        Actions
                        <ChevronDown class="h-4 w-4" />
                    </button>

                    <transition name="fade">
                        <div
                            v-if="showActionsMenu"
                            class="absolute right-0 z-40 mt-2 w-56 rounded-lg border bg-white shadow-lg"
                        >
                            <div class="py-2">
                                <Link
                                    v-if="canEdit"
                                    :href="route('vouchers.edit', voucher.id)"
                                    class="flex items-center gap-2 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50"
                                >
                                    <Pencil class="h-4 w-4" /> Edit Voucher
                                </Link>

                                <button
                                    v-if="voucher.status === 'pending'"
                                    @click="submitVoucher"
                                    class="flex w-full items-center gap-2 px-4 py-2 text-left text-sm text-slate-700 hover:bg-slate-50"
                                >
                                    <Paperclip class="h-4 w-4" /> Submit for Approval
                                </button>

                                <button
                                    @click="duplicateVoucher"
                                    class="inline-flex w-full items-center justify-center gap-2 rounded border border-slate-600 bg-slate-500 px-3 py-2 text-white hover:brightness-95"
                                >
                                    <Files class="h-4 w-4" />
                                    <span>{{ isDuplicating ? 'Duplicating...' : 'Duplicate' }}</span>
                                </button>

                                <button
                                    @click="downloadPDF"
                                    class="inline-flex w-full items-center justify-center gap-2 rounded border border-slate-600 bg-slate-500 px-3 py-2 text-white hover:brightness-95"
                                >
                                    <WindArrowDown class="h-4 w-4" />
                                    <span>{{ isExporting ? 'Generating PDF...' : 'Print' }}</span>
                                </button>

                                <button
                                    v-if="canDelete"
                                    @click="confirmDeleteVoucher"
                                    class="flex w-full items-center gap-2 px-4 py-2 text-left text-sm text-red-600 hover:bg-red-50"
                                >
                                    <Trash class="h-4 w-4" /> Delete Voucher
                                </button>
                            </div>
                        </div>
                    </transition>
                </div>
            </div>
        </div>

        <div class="mx-auto max-w-6xl space-y-6 pb-12">
            <div v-if="voucher.status === 'rejected'" class="rounded-lg border-l-4 border-red-500 bg-red-50 p-4">
                <div class="flex items-start gap-3">
                    <OctagonAlert class="h-5 w-5 text-red-600" />
                    <div>
                        <p class="font-medium text-red-800">Voucher Rejected</p>
                        <p class="mt-1 text-sm text-red-700">{{ voucher.rejection_reason || 'No reason provided' }}</p>
                    </div>
                </div>
            </div>

            <div v-if="voucher.status === 'cancelled'" class="rounded-lg border-l-4 border-gray-300 bg-gray-50 p-4">
                <div class="flex items-start gap-3">
                    <CircleX class="h-5 w-5 text-gray-600" />
                    <div>
                        <p class="font-medium text-slate-800">Voucher Cancelled</p>
                        <p class="mt-1 text-sm text-slate-700">
                            {{ voucher.rejection_reason || 'No reason provided' }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div class="space-y-6 lg:col-span-2">
                    <section class="rounded-xl border bg-white p-5 shadow">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h2 class="text-lg font-semibold text-[#0A2342]">Voucher Details</h2>
                                <p class="mt-1 text-sm text-slate-600">Core information and context</p>
                            </div>

                            <div>
                                <span
                                    :class="statusBadgeClass"
                                    class="inline-flex items-center rounded-full px-3 py-1 text-sm font-medium"
                                >
                                    {{ formatStatus(voucher.status) }}
                                </span>
                            </div>
                        </div>

                        <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <dt class="text-xs text-slate-500">Voucher Number</dt>
                                <dd class="mt-1 font-medium text-slate-800">{{ voucher.voucher_number }}</dd>
                            </div>

                            <div>
                                <dt class="text-xs text-slate-500">Type</dt>
                                <dd class="mt-1 inline-flex items-center gap-2">
                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-800">
                                        {{ formatVoucherType(voucher.voucher_type) }}
                                    </span>
                                </dd>
                            </div>

                            <div>
                                <dt class="text-xs text-slate-500">Amount</dt>
                                <dd class="mt-1 text-lg font-semibold text-[#0A2342]">
                                    {{ formatCurrency(voucher.amount) }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-xs text-slate-500">Purpose</dt>
                                <dd class="mt-1 text-sm text-slate-800">{{ voucher.purpose || '—' }}</dd>
                            </div>

                            <div v-if="voucher.description" class="md:col-span-2">
                                <dt class="text-xs text-slate-500">Description</dt>
                                <dd class="mt-1 text-sm text-slate-700">{{ voucher.description }}</dd>
                            </div>
                        </div>
                    </section>

                    <section class="rounded-xl border bg-white p-5 shadow">
                        <h3 class="text-md font-semibold text-[#0A2342]">Payee Information</h3>
                        <div class="mt-3 grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <dt class="text-xs text-slate-500">Name</dt>
                                <dd class="mt-1 font-medium text-slate-800">
                                    {{ voucher.payee_name || '—' }}
                                </dd>
                            </div>

                            <div v-if="voucher.payee_phone">
                                <dt class="text-xs text-slate-500">Phone</dt>
                                <dd class="mt-1 text-slate-800">{{ voucher.payee_phone }}</dd>
                            </div>

                            <div v-if="voucher.payeeMember?.membership_id">
                                <dt class="text-xs text-slate-500">Membership ID</dt>
                                <dd class="mt-1 text-slate-800">{{ voucher.payeeMember.membership_id }}</dd>
                            </div>
                        </div>
                    </section>

                    <section class="rounded-xl border bg-white p-5 shadow">
                        <h3 class="text-md font-semibold text-[#0A2342]">Payment Instructions</h3>

                        <div class="mt-3 grid grid-cols-1 gap-4 text-sm md:grid-cols-2">
                            <div>
                                <dt class="text-slate-500">Payment Type</dt>
                                <dd class="font-medium">
                                    {{ voucher.payment_type ? voucher.payment_type.toUpperCase() : '—' }}
                                </dd>
                            </div>

                            <template v-if="voucher.payment_type === 'mpesa'">
                                <div>
                                    <dt class="text-slate-500">M-Pesa Number</dt>
                                    <dd class="font-medium">{{ voucher.payment_phone || '—' }}</dd>
                                </div>
                            </template>

                            <template v-if="voucher.payment_type === 'bank'">
                                <div>
                                    <dt class="text-slate-500">Bank</dt>
                                    <dd class="font-medium">{{ voucher.bank_name || '—' }}</dd>
                                </div>

                                <div>
                                    <dt class="text-slate-500">Account Number</dt>
                                    <dd class="font-medium">{{ voucher.payment_account || '—' }}</dd>
                                </div>
                            </template>
                        </div>
                    </section>

                    <section
                        v-if="voucher.status === 'paid'"
                        class="rounded-xl border-l-4 border-blue-500 bg-blue-50 p-5"
                    >
                        <h3 class="font-semibold text-[#0A2342]">Payment Details</h3>

                        <div class="mt-3 grid grid-cols-1 gap-4 text-sm md:grid-cols-2">
                            <div>
                                <dt class="text-slate-500">Paid By</dt>
                                <dd class="font-medium">{{ voucher.payer?.name || '—' }}</dd>
                            </div>

                            <div>
                                <dt class="text-slate-500">Payment Date</dt>
                                <dd class="font-medium">{{ formatDate(voucher.payment_date) }}</dd>
                            </div>

                            <div class="md:col-span-2">
                                <dt class="text-slate-500">Amount Paid</dt>
                                <dd class="text-lg font-semibold">{{ formatCurrency(voucher.amount) }}</dd>
                            </div>
                        </div>
                    </section>

                    <section v-if="voucher.budget_item || voucher.loan" class="rounded-xl border bg-white p-5 shadow">
                        <h3 class="text-md font-semibold text-[#0A2342]">Budget & Loan</h3>
                        <div class="mt-3 grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div v-if="voucher.budget_item">
                                <dt class="text-xs text-slate-500">Budget Item</dt>
                                <dd class="mt-1 text-slate-800">
                                    {{ voucher.budget_item.item_name }}
                                    <div class="text-xs text-slate-500">
                                        Budget: {{ voucher.budget_item.budget?.title || '—' }}
                                    </div>
                                </dd>
                            </div>

                            <div v-if="voucher.loan">
                                <dt class="text-xs text-slate-500">Loan</dt>
                                <dd class="mt-1 text-slate-800">
                                    {{ voucher.loan.loan_number }}
                                    <div class="text-xs text-slate-500">
                                        Member: {{ voucher.loan.member?.first_name }}
                                        {{ voucher.loan.member?.last_name }}
                                        <span v-if="voucher.loan.member?.membership_id"
                                            >• ID: {{ voucher.loan.member.membership_id }}</span
                                        >
                                    </div>
                                </dd>
                            </div>
                        </div>
                    </section>

                    <section
                        v-if="voucher.supporting_documents && voucher.supporting_documents.length"
                        class="rounded-xl border bg-white p-5 shadow"
                    >
                        <div class="flex items-center justify-between">
                            <h3 class="text-md font-semibold text-[#0A2342]">Supporting Documents</h3>

                            <div v-if="canEdit && voucher.status === 'pending'">
                                <label
                                    class="inline-flex cursor-pointer items-center gap-2 rounded bg-slate-100 px-3 py-2 text-slate-800 hover:bg-slate-200"
                                >
                                    Upload More
                                    <input
                                        type="file"
                                        ref="fileInput"
                                        multiple
                                        accept=".pdf,.doc,.docx,.jpg,.jpeg,.png"
                                        class="hidden"
                                        @change="uploadAdditionalDocuments"
                                    />
                                </label>
                            </div>
                        </div>

                        <div class="mt-4 space-y-3">
                            <div
                                v-for="(doc, idx) in voucher.supporting_documents"
                                :key="idx"
                                class="flex items-center justify-between rounded bg-slate-50 p-3"
                            >
                                <div class="flex items-center gap-3">
                                    <File class="h-6 w-6 text-slate-400" />
                                    <div>
                                        <p class="font-medium text-slate-800">{{ doc.name }}</p>
                                        <p class="text-xs text-slate-500">
                                            {{ formatFileSize(doc.size) }} • Uploaded {{ formatDate(doc.uploaded_at) }}
                                        </p>
                                    </div>
                                </div>

                                <div class="flex items-center gap-3">
                                    <button
                                        @click="downloadDocument(doc)"
                                        class="text-[#0A2342] hover:underline"
                                        title="Download"
                                    >
                                        <WindArrowDown class="h-4 w-4" />
                                    </button>

                                    <button
                                        v-if="canEdit && voucher.status === 'pending'"
                                        @click="confirmDeleteDocument(doc)"
                                        class="text-red-600 hover:underline"
                                        title="Delete"
                                    >
                                        <Trash class="h-4 w-4" />
                                    </button>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>

                <aside class="space-y-6">
                    <div class="rounded-xl border bg-white p-4 shadow">
                        <h4 class="font-semibold text-[#0A2342]">Quick Actions</h4>

                        <div class="mt-3 space-y-2">
                            <button
                                v-if="canApprove && voucher.status === 'pending'"
                                @click="showApproveModal = true"
                                class="inline-flex w-full items-center justify-center gap-2 rounded bg-green-600 px-3 py-2 text-white hover:brightness-95"
                            >
                                <CheckCircle class="h-4 w-4" /> Approve
                            </button>

                            <button
                                v-if="canApprove && voucher.status === 'pending'"
                                @click="showRejectModal = true"
                                class="inline-flex w-full items-center justify-center gap-2 rounded bg-red-600 px-3 py-2 text-white hover:brightness-95"
                            >
                                <EyeClosed class="h-4 w-4" /> Reject
                            </button>

                            <button
                                v-if="canPay && voucher.status === 'approved'"
                                @click="showPaymentModal = true"
                                class="inline-flex w-full items-center justify-center gap-2 rounded bg-[#0A2342] px-3 py-2 text-white hover:brightness-95"
                            >
                                <BanknoteIcon class="h-4 w-4" /> Process Payment
                            </button>

                            <button
                                @click="duplicateVoucher"
                                class="inline-flex w-full items-center justify-center gap-2 rounded bg-slate-600 px-3 py-2 text-white hover:brightness-95"
                            >
                                <Files class="h-4 w-4" />
                                {{ isDuplicating ? 'Duplicating...' : 'Duplicate (New Voucher)' }}
                            </button>

                            <button
                                @click="downloadPDF"
                                class="inline-flex w-full items-center justify-center gap-2 rounded bg-slate-600 px-3 py-2 text-white hover:brightness-95"
                            >
                                <WindArrowDown class="h-4 w-4" /> Print
                            </button>

                            <button
                                v-if="canDelete"
                                @click="confirmDeleteVoucher"
                                class="inline-flex w-full items-center justify-center gap-2 rounded bg-red-600 px-3 py-2 text-white hover:brightness-95"
                            >
                                <Trash class="h-4 w-4" /> Delete
                            </button>
                        </div>
                    </div>

                    <div class="rounded-xl border bg-white p-4 shadow">
                        <h4 class="font-semibold text-[#0A2342]">Workflow Status</h4>
                        <div class="mt-3 space-y-4 text-sm text-slate-700">
                            <div class="flex items-start gap-3">
                                <CheckCircle2 class="h-5 w-5 flex-shrink-0 text-green-500" />
                                <div>
                                    <div class="font-medium">Created</div>
                                    <div class="text-xs text-slate-500">
                                        {{ formatDate(voucher.created_at) }} • {{ voucher.creator?.name || '—' }}
                                    </div>
                                </div>
                            </div>

                            <div v-if="voucher.approved_by" class="flex items-start gap-3">
                                <div class="flex-shrink-0">
                                    <CheckCircle2
                                        v-if="voucher.status === 'approved' || voucher.status === 'paid'"
                                        class="h-5 w-5 text-green-500"
                                    />
                                    <CircleX v-else class="h-5 w-5 text-red-500" />
                                </div>
                                <div>
                                    <div class="font-medium">
                                        {{ voucher.status === 'rejected' ? 'Rejected' : 'Approved' }}
                                    </div>
                                    <div class="text-xs text-slate-500">
                                        {{ formatDate(voucher.approval_date) }} • {{ voucher.approver?.name || '—' }}
                                    </div>
                                    <div v-if="voucher.approval_notes" class="mt-1 text-xs text-slate-600">
                                        {{ voucher.approval_notes }}
                                    </div>
                                </div>
                            </div>

                            <div v-if="voucher.status === 'paid'" class="flex items-start gap-3">
                                <CheckCircle2 class="h-5 w-5 text-blue-500" />
                                <div>
                                    <div class="font-medium">Paid</div>
                                    <div class="text-xs text-slate-500">
                                        {{ formatDate(voucher.payment_date) }} • {{ voucher.payer?.name || '—' }}
                                    </div>
                                </div>
                            </div>

                            <div v-if="voucher.status === 'pending'" class="flex items-start gap-3">
                                <Clock class="h-5 w-5 text-yellow-500" />
                                <div>
                                    <div class="font-medium">Awaiting Approval</div>
                                    <div class="text-xs text-slate-500">Pending review by authorized personnel</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-xl border bg-white p-4 shadow">
                        <h4 class="font-semibold text-[#0A2342]">Quick Info</h4>
                        <div class="mt-3 space-y-2 text-sm text-slate-700">
                            <div class="flex justify-between">
                                <span class="text-slate-500">Created</span
                                ><span class="font-medium">{{ formatDate(voucher.created_at) }}</span>
                            </div>
                            <div v-if="voucher.approval_date" class="flex justify-between">
                                <span class="text-slate-500">{{
                                    voucher.status === 'rejected' ? 'Rejected' : 'Approved'
                                }}</span
                                ><span class="font-medium">{{ formatDate(voucher.approval_date) }}</span>
                            </div>
                            <div v-if="voucher.payment_date" class="flex justify-between">
                                <span class="text-slate-500">Paid</span
                                ><span class="font-medium">{{ formatDate(voucher.payment_date) }}</span>
                            </div>
                        </div>
                    </div>
                </aside>
            </div>
        </div>

        <Modal :show="showApproveModal" @close="showApproveModal = false">
            <div class="p-4">
                <div class="flex items-center gap-3">
                    <CheckCircle2 class="h-6 w-6 text-green-600" />
                    <h3 class="text-lg font-semibold">Approve Voucher</h3>
                </div>
                <p class="mt-2 text-sm text-slate-600">
                    Approve payment of <strong>{{ formatCurrency(voucher.amount) }}</strong> to
                    <strong>{{ voucher.payee_name }}</strong
                    >?
                </p>

                <form @submit.prevent="approveVoucher" class="mt-4 space-y-3">
                    <textarea
                        v-model="approvalForm.approval_notes"
                        rows="3"
                        placeholder="Optional approval notes"
                        class="w-full rounded border p-2"
                    ></textarea>

                    <div class="flex justify-end gap-3">
                        <button type="button" @click="showApproveModal = false" class="rounded bg-slate-200 px-3 py-2">
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="approvalForm.processing"
                            class="rounded bg-green-600 px-3 py-2 text-white"
                        >
                            <span v-if="approvalForm.processing">Approving...</span><span v-else>Approve</span>
                        </button>
                    </div>
                </form>
            </div>
        </Modal>

        <Modal :show="showRejectModal" @close="showRejectModal = false">
            <div class="p-4">
                <div class="flex items-center gap-3">
                    <CircleX class="h-6 w-6 text-red-600" />
                    <h3 class="text-lg font-semibold">Reject Voucher</h3>
                </div>
                <p class="mt-2 text-sm text-slate-600">Please provide a reason for rejecting this voucher.</p>

                <form @submit.prevent="rejectVoucher" class="mt-4 space-y-3">
                    <textarea
                        v-model="rejectionForm.rejection_reason"
                        rows="3"
                        placeholder="Rejection reason (required)"
                        class="w-full rounded border p-2"
                        required
                    ></textarea>
                    <p v-if="rejectionForm.errors.rejection_reason" class="text-xs text-red-600">
                        {{ rejectionForm.errors.rejection_reason }}
                    </p>

                    <div class="flex justify-end gap-3">
                        <button type="button" @click="showRejectModal = false" class="rounded bg-slate-200 px-3 py-2">
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="rejectionForm.processing"
                            class="rounded bg-red-600 px-3 py-2 text-white"
                        >
                            <span v-if="rejectionForm.processing">Rejecting...</span><span v-else>Reject</span>
                        </button>
                    </div>
                </form>
            </div>
        </Modal>

        <Modal :show="showPaymentModal" @close="showPaymentModal = false" max-width="2xl">
            <div class="p-4">
                <div class="flex items-center gap-3">
                    <BanknoteIcon class="h-6 w-6 text-[#0A2342]" />
                    <h3 class="text-lg font-semibold">Process Payment</h3>
                </div>
                <p class="mt-2 text-sm text-slate-600">
                    Process payment to <strong>{{ voucher.payee_name }}</strong> for
                    <strong>{{ formatCurrency(voucher.amount) }}</strong
                    >.
                </p>

                <form @submit.prevent="processPayment" class="mt-4 space-y-3">
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        <div>
                            <label class="text-sm text-slate-600" for="payment_method">Payment method</label>
                            <select
                                id="payment_method"
                                v-model="paymentForm.payment_method"
                                class="w-full rounded border p-2"
                            >
                                <option value="cash">Cash</option>
                                <option value="mobile_money">Mobile money (M-Pesa)</option>
                                <option value="bank_transfer">Bank transfer</option>
                                <option value="cheque">Cheque</option>
                            </select>
                            <p v-if="paymentForm.errors.payment_method" class="mt-1 text-xs text-rose-600">
                                {{ paymentForm.errors.payment_method }}
                            </p>
                        </div>

                        <div>
                            <label class="text-sm text-slate-600" for="payment_reference"
                                >Payment reference (optional)</label
                            >
                            <input
                                id="payment_reference"
                                v-model="paymentForm.payment_reference"
                                class="w-full rounded border p-2"
                            />
                            <p v-if="paymentForm.errors.payment_reference" class="mt-1 text-xs text-rose-600">
                                {{ paymentForm.errors.payment_reference }}
                            </p>
                        </div>
                    </div>

                    <div v-if="needsDebitAccount">
                        <label class="text-sm text-slate-600" for="debit_account_id">Charge to account</label>
                        <select
                            id="debit_account_id"
                            v-model="paymentForm.debit_account_id"
                            class="w-full rounded border p-2"
                            required
                        >
                            <option value="" disabled>Select the expense or liability account</option>
                            <option v-for="account in debitAccounts" :key="account.id" :value="account.id">
                                {{ account.account_code }} · {{ account.account_name }}
                            </option>
                        </select>
                        <p class="mt-1 text-xs text-slate-500">
                            This voucher has no budget line. To pay a liability such as insurance or tax, choose that
                            liability account.
                        </p>
                        <p v-if="paymentForm.errors.debit_account_id" class="mt-1 text-xs text-rose-600">
                            {{ paymentForm.errors.debit_account_id }}
                        </p>
                    </div>

                    <div class="mt-3 rounded bg-slate-50 p-3">
                        <div class="flex justify-between text-sm text-slate-700">
                            <div>Payee</div>
                            <div class="font-medium">{{ voucher.payee_name }}</div>
                        </div>
                        <div class="mt-1 flex justify-between text-sm text-slate-700">
                            <div>Amount</div>
                            <div class="font-semibold text-[#0A2342]">{{ formatCurrency(voucher.amount) }}</div>
                        </div>
                    </div>

                    <div class="mt-3 flex justify-end gap-3">
                        <button type="button" @click="showPaymentModal = false" class="rounded bg-slate-200 px-3 py-2">
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="paymentForm.processing"
                            class="rounded bg-[#0A2342] px-3 py-2 text-white"
                        >
                            <span v-if="paymentForm.processing">Processing...</span><span v-else>Process Payment</span>
                        </button>
                    </div>
                </form>
            </div>
        </Modal>

        <Modal :show="showCancelConfirm" @close="showCancelConfirm = false">
            <div class="p-4">
                <div class="flex items-center gap-3">
                    <CircleX class="h-6 w-6 text-gray-600" />
                    <h3 class="text-lg font-semibold">Cancel Voucher</h3>
                </div>

                <form @submit.prevent="cancelVoucher" class="mt-4 space-y-3">
                    <textarea
                        v-model="cancellationForm.cancellation_reason"
                        rows="3"
                        placeholder="Reason for cancellation"
                        class="w-full rounded border p-2"
                        required
                    ></textarea>
                    <div class="flex justify-end gap-3">
                        <button type="button" @click="showCancelConfirm = false" class="rounded bg-slate-200 px-3 py-2">
                            Close
                        </button>
                        <button
                            type="submit"
                            :disabled="cancellationForm.processing"
                            class="rounded bg-gray-700 px-3 py-2 text-white"
                        >
                            <span v-if="cancellationForm.processing">Cancelling...</span
                            ><span v-else>Cancel Voucher</span>
                        </button>
                    </div>
                </form>
            </div>
        </Modal>

        <Modal :show="showDeleteDocConfirm" @close="showDeleteDocConfirm = false">
            <div class="p-4">
                <h3 class="font-semibold">Delete Document</h3>
                <p class="mt-2 text-sm text-slate-600">
                    Are you sure you want to delete <strong>{{ docToDelete?.name }}</strong
                    >?
                </p>

                <div class="mt-4 flex justify-end gap-3">
                    <button @click="showDeleteDocConfirm = false" class="rounded bg-slate-200 px-3 py-2">Cancel</button>
                    <button
                        @click="deleteDocumentConfirmed"
                        :disabled="docDeleteProcessing"
                        class="rounded bg-red-600 px-3 py-2 text-white"
                    >
                        <span v-if="docDeleteProcessing">Deleting...</span><span v-else>Delete</span>
                    </button>
                </div>
            </div>
        </Modal>

        <Modal :show="showDuplicateConfirm" @close="showDuplicateConfirm = false">
            <div class="p-4">
                <div class="flex items-center gap-3">
                    <Files class="h-6 w-6 text-slate-600" />
                    <h3 class="text-lg font-semibold">Duplicate Voucher</h3>
                </div>

                <p class="mt-2 text-sm text-slate-600">
                    This will create a <strong>NEW voucher</strong> using the same details as
                    <strong>{{ voucher.voucher_number }}</strong
                    >. Do you want to continue?
                </p>

                <div class="mt-4 flex justify-end gap-3">
                    <button @click="showDuplicateConfirm = false" class="rounded bg-slate-200 px-3 py-2">Cancel</button>

                    <button
                        @click="duplicateVoucherConfirmed"
                        :disabled="isDuplicating"
                        class="rounded bg-slate-600 px-3 py-2 text-white"
                    >
                        <span v-if="isDuplicating">Duplicating...</span>
                        <span v-else>Duplicate</span>
                    </button>
                </div>
            </div>
        </Modal>

        <Modal :show="showDeleteVoucherConfirm" @close="showDeleteVoucherConfirm = false">
            <div class="p-4">
                <h3 class="font-semibold">Delete Voucher</h3>
                <p class="mt-2 text-sm text-slate-600">
                    This action cannot be undone. Delete voucher <strong>{{ voucher.voucher_number }}</strong
                    >?
                </p>

                <div class="mt-4 flex justify-end gap-3">
                    <button @click="showDeleteVoucherConfirm = false" class="rounded bg-slate-200 px-3 py-2">
                        Cancel
                    </button>
                    <button
                        @click="deleteVoucherConfirmed"
                        :disabled="voucherDeleteProcessing"
                        class="rounded bg-red-600 px-3 py-2 text-white"
                    >
                        <span v-if="voucherDeleteProcessing">Deleting...</span><span v-else>Delete Voucher</span>
                    </button>
                </div>
            </div>
        </Modal>
    </AppLayout>
</template>

<script setup lang="ts">
import Modal from '@/components/Modal.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    AlertCircle,
    ArrowLeft,
    BanknoteIcon,
    CheckCircle,
    CheckCircle2,
    ChevronDown,
    CircleX,
    Clock,
    Cog,
    EyeClosed,
    File,
    Files,
    OctagonAlert,
    Paperclip,
    Pencil,
    Trash,
    WindArrowDown,
} from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({
    voucher: Object,
    canApprove: Boolean,
    canPay: Boolean,
    canEdit: Boolean,
    canDelete: Boolean,
    accounts: {
        type: Array,
        default: () => [],
    },
    debitAccounts: Array,
});

const showActionsMenu = ref(false);
const showApproveModal = ref(false);
const showRejectModal = ref(false);
const showPaymentModal = ref(false);
const showCancelConfirm = ref(false);
const showDeleteDocConfirm = ref(false);
const showDeleteVoucherConfirm = ref(false);
const showDuplicateConfirm = ref(false);
const docToDelete = ref(null);
const docDeleteProcessing = ref(false);
const voucherDeleteProcessing = ref(false);
const fileInput = ref(null);
const actionsRoot = ref(null);

const page = usePage();
const flashMessage = ref(null);
const flashType = ref('success');
const flashBox = ref(null);

watch(
    () => page.props,
    (props) => {
        if (props.flash?.success) {
            flashMessage.value = props.flash.success;
            flashType.value = 'success';
        } else if (props.flash?.error) {
            flashMessage.value = props.flash.error;
            flashType.value = 'error';
        } else if (props.errors?.error) {
            flashMessage.value = props.errors.error;
            flashType.value = 'error';
        }

        if (flashMessage.value) {
            window.scrollTo({ top: 0, behavior: 'smooth' });
            flashBox.value?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            setTimeout(() => (flashMessage.value = null), 5000);
        }
    },
    { immediate: true, deep: true },
);

const voucher = props.voucher || {};
const approvalForm = useForm({ approval_notes: '' });
const rejectionForm = useForm({ rejection_reason: '' });
const methodByPaymentType = { mpesa: 'mobile_money', bank: 'bank_transfer', cash: 'cash', cheque: 'cheque' };

const needsDebitAccount = !voucher.budget_item_id;

const paymentForm = useForm({
    payment_method: 'cash',
    payment_reference: '',
    debit_account_id: '',
});

const cancellationForm = useForm({ cancellation_reason: '' });

const statusBadgeClass = computed(() => {
    const map = {
        pending: 'bg-yellow-100 text-yellow-800',
        approved: 'bg-green-100 text-green-800',
        paid: 'bg-blue-100 text-blue-800',
        rejected: 'bg-red-100 text-red-800',
        cancelled: 'bg-gray-100 text-gray-800',
    };
    return map[voucher.status] || 'bg-gray-100 text-gray-800';
});

watch(showPaymentModal, (open) => {
    if (!open || voucher.status === 'paid') return;

    paymentForm.payment_method = methodByPaymentType[voucher.payment_type] ?? 'cash';
});

function formatDate(date) {
    if (!date) return '—';
    const d = new Date(date);
    return d.toLocaleString('en-KE', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

function formatCurrency(amount) {
    if (amount == null) return '—';
    return new Intl.NumberFormat('en-KE', { style: 'currency', currency: 'KES' }).format(amount);
}

function formatFileSize(bytes) {
    if (!bytes) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

function formatStatus(s) {
    const map = {
        pending: 'Pending',
        approved: 'Approved',
        paid: 'Paid',
        rejected: 'Rejected',
        cancelled: 'Cancelled',
    };
    return map[s] || s || '—';
}

function formatVoucherType(t) {
    const map = {
        loan_disbursement: 'Loan Disbursement',
        operational_expense: 'Operational Expense',
        dividend_payment: 'Dividend Payment',
        refund: 'Refund',
        other: 'Other',
    };
    return map[t] || t || '—';
}

function toggleActionsMenu() {
    showActionsMenu.value = !showActionsMenu.value;
}

function onDocumentClick(e) {
    if (!actionsRoot.value) return;
    if (!actionsRoot.value.contains(e.target)) {
        showActionsMenu.value = false;
    }
}

onMounted(() => document.addEventListener('click', onDocumentClick));
onBeforeUnmount(() => document.removeEventListener('click', onDocumentClick));

function submitVoucher() {
    router.post(route('vouchers.submit', voucher.id));
}

function approveVoucher() {
    approvalForm.post(route('vouchers.approve', voucher.id), {
        onSuccess: () => {
            showApproveModal.value = false;
            approvalForm.reset();
        },
        onError: (errors) => {
            showApproveModal.value = false;
            approvalForm.reset();
            flashMessage.value = errors.error || 'Failed to approve voucher.';
            flashType.value = 'error';
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },
    });
}

function rejectVoucher() {
    rejectionForm.post(route('vouchers.reject', voucher.id), {
        onSuccess: () => {
            showRejectModal.value = false;
            rejectionForm.reset();
        },
        onError: (errors) => {
            showRejectModal.value = false;
            rejectionForm.reset();
            flashMessage.value = errors.error || 'Failed to reject voucher.';
            flashType.value = 'error';
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },
    });
}

function processPayment() {
    paymentForm.post(route('vouchers.pay', voucher.id), {
        onSuccess: () => {
            showPaymentModal.value = false;
            paymentForm.reset();
        },
        onError: (errors) => {
            if (!errors.error) return;

            showPaymentModal.value = false;
            flashMessage.value = errors.error;
            flashType.value = 'error';
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },
    });
}

function cancelVoucher() {
    cancellationForm.post(route('vouchers.cancel', voucher.id), {
        onSuccess: () => {
            showCancelConfirm.value = false;
            cancellationForm.reset();
        },
    });
}

const isExporting = ref(false);

// Duplicate voucher
const isDuplicating = ref(false);

function duplicateVoucher() {
    showDuplicateConfirm.value = true;
}

function duplicateVoucherConfirmed() {
    showDuplicateConfirm.value = false;
    isDuplicating.value = true;

    router.post(
        route('vouchers.duplicate', { voucher: voucher.id }),
        {},
        {
            onFinish: () => {
                isDuplicating.value = false;
            },
        },
    );
}

// Download PDF
function downloadPDF() {
    isExporting.value = true;

    // Open PDF in new tab (pass route params as object)
    window.open(route('vouchers.pdf', { voucher: voucher.id }), '_blank');

    // Reset loading
    setTimeout(() => {
        isExporting.value = false;
    }, 1000);
}

function confirmDeleteDocument(document) {
    docToDelete.value = document;
    showDeleteDocConfirm.value = true;
}

function deleteDocumentConfirmed() {
    if (!docToDelete.value) return;
    docDeleteProcessing.value = true;
    // Assuming route expects [voucherId, documentPath] like original
    router.delete(route('vouchers.delete-document', [voucher.id, docToDelete.value.path]), {
        onFinish: () => {
            docDeleteProcessing.value = false;
            showDeleteDocConfirm.value = false;
            docToDelete.value = null;
        },
    });
}

function confirmDeleteVoucher() {
    showDeleteVoucherConfirm.value = true;
}

function deleteVoucherConfirmed() {
    voucherDeleteProcessing.value = true;
    router.delete(route('vouchers.destroy', voucher.id), {
        onFinish: () => {
            voucherDeleteProcessing.value = false;
            showDeleteVoucherConfirm.value = false;
        },
    });
}

// Document download & upload
function downloadDocument(document) {
    if (!document || !document.path) return;
    window.open(`/storage/${document.path}`, '_blank');
}

function uploadAdditionalDocuments(event) {
    const files = Array.from(event.target.files || []);
    if (!files.length) return;

    const fd = new FormData();
    files.forEach((f, i) => fd.append(`documents[${i}]`, f));

    router.post(route('vouchers.upload-documents', voucher.id), fd, {
        headers: { 'Content-Type': 'multipart/form-data' },
        onSuccess: () => {
            event.target.value = '';
        },
    });
}
</script>

<style scoped>
/* Small transitions used for menus/modals */
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.15s ease;
}

.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}

button:hover {
    cursor: pointer;
}
</style>
