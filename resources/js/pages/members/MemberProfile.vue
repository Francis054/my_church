<script setup>
import { onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import Icon from '../../components/Icon.vue';
import LoadingNote from '../../components/LoadingNote.vue';
import PageHeader from '../../components/PageHeader.vue';
import { api } from '../../lib/api';
import { formatDate } from '../../lib/format';
import { useResource } from '../../lib/resource';
import { can } from '../../lib/session';

const route = useRoute();
const router = useRouter();
const members = useResource('members');
const member = ref(null);

const or = (value) => value || 'Not recorded';

async function remove() {
    const question = {
        title: `Delete ${member.value.full_name}?`,
        message: 'The member is removed from your list. Their past tithes and dues stay in your totals.',
    };
    if (await members.remove(member.value, question)) router.push('/app/members');
}

onMounted(async () => (member.value = await api.get(`members/${route.params.id}`)));
</script>

<template>
    <LoadingNote v-if="!member" />
    <template v-else>
        <PageHeader :eyebrow="member.position" :title="member.full_name">
            <RouterLink class="btn btn-secondary" to="/app/members"><Icon name="arrow-left" /> All members</RouterLink>
            <template v-if="can('records')">
                <RouterLink class="btn btn-primary" :to="`/app/members/${member.id}/edit`"
                    ><Icon name="edit" /> Edit</RouterLink
                >
                <button type="button" class="btn btn-danger" @click="remove"><Icon name="trash" /> Delete</button>
            </template>
        </PageHeader>

        <div class="stack">
            <section class="card">
                <div class="card-header"><h2 class="card-title">Contact</h2></div>
                <div class="card-body">
                    <dl class="datagrid">
                        <div>
                            <dt class="datagrid-title">Phone</dt>
                            <dd class="datagrid-content">
                                <a :href="`tel:${member.phone_number}`">{{ member.phone_number }}</a>
                            </dd>
                        </div>
                        <div>
                            <dt class="datagrid-title">Email</dt>
                            <dd class="datagrid-content">
                                <a v-if="member.email" :href="`mailto:${member.email}`">{{ member.email }}</a>
                                <template v-else>Not recorded</template>
                            </dd>
                        </div>
                        <div>
                            <dt class="datagrid-title">Home town</dt>
                            <dd class="datagrid-content">{{ member.home_town }}</dd>
                        </div>
                        <div>
                            <dt class="datagrid-title">Lives in</dt>
                            <dd class="datagrid-content">{{ member.place_of_stay }}</dd>
                        </div>
                        <div>
                            <dt class="datagrid-title">Added on</dt>
                            <dd class="datagrid-content">{{ formatDate(member.joined_on) }}</dd>
                        </div>
                    </dl>
                </div>
            </section>

            <section class="card">
                <div class="card-header"><h2 class="card-title">Family</h2></div>
                <div class="card-body">
                    <dl class="datagrid">
                        <div>
                            <dt class="datagrid-title">Marital status</dt>
                            <dd class="datagrid-content capitalize">{{ or(member.marriage_status) }}</dd>
                        </div>
                        <template v-if="member.marriage_status === 'married'">
                            <div>
                                <dt class="datagrid-title">Spouse</dt>
                                <dd class="datagrid-content">{{ or(member.spouse_name) }}</dd>
                            </div>
                            <div>
                                <dt class="datagrid-title">Spouse's phone</dt>
                                <dd class="datagrid-content">{{ or(member.spouse_number) }}</dd>
                            </div>
                        </template>
                        <div>
                            <dt class="datagrid-title">Children</dt>
                            <dd class="datagrid-content">{{ member.number_of_children }}</dd>
                        </div>
                        <template v-if="member.parent_status">
                            <div>
                                <dt class="datagrid-title">Parent or guardian</dt>
                                <dd class="datagrid-content">{{ or(member.parent_name) }}</dd>
                            </div>
                            <div>
                                <dt class="datagrid-title">Their phone</dt>
                                <dd class="datagrid-content">{{ or(member.parent_number) }}</dd>
                            </div>
                        </template>
                    </dl>
                </div>
            </section>
        </div>
    </template>
</template>
