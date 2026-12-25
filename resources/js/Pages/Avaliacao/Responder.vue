<script setup>
import { computed } from 'vue';
import Icone from '@/Components/ds/Icone.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import Button from '@/Components/ds/Button.vue';
import Message from '@/Components/ds/Message.vue';
import Textarea from '@/Components/ds/Textarea.vue';
import EscalaResposta from '@/Components/EscalaResposta.vue';
import { data } from '@/formato';

const props = defineProps({ ciclo: Object, blocos: Object, avaliados: Array, respondida: Boolean, melhorias: Array });

const porPessoa = ['docente', 'tutoria'];
const perguntasDo = (bloco) => props.ciclo.perguntas.filter((p) => p.bloco === bloco);
const gerais = computed(() => Object.keys(props.blocos)
    .filter((b) => !porPessoa.includes(b) && b !== 'aberta')
    .map((b) => ({ bloco: b, titulo: props.blocos[b], perguntas: perguntasDo(b) }))
    .filter((g) => g.perguntas.length));
const abertas = perguntasDo('aberta');

// Professor e mediação, agrupados por disciplina.
const disciplinas = computed(() => Object.values(props.avaliados.reduce((acc, a) => {
    (acc[a.turma_id] ??= { id: a.turma_id, turma: a.turma, pessoas: [] }).pessoas.push(a);
    return acc;
}, {})));

const form = useForm({
    geral: Object.fromEntries(props.ciclo.perguntas.filter((p) => !porPessoa.includes(p.bloco)).map((p) => [p.id, p.tipo === 'escala' ? null : ''])),
    pessoas: Object.fromEntries(props.avaliados.map((a) => [a.chave, Object.fromEntries(perguntasDo(a.bloco).map((p) => [p.id, null]))])),
});

const respondidasDe = (r) => Object.values(r).filter((v) => v !== null && v !== '').length;
const respondidas = computed(() => respondidasDe(form.geral) + Object.values(form.pessoas).reduce((s, r) => s + respondidasDe(r), 0));
const respondidasDisciplina = (d) => d.pessoas.reduce((s, p) => s + respondidasDe(form.pessoas[p.chave]), 0);

const enviar = () => form.post(`/avaliacoes/${props.ciclo.id}`);
</script>

<template>
    <Head :title="ciclo.titulo" />

    <nav class="text-xs text-muted-foreground mb-3" aria-label="Caminho"><Link href="/" class="text-muted-foreground">Início</Link> / <span class="text-muted-foreground">Avaliação</span></nav>

    <div class="max-w-3xl">
        <header class="mb-6 space-y-2">
            <h1 class="text-2xl font-semibold tracking-tight">{{ ciclo.titulo }}</h1>
            <p class="text-muted-foreground">Anônima: o AVA guarda só que você já respondeu, nunca quem respondeu o quê. Nenhuma pergunta é obrigatória. Aberta até {{ data(ciclo.fecha_em) }}.</p>
            <p v-if="ciclo.escala === 10" class="text-sm text-muted-foreground">Escala de 1 (péssimo) a 10 (excelente). Use "Não se aplica" quando não tiver como avaliar.</p>
        </header>

        <Message v-if="respondida" severity="success" class="mb-6">Você já respondeu esta avaliação. Obrigado!</Message>

        <section v-if="melhorias.length" class="rounded-xl bg-muted p-5 mb-6" aria-labelledby="mudou">
            <h2 id="mudou" class="font-semibold mb-2">O que já mudou por causa das avaliações</h2>
            <ul class="space-y-1.5 text-sm text-muted-foreground list-disc pl-5">
                <li v-for="m in melhorias" :key="m.id">{{ m.acao }}</li>
            </ul>
        </section>

        <form v-if="!respondida" class="space-y-6" @submit.prevent="enviar">
            <section v-for="g in gerais" :key="g.bloco" class="painel p-5 space-y-5" :aria-labelledby="`b-${g.bloco}`">
                <h2 :id="`b-${g.bloco}`" class="font-semibold">{{ g.titulo }}</h2>
                <template v-for="p in g.perguntas" :key="p.id">
                    <EscalaResposta v-if="p.tipo === 'escala'" v-model="form.geral[p.id]" :texto="p.texto" :nome="`g-${p.id}`" :escala="ciclo.escala" />
                    <div v-else class="space-y-1">
                        <label :for="`t-${p.id}`" class="font-medium">{{ p.texto }}</label>
                        <Textarea :id="`t-${p.id}`" v-model="form.geral[p.id]" rows="3" fluid />
                    </div>
                </template>
            </section>

            <section v-if="disciplinas.length" class="space-y-3" aria-labelledby="b-disciplinas">
                <div>
                    <h2 id="b-disciplinas" class="font-semibold">Professores e mediação, por disciplina</h2>
                    <p class="text-xs text-muted-foreground">Responda as disciplinas que quiser. O resultado de cada pessoa só é mostrado à coordenação quando há pelo menos 3 respostas.</p>
                </div>
                <details v-for="(d, i) in disciplinas" :key="d.id" class="painel group" :open="i === 0">
                    <summary class="flex cursor-pointer list-none items-center gap-3 p-5 font-semibold">
                        <Icone nome="chevron-right" class="size-3.5 text-muted-foreground transition-transform group-open:rotate-90" />
                        <span class="flex-1">{{ d.turma }}</span>
                        <span class="text-xs font-normal text-muted-foreground numero">{{ respondidasDisciplina(d) }} respostas</span>
                    </summary>
                    <div class="space-y-6 px-5 pb-5">
                        <div v-for="a in d.pessoas" :key="a.chave" class="space-y-4 border-t border-border pt-4">
                            <h3 class="font-semibold">{{ a.nome }} <span class="font-normal text-sm text-muted-foreground">· {{ a.papel }}</span></h3>
                            <EscalaResposta v-for="p in perguntasDo(a.bloco)" :key="p.id" v-model="form.pessoas[a.chave][p.id]" :texto="p.texto" :nome="`${a.chave}-${p.id}`" :escala="ciclo.escala" />
                        </div>
                    </div>
                </details>
            </section>

            <section v-if="abertas.length" class="painel p-5 space-y-4" aria-labelledby="b-aberta">
                <h2 id="b-aberta" class="font-semibold">{{ blocos.aberta }}</h2>
                <div v-for="p in abertas" :key="p.id" class="space-y-1">
                    <label :for="`t-${p.id}`" class="font-medium">{{ p.texto }}</label>
                    <Textarea :id="`t-${p.id}`" v-model="form.geral[p.id]" rows="3" fluid />
                </div>
            </section>

            <Message v-if="form.errors.geral" severity="error">{{ form.errors.geral }}</Message>
            <div class="flex flex-wrap items-center gap-3">
                <Button type="submit" label="Enviar avaliação" :loading="form.processing" :disabled="!respondidas" />
                <span class="text-xs text-muted-foreground">{{ respondidas }} {{ respondidas === 1 ? 'resposta marcada' : 'respostas marcadas' }}</span>
            </div>
        </form>
    </div>
</template>
