const clearDelayInMilliseconds = 30000;

let clearTimer = null;

export async function copyToClipboard(text) {
    await navigator.clipboard.writeText(text);

    clearTimeout(clearTimer);

    clearTimer = setTimeout(async () => {
        try {
            await navigator.clipboard.writeText('');
        } catch {
            return;
        }
    }, clearDelayInMilliseconds);
}
