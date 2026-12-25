<script setup>
import { ref } from 'vue';
import Icone from '@/Components/ds/Icone.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import Button from '@/Components/ds/Button.vue';
import Dialog from '@/Components/ds/Dialog.vue';
import InputText from '@/Components/ds/InputText.vue';
import Message from '@/Components/ds/Message.vue';
import { RadioGroup, RadioGroupItem } from '@/Components/ui/radio-group';
import Select from '@/Components/ds/Select.vue';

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
// Mostrar para: todos, os presenciais, os a distância (UAB) ou um curso.
const opcoesPara = [
    { valor: 'todos', rotulo: 'Todos os alunos' },
    { valor: 'presencial', rotulo: 'Cursos presenciais' },
    { valor: 'ead', rotulo: 'Cursos a distância (UAB)' },
    { valor: 'curso', rotulo: 'Um curso' },
];
const paraDe = (l) => (l.curso_codigo ? 'curso' : l.tipo_oferta ?? 'todos');
const valePara = (l) => ({ todos: 'Todos os alunos', presencial: 'Cursos presenciais', ead: 'Cursos a distância (UAB)' })[paraDe(l)] ?? props.cursos.find((c) => c.codigo === l.curso_codigo)?.nome ?? l.curso_codigo;

const dialogo = ref(false);
const editando = ref(null);
const vazio = { rotulo: '', url: 'https://', icone: 'pi pi-link', para: 'todos', curso_codigo: null };
const form = useForm({ ...vazio });

const abrir = (link = null) => {
    editando.value = link;
    form.clearErrors();
    form.defaults(link ? { rotulo: link.rotulo, url: link.url, icone: link.icone, para: paraDe(link), curso_codigo: link.curso_codigo } : { ...vazio });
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

    <nav class="text-xs text-muted-foreground mb-3" aria-label="Caminho"><Link href="/admin" class="text-muted-foreground">Administração</Link> / <span class="text-muted-foreground">Apoio ao estudante</span></nav>

    <header class="flex flex-wrap items-start justify-between gap-4 mb-6">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">Apoio ao estudante</h1>
            <p class="text-muted-foreground max-w-prose">Links que aparecem no Início do aluno: acessibilidade, monitoria, nivelamento, atendimento psicopedagógico e o que mais o curso oferecer (IACG 1.12).</p>
        </div>
        <Button label="Incluir link" icon="plus" size="small" @click="abrir()" />
    </header>

    <div class="painel">
        <ul v-if="links.length" class="divisoria">
            <li v-for="l in links" :key="l.id" class="flex flex-wrap items-center gap-3 px-4 py-3">
                <Icone :nome="l.icone" class="text-muted-foreground" />
                <div class="flex-1 min-w-[12rem]">
                    <div class="font-medium">{{ l.rotulo }}</div>
                    <div class="text-xs text-muted-foreground truncate">{{ l.url }}</div>
                </div>
                <span class="etiqueta-modalidade">Vale para: {{ valePara(l) }}</span>
                <Button label="Editar" size="small" text :aria-label="`Editar ${l.rotulo}`" @click="abrir(l)" />
                <Button icon="trash" size="small" text severity="danger" :aria-label="`Remover ${l.rotulo}`" @click="remover(l)" />
            </li>
        </ul>
        <p v-else class="py-8 text-center text-muted-foreground">Nenhum link cadastrado. O quadro "Apoio ao estudante" fica oculto para os alunos.</p>
    </div>

    <Dialog v-model:visible="dialogo" :header="editando ? 'Editar link' : 'Incluir link'" class="w-[min(30rem,calc(100vw-2rem))]">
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
            <div class="space-y-1">
                <label for="icone" class="font-medium">Ícone</label>
                <Select input-id="icone" v-model="form.icone" :options="icones" option-label="rotulo" option-value="valor" fluid>
                    <template #option="{ option }"><Icone :nome="option.valor" class="mr-2" />{{ option.rotulo }}</template>
                </Select>
            </div>
            <fieldset class="space-y-2">
                <legend class="font-medium mb-1">Mostrar para</legend>
                <RadioGroup v-model="form.para" name="para" aria-label="Mostrar para">
                    <div v-for="o in opcoesPara" :key="o.valor" class="flex items-center gap-2">
                        <RadioGroupItem :id="`para-${o.valor}`" :value="o.valor" /><label :for="`para-${o.valor}`">{{ o.rotulo }}</label>
                    </div>
                </RadioGroup>
                <div v-if="form.para === 'curso'" class="pl-7 space-y-1">
                    <label for="curso" class="sr-only">Curso</label>
                    <Select input-id="curso" v-model="form.curso_codigo" :options="cursos" option-label="nome" option-value="codigo" placeholder="Escolha o curso" fluid :invalid="!!form.errors.curso_codigo" />
                    <Message v-if="form.errors.curso_codigo" severity="error" size="small" variant="simple">{{ form.errors.curso_codigo }}</Message>
                </div>
                <p class="text-xs text-muted-foreground">O tipo de cada curso (presencial ou a distância) vem da configuração do curso no painel.</p>
            </fieldset>
            <div class="flex justify-end gap-2">
                <Button label="Cancelar" text severity="secondary" @click="dialogo = false" />
                <Button type="submit" label="Salvar" :loading="form.processing" />
            </div>
        </form>
    </Dialog>
</template>
