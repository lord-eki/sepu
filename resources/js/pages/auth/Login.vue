
<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthBase from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import {
    Eye,
    EyeOff,
    LoaderCircle,
    ShieldCheck,
    ArrowRight,
    LockKeyhole,
} from 'lucide-vue-next';
import { ref, watch } from 'vue';

defineProps<{
    status?: string;
    error?: string;
    canResetPassword: boolean;
}>();

const form = useForm({
    login: '',
    password: '',
    remember: false,
});

const showPassword = ref(false);

watch(() => form.login, () => {
    if (form.errors.login) form.clearErrors('login');
});

watch(() => form.password, () => {
    if (form.errors.password) form.clearErrors('password');
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>


<template>
    <AuthBase title="Welcome Back" description="Access your SEPU SACCO account">
        <Head title="Member Login" />

        <div class="space-y-4">

            <!-- Heading -->
            <div class="text-center">
                

                <h2 class="mt-2 text-lg font-black text-[#0A2342] dark:text-white">
                    Member Login
                </h2>

                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Enter your credentials to continue.
                </p>
            </div>

            <!-- Status -->
            <div v-if="status"
                class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/30 dark:text-emerald-400">
                {{ status }}
            </div>

            <!-- Error -->
            <div v-if="error"
                class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700 dark:border-red-800 dark:bg-red-950/30 dark:text-red-300">
                {{ error }}
            </div>

            <form @submit.prevent="submit" class="space-y-3">

                <!-- Username -->
                <div class="space-y-1">
                    <Label for="login" class="text-xs font-semibold">Username or Email</Label>

                    <Input
                        id="login"
                        v-model="form.login"
                        type="text"
                        required
                        autofocus
                        autocomplete="username"
                        placeholder="Username or email address"
                        :disabled="form.processing"
                        class="h-10 rounded-lg bg-slate-50 text-sm dark:bg-slate-900"
                    />

                    <InputError :message="form.errors.login" />
                </div>

                <!-- Password -->
                <div class="space-y-1">
                    <div class="flex items-center justify-between">
                        <Label for="password" class="text-xs font-semibold">Password</Label>

                        <TextLink
                            v-if="canResetPassword"
                            :href="route('password.request')"
                            class="text-xs font-semibold text-blue-700 hover:text-[#F97316] dark:text-blue-400"
                        >
                            Forgot password?
                        </TextLink>
                    </div>

                    <div class="relative">
                        <Input
                            id="password"
                            v-model="form.password"
                            :type="showPassword ? 'text' : 'password'"
                            required
                            autocomplete="current-password"
                            placeholder="Enter your password"
                            :disabled="form.processing"
                            class="h-10 rounded-lg bg-slate-50 pr-10 text-sm dark:bg-slate-900"
                        />

                        <button
                            type="button"
                            @click="togglePassword"
                            :disabled="form.processing"
                            :aria-label="showPassword ? 'Hide password' : 'Show password'"
                            class="absolute inset-y-0 right-3 flex items-center text-slate-400 hover:text-[#0A2342] dark:hover:text-white"
                        >
                            <EyeOff v-if="showPassword" class="h-4 w-4" />
                            <Eye v-else class="h-4 w-4" />
                        </button>
                    </div>

                    <InputError :message="form.errors.password" />
                </div>

                <!-- Remember -->
                <div class="flex items-center">
                    <Label class="flex cursor-pointer items-center gap-2 text-xs text-slate-600 dark:text-slate-300">
                        <Checkbox v-model="form.remember" :disabled="form.processing" />
                        Remember me
                    </Label>
                </div>

                <!-- Submit -->
                <Button
                    type="submit"
                    :disabled="form.processing"
                    class="h-10 w-full rounded-lg bg-[#0A2342] text-sm font-bold text-white hover:bg-[#12365f] dark:bg-blue-600 dark:hover:bg-blue-500"
                >
                    <LoaderCircle v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                    <span v-else>Sign In</span>
                </Button>

                <!-- Register -->
                <div class="border-t border-slate-200 pt-3 text-center text-xs text-slate-500 dark:border-slate-800 dark:text-slate-400">
                    Don't have an account?
                    <TextLink :href="route('register')" class="font-bold text-[#0A2342] hover:text-[#F97316] dark:text-blue-400">
                        Create Account
                    </TextLink>
                </div>

            </form>
        </div>
    </AuthBase>
</template>
