<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import Select from 'primevue/select';
import Tag from 'primevue/tag';

// Administração › Ver como (suporte, como o "Acessar como" do Moodle): procurar qualquer pessoa pelo nome e ver o
// AVA como ela — aluno, professor, mediação, coordenação, apoio. Nada é gravado nesse modo.
const props = defineProps({ q: String, curso: String, cursos: Array, papel: String, papeis: Array, pessoas: Array, mais: Boolean });

const busca = ref(props.q ?? '');
const curso = ref(props.curso ?? null);
const papel = ref(props.papel ?? null);
// Nome (2 letras ou mais), curso e papel, em qualquer combinação.
const buscar = () => {
    const q = busca.value.trim();
    if (q.length < 2 && !curso.value && !papel.value) return;
    router.get('/admin/ver-como', { ...(q.length >= 2 ? { q } : {}), ...(curso.value ? { curso: curso.value } : {}), ...(papel.value ? { papel: papel.value } : {}) }, { preserveState: true });
};
const verComo = (p) => router.post('/admin/ver-como', { login: p.login, matricula: p.matricula, q: props.q, curso: props.curso, papel: props.papel });
const limpar = () => {
    busca.value = '';
    curso.value = null;
    papel.value = null;
    router.get('/admin/ver-como');
};
const nomePapel = (valor) => props.papeis.find((p) => p.valor === valor)?.rotulo;
const nomeCurso = (codigo) => props.cursos.find((c) => c.codigo === codigo)?.nome;
const cor = { discente: 'info', docente: 'success', tecnico: 'secondary' };
</script>

<template>
    <Head title="Ver como" />

    <nav class="text-xs texto-3 mb-3" aria-label="Caminho"><Link href="/admin" class="texto-3">Administração</Link> / <span class="texto-2">Ver como</span></nav>

    <header class="mb-5 space-y-1 max-w-prose">
        <h1 class="text-xl font-semibold">Ver como</h1>
        <p class="text-sm texto-3">Para dar suporte: procure a pessoa pelo nome e veja o AVA exatamente como ela vê, com as turmas, os papéis e os dados dela. Vale para alunos, professores, mediação, coordenações e apoio. Nada é gravado nesse modo.</p>
    </header>

    <section class="painel p-4 space-y-4 max-w-5xl" aria-labelledby="busca-titulo">
        <h2 id="busca-titulo" class="sr-only">Buscar pessoa</h2>
        <form role="search" class="grid gap-2 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_14rem_16rem_auto] sm:items-end" @submit.prevent="buscar">
            <div class="space-y-1">
                <label for="busca-pessoa" class="text-sm font-medium">Nome, login ou matrícula</label>
                <InputText id="busca-pessoa" v-model="busca" type="search" placeholder="Ex.: Marina, joao.silva, 2025200101" fluid autofocus />
            </div>
            <div class="space-y-1">
                <label for="curso-pessoa" class="text-sm font-medium">Curso</label>
                <Select input-id="curso-pessoa" v-model="curso" :options="cursos" option-label="nome" option-value="codigo" placeholder="Todos os cursos" show-clear fluid @update:model-value="buscar" />
            </div>
            <div class="space-y-1">
                <label for="papel-pessoa" class="text-sm font-medium">Papel</label>
                <Select input-id="papel-pessoa" v-model="papel" :options="papeis" option-label="rotulo" option-value="valor" placeholder="Todos os papéis" show-clear fluid @update:model-value="buscar" />
            </div>
            <Button type="submit" label="Buscar" icon="pi pi-search" />
        </form>

        <div v-if="q || curso || papel" class="flex flex-wrap items-center justify-between gap-2">
            <p class="text-sm texto-3" role="status">
                {{ pessoas.length ? `${pessoas.length}${mais ? '+' : ''} ${pessoas.length === 1 ? 'pessoa' : 'pessoas'}` : 'Ninguém encontrado' }}<template v-if="q"> para "{{ q }}"</template><template v-if="papel"> com o papel {{ nomePapel(papel) }}</template><template v-if="curso"> em {{ nomeCurso(curso) }}</template>.<template v-if="mais"> Refine pelo nome para ver as outras.</template>
            </p>
            <Button label="Limpar filtros" icon="pi pi-filter-slash" size="small" text @click="limpar" />
        </div>
        <ul v-if="pessoas.length" class="divisoria">
            <li v-for="p in pessoas" :key="p.login ?? p.matricula" class="flex flex-wrap items-center gap-3 py-2.5">
                <span class="flex-1 min-w-[14rem]">
                    <span class="flex flex-wrap items-center gap-2"><b>{{ p.nome }}</b><Tag :value="p.perfil_rotulo" :severity="cor[p.perfil] ?? 'secondary'" /></span>
                    <span class="block text-xs texto-3 numero">
                        {{ [p.login, p.matricula, p.curso_nome, p.polo ? `polo ${p.polo}` : null].filter(Boolean).join(' · ') }}
                    </span>
                    <span v-if="p.papeis.length" class="block text-xs texto-2">No AVA: {{ p.papeis.join('; ') }}</span>
                </span>
                <Button label="Ver como" icon="pi pi-eye" size="small" outlined :aria-label="`Ver o AVA como ${p.nome}`" @click="verComo(p)" />
            </li>
        </ul>
    </section>
</template>
