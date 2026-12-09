<script setup>
import axios from 'axios';
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import EntryForm from '../components/EntryForm.vue';
import AppLayout from '../layouts/AppLayout.vue';
import { useVault } from '../composables/useVault.js';
import { encryptItem } from '../crypto/encryption.js';

const router = useRouter();
const { vaultKey } = useVault();

const isSaving = ref(false);
const errorMessage = ref('');

async function createEntry(entry) {
    isSaving.value = true;
    errorMessage.value = '';

    try {
        const { ciphertext, iv } = await encryptItem(entry, vaultKey.value);

        await axios.post('/vault-items', { ciphertext, iv, version: 1 });

        router.push('/vault');
    } catch {
        errorMessage.value = 'Could not save the entry. Please try again.';
    } finally {
        isSaving.value = false;
    }
}
</script>

<template>
    <AppLayout>
        <h1 class="mb-4 text-xl font-bold">New entry</h1>

        <EntryForm submit-label="Save entry" :is-saving="isSaving" @save="createEntry" />

        <p v-if="errorMessage" class="mt-4 text-sm text-red-400">{{ errorMessage }}</p>

        <p class="mt-6 text-sm">
            <RouterLink to="/vault" class="text-mint underline">Back to the vault</RouterLink>
        </p>
    </AppLayout>
</template>
