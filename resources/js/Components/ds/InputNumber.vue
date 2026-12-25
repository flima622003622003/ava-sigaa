<script setup>
import { computed } from 'vue';
import { NumberField, NumberFieldContent, NumberFieldInput } from '@/Components/ui/number-field';

// Campo numérico do DS, em pt-BR. Vazio vale null. A unidade ("%", " h") fica visível ao lado do número.
defineOptions({ inheritAttrs: false });
const props = defineProps({
    inputId: String,
    min: Number,
    max: Number,
    minFractionDigits: { type: Number, default: 0 },
    maxFractionDigits: { type: Number, default: 0 },
    useGrouping: { type: Boolean, default: true },
    suffix: String,
    size: String,
    fluid: Boolean,
    inputClass: String,
    invalid: Boolean,
    disabled: Boolean,
});
const model = defineModel({ type: Number });
const valor = computed({
    get: () => model.value ?? undefined,
    set: (v) => (model.value = v == null || Number.isNaN(v) ? null : v),
});
const formato = computed(() => ({ minimumFractionDigits: props.minFractionDigits, maximumFractionDigits: Math.max(props.minFractionDigits, props.maxFractionDigits), useGrouping: props.useGrouping }));
</script>

<template>
    <!-- step-snapping desligado: sem ele, 7,5 viraria 8. -->
    <NumberField v-model="valor" :id="inputId" :min="min" :max="max" :format-options="formato" locale="pt-BR" :step-snapping="false" disable-wheel-change :disabled="disabled" :class="fluid ? 'w-full' : 'w-fit'">
        <NumberFieldContent>
            <NumberFieldInput v-bind="$attrs" :aria-invalid="invalid || undefined" :class="['px-3 text-left', size === 'small' && 'h-8', suffix && 'pr-8', inputClass]" />
            <span v-if="suffix" class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-sm text-muted-foreground">{{ suffix.trim() }}</span>
        </NumberFieldContent>
    </NumberField>
</template>
