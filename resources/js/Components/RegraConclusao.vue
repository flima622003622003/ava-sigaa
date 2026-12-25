<script setup>
import { computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Button from '@/Components/ds/Button.vue';
import InputNumber from '@/Components/ds/InputNumber.vue';
import Message from '@/Components/ds/Message.vue';
import Select from '@/Components/ds/Select.vue';
import { plural, tipoRotulo } from '@/formato';

// O que conta como "concluída" em cada atividade. Alimenta o roteiro, a liberação por regra e a frequência da EaD.
// Sem mudança, vale o padrão do tipo; os fatos (envio, nota, presença, postagens) vêm sempre do SIGAA.
const props = defineProps({
    turmaId: String,
    conclusao: Array, // [{atividade_id, titulo, tipo, topico_id, opcoes, regra, minimo_postagens, minimo_respostas, nota_minima, padrao, texto}]
    topicos: Array,
    podeEditar: Boolean,
});

const rotulos = { entrega: 'Envio registrado', nota: 'Nota mínima', presenca: 'Presença registrada', postar_e_responder: 'Postar e responder' };
const linha = (c) => ({ atividade_id: c.atividade_id, regra: c.regra, minimo_postagens: c.minimo_postagens ?? 1, minimo_respostas: c.minimo_respostas ?? 1, nota_minima: c.nota_minima ?? 6 });
const form = useForm({ itens: props.conclusao.map(linha) });
const info = (id) => props.conclusao.find((c) => c.atividade_id === id);
const porUnidade = computed(() => props.topicos.map((t) => ({ ...t, linhas: form.itens.filter((l) => info(l.atividade_id)?.topico_id === t.id) })).filter((u) => u.linhas.length));
const mudou = (l) => JSON.stringify(l) !== JSON.stringify(linha(info(l.atividade_id)));
const mudadas = computed(() => form.itens.filter(mudou).length);
const salvar = () => form.post(`/turmas/${props.turmaId}/conclusao`, { preserveScroll: true });
const erro = (i, campo) => form.errors[`itens.${i}.${campo}`];
</script>

<template>
    <section class="painel p-5 space-y-4" aria-labelledby="conclusao-titulo">
        <div class="space-y-1">
            <h3 id="conclusao-titulo" class="font-semibold">Conclusão das atividades</h3>
            <p class="text-sm text-muted-foreground max-w-prose">Quando cada atividade conta como concluída para o aluno. Vale para o roteiro da unidade, para as regras de liberação e para a frequência da EaD. Sem mudança, fica o padrão do tipo.</p>
        </div>

        <div v-for="u in porUnidade" :key="u.id" class="space-y-1">
            <h4 class="text-xs font-semibold text-muted-foreground">{{ u.titulo }}</h4>
            <ul class="divisoria">
                <li v-for="l in u.linhas" :key="l.atividade_id" class="grid gap-2 py-2.5 px-2 -mx-2 rounded-md sm:grid-cols-[minmax(0,1fr)_13rem_minmax(0,14rem)] sm:items-center" :class="{ 'linha-alterada': mudou(l) }">
                    <span class="text-sm">
                        {{ info(l.atividade_id).titulo }}
                        <span class="block text-xs text-muted-foreground">{{ tipoRotulo[info(l.atividade_id).tipo] }}<template v-if="info(l.atividade_id).padrao && !mudou(l)"> · padrão</template></span>
                    </span>
                    <template v-if="podeEditar">
                        <Select v-model="l.regra" :options="info(l.atividade_id).opcoes.map((v) => ({ valor: v, rotulo: rotulos[v] }))" option-label="rotulo" option-value="valor" size="small" fluid :disabled="info(l.atividade_id).opcoes.length === 1" :aria-label="`Conclusão de ${info(l.atividade_id).titulo}`" />
                        <span class="flex flex-wrap items-center gap-2 text-sm">
                            <template v-if="l.regra === 'postar_e_responder'">
                                <InputNumber v-model="l.minimo_postagens" :min="1" :max="10" size="small" input-class="w-14" :aria-label="`Postagens mínimas em ${info(l.atividade_id).titulo}`" /> <span class="text-muted-foreground">postagem</span>
                                <InputNumber v-model="l.minimo_respostas" :min="0" :max="10" size="small" input-class="w-14" :aria-label="`Respostas mínimas em ${info(l.atividade_id).titulo}`" /> <span class="text-muted-foreground">resposta</span>
                            </template>
                            <template v-else-if="l.regra === 'nota'">
                                <span class="text-muted-foreground">a partir de</span>
                                <InputNumber v-model="l.nota_minima" :min="0" :max="10" :min-fraction-digits="1" :max-fraction-digits="1" size="small" input-class="w-16" :invalid="!!erro(form.itens.indexOf(l), 'nota_minima')" :aria-label="`Nota mínima em ${info(l.atividade_id).titulo}`" />
                            </template>
                        </span>
                    </template>
                    <span v-else class="text-sm text-muted-foreground sm:col-span-2">{{ info(l.atividade_id).texto }}</span>
                </li>
            </ul>
        </div>

        <Message v-if="Object.keys(form.errors).length" severity="error" size="small" variant="simple">Confira os valores destacados: nota de 0 a 10 e mínimos de 0 a 10.</Message>
        <div v-if="podeEditar" class="flex flex-wrap items-center justify-end gap-3">
            <span class="text-xs text-muted-foreground" role="status">{{ mudadas ? `Não salvo: ${plural(mudadas, 'regra alterada', 'regras alteradas')}` : '' }}</span>
            <Button label="Salvar regras" size="small" :loading="form.processing" :disabled="!mudadas" @click="salvar" />
        </div>
        <p v-else class="text-xs text-muted-foreground">Só o professor muda as regras de conclusão.</p>
    </section>
</template>

<style scoped>
.linha-alterada {
    background: var(--accent);
}
</style>
