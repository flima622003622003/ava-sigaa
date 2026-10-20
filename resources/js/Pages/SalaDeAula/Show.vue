<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import Button from 'primevue/button';
import ProgressBar from 'primevue/progressbar';
import Tag from 'primevue/tag';
import Forum from '@/Components/Forum.vue';
import { data, hora, modalidadeRotulo, situacaoTag, statusTopicoTag, tipoIcone } from '@/formato';

const props = defineProps({
    turma: Object,
    topico: Object,
    itens: Array,
    atual: Object,
    anterior: String,
    proximo: String,
    total_topicos: Number,
    forum: Array,
    papel: String,
});

const base = computed(() => `/disciplinas/${props.turma.id}/aulas/${props.topico.id}`);
const atividades = computed(() => props.itens.filter((i) => i.tipo === 'atividade' && i.atividade));
const transcricaoAberta = ref(false);

// Link do vídeo cadastrado no SIGAA → player incorporado (YouTube sem cookies de rastreio).
const embed = computed(() => {
    const url = props.atual?.url;
    if (!url) return null;
    const id = url.match(/(?:v=|youtu\.be\/|embed\/)([\w-]{11})/)?.[1];
    return id ? `https://www.youtube-nocookie.com/embed/${id}?rel=0&cc_load_policy=1&hl=pt-BR` : null;
});
</script>

<template>
    <Head :title="`${atual?.titulo ?? topico.titulo} · ${turma.codigo}`" />

    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <nav class="text-xs texto-3 min-w-0" aria-label="Caminho">
            <Link href="/" class="texto-3">Início</Link> /
            <Link :href="`/disciplinas/${turma.id}`" class="texto-3">{{ turma.codigo }}</Link> /
            <span class="texto-2">{{ topico.titulo }}</span>
        </nav>
        <div class="flex gap-2">
            <Link v-if="anterior" :href="`/disciplinas/${turma.id}/aulas/${anterior}`"><Button label="Unidade anterior" icon="pi pi-arrow-left" size="small" severity="secondary" outlined /></Link>
            <Link v-if="proximo" :href="`/disciplinas/${turma.id}/aulas/${proximo}`"><Button label="Próxima unidade" icon="pi pi-arrow-right" icon-pos="right" size="small" severity="secondary" outlined /></Link>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem] items-start">
        <div class="space-y-5 min-w-0">
            <p class="text-xs texto-3">Unidade {{ topico.ordem }} de {{ total_topicos }} · {{ data(topico.inicio) }} a {{ data(topico.fim) }}</p>

            <template v-if="atual">
                <div v-if="embed" class="aspect-video w-full overflow-hidden rounded-xl bg-black">
                    <iframe :src="embed" :title="atual.titulo" class="size-full" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen loading="lazy" />
                </div>
                <div v-else-if="atual.tipo === 'video'" class="aspect-video w-full rounded-xl bg-[#16181d] text-white grid place-items-center text-center p-6">
                    <div class="space-y-2">
                        <span class="mx-auto grid size-14 place-items-center rounded-full bg-[var(--p-primary-600)]"><i class="pi pi-play text-xl" aria-hidden="true" /></span>
                        <p class="font-semibold">{{ atual.titulo }} · {{ atual.duracao }}</p>
                        <p class="text-xs text-white/70">Vídeo de exemplo. O link cadastrado na Turma Virtual do SIGAA é exibido aqui.</p>
                    </div>
                </div>
                <div v-else class="painel p-6 flex items-center gap-4">
                    <i :class="tipoIcone[atual.tipo]" class="text-2xl texto-3" aria-hidden="true" />
                    <div class="flex-1"><div class="font-semibold">{{ atual.titulo }}</div><div class="text-xs texto-3">{{ atual.formato }}</div></div>
                    <a :href="turma.url_sigaa" target="_blank" rel="noopener"><Button label="Abrir material" icon="pi pi-external-link" size="small" /></a>
                </div>

                <div class="flex flex-wrap gap-2">
                    <Button v-if="atual.transcricao" :label="transcricaoAberta ? 'Ocultar transcrição' : 'Transcrição'" icon="pi pi-align-left" size="small" severity="secondary" outlined :aria-expanded="transcricaoAberta" aria-controls="transcricao" @click="transcricaoAberta = !transcricaoAberta" />
                    <a v-if="atual.arquivo" :href="turma.url_sigaa" target="_blank" rel="noopener"><Button :label="atual.arquivo" icon="pi pi-download" size="small" severity="secondary" outlined /></a>
                    <a v-if="atual.url" :href="atual.url" target="_blank" rel="noopener"><Button label="Abrir no YouTube" icon="pi pi-external-link" size="small" severity="secondary" text /></a>
                </div>
                <div v-if="transcricaoAberta" id="transcricao" class="painel p-5 max-h-72 overflow-y-auto texto-2 space-y-3 max-w-prose">
                    <p>[00:00] Olá, pessoal. Nesta aula vamos ver o que é um processo de desenvolvimento de software e por que ele importa.</p>
                    <p>[01:12] Todo processo tem quatro atividades básicas: especificação, projeto e implementação, validação e evolução.</p>
                    <p class="text-xs texto-3">Transcrição de exemplo. Na versão real, vem do arquivo cadastrado pelo docente no SIGAA.</p>
                </div>
            </template>

            <section class="painel p-5 space-y-3">
                <h1 class="text-xl font-semibold">{{ atual?.titulo ?? topico.titulo }}</h1>
                <p class="texto-2 max-w-prose">{{ topico.descricao }}</p>
                <template v-if="topico.objetivos?.length">
                    <h2 class="font-semibold pt-1">O que você vai aprender</h2>
                    <ul class="list-disc pl-5 texto-2 space-y-1"><li v-for="o in topico.objetivos" :key="o">{{ o }}</li></ul>
                </template>
            </section>

            <section v-if="atividades.length" class="painel p-5" aria-labelledby="atividades-aula">
                <h2 id="atividades-aula" class="text-base font-semibold mb-2">Atividades desta unidade</h2>
                <ul class="divisoria">
                    <li v-for="i in atividades" :key="i.id" class="flex flex-wrap items-center gap-3 py-3">
                        <i :class="tipoIcone[i.atividade.tipo]" class="texto-3" aria-hidden="true" />
                        <div class="min-w-0 flex-1 basis-[13rem]">
                            <div class="font-medium">{{ i.atividade.titulo }}</div>
                            <div class="text-xs texto-3">
                                {{ i.atividade.tipo === 'encontro' ? `${data(i.atividade.prazo)} às ${hora(i.atividade.prazo)}` : `até ${data(i.atividade.prazo)}, ${hora(i.atividade.prazo)}` }}
                                · {{ i.atividade.avaliacao ?? i.atividade.descricao ?? 'não vale nota' }}
                            </div>
                        </div>
                        <Tag :value="modalidadeRotulo[i.atividade.modalidade]" severity="secondary" />
                        <Tag :value="situacaoTag[i.atividade.situacao].rotulo" :severity="situacaoTag[i.atividade.situacao].severidade" />
                        <template v-if="i.atividade.tipo === 'encontro'">
                            <Tag v-if="i.atividade.presenca !== null" :value="i.atividade.presenca ? 'Presente' : 'Falta'" :severity="i.atividade.presenca ? 'success' : 'danger'" />
                            <a v-if="i.atividade.gravacao" :href="i.atividade.gravacao" target="_blank" rel="noopener"><Button label="Gravação" icon="pi pi-video" size="small" outlined /></a>
                            <a v-else-if="i.atividade.link && i.atividade.situacao === 'agendada'" :href="i.atividade.link" target="_blank" rel="noopener"><Button label="Entrar na aula" icon="pi pi-external-link" icon-pos="right" size="small" /></a>
                        </template>
                        <a v-else-if="i.atividade.tipo === 'forum'" href="#duvidas"><Button label="Participar" size="small" /></a>
                        <a v-else-if="['pendente', 'atrasada'].includes(i.atividade.situacao)" :href="turma.url_sigaa" target="_blank" rel="noopener">
                            <Button :label="i.atividade.tipo === 'questionario' ? 'Responder no SIGAA' : 'Enviar no SIGAA'" icon="pi pi-external-link" icon-pos="right" size="small" />
                        </a>
                    </li>
                </ul>
            </section>

            <Forum :posts="forum" :acao="`${base}/forum`" />
        </div>

        <aside class="painel p-3 lg:sticky lg:top-6" aria-labelledby="roteiro">
            <div class="flex items-baseline justify-between px-2 pt-1">
                <h2 id="roteiro" class="font-semibold">Roteiro da unidade</h2>
                <span class="text-xs texto-3 numero">{{ topico.entregues }} de {{ topico.total }} entregas</span>
            </div>
            <ProgressBar :value="topico.total ? Math.round(100 * topico.entregues / topico.total) : 0" :show-value="false" class="!h-1.5 mx-2 my-3" aria-label="Entregas da unidade" />
            <Tag :value="statusTopicoTag[topico.status].rotulo" :severity="statusTopicoTag[topico.status].severidade" class="mx-2 mb-2" />
            <ol class="space-y-0.5">
                <li v-for="(i, n) in itens" :key="i.id">
                    <component
                        :is="i.tipo === 'atividade' ? 'div' : Link"
                        :href="i.tipo === 'atividade' ? undefined : `${base}?item=${i.id}`"
                        class="passo"
                        :class="{ atual: atual?.id === i.id }"
                        :aria-current="atual?.id === i.id ? 'step' : undefined"
                    >
                        <i :class="i.tipo === 'atividade' ? (i.atividade?.situacao === 'entregue' ? 'pi pi-check-circle text-[var(--p-green-600)]' : i.atividade?.situacao === 'nao_aberta' ? 'pi pi-lock texto-3' : tipoIcone[i.atividade?.tipo]) : tipoIcone[i.tipo]" class="mt-0.5" aria-hidden="true" />
                        <span class="min-w-0">
                            <span class="block font-medium leading-snug">{{ n + 1 }}. {{ i.titulo }}</span>
                            <span class="block text-xs texto-3">
                                <template v-if="i.tipo === 'atividade' && i.atividade">Atividade · {{ situacaoTag[i.atividade.situacao].rotulo.toLowerCase() }}</template>
                                <template v-else>{{ i.tipo === 'video' ? 'Vídeo' : 'Material' }} · {{ i.duracao ?? i.formato }}<template v-if="atual?.id === i.id"> · você está aqui</template></template>
                            </span>
                        </span>
                    </component>
                </li>
            </ol>
        </aside>
    </div>
</template>

<style scoped>
.passo {
    display: flex;
    gap: 0.65rem;
    padding: 0.6rem 0.6rem;
    border-radius: 0.5rem;
    color: inherit;
    text-decoration: none;
}
a.passo:hover {
    background: var(--ava-suave);
}
.passo.atual {
    background: var(--ava-marca-suave);
    color: var(--ava-marca-texto);
}
</style>
