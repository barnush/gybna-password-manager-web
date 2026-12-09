<script setup>
import axios from 'axios';
import { onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import AppButton from '../components/AppButton.vue';
import EntryForm from '../components/EntryForm.vue';
import AppLayout from '../layouts/AppLayout.vue';
import { useVault } from '../composables/useVault.js';
import { decryptItem, encryptItem } from '../crypto/encryption.js';

const route = useRoute();
const router = useRouter();
const { vaultKey } = useVault();

const entryId = route.params.id;
const entry = ref(null);
const isLoading = ref(true);
const isSaving = ref(false);
const isDeleting = ref(false);
const errorMessage = ref('');

async function loadEntry() {
    try {
        const response = await axios.get(`/vault-items/${entryId}`);
        const vaultItem = response.data.data;

        entry.value = await decryptItem(vaultItem.ciphertext, vaultItem.iv, vaultKey.value);
    } catch (error) {
        if (error.response?.status === 404) {
            errorMessage.value = 'This entry does not exist.';
        } else {
            errorMessage.value = 'Could not load the entry. Please refresh the page.';
        }
    } finally {
        isLoading.value = false;
    }
}

async function updateEntry(changedEntry) {
    isSaving.value = true;
    errorMessage.value = '';

    try {
        const { ciphertext, iv } = await encryptItem(changedEntry, vaultKey.value);

        await axios.put(`/vault-items/${entryId}`, { ciphertext, iv, version: 1 });

        router.push('/vault');
    } catch {
        errorMessage.value = 'Could not save the changes. Please try again.';
    } finally {
        isSaving.value = false;
    }
}

async function deleteEntry() {
    if (!window.confirm(`Do you really want to delete "${entry.value.title}"? This can't be undone.`)) {
        return;
    }

    isDeleting.value = true;
    errorMessage.value = '';

    try {
        await axios.delete(`/vault-items/${entryId}`);

        router.push('/vault');
    } catch {
        errorMessage.value = 'Could not delete the entry. Please try again.';
    } finally {
        isDeleting.value = false;
    }
}

onMounted(loadEntry);
</script>

<template>
    <AppLayout>
        <h1 class="mb-4 text-xl font-bold">Edit entry</h1>

        <p v-if="isLoading" class="text-mist/70">Loading the entry...</p>

        <template v-else-if="entry">
            <EntryForm :initial-entry="entry" submit-label="Save changes" :is-saving="isSaving" @save="updateEntry" />

            <hr class="my-6 max-w-md border-mist/20" />

            <AppButton variant="danger" :loading="isDeleting" @click="deleteEntry">Delete entry</AppButton>
        </template>

        <p v-if="errorMessage" class="mt-4 text-sm text-red-400">{{ errorMessage }}</p>

        <p class="mt-6 text-sm">
            <RouterLink to="/vault" class="text-mint underline">Back to the vault</RouterLink>
        </p>
    </AppLayout>
</template>
