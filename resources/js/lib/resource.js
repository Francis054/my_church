// The list, save and delete calls that every "manage a list" page repeats.
import { ref } from 'vue';
import { api } from './api';
import { confirm } from './confirm';
import { toast } from './toast';

/** @param path the API collection, like "members" */
export function useResource(path) {
    const rows = ref(null); // null while the first load is running

    async function load() {
        rows.value = await api.get(path);
    }

    /** Creates the record, or updates it when it already has an id. */
    function save(values) {
        return values.id ? api.put(`${path}/${values.id}`, values) : api.post(path, values);
    }

    /** Asks first. Returns true when the record was deleted. */
    async function remove(row, question) {
        if (!(await confirm(question))) return false;
        try {
            await api.delete(`${path}/${row.id}`);
        } catch (error) {
            toast.error(error.message);
            return false;
        }
        toast.success('Deleted.');
        await load();
        return true;
    }

    return { rows, load, save, remove };
}
