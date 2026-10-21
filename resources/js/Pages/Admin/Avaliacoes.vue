<script setup>
import { Head, Link } from '@inertiajs/vue3';
import Tag from 'primevue/tag';
import { data, situacaoCiclo } from '@/formato';
import BotaoLink from '@/Components/BotaoLink.vue';

defineProps({ ciclos: Array });

const publico = { discentes: 'Alunos', equipe: 'Docentes, mediação e tutoria' };
</script>

<template>
    <Head title="Avaliação periódica" />

    <nav class="text-xs texto-3 mb-3" aria-label="Caminho"><Link href="/admin" class="texto-3">Administração</Link> / <span class="texto-2">Avaliação periódica</span></nav>

    <header class="flex flex-wrap items-start justify-between gap-4 mb-6">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">Avaliação periódica</h1>
            <p class="texto-3 max-w-prose">A cada período, alunos avaliam o AVA e a tutoria; a equipe avalia o AVA, a interação e a formação. Cada resultado gera ações de melhoria registradas. É o que os conceitos 4 e 5 dos indicadores 1.14, 1.15, 1.17 e 2.15 pedem.</p>
        </div>
        <BotaoLink href="/admin/avaliacoes/nova" label="Nova avaliação" icon="pi pi-plus" size="small" />
    </header>

    <div class="painel">
        <ul v-if="ciclos.length" class="divisoria">
            <li v-for="c in ciclos" :key="c.id">
                <Link :href="`/admin/avaliacoes/${c.id}`" class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3 no-underline text-inherit hover:bg-[var(--ava-suave)]">
                    <div class="flex-1 min-w-[14rem]">
                        <div class="font-medium">{{ c.titulo }}</div>
                        <div class="text-xs texto-3">{{ publico[c.publico] }} · {{ c.curso_codigo ?? 'todos os cursos' }} · {{ data(c.abre_em) }} a {{ data(c.fecha_em) }}</div>
                    </div>
                    <div class="text-sm texto-2 numero w-36">{{ c.respostas }} de {{ c.elegiveis }} respostas</div>
                    <div class="text-sm texto-2 w-28">{{ c.acoes }} {{ c.acoes === 1 ? 'ação' : 'ações' }}</div>
                    <Tag :value="situacaoCiclo[c.situacao].rotulo" :severity="situacaoCiclo[c.situacao].severidade" />
                </Link>
            </li>
        </ul>
        <p v-else class="py-8 text-center texto-3">Nenhuma avaliação criada ainda.</p>
    </div>
</template>
