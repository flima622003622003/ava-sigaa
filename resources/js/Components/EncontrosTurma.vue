<script setup>
import { computed, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Checkbox from 'primevue/checkbox';
import Dialog from 'primevue/dialog';
import Tag from 'primevue/tag';
import { data, hora, modalidadeRotulo } from '@/formato';

// Aulas on-line e encontros presenciais da turma, com a lista de presença.
const props = defineProps({
    turmaId: String,
    encontros: Array,
    alunos: Array, // só os que a pessoa acompanha (o polo dela, quando houver)
    podeRegistrar: Boolean,
});

const agora = new Date();
const linhas = computed(() => props.encontros.map((e) => {
    const lista = e.presencas ?? {};
    const doGrupo = props.alunos.filter((a) => a.matricula in lista);
    return {
        ...e,
        passou: new Date(e.prazo) <= agora,
        registrados: doGrupo.length,
        presentes: doGrupo.filter((a) => lista[a.matricula]).length,
    };
}).sort((a, b) => new Date(b.prazo) - new Date(a.prazo)));

const dialogo = ref(false);
const encontro = ref(null);
const form = useForm({ presentes: [] });
const abrir = (e) => {
    encontro.value = e;
    const lista = e.presencas ?? {};
    // Sem registro ainda: todos marcados como presentes; quem registra desmarca as faltas.
    form.presentes = props.alunos.filter((a) => (a.matricula in lista ? lista[a.matricula] : true)).map((a) => a.matricula);
    dialogo.value = true;
};
const salvar = () => form.post(`/turmas/${props.turmaId}/encontros/${encontro.value.id}/presenca`, { preserveScroll: true, onSuccess: () => (dialogo.value = false) });
</script>

<template>
    <section class="painel p-5" aria-labelledby="encontros-titulo">
        <h2 id="encontros-titulo" class="font-semibold">Aulas on-line e encontros</h2>
        <p class="text-xs texto-3 mb-3">A presença registrada aqui vai para o diário de frequência do SIGAA.</p>
        <ul v-if="linhas.length" class="divisoria">
            <li v-for="e in linhas" :key="e.id" class="flex flex-wrap items-center gap-3 py-3">
                <div class="min-w-0 flex-1 basis-[14rem]">
                    <div class="font-medium">{{ e.titulo }}</div>
                    <div class="text-xs texto-3">{{ data(e.prazo) }} às {{ hora(e.prazo) }} · {{ modalidadeRotulo[e.modalidade] }}</div>
                </div>
                <template v-if="e.passou">
                    <span v-if="e.registrados" class="text-sm numero texto-2">{{ e.presentes }} de {{ e.registrados }} presentes</span>
                    <Tag v-else value="Presença não registrada" severity="warn" />
                    <a v-if="e.gravacao" :href="e.gravacao" target="_blank" rel="noopener"><Button label="Gravação" icon="pi pi-video" size="small" text /></a>
                    <Button v-if="podeRegistrar" :label="e.registrados ? 'Corrigir presença' : 'Registrar presença'" size="small" :outlined="!!e.registrados" @click="abrir(e)" />
                </template>
                <Tag v-else value="Agendado" severity="info" />
            </li>
        </ul>
        <p v-else class="py-4 text-center texto-3">Nenhuma aula on-line ou encontro cadastrado no SIGAA.</p>
    </section>

    <Dialog v-model:visible="dialogo" modal :header="encontro ? `Presença · ${encontro.titulo}` : ''" class="w-[min(30rem,calc(100vw-2rem))]">
        <form class="space-y-4" @submit.prevent="salvar">
            <p class="text-sm texto-2">Desmarque quem faltou. {{ form.presentes.length }} de {{ alunos.length }} presentes.</p>
            <ul class="max-h-80 overflow-y-auto divisoria">
                <li v-for="a in alunos" :key="a.matricula" class="flex items-center gap-3 py-2">
                    <Checkbox v-model="form.presentes" :input-id="`p-${a.matricula}`" :value="a.matricula" />
                    <label :for="`p-${a.matricula}`" class="flex-1 cursor-pointer">{{ a.nome }}<span v-if="a.polo" class="text-xs texto-3"> · {{ a.polo }}</span></label>
                </li>
            </ul>
            <div class="flex justify-end gap-2">
                <Button label="Cancelar" text severity="secondary" @click="dialogo = false" />
                <Button type="submit" label="Registrar no SIGAA" :loading="form.processing" />
            </div>
        </form>
    </Dialog>
</template>
