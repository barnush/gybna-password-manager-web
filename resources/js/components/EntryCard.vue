<script setup>
import { ref } from 'vue';
import { copyToClipboard } from '../utils/copyToClipboard.js';

const props = defineProps({
    entry: { type: Object, required: true },
});

const isPasswordVisible = ref(false);
const copyMessage = ref('');

function togglePassword() {
    isPasswordVisible.value = !isPasswordVisible.value;
}

async function copyPassword() {
    try {
        await copyToClipboard(props.entry.password);
        copyMessage.value = 'Copied! The clipboard is cleared in 30 seconds.';
    } catch {
        copyMessage.value = 'Could not copy the password.';
    }
}
</script>

<template>
    <div class="rounded-xl border border-mist/20 p-4">
        <div class="flex items-center justify-between gap-4">
            <h2 class="font-bold">{{ entry.title }}</h2>
            <RouterLink :to="`/vault/${entry.id}/edit`" class="text-sm text-mint underline">Edit</RouterLink>
        </div>
        <p v-if="entry.username" class="text-sm text-mist/70">{{ entry.username }}</p>
        <a
            v-if="entry.url"
            :href="entry.url"
            target="_blank"
            rel="noopener noreferrer"
            class="text-sm text-mint underline break-all"
        >
            {{ entry.url }}
        </a>

        <div v-if="entry.password" class="mt-2 flex flex-wrap items-center gap-3 text-sm">
            <span class="font-mono break-all">{{ isPasswordVisible ? entry.password : '••••••••' }}</span>
            <button type="button" class="text-mint underline" @click="togglePassword">
                {{ isPasswordVisible ? 'Hide' : 'Show' }}
            </button>
            <button type="button" class="text-mint underline" @click="copyPassword">Copy</button>
        </div>
        <p v-if="copyMessage" class="mt-1 text-sm text-mist/70">{{ copyMessage }}</p>
    </div>
</template>
