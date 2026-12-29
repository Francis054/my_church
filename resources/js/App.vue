<script setup>
import ConfirmDialog from './components/ConfirmDialog.vue';
import ToastStack from './components/ToastStack.vue';
</script>

<template>
    <RouterView />
    <ConfirmDialog />
    <ToastStack />
</template>
