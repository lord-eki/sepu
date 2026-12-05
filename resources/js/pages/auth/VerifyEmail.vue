
<script setup lang="ts">
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { CheckCircle2, LoaderCircle, MailCheck } from 'lucide-vue-next';

const props = defineProps<{
    status?: string;
}>();

const form = useForm({});

const submit = () => {
    form.post(route('verification.send'));
};
</script>

<template>
    <AuthLayout
        title="Verify Your Email"
        description="One more step to secure your SEPU SACCO account."
    >
        <Head title="Email Verification" />

        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">

            <!-- Icon -->
            <div class="mb-4 flex justify-center">
                <div class="flex h-14 w-14 items-center justify-center rounded-full bg-[#0A2342]/10 dark:bg-blue-950">
                    <MailCheck class="h-7 w-7 text-[#0A2342] dark:text-blue-300" />
                </div>
            </div>

            <!-- Message -->
            <p class="mb-4 text-center text-sm leading-relaxed text-gray-600 dark:text-gray-300">
                Please verify your email address by clicking the verification link
                we sent to your registered email address.
            </p>

            <!-- Success Message -->
            <div
                v-if="props.status === 'verification-link-sent'"
                class="mb-4 flex items-start gap-2 rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-700 dark:border-green-900 dark:bg-green-950/40 dark:text-green-400"
            >
                <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0" />

                <span>
                    A new verification link has been sent to your email address.
                </span>
            </div>

            <!-- Resend Form -->
            <form @submit.prevent="submit" class="space-y-4">
                <Button
                    type="submit"
                    :disabled="form.processing"
                    class="h-10 w-full rounded-lg bg-[#0A2342] text-sm font-semibold text-white hover:bg-orange-500"
                >
                    <LoaderCircle
                        v-if="form.processing"
                        class="mr-2 h-4 w-4 animate-spin"
                    />

                    {{ form.processing ? 'Sending...' : 'Resend Verification Email' }}
                </Button>

                <div class="border-t border-gray-100 pt-3 text-center dark:border-gray-800">
                    <TextLink
                        :href="route('logout')"
                        method="post"
                        as="button"
                        class="text-sm font-medium text-gray-500 transition hover:text-orange-500 dark:text-gray-400"
                    >
                        Log out of your account
                    </TextLink>
                </div>
            </form>
        </div>
    </AuthLayout>
</template>
