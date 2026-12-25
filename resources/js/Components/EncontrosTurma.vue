<script setup>
import { computed, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Button from '@/Components/ds/Button.vue';
import Checkbox from '@/Components/ds/Checkbox.vue';
import Dialog from '@/Components/ds/Dialog.vue';
import InputText from '@/Components/ds/InputText.vue';
import Tag from '@/Components/ds/Tag.vue';
import BotaoLink from '@/Components/BotaoLink.vue';
import { data, diaMes, diaSemana, hora, modalidadeRotulo, plural } from '@/formato';

// Aulas on-line e encontros presenciais da turma, com a lista de presença que vai para o diário do SIGAA.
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
const busca = ref('');
const form = useForm({ presentes: [] });
const alfabetica = computed(() => [...props.alunos].sort((x, y) => x.nome.localeCompare(y.nome)));
const visiveis = computed(() => {
    const termo = busca.value.trim().toLocaleLowerCase('pt-BR');
    return termo ? alfabetica.value.filter((a) => a.nome.toLocaleLowerCase('pt-BR').includes(termo)) : alfabetica.value;
});
const faltaram = computed(() => alfabetica.value.filter((a) => !form.presentes.includes(a.matricula)));

const abrir = (e) => {
    encontro.value = e;
    busca.value = '';
    form.clearErrors();
    const lista = e.presencas ?? {};
    // Sem registro ainda: todos marcados; quem registra desmarca as faltas e confere o resumo.
    form.presentes = alfabetica.value.filter((a) => (a.matricula in lista ? lista[a.matricula] : true)).map((a) => a.matricula);
    dialogo.value = true;
};
const marcarTodos = (sim) => (form.presentes = sim ? alfabetica.value.map((a) => a.matricula) : []);
const salvar = () => form.post(`/turmas/${props.turmaId}/encontros/${encontro.value.id}/presenca`, { preserveScroll: true, onSuccess: () => (dialogo.value = false) });
</script>

<template>
    <section class="painel p-5" aria-labelledby="encontros-titulo">
        <h2 id="encontros-titulo" class="font-semibold">Aulas on-line e encontros</h2>
        <p class="text-xs text-muted-foreground mb-2 max-w-prose">A presença registrada aqui vai para o diário de frequência do SIGAA.</p>
        <ul v-if="linhas.length" class="divisoria">
            <li v-for="e in linhas" :key="e.id" class="flex flex-wrap items-center gap-3 py-3">
                <span class="data-encontro" aria-hidden="true"><small>{{ diaSemana(e.prazo) }}</small><b class="numero">{{ diaMes(e.prazo) }}</b></span>
                <div class="min-w-0 flex-1 basis-[12rem]">
                    <div class="font-medium">{{ e.titulo }}</div>
                    <div class="text-xs text-muted-foreground">{{ data(e.prazo) }} às {{ hora(e.prazo) }} · {{ modalidadeRotulo[e.modalidade] }}</div>
                </div>
                <template v-if="e.passou">
                    <span v-if="e.registrados" class="text-sm numero text-muted-foreground">{{ e.presentes }} de {{ e.registrados }} presentes</span>
                    <Tag v-else value="Presença não registrada" severity="warn" />
                    <BotaoLink v-if="e.gravacao" :href="e.gravacao" externo label="Gravação" icon="video" size="small" text />
                    <Button
                        v-if="podeRegistrar"
                        :label="e.registrados ? 'Corrigir presença' : 'Registrar presença'"
                        :aria-label="`${e.registrados ? 'Corrigir' : 'Registrar'} presença: ${e.titulo}, ${data(e.prazo)}`"
                        size="small"
                        outlined
                        @click="abrir(e)"
                    />
                </template>
                <Tag v-else value="Agendado" severity="info" />
            </li>
        </ul>
        <p v-else class="py-4 text-center text-muted-foreground">Nenhuma aula on-line ou encontro cadastrado no SIGAA.</p>
    </section>

    <Dialog v-model:visible="dialogo" :header="encontro ? `Presença · ${encontro.titulo}` : ''" class="w-[min(32rem,calc(100vw-2rem))]">
        <form class="space-y-3" @submit.prevent="salvar">
            <p class="text-sm text-muted-foreground">{{ encontro && `${data(encontro.prazo)} às ${hora(encontro.prazo)} · ${modalidadeRotulo[encontro.modalidade]}` }}</p>
            <div class="flex flex-wrap items-center gap-2">
                <label for="busca-presenca" class="sr-only">Buscar aluno</label>
                <InputText id="busca-presenca" v-model="busca" type="search" placeholder="Buscar aluno" size="small" class="flex-1 min-w-[10rem]" />
                <Button label="Marcar todos" size="small" text @click="marcarTodos(true)" />
                <Button label="Desmarcar todos" size="small" text severity="secondary" @click="marcarTodos(false)" />
            </div>
            <p class="text-sm text-muted-foreground" aria-live="polite"><b class="numero">{{ form.presentes.length }} de {{ alunos.length }}</b> presentes. Desmarque quem faltou.</p>
            <ul class="max-h-72 overflow-y-auto divisoria">
                <li v-for="a in visiveis" :key="a.matricula" class="flex items-center gap-3 py-2">
                    <Checkbox v-model="form.presentes" :input-id="`p-${a.matricula}`" :value="a.matricula" />
                    <label :for="`p-${a.matricula}`" class="flex-1 cursor-pointer">{{ a.nome }}<span v-if="a.polo" class="text-xs text-muted-foreground"> · {{ a.polo }}</span></label>
                </li>
                <li v-if="!visiveis.length" class="py-3 text-sm text-muted-foreground">Nenhum aluno com esse nome.</li>
            </ul>
            <div class="rounded-lg bg-muted p-3 text-sm">
                <template v-if="faltaram.length"><b>{{ plural(faltaram.length, 'falta', 'faltas') }}:</b> {{ faltaram.map((a) => a.nome).join(', ') }}</template>
                <template v-else><b>Nenhuma falta:</b> todos serão registrados como presentes.</template>
            </div>
            <div class="flex justify-end gap-2">
                <Button label="Cancelar" text severity="secondary" @click="dialogo = false" />
                <Button type="submit" label="Registrar no SIGAA" :loading="form.processing" />
            </div>
        </form>
    </Dialog>
</template>

<style scoped>
/* Mesma caixa de data da lista de prazos (DESIGN.md, componente assinatura). */
.data-encontro {
    display: grid;
    width: 2.75rem;
    flex: none;
    text-align: center;
    line-height: 1.1;
    border: 1px solid var(--border);
    border-radius: var(--radius-md);
    padding: 0.25rem 0;
}
.data-encontro small {
    font-size: 0.7rem;
    text-transform: uppercase;
    color: var(--muted-foreground);
}
.data-encontro b {
    font-size: 1rem;
}
</style>
