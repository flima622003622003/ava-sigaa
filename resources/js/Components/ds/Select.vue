<script setup>
import { computed } from 'vue';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/Components/ui/select';

// Select do DS a partir de uma lista de opções. O valor pode ser de qualquer tipo (texto, número, null):
// por dentro, cada item é a sua posição na lista. "show-clear": o primeiro item volta para "sem escolha".
defineOptions({ inheritAttrs: false });
const props = defineProps({
    options: { type: Array, default: () => [] },
    optionLabel: String,
    optionValue: String,
    placeholder: String,
    showClear: Boolean,
    inputId: String,
    size: String,
    fluid: Boolean,
    invalid: Boolean,
    disabled: Boolean,
});
const model = defineModel({ type: null });
const LIMPAR = 'limpar';
const rotulo = (o) => (props.optionLabel ? o[props.optionLabel] : o);
const valor = (o) => (props.optionValue ? o[props.optionValue] : o);
const escolhido = computed({
    get: () => {
        const i = props.options.findIndex((o) => valor(o) === model.value);
        return i < 0 ? '' : String(i);
    },
    set: (v) => (model.value = v === LIMPAR ? null : valor(props.options[Number(v)])),
});
</script>

<template>
    <Select v-model="escolhido" :disabled="disabled">
        <SelectTrigger :id="inputId" v-bind="$attrs" :size="size === 'small' ? 'sm' : 'default'" :aria-invalid="invalid || undefined" :class="fluid && 'w-full'">
            <SelectValue :placeholder="placeholder" />
        </SelectTrigger>
        <SelectContent>
            <SelectItem v-if="showClear" :value="LIMPAR">{{ placeholder }}</SelectItem>
            <SelectItem v-for="(o, i) in options" :key="i" :value="String(i)"><slot name="option" :option="o">{{ rotulo(o) }}</slot></SelectItem>
        </SelectContent>
    </Select>
</template>
