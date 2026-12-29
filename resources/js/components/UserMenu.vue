<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import { session, signOut } from '../lib/session';
import Icon from './Icon.vue';

const router = useRouter();
const open = ref(false);
const menu = ref(null);

function closeIfOutside(event) {
    if (!menu.value.contains(event.target)) open.value = false;
}

onMounted(() => document.addEventListener('click', closeIfOutside));
onBeforeUnmount(() => document.removeEventListener('click', closeIfOutside));

async function leave() {
    await signOut();
    router.push('/login');
}
</script>

<template>
    <div ref="menu" class="menu" @keydown.esc="open = false">
        <button type="button" class="topbar-user-chip" :aria-expanded="open" aria-haspopup="true" @click="open = !open">
            <span class="avatar">{{ session.user.first_name[0] }}{{ session.user.last_name[0] }}</span>
            <span class="topbar-user-name">
                {{ session.user.first_name }} {{ session.user.last_name }}
                <small>{{ session.user.role }}</small>
            </span>
            <Icon name="chevron-down" class="menu-caret" />
        </button>
        <div v-if="open" class="menu-list" @click="open = false">
            <RouterLink class="menu-item" to="/app/account/password"><Icon name="key" /> Change password</RouterLink>
            <button type="button" class="menu-item" @click="leave"><Icon name="logout" /> Sign out</button>
        </div>
    </div>
</template>
