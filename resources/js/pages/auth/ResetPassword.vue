
<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { Eye, EyeOff, LoaderCircle, LockKeyhole, Mail } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Props {
    token: string;
    email: string;
}

const props = defineProps<Props>();

const showPassword = ref(false);
const showConfirmation = ref(false);

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

const passwordsMatch = computed(() =>
    !!form.password_confirmation &&
    form.password === form.password_confirmation
);

const submit = () => {
    form.post(route('password.store'), {
        onFinish: () => {
            form.reset('password', 'password_confirmation');
        },
    });
};
</script>

<template>
    <AuthLayout
        title="Reset Password"
        description="Create a new password to regain access to your account."
    >
        <Head title="Reset Password" />

        <form
            @submit.prevent="submit"
            class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5 dark:border-gray-800 dark:bg-gray-900"
        >
            <div class="space-y-4">

                <!-- Email -->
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
                            autocomplete="email"
                            readonly
                            class="h-10 rounded-lg bg-gray-50 pl-10 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300"
                        />
                    </div>

                    <InputError :message="form.errors.email" />
                </div>

                <!-- New Password -->
                <div class="grid gap-1.5">
                    <Label for="password" class="text-sm font-medium">
                        New Password
                    </Label>

                    <div class="relative">
                        <LockKeyhole class="absolute left-3 top-3 h-4 w-4 text-gray-400" />

                        <Input
                            id="password"
                            v-model="form.password"
                            :type="showPassword ? 'text' : 'password'"
                            autocomplete="new-password"
                            autofocus
                            required
                            placeholder="Enter new password"
                            class="h-10 rounded-lg pl-10 pr-11"
                        />

                        <button
                            type="button"
                            @click="showPassword = !showPassword"
                            class="absolute right-3 top-2.5 text-gray-400 hover:text-gray-700 dark:hover:text-white"
                        >
                            <Eye v-if="!showPassword" class="h-5 w-5" />
                            <EyeOff v-else class="h-5 w-5" />
                        </button>
                    </div>

                    <InputError :message="form.errors.password" />
                </div>

                <!-- Confirm Password -->
                <div class="grid gap-1.5">
                    <Label for="password_confirmation" class="text-sm font-medium">
                        Confirm New Password
                    </Label>

                    <div class="relative">
                        <LockKeyhole class="absolute left-3 top-3 h-4 w-4 text-gray-400" />

                        <Input
                            id="password_confirmation"
                            v-model="form.password_confirmation"
                            :type="showConfirmation ? 'text' : 'password'"
                            autocomplete="new-password"
                            required
                            placeholder="Confirm new password"
                            class="h-10 rounded-lg pl-10 pr-11"
                        />

                        <button
                            type="button"
                            @click="showConfirmation = !showConfirmation"
                            class="absolute right-3 top-2.5 text-gray-400 hover:text-gray-700 dark:hover:text-white"
                        >
                            <Eye v-if="!showConfirmation" class="h-5 w-5" />
                            <EyeOff v-else class="h-5 w-5" />
                        </button>
                    </div>

                    <p
                        v-if="form.password_confirmation"
                        class="text-xs"
                        :class="passwordsMatch ? 'text-green-600' : 'text-red-500'"
                    >
                        {{ passwordsMatch ? 'Passwords match' : 'Passwords do not match' }}
                    </p>

                    <InputError :message="form.errors.password_confirmation" />
                </div>

                <!-- Submit -->
                <Button
                    type="submit"
                    :disabled="form.processing || !passwordsMatch || !form.password"
                    class="h-10 w-full rounded-lg bg-[#0A2342] text-sm font-semibold text-white hover:bg-orange-500 disabled:opacity-50 dark:bg-[#0A2342]"
                >
                    <LoaderCircle
                        v-if="form.processing"
                        class="mr-2 h-4 w-4 animate-spin"
                    />
                    {{ form.processing ? 'Resetting...' : 'Reset Password' }}
                </Button>
            </div>
        </form>
    </AuthLayout>
</template>
