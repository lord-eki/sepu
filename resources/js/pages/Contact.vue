
<script setup lang="ts">
import PublicLayout from '@/layouts/PublicLayout.vue';
import { Head } from '@inertiajs/vue3';
import {
    Clock,
    Mail,
    MapPin,
    Phone,
    Send,
    MessageCircle,
} from 'lucide-vue-next';

const props = defineProps<{
    settings: Record<string, any>;
}>();

const s = props.settings ?? {};
</script>

<template>
    <PublicLayout>
        <Head title="Contact Us | SEPU SACCO" />

        <main class="relative overflow-hidden bg-slate-50 dark:bg-gray-950">
            <!-- Background accents -->
            <div class="pointer-events-none absolute -right-40 -top-40 h-96 w-96 rounded-full bg-blue-300/20 blur-3xl dark:bg-blue-700/10"></div>
            <div class="pointer-events-none absolute -bottom-40 -left-40 h-96 w-96 rounded-full bg-orange-300/20 blur-3xl dark:bg-orange-700/10"></div>

            <div class="relative mx-auto max-w-7xl space-y-14 px-4 py-14 sm:px-6 sm:py-20 lg:px-8">

                <!-- Header -->
                <section class="mx-auto max-w-3xl space-y-5 text-center">
                    <span class="inline-flex items-center gap-2 rounded-full border border-orange-200 bg-orange-50 px-4 py-2 text-xs font-semibold uppercase tracking-wider text-orange-700 dark:border-orange-900/50 dark:bg-orange-950/30 dark:text-orange-400">
                        <MessageCircle class="h-4 w-4" />
                        We're Here to Help
                    </span>

                    <h1 class="text-4xl font-extrabold tracking-tight text-gray-900 sm:text-5xl dark:text-white">
                        Get in
                        <span class="bg-gradient-to-r from-blue-700 to-orange-500 bg-clip-text text-transparent dark:from-blue-400 dark:to-orange-400">
                            Touch
                        </span>
                    </h1>

                    <p class="mx-auto max-w-2xl text-base leading-8 text-gray-600 sm:text-lg dark:text-gray-300">
                        Have questions or need assistance? Our team is ready to support you.
                        Reach out through any of the contact options below.
                    </p>
                </section>

                <!-- Contact information -->
                <section class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    <article class="rounded-2xl border border-gray-200 bg-white p-6 text-center shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-lg dark:border-gray-800 dark:bg-gray-900">
                        <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-xl bg-orange-50 text-orange-600 dark:bg-orange-500/10 dark:text-orange-400">
                            <Phone class="h-6 w-6" />
                        </div>

                        <h2 class="font-bold text-gray-900 dark:text-white">Call Us</h2>

                        <a
                            v-if="s.sacco_phone?.value"
                            :href="`tel:${s.sacco_phone.value}`"
                            class="mt-2 block break-words text-sm text-gray-600 hover:text-orange-600 dark:text-gray-400 dark:hover:text-orange-400"
                        >
                            {{ s.sacco_phone.value }}
                        </a>
                        <p v-else class="mt-2 text-sm text-gray-500">Contact details unavailable</p>
                    </article>

                    <article class="rounded-2xl border border-gray-200 bg-white p-6 text-center shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-lg dark:border-gray-800 dark:bg-gray-900">
                        <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-xl bg-blue-50 text-blue-700 dark:bg-blue-500/10 dark:text-blue-400">
                            <Mail class="h-6 w-6" />
                        </div>

                        <h2 class="font-bold text-gray-900 dark:text-white">Email Us</h2>

                        <a
                            v-if="s.sacco_email?.value"
                            :href="`mailto:${s.sacco_email.value}`"
                            class="mt-2 block break-all text-sm text-blue-600 hover:underline dark:text-blue-400"
                        >
                            {{ s.sacco_email.value }}
                        </a>
                        <p v-else class="mt-2 text-sm text-gray-500">Contact details unavailable</p>
                    </article>

                    <article class="rounded-2xl border border-gray-200 bg-white p-6 text-center shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-lg dark:border-gray-800 dark:bg-gray-900">
                        <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-xl bg-orange-50 text-orange-600 dark:bg-orange-500/10 dark:text-orange-400">
                            <MapPin class="h-6 w-6" />
                        </div>

                        <h2 class="font-bold text-gray-900 dark:text-white">Our Location</h2>
                        <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                            SEPU SACCO HQ, Nairobi, Kenya
                        </p>
                    </article>

                    <article class="rounded-2xl border border-gray-200 bg-white p-6 text-center shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-lg dark:border-gray-800 dark:bg-gray-900">
                        <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-xl bg-blue-50 text-blue-700 dark:bg-blue-500/10 dark:text-blue-400">
                            <Clock class="h-6 w-6" />
                        </div>

                        <h2 class="font-bold text-gray-900 dark:text-white">Working Hours</h2>
                        <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                            Monday – Friday
                        </p>
                        <p class="text-sm text-gray-600 dark:text-gray-400">
                            8:00 AM – 5:00 PM
                        </p>
                    </article>
                </section>

                <!-- Contact form -->
                <section class="grid gap-8 overflow-hidden rounded-3xl border border-gray-200 bg-white shadow-sm lg:grid-cols-5 dark:border-gray-800 dark:bg-gray-900">
                    <div class="relative overflow-hidden bg-gradient-to-br from-[#0A2342] to-blue-900 p-8 text-white sm:p-10 lg:col-span-2">
                        <div class="pointer-events-none absolute -bottom-16 -right-16 h-56 w-56 rounded-full bg-orange-500/20 blur-3xl"></div>

                        <div class="relative">
                            <div class="mb-6 flex h-14 w-14 items-center justify-center rounded-2xl bg-white/10 text-orange-400">
                                <Send class="h-7 w-7" />
                            </div>

                            <h2 class="text-2xl font-bold sm:text-3xl">
                                Send Us a Message
                            </h2>

                            <p class="mt-4 text-sm leading-7 text-blue-100">
                                We'd love to hear from you. Get in touch with our team
                                for assistance, enquiries, or feedback.
                            </p>

                            <div class="mt-8 space-y-4 border-t border-white/15 pt-6 text-sm text-blue-100">
                                <p class="flex items-center gap-3">
                                    <Phone class="h-4 w-4 shrink-0 text-orange-400" />
                                    Speak to our team
                                </p>
                                <p class="flex items-center gap-3">
                                    <Mail class="h-4 w-4 shrink-0 text-orange-400" />
                                    Send us an email
                                </p>
                                <p class="flex items-center gap-3">
                                    <MapPin class="h-4 w-4 shrink-0 text-orange-400" />
                                    Visit our offices
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="p-6 sm:p-10 lg:col-span-3">
                        <form class="space-y-5" @submit.prevent>
                            <div class="grid gap-5 sm:grid-cols-2">
                                <div>
                                    <label for="contact-name" class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
                                        Full Name
                                    </label>
                                    <input
                                        id="contact-name"
                                        type="text"
                                        autocomplete="name"
                                        placeholder="Your name"
                                        class="w-full rounded-xl border border-gray-300 bg-white px-4 py-3 text-sm text-gray-900 outline-none transition focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-gray-700 dark:bg-gray-950 dark:text-white"
                                    />
                                </div>

                                <div>
                                    <label for="contact-email" class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
                                        Email Address
                                    </label>
                                    <input
                                        id="contact-email"
                                        type="email"
                                        autocomplete="email"
                                        placeholder="you@example.com"
                                        class="w-full rounded-xl border border-gray-300 bg-white px-4 py-3 text-sm text-gray-900 outline-none transition focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-gray-700 dark:bg-gray-950 dark:text-white"
                                    />
                                </div>
                            </div>

                            <div>
                                <label for="contact-subject" class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Subject
                                </label>
                                <input
                                    id="contact-subject"
                                    type="text"
                                    placeholder="What is your enquiry about?"
                                    class="w-full rounded-xl border border-gray-300 bg-white px-4 py-3 text-sm text-gray-900 outline-none transition focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-gray-700 dark:bg-gray-950 dark:text-white"
                                />
                            </div>

                            <div>
                                <label for="contact-message" class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Your Message
                                </label>
                                <textarea
                                    id="contact-message"
                                    rows="5"
                                    placeholder="Write your message here..."
                                    class="w-full resize-y rounded-xl border border-gray-300 bg-white px-4 py-3 text-sm text-gray-900 outline-none transition focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-gray-700 dark:bg-gray-950 dark:text-white"
                                ></textarea>
                            </div>

                            <button
                                type="submit"
                                disabled
                                title="Connect a backend contact form endpoint to enable message submission"
                                class="inline-flex w-full cursor-not-allowed items-center justify-center gap-2 rounded-xl bg-orange-500 px-6 py-3.5 text-sm font-bold text-white opacity-70 sm:w-auto"
                            >
                                <Send class="h-4 w-4" />
                                Send Message
                            </button>

                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                Message submission will be available once the contact form is connected to the backend.
                            </p>
                        </form>
                    </div>
                </section>

                <!-- Map -->
                <section>
                    <div class="mb-5">
                        <h2 class="text-2xl font-bold text-gray-900 dark:text-white">
                            Find Our Offices
                        </h2>
                        <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                            Visit SEPU SACCO at our headquarters.
                        </p>
                    </div>

                    <div class="overflow-hidden rounded-2xl border border-gray-200 shadow-sm dark:border-gray-800">
                        <iframe
                            title="SEPU SACCO office location"
                            class="h-72 w-full sm:h-96"
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"
                            allowfullscreen
                            src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3988.857688611686!2d36.7596649!3d-1.2996543!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x182f1a68dc564e65%3A0x5b2831f1a654bf2b!2sSchool%20Equipment%20Production%20Unit!5e0!3m2!1sen!2ske!4v1730995200000!5m2!1sen!2ske"
                        ></iframe>
                    </div>
                </section>
            </div>
        </main>
    </PublicLayout>
</template>
