// The part every form shares: a busy flag, the server's message, and the
// server's errors by field name.
import { reactive } from 'vue';
import { ApiError } from './api';

export function useForm() {
    const form = reactive({
        busy: false,
        message: '',
        errors: {},
        /** Runs `send`. Returns true when it worked; otherwise the errors are filled in. */
        async submit(send) {
            form.busy = true;
            form.message = '';
            form.errors = {};
            try {
                await send();
                return true;
            } catch (error) {
                if (!(error instanceof ApiError)) throw error;
                form.errors = error.fields;
                form.message = error.message;
                return false;
            } finally {
                form.busy = false;
            }
        },
    });
    return form;
}
