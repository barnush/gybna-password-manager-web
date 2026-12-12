<script setup>
import axios from 'axios';
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import AppButton from '../components/AppButton.vue';
import AppInput from '../components/AppInput.vue';
import AppLayout from '../layouts/AppLayout.vue';
import { useAuth } from '../composables/useAuth.js';
import { useVault } from '../composables/useVault.js';
import { deriveKeys } from '../crypto/deriveKeys.js';
import { toBase64 } from '../crypto/encoding.js';
import { protectVaultKey } from '../crypto/encryption.js';

const minimumPasswordLength = 12;

const router = useRouter();
const { user, fetchUser, clearSession } = useAuth();
const { vaultKey, lockVault } = useVault();

const currentPassword = ref('');
const newPassword = ref('');
const confirmNewPassword = ref('');
const errors = ref({});
const generalError = ref('');
const successMessage = ref('');
const isSubmitting = ref(false);

const deletePassword = ref('');
const deletePasswordError = ref('');
const deleteGeneralError = ref('');
const isDeleting = ref(false);

function validateForm() {
    const foundErrors = {};

    if (newPassword.value.length < minimumPasswordLength) {
        foundErrors.newPassword = `The new master password must be at least ${minimumPasswordLength} characters.`;
    }

    if (confirmNewPassword.value !== newPassword.value) {
        foundErrors.confirmNewPassword = 'The two passwords do not match.';
    }

    errors.value = foundErrors;

    return Object.keys(foundErrors).length === 0;
}

async function changeMasterPassword() {
    generalError.value = '';
    successMessage.value = '';

    if (!validateForm()) {
        return;
    }

    isSubmitting.value = true;

    try {
        const account = user.value ?? (await fetchUser());
        const kdfSettings = {
            iterations: account.kdfIterations,
            memory: account.kdfMemory,
            parallelism: account.kdfParallelism,
        };

        const currentKeys = await deriveKeys(currentPassword.value, account.kdfSalt, kdfSettings);
        const newKeys = await deriveKeys(newPassword.value, account.kdfSalt, kdfSettings);
        const { protectedVaultKey, protectedVaultKeyIv } = await protectVaultKey(vaultKey.value, newKeys.encryptionKey);

        const response = await axios.put('/account/master-password', {
            currentAuthHash: toBase64(currentKeys.authHash),
            newAuthHash: toBase64(newKeys.authHash),
            protectedVaultKey,
            protectedVaultKeyIv,
        });

        user.value = response.data.data;
        currentPassword.value = '';
        newPassword.value = '';
        confirmNewPassword.value = '';
        successMessage.value = 'Your master password was changed. Your other devices were logged out.';
    } catch (error) {
        if (error.response?.status === 401) {
            errors.value = { currentPassword: error.response.data.message };
        } else {
            generalError.value = 'Something went wrong. Please try again.';
        }
    } finally {
        isSubmitting.value = false;
    }
}

async function deleteAccount() {
    deletePasswordError.value = '';
    deleteGeneralError.value = '';

    if (!window.confirm("Do you really want to delete your account and all your saved passwords? This can't be undone.")) {
        return;
    }

    isDeleting.value = true;

    try {
        const account = user.value ?? (await fetchUser());
        const { authHash } = await deriveKeys(deletePassword.value, account.kdfSalt, {
            iterations: account.kdfIterations,
            memory: account.kdfMemory,
            parallelism: account.kdfParallelism,
        });

        await axios.delete('/account', { data: { authHash: toBase64(authHash) } });

        lockVault();
        clearSession();
        router.push('/login');
    } catch (error) {
        if (error.response?.status === 401) {
            deletePasswordError.value = error.response.data.message;
        } else {
            deleteGeneralError.value = 'Something went wrong. Please try again.';
        }
    } finally {
        isDeleting.value = false;
    }
}
</script>

<template>
    <AppLayout>
        <h1 class="mb-6 text-xl font-bold">Settings</h1>

        <section class="max-w-md rounded-xl border border-mist/10 p-6">
            <h2 class="mb-4 text-lg font-bold">Change master password</h2>

            <form class="flex flex-col gap-4" @submit.prevent="changeMasterPassword">
                <AppInput
                    v-model="currentPassword"
                    label="Current master password"
                    type="password"
                    autocomplete="current-password"
                    required
                    :error="errors.currentPassword"
                />
                <AppInput
                    v-model="newPassword"
                    label="New master password"
                    type="password"
                    autocomplete="new-password"
                    required
                    :error="errors.newPassword"
                />
                <AppInput
                    v-model="confirmNewPassword"
                    label="Confirm new master password"
                    type="password"
                    autocomplete="new-password"
                    required
                    :error="errors.confirmNewPassword"
                />

                <p class="text-sm text-mist/70">
                    <b class="text-mist">Note:</b> the new master password can't be recovered either. Your other devices will be logged out.
                </p>

                <p v-if="generalError" class="text-sm text-red-400">{{ generalError }}</p>
                <p v-if="successMessage" class="text-sm text-mint">{{ successMessage }}</p>

                <AppButton type="submit" :loading="isSubmitting">Change master password</AppButton>
            </form>
        </section>

        <section class="mt-6 max-w-md rounded-xl border border-mist/10 p-6">
            <h2 class="mb-4 text-lg font-bold">Delete account</h2>

            <form class="flex flex-col gap-4" @submit.prevent="deleteAccount">
                <p class="text-sm text-mist/70">
                    <b class="text-mist">Note:</b> this deletes your account and all your saved passwords. It can't be undone.
                </p>

                <AppInput
                    v-model="deletePassword"
                    label="Master password"
                    type="password"
                    autocomplete="current-password"
                    required
                    :error="deletePasswordError"
                />

                <p v-if="deleteGeneralError" class="text-sm text-red-400">{{ deleteGeneralError }}</p>

                <AppButton type="submit" variant="danger" :loading="isDeleting">Delete account</AppButton>
            </form>
        </section>
    </AppLayout>
</template>
