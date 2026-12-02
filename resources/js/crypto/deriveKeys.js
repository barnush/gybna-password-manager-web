import { argon2id } from 'hash-wasm';
import { fromBase64 } from './encoding.js';

export const defaultKdfSettings = {
    iterations: 3,
    memory: 65536,
    parallelism: 4,
};

export async function deriveKeys(masterPassword, kdfSalt, settings = defaultKdfSettings) {
    const derivedBytes = await argon2id({
        password: masterPassword,
        salt: fromBase64(kdfSalt),
        iterations: settings.iterations,
        memorySize: settings.memory,
        parallelism: settings.parallelism,
        hashLength: 64,
        outputType: 'binary',
    });

    return {
        encryptionKey: derivedBytes.slice(0, 32),
        authHash: derivedBytes.slice(32, 64),
    };
}
