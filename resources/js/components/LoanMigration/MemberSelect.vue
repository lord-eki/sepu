<template>
    <div class="relative">
        <input
            v-model="term"
            type="text"
            :placeholder="placeholder"
            autocomplete="off"
            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"
            @focus="open = true"
            @input="onType"
            @blur="open = false"
        />
        <ul
            v-if="open && matches.length"
            class="absolute z-20 mt-1 max-h-60 w-full overflow-auto rounded-xl border border-slate-200 bg-white shadow-lg dark:border-slate-700 dark:bg-slate-900"
        >
            <li
                v-for="member in matches"
                :key="member.id"
                class="cursor-pointer px-3 py-2 text-sm hover:bg-slate-100 dark:hover:bg-slate-800"
                @mousedown.prevent="choose(member)"
            >
                <span class="font-medium">{{ member.member_number }}</span> · {{ member.name }}
            </li>
        </ul>
    </div>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue';

interface Member {
    id: number;
    member_number: string;
    name: string;
}

const props = defineProps<{
    modelValue: number | string;
    members: Member[];
    placeholder?: string;
}>();

const emit = defineEmits<{ 'update:modelValue': [value: number | string] }>();

const open = ref(false);

const labelOf = (member?: Member | null) => (member ? `${member.member_number} · ${member.name}` : '');

const selected = computed(() => props.members.find((member) => String(member.id) === String(props.modelValue)) ?? null);

const term = ref(labelOf(selected.value));

const matches = computed(() => {
    const text = term.value.trim().toLowerCase();

    if (!text || text === labelOf(selected.value).toLowerCase()) {
        return props.members.slice(0, 8);
    }

    return props.members
        .filter((member) => `${member.member_number} ${member.name}`.toLowerCase().includes(text))
        .slice(0, 8);
});

watch(selected, (member) => {
    term.value = labelOf(member);
});

function onType() {
    open.value = true;

    if (!term.value.trim()) {
        emit('update:modelValue', '');
    }
}

function choose(member: Member) {
    emit('update:modelValue', member.id);
    term.value = labelOf(member);
    open.value = false;
}
</script>
