<script setup>
import { ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Dialog from 'primevue/dialog';
import InputText from 'primevue/inputtext';
import Message from 'primevue/message';
import Select from 'primevue/select';

const props = defineProps({ links: Array, cursos: Array });

const icones = [
    { valor: 'pi pi-heart', rotulo: 'Acessibilidade' },
    { valor: 'pi pi-users', rotulo: 'Monitoria' },
    { valor: 'pi pi-comment', rotulo: 'Atendimento' },
    { valor: 'pi pi-book', rotulo: 'Nivelamento' },
    { valor: 'pi pi-map-marker', rotulo: 'Polo' },
    { valor: 'pi pi-briefcase', rotulo: 'Estágio' },
    { valor: 'pi pi-globe', rotulo: 'Intercâmbio' },
    { valor: 'pi pi-link', rotulo: 'Outro' },
];
// Sem curso = vale para todos (o Select mostra isso como placeholder).
const opcoesCurso = props.cursos;
const nomeCurso = (codigo) => props.cursos.find((c) => c.codigo === codigo)?.nome ?? 'Todos os cursos';

const dialogo = ref(false);
const editando = ref(null);
const form = useForm({ rotulo: '', url: 'https://', icone: 'pi pi-link', curso_codigo: null });

const abrir = (link = null) => {
    editando.value = link;
    form.clearErrors();
    form.defaults(link ? { rotulo: link.rotulo, url: link.url, icone: link.icone, curso_codigo: link.curso_codigo } : { rotulo: '', url: 'https://', icone: 'pi pi-link', curso_codigo: null });
    form.reset();
    dialogo.value = true;
};
const salvar = () => {
    const opcoes = { preserveScroll: true, onSuccess: () => (dialogo.value = false) };
    editando.value ? form.put(`/admin/apoio/${editando.value.id}`, opcoes) : form.post('/admin/apoio', opcoes);
};
const remover = (link) => router.delete(`/admin/apoio/${link.id}`, { preserveScroll: true });
</script>

<template>
    <Head title="Apoio ao estudante" />

    <nav class="text-xs texto-3 mb-3" aria-label="Caminho"><Link href="/admin" class="texto-3">Administração</Link> / <span class="texto-2">Apoio ao estudante</span></nav>

    <header class="flex flex-wrap items-start justify-between gap-4 mb-6">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">Apoio ao estudante</h1>
            <p class="texto-3 max-w-prose">Links que aparecem no Início do aluno: acessibilidade, monitoria, nivelamento, atendimento psicopedagógico e o que mais o curso oferecer (IACG 1.12).</p>
        </div>
        <Button label="Incluir link" icon="pi pi-plus" size="small" @click="abrir()" />
    </header>

    <div class="painel">
        <ul v-if="links.length" class="divisoria">
            <li v-for="l in links" :key="l.id" class="flex flex-wrap items-center gap-3 px-4 py-3">
                <i :class="l.icone" class="texto-3" aria-hidden="true" />
                <div class="flex-1 min-w-[12rem]">
                    <div class="font-medium">{{ l.rotulo }}</div>
                    <div class="text-xs texto-3 truncate">{{ nomeCurso(l.curso_codigo) }} · {{ l.url }}</div>
                </div>
                <Button label="Editar" size="small" text @click="abrir(l)" />
                <Button icon="pi pi-trash" size="small" text severity="danger" :aria-label="`Remover ${l.rotulo}`" @click="remover(l)" />
            </li>
        </ul>
        <p v-else class="py-8 text-center texto-3">Nenhum link cadastrado. O quadro "Apoio ao estudante" fica oculto para os alunos.</p>
    </div>

    <Dialog v-model:visible="dialogo" modal :header="editando ? 'Editar link' : 'Incluir link'" class="w-[min(30rem,calc(100vw-2rem))]">
        <form class="space-y-4" @submit.prevent="salvar">
            <div class="space-y-1">
                <label for="rotulo" class="font-medium">Nome</label>
                <InputText id="rotulo" v-model="form.rotulo" fluid :invalid="!!form.errors.rotulo" placeholder="Ex.: Núcleo de acessibilidade" />
                <Message v-if="form.errors.rotulo" severity="error" size="small" variant="simple">{{ form.errors.rotulo }}</Message>
            </div>
            <div class="space-y-1">
                <label for="url" class="font-medium">Endereço</label>
                <InputText id="url" v-model="form.url" type="url" fluid :invalid="!!form.errors.url" />
                <Message v-if="form.errors.url" severity="error" size="small" variant="simple">{{ form.errors.url }}</Message>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="space-y-1">
                    <label for="icone" class="font-medium">Ícone</label>
                    <Select input-id="icone" v-model="form.icone" :options="icones" option-label="rotulo" option-value="valor" fluid>
                        <template #option="{ option }"><i :class="option.valor" class="mr-2" aria-hidden="true" />{{ option.rotulo }}</template>
                    </Select>
                </div>
                <div class="space-y-1">
                    <label for="curso" class="font-medium">Aparece para</label>
                    <Select input-id="curso" v-model="form.curso_codigo" :options="opcoesCurso" option-label="nome" option-value="codigo" placeholder="Todos os cursos" show-clear fluid />
                </div>
            </div>
            <div class="flex justify-end gap-2">
                <Button label="Cancelar" text severity="secondary" @click="dialogo = false" />
                <Button type="submit" label="Salvar" :loading="form.processing" />
            </div>
        </form>
    </Dialog>
</template>
