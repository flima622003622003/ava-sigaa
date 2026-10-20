<script setup>
import { computed, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Textarea from 'primevue/textarea';
import Message from 'primevue/message';
import Tag from 'primevue/tag';
import Pessoa from '@/Components/Pessoa.vue';
import { papelRotulo, relativo } from '@/formato';

const props = defineProps({
    posts: Array,
    acao: String,
});

const perguntas = computed(() => props.posts.filter((p) => !p.resposta_a));
const respostas = (id) => props.posts.filter((p) => p.resposta_a === id);
const semResposta = computed(() => perguntas.value.filter((p) => !respostas(p.id).length).length);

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
    <section id="duvidas" class="painel p-5 scroll-mt-20" aria-labelledby="duvidas-titulo">
        <div class="flex flex-wrap items-baseline justify-between gap-2 mb-3">
            <h2 id="duvidas-titulo" class="text-base font-semibold">Dúvidas sobre esta aula</h2>
            <span class="text-xs texto-3">{{ perguntas.length }} {{ perguntas.length === 1 ? 'pergunta' : 'perguntas' }}<template v-if="perguntas.length"> · {{ semResposta ? `${semResposta} sem resposta` : 'todas respondidas' }}</template></span>
        </div>

        <ol class="space-y-5 mb-5">
            <li v-for="p in perguntas" :key="p.id" class="space-y-3">
                <article class="space-y-1.5">
                    <div class="flex items-center gap-2"><Pessoa :nome="p.autor" :papel="p.papel" :rotulo="p.papel_rotulo ?? undefined" pequeno /><span class="text-xs texto-3">· {{ relativo(p.publicado_em) }}</span></div>
                    <p class="pl-9 whitespace-pre-line">{{ p.texto }}</p>
                </article>
                <article v-for="r in respostas(p.id)" :key="r.id" class="ml-9 space-y-1.5 border-l-2 border-[var(--ava-borda)] pl-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <Pessoa :nome="r.autor" pequeno />
                        <Tag v-if="r.papel !== 'discente'" :value="r.papel_rotulo ?? papelRotulo[r.papel]" severity="info" />
                        <span class="text-xs texto-3">{{ relativo(r.publicado_em) }}</span>
                    </div>
                    <p class="whitespace-pre-line">{{ r.texto }}</p>
                </article>
                <div class="ml-9">
                    <Button v-if="respondendo !== p.id" label="Responder" icon="pi pi-reply" text size="small" @click="abrirResposta(p.id)" />
                    <form v-else class="space-y-2" @submit.prevent="enviar(resposta, () => (respondendo = null))">
                        <label :for="`resp-${p.id}`" class="sr-only">Sua resposta</label>
                        <Textarea :id="`resp-${p.id}`" v-model="resposta.texto" rows="2" auto-resize fluid :invalid="!!resposta.errors.texto" placeholder="Escreva sua resposta" />
                        <Message v-if="resposta.errors.texto" severity="error" size="small" variant="simple">{{ resposta.errors.texto }}</Message>
                        <div class="flex gap-2">
                            <Button type="submit" label="Publicar resposta" size="small" :loading="resposta.processing" />
                            <Button label="Cancelar" size="small" text severity="secondary" @click="respondendo = null" />
                        </div>
                    </form>
                </div>
            </li>
            <li v-if="!perguntas.length" class="texto-3">Ninguém perguntou nada ainda. Sua dúvida pode ser a de outros colegas.</li>
        </ol>

        <form class="space-y-2" @submit.prevent="enviar(nova)">
            <label for="nova-duvida" class="font-medium">Nova dúvida</label>
            <Textarea id="nova-duvida" v-model="nova.texto" rows="3" auto-resize fluid :invalid="!!nova.errors.texto" placeholder="Escreva sua dúvida. O professor e a mediação são avisados." />
            <Message v-if="nova.errors.texto" severity="error" size="small" variant="simple">{{ nova.errors.texto }}</Message>
            <Button type="submit" label="Publicar no fórum" icon="pi pi-send" size="small" :loading="nova.processing" />
        </form>
    </section>
</template>
