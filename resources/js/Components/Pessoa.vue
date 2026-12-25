<script setup>
import { computed } from 'vue';
import Avatar from '@/Components/ds/Avatar.vue';
import { iniciais, papelCor, papelRotulo } from '@/formato';

const props = defineProps({
    nome: { type: String, required: true },
    papel: { type: String, default: null },
    // Nome do papel no curso (vem da configuração da oferta); "" esconde a linha.
    rotulo: { type: String, default: undefined },
    pequeno: { type: Boolean, default: false },
});

const texto = computed(() => props.rotulo ?? papelRotulo[props.papel]);
</script>

<template>
    <span class="inline-flex items-center gap-2 min-w-0">
        <Avatar
            :label="iniciais(nome)"
            :cor="papelCor[papel]"
            class="shrink-0"
            :class="pequeno ? 'size-7 text-xs' : ''"
            aria-hidden="true"
        />
        <span class="min-w-0 leading-tight">
            <span class="block font-medium truncate">{{ nome }}</span>
            <span v-if="texto" class="block text-xs text-muted-foreground">{{ texto }}</span>
        </span>
    </span>
</template>
