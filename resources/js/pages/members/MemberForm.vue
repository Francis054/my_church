<script setup>
import { onMounted, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import FormField from '../../components/FormField.vue';
import LoadingNote from '../../components/LoadingNote.vue';
import PageHeader from '../../components/PageHeader.vue';
import { api } from '../../lib/api';
import { useForm } from '../../lib/form';
import { useResource } from '../../lib/resource';
import { toast } from '../../lib/toast';

// One form for both adding a member and editing one.
const route = useRoute();
const router = useRouter();
const id = route.params.id;
const members = useResource('members');
const form = useForm();
const ready = ref(!id);

const POSITIONS = ['Member', 'Elder', 'Deacon', 'Deaconess', 'Pastor', 'Usher', 'Choir member', 'Youth leader'];
const MARITAL = ['single', 'married', 'divorced', 'widowed'].map((value) => ({
    value,
    label: value[0].toUpperCase() + value.slice(1),
}));

const member = reactive({
    id: null,
    first_name: '',
    middle_name: '',
    last_name: '',
    position: 'Member',
    phone_number: '',
    email: '',
    home_town: '',
    place_of_stay: '',
    marriage_status: '',
    spouse_name: '',
    spouse_number: '',
    number_of_children: 0,
    parent_status: false,
    parent_name: '',
    parent_number: '',
});

onMounted(async () => {
    if (!id) return;
    const saved = await api.get(`members/${id}`);
    Object.keys(member).forEach((key) => (member[key] = saved[key] ?? member[key]));
    ready.value = true;
});

async function save() {
    // Details that no longer apply are cleared rather than kept out of sight.
    const married = member.marriage_status === 'married';
    const details = {
        ...member,
        spouse_name: married ? member.spouse_name : null,
        spouse_number: married ? member.spouse_number : null,
        parent_name: member.parent_status ? member.parent_name : null,
        parent_number: member.parent_status ? member.parent_number : null,
    };
    let saved;
    if (!(await form.submit(async () => (saved = await members.save(details))))) return;
    toast.success(id ? 'Member updated.' : 'Member added.');
    router.push(`/app/members/${saved.id}`);
}
</script>

<template>
    <PageHeader eyebrow="Members" :title="id ? 'Edit member' : 'Add a member'" />
    <LoadingNote v-if="!ready" />
    <form v-else class="stack card-medium" @submit.prevent="save">
        <p v-if="form.message" class="alert alert-danger" role="alert">{{ form.message }}</p>

        <section class="card">
            <div class="card-header"><h2 class="card-title">Name and position</h2></div>
            <div class="card-body form-grid">
                <FormField
                    v-model="member.first_name"
                    label="First name"
                    required
                    minlength="2"
                    maxlength="45"
                    :error="form.errors.first_name"
                />
                <FormField
                    v-model="member.middle_name"
                    label="Middle name"
                    maxlength="45"
                    :error="form.errors.middle_name"
                />
                <FormField
                    v-model="member.last_name"
                    label="Last name"
                    required
                    minlength="2"
                    maxlength="45"
                    :error="form.errors.last_name"
                />
                <FormField
                    v-model="member.position"
                    label="Position"
                    required
                    maxlength="60"
                    list="positions"
                    hint="Choose one or type your own."
                    :error="form.errors.position"
                />
                <datalist id="positions">
                    <option v-for="name in POSITIONS" :key="name" :value="name"></option>
                </datalist>
            </div>
        </section>

        <section class="card">
            <div class="card-header"><h2 class="card-title">Contact</h2></div>
            <div class="card-body form-grid">
                <FormField
                    v-model="member.phone_number"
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
                    v-model="member.email"
                    label="Email"
                    type="email"
                    maxlength="255"
                    :error="form.errors.email"
                />
                <FormField
                    v-model="member.home_town"
                    label="Home town"
                    required
                    maxlength="255"
                    :error="form.errors.home_town"
                />
                <FormField
                    v-model="member.place_of_stay"
                    label="Lives in"
                    required
                    maxlength="255"
                    :error="form.errors.place_of_stay"
                />
            </div>
        </section>

        <section class="card">
            <div class="card-header"><h2 class="card-title">Family</h2></div>
            <div class="card-body form-grid">
                <FormField
                    v-model="member.marriage_status"
                    label="Marital status"
                    as="select"
                    :options="[{ value: '', label: 'Not recorded' }, ...MARITAL]"
                    :error="form.errors.marriage_status"
                />
                <FormField
                    v-model="member.number_of_children"
                    label="Number of children"
                    type="number"
                    min="0"
                    max="50"
                    required
                    :error="form.errors.number_of_children"
                />
                <template v-if="member.marriage_status === 'married'">
                    <FormField
                        v-model="member.spouse_name"
                        label="Spouse's name"
                        maxlength="90"
                        :error="form.errors.spouse_name"
                    />
                    <FormField
                        v-model="member.spouse_number"
                        label="Spouse's phone"
                        type="tel"
                        inputmode="numeric"
                        pattern="[0-9]{10}"
                        title="10 digits"
                        :error="form.errors.spouse_number"
                    />
                </template>
                <label class="form-check span-all">
                    <input v-model="member.parent_status" type="checkbox" class="form-check-input" />
                    <span class="form-check-label">
                        Has a parent or guardian to contact
                        <span class="form-check-description">Useful for children and young people.</span>
                    </span>
                </label>
                <template v-if="member.parent_status">
                    <FormField
                        v-model="member.parent_name"
                        label="Parent or guardian's name"
                        maxlength="90"
                        :error="form.errors.parent_name"
                    />
                    <FormField
                        v-model="member.parent_number"
                        label="Parent or guardian's phone"
                        type="tel"
                        inputmode="numeric"
                        pattern="[0-9]{10}"
                        title="10 digits"
                        :error="form.errors.parent_number"
                    />
                </template>
            </div>
        </section>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary" :disabled="form.busy">
                {{ id ? 'Save changes' : 'Add member' }}
            </button>
            <RouterLink class="btn" :to="id ? `/app/members/${id}` : '/app/members'">Cancel</RouterLink>
        </div>
    </form>
</template>
