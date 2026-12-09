<script setup>
import axios from 'axios';
import { computed, onMounted, ref } from 'vue';
import AppInput from '../components/AppInput.vue';
import EntryCard from '../components/EntryCard.vue';
import AppLayout from '../layouts/AppLayout.vue';
import { useVault } from '../composables/useVault.js';
import { decryptItem } from '../crypto/encryption.js';

const { vaultKey } = useVault();

const entries = ref([]);
const searchText = ref('');
const isLoading = ref(true);
const errorMessage = ref('');

const filteredEntries = computed(() => {
    const search = searchText.value.trim().toLowerCase();

    if (search === '') {
        return entries.value;
    }

    return entries.value.filter((entry) => {
        const searchableText = [entry.title, entry.username, entry.url].join(' ').toLowerCase();
        return searchableText.includes(search);
    });
});

async function loadEntries() {
    isLoading.value = true;
    errorMessage.value = '';

    try {
        const response = await axios.get('/vault-items');

        entries.value = await Promise.all(
            response.data.data.map(async (vaultItem) => {
                const decryptedItem = await decryptItem(vaultItem.ciphertext, vaultItem.iv, vaultKey.value);
                return { id: vaultItem.id, ...decryptedItem };
            }),
        );
    } catch {
        errorMessage.value = 'Could not load your vault. Please refresh the page.';
    } finally {
        isLoading.value = false;
    }
}

onMounted(loadEntries);
</script>

<template>
    <AppLayout>
        <div class="mb-4 flex items-center justify-between gap-4">
            <h1 class="text-xl font-bold">Vault</h1>
            <RouterLink to="/vault/new" class="text-mint underline">+ Add entry</RouterLink>
        </div>

        <div class="mb-6 max-w-sm">
            <AppInput v-model="searchText" label="Search" type="search" placeholder="Title, username or url" />
        </div>

        <p v-if="isLoading" class="text-mist/70">Loading your vault...</p>

        <p v-else-if="errorMessage" class="text-red-400">{{ errorMessage }}</p>

        <p v-else-if="entries.length === 0" class="text-mist/70">
            Your vault is empty. You haven't saved any passwords yet.
        </p>

        <p v-else-if="filteredEntries.length === 0" class="text-mist/70">
            Nothing matches "{{ searchText }}".
        </p>

        <div v-else class="flex flex-col gap-3">
            <EntryCard v-for="entry in filteredEntries" :key="entry.id" :entry="entry" />
        </div>
    </AppLayout>
</template>
