import { computed, ref } from 'vue';

const vaultKey = ref(null);

export function useVault() {
    const isUnlocked = computed(() => vaultKey.value !== null);

    function unlockVault(newVaultKey) {
        vaultKey.value = newVaultKey;
    }

    function lockVault() {
        if (vaultKey.value) {
            vaultKey.value.fill(0);
        }
        vaultKey.value = null;
    }

    return { vaultKey, isUnlocked, unlockVault, lockVault };
}
