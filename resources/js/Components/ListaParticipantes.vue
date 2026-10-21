<script setup>
import { computed, ref, watch } from 'vue';
import InputText from 'primevue/inputtext';
import Paginator from 'primevue/paginator';
import Tag from 'primevue/tag';
import Pessoa from '@/Components/Pessoa.vue';
import { plural } from '@/formato';

// Alunos da turma com o grupo (polo). Tudo vem do SIGAA. A equipe aparece no topo da página, não aqui.
const props = defineProps({
    grupo: String,
    discente: Boolean,
    polos: { type: Array, default: () => [] },
    equipe: Array, // recebida junto, mostrada pela página no topo
    alunos: Array,
});

const busca = ref('');
const filtrar = (lista) => {
    const termo = busca.value.trim().toLocaleLowerCase('pt-BR');
    return termo ? lista.filter((p) => p.nome.toLocaleLowerCase('pt-BR').includes(termo)) : lista;
};
const alunosVisiveis = computed(() => filtrar(props.alunos));
const temGrupos = computed(() => props.polos.length > 0);

// Turma grande: páginas de 25; a busca volta para a primeira página.
const porPagina = ref(25);
const inicio = ref(0);
watch(busca, () => (inicio.value = 0));
const alunosDaPagina = computed(() => alunosVisiveis.value.slice(inicio.value, inicio.value + porPagina.value));
const titulo = ref(null);
const mudarPagina = (e) => {
    inicio.value = e.first;
    porPagina.value = e.rows;
    titulo.value?.scrollIntoView({ block: 'start', behavior: 'smooth' });
};
</script>

<template>
    <div class="flex flex-wrap items-center gap-x-4 gap-y-3 mb-5">
        <div class="min-w-[14rem] flex-1 max-w-sm">
            <label for="busca-participante" class="sr-only">Buscar aluno</label>
            <InputText id="busca-participante" v-model="busca" type="search" placeholder="Buscar aluno pelo nome" fluid />
        </div>
        <p v-if="grupo" class="text-sm texto-2">
            Seu grupo: <b class="font-medium">Polo {{ grupo }}</b>
            <span class="texto-3"> · {{ discente ? 'você vê os colegas do seu polo' : 'você vê os alunos do seu polo' }}</span>
        </p>
        <p v-else-if="temGrupos" class="text-sm texto-3">Grupos desta turma: {{ polos.map((p) => `Polo ${p}`).join(', ') }}</p>
    </div>

    <section class="painel" aria-labelledby="titulo-alunos">
        <div class="flex flex-wrap items-baseline justify-between gap-2 px-5 pt-5 pb-2">
            <h2 id="titulo-alunos" ref="titulo" class="font-semibold scroll-mt-4">Alunos <span class="font-normal texto-3 numero">· {{ alunosVisiveis.length }}</span></h2>
            <span class="text-xs texto-3 numero">
                <template v-if="alunosVisiveis.length > porPagina">{{ inicio + 1 }}–{{ Math.min(inicio + porPagina, alunosVisiveis.length) }} de {{ alunosVisiveis.length }} · </template>lista do SIGAA
            </span>
        </div>
        <ul v-if="alunosVisiveis.length" class="divisoria">
            <li v-for="a in alunosDaPagina" :key="a.matricula ?? a.nome" class="flex items-center gap-3 px-5 py-2.5">
                <Pessoa :nome="a.nome" papel="discente" :rotulo="a.matricula ?? ''" pequeno class="flex-1" />
                <!-- O polo só aparece quando a lista mistura grupos (quem vê a turma toda). -->
                <span v-if="temGrupos && !grupo && a.polo" class="text-xs texto-2 shrink-0">Polo {{ a.polo }}</span>
                <Tag v-if="a.voce" value="Você" severity="secondary" class="shrink-0" />
            </li>
        </ul>
        <p v-else class="px-5 pb-5 text-sm texto-3">Nenhum aluno com esse nome.</p>
        <Paginator
            v-if="alunosVisiveis.length > 25"
            :first="inicio"
            :rows="porPagina"
            :total-records="alunosVisiveis.length"
            :rows-per-page-options="[25, 50, 100]"
            template="PrevPageLink PageLinks NextPageLink RowsPerPageDropdown"
            :page-link-size="3"
            class="border-t border-[var(--ava-borda)]"
            :pt="{ root: { 'aria-label': 'Páginas da lista de alunos' } }"
            @page="mudarPagina"
        />
        <p class="px-5 py-3 text-xs texto-3 border-t border-[var(--ava-borda)]">
            {{ plural(alunos.length, 'aluno', 'alunos') }}<template v-if="grupo"> no polo {{ grupo }}</template>. Turma, alunos e grupos são montados no SIGAA; o AVA só mostra.
        </p>
    </section>
</template>
