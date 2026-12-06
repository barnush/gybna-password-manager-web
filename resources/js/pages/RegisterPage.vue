<script setup>
import axios from 'axios';
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import AppButton from '../components/AppButton.vue';
import AppInput from '../components/AppInput.vue';
import GuestLayout from '../layouts/GuestLayout.vue';
import { useAuth } from '../composables/useAuth.js';
import { useVault } from '../composables/useVault.js';
import { defaultKdfSettings, deriveKeys } from '../crypto/deriveKeys.js';
import { randomBytes, toBase64 } from '../crypto/encoding.js';
import { generateVaultKey, protectVaultKey } from '../crypto/encryption.js';

const minimumPasswordLength = 12;

const router = useRouter();
const { saveSession } = useAuth();
const { unlockVault } = useVault();

const name = ref('');
const email = ref('');
const masterPassword = ref('');
const confirmPassword = ref('');
const errors = ref({});
const generalError = ref('');
const isSubmitting = ref(false);

function validateForm() {
    const foundErrors = {};

    if (masterPassword.value.length < minimumPasswordLength) {
        foundErrors.masterPassword = `The master password must be at least ${minimumPasswordLength} characters.`;
    }

    if (confirmPassword.value !== masterPassword.value) {
        foundErrors.confirmPassword = 'The two passwords do not match.';
    }

    errors.value = foundErrors;

    return Object.keys(foundErrors).length === 0;
}

async function register() {
    generalError.value = '';

    if (!validateForm()) {
        return;
    }

    isSubmitting.value = true;

    try {
        const kdfSalt = toBase64(randomBytes(16));
        const { encryptionKey, authHash } = await deriveKeys(masterPassword.value, kdfSalt, defaultKdfSettings);

        const vaultKey = generateVaultKey();
        const { protectedVaultKey, protectedVaultKeyIv } = await protectVaultKey(vaultKey, encryptionKey);

        const response = await axios.post('/account', {
            name: name.value,
            email: email.value,
            authHash: toBase64(authHash),
            kdfSalt,
            kdfIterations: defaultKdfSettings.iterations,
            kdfMemory: defaultKdfSettings.memory,
            kdfParallelism: defaultKdfSettings.parallelism,
            protectedVaultKey,
            protectedVaultKeyIv,
        });

        saveSession(response.data.token, response.data.user);
        unlockVault(vaultKey);
        router.push('/vault');
    } catch (error) {
        if (error.response?.status === 422) {
            const serverErrors = error.response.data.errors ?? {};
            errors.value = {
                name: serverErrors.name?.[0],
                email: serverErrors.email?.[0],
            };
            generalError.value = error.response.data.message;
        } else {
            generalError.value = 'Something went wrong. Please try again.';
        }
    } finally {
        isSubmitting.value = false;
    }
}
</script>

<template>
    <GuestLayout title="Create account">
        <form class="flex flex-col gap-4" @submit.prevent="register">
            <AppInput v-model="name" label="Name" autocomplete="name" required :error="errors.name" />
            <AppInput v-model="email" label="Email" type="email" autocomplete="email" required :error="errors.email" />
            <AppInput
                v-model="masterPassword"
                label="Master password"
                type="password"
                autocomplete="new-password"
                required
                :error="errors.masterPassword"
            />
            <AppInput
                v-model="confirmPassword"
                label="Confirm master password"
                type="password"
                autocomplete="new-password"
                required
                :error="errors.confirmPassword"
            />

            <p class="text-sm text-mist/70">
                <b class="text-mist">Note:</b> your master password can't be recovered. If you forget it, your vault is lost forever!
            </p>

            <p v-if="generalError" class="text-sm text-red-400">{{ generalError }}</p>

            <AppButton type="submit" :loading="isSubmitting">Create account</AppButton>

            <hr class="border-mist/20" />

            <p class="text-sm">
                Already have an account?
                <RouterLink to="/login" class="text-mint underline">Log in here</RouterLink>
            </p>
        </form>
    </GuestLayout>
</template>
