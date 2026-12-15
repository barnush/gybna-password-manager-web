import { createRouter, createWebHistory } from 'vue-router';
import { useAuth } from './composables/useAuth.js';
import { useVault } from './composables/useVault.js';
import EditEntryPage from './pages/EditEntryPage.vue';
import HomePage from './pages/HomePage.vue';
import LoginPage from './pages/LoginPage.vue';
import NewEntryPage from './pages/NewEntryPage.vue';
import NotFoundPage from './pages/NotFoundPage.vue';
import RegisterPage from './pages/RegisterPage.vue';
import SettingsPage from './pages/SettingsPage.vue';
import UnlockPage from './pages/UnlockPage.vue';
import VaultPage from './pages/VaultPage.vue';

const routes = [
    { path: '/', component: HomePage },
    { path: '/register', component: RegisterPage },
    { path: '/login', component: LoginPage },
    { path: '/unlock', component: UnlockPage, meta: { requiresLogin: true } },
    { path: '/vault', component: VaultPage, meta: { requiresLogin: true, requiresUnlockedVault: true } },
    { path: '/vault/new', component: NewEntryPage, meta: { requiresLogin: true, requiresUnlockedVault: true } },
    { path: '/vault/:id/edit', component: EditEntryPage, meta: { requiresLogin: true, requiresUnlockedVault: true } },
    { path: '/settings', component: SettingsPage, meta: { requiresLogin: true, requiresUnlockedVault: true } },
    { path: '/:pathMatch(.*)*', component: NotFoundPage },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
});

router.beforeEach((to) => {
    const { isLoggedIn } = useAuth();
    const { isUnlocked } = useVault();

    if (to.meta.requiresLogin && !isLoggedIn.value) {
        return '/login';
    }

    if (to.meta.requiresUnlockedVault && !isUnlocked.value) {
        return '/unlock';
    }
});

export default router;
