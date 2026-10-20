<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Dialog from 'primevue/dialog';
import InputText from 'primevue/inputtext';
import Message from 'primevue/message';
import Select from 'primevue/select';
import Pessoa from '@/Components/Pessoa.vue';

const props = defineProps({ vinculos: Array, cursos: Array, cargos: Object });

const opcoesCargo = Object.entries(props.cargos).map(([valor, c]) => ({ valor, rotulo: c.rotulo }));
const escopoRotulo = { curso: 'todas as turmas do curso', polo: 'um polo', turma: 'uma turma' };
const porCurso = computed(() => props.cursos.map((c) => ({ ...c, vinculos: props.vinculos.filter((v) => v.curso_codigo === c.codigo) })));
const turmaRotulo = (curso, id) => curso.turmas.find((t) => t.id === id)?.rotulo ?? id;

const dialogo = ref(false);
const form = useForm({ login: '', cargo: 'coordenador_curso', curso_codigo: props.cursos[0]?.codigo, polo: null, turma_id: null });
const escopo = computed(() => props.cargos[form.cargo]?.escopo);
const curso = computed(() => props.cursos.find((c) => c.codigo === form.curso_codigo));
watch([() => form.cargo, () => form.curso_codigo], () => { form.polo = null; form.turma_id = null; });

const abrir = () => { form.reset(); form.clearErrors(); dialogo.value = true; };
const salvar = () => form.post('/admin/equipe', { preserveScroll: true, onSuccess: () => (dialogo.value = false) });
const remover = (v) => router.delete(`/admin/equipe/${v.id}`, { preserveScroll: true });
</script>

<template>
    <Head title="Equipe dos cursos" />

    <nav class="text-xs texto-3 mb-3" aria-label="Caminho"><Link href="/admin" class="texto-3">Administração</Link> / <span class="texto-2">Equipe dos cursos</span></nav>

    <header class="flex flex-wrap items-start justify-between gap-4 mb-6">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">Equipe dos cursos</h1>
            <p class="texto-3 max-w-prose">Pessoas que o SIGAA não vincula às turmas: coordenações, pedagogia, supervisão, secretaria, intérprete e monitoria. Professor, mediação e apoio no polo continuam vindo do SIGAA.</p>
        </div>
        <Button label="Vincular pessoa" icon="pi pi-plus" size="small" @click="abrir" />
    </header>

    <Message severity="secondary" class="mb-6">Exceção ao "tudo no SIGAA", decidida pela STED: o vínculo fica no AVA; a pessoa e o login vêm do LDAP/SIGAA.</Message>

    <div class="space-y-6">
        <section v-for="c in porCurso" :key="c.codigo" class="painel p-5" :aria-labelledby="`curso-${c.codigo}`">
            <h2 :id="`curso-${c.codigo}`" class="font-semibold">{{ c.nome }} <span class="codigo text-xs texto-3">{{ c.codigo }}</span></h2>
            <ul v-if="c.vinculos.length" class="divisoria mt-2">
                <li v-for="v in c.vinculos" :key="v.id" class="flex flex-wrap items-center gap-3 py-3">
                    <Pessoa :nome="v.nome" :papel="cargos[v.cargo].funcao" :rotulo="cargos[v.cargo].rotulo" />
                    <span class="flex-1 text-xs texto-3">{{ v.login }} · {{ v.polo ? `polo ${v.polo}` : v.turma_id ? turmaRotulo(c, v.turma_id) : 'todas as turmas do curso' }}</span>
                    <Button icon="pi pi-trash" size="small" text severity="danger" :aria-label="`Remover vínculo de ${v.nome}`" @click="remover(v)" />
                </li>
            </ul>
            <p v-else class="py-3 texto-3 text-sm">Ninguém vinculado além da equipe que vem do SIGAA.</p>
        </section>
    </div>

    <Dialog v-model:visible="dialogo" modal header="Vincular pessoa ao curso" class="w-[min(30rem,calc(100vw-2rem))]">
        <form class="space-y-4" @submit.prevent="salvar">
            <div class="space-y-1">
                <label for="login" class="font-medium">Login institucional</label>
                <InputText id="login" v-model="form.login" fluid autocomplete="off" placeholder="o mesmo usado no SIGAA" :invalid="!!form.errors.login" />
                <Message v-if="form.errors.login" severity="error" size="small" variant="simple">{{ form.errors.login }}</Message>
            </div>
            <div class="grid gap-4">
                <div class="space-y-1">
                    <label for="cargo" class="font-medium">Cargo</label>
                    <Select input-id="cargo" v-model="form.cargo" :options="opcoesCargo" option-label="rotulo" option-value="valor" fluid />
                    <p class="text-xs texto-3">Atua em {{ escopoRotulo[escopo] }}.</p>
                </div>
                <div class="space-y-1">
                    <label for="curso" class="font-medium">Curso</label>
                    <Select input-id="curso" v-model="form.curso_codigo" :options="cursos" option-label="nome" option-value="codigo" fluid />
                </div>
            </div>
            <div v-if="escopo === 'polo'" class="space-y-1">
                <label for="polo-v" class="font-medium">Polo</label>
                <Select input-id="polo-v" v-model="form.polo" :options="curso?.polos ?? []" fluid placeholder="Escolha o polo" :invalid="!!form.errors.polo" />
                <Message v-if="form.errors.polo" severity="error" size="small" variant="simple">{{ form.errors.polo }}</Message>
            </div>
            <div v-if="escopo === 'turma'" class="space-y-1">
                <label for="turma-v" class="font-medium">Turma</label>
                <Select input-id="turma-v" v-model="form.turma_id" :options="curso?.turmas ?? []" option-label="rotulo" option-value="id" fluid placeholder="Escolha a turma" :invalid="!!form.errors.turma_id" />
                <Message v-if="form.errors.turma_id" severity="error" size="small" variant="simple">{{ form.errors.turma_id }}</Message>
            </div>
            <div class="flex justify-end gap-2">
                <Button label="Cancelar" text severity="secondary" @click="dialogo = false" />
                <Button type="submit" label="Vincular" :loading="form.processing" />
            </div>
        </form>
    </Dialog>
</template>
