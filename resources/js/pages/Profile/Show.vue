
<script setup lang="ts">
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import {
    AlertCircle, Briefcase, Camera, CheckCircle2, MapPin,
    Pencil, Phone, Save, ShieldCheck, User, X,
    Mail, CalendarDays, Hash, Building2, Wallet,
    MapPinned, UserRound, LockKeyhole, Loader2
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import { route } from 'ziggy-js';
import type { PageProps as InertiaPageProps } from '@inertiajs/core';

interface Member {
    id: number;
    membership_id: string;
    first_name: string;
    last_name: string;
    email: string;
    phone: string;
    middle_name?: string | null;
    id_number?: string | null;
    date_of_birth?: string | null;
    gender?: string | null;
    marital_status?: string | null;
    occupation?: string | null;
    employer?: string | null;
    monthly_income?: number | null;
    physical_address?: string | null;
    postal_address?: string | null;
    city?: string | null;
    county?: string | null;
    country?: string | null;
    emergency_contact_name?: string | null;
    emergency_contact_phone?: string | null;
    emergency_contact_relationship?: string | null;
    membership_status?: string | null;
    membership_date?: string | null;
    profile_photo?: string | null;
}

interface User {
    id: number;
    name: string;
    email: string;
    phone?: string;
    username?: string;
}

interface PageProps extends InertiaPageProps {
    auth: InertiaPageProps['auth'] & {
        user: {
            id: number;
            name: string;
            email: string;
            role?: string;
        };
    };
    member: Member;
    user: User;
    flash?: {
        success?: string;
        error?: string;
    };
}

const page = usePage<PageProps>();
const member = computed(() => page.props.member);
const user = computed(() => page.props.user);

const isEditing = ref(false);
const flashVisible = ref(true);
const previewUrl = ref<string | null>(null);
const imageError = ref(false);

const successMessage = computed(() =>
    flashVisible.value ? page.props.flash?.success || null : null
);

const errorMessage = computed(() =>
    flashVisible.value ? page.props.flash?.error || null : null
);

watch(
    () => [page.props.flash?.success, page.props.flash?.error],
    ([success, error]) => {
        if (success || error) {
            flashVisible.value = true;
            setTimeout(() => flashVisible.value = false, 4000);
        }
    },
    { immediate: true }
);

const formatDate = (date?: string | null) =>
    date ? new Date(date).toLocaleDateString('en-GB') : '-';

const formatCurrency = (amount?: number | null) =>
    amount != null
        ? new Intl.NumberFormat('en-KE').format(amount)
        : '0';

const form = useForm({
    middle_name: member.value.middle_name,
    occupation: member.value.occupation,
    employer: member.value.employer,
    monthly_income: member.value.monthly_income,
    physical_address: member.value.physical_address,
    postal_address: member.value.postal_address,
    city: member.value.city,
    county: member.value.county,
    country: member.value.country,
    emergency_contact_name: member.value.emergency_contact_name,
    emergency_contact_phone: member.value.emergency_contact_phone,
    emergency_contact_relationship: member.value.emergency_contact_relationship,
    marital_status: member.value.marital_status
        ? member.value.marital_status.toLowerCase().trim()
        : '',
    profile_photo: null as File | null,
});

function handlePhotoUpload(event: Event) {
    const target = event.target as HTMLInputElement;

    if (target.files?.[0]) {
        const file = target.files[0];

        form.profile_photo = file;
        previewUrl.value = URL.createObjectURL(file);

        form.post(route('member.updatePhoto'), {
            forceFormData: true,
            preserveScroll: true,
            onError: () => {
                previewUrl.value = null;
            },
        });
    }
}

function submit() {
    form.put(route('member.updateProfile'), {
        preserveScroll: true,
        onSuccess: () => {
            isEditing.value = false;
        },
    });
}

function cancelEditing() {
    form.reset();
    form.clearErrors();
    isEditing.value = false;
}

watch(
    () => form.errors.profile_photo,
    (error) => {
        if (error) {
            setTimeout(() => form.clearErrors('profile_photo'), 4000);
        }
    }
);

const overview = computed(() => [
    { label: 'Username', value: user.value.username || 'N/A', icon: UserRound },
    { label: 'ID Number', value: member.value.id_number || '-', icon: Hash },
    { label: 'Date of Birth', value: formatDate(member.value.date_of_birth), icon: CalendarDays },
    { label: 'Gender', value: member.value.gender || '-', icon: User },
    { label: 'Membership Status', value: member.value.membership_status || '-', icon: ShieldCheck },
    { label: 'Joined On', value: formatDate(member.value.membership_date), icon: CalendarDays },
]);
</script>

<template>
    <Head title="My Profile" />

    <AppLayout :breadcrumbs="[{ title: 'My Profile', href: '/member/profile' }]">
        <main class="min-h-screen bg-slate-50/80 p-3 sm:p-5 lg:p-8">
            <div class="mx-auto max-w-7xl space-y-6">

                <!-- FLASH NOTIFICATIONS -->
                <Transition
                    enter-active-class="transition duration-300"
                    enter-from-class="opacity-0 -translate-y-2"
                    enter-to-class="opacity-100 translate-y-0"
                    leave-active-class="transition duration-200"
                    leave-to-class="opacity-0"
                >
                    <div
                        v-if="successMessage || errorMessage"
                        class="flex items-center gap-3 rounded-2xl border p-4 shadow-sm"
                        :class="successMessage
                            ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                            : 'border-rose-200 bg-rose-50 text-rose-700'"
                    >
                        <component
                            :is="successMessage ? CheckCircle2 : AlertCircle"
                            class="h-5 w-5 shrink-0"
                        />
                        <p class="flex-1 text-sm font-medium">
                            {{ successMessage || errorMessage }}
                        </p>
                        <button @click="flashVisible = false" class="rounded-lg p-1 hover:bg-black/5">
                            <X class="h-4 w-4" />
                        </button>
                    </div>
                </Transition>

                <!-- PROFILE HERO -->
                <section class="relative isolate overflow-hidden rounded-3xl bg-[#0A2342] shadow-xl">
                    <div class="absolute inset-0 bg-gradient-to-br from-[#0A2342] via-[#12365D] to-[#0A2342]"></div>
                    <div class="absolute -right-20 -top-32 h-80 w-80 rounded-full bg-orange-500/15 blur-3xl"></div>
                    <div class="absolute -bottom-32 -left-20 h-80 w-80 rounded-full bg-blue-400/10 blur-3xl"></div>

                    <div class="relative flex flex-col gap-7 p-5 sm:p-8 lg:flex-row lg:items-center lg:justify-between lg:p-10">

                        <div class="flex min-w-0 flex-col items-center gap-5 text-center sm:flex-row sm:text-left">

                            <!-- PROFILE PHOTO -->
                            <div class="relative shrink-0">
                                <div class="h-28 w-28 overflow-hidden rounded-3xl border-4 border-white/20 bg-white/10 shadow-xl sm:h-32 sm:w-32">
                                    <img
                                        v-if="previewUrl"
                                        :src="previewUrl"
                                        alt="Profile preview"
                                        class="h-full w-full object-cover"
                                    />

                                    <img
                                        v-else-if="member.profile_photo && !imageError"
                                        :src="`/storage/${member.profile_photo}`"
                                        alt="Profile photo"
                                        @error="imageError = true"
                                        class="h-full w-full object-cover"
                                    />

                                    <div v-else class="flex h-full w-full items-center justify-center">
                                        <User class="h-14 w-14 text-white/60" />
                                    </div>
                                </div>

                                <label
                                    class="absolute -bottom-2 -right-2 flex h-10 w-10 cursor-pointer items-center justify-center rounded-xl border-4 border-[#12365D] bg-orange-500 text-white shadow-lg transition hover:bg-orange-600"
                                    title="Change profile photo"
                                >
                                    <Camera class="h-4 w-4" />
                                    <input
                                        type="file"
                                        accept="image/*"
                                        class="hidden"
                                        @change="handlePhotoUpload"
                                    />
                                </label>

                                <div
                                    v-if="form.errors.profile_photo"
                                    class="absolute left-0 top-full z-20 mt-4 w-64 rounded-xl bg-rose-600 p-3 text-xs text-white shadow-xl"
                                >
                                    {{ form.errors.profile_photo }}
                                </div>
                            </div>

                            <!-- MEMBER DETAILS -->
                            <div class="min-w-0">
                                <div class="mb-3 inline-flex items-center gap-2 rounded-full border border-emerald-400/20 bg-emerald-400/10 px-3 py-1.5 text-xs font-semibold text-emerald-300">
                                    <ShieldCheck class="h-4 w-4" />
                                    VERIFIED MEMBER
                                </div>

                                <h1 class="break-words text-2xl font-bold tracking-tight text-white sm:text-3xl">
                                    {{ member.first_name }} {{ member.last_name }}
                                </h1>

                                <p class="mt-2 text-sm text-blue-100/70">
                                    Member ID:
                                    <span class="font-bold tracking-wide text-white">
                                        {{ member.membership_id }}
                                    </span>
                                </p>

                                <p class="mt-2 text-sm text-blue-100/60">
                                    Manage your personal information and membership details.
                                </p>
                            </div>
                        </div>

                        <!-- ACTION BUTTONS -->
                        <div class="flex flex-wrap justify-center gap-3 sm:justify-start lg:justify-end">
                            <Button
                                v-if="!isEditing"
                                @click="isEditing = true"
                                class="h-11 rounded-xl bg-white px-5 font-semibold text-[#0A2342] shadow-lg hover:bg-slate-100"
                            >
                                <Pencil class="mr-2 h-4 w-4" />
                                Edit Profile
                            </Button>

                            <template v-else>
                                <Button
                                    @click="cancelEditing"
                                    variant="outline"
                                    class="h-11 rounded-xl border-white/30 bg-white/10 px-5 text-white hover:bg-white/20"
                                >
                                    Cancel
                                </Button>

                                <Button
                                    @click="submit"
                                    :disabled="form.processing"
                                    class="h-11 rounded-xl bg-orange-500 px-5 font-semibold text-white hover:bg-orange-600"
                                >
                                    <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                                    <Save v-else class="mr-2 h-4 w-4" />
                                    {{ form.processing ? 'Saving...' : 'Save Changes' }}
                                </Button>
                            </template>
                        </div>
                    </div>
                </section>

                <!-- PAGE CONTENT -->
                <div class="grid min-w-0 gap-6 xl:grid-cols-[340px_minmax(0,1fr)]">

                    <!-- LEFT SIDEBAR -->
                    <aside class="space-y-6">

                        <!-- PROFILE OVERVIEW -->
                        <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
                            <div class="mb-5 flex items-center justify-between">
                                <div>
                                    <h2 class="text-lg font-bold text-slate-900">Profile Overview</h2>
                                    <p class="mt-1 text-xs text-slate-500">Your membership details</p>
                                </div>
                                <div class="rounded-xl bg-blue-50 p-2.5 text-blue-700">
                                    <ShieldCheck class="h-5 w-5" />
                                </div>
                            </div>

                            <div class="space-y-1">
                                <div
                                    v-for="item in overview"
                                    :key="item.label"
                                    class="flex items-start gap-3 rounded-xl px-3 py-3 transition hover:bg-slate-50"
                                >
                                    <div class="mt-0.5 rounded-lg bg-slate-100 p-2 text-slate-500">
                                        <component :is="item.icon" class="h-4 w-4" />
                                    </div>

                                    <div class="min-w-0 flex-1">
                                        <p class="text-xs font-medium text-slate-500">
                                            {{ item.label }}
                                        </p>
                                        <p class="mt-1 break-words text-sm font-semibold text-slate-800">
                                            {{ item.value }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <!-- EMPLOYMENT CARD -->
                        <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-orange-500 to-orange-600 p-6 text-white shadow-lg">
                            <div class="absolute -right-10 -top-10 h-36 w-36 rounded-full bg-white/10"></div>

                            <div class="relative">
                                <div class="flex items-center gap-3">
                                    <div class="rounded-xl bg-white/15 p-2.5">
                                        <Briefcase class="h-5 w-5" />
                                    </div>
                                    <h3 class="text-lg font-bold">Employment</h3>
                                </div>

                                <div class="mt-6 space-y-5">
                                    <div>
                                        <p class="text-xs font-medium text-orange-100">Occupation</p>
                                        <p class="mt-1 text-base font-semibold">
                                            {{ member.occupation || 'Not Provided' }}
                                        </p>
                                    </div>

                                    <div>
                                        <p class="text-xs font-medium text-orange-100">Employer</p>
                                        <p class="mt-1 text-base font-semibold">
                                            {{ member.employer || 'Not Provided' }}
                                        </p>
                                    </div>

                                    <div class="border-t border-white/20 pt-4">
                                        <p class="text-xs font-medium text-orange-100">Monthly Income</p>
                                        <p class="mt-1 text-2xl font-bold">
                                            KES {{ formatCurrency(member.monthly_income) }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <!-- SECURITY NOTE -->
                        <div class="flex items-start gap-3 rounded-2xl border border-blue-100 bg-blue-50/70 p-4">
                            <LockKeyhole class="mt-0.5 h-5 w-5 shrink-0 text-blue-700" />
                            <div>
                                <p class="text-sm font-semibold text-blue-900">Account Security</p>
                                <p class="mt-1 text-xs leading-relaxed text-blue-800/70">
                                    Your membership information is protected. Contact SACCO support if you notice incorrect details.
                                </p>
                            </div>
                        </div>
                    </aside>

                    <!-- MAIN INFORMATION -->
                    <section class="min-w-0 overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">

                        <!-- SECTION HEADER -->
                        <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-7">
                            <div>
                                <h2 class="text-xl font-bold text-slate-900">Personal Information</h2>
                                <p class="mt-1 text-sm text-slate-500">
                                    Manage your personal details and emergency contacts.
                                </p>
                            </div>

                            <span
                                class="w-fit rounded-full px-3 py-1.5 text-xs font-semibold"
                                :class="isEditing
                                    ? 'bg-orange-50 text-orange-700'
                                    : 'bg-slate-100 text-slate-600'"
                            >
                                {{ isEditing ? 'EDITING MODE' : 'VIEWING MODE' }}
                            </span>
                        </div>

                        <div class="space-y-9 p-5 sm:p-7">

                            <!-- BASIC INFORMATION -->
                            <section>
                                <div class="mb-5 flex items-center gap-3">
                                    <div class="rounded-xl bg-blue-50 p-2.5 text-blue-700">
                                        <User class="h-5 w-5" />
                                    </div>
                                    <div>
                                        <h3 class="font-bold text-slate-900">Basic Information</h3>
                                        <p class="text-xs text-slate-500">Personal and employment details</p>
                                    </div>
                                </div>

                                <div class="grid gap-5 sm:grid-cols-2">
                                    <div>
                                        <label class="form-label">First Name</label>
                                        <input :value="member.first_name" disabled class="input-modern" />
                                    </div>

                                    <div>
                                        <label class="form-label">Last Name</label>
                                        <input :value="member.last_name" disabled class="input-modern" />
                                    </div>

                                    <div>
                                        <label class="form-label">Middle Name</label>
                                        <input v-model="form.middle_name" :disabled="!isEditing" class="input-modern" />
                                        <p v-if="form.errors.middle_name" class="form-error">{{ form.errors.middle_name }}</p>
                                    </div>

                                    <div>
                                        <label class="form-label">Email Address</label>
                                        <div class="relative">
                                            <Mail class="field-icon" />
                                            <input :value="user.email" disabled class="input-modern with-icon" />
                                        </div>
                                    </div>

                                    <div>
                                        <label class="form-label">Phone Number</label>
                                        <div class="relative">
                                            <Phone class="field-icon" />
                                            <input :value="user.phone || member.phone" disabled class="input-modern with-icon" />
                                        </div>
                                    </div>

                                    <div>
                                        <label class="form-label">Occupation</label>
                                        <input v-model="form.occupation" :disabled="!isEditing" class="input-modern" />
                                        <p v-if="form.errors.occupation" class="form-error">{{ form.errors.occupation }}</p>
                                    </div>

                                    <div>
                                        <label class="form-label">Employer</label>
                                        <input v-model="form.employer" :disabled="!isEditing" class="input-modern" />
                                        <p v-if="form.errors.employer" class="form-error">{{ form.errors.employer }}</p>
                                    </div>

                                    <div>
                                        <label class="form-label">Monthly Income (KES)</label>
                                        <div class="relative">
                                            <Wallet class="field-icon" />
                                            <input
                                                v-model="form.monthly_income"
                                                type="number"
                                                min="0"
                                                :disabled="!isEditing"
                                                class="input-modern with-icon"
                                            />
                                        </div>
                                        <p v-if="form.errors.monthly_income" class="form-error">{{ form.errors.monthly_income }}</p>
                                    </div>

                                    <div>
                                        <label class="form-label">Marital Status</label>
                                        <select v-model="form.marital_status" :disabled="!isEditing" class="input-modern">
                                            <option value="">Select Status</option>
                                            <option value="single">Single</option>
                                            <option value="married">Married</option>
                                            <option value="divorced">Divorced</option>
                                            <option value="widowed">Widowed</option>
                                        </select>
                                        <p v-if="form.errors.marital_status" class="form-error">{{ form.errors.marital_status }}</p>
                                    </div>
                                </div>
                            </section>

                            <div class="border-t border-slate-100"></div>

                            <!-- ADDRESS INFORMATION -->
                            <section>
                                <div class="mb-5 flex items-center gap-3">
                                    <div class="rounded-xl bg-orange-50 p-2.5 text-orange-600">
                                        <MapPinned class="h-5 w-5" />
                                    </div>
                                    <div>
                                        <h3 class="font-bold text-slate-900">Address Information</h3>
                                        <p class="text-xs text-slate-500">Your residential and postal address</p>
                                    </div>
                                </div>

                                <div class="grid gap-5 sm:grid-cols-2">
                                    <div>
                                        <label class="form-label">Physical Address</label>
                                        <input v-model="form.physical_address" :disabled="!isEditing" class="input-modern" />
                                        <p v-if="form.errors.physical_address" class="form-error">{{ form.errors.physical_address }}</p>
                                    </div>

                                    <div>
                                        <label class="form-label">Postal Address</label>
                                        <input v-model="form.postal_address" :disabled="!isEditing" class="input-modern" />
                                        <p v-if="form.errors.postal_address" class="form-error">{{ form.errors.postal_address }}</p>
                                    </div>

                                    <div>
                                        <label class="form-label">City / Town</label>
                                        <input v-model="form.city" :disabled="!isEditing" class="input-modern" />
                                        <p v-if="form.errors.city" class="form-error">{{ form.errors.city }}</p>
                                    </div>

                                    <div>
                                        <label class="form-label">County</label>
                                        <input v-model="form.county" :disabled="!isEditing" class="input-modern" />
                                        <p v-if="form.errors.county" class="form-error">{{ form.errors.county }}</p>
                                    </div>

                                    <div>
                                        <label class="form-label">Country</label>
                                        <select v-model="form.country" :disabled="!isEditing" class="input-modern">
                                            <option value="">Select Country</option>
                                            <option value="Kenya">Kenya</option>
                                            <option value="Uganda">Uganda</option>
                                            <option value="Tanzania">Tanzania</option>
                                            <option value="Rwanda">Rwanda</option>
                                            <option value="Burundi">Burundi</option>
                                            <option value="South Sudan">South Sudan</option>
                                        </select>
                                        <p v-if="form.errors.country" class="form-error">{{ form.errors.country }}</p>
                                    </div>
                                </div>
                            </section>

                            <div class="border-t border-slate-100"></div>

                            <!-- EMERGENCY CONTACT -->
                            <section>
                                <div class="mb-5 flex items-center gap-3">
                                    <div class="rounded-xl bg-emerald-50 p-2.5 text-emerald-600">
                                        <Phone class="h-5 w-5" />
                                    </div>
                                    <div>
                                        <h3 class="font-bold text-slate-900">Emergency Contact</h3>
                                        <p class="text-xs text-slate-500">Person to contact in case of an emergency</p>
                                    </div>
                                </div>

                                <div class="grid gap-5 sm:grid-cols-2">
                                    <div>
                                        <label class="form-label">Contact Name</label>
                                        <input v-model="form.emergency_contact_name" :disabled="!isEditing" class="input-modern" />
                                        <p v-if="form.errors.emergency_contact_name" class="form-error">{{ form.errors.emergency_contact_name }}</p>
                                    </div>

                                    <div>
                                        <label class="form-label">Contact Phone</label>
                                        <input v-model="form.emergency_contact_phone" :disabled="!isEditing" class="input-modern" />
                                        <p v-if="form.errors.emergency_contact_phone" class="form-error">{{ form.errors.emergency_contact_phone }}</p>
                                    </div>

                                    <div>
                                        <label class="form-label">Relationship</label>
                                        <input v-model="form.emergency_contact_relationship" :disabled="!isEditing" class="input-modern" />
                                        <p v-if="form.errors.emergency_contact_relationship" class="form-error">{{ form.errors.emergency_contact_relationship }}</p>
                                    </div>
                                </div>
                            </section>

                            <!-- BOTTOM ACTIONS -->
                            <div v-if="isEditing" class="flex flex-col-reverse justify-end gap-3 border-t border-slate-100 pt-6 sm:flex-row">
                                <Button
                                    @click="cancelEditing"
                                    variant="outline"
                                    class="h-11 rounded-xl px-6"
                                >
                                    Cancel
                                </Button>

                                <Button
                                    @click="submit"
                                    :disabled="form.processing"
                                    class="h-11 rounded-xl bg-[#0A2342] px-7 text-white hover:bg-[#12365D]"
                                >
                                    <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                                    <Save v-else class="mr-2 h-4 w-4" />
                                    {{ form.processing ? 'Saving...' : 'Save Changes' }}
                                </Button>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </main>
    </AppLayout>
</template>

<style scoped>
.form-label {
    display: block;
    margin-bottom: 0.55rem;
    font-size: 0.8125rem;
    font-weight: 600;
    color: #475569;
}

.input-modern {
    width: 100%;
    min-width: 0;
    min-height: 46px;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    background-color: #fff;
    padding: 0.75rem 0.9rem;
    font-size: 0.875rem;
    color: #0f172a;
    outline: none;
    transition: border-color 0.2s, box-shadow 0.2s, background-color 0.2s;
}

.input-modern:focus {
    border-color: #f97316;
    box-shadow: 0 0 0 3px rgb(249 115 22 / 12%);
}

.input-modern:disabled {
    cursor: not-allowed;
    background-color: #f8fafc;
    color: #64748b;
    border-color: #e9eef5;
}

.input-modern.with-icon {
    padding-left: 2.65rem;
}

.field-icon {
    position: absolute;
    left: 0.9rem;
    top: 50%;
    width: 16px;
    height: 16px;
    color: #94a3b8;
    transform: translateY(-50%);
    pointer-events: none;
}

.form-error {
    margin-top: 0.35rem;
    font-size: 0.75rem;
    color: #e11d48;
}
</style>
