<script setup>
import { computed } from 'vue';
import { Checkbox } from '@/Components/ui/checkbox';

// Sozinha (binary) ou marcando valores numa lista.
const props = defineProps({ binary: Boolean, value: null, inputId: String });
const model = defineModel({ type: [Boolean, Array] });
const marcada = computed({
    get: () => (props.binary ? !!model.value : (model.value ?? []).includes(props.value)),
    set: (v) => {
        if (props.binary) model.value = v;
        else model.value = v ? [...(model.value ?? []), props.value] : model.value.filter((x) => x !== props.value);
    },
});
</script>

<template>
    <Checkbox :id="inputId" v-model="marcada" />
</template>
