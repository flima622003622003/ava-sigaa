<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import BotaoLink from '@/Components/BotaoLink.vue';
import { data, hora, relativo, tipoIcone, tipoRotulo } from '@/formato';

// Correções (menu da equipe na proposta V3): tarefas e questionários enviados e ainda sem nota no SIGAA,
// em todas as turmas, a entrega mais antiga primeiro. A correção é feita no SIGAA.
const props = defineProps({ correcoes: Array });

const total = computed(() => props.correcoes.reduce((s, c) => s + c.alunos.length, 0));
const dias = (iso) => Math.max(0, Math.floor((Date.now() - new Date(iso)) / 864e5));
</script>

<template>
    <Head title="Correções" />

    <header class="mb-5 space-y-1">
        <h1 class="text-xl font-semibold">Correções</h1>
        <p class="text-sm texto-3">{{ total ? `${total} ${total === 1 ? 'entrega espera' : 'entregas esperam'} nota no SIGAA, nas suas turmas.` : 'Nenhuma entrega esperando nota.' }} A correção e a nota são lançadas na Turma Virtual do SIGAA.</p>
    </header>

    <div class="space-y-4">
        <section v-for="c in correcoes" :key="c.turma.id + c.atividade.id" class="painel p-4 space-y-3" :aria-labelledby="`c-${c.turma.id}-${c.atividade.id}`">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0 space-y-0.5">
                    <p class="text-xs texto-3"><span class="codigo">{{ c.turma.codigo }}</span> · Turma {{ c.turma.turma }} · {{ c.turma.nome }}</p>
                    <h2 :id="`c-${c.turma.id}-${c.atividade.id}`" class="font-semibold flex items-center gap-2"><i :class="tipoIcone[c.atividade.tipo]" class="texto-3 text-sm" aria-hidden="true" />{{ c.atividade.titulo }}</h2>
                    <p class="text-xs texto-3">{{ tipoRotulo[c.atividade.tipo] }} · prazo {{ data(c.atividade.prazo) }}<template v-if="c.atividade.avaliacao"> · {{ c.atividade.avaliacao }}</template></p>
                </div>
                <div class="text-right">
                    <p class="estatistica"><b>{{ c.alunos.length }} {{ c.alunos.length === 1 ? 'entrega' : 'entregas' }}</b><small :class="{ '!text-[var(--ava-perigo)]': dias(c.mais_antiga) >= 5 }">a mais antiga {{ dias(c.mais_antiga) === 0 ? 'de hoje' : `há ${dias(c.mais_antiga)} ${dias(c.mais_antiga) === 1 ? 'dia' : 'dias'}` }}</small></p>
                </div>
            </div>
            <ul class="divisoria text-sm">
                <li v-for="a in c.alunos.slice(0, 6)" :key="a.matricula" class="flex flex-wrap items-center gap-x-3 py-1.5">
                    <span class="flex-1 min-w-[10rem] font-medium">{{ a.nome }}</span>
                    <span class="text-xs texto-3 numero">enviou {{ data(a.enviado_em) }}, {{ hora(a.enviado_em) }} · {{ relativo(a.enviado_em) }}</span>
                </li>
                <li v-if="c.alunos.length > 6" class="py-1.5 text-xs texto-3">e mais {{ c.alunos.length - 6 }}</li>
            </ul>
            <div class="flex flex-wrap gap-2">
                <BotaoLink :href="`/turmas/${c.turma.id}/atividades/${c.atividade.id}`" label="Ver envios" icon="pi pi-list" size="small" outlined />
            </div>
        </section>
        <p v-if="!correcoes.length" class="painel p-6 text-center texto-3"><i class="pi pi-check-circle text-[var(--ava-sucesso)] mr-1" aria-hidden="true" />Tudo corrigido. <Link href="/">Voltar ao Início</Link></p>
    </div>
</template>
