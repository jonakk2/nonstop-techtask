<script setup lang="ts">
import { ref } from 'vue';
import { useRouter, RouterLink } from 'vue-router';
import { AxiosError } from 'axios';
import { useAuthStore } from '@/stores/auth';

const auth = useAuthStore();
const router = useRouter();

const name = ref('');
const email = ref('');
const password = ref('');
const passwordConfirmation = ref('');
const error = ref<string | null>(null);
const busy = ref(false);

async function submit() {
    busy.value = true;
    error.value = null;
    try {
        await auth.register({
            name: name.value,
            email: email.value,
            password: password.value,
            password_confirmation: passwordConfirmation.value,
        });
        router.push({ name: 'contacts' });
    } catch (e) {
        const err = e as AxiosError<{ message?: string }>;
        error.value = err.response?.data?.message ?? 'Registration failed.';
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <div class="mx-auto max-w-sm rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
        <h1 class="mb-4 text-lg font-semibold">Create account</h1>
        <form class="space-y-3" @submit.prevent="submit">
            <input v-model="name" type="text" placeholder="Name" required
                class="w-full rounded border border-gray-300 px-3 py-2" />
            <input v-model="email" type="email" placeholder="Email" required
                class="w-full rounded border border-gray-300 px-3 py-2" />
            <input v-model="password" type="password" placeholder="Password (min 8)" required
                class="w-full rounded border border-gray-300 px-3 py-2" />
            <input v-model="passwordConfirmation" type="password" placeholder="Confirm password" required
                class="w-full rounded border border-gray-300 px-3 py-2" />
            <p v-if="error" class="text-sm text-red-600">{{ error }}</p>
            <button type="submit" :disabled="busy"
                class="w-full rounded bg-gray-900 px-3 py-2 text-white disabled:opacity-50">
                {{ busy ? 'Creating…' : 'Register' }}
            </button>
        </form>
        <p class="mt-4 text-center text-sm text-gray-500">
            Have an account?
            <RouterLink to="/login" class="text-gray-900 underline">Log in</RouterLink>
        </p>
    </div>
</template>
