<script setup>
import { Head, Link } from '@inertiajs/vue3';
import Tag from 'primevue/tag';
import Pessoa from '@/Components/Pessoa.vue';
import { relativo } from '@/formato';

// Dúvidas (menu da equipe na proposta V3): a fila de todas as turmas. Professor e mediação veem a mesma
// fila, cada um no seu escopo; quem responder primeiro tira a dúvida da lista.
const props = defineProps({ duvidas: Array, prazo_horas: Number });

const foraDoPrazo = (d) => props.prazo_horas && Date.now() - new Date(d.publicado_em) > props.prazo_horas * 3600e3;
</script>

<template>
    <Head title="Dúvidas" />

    <header class="mb-5 space-y-1">
        <h1 class="text-xl font-semibold">Dúvidas sem resposta</h1>
        <p class="text-sm texto-3">Professor e mediação veem a mesma fila. Quem responder primeiro tira a dúvida da lista.<template v-if="prazo_horas"> Meta: responder em até {{ prazo_horas }} horas.</template></p>
    </header>

    <ul class="painel divisoria max-w-3xl">
        <li v-for="d in duvidas" :key="d.id" class="p-4 space-y-2">
            <div class="flex flex-wrap items-center gap-2">
                <Pessoa :nome="d.autor" papel="discente" pequeno />
                <span class="text-xs texto-3">· {{ relativo(d.publicado_em) }}</span>
                <Tag v-if="foraDoPrazo(d)" value="Fora do prazo" severity="danger" class="ml-auto" />
            </div>
            <p class="font-medium max-w-prose">"{{ d.texto }}"</p>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="text-xs texto-3"><span class="codigo">{{ d.turma.codigo }}</span> · Turma {{ d.turma.turma }} · {{ d.topico.titulo }}</span>
                <Link :href="`/disciplinas/${d.turma.id}/aulas/${d.topico.id}#duvidas`" class="text-sm font-semibold">Responder na aula</Link>
            </div>
        </li>
        <li v-if="!duvidas.length" class="p-6 text-center texto-3"><i class="pi pi-check-circle text-[var(--ava-sucesso)] mr-1" aria-hidden="true" />Nenhuma dúvida esperando resposta.</li>
    </ul>
</template>
