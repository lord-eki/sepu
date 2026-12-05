
<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { Eye, EyeOff, LoaderCircle, LockKeyhole } from 'lucide-vue-next';
import { ref } from 'vue';

const showPassword = ref(false);

const form = useForm({
    password: '',
});

const submit = () => {
    form.post(route('password.confirm'), {
        onFinish: () => form.reset(),
    });
};
</script>

<template>
    <AuthLayout
        title="Confirm Password"
        description="Please confirm your password to continue."
    >
        <Head title="Confirm Password" />

        <form @submit.prevent="submit" class="space-y-4">
            <div class="grid gap-1.5">
                <Label for="password" class="text-sm font-medium">
                    Current Password
                </Label>

                <div class="relative">
                    <LockKeyhole class="absolute left-3 top-3 h-4 w-4 text-gray-400" />

                    <Input
                        id="password"
                        v-model="form.password"
                        :type="showPassword ? 'text' : 'password'"
                        required
                        autofocus
                        autocomplete="current-password"
                        placeholder="Enter your password"
                        class="h-10 rounded-lg pl-10 pr-11"
                    />

                    <button
                        type="button"
                        @click="showPassword = !showPassword"
                        class="absolute right-3 top-2.5 text-gray-400 hover:text-gray-700"
                    >
                        <Eye v-if="!showPassword" class="h-5 w-5" />
                        <EyeOff v-else class="h-5 w-5" />
                    </button>
                </div>

                <InputError :message="form.errors.password" />
            </div>

            <Button
                class="h-10 w-full bg-[#0A2342] text-sm font-semibold hover:bg-orange-500"
                :disabled="form.processing"
            >
                <LoaderCircle v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                {{ form.processing ? 'Confirming...' : 'Confirm Password' }}
            </Button>
        </form>
    </AuthLayout>
</template>
