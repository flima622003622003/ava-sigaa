<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Dialog from 'primevue/dialog';
import InputText from 'primevue/inputtext';
import Message from 'primevue/message';
import MultiSelect from 'primevue/multiselect';
import Select from 'primevue/select';

// Polo grande dividido entre mediadores (SLZ1, SLZ2…). O SIGAA separa a turma por polo, mas não divide o polo:
// isso fica no AVA. Cada mediação passa a ver, notar e registrar presença só dos alunos do seu subgrupo.
const props = defineProps({ turmas: Array });

const dialogo = ref(false);
const contexto = ref(null); // { turma, polo }
const editando = ref(null);
const form = useForm({ turma_id: '', polo: '', nome: '', mediador_login: null, alunos: [] });

const nomeAluno = (p, m) => p.alunos.find((a) => a.matricula === m)?.nome ?? m;
const nomeMediador = (p, login) => p.mediadores.find((d) => d.login === login)?.nome;
const semSubgrupo = (p) => p.alunos.filter((a) => !p.subgrupos.some((s) => s.alunos.includes(a.matricula)));
// No diálogo: os alunos do polo que ainda não estão em outro subgrupo (mais os deste, ao editar).
const opcoesAlunos = computed(() => {
    if (!contexto.value) return [];
    const p = contexto.value.polo;
    const ocupados = p.subgrupos.filter((s) => s.id !== editando.value?.id).flatMap((s) => s.alunos);
    return p.alunos.filter((a) => !ocupados.includes(a.matricula));
});

const abrir = (turma, polo, subgrupo = null) => {
    contexto.value = { turma, polo };
    editando.value = subgrupo;
    form.clearErrors();
    form.turma_id = turma.id;
    form.polo = polo.polo;
    form.nome = subgrupo?.nome ?? `${polo.polo} ${polo.subgrupos.length + 1}`;
    form.mediador_login = subgrupo?.mediador_login ?? null;
    form.alunos = subgrupo ? [...subgrupo.alunos] : [];
    dialogo.value = true;
};
const salvar = () => {
    const opcoes = { preserveScroll: true, onSuccess: () => (dialogo.value = false) };
    editando.value ? form.put(`/admin/subgrupos/${editando.value.id}`, opcoes) : form.post('/admin/subgrupos', opcoes);
};
const remover = (s) => router.delete(`/admin/subgrupos/${s.id}`, { preserveScroll: true });
</script>

<template>
    <Head title="Subgrupos de polo" />

    <nav class="text-xs texto-3 mb-3" aria-label="Caminho"><Link href="/admin" class="texto-3">Administração</Link> / <span class="texto-2">Subgrupos de polo</span></nav>

    <header class="mb-6 space-y-1">
        <h1 class="text-2xl font-semibold tracking-tight">Subgrupos de polo</h1>
        <p class="texto-3 max-w-prose">
            Quando um polo tem mais de uma mediação, divida os alunos aqui (como os grupos SLZ1 e SLZ2 do Moodle). Cada mediação passa a ver,
            lançar notas e registrar presença só dos alunos do seu subgrupo. A turma e o polo continuam vindo do SIGAA.
        </p>
    </header>

    <p v-if="!turmas.length" class="painel p-8 text-center texto-3">Nenhuma turma com polos neste período.</p>

    <section v-for="t in turmas" :key="t.id" class="painel p-5 mb-5 space-y-4" :aria-labelledby="`turma-${t.id}`">
        <h2 :id="`turma-${t.id}`" class="font-semibold"><span class="codigo">{{ t.codigo }}</span> {{ t.nome }} <span class="font-normal text-sm texto-3">· {{ t.curso }}</span></h2>

        <div v-for="p in t.polos" :key="p.polo" class="rounded-lg border border-[var(--ava-borda)] p-4 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="font-medium">Polo {{ p.polo }}</h3>
                    <p class="text-xs texto-3">{{ p.alunos.length }} alunos · mediação no SIGAA: {{ p.mediadores.map((d) => d.nome).join(', ') || 'nenhuma' }}</p>
                </div>
                <Button label="Criar subgrupo" icon="pi pi-plus" size="small" outlined :aria-label="`Criar subgrupo no polo ${p.polo}`" :disabled="!semSubgrupo(p).length" @click="abrir(t, p)" />
            </div>

            <p v-if="!p.subgrupos.length" class="text-sm texto-3">Sem subgrupos: toda a mediação do polo vê os {{ p.alunos.length }} alunos.</p>
            <ul v-else class="divisoria">
                <li v-for="s in p.subgrupos" :key="s.id" class="flex flex-wrap items-start gap-3 py-3">
                    <div class="min-w-[12rem] flex-1">
                        <p class="font-medium">{{ s.nome }} <span class="font-normal text-sm texto-2">· {{ nomeMediador(p, s.mediador_login) ?? 'sem mediação' }}</span></p>
                        <p class="text-xs texto-3">{{ s.alunos.map((m) => nomeAluno(p, m)).join(', ') }}</p>
                    </div>
                    <Button label="Editar" size="small" text :aria-label="`Editar subgrupo ${s.nome}`" @click="abrir(t, p, s)" />
                    <Button icon="pi pi-trash" size="small" text severity="danger" :aria-label="`Remover subgrupo ${s.nome}`" @click="remover(s)" />
                </li>
            </ul>
            <p v-if="p.subgrupos.length && semSubgrupo(p).length" class="text-xs text-[var(--ava-aviso)]">
                Sem subgrupo: {{ semSubgrupo(p).map((a) => a.nome).join(', ') }}. Só quem vê o polo inteiro acompanha esses alunos.
            </p>
        </div>
    </section>

    <Dialog v-model:visible="dialogo" modal :header="editando ? `Editar ${editando.nome}` : `Novo subgrupo · polo ${contexto?.polo.polo}`" class="w-[min(32rem,calc(100vw-2rem))]">
        <form class="space-y-4" @submit.prevent="salvar">
            <div class="space-y-1">
                <label for="sub-nome" class="font-medium">Nome</label>
                <InputText id="sub-nome" v-model="form.nome" fluid :invalid="!!form.errors.nome" placeholder="Ex.: SLZ1" />
                <Message v-if="form.errors.nome" severity="error" size="small" variant="simple">{{ form.errors.nome }}</Message>
            </div>
            <div class="space-y-1">
                <label for="sub-mediador" class="font-medium">Mediação</label>
                <Select input-id="sub-mediador" v-model="form.mediador_login" :options="contexto?.polo.mediadores ?? []" option-label="nome" option-value="login" placeholder="Escolha a mediação" show-clear fluid :invalid="!!form.errors.mediador_login" />
                <Message v-if="form.errors.mediador_login" severity="error" size="small" variant="simple">{{ form.errors.mediador_login }}</Message>
            </div>
            <div class="space-y-1">
                <label for="sub-alunos" class="font-medium">Alunos</label>
                <MultiSelect input-id="sub-alunos" v-model="form.alunos" :options="opcoesAlunos" option-label="nome" option-value="matricula" filter placeholder="Escolha os alunos" display="chip" fluid :invalid="!!Object.keys(form.errors).some((k) => k.startsWith('alunos'))" />
                <Message v-if="Object.keys(form.errors).some((k) => k.startsWith('alunos'))" severity="error" size="small" variant="simple">{{ form.errors.alunos ?? Object.entries(form.errors).find(([k]) => k.startsWith('alunos.'))?.[1] }}</Message>
            </div>
            <div class="flex justify-end gap-2">
                <Button label="Cancelar" text severity="secondary" @click="dialogo = false" />
                <Button type="submit" label="Salvar" :loading="form.processing" />
            </div>
        </form>
    </Dialog>
</template>
