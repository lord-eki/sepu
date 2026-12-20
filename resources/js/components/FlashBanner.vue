<template>
    <div
        v-if="message"
        class="rounded-2xl border px-5 py-3 text-sm"
        :class="
            message.error
                ? 'border-rose-200 bg-rose-50 text-rose-700'
                : 'border-emerald-200 bg-emerald-50 text-emerald-700'
        "
    >
        {{ message.text }}
    </div>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage<any>();

const message = computed(() => {
    const error = page.props.flash?.error ?? page.props.errors?.error;
    const success = page.props.flash?.success;

    if (error) return { error: true, text: error };
    if (success) return { error: false, text: success };

    return null;
});
</script>
