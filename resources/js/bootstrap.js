import axios from 'axios';
import router from './router';
import { useAuth } from './composables/useAuth.js';
import { useVault } from './composables/useVault.js';

axios.defaults.baseURL = '/api';
axios.defaults.headers.common['Accept'] = 'application/json';

axios.interceptors.response.use(
    (response) => response,
    (error) => {
        const isExpiredSession = error.response?.status === 401 && error.response.data?.message === 'Unauthenticated.';

        if (isExpiredSession) {
            const { clearSession } = useAuth();
            const { lockVault } = useVault();

            lockVault();
            clearSession();
            router.push('/login');
        }

        return Promise.reject(error);
    },
);
