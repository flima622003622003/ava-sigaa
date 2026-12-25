<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/Components/ui/table';
import Tag from '@/Components/ds/Tag.vue';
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
        <p class="text-muted-foreground max-w-prose">Como o AVA funciona em cada curso e a avaliação periódica. Turmas, alunos, aulas e notas continuam vindo do SIGAA.</p>
    </header>

    <section class="grid gap-4 sm:grid-cols-3 mb-6" aria-label="Resumo">
        <div class="painel p-4">
            <div class="text-xs text-muted-foreground">Cursos no AVA</div>
            <div class="text-2xl font-bold numero">{{ cursos.length }}</div>
            <div class="text-xs text-muted-foreground">{{ porTipo.presencial }} presencial com carga a distância · {{ porTipo.ead }} a distância</div>
        </div>
        <Link href="/admin/avaliacoes" class="painel p-4 no-underline text-inherit hover:border-primary">
            <div class="text-xs text-muted-foreground">Avaliações abertas</div>
            <div class="text-2xl font-bold numero">{{ ciclos_abertos.length }}</div>
            <div v-for="c in ciclos_abertos" :key="c.id" class="text-xs text-muted-foreground">{{ c.titulo }}: {{ c.respostas }} de {{ c.elegiveis }} ({{ taxa(c) }}%)</div>
            <div v-if="!ciclos_abertos.length" class="text-xs text-muted-foreground">{{ ciclos_total }} no histórico</div>
        </Link>
        <div class="painel p-4">
            <div class="text-xs text-muted-foreground">Ações de melhoria</div>
            <div class="text-2xl font-bold numero">{{ acoes.length }} em aberto</div>
            <div class="text-xs text-muted-foreground">{{ acoes_concluidas }} concluídas e visíveis para os alunos</div>
        </div>
    </section>

    <section class="mb-6" aria-labelledby="cursos">
        <div class="flex items-baseline justify-between gap-3 mb-3">
            <h2 id="cursos" class="text-base font-semibold">Cursos</h2>
            <span class="text-xs text-muted-foreground">lista e modalidade vêm do SIGAA</span>
        </div>
        <div class="painel overflow-hidden">
            <Table>
                <TableHeader><TableRow><TableHead>Curso</TableHead><TableHead>Tipo de oferta</TableHead><TableHead>Turmas</TableHead><TableHead>Carga a distância</TableHead><TableHead>Papéis</TableHead><TableHead class="w-28 text-right"><span class="sr-only">Ações</span></TableHead></TableRow></TableHeader>
                <TableBody>
                    <TableRow v-for="c in cursos" :key="c.curso_codigo">
                        <TableCell class="whitespace-normal"><div class="font-medium">{{ c.curso_nome }}</div><div class="text-xs text-muted-foreground codigo">{{ c.curso_codigo }}</div></TableCell>
                        <TableCell class="whitespace-normal"><Tag :value="tipoOfertaRotulo[c.tipo_oferta]" :severity="c.tipo_oferta === 'ead' ? 'info' : 'secondary'" />
                        <div v-if="!c.configurado" class="text-xs text-muted-foreground mt-1">padrão</div></TableCell>
                        <TableCell class="whitespace-normal"><span class="numero">{{ c.turmas }}</span> <span class="text-muted-foreground text-xs">· {{ c.alunos }} matrículas</span></TableCell>
                        <TableCell class="whitespace-normal"><span class="numero font-semibold" :class="{ 'text-destructive': c.percentual_ead != null && c.carga_ead > c.percentual_ead }">{{ c.carga_ead }}%</span>
                        <span v-if="c.percentual_ead != null" class="text-xs text-muted-foreground"> · limite no PPC {{ c.percentual_ead }}%</span></TableCell>
                        <TableCell class="whitespace-normal"><span class="text-xs text-muted-foreground">{{ c.rotulos.regente }}, {{ c.rotulos.mediador }}</span>
                        <div class="text-xs text-muted-foreground"><Link href="/admin/equipe">{{ c.vinculos }} vinculado(s) no AVA</Link> · {{ c.mensagens_equipe }} mensagens da equipe</div></TableCell>
                        <TableCell class="whitespace-normal text-right"><BotaoLink :href="`/admin/cursos/${c.curso_codigo}`" label="Configurar" size="small" outlined /></TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>
        <p class="mt-2 text-xs text-muted-foreground">Carga a distância somada das turmas deste período no SIGAA. Não substitui a conferência da matriz curricular do PPC.</p>
    </section>

    <div class="grid gap-6 lg:grid-cols-2 items-start">
        <section class="painel p-5" aria-labelledby="acoes">
            <div class="flex items-baseline justify-between gap-3 mb-2">
                <h2 id="acoes" class="text-base font-semibold">Ações de melhoria em aberto</h2>
                <Link href="/admin/avaliacoes" class="inline-flex min-h-6 items-center text-xs font-semibold">Ver avaliações</Link>
            </div>
            <ul v-if="acoes.length" class="divisoria">
                <li v-for="a in acoes" :key="a.id" class="py-3 flex gap-3 items-start">
                    <span class="codigo text-xs pt-0.5 w-9 shrink-0">{{ a.indicador }}</span>
                    <div class="flex-1 min-w-0">
                        <Link :href="`/admin/avaliacoes/${a.ciclo_id}#acoes`" class="font-medium no-underline text-inherit hover:underline">{{ a.acao }}</Link>
                        <div class="text-xs text-muted-foreground">{{ a.responsavel }}<template v-if="a.prazo"> · até {{ data(a.prazo) }}</template></div>
                    </div>
                    <Tag :value="statusAcao[a.status].rotulo" :severity="statusAcao[a.status].severidade" />
                </li>
            </ul>
            <p v-else class="py-6 text-center text-muted-foreground">Nenhuma ação em aberto.</p>
        </section>

        <section class="rounded-xl bg-muted p-5" aria-labelledby="evidencias">
            <h2 id="evidencias" class="font-semibold mb-2">O que este painel comprova na avaliação do INEP</h2>
            <ul class="space-y-2 text-sm">
                <li v-for="e in evidencias" :key="e.indicador" class="flex gap-3"><span class="codigo text-xs pt-0.5 w-9 shrink-0">{{ e.indicador }}</span><span class="text-muted-foreground">{{ e.texto }}</span></li>
            </ul>
        </section>
    </div>
</template>
