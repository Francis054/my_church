// Short messages in the top right corner. They leave by themselves.
import { reactive } from 'vue';

export const toasts = reactive([]);

// Matches the 5 second animation on .alert-toast.
const LIFETIME = 5000;
let nextId = 1;

function show(kind, message) {
    const id = nextId++;
    toasts.push({ id, kind, message });
    setTimeout(
        () =>
            toasts.splice(
                toasts.findIndex((toast) => toast.id === id),
                1,
            ),
        LIFETIME,
    );
}

export const toast = {
    success: (message) => show('success', message),
    error: (message) => show('danger', message),
};
