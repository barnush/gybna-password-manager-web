<script setup>
defineProps({
    entry: { type: Object, required: true },
});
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
    </div>
</template>
