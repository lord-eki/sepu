
<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Eye, EyeOff, LockKeyhole, ShieldCheck } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const showPassword = ref(false);
const showConfirm = ref(false);

const form = useForm({
    password: '',
    password_confirmation: '',
});

const passwordStrength = computed(() => {
    const pass = form.password || '';

    if (!pass) return { text: 'Not set', width: 'w-0', color: 'bg-gray-300' };
    if (pass.length < 6) return { text: 'Weak', width: 'w-1/3', color: 'bg-red-500' };
    if (pass.length < 10) return { text: 'Medium', width: 'w-2/3', color: 'bg-yellow-500' };

    return { text: 'Strong', width: 'w-full', color: 'bg-green-500' };
});

const passwordsMatch = computed(() =>
    !!form.password_confirmation &&
    form.password === form.password_confirmation
);

const submit = () => {
    if (!passwordsMatch.value) return;

    form.post(route('password.change.update'));
};

const logout = () => {
    router.post(route('logout'));
};
</script>

<template>
    <div class="flex min-h-screen items-center justify-center bg-slate-100 px-4 py-6 dark:bg-gray-950">
        <div class="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-5 shadow-xl sm:p-7 dark:border-gray-800 dark:bg-gray-900">

            <div class="mb-6 text-center">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-[#0A2342]">
                    <ShieldCheck class="h-6 w-6 text-white" />
                </div>

                <h1 class="mt-3 text-xl font-bold text-gray-900 dark:text-white">
                    Change Password
                </h1>

                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    Create a new password to secure your account.
                </p>
            </div>

            <form @submit.prevent="submit" class="space-y-4">
                <!-- New Password -->
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
                        New Password
                    </label>

                    <div class="relative">
                        <LockKeyhole class="absolute left-3 top-3 h-4 w-4 text-gray-400" />

                        <input
                            v-model="form.password"
                            :type="showPassword ? 'text' : 'password'"
                            placeholder="Enter new password"
                            autocomplete="new-password"
                            required
                            class="h-10 w-full rounded-lg border border-gray-300 bg-white pl-10 pr-11 text-sm text-gray-900 outline-none transition focus:border-[#0A2342] focus:ring-2 focus:ring-[#0A2342]/15 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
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

                    <div class="mt-2">
                        <div class="h-1.5 w-full overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700">
                            <div
                                class="h-full transition-all duration-300"
                                :class="[passwordStrength.width, passwordStrength.color]"
                            />
                        </div>

                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            Password strength: {{ passwordStrength.text }}
                        </p>
                    </div>

                    <p v-if="form.errors.password" class="mt-1 text-xs text-red-500">
                        {{ form.errors.password }}
                    </p>
                </div>

                <!-- Confirm Password -->
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
                        Confirm New Password
                    </label>

                    <div class="relative">
                        <LockKeyhole class="absolute left-3 top-3 h-4 w-4 text-gray-400" />

                        <input
                            v-model="form.password_confirmation"
                            :type="showConfirm ? 'text' : 'password'"
                            placeholder="Confirm new password"
                            autocomplete="new-password"
                            required
                            class="h-10 w-full rounded-lg border border-gray-300 bg-white pl-10 pr-11 text-sm text-gray-900 outline-none transition focus:border-[#0A2342] focus:ring-2 focus:ring-[#0A2342]/15 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                        />

                        <button
                            type="button"
                            @click="showConfirm = !showConfirm"
                            class="absolute right-3 top-2.5 text-gray-400 hover:text-gray-700 dark:hover:text-white"
                        >
                            <Eye v-if="!showConfirm" class="h-5 w-5" />
                            <EyeOff v-else class="h-5 w-5" />
                        </button>
                    </div>

                    <p
                        v-if="form.password_confirmation"
                        class="mt-1 text-xs"
                        :class="passwordsMatch ? 'text-green-600' : 'text-red-500'"
                    >
                        {{ passwordsMatch ? 'Passwords match' : 'Passwords do not match' }}
                    </p>

                    <p v-if="form.errors.password_confirmation" class="mt-1 text-xs text-red-500">
                        {{ form.errors.password_confirmation }}
                    </p>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing || !passwordsMatch || !form.password"
                    class="flex h-10 w-full items-center justify-center gap-2 rounded-lg bg-[#0A2342] text-sm font-semibold text-white transition hover:bg-orange-500 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <span v-if="form.processing">Updating...</span>
                    <span v-else>Update Password</span>
                </button>
            </form>

            <button
                type="button"
                @click="logout"
                class="mt-3 h-10 w-full rounded-lg border border-gray-300 text-sm font-semibold text-gray-600 transition hover:bg-gray-100 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800"
            >
                Logout
            </button>
        </div>
    </div>
</template>
