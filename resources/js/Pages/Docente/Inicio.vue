<script setup>
import { computed } from 'vue';
import Icone from '@/Components/ds/Icone.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import Tag from '@/Components/ds/Tag.vue';
import { data } from '@/formato';

// Início da equipe (mapa da proposta V3): minhas turmas, correções pendentes e dúvidas sem resposta.
const props = defineProps({ turmas: Array, avaliacao: Object });

const usuario = computed(() => usePage().props.usuario);
const pend = computed(() => usePage().props.menu_pendencias ?? { correcoes: 0, duvidas: 0 });
const atencao = computed(() => props.turmas.reduce((s, t) => s + t.precisam_atencao, 0));
const hoje = new Date().toLocaleDateString('pt-BR', { weekday: 'long', day: 'numeric', month: 'long' }).replace('-feira', '');
</script>

<template>
    <Head title="Início" />

    <header class="mb-4">
        <h1 class="text-2xl font-semibold tracking-tight">Olá, {{ usuario.nome.split(' ')[0] }}</h1>
        <p class="text-sm text-muted-foreground first-letter:uppercase">{{ hoje }} · aulas, materiais e atividades continuam sendo cadastrados na Turma Virtual do SIGAA</p>
    </header>

    <div class="grid gap-3 sm:grid-cols-3 mb-4">
        <div class="cartao-numero">
            <span class="text-xs text-muted-foreground">Precisam de atenção</span>
            <span class="estatistica"><b :class="{ 'text-destructive': atencao }">{{ atencao }} {{ atencao === 1 ? 'aluno' : 'alunos' }}</b><small>em todas as suas turmas</small></span>
        </div>
        <Link href="/correcoes" class="cartao-numero">
            <span class="text-xs text-muted-foreground">Para corrigir</span>
            <span class="estatistica"><b>{{ pend.correcoes }} {{ pend.correcoes === 1 ? 'entrega' : 'entregas' }}</b><small>enviadas e sem nota no SIGAA</small></span>
        </Link>
        <Link href="/duvidas" class="cartao-numero">
            <span class="text-xs text-muted-foreground">Dúvidas sem resposta</span>
            <span class="estatistica"><b>{{ pend.duvidas }}</b><small>na fila do professor e da mediação</small></span>
        </Link>
    </div>

    <section v-if="avaliacao" class="rounded-[0.625rem] bg-muted p-4 mb-4 flex flex-wrap items-center gap-3" aria-labelledby="avaliacao-equipe">
        <Icone nome="star" class="text-muted-foreground" />
        <div class="flex-1 min-w-[14rem]">
            <h2 id="avaliacao-equipe" class="text-sm font-semibold">{{ avaliacao.titulo }}</h2>
            <p class="text-xs text-muted-foreground">Anônima · cerca de 3 minutos · aberta até {{ data(avaliacao.fecha_em) }}. Avalia o AVA, a interação da equipe e a formação de que você precisa.</p>
        </div>
        <Link :href="`/avaliacoes/${avaliacao.id}`" class="botao-claro">Responder</Link>
    </section>

    <section class="painel p-4 space-y-3" aria-labelledby="minhas-turmas">
        <h2 id="minhas-turmas" class="text-sm font-semibold">Minhas turmas</h2>
        <div class="grid gap-3 sm:grid-cols-2">
            <Link v-for="t in turmas" :key="t.id" :href="`/turmas/${t.id}`" class="cartao-turma">
                <span class="flex items-center justify-between gap-2">
                    <span class="codigo text-xs">{{ t.codigo }} · T{{ t.turma }}</span>
                    <Tag :value="t.polo ? `${t.papel_rotulo} · ${t.polo}` : t.papel_rotulo" severity="secondary" />
                </span>
                <b class="leading-snug">{{ t.nome }}</b>
                <span class="text-xs text-muted-foreground">{{ t.curso }} · {{ t.alunos }} {{ t.alunos === 1 ? 'aluno' : 'alunos' }}</span>
                <span class="grid grid-cols-3 gap-2 text-xs">
                    <span><b class="block text-base numero" :class="{ 'text-destructive': t.precisam_atencao }">{{ t.precisam_atencao }}</b><span class="text-muted-foreground">precisam de atenção</span></span>
                    <span><b class="block text-base numero">{{ t.correcoes }}</b><span class="text-muted-foreground">para corrigir</span></span>
                    <span><b class="block text-base numero" :class="{ 'text-foreground': t.duvidas }">{{ t.duvidas }}</b><span class="text-muted-foreground">dúvidas sem resposta</span></span>
                </span>
            </Link>
        </div>
    </section>
</template>

<style scoped>
.cartao-numero {
    display: grid;
    gap: 0.35rem;
    align-content: start;
    padding: 0.875rem;
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    background: var(--card);
    color: inherit;
    text-decoration: none;
}
a.cartao-numero:hover,
.cartao-turma:hover {
    border-color: var(--input);
}
.cartao-turma {
    display: grid;
    gap: 0.5rem;
    padding: 0.875rem;
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    background: var(--background);
    color: inherit;
    text-decoration: none;
}
.botao-claro {
    display: inline-flex;
    align-items: center;
    min-height: 2rem;
    padding: 0.35rem 0.75rem;
    border: 1px solid var(--input);
    border-radius: var(--radius-md);
    background: var(--card);
    color: var(--foreground);
    font-size: 0.8rem;
    font-weight: 600;
    text-decoration: none;
}
</style>
