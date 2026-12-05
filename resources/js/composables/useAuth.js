import axios from 'axios';
import { computed, ref } from 'vue';

const tokenStorageKey = 'gybnaToken';

const token = ref(localStorage.getItem(tokenStorageKey));
const user = ref(null);

function applyBearerHeader(tokenValue) {
    if (tokenValue) {
        axios.defaults.headers.common['Authorization'] = `Bearer ${tokenValue}`;
    } else {
        delete axios.defaults.headers.common['Authorization'];
    }
}

applyBearerHeader(token.value);

export function useAuth() {
    const isLoggedIn = computed(() => token.value !== null);

    function saveSession(newToken, newUser) {
        token.value = newToken;
        user.value = newUser;
        localStorage.setItem(tokenStorageKey, newToken);
        applyBearerHeader(newToken);
    }

    function clearSession() {
        token.value = null;
        user.value = null;
        localStorage.removeItem(tokenStorageKey);
        applyBearerHeader(null);
    }

    async function fetchUser() {
        const response = await axios.get('/account');
        user.value = response.data.data;
        return user.value;
    }

    return { token, user, isLoggedIn, saveSession, clearSession, fetchUser };
}
