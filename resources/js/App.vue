<script setup lang="ts">
import { computed } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';

const auth = useAuthStore();
const router = useRouter();
const loggedIn = computed(() => auth.user !== null);

async function onLogout() {
    await auth.logout();
    router.push({ name: 'login' });
}
</script>

<template>
    <div class="min-h-screen bg-gray-50 text-gray-900">
        <header class="border-b border-gray-200 bg-white">
            <div class="mx-auto flex max-w-3xl items-center justify-between px-4 py-3">
                <span class="font-semibold">Contact Manager</span>
                <nav v-if="loggedIn" class="flex items-center gap-4 text-sm">
                    <span class="text-gray-500">{{ auth.user?.name }}</span>
                    <button class="text-red-600 hover:underline" @click="onLogout">Log out</button>
                </nav>
            </div>
        </header>

        <main class="mx-auto max-w-3xl px-4 py-8">
            <router-view v-if="auth.ready" />
            <p v-else class="text-center text-gray-400">Loading…</p>
        </main>
    </div>
</template>
