<script setup>
import { computed, ref } from 'vue';
import { formatMoney, toPesewas } from '../lib/money';

// Tithes and dues for each month of one year, as pairs of bars on one scale.
// The bars are plain boxes sized in CSS. Colour is never the only clue: tithes
// are solid and dues are outlined, and the same figures are offered as a table.
const props = defineProps({
    year: { type: Number, required: true },
    tithes: { type: Array, required: true }, // 12 amounts as text, January first
    dues: { type: Array, required: true },
});

const NAMES = [
    'January',
    'February',
    'March',
    'April',
    'May',
    'June',
    'July',
    'August',
    'September',
    'October',
    'November',
    'December',
];

const months = computed(() =>
    NAMES.map((name, index) => ({ name, tithes: toPesewas(props.tithes[index]), dues: toPesewas(props.dues[index]) })),
);

/** The top of the scale: the largest month, rounded up to a tidy number of cedis. */
const top = computed(() => {
    const largest = Math.max(...months.value.flatMap((month) => [month.tithes, month.dues]), 100);
    const step = 10 ** Math.floor(Math.log10(largest));
    return Math.ceil(largest / step) * step;
});
const ticks = computed(() => [top.value, top.value / 2, 0]);
const height = (pesewas) => ({ height: `${(pesewas / top.value) * 100}%` });

// Pointing at a month shows its exact figures above the chart.
const pointed = ref(null);
</script>

<template>
    <figure class="chart">
        <figcaption class="chart-caption">
            <ul class="chart-legend">
                <li><span class="chart-key chart-bar-tithes"></span> Tithes</li>
                <li><span class="chart-key chart-bar-dues"></span> Dues</li>
            </ul>
            <p class="chart-readout">
                <template v-if="pointed">
                    <strong>{{ pointed.name }}:</strong> tithes {{ formatMoney(pointed.tithes) }}, dues
                    {{ formatMoney(pointed.dues) }}
                </template>
                <template v-else>Point at a month to see its figures.</template>
            </p>
        </figcaption>

        <div class="chart-plot" aria-hidden="true" @mouseleave="pointed = null">
            <div class="chart-scale">
                <span v-for="tick in ticks" :key="tick">{{ formatMoney(tick).replace('.00', '') }}</span>
            </div>
            <div class="chart-months">
                <div v-for="month in months" :key="month.name" class="chart-month" @mouseenter="pointed = month">
                    <div class="chart-bars">
                        <span
                            v-if="month.tithes"
                            class="chart-bar chart-bar-tithes"
                            :style="height(month.tithes)"
                        ></span>
                        <span v-if="month.dues" class="chart-bar chart-bar-dues" :style="height(month.dues)"></span>
                    </div>
                    <!-- on a phone there is only room for the first letter -->
                    <span class="chart-label"
                        >{{ month.name[0] }}<span>{{ month.name.slice(1, 3) }}</span></span
                    >
                </div>
            </div>
        </div>

        <details class="chart-table">
            <summary>Show these figures as a table</summary>
            <div class="table-responsive">
                <table class="table">
                    <caption class="visually-hidden">
                        Tithes and dues for each month of
                        {{
                            year
                        }}
                    </caption>
                    <thead>
                        <tr>
                            <th scope="col">Month</th>
                            <th scope="col" class="is-numeric">Tithes</th>
                            <th scope="col" class="is-numeric">Dues</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="month in months" :key="month.name">
                            <th scope="row">{{ month.name }}</th>
                            <td class="is-numeric">{{ formatMoney(month.tithes) }}</td>
                            <td class="is-numeric">{{ formatMoney(month.dues) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </details>
    </figure>
</template>
