<script setup>
import { onMounted, reactive, ref } from 'vue';
import BaseModal from '../../components/BaseModal.vue';
import DataTable from '../../components/DataTable.vue';
import EmptyState from '../../components/EmptyState.vue';
import FormField from '../../components/FormField.vue';
import Icon from '../../components/Icon.vue';
import LoadingNote from '../../components/LoadingNote.vue';
import PageHeader from '../../components/PageHeader.vue';
import { useForm } from '../../lib/form';
import { AMOUNT_INPUT, money } from '../../lib/money';
import { useResource } from '../../lib/resource';
import { toast } from '../../lib/toast';

const COLUMNS = [
    { key: 'year', label: 'Year' },
    { key: 'amount', label: 'Each member pays', numeric: true },
    { key: 'collected', label: 'Collected so far', numeric: true },
];

const dues = useResource('dues');
const form = useForm();
const open = ref(false);
const values = reactive({});

function edit(row) {
    Object.assign(values, { id: null, year: new Date().getFullYear(), amount: '' }, row);
    form.errors = {};
    form.message = '';
    open.value = true;
}

async function save() {
    if (!(await form.submit(() => dues.save(values)))) return;
    open.value = false;
    toast.success(`Dues for ${values.year} saved.`);
    await dues.load();
}

function remove(row) {
    dues.remove(row, {
        title: `Delete the ${row.year} dues?`,
        message: `The dues for ${row.year} and the statement of who has paid will no longer be shown.`,
    });
}

onMounted(dues.load);
</script>

<template>
    <PageHeader eyebrow="Giving" title="Dues">
        <button type="button" class="btn btn-primary" @click="edit(null)">
            <Icon name="plus" /> Set dues for a year
        </button>
    </PageHeader>

    <section class="card">
        <LoadingNote v-if="!dues.rows.value" />
        <EmptyState
            v-else-if="!dues.rows.value.length"
            icon="receipt"
            title="No dues set yet"
            text="Set the amount each member pays for a year. Then you can record payments and see who still owes."
        />
        <DataTable v-else caption="Dues by year" :columns="COLUMNS" :rows="dues.rows.value">
            <template #year="{ row }">
                <RouterLink class="table-link" :to="`/app/dues/${row.id}`">{{ row.year }}</RouterLink>
            </template>
            <template #amount="{ row }">{{ money(row.amount) }}</template>
            <template #collected="{ row }">{{ money(row.collected) }}</template>
            <template #actions="{ row }">
                <RouterLink class="btn btn-secondary btn-sm" :to="`/app/dues/${row.id}`">Who has paid</RouterLink>
                <button type="button" class="btn-action" :aria-label="`Edit the ${row.year} dues`" @click="edit(row)">
                    <Icon name="edit" />
                </button>
                <button
                    type="button"
                    class="btn-action"
                    :aria-label="`Delete the ${row.year} dues`"
                    @click="remove(row)"
                >
                    <Icon name="trash" />
                </button>
            </template>
        </DataTable>
    </section>

    <BaseModal
        :open="open"
        :title="values.id ? `Edit the ${values.year} dues` : 'Set dues for a year'"
        @close="open = false"
    >
        <form @submit.prevent="save">
            <div class="modal-body">
                <p v-if="form.message" class="alert alert-danger" role="alert">{{ form.message }}</p>
                <div class="form-grid">
                    <FormField
                        v-model="values.year"
                        label="Year"
                        type="number"
                        min="2000"
                        max="2100"
                        required
                        :error="form.errors.year"
                    />
                    <FormField
                        v-model="values.amount"
                        label="Amount in GH₵"
                        hint="What each member pays for the year."
                        required
                        v-bind="AMOUNT_INPUT"
                        :error="form.errors.amount"
                    />
                </div>
            </div>
            <footer class="modal-footer">
                <button type="button" class="btn" @click="open = false">Cancel</button>
                <button type="submit" class="btn btn-primary" :disabled="form.busy">Save dues</button>
            </footer>
        </form>
    </BaseModal>
</template>
