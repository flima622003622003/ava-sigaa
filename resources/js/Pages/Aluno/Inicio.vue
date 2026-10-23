<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import Avatar from 'primevue/avatar';
import InputText from 'primevue/inputtext';
import Tag from 'primevue/tag';
import PrazoItem from '@/Components/PrazoItem.vue';
import { data, iniciais, papelCor, relativo } from '@/formato';

// Início do aluno, como na proposta V3: o que vence esta semana, como estou em cada disciplina e se há risco.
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
const periodo = computed(() => usePage().props.menu_turmas?.[0]?.periodo);
const hoje = new Date().toLocaleDateString('pt-BR', { weekday: 'long', day: 'numeric', month: 'long' }).replace('-feira', '');

// Primeiro as disciplinas que pedem atenção (risco, avisos novos); as outras abrem em "+ N disciplinas".
const ordem = { risco: 0, atencao: 1, em_dia: 2 };
const ordenadas = computed(() => [...props.disciplinas].sort((a, b) => ordem[a.nivel] - ordem[b.nivel] || (b.avisos_novos ?? 0) - (a.avisos_novos ?? 0)));
const todas = ref(false);
const visiveis = computed(() => (todas.value ? ordenadas.value : ordenadas.value.slice(0, 2)));
const freq = (r) => (r.frequencia_ead !== null ? r.frequencia_ead : r.frequencia);
const etiqueta = (d) => {
    if (d.nivel === 'risco') return { valor: 'Risco', cor: 'danger' };
    if (d.nivel === 'atencao') return { valor: d.resumo.faltas_restantes <= 2 || d.resumo.frequencia_ead !== null ? 'Atenção à frequência' : 'Atenção', cor: 'warn' };
    if (d.avisos_novos) return { valor: `${d.avisos_novos} ${d.avisos_novos === 1 ? 'aviso novo' : 'avisos novos'}`, cor: 'danger' };
    return null;
};

const busca = ref('');
const buscar = () => busca.value.trim().length >= 2 && router.get('/busca', { q: busca.value.trim() });
</script>

<template>
    <Head title="Início" />

    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <div>
            <h1 class="text-xl font-semibold">Olá, {{ usuario.nome.split(' ')[0] }}</h1>
            <p class="text-sm texto-3 first-letter:uppercase">{{ hoje }}<template v-if="periodo"> · semestre {{ periodo }}</template></p>
        </div>
        <form role="search" class="relative w-full sm:w-80" @submit.prevent="buscar">
            <label for="busca" class="sr-only">Buscar aula, material ou atividade</label>
            <i class="pi pi-search absolute left-3 top-1/2 -translate-y-1/2 text-xs texto-3" aria-hidden="true" />
            <InputText id="busca" v-model="busca" type="search" placeholder="Buscar aula, material ou atividade" size="small" fluid class="!pl-8" />
        </form>
    </div>

    <div v-if="alertas.length" class="space-y-2 mb-4">
        <p v-for="a in alertas" :key="a.turma_id" class="alerta-risco text-sm" role="note">
            <i class="pi pi-exclamation-triangle" aria-hidden="true" />
            <span><b>Frequência em {{ a.codigo }} está em {{ a.frequencia }}%.</b>
                {{ a.faltas_restantes === 0 ? 'Você atingiu o limite de faltas.' : `Você pode ter mais ${a.faltas_restantes} ${a.faltas_restantes === 1 ? 'falta' : 'faltas'} antes do limite de ${a.minimo}%.` }}
                <Link :href="`/disciplinas/${a.turma_id}?aba=notas`" class="text-[var(--ava-marca-texto)] underline">Ver frequência</Link>
            </span>
        </p>
    </div>

    <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_20rem] items-start">
        <div class="space-y-4 min-w-0">
            <section class="painel p-4" aria-labelledby="semana">
                <div class="flex items-baseline justify-between gap-3 mb-1">
                    <h2 id="semana" class="text-sm font-semibold">Para esta semana</h2>
                    <span class="text-xs texto-3">{{ prazos.length }} {{ prazos.length === 1 ? 'item' : 'itens' }} · todas as disciplinas</span>
                </div>
                <div v-if="prazos.length" class="divisoria">
                    <PrazoItem v-for="p in prazos" :key="p.id" :atividade="p" />
                </div>
                <p v-else class="py-6 text-center texto-3">Nenhum prazo nos próximos 7 dias.</p>
            </section>

            <section class="painel p-4 space-y-3" aria-labelledby="disciplinas">
                <h2 id="disciplinas" class="text-sm font-semibold">Minhas disciplinas</h2>
                <div class="grid gap-3 sm:grid-cols-2">
                    <Link v-for="d in visiveis" :key="d.id" :href="`/disciplinas/${d.id}`" class="cartao-disciplina">
                        <span class="flex items-center justify-between gap-2">
                            <span class="codigo text-xs">{{ d.codigo }}</span>
                            <Tag v-if="etiqueta(d)" :value="etiqueta(d).valor" :severity="etiqueta(d).cor" />
                        </span>
                        <b class="leading-snug">{{ d.nome }}</b>
                        <span class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs texto-3">
                            <template v-for="(p, n) in d.docentes.filter((x) => ['regente', 'mediador'].includes(x.papel))" :key="p.login">
                                <span v-if="n" aria-hidden="true">·</span>
                                <span class="inline-flex items-center gap-1.5"><Avatar :label="iniciais(p.nome)" shape="circle" class="!size-6 !text-[0.6rem] !text-white" :class="papelCor[p.papel] ?? '!bg-[var(--ava-marca-forte)]'" aria-hidden="true" />{{ p.papel === 'regente' ? 'Prof.' : '' }} {{ p.nome }}</span>
                            </template>
                        </span>
                        <span class="flex justify-between text-xs"><span>Atividades entregues</span><b class="numero">{{ d.resumo.entregues }} de {{ d.resumo.total }}</b></span>
                        <span class="barra"><i :style="{ width: `${d.resumo.total ? Math.round(100 * d.resumo.entregues / d.resumo.total) : 0}%` }" /></span>
                        <span class="flex justify-between text-xs"><span>{{ d.resumo.frequencia_ead !== null ? 'Frequência pelas atividades' : 'Frequência' }}</span><b class="numero">{{ String(freq(d.resumo)).replace('.', ',') }}%</b></span>
                    </Link>
                </div>
                <button v-if="disciplinas.length > 2" type="button" class="text-xs texto-3 hover:text-[var(--ava-marca-texto)]" :aria-expanded="todas" @click="todas = !todas">
                    {{ todas ? 'Mostrar menos' : `+ ${disciplinas.length - 2} ${disciplinas.length - 2 === 1 ? 'disciplina' : 'disciplinas'}` }}
                </button>
            </section>
        </div>

        <aside class="space-y-4">
            <section class="painel p-4" aria-labelledby="avisos">
                <div class="flex items-baseline justify-between mb-1"><h2 id="avisos" class="text-sm font-semibold">Avisos recentes</h2><Link href="/avisos" class="inline-flex min-h-6 items-center text-xs">Todos</Link></div>
                <ul class="divisoria text-sm">
                    <li v-for="a in avisos" :key="a.id" class="py-2">
                        <Link :href="`/disciplinas/${a.turma_id}`" class="font-semibold no-underline text-inherit hover:underline">{{ a.titulo }}</Link>
                        <div class="text-xs texto-3">{{ a.turma_codigo }} · {{ a.autor }} · {{ relativo(a.publicado_em) }}</div>
                    </li>
                    <li v-if="!avisos.length" class="py-3 text-xs texto-3">Nenhum aviso recente.</li>
                </ul>
            </section>

            <section v-if="apoio.length" class="painel p-4" aria-labelledby="apoio">
                <h2 id="apoio" class="text-sm font-semibold mb-1">Apoio ao estudante</h2>
                <ul class="divisoria text-sm">
                    <li v-for="a in apoio.slice(0, 3)" :key="a.id">
                        <a :href="a.url" target="_blank" rel="noopener" class="flex items-center gap-3 py-2 no-underline text-inherit hover:text-[var(--ava-marca-texto)]">
                            <i :class="a.icone" class="texto-3" aria-hidden="true" />
                            <span class="flex-1">{{ a.rotulo }}</span>
                            <i class="pi pi-external-link text-xs texto-3" aria-hidden="true" /><span class="sr-only">(abre em nova aba)</span>
                        </a>
                    </li>
                </ul>
                <Link v-if="apoio.length > 3" href="/apoio" class="inline-flex min-h-6 items-center text-xs">Ver todos ({{ apoio.length }})</Link>
            </section>

            <section v-if="avaliacao || melhorias.length" class="rounded-[0.625rem] bg-[var(--ava-suave)] p-4 space-y-2" aria-labelledby="avaliar">
                <h2 id="avaliar" class="text-sm font-semibold flex items-center gap-2"><i class="pi pi-star texto-2" aria-hidden="true" />{{ avaliacao ? 'Como está sendo usar o AVA?' : 'O que mudou com a sua avaliação' }}</h2>
                <template v-if="avaliacao">
                    <p class="text-xs texto-3">Avaliação do semestre · 3 minutos · anônima · até {{ data(avaliacao.fecha_em) }}</p>
                    <Link :href="`/avaliacoes/${avaliacao.id}`" class="botao-claro">Responder</Link>
                </template>
                <template v-if="melhorias.length">
                    <p class="text-xs font-medium texto-2 pt-1">{{ avaliacao ? 'Já mudou por causa das avaliações anteriores:' : '' }}</p>
                    <ul class="text-xs texto-2 list-disc pl-4 space-y-1">
                        <li v-for="m in melhorias" :key="m">{{ m }}</li>
                    </ul>
                </template>
            </section>
        </aside>
    </div>
</template>

<style scoped>
/* Card de disciplina da proposta: fundo do app dentro do cartão branco. */
.cartao-disciplina {
    display: grid;
    gap: 0.6rem;
    align-content: start;
    padding: 0.875rem;
    border: 1px solid var(--ava-borda);
    border-radius: 0.625rem;
    background: var(--ava-fundo);
    color: inherit;
    text-decoration: none;
}
.cartao-disciplina:hover {
    border-color: var(--ava-borda-2);
    background: var(--ava-suave);
}
.botao-claro {
    display: inline-flex;
    align-items: center;
    min-height: 2rem;
    padding: 0.35rem 0.75rem;
    border: 1px solid var(--ava-borda-2);
    border-radius: 0.5rem;
    background: var(--ava-painel);
    color: var(--ava-texto);
    font-size: 0.8rem;
    font-weight: 600;
    text-decoration: none;
}
</style>
