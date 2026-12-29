<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useRoute } from 'vue-router';
import BaseModal from '../../components/BaseModal.vue';
import ChoiceGroup from '../../components/ChoiceGroup.vue';
import DataTable from '../../components/DataTable.vue';
import EmptyState from '../../components/EmptyState.vue';
import FormField from '../../components/FormField.vue';
import Icon from '../../components/Icon.vue';
import LoadingNote from '../../components/LoadingNote.vue';
import PageHeader from '../../components/PageHeader.vue';
import StatTile from '../../components/StatTile.vue';
import { api } from '../../lib/api';
import { formatDate, today } from '../../lib/format';
import { useForm } from '../../lib/form';
import { AMOUNT_INPUT, formatMoney, money, sumMoney, toAmount, toPesewas } from '../../lib/money';
import { useResource } from '../../lib/resource';
import { toast } from '../../lib/toast';

// One year's dues: who has paid, who still owes, and every payment.
const STATEMENT_COLUMNS = [
    { key: 'member_name', label: 'Member' },
    { key: 'paid', label: 'Paid', numeric: true },
    { key: 'balance', label: 'Still owes', numeric: true },
    { key: 'status', label: 'Status' },
];

const PAYMENT_COLUMNS = [
    { key: 'paid_on', label: 'Date' },
    { key: 'member_name', label: 'Member' },
    { key: 'amount_paid', label: 'Amount', numeric: true },
    { key: 'balance', label: 'Owed after', numeric: true },
];

const duesId = Number(useRoute().params.id);
const dues = ref(null);
const statement = ref([]);
const payments = useResource('dues_payments');
const form = useForm();
const open = ref(false);
const values = reactive({});
const filter = ref('all');

async function load() {
    [dues.value, statement.value] = await Promise.all([
        api.get(`dues/${duesId}`),
        api.get(`dues/${duesId}/statement`),
        payments.load(),
    ]);
}

function statusOf(line) {
    if (toPesewas(line.balance) === 0) return { label: 'Paid', badge: 'badge-mint' };
    if (toPesewas(line.paid) === 0) return { label: 'Not paid', badge: 'badge-red' };
    return { label: 'Part paid', badge: 'badge-amber' };
}

// The statement gets an `id` (for the table) and a status for each member.
const lines = computed(() => statement.value.map((line) => ({ ...line, id: line.member_id, status: statusOf(line) })));
const shownLines = computed(() =>
    lines.value.filter(
        (line) => filter.value === 'all' || (line.status.label === 'Paid') === (filter.value === 'paid'),
    ),
);
const yearPayments = computed(() => payments.rows.value.filter((payment) => payment.dues_id === duesId));

const collected = computed(() => sumMoney(lines.value.map((line) => line.paid)));
const owed = computed(() => sumMoney(lines.value.map((line) => line.balance)));
const paidInFull = computed(() => lines.value.filter((line) => line.status.label === 'Paid').length);

// The person the open form is about, and what they owe before this payment.
const payer = computed(() => lines.value.find((line) => line.member_id === values.member_id));
const owesBefore = computed(() => (payer.value ? toPesewas(payer.value.balance) + toPesewas(values.saved_amount) : 0));
const memberOptions = computed(() => [
    { value: '', label: 'Choose a member' },
    ...lines.value
        .filter((line) => toPesewas(line.balance) > 0)
        .map((line) => ({ value: line.member_id, label: `${line.member_name} (owes ${money(line.balance)})` })),
]);

function edit(payment, memberId = '') {
    // saved_amount: what this payment already covers, so "still owes" is right while editing it.
    Object.assign(
        values,
        { id: null, dues_id: duesId, member_id: memberId, member_name: '', amount_paid: '', paid_on: today() },
        payment,
        {
            saved_amount: payment?.amount_paid ?? '0',
        },
    );
    form.errors = {};
    form.message = '';
    open.value = true;
}

async function save() {
    if (!(await form.submit(() => payments.save(values)))) return;
    open.value = false;
    toast.success(values.id ? 'Payment updated.' : 'Payment recorded.');
    await load();
}

async function remove(payment) {
    const question = {
        title: 'Delete this payment?',
        message: `${money(payment.amount_paid)} from ${payment.member_name} on ${formatDate(payment.paid_on)} will be removed, and what they owe goes back up.`,
    };
    if (await payments.remove(payment, question)) await load();
}

onMounted(load);
</script>

<template>
    <LoadingNote v-if="!dues" />
    <template v-else>
        <PageHeader eyebrow="Dues" :title="`${dues.year} dues`">
            <RouterLink class="btn btn-secondary" to="/app/dues"><Icon name="arrow-left" /> All years</RouterLink>
            <button type="button" class="btn btn-primary" :disabled="!owed" @click="edit(null)">
                <Icon name="plus" /> Record a payment
            </button>
        </PageHeader>

        <div class="stack">
            <div class="stat-grid">
                <StatTile label="Each member pays" :value="money(dues.amount)" />
                <StatTile label="Collected" :value="formatMoney(collected)" />
                <StatTile label="Still owed" :value="formatMoney(owed)" />
                <StatTile label="Paid in full" :value="`${paidInFull} of ${lines.length}`" note="members" />
            </div>

            <section class="card">
                <div class="card-header">
                    <h2 class="card-title">Statement</h2>
                    <div class="card-actions">
                        <ChoiceGroup
                            v-model="filter"
                            class="choice-inline"
                            label="Show"
                            :options="[
                                { value: 'all', label: 'Everyone' },
                                { value: 'owing', label: 'Still owe' },
                                { value: 'paid', label: 'Paid' },
                            ]"
                        />
                    </div>
                </div>
                <EmptyState
                    v-if="!lines.length"
                    icon="users"
                    title="No members yet"
                    text="Add members first. Each one then appears here."
                />
                <EmptyState
                    v-else-if="!shownLines.length"
                    icon="circle-check"
                    title="Nobody in this group"
                    text="Choose another group above."
                />
                <DataTable
                    v-else
                    :caption="`Who has paid the ${dues.year} dues`"
                    :columns="STATEMENT_COLUMNS"
                    :rows="shownLines"
                >
                    <template #member_name="{ row }">
                        <strong>{{ row.member_name }}</strong>
                    </template>
                    <template #paid="{ row }">{{ money(row.paid) }}</template>
                    <template #balance="{ row }">{{ money(row.balance) }}</template>
                    <template #status="{ row }">
                        <span class="badge" :class="row.status.badge">{{ row.status.label }}</span>
                    </template>
                    <template #actions="{ row }">
                        <button
                            v-if="row.status.label !== 'Paid'"
                            type="button"
                            class="btn btn-secondary btn-sm"
                            @click="edit(null, row.member_id)"
                        >
                            Record payment<span class="visually-hidden"> for {{ row.member_name }}</span>
                        </button>
                    </template>
                </DataTable>
            </section>

            <section class="card">
                <div class="card-header"><h2 class="card-title">Payments</h2></div>
                <EmptyState
                    v-if="!yearPayments.length"
                    icon="receipt"
                    title="No payments yet"
                    text="Payments for this year will be listed here."
                />
                <DataTable
                    v-else
                    :caption="`Payments towards the ${dues.year} dues`"
                    :columns="PAYMENT_COLUMNS"
                    :rows="yearPayments"
                >
                    <template #paid_on="{ row }">{{ formatDate(row.paid_on) }}</template>
                    <template #member_name="{ row }">
                        <strong>{{ row.member_name }}</strong>
                    </template>
                    <template #amount_paid="{ row }">{{ money(row.amount_paid) }}</template>
                    <template #balance="{ row }">{{ money(row.balance) }}</template>
                    <template #actions="{ row }">
                        <button
                            type="button"
                            class="btn-action"
                            :aria-label="`Edit payment from ${row.member_name}`"
                            @click="edit(row)"
                        >
                            <Icon name="edit" />
                        </button>
                        <button
                            type="button"
                            class="btn-action"
                            :aria-label="`Delete payment from ${row.member_name}`"
                            @click="remove(row)"
                        >
                            <Icon name="trash" />
                        </button>
                    </template>
                </DataTable>
            </section>
        </div>

        <BaseModal
            :open="open"
            :title="values.id ? 'Edit payment' : `Record a ${dues.year} dues payment`"
            @close="open = false"
        >
            <form @submit.prevent="save">
                <div class="modal-body">
                    <p v-if="form.message" class="alert alert-danger" role="alert">{{ form.message }}</p>
                    <FormField
                        v-if="values.id"
                        v-model="values.member_name"
                        label="Member"
                        required
                        disabled
                        hint="To change the member, delete this payment and record it again."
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
                    <div v-if="payer" class="owes">
                        <div>
                            <div class="datagrid-title">{{ payer.member_name }} still owes</div>
                            <div class="stat-value">{{ formatMoney(owesBefore) }}</div>
                        </div>
                        <button
                            type="button"
                            class="btn btn-secondary btn-sm"
                            @click="values.amount_paid = toAmount(owesBefore)"
                        >
                            Pay it all
                        </button>
                    </div>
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
                        {{ values.id ? 'Save' : 'Record payment' }}
                    </button>
                </footer>
            </form>
        </BaseModal>
    </template>
</template>
