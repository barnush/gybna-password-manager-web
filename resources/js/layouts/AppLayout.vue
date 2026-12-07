<script setup>
import axios from 'axios';
import { ref } from 'vue';
import AppButton from '../components/AppButton.vue';
import AppLogo from '../components/AppLogo.vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuth } from '../composables/useAuth.js';
import { useVault } from '../composables/useVault.js';

const route = useRoute();
const router = useRouter();
const { clearSession } = useAuth();
const { lockVault } = useVault();

const isLoggingOut = ref(false);

function lock() {
    lockVault();
    router.push('/unlock');
}

async function logOut() {
    isLoggingOut.value = true;

    try {
        await axios.delete('/tokens/current');
    } catch {
    } finally {
        lockVault();
        clearSession();
        isLoggingOut.value = false;
        router.push('/login');
    }
}

const navigationLinks = [
    { label: 'Vault', path: '/vault' },
    { label: 'Settings', path: '/settings' },
];
</script>

<template>
    <div class="min-h-screen">
        <header class="border-b border-mist/10">
            <div class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-4 px-4 py-3">
                <RouterLink to="/vault" class="rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-mint">
                    <AppLogo />
                </RouterLink>
                <nav class="flex items-center gap-1">
                    <RouterLink
                        v-for="link in navigationLinks"
                        :key="link.path"
                        :to="link.path"
                        :class="route.path.startsWith(link.path) ? 'text-mint' : 'text-mist/70 hover:text-mist'"
                        class="rounded-xl px-3 py-2 font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-mint"
                    >
                        {{ link.label }}
                    </RouterLink>
                </nav>
                <div class="flex items-center gap-2">
                    <AppButton variant="ghost" @click="lock">Lock</AppButton>
                    <AppButton variant="ghost" :loading="isLoggingOut" @click="logOut">Log out</AppButton>
                </div>
            </div>
        </header>
        <main class="mx-auto max-w-5xl px-4 py-8">
            <slot />
        </main>
    </div>
</template>
