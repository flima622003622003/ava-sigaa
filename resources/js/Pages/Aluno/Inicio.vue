<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import Message from 'primevue/message';
import ProgressBar from 'primevue/progressbar';
import Tag from 'primevue/tag';
import PrazoItem from '@/Components/PrazoItem.vue';
import Pessoa from '@/Components/Pessoa.vue';
import { relativo } from '@/formato';

const props = defineProps({
    prazos: Array,
    disciplinas: Array,
    avisos: Array,
    alertas: Array,
});

const usuario = computed(() => usePage().props.usuario);
const hoje = new Date().toLocaleDateString('pt-BR', { weekday: 'long', day: 'numeric', month: 'long' });
const pendentes = computed(() => props.prazos.filter((p) => ['pendente', 'atrasada'].includes(p.situacao)).length);

// Links institucionais de apoio (não vêm do SIGAA). TODO: endereços reais de cada setor.
const apoio = [
    { rotulo: 'Núcleo de acessibilidade', icone: 'pi pi-heart', url: 'https://www.ufma.br' },
    { rotulo: 'Monitoria das disciplinas', icone: 'pi pi-users', url: 'https://www.ufma.br' },
    { rotulo: 'Apoio psicopedagógico', icone: 'pi pi-comment', url: 'https://www.ufma.br' },
];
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
                            <span class="codigo text-xs">{{ d.codigo }}</span>
                            <Tag v-if="d.nivel !== 'em_dia'" :value="d.nivel === 'risco' ? 'Risco' : 'Atenção'" :severity="d.nivel === 'risco' ? 'danger' : 'warn'" />
                        </div>
                        <h3 class="font-semibold text-[0.95rem] leading-snug">{{ d.nome }}</h3>
                        <div class="flex flex-wrap gap-x-4 gap-y-2">
                            <Pessoa v-for="p in d.docentes" :key="p.login" :nome="p.nome" :papel="p.papel" pequeno />
                        </div>
                        <div class="space-y-1.5 text-xs">
                            <div class="flex justify-between"><span class="texto-2">Atividades entregues</span><b class="numero">{{ d.resumo.entregues }} de {{ d.resumo.total }}</b></div>
                            <ProgressBar :value="d.resumo.total ? Math.round(100 * d.resumo.entregues / d.resumo.total) : 0" :show-value="false" class="!h-1.5" :aria-label="`${d.resumo.entregues} de ${d.resumo.total} atividades entregues`" />
                            <div class="flex justify-between"><span class="texto-2">Frequência</span><b class="numero" :class="{ 'text-[var(--p-orange-600)]': d.resumo.faltas_restantes <= 2 }">{{ d.resumo.frequencia }}%</b></div>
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

            <section class="painel p-5" aria-labelledby="apoio">
                <h2 id="apoio" class="text-base font-semibold mb-2">Apoio ao estudante</h2>
                <ul class="divisoria">
                    <li v-for="a in apoio" :key="a.rotulo">
                        <a :href="a.url" target="_blank" rel="noopener" class="flex items-center gap-3 py-2.5 no-underline text-inherit hover:text-[var(--ava-marca-texto)]">
                            <i :class="a.icone" class="texto-3" aria-hidden="true" />
                            <span class="flex-1">{{ a.rotulo }}</span>
                            <i class="pi pi-external-link text-xs texto-3" aria-label="abre em nova aba" />
                        </a>
                    </li>
                </ul>
            </section>

            <section class="rounded-xl bg-[var(--ava-suave)] p-5 space-y-2" aria-labelledby="avaliar">
                <h2 id="avaliar" class="font-semibold flex items-center gap-2"><i class="pi pi-star texto-3" aria-hidden="true" />Como está sendo usar o AVA?</h2>
                <p class="text-xs texto-2">Avaliação do semestre · 3 minutos · anônima. As respostas viram melhorias no ambiente.</p>
                <a href="https://sigaa.ufma.br" target="_blank" rel="noopener" class="inline-block text-sm font-semibold text-[var(--ava-marca-texto)]">Responder</a>
            </section>
        </aside>
    </div>
</template>
