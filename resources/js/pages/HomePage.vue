<script setup>
import { useRouter } from 'vue-router';
import AppButton from '../components/AppButton.vue';
import AppLogo from '../components/AppLogo.vue';

const router = useRouter();

const securityFacts = [
    'Encrypted with AES-256-GCM before anything leaves your browser',
    'Your master password never leaves your browser',
    "A forgotten master password can't be recovered, so choose one you'll remember",
];
</script>

<template>
    <main class="mx-auto max-w-lg px-4 py-10 text-center">
        <AppLogo />

        <h1 class="mt-8 text-3xl font-bold">Your passwords, encrypted in your browser.</h1>
        <p class="mt-3 text-mist/70">
            Gybna encrypts everything on your device first, so the server never sees your passwords.
        </p>

        <div class="mt-6 flex justify-center gap-3">
            <AppButton @click="router.push('/register')">Create account</AppButton>
            <AppButton variant="ghost" @click="router.push('/login')">Log in</AppButton>
        </div>

        <hr class="my-8 border-mist/20" />

        <ul class="list-disc space-y-2 pl-5 text-left text-mist/80">
            <li v-for="fact in securityFacts" :key="fact">{{ fact }}</li>
        </ul>
    </main>
</template>
