<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Tag from 'primevue/tag';
import { data, tipoOfertaRotulo } from '@/formato';

defineProps({ turmas: Array, avaliacao: Object });

const usuario = computed(() => usePage().props.usuario);
</script>

<template>
    <Head title="Início" />

    <header class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight">Olá, {{ usuario.nome.split(' ')[0] }}</h1>
        <p class="texto-3">Suas turmas neste semestre. Aulas, materiais e atividades continuam sendo cadastrados na Turma Virtual do SIGAA.</p>
    </header>

    <section v-if="avaliacao" class="painel p-4 mb-6 flex flex-wrap items-center gap-4" aria-labelledby="avaliacao-equipe">
        <i class="pi pi-clipboard text-xl texto-3" aria-hidden="true" />
        <div class="flex-1 min-w-[14rem]">
            <h2 id="avaliacao-equipe" class="font-semibold">{{ avaliacao.titulo }}</h2>
            <p class="text-xs texto-3">Anônima · cerca de 3 minutos · aberta até {{ data(avaliacao.fecha_em) }}. Avalia o AVA, a interação da equipe e a formação de que você precisa.</p>
        </div>
        <Link :href="`/avaliacoes/${avaliacao.id}`"><Button label="Responder" size="small" /></Link>
    </section>

    <div class="grid gap-4 sm:grid-cols-2">
        <Link v-for="t in turmas" :key="t.id" :href="`/turmas/${t.id}`" class="painel p-5 grid gap-4 no-underline text-inherit hover:border-[var(--ava-marca)] transition-colors">
            <div class="flex items-center justify-between gap-2">
                <span class="codigo text-xs">{{ t.codigo }} · Turma {{ t.turma }}</span>
                <Tag :value="t.polo ? `${t.papel_rotulo} · ${t.polo}` : t.papel_rotulo" :severity="t.papel === 'regente' ? 'contrast' : 'info'" />
            </div>
            <div>
                <h2 class="font-semibold text-base">{{ t.nome }}</h2>
                <p class="text-xs texto-3">{{ t.curso }} · {{ tipoOfertaRotulo[t.tipo_oferta] }}</p>
            </div>
            <dl class="grid grid-cols-3 gap-3">
                <div><dt class="text-xs texto-3">Alunos</dt><dd class="text-xl font-bold numero">{{ t.alunos }}</dd></div>
                <div><dt class="text-xs texto-3">Precisam de atenção</dt><dd class="text-xl font-bold numero" :class="{ 'text-[var(--p-red-600)]': t.precisam_atencao }">{{ t.precisam_atencao }}</dd></div>
                <div><dt class="text-xs texto-3">Dúvidas sem resposta</dt><dd class="text-xl font-bold numero" :class="{ 'text-[var(--p-orange-600)]': t.duvidas }">{{ t.duvidas }}</dd></div>
            </dl>
        </Link>
    </div>
</template>
