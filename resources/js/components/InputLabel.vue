
<script setup lang="ts">
const props = defineProps<{
    for?: string
    value?: string
}>()
</script>

<template>
    <label
        v-bind="$attrs"
        :for="props.for"
        class="block text-sm font-medium text-gray-700"
    >
        <span v-if="props.value">{{ props.value }}</span>
        <slot v-else />
    </label>
</template>
