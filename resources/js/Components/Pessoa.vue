<script setup>
import Avatar from 'primevue/avatar';
import { iniciais, papelRotulo } from '@/formato';

defineProps({
    nome: { type: String, required: true },
    papel: { type: String, default: null },
    pequeno: { type: Boolean, default: false },
});
</script>

<template>
    <span class="inline-flex items-center gap-2 min-w-0">
        <Avatar
            :label="iniciais(nome)"
            shape="circle"
            :size="pequeno ? null : 'normal'"
            class="shrink-0 !text-white"
            :class="[papel === 'mediador' ? '!bg-[var(--p-blue-600)]' : papel === 'discente' ? '!bg-[var(--p-surface-500)]' : '!bg-[var(--ava-marca)]', pequeno ? '!size-7 !text-[0.65rem]' : '']"
            aria-hidden="true"
        />
        <span class="min-w-0 leading-tight">
            <span class="block font-medium truncate">{{ nome }}</span>
            <span v-if="papel" class="block text-xs texto-3">{{ papelRotulo[papel] }}</span>
        </span>
    </span>
</template>
