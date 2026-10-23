<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import Select from 'primevue/select';

// Administração › Ver como aluno (como o "Acessar como" do Moodle): escolher a turma e o aluno e ver a
// disciplina como ele vê. Nada é gravado nesse modo.
const props = defineProps({ cursos: Array, turma: String, alunos: Array });

const turmas = computed(() => props.cursos.flatMap((c) => c.turmas.map((t) => ({ ...t, grupo: c.nome }))));
const turmaId = ref(props.turma);
const escolherTurma = (id) => router.get('/admin/ver-como-aluno', id ? { turma: id } : {}, { preserveState: false });
const busca = ref('');
const lista = computed(() => {
    const q = busca.value.trim().toLowerCase();
    return q ? props.alunos.filter((a) => `${a.nome} ${a.matricula}`.toLowerCase().includes(q)) : props.alunos;
});
const verComo = (a) => router.post(`/turmas/${turmaId.value}/ver-como-aluno`, { matricula: a.matricula });
</script>

<template>
    <Head title="Ver como aluno" />

    <nav class="text-xs texto-3 mb-3" aria-label="Caminho"><Link href="/admin" class="texto-3">Administração</Link> / <span class="texto-2">Ver como aluno</span></nav>

    <header class="mb-5 space-y-1 max-w-prose">
        <h1 class="text-xl font-semibold">Ver como aluno</h1>
        <p class="text-sm texto-3">Escolha a turma e o aluno para ver a disciplina exatamente como ele vê: as entregas, as notas e a frequência dele. Nada é gravado nesse modo. Por padrão só a administração usa; para um papel usar, marque "Ver a disciplina como um aluno escolhido" em <Link href="/admin/papeis">Papéis e permissões</Link>.</p>
    </header>

    <section class="painel p-4 space-y-4 max-w-3xl" aria-labelledby="escolha">
        <h2 id="escolha" class="sr-only">Escolher turma e aluno</h2>
        <div class="grid gap-3 sm:grid-cols-2">
            <div class="space-y-1">
                <label for="turma-vc" class="text-sm font-medium">Turma</label>
                <Select input-id="turma-vc" v-model="turmaId" :options="turmas" option-label="rotulo" option-value="id" option-group-label="grupo" placeholder="Escolha a turma" filter fluid @update:model-value="escolherTurma" />
            </div>
            <div v-if="alunos.length" class="space-y-1">
                <label for="busca-vc" class="text-sm font-medium">Buscar aluno</label>
                <InputText id="busca-vc" v-model="busca" type="search" placeholder="Nome ou matrícula" fluid />
            </div>
        </div>

        <ul v-if="lista.length" class="divisoria">
            <li v-for="a in lista" :key="a.matricula" class="flex flex-wrap items-center gap-3 py-2">
                <span class="flex-1 min-w-[12rem]"><span class="block font-medium">{{ a.nome }}</span><span class="block text-xs texto-3 numero">{{ a.matricula }}<template v-if="a.polo"> · polo {{ a.polo }}</template></span></span>
                <Button label="Ver como" icon="pi pi-eye" size="small" outlined :aria-label="`Ver a disciplina como ${a.nome}`" @click="verComo(a)" />
            </li>
        </ul>
        <p v-else-if="turma" class="text-sm texto-3">Nenhum aluno{{ busca ? ' com esse nome ou matrícula' : ' matriculado nesta turma' }}.</p>
    </section>
</template>
