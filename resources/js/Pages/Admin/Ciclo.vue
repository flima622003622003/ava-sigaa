<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import Button from '@/Components/ds/Button.vue';
import { DatePicker } from '@/Components/sted/date-picker';
import Dialog from '@/Components/ds/Dialog.vue';
import InputText from '@/Components/ds/InputText.vue';
import Message from '@/Components/ds/Message.vue';
import Select from '@/Components/ds/Select.vue';
import Tag from '@/Components/ds/Tag.vue';
import Textarea from '@/Components/ds/Textarea.vue';
import { data, nota, opcoesEscala, situacaoCiclo, statusAcao } from '@/formato';

const props = defineProps({ ciclo: Object, relatorio: Object, minimo_por_pessoa: Number, blocos: Object, indicadores: Object, acoes: Array });

const publico = { discentes: 'Alunos', equipe: 'Docentes, mediação e tutoria' };
const taxa = computed(() => (props.relatorio.elegiveis ? Math.round((100 * props.relatorio.respostas) / props.relatorio.elegiveis) : 0));
const porBloco = computed(() => Object.keys(props.blocos)
    .map((b) => ({ bloco: b, titulo: props.blocos[b], perguntas: props.relatorio.geral.filter((p) => p.bloco === b) }))
    .filter((g) => g.perguntas.length));

const pessoasPorBloco = computed(() => ['docente', 'tutoria']
    .map((b) => ({ bloco: b, titulo: props.blocos[b], pessoas: props.relatorio.pessoas.filter((p) => p.bloco === b) }))
    .filter((g) => g.pessoas.length));

// Distribuição: verde a partir do favorável, cinza no meio, laranja e vermelho embaixo.
const valores = computed(() => opcoesEscala(props.relatorio.escala).map((o) => o.valor));
const cor = (v) => {
    const { escala, favoravel_a_partir: fav } = props.relatorio;
    if (v >= fav) return v === escala ? 'var(--success)' : 'color-mix(in srgb, var(--success) 55%, var(--card))';
    if (v > escala / 2) return 'var(--input)';
    return v > escala / 4 ? 'var(--warning-strong)' : 'var(--destructive)';
};
const rotuloEscala = computed(() => Object.fromEntries(opcoesEscala(props.relatorio.escala).map((e) => [e.valor, e.rotulo])));
const descricaoDist = (d) => valores.value.map((v) => `${rotuloEscala.value[v]}: ${d[v]}`).join('; ');

const hojeIso = () => new Date().toISOString().slice(0, 10);
const encerrar = () => router.put(`/admin/avaliacoes/${props.ciclo.id}`, { fecha_em: hojeIso() }, { preserveScroll: true });
const imprimir = () => window.print();

// Ações de melhoria
const opcoesIndicador = Object.entries(props.indicadores).map(([valor, nome]) => ({ valor, rotulo: `${valor} · ${nome}` }));
const opcoesStatus = Object.entries(statusAcao).map(([valor, s]) => ({ valor, rotulo: s.rotulo }));
const dialogo = ref(false);
const editando = ref(null);
const vazio = { indicador: '1.17', constatacao: '', acao: '', responsavel: '', prazo: null, status: 'planejada', resultado: '' };
const form = useForm({ ...vazio });
const abrir = (acao = null) => {
    editando.value = acao;
    form.clearErrors();
    form.defaults(acao ? { ...acao, prazo: acao.prazo ?? null, resultado: acao.resultado ?? '' } : { ...vazio });
    form.reset();
    dialogo.value = true;
};
const salvar = () => {
    const f = form.transform((d) => ({ ...d, prazo: d.prazo || null }));
    const opcoes = { preserveScroll: true, onSuccess: () => (dialogo.value = false) };
    editando.value ? f.put(`/admin/acoes/${editando.value.id}`, opcoes) : f.post(`/admin/avaliacoes/${props.ciclo.id}/acoes`, opcoes);
};
const remover = (acao) => router.delete(`/admin/acoes/${acao.id}`, { preserveScroll: true });
</script>

<template>
    <Head :title="ciclo.titulo" />

    <nav class="text-xs text-muted-foreground mb-3 no-print" aria-label="Caminho">
        <Link href="/admin" class="text-muted-foreground">Administração</Link> / <Link href="/admin/avaliacoes" class="text-muted-foreground">Avaliação periódica</Link> / <span class="text-muted-foreground">{{ ciclo.titulo }}</span>
    </nav>

    <header class="flex flex-wrap items-start justify-between gap-4 mb-6">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-semibold tracking-tight">{{ ciclo.titulo }}</h1>
                <Tag :value="situacaoCiclo[ciclo.situacao].rotulo" :severity="situacaoCiclo[ciclo.situacao].severidade" />
            </div>
            <p class="text-muted-foreground">
                {{ publico[ciclo.publico] }} · {{ ciclo.curso_codigo ?? 'todos os cursos' }} · {{ data(ciclo.abre_em) }} a {{ data(ciclo.fecha_em) }}
                · <b class="numero text-muted-foreground">{{ relatorio.respostas }} de {{ relatorio.elegiveis }}</b> responderam ({{ taxa }}%) · escala de 1 a {{ relatorio.escala }} · respostas anônimas
            </p>
        </div>
        <div class="flex gap-2 no-print">
            <Button v-if="ciclo.situacao === 'aberto'" label="Encerrar hoje" size="small" severity="secondary" outlined @click="encerrar" />
            <Button label="Imprimir ou salvar PDF" icon="print" size="small" severity="secondary" outlined @click="imprimir" />
        </div>
    </header>

    <Message v-if="!relatorio.respostas" severity="info" class="mb-6">Ainda não há respostas.</Message>

    <div class="space-y-6">
        <section v-for="g in porBloco" :key="g.bloco" class="painel p-5" :aria-labelledby="`bloco-${g.bloco}`">
            <h2 :id="`bloco-${g.bloco}`" class="font-semibold mb-3">{{ g.titulo }}</h2>
            <ul class="divisoria">
                <li v-for="p in g.perguntas" :key="p.id" class="py-3">
                    <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                        <span class="codigo text-xs w-9 shrink-0">{{ p.indicador }}</span>
                        <span class="flex-1 min-w-[14rem]">{{ p.texto }}</span>
                        <template v-if="p.tipo === 'escala'">
                            <span class="numero font-semibold w-24 text-right">{{ p.media != null ? `${nota(p.media)} de ${relatorio.escala}` : '–' }}</span>
                            <span class="text-xs text-muted-foreground w-28 text-right">{{ p.favoraveis != null ? `${p.favoraveis}% favoráveis` : '' }}</span>
                        </template>
                    </div>
                    <div v-if="p.tipo === 'escala' && p.n" class="ml-12 mt-2 flex h-2 overflow-hidden rounded-full bg-muted" role="img" :aria-label="descricaoDist(p.distribuicao)" :title="descricaoDist(p.distribuicao)">
                        <span v-for="v in valores" :key="v" :style="{ width: `${(100 * p.distribuicao[v]) / p.n}%`, background: cor(v) }" />
                    </div>
                    <ul v-if="p.tipo === 'texto'" class="ml-12 mt-2 space-y-1.5">
                        <li v-for="(t, i) in p.textos" :key="i" class="text-sm text-muted-foreground border-l-2 border-border pl-3">"{{ t }}"</li>
                        <li v-if="!p.textos.length" class="text-sm text-muted-foreground">Sem comentários.</li>
                    </ul>
                </li>
            </ul>
        </section>

        <section v-for="g in pessoasPorBloco" :key="g.bloco" class="painel p-5" :aria-labelledby="`pessoas-${g.bloco}`">
            <h2 :id="`pessoas-${g.bloco}`" class="font-semibold">{{ g.titulo }}, por pessoa</h2>
            <p class="text-xs text-muted-foreground mb-3">{{ g.bloco === 'tutoria' ? 'Indicador 1.14.' : 'Indicadores 1.16 e 1.19.' }} Resultados de uma pessoa só aparecem com {{ minimo_por_pessoa }} respostas ou mais, para preservar o anonimato dos alunos.</p>
            <ul class="divisoria">
                <li v-for="t in g.pessoas" :key="t.nome + t.turma" class="py-3">
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <div><span class="font-medium">{{ t.nome }}</span> <span class="text-xs text-muted-foreground">· {{ t.papel }} · {{ t.turma }}</span></div>
                        <span class="text-xs text-muted-foreground numero">{{ t.n }} {{ t.n === 1 ? 'resposta' : 'respostas' }}</span>
                    </div>
                    <ul v-if="t.visivel" class="mt-2 space-y-1 text-sm">
                        <li v-for="p in t.perguntas" :key="p.id" class="flex gap-3"><span class="flex-1 text-muted-foreground">{{ p.texto }}</span><span class="numero font-semibold">{{ p.media != null ? nota(p.media) : '–' }}</span></li>
                    </ul>
                    <p v-else class="text-xs text-muted-foreground mt-1">Resultado oculto: menos de {{ minimo_por_pessoa }} respostas.</p>
                </li>
            </ul>
        </section>

        <section id="acoes" class="painel p-5" aria-labelledby="acoes-titulo">
            <div class="flex flex-wrap items-start justify-between gap-3 mb-3">
                <div>
                    <h2 id="acoes-titulo" class="font-semibold">Ações de melhoria</h2>
                    <p class="text-xs text-muted-foreground">O que vai mudar por causa deste resultado. As concluídas aparecem para os alunos no Início.</p>
                </div>
                <Button label="Registrar ação" icon="plus" size="small" class="no-print" @click="abrir()" />
            </div>
            <ul v-if="acoes.length" class="divisoria">
                <li v-for="a in acoes" :key="a.id" class="py-3 grid gap-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="codigo text-xs">{{ a.indicador }}</span>
                        <span class="font-medium flex-1 min-w-[12rem]">{{ a.acao }}</span>
                        <Tag :value="statusAcao[a.status].rotulo" :severity="statusAcao[a.status].severidade" />
                        <Button label="Editar" size="small" text class="no-print" @click="abrir(a)" />
                        <Button icon="trash" size="small" text severity="danger" class="no-print" :aria-label="`Remover ação ${a.acao}`" @click="remover(a)" />
                    </div>
                    <p class="text-sm text-muted-foreground"><span class="text-muted-foreground">Constatação:</span> {{ a.constatacao }}</p>
                    <p v-if="a.resultado" class="text-sm text-muted-foreground"><span class="text-muted-foreground">Resultado:</span> {{ a.resultado }}</p>
                    <p class="text-xs text-muted-foreground">{{ a.responsavel }}<template v-if="a.prazo"> · prazo {{ data(a.prazo) }}</template> · registrada por {{ a.criado_por }}</p>
                </li>
            </ul>
            <p v-else class="py-4 text-muted-foreground">Nenhuma ação registrada para esta avaliação.</p>
        </section>
    </div>

    <Dialog v-model:visible="dialogo" :header="editando ? 'Editar ação de melhoria' : 'Registrar ação de melhoria'" class="w-[min(34rem,calc(100vw-2rem))]">
        <form class="space-y-4" @submit.prevent="salvar">
            <div class="space-y-1">
                <label for="indicador" class="font-medium">Indicador</label>
                <Select input-id="indicador" v-model="form.indicador" :options="opcoesIndicador" option-label="rotulo" option-value="valor" fluid />
            </div>
            <div class="space-y-1">
                <label for="constatacao" class="font-medium">O que a avaliação mostrou</label>
                <Textarea id="constatacao" v-model="form.constatacao" rows="2" fluid :invalid="!!form.errors.constatacao" />
                <Message v-if="form.errors.constatacao" severity="error" size="small" variant="simple">{{ form.errors.constatacao }}</Message>
            </div>
            <div class="space-y-1">
                <label for="acao" class="font-medium">O que será feito</label>
                <Textarea id="acao" v-model="form.acao" rows="2" fluid :invalid="!!form.errors.acao" />
                <Message v-if="form.errors.acao" severity="error" size="small" variant="simple">{{ form.errors.acao }}</Message>
            </div>
            <div class="grid gap-4 sm:grid-cols-3">
                <div class="space-y-1 sm:col-span-1">
                    <label for="responsavel" class="font-medium">Responsável</label>
                    <InputText id="responsavel" v-model="form.responsavel" fluid :invalid="!!form.errors.responsavel" />
                </div>
                <div class="space-y-1">
                    <label id="prazo-acao-rotulo" for="prazo-acao" class="font-medium">Prazo</label>
                    <DatePicker id="prazo-acao" aria-labelledby="prazo-acao-rotulo" :model-value="form.prazo ?? undefined" @update:model-value="(d) => (form.prazo = d ?? null)" />
                </div>
                <div class="space-y-1">
                    <label for="status" class="font-medium">Situação</label>
                    <Select input-id="status" v-model="form.status" :options="opcoesStatus" option-label="rotulo" option-value="valor" fluid />
                </div>
            </div>
            <Message v-if="form.errors.responsavel" severity="error" size="small" variant="simple">Informe o responsável.</Message>
            <div v-if="form.status === 'concluida'" class="space-y-1">
                <label for="resultado" class="font-medium">Resultado</label>
                <Textarea id="resultado" v-model="form.resultado" rows="2" fluid :invalid="!!form.errors.resultado" />
                <Message v-if="form.errors.resultado" severity="error" size="small" variant="simple">{{ form.errors.resultado }}</Message>
            </div>
            <div class="flex justify-end gap-2">
                <Button label="Cancelar" text severity="secondary" @click="dialogo = false" />
                <Button type="submit" label="Salvar" :loading="form.processing" />
            </div>
        </form>
    </Dialog>
</template>
