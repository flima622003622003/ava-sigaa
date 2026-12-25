<script setup>
import { computed, useAttrs } from 'vue';
import { router } from '@inertiajs/vue3';
import Button from '@/Components/ds/Button.vue';

// Link com aparência de botão em um único elemento <a>.
// Evita <a><button> aninhados, que o leitor de tela anuncia duas vezes e o Tab visita duas vezes.
defineOptions({ inheritAttrs: false });

const props = defineProps({
    href: { type: String, required: true },
    // Abre em nova aba (SIGAA, gravação, YouTube); o nome acessível avisa isso.
    externo: { type: Boolean, default: false },
});

const attrs = useAttrs();
const nomeAcessivel = computed(() => attrs['aria-label'] ?? (props.externo && attrs.label ? `${attrs.label} (abre em nova aba)` : undefined));

// Navegação interna pelo Inertia; Ctrl/Cmd/Shift/botão do meio continuam abrindo em nova aba.
const navegar = (e) => {
    if (props.externo || props.href.startsWith('#') || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    e.preventDefault();
    router.visit(props.href);
};
</script>

<template>
    <Button
        v-bind="attrs"
        as="a"
        :href="href"
        :target="externo ? '_blank' : undefined"
        :rel="externo ? 'noopener' : undefined"
        :aria-label="nomeAcessivel"
        @click="navegar"
    />
</template>
