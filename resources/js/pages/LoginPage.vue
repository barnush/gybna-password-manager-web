<script setup>
import axios from 'axios';
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import AppButton from '../components/AppButton.vue';
import AppInput from '../components/AppInput.vue';
import GuestLayout from '../layouts/GuestLayout.vue';
import { useAuth } from '../composables/useAuth.js';
import { useVault } from '../composables/useVault.js';
import { deriveKeys } from '../crypto/deriveKeys.js';
import { toBase64 } from '../crypto/encoding.js';
import { unprotectVaultKey } from '../crypto/encryption.js';

const router = useRouter();
const { saveSession } = useAuth();
const { unlockVault } = useVault();

const email = ref('');
const masterPassword = ref('');
const errors = ref({});
const generalError = ref('');
const isSubmitting = ref(false);

async function login() {
    errors.value = {};
    generalError.value = '';
    isSubmitting.value = true;

    try {
        const kdfResponse = await axios.get('/kdf-settings', {
            params: { email: email.value },
        });

        const kdfSettings = {
            iterations: kdfResponse.data.kdfIterations,
            memory: kdfResponse.data.kdfMemory,
            parallelism: kdfResponse.data.kdfParallelism,
        };

        const { encryptionKey, authHash } = await deriveKeys(masterPassword.value, kdfResponse.data.kdfSalt, kdfSettings);

        const tokenResponse = await axios.post('/tokens', {
            email: email.value,
            authHash: toBase64(authHash),
        });

        const loggedInUser = tokenResponse.data.user;
        const vaultKey = await unprotectVaultKey(
            loggedInUser.protectedVaultKey,
            loggedInUser.protectedVaultKeyIv,
            encryptionKey,
        );

        saveSession(tokenResponse.data.token, loggedInUser);
        unlockVault(vaultKey);
        router.push('/vault');
    } catch (error) {
        const status = error.response?.status;

        if (status === 401 || status === 429) {
            generalError.value = error.response.data.message;
        } else if (status === 422) {
            const serverErrors = error.response.data.errors ?? {};
            errors.value = {
                email: serverErrors.email?.[0],
            };
        } else {
            generalError.value = 'Something went wrong. Please try again.';
        }
    } finally {
        isSubmitting.value = false;
    }
}
</script>

<template>
    <GuestLayout title="Log in">
        <form class="flex flex-col gap-4" @submit.prevent="login">
            <AppInput v-model="email" label="Email" type="email" autocomplete="email" required :error="errors.email" />
            <AppInput
                v-model="masterPassword"
                label="Master password"
                type="password"
                autocomplete="current-password"
                required
            />

            <p v-if="generalError" class="text-sm text-red-400">{{ generalError }}</p>

            <AppButton type="submit" :loading="isSubmitting">Log in</AppButton>

            <hr class="border-mist/20" />

            <p class="text-sm">
                No account yet?
                <RouterLink to="/register" class="text-mint underline">Create one here</RouterLink>
            </p>
        </form>
    </GuestLayout>
</template>
