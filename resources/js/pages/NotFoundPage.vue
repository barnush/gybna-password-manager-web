<script setup>
import GuestLayout from '../layouts/GuestLayout.vue';
</script>

<template>
    <GuestLayout title="Page not found">
        <p class="text-center text-mist/70">This page doesn't exist.</p>
        <p class="mt-4 text-center">
            <RouterLink to="/" class="text-mint underline">Go to the home page</RouterLink>
        </p>
    </GuestLayout>
</template>
