<template>
    <details class="overflow-hidden rounded-lg border">
        <summary class="cursor-pointer bg-blue-50 px-4 py-3 font-semibold text-[#0B2B40]">Top-ups</summary>

        <div class="space-y-4 p-4">
            <label class="flex items-center gap-2 text-sm font-medium text-gray-700">
                <input v-model="form.allow_top_up" type="checkbox" class="h-4 w-4 rounded border-gray-300" />
                Allow members to top up a running loan on this product
            </label>

            <div v-if="form.allow_top_up" class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label :class="labelClass">Principal that must be repaid first (%)</label>
                    <input
                        v-model.number="form.top_up_eligibility_percent"
                        type="number"
                        min="0"
                        max="100"
                        step="0.01"
                        :class="inputClass"
                    />
                    <p v-if="form.errors.top_up_eligibility_percent" :class="errorClass">
                        {{ form.errors.top_up_eligibility_percent }}
                    </p>
                </div>

                <div>
                    <label :class="labelClass">Most top-ups on one loan</label>
                    <input
                        v-model.number="form.max_top_ups"
                        type="number"
                        min="1"
                        max="10"
                        step="1"
                        :class="inputClass"
                    />
                    <p v-if="form.errors.max_top_ups" :class="errorClass">{{ form.errors.max_top_ups }}</p>
                </div>

                <div>
                    <label :class="labelClass">Largest top-up amount (KES, optional)</label>
                    <input v-model="form.max_top_up_amount" type="number" min="0" step="0.01" :class="inputClass" />
                    <p v-if="form.errors.max_top_up_amount" :class="errorClass">{{ form.errors.max_top_up_amount }}</p>
                </div>

                <label class="flex items-center gap-2 self-end text-sm font-medium text-gray-700">
                    <input
                        v-model="form.settle_existing_balance"
                        type="checkbox"
                        class="h-4 w-4 rounded border-gray-300"
                    />
                    Settle the existing balance from the new loan
                </label>
            </div>
        </div>
    </details>
</template>

<script setup lang="ts">
const form = defineModel<any>('form', {
    required: true,
});

const labelClass = 'mb-1 block text-sm font-medium text-gray-700';

const inputClass =
    'w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:ring-2 focus:ring-orange-400 focus:outline-none';

const errorClass = 'mt-1 text-xs text-rose-600';
</script>
