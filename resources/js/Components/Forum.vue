<script setup>
import { computed, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Button from '@/Components/ds/Button.vue';
import Textarea from '@/Components/ds/Textarea.vue';
import Message from '@/Components/ds/Message.vue';
import Tag from '@/Components/ds/Tag.vue';
import Pessoa from '@/Components/Pessoa.vue';
import { papelRotulo, relativo } from '@/formato';

const props = defineProps({
    posts: Array,
    acao: String,
    equipe: Boolean, // quem é da equipe vê a fila: sem resposta primeiro, com destaque
    responde: { type: Boolean, default: true },
    polo: String,
    prazoHoras: Number,
});

const respostas = (id) => props.posts.filter((p) => p.resposta_a === id);
const aguardando = (p) => !respostas(p.id).length;
const perguntas = computed(() => {
    const lista = props.posts.filter((p) => !p.resposta_a);
    return props.equipe ? [...lista].sort((a, b) => aguardando(b) - aguardando(a)) : lista;
});
const semResposta = computed(() => perguntas.value.filter(aguardando).length);
const foraDoPrazo = (p) => props.prazoHoras && Date.now() - new Date(p.publicado_em) > props.prazoHoras * 3600e3;

const nova = useForm({ texto: '', resposta_a: null });
const resposta = useForm({ texto: '', resposta_a: null });
const respondendo = ref(null);

const enviar = (form, depois) => form.post(props.acao, { preserveScroll: true, onSuccess: () => { form.reset(); depois?.(); } });
const abrirResposta = (id) => {
    respondendo.value = id;
    resposta.reset();
    resposta.resposta_a = id;
};
</script>

<template>
    <section id="duvidas" class="painel p-4 scroll-mt-20" aria-labelledby="duvidas-titulo">
        <div class="flex flex-wrap items-baseline justify-between gap-2 mb-3">
            <h2 id="duvidas-titulo" class="text-sm font-semibold">{{ equipe ? 'Dúvidas desta unidade' : 'Dúvidas sobre esta aula' }}</h2>
            <span class="text-xs" :class="equipe && semResposta ? 'font-medium text-foreground' : 'text-muted-foreground'">
                {{ perguntas.length }} {{ perguntas.length === 1 ? 'pergunta' : 'perguntas' }}<template v-if="perguntas.length"> · {{ equipe ? (semResposta ? `${semResposta} sem resposta` : 'todas respondidas') : `${perguntas.length - semResposta} ${perguntas.length - semResposta === 1 ? 'respondida' : 'respondidas'}` }}</template><template v-if="equipe && polo"> · polo {{ polo }}</template>

<style scoped>
/* Caixa de dúvida da proposta: campo e "Enviar" na mesma linha, com a borda do campo. */
.caixa-duvida {
    display: flex;
    gap: 0.5rem;
    align-items: flex-end;
    padding: 0.25rem 0.375rem 0.25rem 0.25rem;
    border: 1px solid var(--input);
    border-radius: var(--radius-md);
    background: var(--card);
}
.caixa-duvida:focus-within {
    outline: 2px solid var(--primary);
    outline-offset: 1px;
}
.caixa-duvida.invalida {
    border-color: var(--destructive);
}
</style>
            </span>
        </div>
        <p v-if="equipe && prazoHoras" class="mb-4 text-xs text-muted-foreground">Meta do curso: responder em até {{ prazoHoras }} horas. Quem responder primeiro tira a dúvida da fila.</p>

        <ol class="space-y-5 mb-5">
            <li v-for="p in perguntas" :key="p.id" class="space-y-3">
                <article class="space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <Pessoa :nome="p.autor" :papel="p.papel" :rotulo="p.papel === 'discente' ? '' : p.papel_rotulo ?? undefined" pequeno /><span class="text-xs text-muted-foreground">· {{ relativo(p.publicado_em) }}</span>
                        <Tag v-if="equipe && aguardando(p)" :value="foraDoPrazo(p) ? 'Aguardando · fora do prazo' : 'Aguardando resposta'" :severity="foraDoPrazo(p) ? 'danger' : 'warn'" />
                    </div>
                    <p class="pl-9 whitespace-pre-line max-w-prose">{{ p.texto }}</p>
                </article>
                <article v-for="r in respostas(p.id)" :key="r.id" class="ml-9 space-y-1.5 border-l border-border pl-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <Pessoa :nome="r.autor" pequeno />
                        <Tag v-if="r.papel !== 'discente'" :value="r.papel_rotulo ?? papelRotulo[r.papel]" severity="info" />
                        <span class="text-xs text-muted-foreground">{{ relativo(r.publicado_em) }}</span>
                    </div>
                    <p class="whitespace-pre-line max-w-prose">{{ r.texto }}</p>
                </article>
                <div v-if="responde && !$page.props.ver_como" class="ml-9">
                    <!-- Para a equipe, responder a uma dúvida que espera é a ação principal. -->
                    <Button v-if="respondendo !== p.id" label="Responder" icon="reply" :text="!(equipe && aguardando(p))" size="small" :aria-label="`Responder ${p.autor}`" @click="abrirResposta(p.id)" />
                    <form v-else class="space-y-2" @submit.prevent="enviar(resposta, () => (respondendo = null))">
                        <label :for="`resp-${p.id}`" class="sr-only">Sua resposta</label>
                        <Textarea :id="`resp-${p.id}`" v-model="resposta.texto" rows="2" fluid :invalid="!!resposta.errors.texto" placeholder="Escreva sua resposta" />
                        <Message v-if="resposta.errors.texto" severity="error" size="small" variant="simple">{{ resposta.errors.texto }}</Message>
                        <div class="flex gap-2">
                            <Button type="submit" label="Publicar resposta" size="small" :loading="resposta.processing" />
                            <Button label="Cancelar" size="small" text severity="secondary" @click="respondendo = null" />
                        </div>
                    </form>
                </div>
            </li>
            <li v-if="!perguntas.length" class="text-muted-foreground">{{ equipe ? 'Nenhuma dúvida nesta unidade por enquanto.' : 'Ninguém perguntou nada ainda. Sua dúvida pode ser a de outros colegas.' }}</li>
        </ol>

        <!-- Nova dúvida é do aluno; a equipe responde na fila acima. -->
        <form v-if="!equipe && !$page.props.ver_como" class="space-y-1.5" @submit.prevent="enviar(nova)">
            <label for="nova-duvida" class="sr-only">Nova dúvida (o professor e a mediação são avisados)</label>
            <div class="caixa-duvida" :class="{ invalida: nova.errors.texto }">
                <Textarea id="nova-duvida" v-model="nova.texto" rows="1" fluid :invalid="!!nova.errors.texto" :aria-describedby="nova.errors.texto ? 'erro-duvida' : undefined" placeholder="Escreva sua dúvida…" class="!border-0 !shadow-none !bg-transparent" />
                <Button type="submit" label="Enviar" size="small" :loading="nova.processing" class="self-end shrink-0" />
            </div>
            <Message v-if="nova.errors.texto" id="erro-duvida" severity="error" size="small" variant="simple">{{ nova.errors.texto }}</Message>
        </form>
    </section>
</template>

<style scoped>
/* Caixa de dúvida da proposta: campo e "Enviar" na mesma linha, com a borda do campo. */
.caixa-duvida {
    display: flex;
    gap: 0.5rem;
    align-items: flex-end;
    padding: 0.25rem 0.375rem 0.25rem 0.25rem;
    border: 1px solid var(--input);
    border-radius: var(--radius-md);
    background: var(--card);
}
.caixa-duvida:focus-within {
    outline: 2px solid var(--primary);
    outline-offset: 1px;
}
.caixa-duvida.invalida {
    border-color: var(--destructive);
}
</style>
