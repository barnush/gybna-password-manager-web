<script setup>
import AppLogo from '../components/AppLogo.vue';

defineProps({
    title: { type: String, required: true },
});
</script>

<template>
    <main class="mx-auto max-w-sm px-4 py-10">
        <div class="mb-6 text-center">
            <AppLogo />
        </div>
        <div class="rounded-xl border border-mist/20 p-5">
            <h1 class="mb-4 text-center text-xl font-bold">{{ title }}</h1>
            <slot />
        </div>
    </main>
</template>
