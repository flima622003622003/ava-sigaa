<script setup>
import { computed, ref, watch } from 'vue';
import InputText from 'primevue/inputtext';
import Paginator from 'primevue/paginator';
import Select from 'primevue/select';
import Tag from 'primevue/tag';
import Pessoa from '@/Components/Pessoa.vue';
import { plural } from '@/formato';

// Alunos da turma com os grupos, tudo montado no SIGAA: o polo (grupo da turma na EaD) e os grupos de atividade.
// Turma sem grupos: todos juntos. A equipe aparece no topo da página, não aqui.
const props = defineProps({
    grupo: String, // polo de quem vê; recorta a lista no servidor
    subgrupo: String, // subgrupo do polo (dividido no AVA): o aluno vê só os colegas dele
    discente: Boolean,
    polos: { type: Array, default: () => [] },
    agrupamentos: { type: Array, default: () => [] },
    meus_grupos: { type: Array, default: () => [] },
    equipe: Array, // recebida junto, mostrada pela página no topo
    alunos: Array,
});

const temPolos = computed(() => props.polos.length > 0);
const temGruposAtividade = computed(() => props.agrupamentos.length > 0);

// Filtro de grupo: os grupos de atividade e, para quem vê a turma toda, os polos.
const SEM_GRUPO = '__sem_grupo';
const filtroGrupo = ref(null);
const opcoesGrupo = computed(() => [
    ...(!props.grupo ? props.polos.map((p) => ({ rotulo: `Polo ${p}`, valor: `polo:${p}` })) : []),
    ...props.agrupamentos.flatMap((ag) => ag.grupos.map((g) => ({ rotulo: g, valor: `grupo:${g}` }))),
    // "Sem grupo" só para a equipe: para o aluno não faz sentido.
    ...(temGruposAtividade.value && !props.discente ? [{ rotulo: 'Sem grupo', valor: SEM_GRUPO }] : []),
]);
const noFiltro = (a) => {
    const f = filtroGrupo.value;
    if (!f) return true;
    if (f === SEM_GRUPO) return !a.grupos.length;
    if (f.startsWith('polo:')) return a.polo === f.slice(5);
    return a.grupos.includes(f.slice(6));
};

// A que grupo pertence a lista que está na tela.
const tituloLista = computed(() => {
    const f = filtroGrupo.value;
    if (f === SEM_GRUPO) return 'Alunos sem grupo';
    if (f?.startsWith('polo:')) return `Alunos do polo ${f.slice(5)}`;
    if (f?.startsWith('grupo:')) return f.slice(6); // o nome do grupo já diz o que é ("Equipe 1", "Grupo A")
    if (props.subgrupo) return `Alunos de ${props.subgrupo}`;
    if (props.grupo) return `Alunos do polo ${props.grupo}`;
    return temPolos.value || temGruposAtividade.value ? 'Todos os alunos' : 'Alunos';
});

const busca = ref('');
const alunosVisiveis = computed(() => {
    const termo = busca.value.trim().toLocaleLowerCase('pt-BR');
    return props.alunos.filter((a) => noFiltro(a) && (!termo || a.nome.toLocaleLowerCase('pt-BR').includes(termo)));
});

// Turma grande: páginas de 10 com a navegação no topo, para não rolar a tela; busca e filtro voltam à 1ª página.
const porPagina = ref(10);
const inicio = ref(0);
watch([busca, filtroGrupo], () => (inicio.value = 0));
const alunosDaPagina = computed(() => alunosVisiveis.value.slice(inicio.value, inicio.value + porPagina.value));
const paginas = computed(() => Math.max(1, Math.ceil(alunosVisiveis.value.length / porPagina.value)));
const paginaAtual = computed(() => Math.floor(inicio.value / porPagina.value) + 1);
const mudarPagina = (e) => {
    inicio.value = e.first;
    porPagina.value = e.rows;
};
</script>

<template>
    <div class="flex flex-wrap items-end gap-x-4 gap-y-3 mb-4">
        <div class="min-w-[14rem] flex-1 max-w-sm">
            <label for="busca-participante" class="sr-only">Buscar aluno</label>
            <InputText id="busca-participante" v-model="busca" type="search" placeholder="Buscar aluno pelo nome" fluid />
        </div>
        <div v-if="opcoesGrupo.length" class="grid gap-1">
            <label for="filtro-grupo" class="text-xs font-medium texto-2">Grupo</label>
            <Select input-id="filtro-grupo" v-model="filtroGrupo" :options="opcoesGrupo" option-label="rotulo" option-value="valor" placeholder="Todos os grupos" show-clear class="w-56 max-w-full" />
        </div>
    </div>

    <!-- De onde vêm os grupos: o polo de quem vê e os grupos de atividade montados no SIGAA. -->
    <ul class="mb-4 space-y-1 text-sm texto-2">
        <li v-if="grupo">
            Seu polo: <b class="font-medium">{{ grupo }}</b><template v-if="subgrupo"> · {{ discente ? 'seu grupo' : 'subgrupo' }}: <b class="font-medium">{{ subgrupo }}</b></template>
            <span class="texto-3"> · {{ discente ? `você vê os colegas do seu ${subgrupo ? 'grupo' : 'polo'}` : `você vê os alunos do seu ${subgrupo ? 'subgrupo' : 'polo'}` }}</span>
        </li>
        <li v-if="temPolos && !grupo">Polos: {{ polos.join(', ') }}</li>
        <li v-for="ag in agrupamentos" :key="ag.nome">
            <b class="font-medium">{{ ag.nome }}</b>: {{ ag.grupos.join(', ') }}
            <span v-if="ag.atividades.length" class="texto-3"> · {{ ag.atividades.length === 1 ? 'na atividade' : 'nas atividades' }} {{ ag.atividades.map((t) => `“${t}”`).join(', ') }}</span>
            <template v-if="discente && meus_grupos.length"> · <b class="font-medium">seu grupo: {{ meus_grupos.join(', ') }}</b></template>
        </li>
        <li v-if="!discente && !grupo && !temPolos && !temGruposAtividade" class="texto-3">Turma sem grupos: todos os alunos trabalham juntos.</li>
    </ul>

    <section class="painel" aria-labelledby="titulo-alunos">
        <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-2 px-5 pt-4 pb-2">
            <h2 id="titulo-alunos" class="font-semibold">{{ tituloLista }} <span class="font-normal texto-3 numero">· {{ alunosVisiveis.length }}</span></h2>
            <!-- Navegação no topo da lista: troca de página sem rolar até o fim. -->
            <div v-if="alunosVisiveis.length > 10" class="flex flex-wrap items-center gap-x-2">
                <span class="text-xs texto-3 numero" aria-live="polite">Página {{ paginaAtual }} de {{ paginas }} · {{ inicio + 1 }}–{{ Math.min(inicio + porPagina, alunosVisiveis.length) }}</span>
                <Paginator
                    :first="inicio"
                    :rows="porPagina"
                    :total-records="alunosVisiveis.length"
                    :rows-per-page-options="[10, 25, 50]"
                    template="PrevPageLink PageLinks NextPageLink RowsPerPageDropdown"
                    :page-link-size="3"
                    class="paginador-compacto"
                    :pt="{ root: { 'aria-label': 'Páginas da lista de alunos' } }"
                    @page="mudarPagina"
                />
            </div>
        </div>
        <ul v-if="alunosVisiveis.length" class="divisoria">
            <li v-for="a in alunosDaPagina" :key="a.matricula ?? a.nome" class="flex flex-wrap items-center gap-x-3 gap-y-1 px-5 py-2.5">
                <Pessoa :nome="a.nome" papel="discente" :rotulo="a.matricula ?? ''" pequeno class="flex-1 min-w-[12rem]" />
                <!-- O polo só aparece quando a lista mistura polos (quem vê a turma toda). -->
                <span v-if="temPolos && !grupo && a.polo" class="text-xs texto-2 shrink-0">Polo {{ a.polo }}</span>
                <span v-for="g in a.grupos" :key="g" class="etiqueta-grupo shrink-0">{{ g }}</span>
                <Tag v-if="a.voce" value="Você" severity="secondary" class="shrink-0" />
            </li>
        </ul>
        <p v-else class="px-5 pb-5 text-sm texto-3">Nenhum aluno com esse nome neste grupo.</p>
        <p class="px-5 py-3 text-xs texto-3 border-t border-[var(--ava-borda)]">
            {{ plural(alunos.length, 'aluno', 'alunos') }}<template v-if="grupo"> no polo {{ grupo }}</template>. <template v-if="discente">A turma e os grupos vêm do SIGAA.</template><template v-else>Turma, alunos e grupos são montados no SIGAA; quem muda alguém de grupo faz isso lá, e o AVA mostra no próximo acesso.</template>
        </p>
    </section>
</template>

<style scoped>
.etiqueta-grupo {
    padding: 0.0625rem 0.5rem;
    border: 1px solid var(--ava-borda);
    border-radius: 999px;
    font-size: 0.75rem;
    color: var(--ava-texto-2);
}
.paginador-compacto {
    padding: 0;
    background: transparent;
}
</style>
