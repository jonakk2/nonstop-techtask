import { defineStore } from 'pinia';
import { ref } from 'vue';
import api, { ensureCsrfCookie } from '@/api';
import type { User } from '@/types';

export const useAuthStore = defineStore('auth', () => {
    const user = ref<User | null>(null);
    const ready = ref(false);

    /** Load the current user once on app boot (200 if logged in, 401 if not). */
    async function fetchUser(): Promise<void> {
        try {
            const { data } = await api.get<User>('/api/user');
            user.value = data;
        } catch {
            user.value = null;
        } finally {
            ready.value = true;
        }
    }

    async function login(email: string, password: string): Promise<void> {
        await ensureCsrfCookie();
        const { data } = await api.post<User>('/api/login', { email, password });
        user.value = data;
    }

    async function register(payload: {
        name: string;
        email: string;
        password: string;
        password_confirmation: string;
    }): Promise<void> {
        await ensureCsrfCookie();
        const { data } = await api.post<User>('/api/register', payload);
        user.value = data;
    }

    async function logout(): Promise<void> {
        await api.post('/api/logout');
        user.value = null;
    }

    return { user, ready, fetchUser, login, register, logout };
});
