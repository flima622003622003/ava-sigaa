<script setup>
import { Head, Link } from '@inertiajs/vue3';
import ListaParticipantes from '@/Components/ListaParticipantes.vue';
import Pessoa from '@/Components/Pessoa.vue';

// Endereço direto da lista; na disciplina ela aparece como aba "Participantes". A equipe fica no topo, como na disciplina.
defineProps({ turma: Object, participantes: Object, voltar: String });
</script>

<template>
    <Head :title="`Participantes · ${turma.codigo}`" />

    <nav class="text-xs texto-3 mb-3" aria-label="Caminho">
        <Link href="/" class="texto-3">Início</Link> / <Link :href="voltar" class="texto-3">{{ turma.codigo }} {{ turma.nome }}</Link> / <span class="texto-2">Participantes</span>
    </nav>

    <header class="mb-5 space-y-1">
        <h1 class="text-2xl font-semibold tracking-tight">Participantes</h1>
        <p class="text-sm texto-3"><span class="codigo">{{ turma.codigo }} · Turma {{ turma.turma }}</span> · {{ turma.nome }}</p>
        <ul class="flex flex-wrap gap-x-5 gap-y-2 pt-2" aria-label="Equipe da turma">
            <li v-for="p in participantes.equipe" :key="p.login"><Pessoa :nome="p.nome" :papel="p.papel" :rotulo="p.polo ? `${p.papel_rotulo} · polo ${p.polo}` : p.papel_rotulo" /></li>
        </ul>
    </header>

    <ListaParticipantes v-bind="participantes" />
</template>
