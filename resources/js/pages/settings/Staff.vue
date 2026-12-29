<script setup>
import { onMounted, reactive, ref } from 'vue';
import BaseModal from '../../components/BaseModal.vue';
import DataTable from '../../components/DataTable.vue';
import FormField from '../../components/FormField.vue';
import Icon from '../../components/Icon.vue';
import LoadingNote from '../../components/LoadingNote.vue';
import PageHeader from '../../components/PageHeader.vue';
import { useForm } from '../../lib/form';
import { useResource } from '../../lib/resource';
import { ROLES, roleOf } from '../../lib/roles';
import { session } from '../../lib/session';
import { toast } from '../../lib/toast';

const COLUMNS = [
    { key: 'name', label: 'Name' },
    { key: 'email', label: 'Email' },
    { key: 'phone_number', label: 'Phone' },
    { key: 'role', label: 'Role' },
];

const staff = useResource('users');
const form = useForm();
const open = ref(false);
const values = reactive({});
const isMe = (user) => user.id === session.user.id;

function edit(user) {
    const blank = {
        id: null,
        first_name: '',
        last_name: '',
        email: '',
        phone_number: '',
        role: 'secretary',
        password: '',
    };
    Object.assign(values, blank, user);
    form.errors = {};
    form.message = '';
    open.value = true;
}

async function save() {
    if (!(await form.submit(() => staff.save(values)))) return;
    open.value = false;
    toast.success(values.id ? 'Account updated.' : 'Account created. Share the password with them in person.');
    await staff.load();
}

function remove(user) {
    staff.remove(user, {
        title: `Delete ${user.first_name}'s account?`,
        message: `${user.first_name} ${user.last_name} will no longer be able to sign in.`,
    });
}

onMounted(staff.load);
</script>

<template>
    <PageHeader eyebrow="Settings" title="Staff accounts">
        <button type="button" class="btn btn-primary" @click="edit(null)"><Icon name="plus" /> Add staff</button>
    </PageHeader>

    <section class="card">
        <LoadingNote v-if="!staff.rows.value" />
        <DataTable v-else caption="Staff accounts" :columns="COLUMNS" :rows="staff.rows.value">
            <template #name="{ row }">
                <strong>{{ row.first_name }} {{ row.last_name }}</strong>
                <span v-if="isMe(row)" class="badge">You</span>
            </template>
            <template #role="{ row }">
                <span class="badge" :class="row.role === 'admin' ? 'badge-indigo' : 'badge-mint'">{{
                    roleOf(row).label
                }}</span>
            </template>
            <template #actions="{ row }">
                <button
                    type="button"
                    class="btn-action"
                    :aria-label="`Edit ${row.first_name} ${row.last_name}`"
                    @click="edit(row)"
                >
                    <Icon name="edit" />
                </button>
                <button
                    v-if="!isMe(row)"
                    type="button"
                    class="btn-action"
                    :aria-label="`Delete ${row.first_name} ${row.last_name}`"
                    @click="remove(row)"
                >
                    <Icon name="trash" />
                </button>
            </template>
        </DataTable>
    </section>

    <BaseModal :open="open" :title="values.id ? 'Edit staff account' : 'Add a staff account'" @close="open = false">
        <form @submit.prevent="save">
            <div class="modal-body">
                <p v-if="form.message" class="alert alert-danger" role="alert">{{ form.message }}</p>
                <div class="form-grid">
                    <FormField
                        v-model="values.first_name"
                        label="First name"
                        required
                        minlength="2"
                        maxlength="45"
                        :error="form.errors.first_name"
                    />
                    <FormField
                        v-model="values.last_name"
                        label="Last name"
                        required
                        minlength="2"
                        maxlength="45"
                        :error="form.errors.last_name"
                    />
                </div>
                <FormField
                    v-model="values.email"
                    label="Email"
                    type="email"
                    required
                    maxlength="255"
                    :error="form.errors.email"
                />
                <FormField
                    v-model="values.phone_number"
                    label="Phone"
                    type="tel"
                    inputmode="numeric"
                    pattern="[0-9]{10}"
                    title="10 digits"
                    hint="10 digits, like 0241234567"
                    required
                    :error="form.errors.phone_number"
                />
                <FormField
                    v-model="values.role"
                    label="Role"
                    as="select"
                    required
                    :disabled="values.id === session.user.id"
                    :options="ROLES"
                    :hint="ROLES.find((role) => role.value === values.role).can"
                    :error="form.errors.role"
                />
                <FormField
                    v-if="!values.id"
                    v-model="values.password"
                    label="First password"
                    type="password"
                    autocomplete="new-password"
                    hint="At least 10 characters. They can change it after signing in."
                    required
                    minlength="10"
                    :error="form.errors.password"
                />
            </div>
            <footer class="modal-footer">
                <button type="button" class="btn" @click="open = false">Cancel</button>
                <button type="submit" class="btn btn-primary" :disabled="form.busy">
                    {{ values.id ? 'Save' : 'Add staff' }}
                </button>
            </footer>
        </form>
    </BaseModal>
</template>
