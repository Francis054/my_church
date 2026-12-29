<script setup>
import { question, settle } from '../lib/confirm';
import BaseModal from './BaseModal.vue';
</script>

<template>
    <BaseModal :open="question.open" :title="question.title" @close="settle(false)">
        <div class="modal-body">
            <p>{{ question.message }}</p>
        </div>
        <footer class="modal-footer">
            <button type="button" class="btn" autofocus @click="settle(false)">Cancel</button>
            <button
                type="button"
                class="btn"
                :class="question.danger ? 'btn-danger' : 'btn-primary'"
                @click="settle(true)"
            >
                {{ question.action }}
            </button>
        </footer>
    </BaseModal>
</template>
