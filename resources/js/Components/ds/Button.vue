<script setup>
import { computed, useAttrs } from 'vue';
import { Button } from '@/Components/ui/button';
import { Spinner } from '@/Components/ui/spinner';
import Dica from './Dica.vue';
import Icone from './Icone.vue';

// Botão do DS com rótulo, ícone e estado ocupado. Só com ícone, o nome acessível também aparece como dica.
defineOptions({ inheritAttrs: false });
const props = defineProps({
    label: [String, Number],
    icon: String,
    iconPos: { type: String, default: 'left' },
    severity: String, // secondary | danger
    text: Boolean,
    outlined: Boolean,
    size: String, // small
    loading: Boolean,
    disabled: Boolean,
    fluid: Boolean,
    as: { type: String, default: 'button' },
    type: { type: String, default: 'button' },
    dica: String,
    dicaLado: { type: String, default: 'top' },
});
const attrs = useAttrs();
const variante = computed(() => {
    if (props.text) return 'ghost';
    if (props.outlined) return 'outline';
    return { danger: 'destructive', secondary: 'secondary' }[props.severity] ?? 'default';
});
const cor = computed(() => {
    if (!props.text && !props.outlined) return '';
    if (props.severity === 'danger') return 'text-destructive hover:text-destructive';
    return props.text && !props.severity ? 'text-primary' : '';
});
const soIcone = computed(() => props.icon && !props.label);
const tamanho = computed(() => (soIcone.value ? (props.size === 'small' ? 'icon-sm' : 'icon') : props.size === 'small' ? 'sm' : 'default'));
const ajuda = computed(() => props.dica ?? (soIcone.value ? attrs['aria-label'] : undefined));
</script>

<template>
    <Dica :texto="ajuda" :lado="dicaLado">
        <Button
            v-bind="attrs"
            :as="as"
            :type="as === 'button' ? type : undefined"
            :variant="variante"
            :size="tamanho"
            :disabled="as === 'button' ? disabled || loading : undefined"
            :aria-busy="loading || undefined"
            :class="[cor, fluid && 'w-full']"
        >
            <Spinner v-if="loading" />
            <Icone v-else-if="icon && iconPos !== 'right'" :nome="icon" />
            <slot>{{ label }}</slot>
            <Icone v-if="icon && iconPos === 'right' && !loading" :nome="icon" />
        </Button>
    </Dica>
</template>
