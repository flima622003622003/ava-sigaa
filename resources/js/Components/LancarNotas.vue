<script setup>
import { computed, nextTick, reactive, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Dialog from 'primevue/dialog';
import InputNumber from 'primevue/inputnumber';
import Select from 'primevue/select';
import { data, hora, nota, plural, rolagem, tipoAvaliacao } from '@/formato';

// O AVA só envia as notas ao SIGAA. Publicação, consolidação e média ficam a cargo do SIGAA.
const props = defineProps({
    turmaId: String,
    avaliacoes: Array,
    alunos: Array, // já recortados pelo polo de quem vê
    podeLancar: Boolean,
    rotuloResponsavel: String,
    rotuloMediacao: String,
    polo: String, // a mediação do polo lança só para os seus alunos
});

const avaliacaoId = ref(props.avaliacoes.find((a) => a.tipo === 'regular' && props.alunos.some((al) => !a.notas[al.matricula]))?.id ?? props.avaliacoes[0]?.id);
const avaliacao = computed(() => props.avaliacoes.find((a) => a.id === avaliacaoId.value));
// "Reposição (reposição)" não: o tipo só aparece quando o nome não o diz.
const opcoes = computed(() => props.avaliacoes.map((a) => {
    const tipo = tipoAvaliacao[a.tipo];
    return { id: a.id, rotulo: tipo && !a.nome.toLowerCase().includes(tipo.toLowerCase()) ? `${a.nome} (${tipo.toLowerCase()})` : a.nome };
}));
const linhas = computed(() => [...props.alunos].sort((x, y) => x.nome.localeCompare(y.nome)));
const noSigaa = (m) => avaliacao.value?.notas[m]?.nota ?? null;

const envio = ref(null); // { quando, matriculas }: comprovante na tela depois do envio; declarado antes do watch imediato

// Rascunho por matrícula: só é enviado o que foi digitado ou mudado.
const rascunho = reactive({});
const reiniciar = () => {
    Object.keys(rascunho).forEach((k) => delete rascunho[k]);
    props.alunos.forEach((a) => (rascunho[a.matricula] = noSigaa(a.matricula)));
};
watch(avaliacaoId, () => {
    reiniciar();
    envio.value = null;
}, { immediate: true });
watch(() => props.avaliacoes, reiniciar); // depois do envio, vêm as notas que o SIGAA registrou

// O InputNumber escreve aria-valuenow="null" no campo vazio (ARIA inválido); sem valor, o atributo sai.
const vSemValorNulo = {
    mounted: (el) => el.querySelector('input[aria-valuenow="null"]')?.removeAttribute('aria-valuenow'),
    updated: (el) => el.querySelector('input[aria-valuenow="null"]')?.removeAttribute('aria-valuenow'),
};

const vazio = (v) => v === null || v === undefined;
// Sem ajuste automático: 11 não vira 10. A nota fora da faixa fica marcada e trava o envio.
const foraDaFaixa = (m) => !vazio(rascunho[m]) && (rascunho[m] < 0 || rascunho[m] > 10);
const alteradas = computed(() => linhas.value.filter((a) => !vazio(rascunho[a.matricula]) && rascunho[a.matricula] !== noSigaa(a.matricula)));
const invalidas = computed(() => alteradas.value.filter((a) => foraDaFaixa(a.matricula)));
const registradas = computed(() => linhas.value.filter((a) => noSigaa(a.matricula) !== null).length);
const semNotaDepois = computed(() => linhas.value.filter((a) => noSigaa(a.matricula) === null && !alteradas.value.includes(a)).length);

// Troca de avaliação com rascunho aberto pede confirmação no próprio AVA, não no confirm do navegador.
const trocaPendente = ref(null);
const trocar = (id) => {
    if (alteradas.value.length) trocaPendente.value = id;
    else avaliacaoId.value = id;
};
const confirmarTroca = () => {
    avaliacaoId.value = trocaPendente.value;
    trocaPendente.value = null;
};

// Enter leva ao próximo aluno, como numa planilha; o campo fica no meio da tela, longe da barra fixa.
const focar = (el) => {
    if (!el) return;
    el.focus({ preventScroll: true });
    el.scrollIntoView({ block: 'center', behavior: rolagem() });
};
const proximo = async (i) => {
    await nextTick();
    focar(document.getElementById(`nota-${i + 1}`));
};

const confirmar = ref(false);
const form = useForm({ avaliacao_id: null, notas: [] });
const enviar = () => {
    const matriculas = alteradas.value.map((a) => a.matricula);
    form.avaliacao_id = avaliacaoId.value;
    form.notas = alteradas.value.map((a) => ({ matricula: a.matricula, nota: rascunho[a.matricula] }));
    form.post(`/turmas/${props.turmaId}/notas`, {
        preserveScroll: true,
        onSuccess: () => {
            confirmar.value = false;
            envio.value = { quando: new Date().toISOString(), matriculas };
        },
        // O erro aparece na linha do aluno; o diálogo fecha para a lista ficar à vista.
        onError: async () => {
            confirmar.value = false;
            await nextTick();
            const i = linhas.value.findIndex((a) => erroDe(a.matricula));
            focar(document.getElementById(`nota-${i}`));
        },
    });
};
const erroDe = (matricula) => {
    if (foraDaFaixa(matricula)) return 'A nota vai de 0 a 10.';
    const i = form.notas.findIndex((n) => n.matricula === matricula);
    return i >= 0 ? form.errors[`notas.${i}.nota`] ?? form.errors[`notas.${i}.matricula`] : null;
};
const registradaAgora = (m) => envio.value?.matriculas.includes(m) && rascunho[m] === noSigaa(m);
// Professor e mediação lançam: a última gravação vale no SIGAA. Quem lançou e quando ajuda a não sobrescrever sem saber.
const vigente = (m) => {
    const n = avaliacao.value?.notas[m];
    return n?.nota != null && n.lancada_por ? `no SIGAA: ${nota(n.nota)} · lançada por ${n.lancada_por}${n.lancada_em ? ` em ${data(n.lancada_em)}` : ''}` : null;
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

        <!-- Informação estática: sem role="alert", para o leitor de tela não interromper a cada carregamento. -->
        <p v-if="!podeLancar" class="aviso-info text-sm"><i class="pi pi-info-circle" aria-hidden="true" /> Só o {{ rotuloResponsavel.toLowerCase() }} e a {{ rotuloMediacao.toLowerCase() }} enviam notas ao SIGAA. Aqui você vê as notas que já estão registradas lá.</p>
        <p v-else class="text-xs texto-3 max-w-prose">Digite as notas<template v-if="polo"> dos alunos do polo {{ polo }}</template> (Enter passa para o próximo aluno) e envie todas de uma vez ao SIGAA. A consolidação continua sendo feita pelo {{ rotuloResponsavel.toLowerCase() }}, no SIGAA.</p>

        <!-- Comprovante do envio: fica na tela até trocar de avaliação. -->
        <p v-if="envio" class="aviso-ok text-sm" role="status">
            <i class="pi pi-check-circle" aria-hidden="true" />
            <span><b>{{ plural(envio.matriculas.length, 'nota registrada', 'notas registradas') }} no SIGAA</b> às <span class="numero">{{ hora(envio.quando) }}</span> · {{ avaliacao?.nome }}. As linhas estão marcadas abaixo.</span>
        </p>

        <div class="painel overflow-x-auto">
            <table class="w-full text-sm">
                <caption class="sr-only">Notas de {{ avaliacao?.nome }}</caption>
                <thead class="text-xs texto-3 text-left">
                    <tr class="border-b border-[var(--ava-borda)]">
                        <th scope="col" class="py-2.5 px-4 font-medium">Aluno</th>
                        <th scope="col" class="py-2.5 px-4 font-medium w-48">Nota (0 a 10)</th>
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
                                :pt="{ pcInputText: { root: { 'aria-describedby': erroDe(a.matricula) ? `erro-nota-${i}` : registradaAgora(a.matricula) ? `ok-nota-${i}` : vigente(a.matricula) ? `vig-nota-${i}` : undefined } } }"
                                :min-fraction-digits="1"
                                :max-fraction-digits="1"
                                locale="pt-BR"
                                size="small"
                                fluid
                                :invalid="!!erroDe(a.matricula)"
                                v-sem-valor-nulo
                                @keydown.enter.prevent="proximo(i)"
                            />
                            <span v-else class="numero font-semibold">{{ nota(noSigaa(a.matricula)) }}</span>
                            <span v-if="erroDe(a.matricula)" :id="`erro-nota-${i}`" class="mt-1 block text-xs text-[var(--ava-perigo)]">{{ erroDe(a.matricula) }}</span>
                            <span v-else-if="registradaAgora(a.matricula)" :id="`ok-nota-${i}`" class="mt-1 block text-xs text-[var(--ava-sucesso)]"><i class="pi pi-check text-[0.7rem]" aria-hidden="true" /> registrada agora</span>
                            <span v-else-if="vigente(a.matricula)" :id="`vig-nota-${i}`" class="mt-1 block text-xs texto-3">{{ vigente(a.matricula) }}</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Barra de envio: aparece só quando há algo digitado. -->
        <div v-if="podeLancar && alteradas.length" class="sticky bottom-20 lg:bottom-4 z-10 painel flex flex-wrap items-center gap-3 p-3 shadow-[0_4px_6px_-1px_rgba(0,0,0,0.1),0_2px_4px_-2px_rgba(0,0,0,0.1)]" role="region" aria-label="Notas por enviar">
            <span class="flex-1 text-sm" aria-live="polite">
                <template v-if="invalidas.length"><b class="numero text-[var(--ava-perigo)]">{{ plural(invalidas.length, 'nota fora de 0 a 10', 'notas fora de 0 a 10') }}</b>. Corrija antes de enviar.</template>
                <template v-else><b class="numero">{{ plural(alteradas.length, 'nota digitada', 'notas digitadas') }}</b>, ainda não enviadas ao SIGAA</template>
            </span>
            <Button label="Descartar" text severity="secondary" size="small" @click="reiniciar" />
            <Button :label="`Enviar ${plural(alteradas.length, 'nota', 'notas')} ao SIGAA`" size="small" :disabled="invalidas.length > 0" @click="confirmar = true" />
        </div>

        <!-- O foco abre em "Voltar": dois Enter seguidos não gravam no SIGAA. -->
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
            <p v-if="semNotaDepois" class="text-xs texto-2 mt-3">{{ semNotaDepois === 1 ? '1 aluno continua' : `${semNotaDepois} alunos continuam` }} sem nota nesta avaliação.</p>
            <div class="flex justify-end gap-2 mt-4">
                <Button label="Voltar" text severity="secondary" autofocus @click="confirmar = false" />
                <Button :label="`Confirmar e enviar ${plural(alteradas.length, 'nota', 'notas')}`" :loading="form.processing" @click="enviar" />
            </div>
        </Dialog>

        <Dialog :visible="trocaPendente !== null" modal header="Trocar de avaliação?" class="w-[min(26rem,calc(100vw-2rem))]" @update:visible="(v) => !v && (trocaPendente = null)">
            <p class="text-sm texto-2">{{ alteradas.length === 1 ? 'Há 1 nota digitada que ainda não foi enviada' : `Há ${alteradas.length} notas digitadas que ainda não foram enviadas` }} ao SIGAA. Se trocar de avaliação, elas serão descartadas.</p>
            <div class="flex justify-end gap-2 mt-4">
                <Button label="Continuar nesta avaliação" text severity="secondary" autofocus @click="trocaPendente = null" />
                <Button label="Descartar e trocar" severity="secondary" outlined @click="confirmarTroca" />
            </div>
        </Dialog>
    </div>
</template>

<style scoped>
.aviso-info,
.aviso-ok {
    display: flex;
    gap: 0.5rem;
    align-items: baseline;
    max-width: 65ch;
    padding: 0.625rem 0.875rem;
    border: 1px solid var(--ava-borda);
    border-radius: 0.5rem;
    background: var(--ava-suave);
    color: var(--ava-texto-2);
}
.aviso-ok i {
    color: var(--ava-sucesso);
}
</style>
