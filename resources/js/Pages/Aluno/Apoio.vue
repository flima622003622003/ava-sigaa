<script setup>
import { Head } from '@inertiajs/vue3';

// Apoio ao estudante (grupo Ajuda do menu da proposta V3): serviços da UFMA mantidos no painel de administração.
defineProps({ apoio: Array });
</script>

<template>
    <Head title="Apoio ao estudante" />

    <header class="mb-5 space-y-1">
        <h1 class="text-xl font-semibold">Apoio ao estudante</h1>
        <p class="text-sm texto-3">Serviços da UFMA para acessibilidade, monitoria, nivelamento e apoio psicopedagógico.</p>
    </header>

    <ul class="painel divisoria max-w-2xl">
        <li v-for="a in apoio" :key="a.id">
            <a :href="a.url" target="_blank" rel="noopener" class="flex items-center gap-3 px-4 py-3 no-underline text-inherit hover:text-[var(--ava-marca-texto)]">
                <i :class="a.icone" class="texto-3" aria-hidden="true" />
                <span class="flex-1 font-medium">{{ a.rotulo }}</span>
                <i class="pi pi-external-link text-xs texto-3" aria-hidden="true" /><span class="sr-only">(abre em nova aba)</span>
            </a>
        </li>
        <li v-if="!apoio.length" class="px-4 py-6 text-center texto-3">Nenhum serviço cadastrado para o seu curso ainda.</li>
    </ul>
</template>
