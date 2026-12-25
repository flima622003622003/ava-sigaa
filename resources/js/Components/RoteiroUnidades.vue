<script setup>
import { computed, ref, useId, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import Icone from '@/Components/ds/Icone.vue';
import { data, plural, situacaoTag, statusTopicoTag, tipoIcone, tipoRotulo } from '@/formato';

// Roteiro da disciplina: todas as unidades, cada uma abre e fecha aqui mesmo. É a única lista de aulas e atividades
// do aluno; a unidade da aula atual começa aberta.
const props = defineProps({
    turmaId: String,
    unidades: Array,
    topicoId: String,
    itemId: String,
    equipe: Boolean,
    feitos: { type: Array, default: () => [] },
    contaFrequencia: { type: Array, default: () => [] },
});

const id = useId();
const abertas = ref(new Set([props.topicoId]));
watch(() => props.topicoId, (t) => abertas.value.add(t));
const alternar = (t) => (abertas.value.has(t) ? abertas.value.delete(t) : abertas.value.add(t));

const entregas = computed(() => props.unidades.reduce((s, u) => ({ ok: s.ok + u.entregues, total: s.total + u.total }), { ok: 0, total: 0 }));
const iconeUnidade = {
    concluida: ['check-circle', 'text-success'],
    em_andamento: ['circle', 'text-warning-strong'],
    pendencias: ['exclamation-circle', 'text-destructive'],
    nao_aberta: ['lock', 'text-muted-foreground'],
};
const resumoUnidade = (u) => {
    if (u.status === 'nao_aberta') return `Abre em ${data(u.inicio)}`;
    if (props.equipe) return `${data(u.inicio)} a ${data(u.fim)}`;
    if (u.bloqueio) return 'Bloqueada';
    return `${statusTopicoTag[u.status].rotulo}${u.total ? ` · ${u.entregues} de ${plural(u.total, 'entrega', 'entregas')}` : ''}`;
};

// Situação de cada item, em texto e em ícone (nunca só pela cor).
const feito = (i) => !props.equipe && (i.tipo === 'atividade' ? i.atividade.concluida : props.feitos.includes(i.id));
const travado = (i) => i.tipo === 'atividade' && (i.atividade.situacao === 'nao_aberta' || (!props.equipe && i.atividade.bloqueio));
const aberto = (i) => !props.equipe && i.tipo === 'atividade' && ['pendente', 'atrasada'].includes(i.atividade.situacao);
const iconeItem = (i) => {
    if (feito(i)) return ['check-circle', 'text-success'];
    if (travado(i)) return ['lock', 'text-muted-foreground'];
    if (aberto(i)) return i.atividade.situacao === 'atrasada' ? ['exclamation-circle', 'text-destructive'] : ['circle', 'text-warning-strong'];
    return [tipoIcone[i.tipo === 'atividade' ? i.atividade.tipo : i.tipo], 'text-muted-foreground'];
};
const detalhe = (i) => {
    if (i.tipo !== 'atividade') {
        const partes = [tipoRotulo[i.tipo], i.duracao ?? i.formato];
        if (!props.equipe && props.contaFrequencia.includes(i.id)) partes.push(feito(i) ? 'feito' : 'falta marcar como feito');
        return partes.filter(Boolean).join(' · ');
    }
    const a = i.atividade;
    const tipo = tipoRotulo[a.tipo] ?? 'Atividade';
    if (a.situacao === 'nao_aberta') return `${tipo} · abre em ${data(a.abre ?? a.prazo)}`;
    if (props.equipe) return `${tipo} · ${data(a.prazo)}`;
    if (a.bloqueio) return `${tipo} · bloqueada`;
    if (a.concluida) return `${tipo} · ${a.entrega ? `enviado ${data(a.entrega)}` : 'concluída'}`;
    const s = situacaoTag[a.situacao].rotulo.toLowerCase();
    return aberto(i) ? `${tipo} · ${s}, até ${data(a.prazo)}` : `${tipo} · ${s}`;
};
</script>

<template>
    <section class="painel p-2.5" aria-labelledby="roteiro">
        <div class="flex items-baseline justify-between gap-2 px-1.5 pt-1">
            <h2 id="roteiro" class="text-sm font-semibold">Aulas e atividades</h2>
            <span v-if="!equipe && entregas.total" class="numero text-xs text-muted-foreground">{{ entregas.ok }} de {{ plural(entregas.total, 'entrega', 'entregas') }}</span>
        </div>
        <div v-if="!equipe && entregas.total" class="barra mx-1.5 my-2.5" role="img" :aria-label="`${entregas.ok} de ${entregas.total} atividades concluídas na disciplina`"><i :style="{ width: `${Math.round((100 * entregas.ok) / entregas.total)}%` }" /></div>
        <ul class="divisoria">
            <li v-for="u in unidades" :key="u.id" class="py-1">
                <h3>
                    <button type="button" class="unidade" :aria-expanded="abertas.has(u.id)" :aria-controls="`${id}-${u.id}`" @click="alternar(u.id)">
                        <Icone v-if="!equipe" :nome="u.bloqueio ? 'lock' : iconeUnidade[u.status][0]" :class="u.bloqueio ? 'text-muted-foreground' : iconeUnidade[u.status][1]" class="mt-0.5" />
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm font-semibold leading-snug">{{ u.titulo }}</span>
                            <span class="block text-xs font-normal text-muted-foreground">{{ resumoUnidade(u) }}</span>
                        </span>
                        <Icone :nome="abertas.has(u.id) ? 'chevron-down' : 'chevron-right'" class="mt-0.5 text-muted-foreground" />
                    </button>
                </h3>
                <div v-show="abertas.has(u.id)" :id="`${id}-${u.id}`" class="pb-1.5">
                    <p v-if="!equipe && u.bloqueio" class="px-2 pb-1 text-xs text-muted-foreground">{{ u.bloqueio }}.</p>
                    <p v-else-if="!u.itens.length" class="px-2 pb-1 text-xs text-muted-foreground">Nenhum conteúdo cadastrado ainda.</p>
                    <ol v-else class="space-y-0.5">
                        <li v-for="i in u.itens" :key="i.id">
                            <Link :href="`/disciplinas/${turmaId}/aulas/${u.id}?item=${i.id}`" class="passo" :class="{ atual: i.id === itemId && u.id === topicoId }" :aria-current="i.id === itemId && u.id === topicoId ? 'page' : undefined">
                                <Icone :nome="iconeItem(i)[0]" :class="iconeItem(i)[1]" class="mt-0.5" />
                                <span class="min-w-0">
                                    <span class="block text-sm font-medium leading-snug">{{ i.titulo }}</span>
                                    <span class="block text-xs text-muted-foreground">{{ detalhe(i) }}</span>
                                </span>
                            </Link>
                        </li>
                    </ol>
                </div>
            </li>
        </ul>
    </section>
</template>

<style scoped>
.unidade {
    display: flex;
    width: 100%;
    gap: 0.6rem;
    padding: 0.55rem 0.5rem;
    border-radius: var(--radius-md);
    text-align: left;
    cursor: pointer;
}
.unidade:hover,
.passo:hover {
    background: var(--muted);
}
.passo {
    display: flex;
    gap: 0.6rem;
    margin-left: 0.75rem;
    padding: 0.5rem;
    border-radius: var(--radius-md);
    color: inherit;
    text-decoration: none;
}
.passo.atual {
    background: var(--accent);
    color: var(--accent-foreground);
}
</style>
