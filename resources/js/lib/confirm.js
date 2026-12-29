// Ask "are you sure?" from anywhere: `if (await confirm({...})) ...`.
// ConfirmDialog.vue, mounted once in App.vue, shows the question.
import { reactive } from 'vue';

export const question = reactive({ open: false, title: '', message: '', action: 'Delete', danger: true });

let answer = () => {};

export function confirm({ title, message, action = 'Delete', danger = true }) {
    Object.assign(question, { open: true, title, message, action, danger });
    return new Promise((resolve) => (answer = resolve));
}

export function settle(yes) {
    question.open = false;
    answer(yes);
}
