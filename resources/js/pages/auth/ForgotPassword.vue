
<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle, Mail } from 'lucide-vue-next';

defineProps<{
    status?: string;
}>();

const form = useForm({
    email: '',
});

const submit = () => {
    form.post(route('password.email'));
};
</script>

<template>
    <AuthLayout
        title="Forgot Password?"
        description="Enter your registered email to receive a password reset link."
    >
        <Head title="Forgot Password" />

        <div
            v-if="status"
            class="mb-4 rounded-lg border border-green-200 bg-green-50 px-3 py-2 text-sm text-green-700 dark:border-green-900 dark:bg-green-950/40 dark:text-green-400"
        >
            {{ status }}
        </div>

        <form @submit.prevent="submit" class="space-y-4">
            <div class="grid gap-1.5">
                <Label for="email" class="text-sm font-medium">
                    Email Address
                </Label>

                <div class="relative">
                    <Mail class="absolute left-3 top-3 h-4 w-4 text-gray-400" />

                    <Input
                        id="email"
                        v-model="form.email"
                        type="email"
                        required
                        autofocus
                        autocomplete="email"
                        placeholder="email@example.com"
                        :disabled="form.processing"
                        class="h-10 rounded-lg pl-10"
                    />
                </div>

                <InputError :message="form.errors.email" />
            </div>

            <Button
                class="h-10 w-full bg-[#0A2342] text-sm font-semibold text-white hover:bg-orange-500"
                :disabled="form.processing"
            >
                <LoaderCircle v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                {{ form.processing ? 'Sending...' : 'Email Password Reset Link' }}
            </Button>

            <div class="text-center text-sm text-gray-500 dark:text-gray-400">
                Remember your password?
                <TextLink
                    :href="route('login')"
                    class="font-semibold text-orange-600 hover:underline dark:text-orange-400"
                >
                    Log in
                </TextLink>
            </div>
        </form>
    </AuthLayout>
</template>
