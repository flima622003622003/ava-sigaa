<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Message from 'primevue/message';
import Select from 'primevue/select';
import Tag from 'primevue/tag';
import Textarea from 'primevue/textarea';
import Pessoa from '@/Components/Pessoa.vue';
import { data, hora, papelRotulo, relativo } from '@/formato';

// Fórum avaliativo de uma atividade: o aluno conversa com o seu grupo; a equipe escolhe o grupo e acompanha.
const props = defineProps({
    turma: Object,
    atividade: Object,
    equipe: Boolean,
    pode_postar: Boolean,
    pode_iniciar: Boolean,
    encerrado: Boolean,
    bloqueio: String,
    posts: Array,
    meu_grupo: String,
    grupos: Array,
    grupo: String,
    unidade: Object,
});

const base = computed(() => `/disciplinas/${props.turma.id}/atividades/${props.atividade.id}/forum`);
const raizes = computed(() => props.posts.filter((p) => !p.resposta_a));
const respostas = (id) => props.posts.filter((p) => p.resposta_a === id);
const opcoesGrupo = computed(() => [{ valor: null, rotulo: 'Todos os meus grupos' }, ...props.grupos.map((g) => ({ valor: g.nome, rotulo: `${g.nome} · ${g.postagens} ${g.postagens === 1 ? 'postagem' : 'postagens'}` }))]);
const trocarGrupo = (g) => router.get(base.value, g ? { grupo: g } : {}, { preserveScroll: true, preserveState: false });

const nova = useForm({ texto: '', resposta_a: null });
const resposta = useForm({ texto: '', resposta_a: null });
const respondendo = ref(null);
const enviar = (form, depois) => form.post(base.value, { preserveScroll: true, onSuccess: () => { form.reset(); depois?.(); } });
const abrirResposta = (id) => { respondendo.value = id; resposta.reset(); resposta.resposta_a = id; };
</script>

<template>
    <Head :title="`${atividade.titulo} · ${turma.codigo}`" />

    <nav class="text-xs texto-3 mb-4" aria-label="Caminho">
        <Link href="/" class="texto-3">Início</Link> /
        <Link :href="`/disciplinas/${turma.id}`" class="texto-3">{{ turma.codigo }}</Link>
        <template v-if="unidade"> / <Link :href="`/disciplinas/${turma.id}/aulas/${unidade.id}?item=${unidade.itens.find((i) => i.atividade_id === atividade.id)?.id}`" class="texto-3">{{ unidade.titulo }}</Link></template>
        / <span class="texto-2">Fórum</span>
    </nav>

    <div class="max-w-3xl space-y-5">
        <header class="space-y-2">
            <h1 class="text-xl font-semibold">{{ atividade.titulo }}</h1>
            <p class="text-sm texto-2">
                {{ encerrado ? `Encerrado em ${data(atividade.prazo)}` : `Até ${data(atividade.prazo)}, ${hora(atividade.prazo)}` }} · {{ atividade.avaliacao ?? 'não vale nota' }}
            </p>
            <div class="flex flex-wrap items-center gap-2 text-sm">
                <span><i class="pi pi-flag texto-3 mr-1" aria-hidden="true" />{{ atividade.conclusao }}</span>
                <template v-if="!equipe">
                    <Tag v-if="atividade.concluida" value="Você concluiu" severity="success" />
                    <span v-else-if="atividade.progresso" class="texto-3">({{ atividade.progresso }})</span>
                </template>
            </div>
            <p v-if="atividade.descricao" class="max-w-prose">{{ atividade.descricao }}</p>
        </header>

        <p v-if="bloqueio" class="aviso text-sm" role="note"><i class="pi pi-lock" aria-hidden="true" /> {{ bloqueio }}. O fórum abre assim que a condição for cumprida.</p>

        <section v-else class="painel p-5 space-y-5" aria-labelledby="forum-titulo">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 id="forum-titulo" class="text-base font-semibold">
                    <template v-if="equipe">{{ grupo ? `Grupo ${grupo}` : 'Postagens dos seus grupos' }}</template>
                    <template v-else>{{ meu_grupo ? `Conversa do grupo ${meu_grupo}` : 'Conversa da turma' }}</template>
                </h2>
                <div v-if="equipe && grupos.length > 1" class="w-full sm:w-72">
                    <label for="grupo-forum" class="sr-only">Grupo</label>
                    <Select input-id="grupo-forum" :model-value="grupo" :options="opcoesGrupo" option-label="rotulo" option-value="valor" size="small" fluid @update:model-value="trocarGrupo" />
                </div>
            </div>
            <p v-if="!equipe && meu_grupo" class="text-xs texto-3 -mt-3">Só o seu grupo e a equipe veem estas postagens.</p>

            <ol class="space-y-5">
                <li v-for="p in raizes" :key="p.id" class="space-y-3">
                    <article class="space-y-1.5" :class="{ 'minha': p.meu }">
                        <div class="flex flex-wrap items-center gap-2">
                            <Pessoa :nome="p.autor" :papel="p.papel" :rotulo="p.papel_rotulo ?? undefined" pequeno />
                            <Tag v-if="p.papel !== 'discente'" :value="p.papel_rotulo ?? papelRotulo[p.papel]" severity="info" />
                            <span v-if="p.grupo" class="etiqueta-modalidade text-xs">{{ p.grupo }}</span>
                            <span class="text-xs texto-3">{{ relativo(p.publicado_em) }}</span>
                        </div>
                        <p class="pl-9 whitespace-pre-line max-w-prose">{{ p.texto }}</p>
                    </article>
                    <article v-for="r in respostas(p.id)" :key="r.id" class="ml-9 space-y-1.5 border-l border-[var(--ava-borda)] pl-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <Pessoa :nome="r.autor" pequeno />
                            <Tag v-if="r.papel !== 'discente'" :value="r.papel_rotulo ?? papelRotulo[r.papel]" severity="info" />
                            <span class="text-xs texto-3">{{ relativo(r.publicado_em) }}</span>
                        </div>
                        <p class="whitespace-pre-line max-w-prose">{{ r.texto }}</p>
                    </article>
                    <div v-if="pode_postar && !$page.props.ver_como_aluno" class="ml-9">
                        <Button v-if="respondendo !== p.id" label="Responder" icon="pi pi-reply" text size="small" :aria-label="`Responder ${p.autor}`" @click="abrirResposta(p.id)" />
                        <form v-else class="space-y-2" @submit.prevent="enviar(resposta, () => (respondendo = null))">
                            <label :for="`resp-${p.id}`" class="sr-only">Sua resposta a {{ p.autor }}</label>
                            <Textarea :id="`resp-${p.id}`" v-model="resposta.texto" rows="2" auto-resize fluid autofocus :invalid="!!resposta.errors.texto" :aria-describedby="resposta.errors.texto ? `erro-${p.id}` : undefined" placeholder="Escreva sua resposta" />
                            <Message v-if="resposta.errors.texto" :id="`erro-${p.id}`" severity="error" size="small" variant="simple">{{ resposta.errors.texto }}</Message>
                            <div class="flex gap-2">
                                <Button type="submit" label="Publicar resposta" size="small" :loading="resposta.processing" />
                                <Button label="Cancelar" size="small" text severity="secondary" @click="respondendo = null" />
                            </div>
                        </form>
                    </div>
                </li>
                <li v-if="!raizes.length" class="texto-3">{{ equipe ? 'Nenhuma postagem neste grupo ainda.' : 'Ninguém do seu grupo postou ainda. Comece a conversa.' }}</li>
            </ol>

            <form v-if="pode_iniciar && !$page.props.ver_como_aluno" class="space-y-2 border-t border-[var(--ava-borda)] pt-4" @submit.prevent="enviar(nova)">
                <label for="nova-postagem" class="font-medium">{{ equipe ? 'Nova postagem da equipe' : 'Sua postagem' }}</label>
                <Textarea id="nova-postagem" v-model="nova.texto" rows="4" auto-resize fluid :invalid="!!nova.errors.texto" :aria-describedby="nova.errors.texto ? 'erro-nova' : undefined" />
                <Message v-if="nova.errors.texto" id="erro-nova" severity="error" size="small" variant="simple">{{ nova.errors.texto }}</Message>
                <Button type="submit" label="Publicar" icon="pi pi-send" size="small" :loading="nova.processing" />
            </form>
            <p v-else-if="encerrado && !equipe" class="text-sm texto-2 border-t border-[var(--ava-borda)] pt-4">O prazo terminou: as postagens ficam para leitura.</p>
            <p v-else-if="equipe" class="text-xs texto-3 border-t border-[var(--ava-borda)] pt-4">{{ pode_postar ? 'Seu papel nesta turma responde às postagens, sem abrir tópicos.' : 'Seu papel nesta turma acompanha o fórum, sem postar.' }}</p>
        </section>
    </div>
</template>

<style scoped>
.aviso {
    display: flex;
    gap: 0.5rem;
    align-items: baseline;
    padding: 0.625rem 0.875rem;
    border: 1px solid var(--ava-borda);
    border-radius: 0.75rem;
    background: var(--ava-suave);
    color: var(--ava-texto-2);
}
.minha {
    border-left: 2px solid var(--ava-marca);
    padding-left: 0.75rem;
    margin-left: -0.875rem;
}
</style>
