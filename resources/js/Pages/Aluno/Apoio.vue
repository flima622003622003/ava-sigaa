<script setup>
import { Head } from '@inertiajs/vue3';
import Icone from '@/Components/ds/Icone.vue';

// Apoio ao estudante (grupo Ajuda do menu da proposta V3): serviços da UFMA mantidos no painel de administração.
defineProps({ apoio: Array });
</script>

<template>
    <Head title="Apoio ao estudante" />

    <header class="mb-5 space-y-1">
        <h1 class="text-2xl font-semibold tracking-tight">Apoio ao estudante</h1>
        <p class="text-sm text-muted-foreground">Serviços da UFMA para acessibilidade, monitoria, nivelamento e apoio psicopedagógico.</p>
    </header>

    <ul class="painel divisoria max-w-2xl">
        <li v-for="a in apoio" :key="a.id">
            <a :href="a.url" target="_blank" rel="noopener" class="flex items-center gap-3 px-4 py-3 no-underline text-inherit hover:text-primary">
                <Icone :nome="a.icone" class="text-muted-foreground" />
                <span class="flex-1 font-medium">{{ a.rotulo }}</span>
                <Icone nome="external-link" class="size-3.5 text-muted-foreground" /><span class="sr-only">(abre em nova aba)</span>
            </a>
        </li>
        <li v-if="!apoio.length" class="px-4 py-6 text-center text-muted-foreground">Nenhum serviço cadastrado para o seu curso ainda.</li>
    </ul>
</template>
