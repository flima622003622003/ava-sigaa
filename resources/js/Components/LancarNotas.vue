<script setup>
import { computed, nextTick, reactive, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Dialog from 'primevue/dialog';
import InputNumber from 'primevue/inputnumber';
import Message from 'primevue/message';
import Select from 'primevue/select';
import { nota, plural, tipoAvaliacao } from '@/formato';

// O AVA só envia as notas ao SIGAA. Publicação, consolidação e média ficam a cargo do SIGAA.
const props = defineProps({
    turmaId: String,
    avaliacoes: Array,
    alunos: Array, // já recortados pelo polo de quem vê
    podeLancar: Boolean,
    rotuloResponsavel: String,
});

const avaliacaoId = ref(props.avaliacoes.find((a) => a.tipo === 'regular' && props.alunos.some((al) => !a.notas[al.matricula]))?.id ?? props.avaliacoes[0]?.id);
const avaliacao = computed(() => props.avaliacoes.find((a) => a.id === avaliacaoId.value));
const opcoes = computed(() => props.avaliacoes.map((a) => ({ id: a.id, rotulo: tipoAvaliacao[a.tipo] ? `${a.nome} (${tipoAvaliacao[a.tipo].toLowerCase()})` : a.nome })));
const linhas = computed(() => [...props.alunos].sort((x, y) => x.nome.localeCompare(y.nome)));
const noSigaa = (m) => avaliacao.value?.notas[m]?.nota ?? null;

// Rascunho por matrícula: só é enviado o que foi digitado ou mudado.
const rascunho = reactive({});
const reiniciar = () => {
    Object.keys(rascunho).forEach((k) => delete rascunho[k]);
    props.alunos.forEach((a) => (rascunho[a.matricula] = noSigaa(a.matricula)));
};
watch(avaliacaoId, reiniciar, { immediate: true });
watch(() => props.avaliacoes, reiniciar); // depois do envio, vêm as notas que o SIGAA registrou

const alteradas = computed(() => linhas.value.filter((a) => rascunho[a.matricula] !== null && rascunho[a.matricula] !== undefined && rascunho[a.matricula] !== noSigaa(a.matricula)));
const registradas = computed(() => linhas.value.filter((a) => noSigaa(a.matricula) !== null).length);

const trocar = (id) => {
    // Não perde digitação sem avisar.
    if (alteradas.value.length && !window.confirm(`Há ${plural(alteradas.value.length, 'nota não enviada', 'notas não enviadas')}. Trocar de avaliação e descartar?`)) return;
    avaliacaoId.value = id;
};

// Enter leva ao próximo aluno, como numa planilha.
const proximo = async (i) => {
    await nextTick();
    document.getElementById(`nota-${i + 1}`)?.focus();
};

const confirmar = ref(false);
const form = useForm({ avaliacao_id: null, notas: [] });
const enviar = () => {
    form.avaliacao_id = avaliacaoId.value;
    form.notas = alteradas.value.map((a) => ({ matricula: a.matricula, nota: rascunho[a.matricula] }));
    form.post(`/turmas/${props.turmaId}/notas`, { preserveScroll: true, onSuccess: () => (confirmar.value = false) });
};
const erroDe = (matricula) => {
    const i = form.notas.findIndex((n) => n.matricula === matricula);
    return i >= 0 ? form.errors[`notas.${i}.nota`] ?? form.errors[`notas.${i}.matricula`] : null;
};
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-wrap items-end gap-x-4 gap-y-2">
            <div class="grid gap-1">
                <label for="avaliacao" class="text-sm font-medium">Avaliação</label>
                <Select input-id="avaliacao" :model-value="avaliacaoId" :options="opcoes" option-label="rotulo" option-value="id" class="w-72 max-w-full" @update:model-value="trocar" />
            </div>
            <p class="text-sm texto-2 pb-2 max-w-prose">{{ avaliacao?.composicao }} · <span class="numero">{{ registradas }} de {{ linhas.length }}</span> com nota no SIGAA</p>
        </div>

        <Message v-if="!podeLancar" severity="info">Só o {{ rotuloResponsavel.toLowerCase() }} envia notas ao SIGAA. Aqui você vê as notas que já estão registradas lá.</Message>
        <p v-else class="text-xs texto-3 max-w-prose">Digite as notas (Enter passa para o próximo aluno) e envie todas de uma vez ao SIGAA. A consolidação continua sendo feita por você, no SIGAA.</p>

        <div class="painel overflow-x-auto">
            <table class="w-full text-sm">
                <caption class="sr-only">Notas de {{ avaliacao?.nome }}</caption>
                <thead class="text-xs texto-3 text-left">
                    <tr class="border-b border-[var(--ava-borda)]">
                        <th scope="col" class="py-2.5 px-4 font-medium">Aluno</th>
                        <th scope="col" class="py-2.5 px-4 font-medium w-40">Nota (0 a 10)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(a, i) in linhas" :key="a.matricula" class="border-b border-[var(--ava-borda)] last:border-0" :class="{ 'bg-[var(--ava-marca-suave)]': alteradas.includes(a) }">
                        <th scope="row" class="py-2.5 px-4 text-left font-medium">{{ a.nome }}</th>
                        <td class="py-2 px-4">
                            <InputNumber
                                v-if="podeLancar"
                                v-model="rascunho[a.matricula]"
                                :input-id="`nota-${i}`"
                                :aria-label="`Nota de ${a.nome}`"
                                :min="0"
                                :max="10"
                                :min-fraction-digits="1"
                                :max-fraction-digits="1"
                                locale="pt-BR"
                                size="small"
                                fluid
                                :invalid="!!erroDe(a.matricula)"
                                @keydown.enter.prevent="proximo(i)"
                            />
                            <span v-else class="numero font-semibold">{{ nota(noSigaa(a.matricula)) }}</span>
                            <span v-if="erroDe(a.matricula)" class="mt-1 block text-xs text-[var(--ava-perigo)]">{{ erroDe(a.matricula) }}</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Barra de envio: aparece só quando há algo digitado. -->
        <div v-if="podeLancar && alteradas.length" class="sticky bottom-20 lg:bottom-4 z-10 painel flex flex-wrap items-center gap-3 p-3 shadow-[0_4px_6px_-1px_rgba(0,0,0,0.1),0_2px_4px_-2px_rgba(0,0,0,0.1)]" role="region" aria-label="Notas por enviar">
            <span class="flex-1 text-sm" aria-live="polite"><b class="numero">{{ plural(alteradas.length, 'nota digitada', 'notas digitadas') }}</b>, ainda não enviadas ao SIGAA</span>
            <Button label="Descartar" text severity="secondary" size="small" @click="reiniciar" />
            <Button :label="`Enviar ${plural(alteradas.length, 'nota', 'notas')} ao SIGAA`" size="small" @click="confirmar = true" />
        </div>

        <Dialog v-model:visible="confirmar" modal :header="`Enviar ao SIGAA · ${avaliacao?.nome}`" class="w-[min(28rem,calc(100vw-2rem))]">
            <p class="text-sm texto-2 mb-3">Confira antes de enviar.</p>
            <ul class="divisoria text-sm max-h-72 overflow-y-auto">
                <li v-for="a in alteradas" :key="a.matricula" class="flex justify-between gap-3 py-2">
                    <span>{{ a.nome }}</span>
                    <span class="numero font-semibold whitespace-nowrap">
                        <template v-if="noSigaa(a.matricula) !== null"><span class="texto-3 font-normal line-through">{{ nota(noSigaa(a.matricula)) }}</span> → </template>{{ nota(rascunho[a.matricula]) }}
                    </span>
                </li>
            </ul>
            <Message v-if="Object.keys(form.errors).length" severity="error" size="small" class="mt-3">Algumas notas não foram aceitas. Corrija as marcadas em vermelho na lista.</Message>
            <div class="flex justify-end gap-2 mt-4">
                <Button label="Voltar" text severity="secondary" @click="confirmar = false" />
                <Button :label="`Confirmar e enviar ${plural(alteradas.length, 'nota', 'notas')}`" :loading="form.processing" autofocus @click="enviar" />
            </div>
        </Dialog>
    </div>
</template>
