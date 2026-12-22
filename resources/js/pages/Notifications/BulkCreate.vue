<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Bulk Notification" />

        <div class="mx-auto max-w-3xl space-y-6 p-4 sm:p-6">
            <div>
                <h1 class="text-2xl font-extrabold text-[#0a2342] dark:text-blue-400">Bulk notification</h1>
                <p class="mt-1 text-sm text-gray-500">
                    Messages are queued and sent in the background. SMS uses the configured gateway; email needs a mail
                    server.
                </p>
            </div>

            <form
                @submit.prevent="submit"
                class="space-y-5 rounded-3xl border border-slate-200/70 bg-white/90 p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900/80"
            >
                <div>
                    <label :class="labelClass" for="title">Title</label>
                    <input id="title" v-model="form.title" type="text" maxlength="255" :class="inputClass" />
                    <p v-if="form.errors.title" :class="errorClass">{{ form.errors.title }}</p>
                </div>

                <div>
                    <label :class="labelClass" for="message">Message</label>
                    <textarea
                        id="message"
                        v-model="form.message"
                        rows="5"
                        maxlength="1000"
                        :class="inputClass"
                    ></textarea>
                    <p class="mt-1 text-xs text-gray-500">
                        {{ form.message.length }} / 1000 characters. SMS messages over 160 characters are sent as
                        several parts.
                    </p>
                    <p v-if="form.errors.message" :class="errorClass">{{ form.errors.message }}</p>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label :class="labelClass" for="type">Type</label>
                        <select id="type" v-model="form.type" :class="inputClass">
                            <option v-for="type in types" :key="type.value" :value="type.value">
                                {{ type.label }}
                            </option>
                        </select>
                        <p v-if="form.errors.type" :class="errorClass">{{ form.errors.type }}</p>
                    </div>

                    <div>
                        <label :class="labelClass" for="recipient_group">Send to</label>
                        <select id="recipient_group" v-model="form.recipient_group" :class="inputClass">
                            <option value="" disabled>Choose a group</option>
                            <option v-for="(name, key) in groups" :key="key" :value="key">{{ name }}</option>
                        </select>
                        <p v-if="form.errors.recipient_group" :class="errorClass">{{ form.errors.recipient_group }}</p>
                    </div>
                </div>

                <div>
                    <p :class="labelClass">Channels</p>
                    <div class="flex flex-wrap gap-5">
                        <label
                            v-for="channel in channels"
                            :key="channel.value"
                            class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-200"
                        >
                            <input
                                v-model="form.channels"
                                type="checkbox"
                                :value="channel.value"
                                class="h-4 w-4 rounded border-gray-300"
                            />
                            {{ channel.label }}
                        </label>
                    </div>
                    <p v-if="form.errors.channels" :class="errorClass">{{ form.errors.channels }}</p>
                </div>

                <div>
                    <label :class="labelClass" for="schedule_at">Send later (optional)</label>
                    <input id="schedule_at" v-model="form.schedule_at" type="datetime-local" :class="inputClass" />
                    <p v-if="form.errors.schedule_at" :class="errorClass">{{ form.errors.schedule_at }}</p>
                </div>

                <div class="flex justify-end gap-3">
                    <Link
                        :href="route('notifications.index')"
                        class="rounded-xl bg-slate-100 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-200"
                    >
                        Cancel
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing || !form.channels.length"
                        class="rounded-xl bg-orange-500 px-5 py-2 text-sm font-semibold text-white shadow hover:bg-orange-600 disabled:opacity-50"
                    >
                        {{ form.processing ? 'Queuing...' : form.schedule_at ? 'Schedule' : 'Send' }}
                    </button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{ recipientGroups: Record<string, string> }>();

const labelClass = 'mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200';
const inputClass =
    'w-full rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-950';
const errorClass = 'mt-1 text-xs text-rose-600';

const breadcrumbs = [{ title: 'Notifications', href: route('notifications.index') }, { title: 'Bulk Notification' }];

const types = [
    { value: 'general', label: 'General' },
    { value: 'transaction', label: 'Transaction' },
    { value: 'loan', label: 'Loan' },
    { value: 'dividend', label: 'Dividend' },
    { value: 'system', label: 'System' },
];

const channels = [
    { value: 'sms', label: 'SMS' },
    { value: 'email', label: 'Email' },
    { value: 'system', label: 'In-app' },
];

const groups = computed(() =>
    Object.fromEntries(Object.entries(props.recipientGroups).filter(([key]) => key !== 'custom')),
);

const form = useForm({
    title: '',
    message: '',
    type: 'general',
    channels: ['system'] as string[],
    recipient_group: '',
    schedule_at: '',
});

const submit = () => {
    form.transform((data) => ({ ...data, schedule_at: data.schedule_at || null })).post(
        route('notifications.bulk.send'),
    );
};
</script>
