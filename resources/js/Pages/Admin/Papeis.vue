<script setup>
import { computed, ref, watch } from 'vue';
import Icone from '@/Components/ds/Icone.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import Button from '@/Components/ds/Button.vue';
import Checkbox from '@/Components/ds/Checkbox.vue';
import InputText from '@/Components/ds/InputText.vue';
import Message from '@/Components/ds/Message.vue';
import SelectButton from '@/Components/ds/SelectButton.vue';
import Tag from '@/Components/ds/Tag.vue';
import Textarea from '@/Components/ds/Textarea.vue';
import ToggleSwitch from '@/Components/ds/ToggleSwitch.vue';
import { plural } from '@/formato';

// Papéis e permissões (como "Definir papéis" no Moodle). Aluno e professor vêm do SIGAA; os outros papéis
// vieram do Moodle UAB e podem ser ajustados, criados ou desativados aqui.
const props = defineProps({
    papeis: Array,
    permissoes: Object, // chave => {rotulo, moodle}
    escopos: Object,
});

const page = usePage();
const escolhido = ref(page.props.flash?.papel_novo ?? props.papeis[0]?.chave ?? null);
const papel = computed(() => props.papeis.find((p) => p.chave === escolhido.value) ?? null);
const novo = ref(false);
const vazio = () => ({ nome: '', descricao: '', escopo: 'turma', aparece_para_aluno: false, ativo: true, permissoes: ['participantes', 'acompanhamento', 'conversa_equipe'] });
const form = useForm(vazio());
const carregar = () => {
    const p = papel.value;
    const dados = novo.value || !p ? vazio() : { nome: p.nome, descricao: p.descricao ?? '', escopo: p.escopo, aparece_para_aluno: p.aparece_para_aluno, ativo: p.ativo, permissoes: [...p.permissoes] };
    form.defaults(dados);
    form.reset();
    form.clearErrors();
};
watch([escolhido, novo, () => props.papeis], carregar, { immediate: true });

const escolher = (chave) => { novo.value = false; escolhido.value = chave; };
const criar = () => { novo.value = true; };
const salvar = () => (novo.value
    ? form.post('/admin/papeis', { preserveScroll: true, onSuccess: () => { novo.value = false; escolhido.value = page.props.flash?.papel_novo ?? escolhido.value; } })
    : form.put(`/admin/papeis/${papel.value.id}`, { preserveScroll: true }));

const opcoesEscopo = computed(() => Object.entries(props.escopos).map(([valor, rotulo]) => ({ valor, rotulo })));
const escopoAjuda = { curso: 'Vinculado ao curso: entra em todas as turmas dele.', polo: 'Vinculado a um polo: entra nas turmas do curso que têm esse polo.', turma: 'Vinculado a uma turma (na EaD, pode ser só um polo dela).' };
const todasPermissoes = Object.keys(props.permissoes);
</script>

<template>
    <Head title="Papéis e permissões" />

    <nav class="text-xs text-muted-foreground mb-3" aria-label="Caminho"><Link href="/admin" class="text-muted-foreground">Administração</Link> / <span class="text-muted-foreground">Papéis e permissões</span></nav>

    <header class="flex flex-wrap items-start justify-between gap-4 mb-5">
        <div class="space-y-1 max-w-prose">
            <h1 class="text-2xl font-semibold tracking-tight">Papéis e permissões</h1>
            <p class="text-sm text-muted-foreground">O que cada papel pode fazer nas turmas. Os papéis iniciais vieram do Moodle UAB, com as permissões de lá. Quem tem cada papel fica em <Link href="/admin/equipe">Equipe dos cursos</Link>.</p>
        </div>
        <Button label="Novo papel" icon="plus" size="small" @click="criar" />
    </header>

    <div class="grid gap-4 lg:grid-cols-[18rem_minmax(0,1fr)] items-start">
        <nav class="painel p-2 space-y-0.5" aria-label="Papéis">
            <p class="px-2 pt-1 pb-1 text-xs font-semibold text-muted-foreground">Vêm do SIGAA</p>
            <div class="item-papel fixo"><span class="min-w-0"><b class="block">Professor</b><span class="text-xs text-muted-foreground">regente da turma · todas as permissões</span></span><Icone nome="lock" class="text-muted-foreground" /></div>
            <div class="item-papel fixo"><span class="min-w-0"><b class="block">Aluno</b><span class="text-xs text-muted-foreground">matriculado na turma</span></span><Icone nome="lock" class="text-muted-foreground" /></div>
            <p class="px-2 pt-3 pb-1 text-xs font-semibold text-muted-foreground">Definidos no AVA</p>
            <button v-for="p in papeis" :key="p.chave" type="button" class="item-papel" :class="{ ativo: !novo && escolhido === p.chave, desativado: !p.ativo }" :aria-current="!novo && escolhido === p.chave ? 'true' : undefined" @click="escolher(p.chave)">
                <span class="min-w-0 text-left">
                    <b class="block">{{ p.nome }}</b>
                    <span class="text-xs text-muted-foreground">{{ plural(p.permissoes.length, 'permissão', 'permissões') }} · {{ escopos[p.escopo].toLowerCase() }}<template v-if="p.vinculos"> · {{ plural(p.vinculos, 'pessoa', 'pessoas') }}</template></span>
                </span>
                <Tag v-if="!p.ativo" value="Desativado" severity="secondary" />
            </button>
        </nav>

        <form class="painel p-5 space-y-5 min-w-0" :aria-label="novo ? 'Novo papel' : `Editar ${papel?.nome}`" @submit.prevent="salvar">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h2 class="text-base font-semibold">{{ novo ? 'Novo papel' : papel?.nome }}</h2>
                <span v-if="!novo && papel?.origem_moodle" class="text-xs text-muted-foreground">No Moodle UAB: <code class="codigo">{{ papel.origem_moodle }}</code></span>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="space-y-1">
                    <label for="nome" class="font-medium">Nome</label>
                    <InputText id="nome" v-model="form.nome" fluid :invalid="!!form.errors.nome" />
                    <Message v-if="form.errors.nome" severity="error" size="small" variant="simple">{{ form.errors.nome }}</Message>
                </div>
                <div class="space-y-1">
                    <span id="escopo-rotulo" class="font-medium block">Vínculo por</span>
                    <SelectButton v-model="form.escopo" :options="opcoesEscopo" option-label="rotulo" option-value="valor" aria-labelledby="escopo-rotulo" />
                    <p class="text-xs text-muted-foreground">{{ escopoAjuda[form.escopo] }}</p>
                </div>
                <div class="space-y-1 sm:col-span-2">
                    <label for="descricao" class="font-medium">Descrição</label>
                    <Textarea id="descricao" v-model="form.descricao" rows="2" fluid maxlength="300" />
                </div>
            </div>

            <fieldset class="space-y-2">
                <legend class="font-medium mb-1">Permissões</legend>
                <div class="flex flex-wrap gap-2 text-xs">
                    <button type="button" class="link-acao" @click="form.permissoes = [...todasPermissoes]">Marcar todas</button>
                    <span class="text-muted-foreground" aria-hidden="true">·</span>
                    <button type="button" class="link-acao" @click="form.permissoes = []">Desmarcar todas</button>
                </div>
                <ul class="divisoria">
                    <li v-for="(p, chave) in permissoes" :key="chave" class="flex items-start gap-3 py-2">
                        <Checkbox v-model="form.permissoes" :value="chave" :input-id="`perm-${chave}`" class="mt-0.5" />
                        <label :for="`perm-${chave}`" class="min-w-0 cursor-pointer">
                            <span class="block text-sm">{{ p.rotulo }}</span>
                            <span class="block text-xs text-muted-foreground">Moodle: {{ p.moodle }}</span>
                        </label>
                    </li>
                </ul>
            </fieldset>

            <div class="grid gap-3 sm:grid-cols-2">
                <label class="flex items-center gap-3">
                    <ToggleSwitch v-model="form.aparece_para_aluno" input-id="aluno" class="shrink-0" />
                    <span><span class="font-medium">Aparece para o aluno</span><span class="block text-xs text-muted-foreground">Na equipe da turma, como o intérprete e a monitoria.</span></span>
                </label>
                <label class="flex items-center gap-3">
                    <ToggleSwitch v-model="form.ativo" input-id="ativo" class="shrink-0" />
                    <span><span class="font-medium">Ativo</span><span class="block text-xs text-muted-foreground">Desativado, quem tem o papel perde as permissões e o papel não aparece para novos vínculos.</span></span>
                </label>
            </div>

            <div class="flex flex-wrap items-center gap-3 border-t border-border pt-4">
                <Button type="submit" :label="novo ? 'Criar papel' : 'Salvar papel'" :loading="form.processing" :disabled="!novo && !form.isDirty" />
                <Button v-if="novo" label="Cancelar" text severity="secondary" @click="novo = false" />
                <span v-if="!novo && papel?.vinculos" class="text-xs text-muted-foreground">Vale para {{ plural(papel.vinculos, 'pessoa vinculada', 'pessoas vinculadas') }}.</span>
            </div>
        </form>
    </div>
</template>

<style scoped>
.item-papel {
    display: flex;
    width: 100%;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    padding: 0.5rem 0.65rem;
    border: 0;
    border-radius: var(--radius-md);
    background: none;
    font: inherit;
    font-size: 0.85rem;
    color: inherit;
    cursor: pointer;
}
.item-papel:hover {
    background: var(--muted);
}
.item-papel.ativo {
    background: var(--accent);
    color: var(--accent-foreground);
}
.item-papel.fixo {
    cursor: default;
}
.item-papel.fixo:hover {
    background: none;
}
.item-papel.desativado b {
    color: var(--muted-foreground);
}
.link-acao {
    min-height: 1.5rem;
    border: 0;
    background: none;
    padding: 0;
    font: inherit;
    color: var(--accent-foreground);
    text-decoration: underline;
    cursor: pointer;
}
</style>
