<script setup>
import { ref } from 'vue';
import AppButton from './AppButton.vue';
import AppInput from './AppInput.vue';
import { generatePassword } from '../utils/generatePassword.js';

const props = defineProps({
    initialEntry: {
        type: Object,
        default: () => ({ title: '', username: '', password: '', url: '' }),
    },
    submitLabel: { type: String, default: 'Save' },
    isSaving: { type: Boolean, default: false },
});

const emit = defineEmits(['save']);

const title = ref(props.initialEntry.title);
const username = ref(props.initialEntry.username);
const password = ref(props.initialEntry.password);
const url = ref(props.initialEntry.url);
const titleError = ref('');

function fillGeneratedPassword() {
    password.value = generatePassword();
}

function submitForm() {
    titleError.value = '';

    if (title.value.trim() === '') {
        titleError.value = 'Please give this entry a title.';
        return;
    }

    emit('save', {
        title: title.value.trim(),
        username: username.value,
        password: password.value,
        url: url.value.trim(),
    });
}
</script>

<template>
    <form class="flex max-w-md flex-col gap-4" @submit.prevent="submitForm">
        <AppInput v-model="title" label="Title" placeholder="For example: Gmail" :error="titleError" />
        <AppInput v-model="username" label="Username or email" autocomplete="off" />
        <div class="flex flex-col gap-2">
            <AppInput v-model="password" label="Password" type="password" autocomplete="new-password" />
            <AppButton variant="ghost" @click="fillGeneratedPassword">Generate password</AppButton>
        </div>
        <AppInput v-model="url" label="Website" type="url" placeholder="https://example.com" />

        <AppButton type="submit" :loading="isSaving">{{ submitLabel }}</AppButton>
    </form>
</template>
