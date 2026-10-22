<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import Message from 'primevue/message';
import ProgressBar from 'primevue/progressbar';
import Tag from 'primevue/tag';
import PrazoItem from '@/Components/PrazoItem.vue';
import Pessoa from '@/Components/Pessoa.vue';
import { data, relativo } from '@/formato';

const props = defineProps({
    prazos: Array,
    disciplinas: Array,
    avisos: Array,
    alertas: Array,
    apoio: Array,
    avaliacao: Object,
    melhorias: Array,
});

const usuario = computed(() => usePage().props.usuario);
const hoje = new Date().toLocaleDateString('pt-BR', { weekday: 'long', day: 'numeric', month: 'long' });
const pendentes = computed(() => props.prazos.filter((p) => ['pendente', 'atrasada'].includes(p.situacao)).length);
</script>

<template>
    <Head title="Início" />

    <header class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight">Olá, {{ usuario.nome.split(' ')[0] }}</h1>
        <p class="texto-3 first-letter:uppercase">{{ hoje }} · {{ pendentes ? `${pendentes} ${pendentes === 1 ? 'atividade pendente' : 'atividades pendentes'} nos próximos dias` : 'nada pendente nos próximos dias' }}</p>
    </header>

    <div class="space-y-3 mb-6" v-if="alertas.length">
        <Message v-for="a in alertas" :key="a.turma_id" severity="warn" icon="pi pi-exclamation-triangle">
            <span><b>Frequência em {{ a.codigo }} está em {{ a.frequencia }}%.</b>
                {{ a.faltas_restantes === 0 ? 'Você atingiu o limite de faltas.' : `Você pode ter mais ${a.faltas_restantes} ${a.faltas_restantes === 1 ? 'falta' : 'faltas'} antes do limite de ${a.minimo}%.` }}
                <Link :href="`/disciplinas/${a.turma_id}?aba=notas`" class="font-semibold underline">Ver frequência</Link>
            </span>
        </Message>
    </div>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem] items-start">
        <div class="space-y-6 min-w-0">
            <section class="painel p-5" aria-labelledby="semana">
                <div class="flex items-baseline justify-between gap-3 mb-2">
                    <h2 id="semana" class="text-base font-semibold">Para esta semana</h2>
                    <span class="text-xs texto-3">todas as disciplinas</span>
                </div>
                <div v-if="prazos.length" class="divisoria">
                    <PrazoItem v-for="p in prazos" :key="p.id" :atividade="p" />
                </div>
                <p v-else class="py-6 text-center texto-3">Nenhum prazo nos próximos 7 dias.</p>
            </section>

            <section aria-labelledby="disciplinas">
                <h2 id="disciplinas" class="text-base font-semibold mb-3">Minhas disciplinas</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <Link v-for="d in disciplinas" :key="d.id" :href="`/disciplinas/${d.id}`" class="painel p-4 grid gap-3 no-underline text-inherit hover:border-[var(--ava-marca)] transition-colors">
                        <div class="flex items-center justify-between gap-2">
                            <span class="min-w-0 flex flex-wrap items-center gap-x-2 gap-y-1"><span class="codigo text-xs">{{ d.codigo }}</span><span class="etiqueta-modalidade">{{ d.modalidade.rotulo }}</span></span>
                            <Tag v-if="d.nivel !== 'em_dia'" :value="d.nivel === 'risco' ? 'Risco' : 'Atenção'" :severity="d.nivel === 'risco' ? 'danger' : 'warn'" />
                        </div>
                        <h3 class="font-semibold text-[0.95rem] leading-snug">{{ d.nome }}</h3>
                        <div class="flex flex-wrap gap-x-4 gap-y-2">
                            <Pessoa v-for="p in d.docentes" :key="p.login" :nome="p.nome" :papel="p.papel" :rotulo="p.papel_rotulo" pequeno />
                        </div>
                        <div class="space-y-1.5 text-xs">
                            <div class="flex justify-between"><span class="texto-2">Atividades entregues</span><b class="numero">{{ d.resumo.entregues }} de {{ d.resumo.total }}</b></div>
                            <ProgressBar :value="d.resumo.total ? Math.round(100 * d.resumo.entregues / d.resumo.total) : 0" :show-value="false" class="!h-1.5" :aria-label="`${d.resumo.entregues} de ${d.resumo.total} atividades entregues`" />
                            <div v-if="d.resumo.frequencia_ead !== null" class="flex justify-between"><span class="texto-2">Frequência pelas atividades</span><b class="numero">{{ String(d.resumo.frequencia_ead).replace('.', ',') }}%</b></div>
                            <div v-else class="flex justify-between"><span class="texto-2">Frequência</span><b class="numero" :class="{ 'text-[var(--ava-aviso)]': d.resumo.faltas_restantes <= 2 }">{{ d.resumo.frequencia }}%</b></div>
                        </div>
                    </Link>
                </div>
            </section>
        </div>

        <aside class="space-y-6">
            <section class="painel p-5" aria-labelledby="avisos">
                <h2 id="avisos" class="text-base font-semibold mb-2">Avisos recentes</h2>
                <ul class="divisoria">
                    <li v-for="a in avisos" :key="a.id" class="py-2.5">
                        <Link :href="`/disciplinas/${a.turma_id}`" class="font-medium no-underline text-inherit hover:underline">{{ a.titulo }}</Link>
                        <div class="text-xs texto-3">{{ a.turma_codigo }} · {{ a.autor }} · {{ relativo(a.publicado_em) }}</div>
                    </li>
                </ul>
            </section>

            <section v-if="apoio.length" class="painel p-5" aria-labelledby="apoio">
                <h2 id="apoio" class="text-base font-semibold mb-2">Apoio ao estudante</h2>
                <ul class="divisoria">
                    <li v-for="a in apoio" :key="a.id">
                        <a :href="a.url" target="_blank" rel="noopener" class="flex items-center gap-3 py-2.5 no-underline text-inherit hover:text-[var(--ava-marca-texto)]">
                            <i :class="a.icone" class="texto-3" aria-hidden="true" />
                            <span class="flex-1">{{ a.rotulo }}</span>
                            <i class="pi pi-external-link text-xs texto-3" aria-label="abre em nova aba" />
                        </a>
                    </li>
                </ul>
            </section>

            <section v-if="avaliacao || melhorias.length" class="rounded-xl bg-[var(--ava-suave)] p-5 space-y-2" aria-labelledby="avaliar">
                <h2 id="avaliar" class="font-semibold flex items-center gap-2"><i class="pi pi-star texto-3" aria-hidden="true" />{{ avaliacao ? 'Como está sendo usar o AVA?' : 'O que mudou com a sua avaliação' }}</h2>
                <template v-if="avaliacao">
                    <p class="text-xs texto-2">{{ avaliacao.titulo }} · 3 minutos · anônima · até {{ data(avaliacao.fecha_em) }}. Inclui a avaliação da mediação e da tutoria.</p>
                    <Link :href="`/avaliacoes/${avaliacao.id}`" class="inline-flex min-h-6 items-center text-sm font-semibold text-[var(--ava-marca-texto)]">Responder</Link>
                </template>
                <p v-if="avaliacao && melhorias.length" class="text-xs font-medium texto-2 pt-1">Já mudou por causa das avaliações anteriores:</p>
                <ul v-if="melhorias.length" class="text-xs texto-2 list-disc pl-4 space-y-1">
                    <li v-for="m in melhorias" :key="m">{{ m }}</li>
                </ul>
            </section>
        </aside>
    </div>
</template>
