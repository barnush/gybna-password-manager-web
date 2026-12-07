<script setup>
import { onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import AppButton from '../components/AppButton.vue';
import AppInput from '../components/AppInput.vue';
import GuestLayout from '../layouts/GuestLayout.vue';
import { useAuth } from '../composables/useAuth.js';
import { useVault } from '../composables/useVault.js';
import { deriveKeys } from '../crypto/deriveKeys.js';
import { unprotectVaultKey } from '../crypto/encryption.js';

const router = useRouter();
const { user, fetchUser, clearSession } = useAuth();
const { unlockVault } = useVault();

const masterPassword = ref('');
const errorMessage = ref('');
const isSubmitting = ref(false);

async function loadUser() {
    if (user.value) {
        return;
    }

    try {
        await fetchUser();
    } catch (error) {
        if (error.response?.status === 401) {
            clearSession();
            router.push('/login');
        } else {
            errorMessage.value = 'Could not load your account. Please refresh the page.';
        }
    }
}

async function unlock() {
    if (!user.value) {
        return;
    }

    errorMessage.value = '';
    isSubmitting.value = true;

    try {
        const kdfSettings = {
            iterations: user.value.kdfIterations,
            memory: user.value.kdfMemory,
            parallelism: user.value.kdfParallelism,
        };

        const { encryptionKey } = await deriveKeys(masterPassword.value, user.value.kdfSalt, kdfSettings);
        const vaultKey = await unprotectVaultKey(user.value.protectedVaultKey, user.value.protectedVaultKeyIv, encryptionKey);

        unlockVault(vaultKey);
        router.push('/vault');
    } catch {
        errorMessage.value = 'The master password is wrong.';
    } finally {
        isSubmitting.value = false;
    }
}

onMounted(loadUser);
</script>

<template>
    <GuestLayout title="Unlock vault">
        <form class="flex flex-col gap-4" @submit.prevent="unlock">
            <p v-if="user" class="text-sm text-mist/70">
                Logged in as <b class="text-mist">{{ user.email }}</b>
            </p>

            <AppInput
                v-model="masterPassword"
                label="Master password"
                type="password"
                autocomplete="current-password"
                required
            />

            <p v-if="errorMessage" class="text-sm text-red-400">{{ errorMessage }}</p>

            <AppButton type="submit" :loading="isSubmitting">Unlock</AppButton>
        </form>
    </GuestLayout>
</template>
