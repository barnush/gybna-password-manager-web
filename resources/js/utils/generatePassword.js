const passwordCharacters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789!@#$%^&*-_=+?';

const largestFairValue = Math.floor(2 ** 32 / passwordCharacters.length) * passwordCharacters.length;

export function generatePassword(length = 20) {
    let password = '';

    while (password.length < length) {
        const [randomValue] = crypto.getRandomValues(new Uint32Array(1));

        if (randomValue < largestFairValue) {
            password += passwordCharacters[randomValue % passwordCharacters.length];
        }
    }

    return password;
}
