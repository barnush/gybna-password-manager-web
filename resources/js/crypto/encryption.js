import { fromBase64, randomBytes, toBase64 } from './encoding.js';

const textEncoder = new TextEncoder();
const textDecoder = new TextDecoder();

function importAesKey(keyBytes) {
    return crypto.subtle.importKey('raw', keyBytes, { name: 'AES-GCM' }, false, ['encrypt', 'decrypt']);
}

export async function encryptData(plainBytes, keyBytes) {
    const iv = randomBytes(12);
    const aesKey = await importAesKey(keyBytes);
    const encryptedBuffer = await crypto.subtle.encrypt({ name: 'AES-GCM', iv }, aesKey, plainBytes);

    return {
        ciphertext: toBase64(new Uint8Array(encryptedBuffer)),
        iv: toBase64(iv),
    };
}

export async function decryptData(ciphertext, iv, keyBytes) {
    const aesKey = await importAesKey(keyBytes);
    const decryptedBuffer = await crypto.subtle.decrypt(
        { name: 'AES-GCM', iv: fromBase64(iv) },
        aesKey,
        fromBase64(ciphertext),
    );

    return new Uint8Array(decryptedBuffer);
}

export function generateVaultKey() {
    return randomBytes(32);
}

export async function protectVaultKey(vaultKey, encryptionKey) {
    const { ciphertext, iv } = await encryptData(vaultKey, encryptionKey);

    return {
        protectedVaultKey: ciphertext,
        protectedVaultKeyIv: iv,
    };
}

export function unprotectVaultKey(protectedVaultKey, protectedVaultKeyIv, encryptionKey) {
    return decryptData(protectedVaultKey, protectedVaultKeyIv, encryptionKey);
}

export function encryptItem(item, vaultKey) {
    return encryptData(textEncoder.encode(JSON.stringify(item)), vaultKey);
}

export async function decryptItem(ciphertext, iv, vaultKey) {
    const plainBytes = await decryptData(ciphertext, iv, vaultKey);

    return JSON.parse(textDecoder.decode(plainBytes));
}
