<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Column from 'primevue/column';
import DataTable from 'primevue/datatable';
import Dialog from 'primevue/dialog';
import InputNumber from 'primevue/inputnumber';
import Message from 'primevue/message';
import Select from 'primevue/select';
import Tab from 'primevue/tab';
import TabList from 'primevue/tablist';
import TabPanel from 'primevue/tabpanel';
import TabPanels from 'primevue/tabpanels';
import Tabs from 'primevue/tabs';
import Tag from 'primevue/tag';
import Textarea from 'primevue/textarea';
import Pessoa from '@/Components/Pessoa.vue';
import { nivelTag, nota, papelRotulo, relativo } from '@/formato';

const props = defineProps({
    turma: Object,
    papel: String,
    alunos: Array,
    duvidas: Array,
    avaliacoes: Array,
    topicos: Array,
    atividades: Array,
});

const aba = ref('acompanhamento');
const atencao = computed(() => props.alunos.filter((a) => a.nivel !== 'em_dia').length);
const mediadores = computed(() => props.turma.docentes.filter((d) => d.papel === 'mediador').map((d) => d.nome).join(', '));
const atual = computed(() => props.topicos.find((t) => new Date(t.inicio) <= new Date() && new Date(t.fim + 'T23:59') >= new Date()));

// Lançamento de notas (só o professor regente grava no SIGAA).
// Abre na primeira avaliação que ainda tem notas por lançar.
const avaliacaoId = ref(props.avaliacoes.find((a) => Object.keys(a.notas).length < props.alunos.length)?.id ?? props.avaliacoes[0]?.id);
const avaliacao = computed(() => props.avaliacoes.find((a) => a.id === avaliacaoId.value));
const linhasNotas = computed(() => props.alunos.map((a) => ({ ...a, lancada: avaliacao.value?.notas[a.matricula] ?? null })).sort((x, y) => x.nome.localeCompare(y.nome)));
const lancadas = computed(() => linhasNotas.value.filter((l) => l.lancada).length);

const dialogo = ref(false);
const alunoNota = ref(null);
const form = useForm({ avaliacao_id: null, matricula: null, nota: null, comentario: '' });
const abrirNota = (aluno) => {
    alunoNota.value = aluno;
    form.clearErrors();
    form.avaliacao_id = avaliacaoId.value;
    form.matricula = aluno.matricula;
    form.nota = aluno.lancada?.nota ?? null;
    form.comentario = aluno.lancada?.comentario ?? '';
    dialogo.value = true;
};
const salvarNota = () => form.post(`/turmas/${props.turma.id}/notas`, { preserveScroll: true, onSuccess: () => (dialogo.value = false) });
</script>

<template>
    <Head :title="`${turma.codigo} · Turma ${turma.turma}`" />

    <nav class="text-xs texto-3 mb-3" aria-label="Caminho"><Link href="/" class="texto-3">Início</Link> / <span class="texto-2">{{ turma.codigo }} · Turma {{ turma.turma }}</span></nav>

    <header class="flex flex-wrap items-start justify-between gap-4 mb-5">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">{{ turma.nome }}</h1>
            <p class="text-sm texto-3">
                <span class="codigo">{{ turma.codigo }} · Turma {{ turma.turma }}</span> · {{ alunos.length }} alunos
                <template v-if="mediadores"> · mediação: {{ mediadores }}</template>
                <template v-if="atual"> · {{ atual.titulo.split(':')[0] }} em andamento</template>
                · você é {{ papelRotulo[papel].toLowerCase() }}
            </p>
        </div>
        <a :href="turma.url_sigaa" target="_blank" rel="noopener"><Button label="Editar conteúdo no SIGAA" icon="pi pi-external-link" icon-pos="right" size="small" severity="secondary" outlined /></a>
    </header>

    <section class="grid gap-4 sm:grid-cols-3 mb-6" aria-label="Resumo da turma">
        <button type="button" class="painel p-4 text-left cursor-pointer hover:border-[var(--ava-marca)]" @click="aba = 'acompanhamento'">
            <div class="text-xs texto-3">Precisam de atenção</div>
            <div class="text-2xl font-bold numero" :class="{ 'text-[var(--p-red-600)]': atencao }">{{ atencao }} {{ atencao === 1 ? 'aluno' : 'alunos' }}</div>
            <div class="text-xs texto-3">frequência baixa, entregas atrasadas ou média abaixo de {{ nota(turma.media_aprovacao) }}</div>
        </button>
        <button type="button" class="painel p-4 text-left cursor-pointer hover:border-[var(--ava-marca)]" @click="aba = 'notas'">
            <div class="text-xs texto-3">Notas lançadas · {{ avaliacao?.nome }}</div>
            <div class="text-2xl font-bold numero">{{ lancadas }} de {{ alunos.length }}</div>
            <div class="text-xs texto-3">{{ avaliacao?.composicao }}</div>
        </button>
        <button type="button" class="painel p-4 text-left cursor-pointer hover:border-[var(--ava-marca)]" @click="aba = 'duvidas'">
            <div class="text-xs texto-3">Dúvidas sem resposta</div>
            <div class="text-2xl font-bold numero" :class="{ 'text-[var(--p-orange-600)]': duvidas.length }">{{ duvidas.length }}</div>
            <div class="text-xs texto-3">{{ duvidas.length ? `a mais antiga ${relativo(duvidas[0].publicado_em)}` : 'tudo respondido' }}</div>
        </button>
    </section>

    <Tabs v-model:value="aba" scrollable>
        <TabList>
            <Tab value="acompanhamento">Acompanhamento</Tab>
            <Tab value="notas">Lançar notas</Tab>
            <Tab value="duvidas">Dúvidas <Tag v-if="duvidas.length" :value="duvidas.length" severity="warn" class="ml-1" /></Tab>
        </TabList>
        <TabPanels class="!px-0 !bg-transparent">
            <TabPanel value="acompanhamento">
                <div class="painel overflow-hidden">
                    <DataTable :value="alunos" data-key="matricula" size="small" striped-rows sort-mode="single" scrollable>
                        <Column field="nome" header="Aluno" sortable>
                            <template #body="{ data: a }"><div class="font-medium">{{ a.nome }}</div><div class="text-xs texto-3 numero">{{ a.matricula }}</div></template>
                        </Column>
                        <Column header="Entregas" sort-field="resumo.entregues" sortable>
                            <template #body="{ data: a }"><span class="numero">{{ a.resumo.entregues }} de {{ a.resumo.total }}</span><div v-if="a.resumo.atrasadas" class="text-xs text-[var(--p-red-600)]">{{ a.resumo.atrasadas }} atrasada(s)</div></template>
                        </Column>
                        <Column header="Frequência" sort-field="resumo.frequencia" sortable>
                            <template #body="{ data: a }"><span class="numero">{{ a.resumo.frequencia }}%</span><div class="text-xs texto-3">{{ a.resumo.faltas_restantes }} faltas restantes</div></template>
                        </Column>
                        <Column header="Média parcial" sort-field="resumo.media_parcial" sortable>
                            <template #body="{ data: a }"><span class="numero font-semibold">{{ nota(a.resumo.media_parcial) }}</span></template>
                        </Column>
                        <Column header="Situação" sort-field="nivel" sortable>
                            <template #body="{ data: a }"><Tag :value="nivelTag[a.nivel].rotulo" :severity="nivelTag[a.nivel].severidade" /></template>
                        </Column>
                    </DataTable>
                </div>
                <p class="mt-3 text-xs texto-3">Tudo calculado a partir do SIGAA: entregas registradas, diário de frequência e notas lançadas. Os critérios de "atenção" podem ser ajustados por curso.</p>
            </TabPanel>

            <TabPanel value="notas">
                <div class="flex flex-wrap items-end gap-4 mb-4">
                    <div class="space-y-1">
                        <label for="avaliacao" class="text-xs font-medium texto-2">Avaliação</label>
                        <Select input-id="avaliacao" v-model="avaliacaoId" :options="avaliacoes" option-label="nome" option-value="id" class="w-56" />
                    </div>
                    <p class="text-sm texto-2 pb-2">{{ avaliacao?.composicao }}</p>
                </div>
                <Message v-if="papel !== 'regente'" severity="info" class="mb-4">Só o professor regente lança notas. A mediação pode acompanhar as notas já lançadas.</Message>
                <div class="painel overflow-hidden">
                    <DataTable :value="linhasNotas" data-key="matricula" size="small" scrollable>
                        <Column field="nome" header="Aluno"><template #body="{ data: a }"><span class="font-medium">{{ a.nome }}</span></template></Column>
                        <Column header="Nota"><template #body="{ data: a }"><span class="numero font-semibold">{{ a.lancada ? nota(a.lancada.nota) : '–' }}</span></template></Column>
                        <Column header="Comentário ao aluno"><template #body="{ data: a }"><span class="texto-2 text-sm">{{ a.lancada?.comentario ?? '' }}</span></template></Column>
                        <Column header="" class="w-32 text-right">
                            <template #body="{ data: a }">
                                <Button v-if="papel === 'regente'" :label="a.lancada ? 'Alterar' : 'Lançar'" size="small" :outlined="!!a.lancada" @click="abrirNota(a)" />
                            </template>
                        </Column>
                    </DataTable>
                </div>
            </TabPanel>

            <TabPanel value="duvidas">
                <div class="painel p-5">
                    <p class="text-sm texto-2 mb-3">Professor e mediação veem a mesma fila. Quem responder primeiro tira a dúvida da lista.</p>
                    <ul v-if="duvidas.length" class="divisoria">
                        <li v-for="d in duvidas" :key="d.id" class="flex flex-wrap items-center gap-3 py-3">
                            <div class="min-w-0 flex-1">
                                <p class="font-medium">"{{ d.texto }}"</p>
                                <p class="text-xs texto-3">{{ d.topico.titulo }} · {{ d.autor }} · <span :class="{ 'text-[var(--p-red-600)]': Date.now() - new Date(d.publicado_em) > 48 * 3600e3 }">{{ relativo(d.publicado_em) }}</span></p>
                            </div>
                            <Link :href="`/disciplinas/${turma.id}/aulas/${d.topico.id}#duvidas`"><Button label="Responder" size="small" /></Link>
                        </li>
                    </ul>
                    <p v-else class="py-6 text-center texto-3">Nenhuma dúvida esperando resposta.</p>
                </div>
            </TabPanel>
        </TabPanels>
    </Tabs>

    <Dialog v-model:visible="dialogo" modal :header="`${avaliacao?.nome} · ${alunoNota?.nome}`" class="w-[min(28rem,calc(100vw-2rem))]">
        <form class="space-y-4" @submit.prevent="salvarNota">
            <div class="space-y-1">
                <label for="nota" class="font-medium">Nota (0 a 10)</label>
                <InputNumber input-id="nota" v-model="form.nota" :min="0" :max="10" :min-fraction-digits="1" :max-fraction-digits="1" locale="pt-BR" fluid :invalid="!!form.errors.nota" autofocus />
                <Message v-if="form.errors.nota" severity="error" size="small" variant="simple">{{ form.errors.nota }}</Message>
            </div>
            <div class="space-y-1">
                <label for="comentario" class="font-medium">Comentário ao aluno <span class="texto-3 font-normal">(opcional)</span></label>
                <Textarea id="comentario" v-model="form.comentario" rows="3" auto-resize fluid placeholder="O que foi bem e o que melhorar. O aluno vê junto da nota." />
            </div>
            <div class="flex justify-end gap-2">
                <Button label="Cancelar" text severity="secondary" @click="dialogo = false" />
                <Button type="submit" label="Lançar no SIGAA" :loading="form.processing" />
            </div>
        </form>
    </Dialog>
</template>
