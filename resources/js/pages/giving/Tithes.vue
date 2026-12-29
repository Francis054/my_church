<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import BaseModal from '../../components/BaseModal.vue';
import DataTable from '../../components/DataTable.vue';
import EmptyState from '../../components/EmptyState.vue';
import FormField from '../../components/FormField.vue';
import Icon from '../../components/Icon.vue';
import LoadingNote from '../../components/LoadingNote.vue';
import PageHeader from '../../components/PageHeader.vue';
import { api } from '../../lib/api';
import { formatDate, today } from '../../lib/format';
import { useForm } from '../../lib/form';
import { AMOUNT_INPUT, formatMoney, money, sumMoney } from '../../lib/money';
import { useResource } from '../../lib/resource';
import { toast } from '../../lib/toast';

const COLUMNS = [
    { key: 'paid_on', label: 'Date' },
    { key: 'member_name', label: 'Member' },
    { key: 'amount_paid', label: 'Amount', numeric: true },
];

const tithes = useResource('tithes');
const members = ref([]);
const form = useForm();
const open = ref(false);
const values = reactive({});
const search = ref('');

const shown = computed(() =>
    tithes.rows.value.filter((tithe) => tithe.member_name.toLowerCase().includes(search.value.toLowerCase().trim())),
);
const total = computed(() => formatMoney(sumMoney(shown.value.map((tithe) => tithe.amount_paid))));
const memberOptions = computed(() => [
    { value: '', label: 'Choose a member' },
    ...members.value.map((member) => ({ value: member.id, label: member.full_name })),
]);

function edit(tithe) {
    Object.assign(values, { id: null, member_id: '', member_name: '', amount_paid: '', paid_on: today() }, tithe);
    form.errors = {};
    form.message = '';
    open.value = true;
}

async function save() {
    if (!(await form.submit(() => tithes.save(values)))) return;
    open.value = false;
    toast.success(values.id ? 'Tithe updated.' : 'Tithe recorded.');
    await tithes.load();
}

function remove(tithe) {
    tithes.remove(tithe, {
        title: 'Delete this tithe?',
        message: `${money(tithe.amount_paid)} from ${tithe.member_name} on ${formatDate(tithe.paid_on)} will be removed from your records.`,
    });
}

onMounted(async () => {
    await tithes.load();
    members.value = (await api.get('members')).sort((a, b) => a.full_name.localeCompare(b.full_name));
});
</script>

<template>
    <PageHeader eyebrow="Giving" title="Tithes">
        <button type="button" class="btn btn-primary" @click="edit(null)"><Icon name="plus" /> Record a tithe</button>
    </PageHeader>

    <section class="card">
        <LoadingNote v-if="!tithes.rows.value" />
        <EmptyState
            v-else-if="!tithes.rows.value.length"
            icon="coin"
            title="No tithes yet"
            text="Record the first tithe a member gives."
        />
        <template v-else>
            <div class="toolbar">
                <div class="input-icon toolbar-grow">
                    <span class="input-icon-addon"><Icon name="search" /></span>
                    <input
                        v-model="search"
                        type="search"
                        class="form-control"
                        placeholder="Search by member"
                        aria-label="Search tithes by member"
                    />
                </div>
                <p class="toolbar-count" role="status">{{ shown.length }} tithes · {{ total }}</p>
            </div>
            <EmptyState v-if="!shown.length" icon="search" title="No tithes match" text="Try a different name." />
            <DataTable v-else caption="Tithes" :columns="COLUMNS" :rows="shown">
                <template #paid_on="{ row }">{{ formatDate(row.paid_on) }}</template>
                <template #member_name="{ row }">
                    <strong>{{ row.member_name }}</strong>
                </template>
                <template #amount_paid="{ row }">{{ money(row.amount_paid) }}</template>
                <template #actions="{ row }">
                    <button
                        type="button"
                        class="btn-action"
                        :aria-label="`Edit tithe from ${row.member_name}`"
                        @click="edit(row)"
                    >
                        <Icon name="edit" />
                    </button>
                    <button
                        type="button"
                        class="btn-action"
                        :aria-label="`Delete tithe from ${row.member_name}`"
                        @click="remove(row)"
                    >
                        <Icon name="trash" />
                    </button>
                </template>
            </DataTable>
        </template>
    </section>

    <BaseModal :open="open" :title="values.id ? 'Edit tithe' : 'Record a tithe'" @close="open = false">
        <form @submit.prevent="save">
            <div class="modal-body">
                <p v-if="form.message" class="alert alert-danger" role="alert">{{ form.message }}</p>
                <!-- A saved tithe keeps its member: one entered for the wrong person is deleted and entered again. -->
                <FormField
                    v-if="values.id"
                    v-model="values.member_name"
                    label="Member"
                    required
                    disabled
                    hint="To change the member, delete this tithe and record it again."
                />
                <FormField
                    v-else
                    v-model="values.member_id"
                    label="Member"
                    as="select"
                    required
                    :options="memberOptions"
                    :error="form.errors.member_id"
                />
                <div class="form-grid">
                    <FormField
                        v-model="values.amount_paid"
                        label="Amount in GH₵"
                        required
                        v-bind="AMOUNT_INPUT"
                        :error="form.errors.amount_paid"
                    />
                    <FormField
                        v-model="values.paid_on"
                        label="Date"
                        type="date"
                        required
                        :max="today()"
                        :error="form.errors.paid_on"
                    />
                </div>
            </div>
            <footer class="modal-footer">
                <button type="button" class="btn" @click="open = false">Cancel</button>
                <button type="submit" class="btn btn-primary" :disabled="form.busy">
                    {{ values.id ? 'Save' : 'Record tithe' }}
                </button>
            </footer>
        </form>
    </BaseModal>
</template>
