<script setup>
import { Head, Link } from '@inertiajs/vue3';
import Icone from '@/Components/ds/Icone.vue';
import { relativo } from '@/formato';

// Avisos (menu da proposta V3): as notícias das disciplinas, publicadas no SIGAA, e os avisos do AVA para você.
defineProps({ noticias: Array, para_voce: Array });

const icone = { duvida_respondida: 'reply', nova_duvida: 'comments', nota_lancada: 'pencil', prazo: 'clock', mensagem: 'envelope', forum_resposta: 'reply' };
</script>

<template>
    <Head title="Avisos" />

    <header class="mb-5 space-y-1">
        <h1 class="text-2xl font-semibold tracking-tight">Avisos</h1>
        <p class="text-sm text-muted-foreground">Notícias dos professores em todas as disciplinas e os avisos do AVA para você.</p>
    </header>

    <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_20rem] items-start">
        <section class="painel p-4" aria-labelledby="noticias">
            <h2 id="noticias" class="text-sm font-semibold mb-1">Avisos das disciplinas</h2>
            <ul class="divisoria">
                <li v-for="a in noticias" :key="a.id" class="py-3 space-y-1">
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <Link :href="`/disciplinas/${a.turma_id}`" class="font-semibold no-underline text-inherit hover:underline">{{ a.titulo }}</Link>
                        <span class="text-xs text-muted-foreground">{{ relativo(a.publicado_em) }}</span>
                    </div>
                    <p class="text-muted-foreground max-w-prose">{{ a.texto }}</p>
                    <p class="text-xs text-muted-foreground"><span class="codigo">{{ a.turma_codigo }}</span> · {{ a.autor }}</p>
                </li>
                <li v-if="!noticias.length" class="py-6 text-center text-muted-foreground">Nenhum aviso das disciplinas.</li>
            </ul>
        </section>

        <section class="painel p-4" aria-labelledby="para-voce">
            <h2 id="para-voce" class="text-sm font-semibold mb-1">Para você</h2>
            <ul class="divisoria">
                <li v-for="a in para_voce" :key="a.id">
                    <Link :href="`/avisos/${a.id}`" class="flex gap-2.5 py-2.5 no-underline text-inherit hover:text-primary">
                        <Icone :nome="icone[a.tipo] ?? 'info-circle'" class="text-muted-foreground mt-0.5" />
                        <span class="min-w-0">
                            <span class="block text-sm" :class="a.lido_em ? 'text-muted-foreground' : 'font-semibold'">{{ a.titulo }}<span v-if="!a.lido_em" class="sr-only"> (não lido)</span></span>
                            <span v-if="a.texto" class="block text-xs text-muted-foreground line-clamp-2">{{ a.texto }}</span>
                            <span class="block text-xs text-muted-foreground">{{ relativo(a.created_at) }}</span>
                        </span>
                    </Link>
                </li>
                <li v-if="!para_voce.length" class="py-6 text-center text-sm text-muted-foreground">Nada por aqui. Quando responderem a sua dúvida ou lançarem uma nota, aparece aqui e no sininho.</li>
            </ul>
        </section>
    </div>
</template>
