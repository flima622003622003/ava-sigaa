<script setup>
import { computed, ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import Button from '@/Components/ds/Button.vue';
import Dialog from '@/Components/ds/Dialog.vue';
import InputNumber from '@/Components/ds/InputNumber.vue';
import Message from '@/Components/ds/Message.vue';
import Select from '@/Components/ds/Select.vue';
import { data, plural, relativo, tipoRotulo } from '@/formato';
import BarraFrequencia from '@/Components/BarraFrequencia.vue';

// Frequência da EaD pela conclusão das atividades (Nota Técnica 6/2025), na mesma lógica do bloco "Completion Progress
// STED" do Moodle: o professor escolhe os itens que contam (atividades e materiais) com tipo e peso; o % do aluno é a
// soma dos pesos do que ele concluiu. A visão geral mostra a barra de cada aluno. O AVA grava o % no SIGAA.
const props = defineProps({
    turmaId: String,
    frequencia: Object, // { tipos, itens, resumo, alunos: {matrícula: %}, visao_geral: {matrícula: {percentual, ultimo_acesso, estados}}, no_sigaa }
    alunos: Array, // já recortados pelo escopo de quem vê
    topicos: Array,
    podeEditar: Boolean,
});

const tipos = computed(() => Object.entries(props.frequencia.tipos).map(([valor, t]) => ({ valor, rotulo: `${t.rotulo} (${t.peso}%)`, grupo: t.grupo })));
const opcoes = computed(() => [{ valor: null, rotulo: 'Não conta' }, ...tipos.value]);
const form = useForm({ itens: props.frequencia.itens.map((i) => ({ atividade_id: i.atividade_id, tipo: i.tipo, peso: i.peso })) });
const item = (id) => props.frequencia.itens.find((i) => i.atividade_id === id);
const porUnidade = computed(() => props.topicos.map((t) => ({ ...t, linhas: form.itens.filter((l) => item(l.atividade_id)?.topico_id === t.id) })).filter((u) => u.linhas.length));

// Ao escolher o tipo, o peso padrão da Nota Técnica é sugerido; um peso mudado à mão é preservado.
const trocarTipo = (linha, tipo) => {
    const anterior = linha.tipo ? props.frequencia.tipos[linha.tipo]?.peso : null;
    linha.tipo = tipo;
    if (!tipo) linha.peso = null;
    else if (linha.peso === null || linha.peso === anterior) linha.peso = props.frequencia.tipos[tipo].peso;
};
const soma = (grupo) => form.itens.filter((l) => l.tipo && (!grupo || props.frequencia.tipos[l.tipo]?.grupo === grupo)).reduce((s, l) => s + (Number(l.peso) || 0), 0);
const total = computed(() => soma());
const salvar = () => form.post(`/turmas/${props.turmaId}/frequencia/pesos`, { preserveScroll: true });
const sugerirTudo = () => form.itens.forEach((l) => { const i = item(l.atividade_id); if (!l.tipo && i.tipo_sugerido) trocarTipo(l, i.tipo_sugerido); });

const confirmar = ref(false);
const enviando = ref(false);
const enviar = () => router.post(`/turmas/${props.turmaId}/frequencia/enviar`, {}, {
    preserveScroll: true,
    onStart: () => (enviando.value = true),
    onFinish: () => { enviando.value = false; confirmar.value = false; },
});
const pct = (n) => (n === null || n === undefined ? '–' : `${String(n).replace('.', ',')}%`);
</script>

<template>
    <div class="space-y-5">
        <p class="text-sm text-muted-foreground max-w-prose">
            Na EaD a frequência vem da conclusão das atividades (Nota Técnica 6/2025): cada atividade tem um tipo e um peso, e o percentual do aluno é a soma do que ele concluiu
            (atividades pela regra de conclusão de cada uma, na aba Liberação; materiais pelo "Marcar como feito" do aluno). Meta: 50% síncronas e 50% assíncronas.
        </p>

        <section class="painel p-5 space-y-4" aria-labelledby="pesos-titulo">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 id="pesos-titulo" class="font-semibold">Pesos das atividades</h3>
                <Button v-if="podeEditar" label="Sugerir pelos tipos" icon="sparkles" size="small" text @click="sugerirTudo" />
            </div>

            <!-- Resumo: o que importa é fechar 100%. -->
            <p class="resumo-pesos text-sm" role="status">
                <span>Síncronas <b class="numero">{{ soma('sincrona') }}%</b> <span class="text-muted-foreground">de 50%</span></span>
                <span>Assíncronas <b class="numero">{{ soma('assincrona') }}%</b> <span class="text-muted-foreground">de 50%</span></span>
                <span class="text-foreground">Total <b class="numero">{{ total }}%</b><template v-if="total !== 100"> · {{ total < 100 ? `faltam ${100 - total}%` : `passou ${total - 100}%` }}</template></span>
            </p>

            <div v-for="u in porUnidade" :key="u.id" class="space-y-1">
                <h4 class="text-xs font-semibold text-muted-foreground">{{ u.titulo }}</h4>
                <ul class="divisoria">
                    <li v-for="l in u.linhas" :key="l.atividade_id" class="grid gap-2 py-2.5 sm:grid-cols-[minmax(0,1fr)_14rem_7rem] sm:items-center">
                        <span class="text-sm">{{ item(l.atividade_id).titulo }}<span class="block text-xs text-muted-foreground">{{ tipoRotulo[item(l.atividade_id).item_tipo] }}<template v-if="item(l.atividade_id).material"> · conclusão: o aluno marca como feito</template></span></span>
                        <template v-if="podeEditar">
                            <Select :model-value="l.tipo" :options="opcoes" option-label="rotulo" option-value="valor" size="small" fluid :aria-label="`Tipo de ${item(l.atividade_id).titulo}`" @update:model-value="(t) => trocarTipo(l, t)" />
                            <InputNumber v-model="l.peso" :disabled="!l.tipo" suffix="%" :min="0" :max="100" :max-fraction-digits="1" size="small" fluid :aria-label="`Peso de ${item(l.atividade_id).titulo}`" />
                        </template>
                        <template v-else>
                            <span class="text-sm text-muted-foreground">{{ l.tipo ? frequencia.tipos[l.tipo].rotulo : 'Não conta' }}</span>
                            <span class="text-sm numero">{{ pct(l.peso) }}</span>
                        </template>
                    </li>
                </ul>
            </div>
            <Message v-if="form.errors.itens" severity="error" size="small" variant="simple">{{ form.errors.itens }}</Message>
            <div v-if="podeEditar" class="flex justify-end">
                <Button label="Salvar pesos" size="small" :loading="form.processing" :disabled="!form.isDirty" @click="salvar" />
            </div>
            <p v-else class="text-xs text-muted-foreground">Só o professor configura os pesos.</p>
        </section>

        <section class="painel" aria-labelledby="freq-alunos-titulo">
            <div class="flex flex-wrap items-center justify-between gap-2 px-5 pt-5 pb-2">
                <h3 id="freq-alunos-titulo" class="font-semibold">Frequência dos alunos <span class="font-normal text-muted-foreground numero">· {{ alunos.length }}</span></h3>
                <Button v-if="podeEditar" label="Registrar no SIGAA" icon="send" size="small" outlined :disabled="!frequencia.resumo.configurada" @click="confirmar = true" />
            </div>
            <p v-if="!frequencia.resumo.configurada" class="px-5 pb-5 text-sm text-muted-foreground">Configure os pesos para calcular a frequência.</p>
            <ul v-else class="divisoria">
                <li v-for="a in alunos" :key="a.matricula" class="grid gap-x-4 gap-y-1.5 px-5 py-2.5 text-sm md:grid-cols-[minmax(0,12rem)_minmax(0,1fr)_4rem_9rem] md:items-center">
                    <span class="min-w-0"><span class="block font-medium">{{ a.nome }}</span><span class="block text-xs text-muted-foreground">{{ frequencia.visao_geral[a.matricula]?.ultimo_acesso ? `última vez ${relativo(frequencia.visao_geral[a.matricula].ultimo_acesso)}` : 'ainda não abriu a disciplina' }}</span></span>
                    <BarraFrequencia v-if="frequencia.visao_geral[a.matricula]" :itens="frequencia.visao_geral[a.matricula].estados" :percentual="frequencia.alunos[a.matricula]" :legenda="false" compacta :rotulo="`Frequência de ${a.nome}`" />
                    <b class="numero md:text-right">{{ pct(frequencia.alunos[a.matricula]) }}</b>
                    <span class="text-xs text-muted-foreground md:text-right">
                        <template v-if="frequencia.no_sigaa[a.matricula]">no SIGAA: {{ pct(frequencia.no_sigaa[a.matricula].percentual) }} em {{ data(frequencia.no_sigaa[a.matricula].em) }}</template>
                        <template v-else>ainda não registrada no SIGAA</template>
                    </span>
                </li>
            </ul>
            <div v-if="frequencia.resumo.configurada" class="px-5 pb-4"><BarraFrequencia :itens="[]" :percentual="0" :legenda="true" compacta class="legenda-so" /></div>
        </section>

        <Dialog v-model:visible="confirmar" header="Registrar a frequência no SIGAA" class="w-[min(28rem,calc(100vw-2rem))]">
            <p class="text-sm text-muted-foreground">O percentual de {{ plural(Object.values(frequencia.alunos).filter((p) => p !== null).length, 'aluno', 'alunos') }} da turma vai para o diário do SIGAA, substituindo o anterior. Os pesos somam {{ total }}%.</p>
            <div class="flex justify-end gap-2 mt-4">
                <Button label="Voltar" text severity="secondary" autofocus @click="confirmar = false" />
                <Button label="Registrar no SIGAA" :loading="enviando" @click="enviar" />
            </div>
        </Dialog>
    </div>
</template>

<style scoped>
.resumo-pesos {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem 1.5rem;
    padding: 0.625rem 0.875rem;
    border: 1px solid var(--border);
    border-radius: var(--radius-md);
    background: var(--muted);
}
/* Só a legenda das cores, sob a lista. */
.legenda-so :deep(.barra-moodle) {
    display: none;
}
</style>
