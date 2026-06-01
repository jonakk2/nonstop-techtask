import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '@/stores/auth';

const router = createRouter({
    history: createWebHistory(),
    routes: [
        { path: '/', redirect: '/contacts' },
        {
            path: '/login',
            name: 'login',
            component: () => import('@/pages/Login.vue'),
            meta: { guestOnly: true },
        },
        {
            path: '/register',
            name: 'register',
            component: () => import('@/pages/Register.vue'),
            meta: { guestOnly: true },
        },
        {
            path: '/contacts',
            name: 'contacts',
            component: () => import('@/pages/Contacts.vue'),
            meta: { requiresAuth: true },
        },
    ],
});

// Wait for the initial user fetch, then gate routes by auth state.
router.beforeEach(async (to) => {
    const auth = useAuthStore();
    if (!auth.ready) {
        await auth.fetchUser();
    }

    if (to.meta.requiresAuth && !auth.user) {
        return { name: 'login' };
    }
    if (to.meta.guestOnly && auth.user) {
        return { name: 'contacts' };
    }
});

export default router;
