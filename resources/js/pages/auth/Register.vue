
<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthBase from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import {
    LoaderCircle,
    Eye,
    EyeOff,
    UserRound,
    ArrowRight,
    ShieldCheck,
} from 'lucide-vue-next';
import { ref } from 'vue';

const countryCodes = [
    { code: '+254', flag: '🇰🇪', country: 'Kenya' },
    { code: '+255', flag: '🇹🇿', country: 'Tanzania' },
    { code: '+256', flag: '🇺🇬', country: 'Uganda' },
    { code: '+257', flag: '🇧🇮', country: 'Burundi' },
    { code: '+250', flag: '🇷🇼', country: 'Rwanda' },
];

const selectedCode = ref('+254');
const showPassword = ref(false);
const showConfirmation = ref(false);

const form = useForm({
    name: '',
    email: '',
    phone: '',
    password: '',
    password_confirmation: '',
    country_code: selectedCode.value,
});

const submit = () => {
    form.country_code = selectedCode.value;

    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>


<template>
    <AuthBase title="Create an account" description="Join SEPU SACCO today">
        <Head title="Member Registration" />

        <div class="space-y-3">

            <!-- Heading -->
            <div class="text-center">

                <h2 class="mt-2 text-lg font-black text-[#0A2342] dark:text-white">
                    Create Your Account
                </h2>

                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Complete the details below to register.
                </p>
            </div>

            <form @submit.prevent="submit" class="space-y-3">

                <!-- Name and Email -->
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">

                    <div class="space-y-1">
                        <Label for="name" class="text-xs font-semibold">Full Name</Label>

                        <Input
                            id="name"
                            v-model="form.name"
                            type="text"
                            required
                            autofocus
                            autocomplete="name"
                            placeholder="Full name"
                            :disabled="form.processing"
                            class="h-10 rounded-lg bg-slate-50 text-sm dark:bg-slate-900"
                        />

                        <InputError :message="form.errors.name" />
                    </div>

                    <div class="space-y-1">
                        <Label for="email" class="text-xs font-semibold">Email Address</Label>

                        <Input
                            id="email"
                            v-model="form.email"
                            type="email"
                            required
                            autocomplete="email"
                            placeholder="Email address"
                            :disabled="form.processing"
                            class="h-10 rounded-lg bg-slate-50 text-sm dark:bg-slate-900"
                        />

                        <InputError :message="form.errors.email" />
                    </div>

                </div>

                <!-- Phone -->
                <div class="space-y-1">
                    <Label for="phone" class="text-xs font-semibold">Phone Number</Label>

                    <div class="flex h-10 overflow-hidden rounded-lg border border-slate-200 bg-slate-50 focus-within:ring-2 focus-within:ring-blue-600/15 dark:border-slate-700 dark:bg-slate-900">
                        <select
                            v-model="selectedCode"
                            aria-label="Country calling code"
                            :disabled="form.processing"
                            class="max-w-[105px] border-r border-slate-200 bg-transparent px-2 text-xs font-semibold outline-none dark:border-slate-700 dark:text-white"
                        >
                            <option v-for="c in countryCodes" :key="c.code" :value="c.code">
                                {{ c.flag }} {{ c.code }}
                            </option>
                        </select>

                        <input
                            id="phone"
                            v-model="form.phone"
                            type="tel"
                            required
                            autocomplete="tel-national"
                            inputmode="numeric"
                            placeholder="712345678"
                            pattern="[0-9]{9,10}"
                            maxlength="10"
                            :disabled="form.processing"
                            class="min-w-0 flex-1 border-0 bg-transparent px-3 text-sm outline-none placeholder:text-slate-400 dark:text-white"
                        />
                    </div>

                    <InputError :message="form.errors.phone" />
                </div>

                <!-- Passwords -->
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">

                    <!-- Password -->
                    <div class="space-y-1">
                        <Label for="password" class="text-xs font-semibold">Password</Label>

                        <div class="relative">
                            <Input
                                id="password"
                                v-model="form.password"
                                :type="showPassword ? 'text' : 'password'"
                                required
                                autocomplete="new-password"
                                placeholder="Password"
                                :disabled="form.processing"
                                class="h-10 rounded-lg bg-slate-50 pr-10 text-sm dark:bg-slate-900"
                            />

                            <button
                                type="button"
                                @click="showPassword = !showPassword"
                                :disabled="form.processing"
                                :aria-label="showPassword ? 'Hide password' : 'Show password'"
                                class="absolute inset-y-0 right-3 flex items-center text-slate-400"
                            >
                                <EyeOff v-if="showPassword" class="h-4 w-4" />
                                <Eye v-else class="h-4 w-4" />
                            </button>
                        </div>

                        <InputError :message="form.errors.password" />
                    </div>

                    <!-- Confirm Password -->
                    <div class="space-y-1">
                        <Label for="password_confirmation" class="text-xs font-semibold">
                            Confirm Password
                        </Label>

                        <div class="relative">
                            <Input
                                id="password_confirmation"
                                v-model="form.password_confirmation"
                                :type="showConfirmation ? 'text' : 'password'"
                                required
                                autocomplete="new-password"
                                placeholder="Confirm password"
                                :disabled="form.processing"
                                class="h-10 rounded-lg bg-slate-50 pr-10 text-sm dark:bg-slate-900"
                            />

                            <button
                                type="button"
                                @click="showConfirmation = !showConfirmation"
                                :disabled="form.processing"
                                :aria-label="showConfirmation ? 'Hide confirmation password' : 'Show confirmation password'"
                                class="absolute inset-y-0 right-3 flex items-center text-slate-400"
                            >
                                <EyeOff v-if="showConfirmation" class="h-4 w-4" />
                                <Eye v-else class="h-4 w-4" />
                            </button>
                        </div>

                        <InputError :message="form.errors.password_confirmation" />
                    </div>

                </div>

                <!-- Submit -->
                <Button
                    type="submit"
                    :disabled="form.processing"
                    class="h-10 w-full rounded-lg bg-[#0A2342] text-sm font-bold text-white hover:bg-[#12365f] disabled:opacity-60 dark:bg-blue-600 dark:hover:bg-blue-500"
                >
                    <LoaderCircle v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                    <span v-else>Create Account</span>
                </Button>

                <!-- Login -->
                <div class="border-t border-slate-200 pt-3 text-center text-xs text-slate-500 dark:border-slate-800 dark:text-slate-400">
                    Already have an account?
                    <TextLink :href="route('login')" class="font-bold text-[#0A2342] hover:text-[#F97316] dark:text-blue-400">
                        Sign In
                    </TextLink>
                </div>

            </form>
        </div>
    </AuthBase>
</template>

