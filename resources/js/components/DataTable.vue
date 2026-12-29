<script setup>
// A table from a list of columns and rows. Each cell can be replaced with a
// slot named after its column key: <template #amount="{ row }">.
// On a phone each row becomes a small card, using the column label beside
// each value (see .table-stack in extensions.css).
defineProps({
    caption: { type: String, required: true }, // read by screen readers only
    columns: { type: Array, required: true }, // [{ key, label, numeric? }]
    rows: { type: Array, required: true },
});
</script>

<template>
    <div class="table-responsive">
        <table class="table table-stack">
            <caption class="visually-hidden">
                {{
                    caption
                }}
            </caption>
            <thead>
                <tr>
                    <th
                        v-for="column in columns"
                        :key="column.key"
                        scope="col"
                        :class="{ 'is-numeric': column.numeric }"
                    >
                        {{ column.label }}
                    </th>
                    <th v-if="$slots.actions" scope="col"><span class="visually-hidden">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="row in rows" :key="row.id">
                    <td
                        v-for="column in columns"
                        :key="column.key"
                        :data-label="column.label"
                        :class="{ 'is-numeric': column.numeric }"
                    >
                        <slot :name="column.key" :row="row">{{ row[column.key] }}</slot>
                    </td>
                    <td v-if="$slots.actions" class="table-actions">
                        <div class="btn-actions"><slot name="actions" :row="row" /></div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
