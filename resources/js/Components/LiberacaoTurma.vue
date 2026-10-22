<script setup>
import { computed, ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Dialog from 'primevue/dialog';
import InputNumber from 'primevue/inputnumber';
import Message from 'primevue/message';
import RadioButton from 'primevue/radiobutton';
import Select from 'primevue/select';

// Liberação por regra: o SIGAA só tem data de liberação no questionário; "concluir a anterior" e
// "nota mínima" ficam no AVA. O AVA esconde o conteúdo e o botão; no SIGAA a atividade continua acessível.
const props = defineProps({
    turmaId: String,
    liberacao: Object, // { regras: {"topico:u2": {...}}, topicos: [], atividades: [] }
    avaliacoes: Array,
    podeEditar: Boolean,
});

const itens = computed(() => props.liberacao.topicos.map((t) => ({
    ...t,
    atividades: props.liberacao.atividades.filter((a) => a.topico_id === t.id),
})));
const regra = (tipo, id) => props.liberacao.regras[`${tipo}:${id}`];

const dialogo = ref(false);
const alvo = ref(null);
const form = useForm({ alvo_tipo: 'atividade', alvo_id: '', condicao: 'concluir', ref_id: null, nota_minima: 6 });
const opcoesAtividade = computed(() => props.liberacao.atividades.filter((a) => a.id !== form.alvo_id).map((a) => ({ valor: a.id, rotulo: a.titulo })));
const opcoesAvaliacao = computed(() => props.avaliacoes.map((a) => ({ valor: a.id, rotulo: a.nome })));

const abrir = (tipo, item) => {
    const r = regra(tipo, item.id);
    alvo.value = item;
    form.clearErrors();
    form.alvo_tipo = tipo;
    form.alvo_id = item.id;
    form.condicao = r?.condicao ?? 'concluir';
    form.ref_id = r?.ref_id ?? null;
    form.nota_minima = r?.nota_minima ?? 6;
    dialogo.value = true;
};
const salvar = () => form.post(`/turmas/${props.turmaId}/restricoes`, { preserveScroll: true, onSuccess: () => (dialogo.value = false) });
const remover = (r) => router.delete(`/turmas/${props.turmaId}/restricoes/${r.id}`, { preserveScroll: true });
</script>

<template>
    <div class="space-y-4">
        <p class="text-sm texto-2 max-w-prose">
            Defina quando uma unidade ou atividade aparece para o aluno: depois de concluir outra atividade, ou com nota mínima numa avaliação.
            O AVA esconde o conteúdo e o botão de entrega até a condição ser cumprida. Na Turma Virtual do SIGAA a atividade continua acessível.
        </p>
        <section v-for="t in itens" :key="t.id" class="painel p-5 space-y-2">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="font-semibold">{{ t.titulo }}</h3>
                <div class="flex items-center gap-2">
                    <span v-if="regra('topico', t.id)" class="etiqueta-modalidade"><i class="pi pi-lock text-[0.7rem] mr-1" aria-hidden="true" />{{ regra('topico', t.id).texto }}</span>
                    <template v-if="podeEditar">
                        <Button :label="regra('topico', t.id) ? 'Alterar' : 'Definir regra'" size="small" text :aria-label="`${regra('topico', t.id) ? 'Alterar' : 'Definir'} regra da unidade ${t.titulo}`" @click="abrir('topico', t)" />
                        <Button v-if="regra('topico', t.id)" icon="pi pi-times" size="small" text severity="secondary" :aria-label="`Remover regra da unidade ${t.titulo}`" @click="remover(regra('topico', t.id))" />
                    </template>
                </div>
            </div>
            <ul v-if="t.atividades.length" class="divisoria">
                <li v-for="a in t.atividades" :key="a.id" class="flex flex-wrap items-center gap-2 py-2.5 text-sm">
                    <span class="flex-1 min-w-[12rem]">{{ a.titulo }}</span>
                    <span v-if="regra('atividade', a.id)" class="etiqueta-modalidade"><i class="pi pi-lock text-[0.7rem] mr-1" aria-hidden="true" />{{ regra('atividade', a.id).texto }}</span>
                    <span v-else class="text-xs texto-3">sempre liberada</span>
                    <template v-if="podeEditar">
                        <Button :label="regra('atividade', a.id) ? 'Alterar' : 'Definir regra'" size="small" text :aria-label="`${regra('atividade', a.id) ? 'Alterar' : 'Definir'} regra de ${a.titulo}`" @click="abrir('atividade', a)" />
                        <Button v-if="regra('atividade', a.id)" icon="pi pi-times" size="small" text severity="secondary" :aria-label="`Remover regra de ${a.titulo}`" @click="remover(regra('atividade', a.id))" />
                    </template>
                </li>
            </ul>
        </section>
        <p v-if="!podeEditar" class="text-xs texto-3">Só o professor define as regras de liberação.</p>

        <Dialog v-model:visible="dialogo" modal :header="`Liberar: ${alvo?.titulo ?? ''}`" class="w-[min(30rem,calc(100vw-2rem))]">
            <form class="space-y-4" @submit.prevent="salvar">
                <fieldset class="space-y-2">
                    <legend class="font-medium mb-1">Aparece para o aluno depois de</legend>
                    <label class="flex items-center gap-2"><RadioButton v-model="form.condicao" value="concluir" name="condicao" /> Concluir outra atividade</label>
                    <label class="flex items-center gap-2"><RadioButton v-model="form.condicao" value="nota" name="condicao" /> Tirar nota mínima numa avaliação</label>
                </fieldset>
                <div v-if="form.condicao === 'concluir'" class="space-y-1">
                    <label for="ref-atividade" class="font-medium">Atividade a concluir</label>
                    <Select input-id="ref-atividade" v-model="form.ref_id" :options="opcoesAtividade" option-label="rotulo" option-value="valor" placeholder="Escolha a atividade" fluid :invalid="!!form.errors.ref_id" />
                    <p class="text-xs texto-3">Concluir = entrega registrada no SIGAA, ou presença na aula on-line ou no encontro.</p>
                </div>
                <div v-else class="grid gap-3 sm:grid-cols-[1fr_8rem]">
                    <div class="space-y-1">
                        <label for="ref-avaliacao" class="font-medium">Avaliação</label>
                        <Select input-id="ref-avaliacao" v-model="form.ref_id" :options="opcoesAvaliacao" option-label="rotulo" option-value="valor" placeholder="Escolha" fluid :invalid="!!form.errors.ref_id" />
                    </div>
                    <div class="space-y-1">
                        <label for="nota-minima" class="font-medium">Nota mínima</label>
                        <InputNumber input-id="nota-minima" v-model="form.nota_minima" :min="0" :max="10" :min-fraction-digits="1" :max-fraction-digits="1" locale="pt-BR" fluid :invalid="!!form.errors.nota_minima" />
                    </div>
                </div>
                <Message v-if="form.errors.ref_id || form.errors.nota_minima" severity="error" size="small" variant="simple">{{ form.errors.ref_id ?? form.errors.nota_minima }}</Message>
                <div class="flex justify-end gap-2">
                    <Button label="Cancelar" text severity="secondary" @click="dialogo = false" />
                    <Button type="submit" label="Salvar regra" :loading="form.processing" />
                </div>
            </form>
        </Dialog>
    </div>
</template>
