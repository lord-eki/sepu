
<script setup lang="ts">
import { Link, useForm, usePage, Head } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import {
    User, Camera, FileText, Upload, X, CheckCircle2,
    AlertCircle, LoaderCircle, MapPin, Briefcase, ShieldCheck
} from 'lucide-vue-next';

interface Props {
    user: {
        name?: string;
        email?: string;
        phone?: string;
    };
    idTypes: Record<string, string>;
    genders: Record<string, string>;
    maritalStatuses: Record<string, string>;
}

interface ProfileForm {
    first_name: string;
    last_name: string;
    middle_name: string;
    date_of_birth: string;
    gender: string;
    marital_status: string;
    email: string;
    phone: string;
    physical_address: string;
    city: string;
    county: string;
    postal_address: string;
    id_type: string;
    id_number: string;
    occupation: string;
    employer: string;
    monthly_income: string;
    profile_photo: File | null;
    documents: File[];
    emergency_contact_name: string;
    emergency_contact_phone: string;
    emergency_contact_relationship: string;
}

const props = defineProps<Props>();

const page = usePage();
const flash = computed(() => (page.props as any).flash || {});

const flashMessage = ref<string | null>(null);
const flashType = ref<'success' | 'error'>('success');
const uploadError = ref('');

const photoInput = ref<HTMLInputElement | null>(null);
const documentsInput = ref<HTMLInputElement | null>(null);

const photoPreview = ref<string | null>(null);
const selectedDocuments = ref<File[]>([]);

const nameParts = (props.user?.name || '').trim().split(/\s+/).filter(Boolean);

const form = useForm<ProfileForm>({
    first_name: nameParts[0] || '',
    last_name: nameParts.slice(1).join(' ') || '',
    middle_name: '',
    date_of_birth: '',
    gender: '',
    marital_status: '',
    email: props.user?.email || '',
    phone: props.user?.phone || '',
    physical_address: '',
    city: '',
    county: '',
    postal_address: '',
    id_type: '',
    id_number: '',
    occupation: '',
    employer: '',
    monthly_income: '',
    profile_photo: null,
    documents: [],
    emergency_contact_name: '',
    emergency_contact_phone: '',
    emergency_contact_relationship: '',
});

const isFormValid = computed(() => {
    return Boolean(
        form.first_name &&
        form.last_name &&
        form.date_of_birth &&
        form.gender &&
        form.marital_status &&
        form.physical_address &&
        form.id_type &&
        form.id_number &&
        form.occupation &&
        form.employer &&
        form.monthly_income &&
        form.emergency_contact_name &&
        form.emergency_contact_phone &&
        form.emergency_contact_relationship
    );
});

const showFlash = (message: string, type: 'success' | 'error') => {
    flashMessage.value = message;
    flashType.value = type;

    window.setTimeout(() => {
        flashMessage.value = null;
    }, 5000);
};

watch(flash, (value) => {
    if (value.success) {
        showFlash(value.success, 'success');
        photoPreview.value = null;
        selectedDocuments.value = [];
        form.reset();
    } else if (value.error) {
        showFlash(value.error, 'error');
    }
});

const handlePhotoUpload = (event: Event) => {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];

    if (!file) return;

    if (!file.type.startsWith('image/')) {
        showFlash('Please select a valid image.', 'error');
        input.value = '';
        return;
    }

    if (file.size > 5 * 1024 * 1024) {
        showFlash('Profile photo must not exceed 5 MB.', 'error');
        input.value = '';
        return;
    }

    if (photoPreview.value) {
        URL.revokeObjectURL(photoPreview.value);
    }

    photoPreview.value = URL.createObjectURL(file);
    form.profile_photo = file;
};

const handleDocumentsUpload = (event: Event) => {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];

    uploadError.value = '';

    if (!file) return;

    if (file.type !== 'application/pdf') {
        uploadError.value = 'Please upload a PDF document.';
        input.value = '';
        return;
    }

    if (file.size > 10 * 1024 * 1024) {
        uploadError.value = 'The PDF must not exceed 10 MB.';
        input.value = '';
        return;
    }

    selectedDocuments.value = [file];
    form.documents = [file];
};

const removeDocument = () => {
    selectedDocuments.value = [];
    form.documents = [];

    if (documentsInput.value) {
        documentsInput.value.value = '';
    }

    uploadError.value = '';
};

const submit = () => {
    form.post(route('profile.complete.store'), {
        forceFormData: true,
    });
};

onBeforeUnmount(() => {
    if (photoPreview.value) {
        URL.revokeObjectURL(photoPreview.value);
    }
});
</script>

<template>
    <Head title="Complete Your Profile" />

    <div class="min-h-screen bg-slate-50 dark:bg-gray-950">

        <!-- Header -->
        <header class="sticky top-0 z-30 border-b border-white/10 bg-[#0A2342] shadow-md">
            <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3 sm:px-6">
                <div>
                    <h1 class="text-lg font-bold text-white sm:text-xl">
                        Complete Your Profile
                    </h1>
                    <p class="text-xs text-blue-200">
                        SEPU SACCO Membership
                    </p>
                </div>

                <Link
                    :href="route('logout')"
                    method="post"
                    class="rounded-lg bg-orange-500 px-3 py-2 text-xs font-semibold text-white transition hover:bg-orange-600 sm:px-4 sm:text-sm"
                >
                    Logout
                </Link>
            </div>
        </header>

        <!-- Flash Messages -->
        <div class="mx-auto max-w-5xl px-4 pt-4">
            <transition
                enter-active-class="transition duration-300 ease-out"
                enter-from-class="opacity-0 -translate-y-2"
                enter-to-class="opacity-100 translate-y-0"
                leave-active-class="transition duration-200 ease-in"
                leave-to-class="opacity-0"
            >
                <div
                    v-if="flashMessage"
                    class="mb-3 flex items-center gap-3 rounded-lg border px-4 py-3 text-sm"
                    :class="flashType === 'success'
                        ? 'border-green-200 bg-green-50 text-green-800 dark:border-green-900 dark:bg-green-950/40 dark:text-green-400'
                        : 'border-red-200 bg-red-50 text-red-800 dark:border-red-900 dark:bg-red-950/40 dark:text-red-400'"
                >
                    <CheckCircle2 v-if="flashType === 'success'" class="h-5 w-5 shrink-0" />
                    <AlertCircle v-else class="h-5 w-5 shrink-0" />

                    <span class="flex-1">{{ flashMessage }}</span>

                    <button type="button" @click="flashMessage = null">
                        <X class="h-4 w-4" />
                    </button>
                </div>
            </transition>
        </div>

        <!-- Main Content -->
        <main class="mx-auto max-w-5xl px-4 py-5 sm:px-6">

            <form @submit.prevent="submit" class="space-y-4">

                <!-- Welcome -->
                <div class="rounded-xl border border-gray-200 border-l-4 border-l-orange-500 bg-white p-4 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                    <h2 class="text-base font-bold text-[#0A2342] dark:text-white">
                        Welcome to SEPU SACCO
                    </h2>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Complete the information below to finalize your membership profile.
                        Fields marked with * are required.
                    </p>
                </div>

                <!-- Profile Photo -->
                <section class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-800 dark:bg-gray-900 sm:p-5">
                    <div class="mb-3">
                        <h3 class="font-semibold text-gray-900 dark:text-white">Profile Photo</h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Upload a clear passport-style photo (maximum 5 MB).
                        </p>
                    </div>

                    <div class="flex items-center gap-4">
                        <div class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-full bg-gray-100 ring-2 ring-orange-500 dark:bg-gray-800">
                            <img
                                v-if="photoPreview"
                                :src="photoPreview"
                                alt="Profile preview"
                                class="h-full w-full object-cover"
                            />
                            <User v-else class="h-8 w-8 text-gray-400" />
                        </div>

                        <input
                            ref="photoInput"
                            type="file"
                            accept="image/*"
                            class="hidden"
                            @change="handlePhotoUpload"
                        />

                        <button
                            type="button"
                            @click="photoInput?.click()"
                            class="inline-flex h-9 items-center gap-2 rounded-lg border border-orange-200 bg-orange-50 px-3 text-sm font-medium text-orange-700 transition hover:bg-orange-100 dark:border-orange-900 dark:bg-orange-950/30 dark:text-orange-400"
                        >
                            <Camera class="h-4 w-4" />
                            {{ photoPreview ? 'Change Photo' : 'Upload Photo' }}
                        </button>
                    </div>

                    <p v-if="form.errors.profile_photo" class="mt-2 text-xs text-red-500">
                        {{ form.errors.profile_photo }}
                    </p>
                </section>

                <!-- Personal Information -->
                <section class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-800 dark:bg-gray-900 sm:p-5">
                    <h3 class="mb-1 font-semibold text-gray-900 dark:text-white">
                        Personal Information
                    </h3>
                    <p class="mb-4 text-xs text-gray-500 dark:text-gray-400">
                        Your basic personal details.
                    </p>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <div>
                            <label class="field-label">First Name *</label>
                            <input v-model="form.first_name" readonly class="field-input field-readonly" />
                        </div>

                        <div>
                            <label class="field-label">Last Name *</label>
                            <input v-model="form.last_name" readonly class="field-input field-readonly" />
                        </div>

                        <div>
                            <label class="field-label">Other Names</label>
                            <input v-model="form.middle_name" class="field-input" />
                        </div>

                        <div>
                            <label class="field-label">Date of Birth *</label>
                            <input v-model="form.date_of_birth" type="date" class="field-input" />
                        </div>

                        <div>
                            <label class="field-label">Gender *</label>
                            <select v-model="form.gender" class="field-input">
                                <option value="">Select Gender</option>
                                <option v-for="(label, value) in genders" :key="value" :value="value">
                                    {{ label }}
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="field-label">Marital Status *</label>
                            <select v-model="form.marital_status" class="field-input">
                                <option value="">Select Status</option>
                                <option v-for="(label, value) in maritalStatuses" :key="value" :value="value">
                                    {{ label }}
                                </option>
                            </select>
                        </div>
                    </div>
                </section>

                <!-- Contact Information -->
                <section class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-800 dark:bg-gray-900 sm:p-5">
                    <div class="mb-4 flex items-center gap-2">
                        <MapPin class="h-5 w-5 text-orange-500" />
                        <div>
                            <h3 class="font-semibold text-gray-900 dark:text-white">Contact Information</h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Your contact and residential details.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <div>
                            <label class="field-label">Email Address</label>
                            <input v-model="form.email" type="email" readonly class="field-input field-readonly" />
                        </div>

                        <div>
                            <label class="field-label">Phone Number</label>
                            <input v-model="form.phone" readonly class="field-input field-readonly" />
                        </div>

                        <div>
                            <label class="field-label">Physical Address *</label>
                            <input v-model="form.physical_address" class="field-input" placeholder="Estate, street, etc." />
                        </div>

                        <div>
                            <label class="field-label">City / Town</label>
                            <input v-model="form.city" class="field-input" placeholder="Enter city or town" />
                        </div>

                        <div>
                            <label class="field-label">County</label>
                            <input v-model="form.county" class="field-input" placeholder="Enter county" />
                        </div>

                        <div>
                            <label class="field-label">Postal Address</label>
                            <input v-model="form.postal_address" class="field-input" placeholder="P.O. Box" />
                        </div>
                    </div>
                </section>

                <!-- Identification -->
                <section class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-800 dark:bg-gray-900 sm:p-5">
                    <div class="mb-4 flex items-center gap-2">
                        <ShieldCheck class="h-5 w-5 text-orange-500" />
                        <div>
                            <h3 class="font-semibold text-gray-900 dark:text-white">Identification</h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Your official identification details.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="field-label">ID Type *</label>
                            <select v-model="form.id_type" class="field-input">
                                <option value="">Select ID Type</option>
                                <option v-for="(label, value) in idTypes" :key="value" :value="value">
                                    {{ label }}
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="field-label">ID Number *</label>
                            <input v-model="form.id_number" class="field-input" placeholder="Enter ID number" />
                        </div>
                    </div>
                </section>

                <!-- Employment Information -->
                <section class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-800 dark:bg-gray-900 sm:p-5">
                    <div class="mb-4 flex items-center gap-2">
                        <Briefcase class="h-5 w-5 text-orange-500" />
                        <div>
                            <h3 class="font-semibold text-gray-900 dark:text-white">Employment Information</h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Your occupation and income details.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <div>
                            <label class="field-label">Occupation *</label>
                            <input v-model="form.occupation" class="field-input" placeholder="Your occupation" />
                        </div>

                        <div>
                            <label class="field-label">Employer *</label>
                            <input v-model="form.employer" class="field-input" placeholder="Employer / Business" />
                        </div>

                        <div>
                            <label class="field-label">Monthly Income (KES) *</label>
                            <input v-model="form.monthly_income" type="number" min="0" class="field-input" placeholder="e.g. 25000" />
                        </div>
                    </div>
                </section>

                <!-- Supporting Documents -->
                <section class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-800 dark:bg-gray-900 sm:p-5">
                    <div class="mb-3 flex items-center gap-2">
                        <FileText class="h-5 w-5 text-orange-500" />
                        <div>
                            <h3 class="font-semibold text-gray-900 dark:text-white">Supporting Documents</h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                Upload all required documents as one combined PDF.
                            </p>
                        </div>
                    </div>

                    <div class="rounded-lg border border-orange-200 bg-orange-50 p-3 dark:border-orange-900 dark:bg-orange-950/20">
                        <p class="mb-2 text-sm font-semibold text-orange-800 dark:text-orange-400">
                            Required Documents
                        </p>

                        <ul class="grid gap-1 text-xs text-gray-700 sm:grid-cols-2 dark:text-gray-300">
                            <li>• National ID (Front and Back)</li>
                            <li>• Recent passport-size photo</li>
                            <li>• KRA PIN Certificate</li>
                            <li>• Other relevant supporting documents (if applicable)</li>
                        </ul>

                        <p class="mt-3 text-xs text-orange-700 dark:text-orange-400">
                            Combine the documents into a single PDF file. Maximum file size: 10 MB.
                        </p>
                    </div>

                    <input
                        ref="documentsInput"
                        type="file"
                        accept=".pdf,application/pdf"
                        class="hidden"
                        @change="handleDocumentsUpload"
                    />

                    <button
                        type="button"
                        @click="documentsInput?.click()"
                        class="mt-4 inline-flex h-9 items-center gap-2 rounded-lg border border-orange-200 bg-orange-50 px-3 text-sm font-medium text-orange-700 transition hover:bg-orange-100 dark:border-orange-900 dark:bg-orange-950/30 dark:text-orange-400"
                    >
                        <Upload class="h-4 w-4" />
                        {{ selectedDocuments.length ? 'Replace PDF' : 'Upload Combined PDF' }}
                    </button>

                    <p v-if="uploadError" class="mt-2 text-xs text-red-500">
                        {{ uploadError }}
                    </p>

                    <div
                        v-for="doc in selectedDocuments"
                        :key="doc.name"
                        class="mt-3 flex items-center justify-between gap-3 rounded-lg border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-800"
                    >
                        <div class="flex min-w-0 items-center gap-3">
                            <FileText class="h-5 w-5 shrink-0 text-red-500" />
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-gray-800 dark:text-gray-200">
                                    {{ doc.name }}
                                </p>
                                <p class="text-xs text-gray-500">
                                    PDF · {{ (doc.size / 1024 / 1024).toFixed(2) }} MB
                                </p>
                            </div>
                        </div>

                        <button
                            type="button"
                            @click="removeDocument"
                            class="shrink-0 text-xs font-medium text-red-600 hover:text-red-800"
                        >
                            Remove
                        </button>
                    </div>

                    <p v-if="form.errors.documents" class="mt-2 text-xs text-red-500">
                        {{ form.errors.documents }}
                    </p>
                </section>

                <!-- Emergency Contact -->
                <section class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-800 dark:bg-gray-900 sm:p-5">
                    <h3 class="mb-1 font-semibold text-gray-900 dark:text-white">
                        Emergency Contact
                    </h3>
                    <p class="mb-4 text-xs text-gray-500 dark:text-gray-400">
                        Someone we can reach in case of an emergency.
                    </p>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <div>
                            <label class="field-label">Full Name *</label>
                            <input v-model="form.emergency_contact_name" class="field-input" placeholder="Contact's full name" />
                        </div>

                        <div>
                            <label class="field-label">Phone Number *</label>
                            <input v-model="form.emergency_contact_phone" type="tel" class="field-input" placeholder="Contact phone" />
                        </div>

                        <div>
                            <label class="field-label">Relationship *</label>
                            <input v-model="form.emergency_contact_relationship" class="field-input" placeholder="e.g. Spouse, Parent" />
                        </div>
                    </div>
                </section>

                <!-- Submit -->
                <div class="flex flex-col-reverse items-stretch justify-between gap-3 border-t border-gray-200 pt-4 sm:flex-row sm:items-center dark:border-gray-800">
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Please review your details before submitting.
                    </p>

                    <button
                        type="submit"
                        :disabled="form.processing || !isFormValid"
                        class="inline-flex h-11 items-center justify-center gap-2 rounded-lg bg-[#0A2342] px-6 text-sm font-semibold text-white shadow-sm transition hover:bg-orange-500 disabled:cursor-not-allowed disabled:bg-gray-400"
                    >
                        <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                        {{ form.processing ? 'Saving Profile...' : 'Complete Profile' }}
                    </button>
                </div>

            </form>
        </main>
    </div>
</template>


<style scoped>
.field-label {
    display: block;
    margin-bottom: 0.25rem;
    font-size: 0.75rem;
    line-height: 1rem;
    font-weight: 500;
    color: #374151;
}

.dark .field-label {
    color: #d1d5db;
}

.field-input {
    display: block;
    width: 100%;
    min-width: 0;
    height: 2.5rem;
    padding: 0 0.75rem;
    border: 1px solid #d1d5db;
    border-radius: 0.5rem;
    background-color: #ffffff;
    color: #111827;
    font-size: 0.875rem;
    line-height: 1.25rem;
    outline: none;
    transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.field-input::placeholder {
    color: #9ca3af;
}

.field-input:focus {
    border-color: #f97316;
    box-shadow: 0 0 0 2px rgb(249 115 22 / 15%);
}

.dark .field-input {
    border-color: #374151;
    background-color: #1f2937;
    color: #ffffff;
}

.dark .field-input::placeholder {
    color: #6b7280;
}

.field-readonly {
    cursor: not-allowed;
    background-color: #f3f4f6;
    color: #6b7280;
}

.dark .field-readonly {
    background-color: #1f2937;
    color: #9ca3af;
}

.field-input:disabled {
    cursor: not-allowed;
    opacity: 0.7;
}

@media (max-width: 640px) {
    .field-input {
        font-size: 16px;
    }
}
</style>
