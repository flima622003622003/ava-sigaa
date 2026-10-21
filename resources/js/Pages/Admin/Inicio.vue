<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import Column from 'primevue/column';
import DataTable from 'primevue/datatable';
import Tag from 'primevue/tag';
import { data, statusAcao, tipoOfertaRotulo } from '@/formato';
import BotaoLink from '@/Components/BotaoLink.vue';

const props = defineProps({
    cursos: Array,
    ciclos_abertos: Array,
    ciclos_total: Number,
    acoes: Array,
    acoes_concluidas: Number,
});

const porTipo = computed(() => ({
    presencial: props.cursos.filter((c) => c.tipo_oferta === 'presencial').length,
    ead: props.cursos.filter((c) => c.tipo_oferta === 'ead').length,
}));
const taxa = (c) => (c.elegiveis ? Math.round((100 * c.respostas) / c.elegiveis) : 0);

// O que cada parte do painel gera de evidência para o IACG (conceitos 4 e 5).
const evidencias = [
    { indicador: '1.17', texto: 'Avaliação periódica do AVA com relatório e ações de melhoria registradas.' },
    { indicador: '1.14', texto: 'Alunos avaliam o professor e a mediação de cada disciplina, a cada período.' },
    { indicador: '1.15', texto: 'A equipe indica a formação de que precisa; vira ação de capacitação.' },
    { indicador: '2.15', texto: 'Conversa da equipe em cada turma, registrada, e avaliação periódica da interação.' },
    { indicador: '1.12', texto: 'Links de apoio ao estudante por curso, no Início do aluno.' },
];
</script>

<template>
    <Head title="Administração" />

    <header class="mb-6 space-y-1">
        <h1 class="text-2xl font-semibold tracking-tight">Administração do AVA</h1>
        <p class="texto-3 max-w-prose">Como o AVA funciona em cada curso e a avaliação periódica. Turmas, alunos, aulas e notas continuam vindo do SIGAA.</p>
    </header>

    <section class="grid gap-4 sm:grid-cols-3 mb-6" aria-label="Resumo">
        <div class="painel p-4">
            <div class="text-xs texto-3">Cursos no AVA</div>
            <div class="text-2xl font-bold numero">{{ cursos.length }}</div>
            <div class="text-xs texto-3">{{ porTipo.presencial }} presencial com carga a distância · {{ porTipo.ead }} a distância</div>
        </div>
        <Link href="/admin/avaliacoes" class="painel p-4 no-underline text-inherit hover:border-[var(--ava-marca)]">
            <div class="text-xs texto-3">Avaliações abertas</div>
            <div class="text-2xl font-bold numero">{{ ciclos_abertos.length }}</div>
            <div v-for="c in ciclos_abertos" :key="c.id" class="text-xs texto-3">{{ c.titulo }}: {{ c.respostas }} de {{ c.elegiveis }} ({{ taxa(c) }}%)</div>
            <div v-if="!ciclos_abertos.length" class="text-xs texto-3">{{ ciclos_total }} no histórico</div>
        </Link>
        <div class="painel p-4">
            <div class="text-xs texto-3">Ações de melhoria</div>
            <div class="text-2xl font-bold numero">{{ acoes.length }} em aberto</div>
            <div class="text-xs texto-3">{{ acoes_concluidas }} concluídas e visíveis para os alunos</div>
        </div>
    </section>

    <section class="mb-6" aria-labelledby="cursos">
        <div class="flex items-baseline justify-between gap-3 mb-3">
            <h2 id="cursos" class="text-base font-semibold">Cursos</h2>
            <span class="text-xs texto-3">lista e modalidade vêm do SIGAA</span>
        </div>
        <div class="painel overflow-hidden">
            <DataTable :value="cursos" data-key="curso_codigo" size="small" scrollable>
                <Column header="Curso">
                    <template #body="{ data: c }"><div class="font-medium">{{ c.curso_nome }}</div><div class="text-xs texto-3 codigo">{{ c.curso_codigo }}</div></template>
                </Column>
                <Column header="Tipo de oferta">
                    <template #body="{ data: c }">
                        <Tag :value="tipoOfertaRotulo[c.tipo_oferta]" :severity="c.tipo_oferta === 'ead' ? 'info' : 'secondary'" />
                        <div v-if="!c.configurado" class="text-xs texto-3 mt-1">padrão</div>
                    </template>
                </Column>
                <Column header="Turmas"><template #body="{ data: c }"><span class="numero">{{ c.turmas }}</span> <span class="texto-3 text-xs">· {{ c.alunos }} matrículas</span></template></Column>
                <Column header="Carga a distância">
                    <template #body="{ data: c }">
                        <span class="numero font-semibold" :class="{ 'text-[var(--ava-perigo)]': c.percentual_ead != null && c.carga_ead > c.percentual_ead }">{{ c.carga_ead }}%</span>
                        <span v-if="c.percentual_ead != null" class="text-xs texto-3"> · limite no PPC {{ c.percentual_ead }}%</span>
                    </template>
                </Column>
                <Column header="Papéis">
                    <template #body="{ data: c }"><span class="text-xs texto-2">{{ c.rotulos.regente }}, {{ c.rotulos.mediador }}<template v-if="c.polos">, {{ c.rotulos.apoio_polo }}</template></span>
                        <div class="text-xs texto-3"><Link href="/admin/equipe">{{ c.vinculos }} vinculado(s) no AVA</Link> · {{ c.mensagens_equipe }} mensagens da equipe</div></template>
                </Column>
                <Column header="" class="w-28 text-right">
                    <template #body="{ data: c }"><BotaoLink :href="`/admin/cursos/${c.curso_codigo}`" label="Configurar" size="small" outlined /></template>
                </Column>
            </DataTable>
        </div>
        <p class="mt-2 text-xs texto-3">Carga a distância somada das turmas deste período no SIGAA. Não substitui a conferência da matriz curricular do PPC.</p>
    </section>

    <div class="grid gap-6 lg:grid-cols-2 items-start">
        <section class="painel p-5" aria-labelledby="acoes">
            <div class="flex items-baseline justify-between gap-3 mb-2">
                <h2 id="acoes" class="text-base font-semibold">Ações de melhoria em aberto</h2>
                <Link href="/admin/avaliacoes" class="text-xs font-semibold">Ver avaliações</Link>
            </div>
            <ul v-if="acoes.length" class="divisoria">
                <li v-for="a in acoes" :key="a.id" class="py-3 flex gap-3 items-start">
                    <span class="codigo text-xs pt-0.5 w-9 shrink-0">{{ a.indicador }}</span>
                    <div class="flex-1 min-w-0">
                        <Link :href="`/admin/avaliacoes/${a.ciclo_id}#acoes`" class="font-medium no-underline text-inherit hover:underline">{{ a.acao }}</Link>
                        <div class="text-xs texto-3">{{ a.responsavel }}<template v-if="a.prazo"> · até {{ data(a.prazo) }}</template></div>
                    </div>
                    <Tag :value="statusAcao[a.status].rotulo" :severity="statusAcao[a.status].severidade" />
                </li>
            </ul>
            <p v-else class="py-6 text-center texto-3">Nenhuma ação em aberto.</p>
        </section>

        <section class="rounded-xl bg-[var(--ava-suave)] p-5" aria-labelledby="evidencias">
            <h2 id="evidencias" class="font-semibold mb-2">O que este painel comprova na avaliação do INEP</h2>
            <ul class="space-y-2 text-sm">
                <li v-for="e in evidencias" :key="e.indicador" class="flex gap-3"><span class="codigo text-xs pt-0.5 w-9 shrink-0">{{ e.indicador }}</span><span class="texto-2">{{ e.texto }}</span></li>
            </ul>
        </section>
    </div>
</template>
