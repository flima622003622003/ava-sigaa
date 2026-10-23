<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import Button from 'primevue/button';
import ProgressBar from 'primevue/progressbar';
import Tag from 'primevue/tag';
import Forum from '@/Components/Forum.vue';
import { data, hora, modalidadeRotulo, modalidadeSeveridade, situacaoTag, statusTopicoTag, tipoIcone, tipoRotulo } from '@/formato';
import BotaoLink from '@/Components/BotaoLink.vue';

const props = defineProps({
    turma: Object,
    topico: Object,
    itens: Array,
    atual: Object,
    anterior: String,
    proximo: String,
    total_topicos: Number,
    item_anterior: Object,
    item_proximo: Object,
    proxima_unidade: Object,
    conta_frequencia: { type: Array, default: () => [] }, // EaD: itens que contam na frequência (pesos do professor)
    feitos: { type: Array, default: () => [] }, // materiais que o aluno marcou como feitos
    forum: Array,
    papel: String,
    equipe: Boolean,
    responde: Boolean,
    polo: String,
});

const base = computed(() => `/disciplinas/${props.turma.id}/aulas/${props.topico.id}`);
const atividades = computed(() => props.itens.filter((i) => i.tipo === 'atividade' && i.atividade));
const transcricaoAberta = ref(false);

// Vídeo cadastrado no SIGAA: arquivo enviado toca no player do navegador; YouTube e Vimeo são incorporados;
// outro link abre no site de origem, sem play falso.
const video = computed(() => {
    const url = props.atual?.url;
    if (!url) return { tipo: 'sem_link' };
    if (/\.(mp4|webm|ogv|ogg)(\?|$)/i.test(url)) return { tipo: 'arquivo', url };
    const yt = url.match(/(?:v=|youtu\.be\/|embed\/)([\w-]{11})/)?.[1];
    if (yt) return { tipo: 'embed', url: `https://www.youtube-nocookie.com/embed/${yt}?rel=0&cc_load_policy=1&hl=pt-BR` };
    const vimeo = url.match(/vimeo\.com\/(?:video\/)?(\d+)/)?.[1];
    if (vimeo) return { tipo: 'embed', url: `https://player.vimeo.com/video/${vimeo}?texttrack=pt-BR` };
    return { tipo: 'externo', url };
});

const aberta = computed(() => (props.atual?.tipo === 'atividade' ? props.atual.atividade : null));
// Concluída pela regra da atividade (padrão do tipo ou a do professor); sem regra cumprida, a situação do SIGAA.
const etiqueta = (a) => (a.concluida ? { rotulo: 'Concluída', severidade: 'success' } : situacaoTag[a.situacao]);
const acaoSigaa = { questionario: 'Responder no SIGAA' };
// O fórum avaliativo agora fica no AVA (só o grupo do aluno); tarefa e questionário continuam no SIGAA.
const forumDe = (a) => `/disciplinas/${props.turma.id}/atividades/${a.id}/forum`;
const interpretes = computed(() => (props.turma.docentes ?? []).filter((d) => d.papel === 'interprete'));

// Onde estou (proposta V3): "Unidade 2 · aula 3 de 7". Aula anterior/próxima no topo, item a item; no começo e no
// fim da unidade, leva à unidade vizinha. Atividade bloqueada não vira link.
const posicao = computed(() => props.itens.findIndex((i) => i.id === props.atual?.id) + 1);
const urlAnterior = computed(() => (props.item_anterior && !props.item_anterior.bloqueio ? `${base.value}?item=${props.item_anterior.id}` : !props.item_anterior && props.anterior ? `/disciplinas/${props.turma.id}/aulas/${props.anterior}` : null));
const urlProxima = computed(() => (props.item_proximo ? (props.item_proximo.bloqueio ? null : `${base.value}?item=${props.item_proximo.id}`) : props.proxima_unidade ? `/disciplinas/${props.turma.id}/aulas/${props.proxima_unidade.id}` : null));
const rotuloProxima = computed(() => (props.item_proximo ? `Próxima: ${tipoRotulo[props.item_proximo.tipo]?.toLowerCase()}, ${props.item_proximo.titulo}` : props.proxima_unidade ? `Próxima unidade: ${props.proxima_unidade.titulo}` : ''));
// Celular (proposta V3): abaixo do vídeo, Atividades | Dúvidas | Roteiro em abas, em vez de empilhar tudo.
const abaCel = ref(location.hash === '#duvidas' ? 'duvidas' : 'atividades'); // "Tirar dúvida" chega com #duvidas
const abasCel = computed(() => [
    { valor: 'atividades', rotulo: 'Atividades' },
    { valor: 'duvidas', rotulo: `Dúvidas (${props.forum.filter((f) => !f.resposta_a).length})` },
    { valor: 'roteiro', rotulo: 'Roteiro' },
]);
// "Marcar como feito" (como no Moodle): só materiais que contam na frequência da EaD; dá para desfazer.
const podeMarcar = computed(() => !props.equipe && !usePage().props.ver_como_aluno && props.atual && props.atual.tipo !== 'atividade' && props.conta_frequencia.includes(props.atual.id));
const feito = computed(() => props.feitos.includes(props.atual?.id));
const marcando = ref(false);
const marcar = () => router.post(`/disciplinas/${props.turma.id}/itens/${props.atual.id}/feito`, { feito: !feito.value }, {
    preserveScroll: true,
    onStart: () => (marcando.value = true),
    onFinish: () => (marcando.value = false),
});
const respondidas = computed(() => {
    const raiz = props.forum.filter((f) => !f.resposta_a);
    return { total: raiz.length, ok: raiz.filter((r) => props.forum.some((f) => f.resposta_a === r.id)).length };
});

// Um só botão cheio na área: a pendência mais urgente (atrasada; senão a que vence antes).
const urgente = computed(() => {
    if (props.equipe) return null;
    const abertas = atividades.value.filter((i) => ['atrasada', 'pendente', 'agendada'].includes(i.atividade.situacao));
    return ([...abertas].sort((a, b) => (b.atividade.situacao === 'atrasada') - (a.atividade.situacao === 'atrasada') || new Date(a.atividade.prazo) - new Date(b.atividade.prazo))[0] ?? null)?.id;
});
</script>

<template>
    <Head :title="`${atual?.titulo ?? topico.titulo} · ${turma.codigo}`" />

    <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
        <nav class="text-xs texto-3 min-w-0" aria-label="Caminho">
            <Link href="/" class="texto-3">Início</Link> /
            <Link :href="`/disciplinas/${turma.id}`" class="texto-3">{{ turma.codigo }}</Link> /
            <Link :href="base" class="texto-3">{{ topico.titulo.split(':')[0] }}</Link> /
            <span class="texto-2 font-medium">{{ atual?.titulo ?? topico.titulo }}</span>
        </nav>
        <div class="flex gap-2">
            <BotaoLink v-if="urlAnterior" :href="urlAnterior" :label="item_anterior ? 'Aula anterior' : 'Unidade anterior'" icon="pi pi-arrow-left" size="small" severity="secondary" outlined />
            <BotaoLink v-if="urlProxima" :href="urlProxima" :label="item_proximo ? 'Próxima aula' : 'Próxima unidade'" :aria-label="rotuloProxima" icon="pi pi-arrow-right" icon-pos="right" size="small" severity="secondary" outlined />
            <span v-else-if="item_proximo?.bloqueio" class="inline-flex items-center gap-1.5 text-xs texto-2" role="note"><i class="pi pi-lock" aria-hidden="true" />Próxima aula bloqueada: {{ item_proximo.bloqueio }}</span>
        </div>
    </div>

    <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_20rem] items-start">
        <div class="space-y-4 min-w-0">
            <p v-if="topico.bloqueio && !equipe" class="aviso-unidade text-sm" role="note">
                <i class="pi pi-lock" aria-hidden="true" /> {{ topico.bloqueio }}. O conteúdo desta unidade aparece assim que a condição for cumprida.
            </p>
            <p v-else-if="topico.status === 'nao_aberta'" class="aviso-unidade text-sm" role="note">
                <i class="pi pi-lock" aria-hidden="true" /> Esta unidade abre em {{ data(topico.inicio) }}. O que já foi cadastrado no SIGAA aparece para consulta; as atividades ainda não recebem entregas.
            </p>
            <p class="text-xs texto-3">{{ topico.titulo.split(':')[0] }}<template v-if="posicao"> · aula {{ posicao }} de {{ itens.length }}</template> · {{ data(topico.inicio) }} a {{ data(topico.fim) }}<template v-if="equipe"> · você está vendo como equipe<template v-if="polo"> do polo {{ polo }}</template></template></p>

            <Forum v-if="equipe" :posts="forum" :acao="`${base}/forum`" equipe :responde="responde" :polo="polo" :prazo-horas="turma.oferta.prazo_resposta_horas" />

            <!-- Unidade travada por regra: o aluno vê o aviso, não o conteúdo. -->
            <template v-if="atual && !(topico.bloqueio && !equipe)">
                <template v-if="atual.tipo === 'video'">
                    <div v-if="video.tipo === 'embed'" class="aspect-video w-full overflow-hidden rounded-xl bg-black">
                        <iframe :src="video.url" :title="atual.titulo" class="size-full" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen loading="lazy" />
                    </div>
                    <!-- Arquivo enviado ao SIGAA: player do navegador, com legenda quando o docente cadastrou. -->
                    <video v-else-if="video.tipo === 'arquivo'" :src="video.url" controls preload="metadata" class="aspect-video w-full rounded-xl bg-black" :aria-label="atual.titulo">
                        <track v-if="atual.legenda" kind="captions" :src="atual.legenda" srclang="pt-BR" label="Português" default />
                    </video>
                    <!-- Sem player para este link (ou sem link): diz a verdade, sem botão de play que não toca. -->
                    <div v-else class="video-sem-player aspect-video w-full grid place-items-center text-center p-6">
                        <div class="space-y-2 max-w-sm">
                            <i class="pi pi-video text-2xl" aria-hidden="true" />
                            <p class="font-semibold">{{ atual.titulo }}<template v-if="atual.duracao"> · {{ atual.duracao }}</template></p>
                            <p v-if="video.tipo === 'externo'" class="text-sm">Este vídeo abre no site de origem.</p>
                            <p v-else class="text-sm">O link deste vídeo ainda não foi cadastrado na Turma Virtual do SIGAA.<template v-if="atual.transcricao"> A transcrição já está disponível abaixo.</template></p>
                            <BotaoLink v-if="video.tipo === 'externo'" :href="video.url" externo label="Abrir em nova janela" icon="pi pi-external-link" icon-pos="right" size="small" outlined />
                        </div>
                    </div>
                </template>
                <section v-else-if="aberta" class="painel p-5 space-y-3" aria-label="Atividade aberta">
                    <div class="flex flex-wrap items-center gap-2">
                        <i :class="tipoIcone[aberta.tipo]" class="texto-3" aria-hidden="true" />
                        <span class="text-xs texto-3">{{ tipoRotulo[aberta.tipo] }} · {{ modalidadeRotulo[aberta.modalidade] }}</span>
                        <Tag v-if="!equipe && aberta.bloqueio" value="Bloqueada" severity="secondary" icon="pi pi-lock" />
                        <Tag v-else-if="!equipe" :value="etiqueta(aberta).rotulo" :severity="etiqueta(aberta).severidade" />
                    </div>
                    <p class="text-sm texto-2">
                        {{ aberta.tipo === 'encontro' ? `${data(aberta.prazo)} às ${hora(aberta.prazo)}` : `Prazo: ${data(aberta.prazo)}, ${hora(aberta.prazo)}` }}
                        · {{ aberta.avaliacao ?? 'não vale nota' }}
                    </p>
                    <p v-if="aberta.descricao" class="max-w-prose">{{ aberta.descricao }}</p>
                    <p v-if="!equipe && aberta.bloqueio" class="text-sm texto-2"><i class="pi pi-lock text-[0.7rem] mr-1" aria-hidden="true" />{{ aberta.bloqueio }}.</p>
                    <p v-else-if="aberta.conclusao" class="text-sm">
                        <i class="pi pi-flag texto-3 mr-1" aria-hidden="true" />{{ aberta.conclusao }}<span v-if="!equipe && aberta.progresso" class="texto-3"> ({{ aberta.progresso }})</span>
                    </p>
                    <div v-if="equipe" class="flex flex-wrap gap-2">
                        <BotaoLink v-if="aberta.tipo === 'forum'" :href="forumDe(aberta)" label="Acompanhar o fórum" icon="pi pi-comments" size="small" outlined />
                        <BotaoLink v-if="aberta.tipo !== 'encontro'" :href="`/turmas/${turma.id}/atividades/${aberta.id}`" label="Ver envios" icon="pi pi-list" size="small" severity="secondary" outlined />
                    </div>
                    <div v-if="!equipe && !aberta.bloqueio" class="flex flex-wrap gap-2">
                        <template v-if="aberta.tipo === 'encontro'">
                            <BotaoLink v-if="aberta.gravacao" :href="aberta.gravacao" externo label="Gravação" icon="pi pi-video" size="small" outlined />
                            <BotaoLink v-else-if="aberta.link && aberta.situacao === 'agendada'" :href="aberta.link" externo label="Entrar na aula" icon="pi pi-external-link" icon-pos="right" size="small" />
                        </template>
                        <BotaoLink v-else-if="aberta.tipo === 'forum'" :href="forumDe(aberta)" :label="aberta.concluida || aberta.situacao === 'atrasada' ? 'Abrir o fórum' : 'Participar do fórum'" icon="pi pi-comments" size="small" :outlined="aberta.concluida" />
                        <BotaoLink v-else-if="!aberta.concluida && ['pendente', 'atrasada', 'entregue'].includes(aberta.situacao)" :href="turma.url_sigaa" externo :label="acaoSigaa[aberta.tipo] ?? 'Enviar no SIGAA'" icon="pi pi-external-link" icon-pos="right" size="small" />
                    </div>
                </section>
                <div v-else class="painel p-6 flex items-center gap-4">
                    <i :class="tipoIcone[atual.tipo]" class="text-2xl texto-3" aria-hidden="true" />
                    <div class="flex-1"><div class="font-semibold">{{ atual.titulo }}</div><div class="text-xs texto-3">{{ atual.formato }}</div></div>
                    <BotaoLink :href="turma.url_sigaa" externo label="Abrir na Turma Virtual" icon="pi pi-external-link" size="small" outlined />
                </div>

                <div class="flex flex-wrap gap-2">
                    <Button v-if="podeMarcar" :label="feito ? 'Feito' : 'Marcar como feito'" :icon="feito ? 'pi pi-check' : 'pi pi-circle'" size="small" :severity="feito ? 'secondary' : undefined" :outlined="feito" :class="{ 'botao-feito': feito }" :aria-pressed="feito" :loading="marcando" v-tooltip.bottom="feito ? 'Clique para desmarcar' : 'Conta na sua frequência'" @click="marcar" />
                    <Button v-if="atual.transcricao" :label="transcricaoAberta ? 'Ocultar transcrição' : 'Transcrição'" icon="pi pi-align-left" size="small" severity="secondary" outlined :aria-expanded="transcricaoAberta" aria-controls="transcricao" @click="transcricaoAberta = !transcricaoAberta" />
                    <BotaoLink v-if="atual.arquivo" :href="turma.url_sigaa" externo :label="atual.arquivo" icon="pi pi-download" size="small" severity="secondary" outlined />
                    <BotaoLink v-if="atual.url && video.tipo !== 'externo'" :href="atual.url" externo label="Abrir em nova janela" icon="pi pi-external-link" size="small" severity="secondary" text />
                </div>
                <div v-if="transcricaoAberta" id="transcricao" class="painel p-5 max-h-72 overflow-y-auto texto-2 space-y-3 max-w-prose">
                    <p>[00:00] Olá, pessoal. Nesta aula vamos ver o que é um processo de desenvolvimento de software e por que ele importa.</p>
                    <p>[01:12] Todo processo tem quatro atividades básicas: especificação, projeto e implementação, validação e evolução.</p>
                    <p class="text-xs texto-3">Transcrição de exemplo. Na versão real, vem do arquivo cadastrado pelo docente no SIGAA.</p>
                </div>
            </template>

            <section class="painel p-4 space-y-2.5">
                <h1 class="text-base font-semibold">{{ atual?.titulo ?? topico.titulo }}</h1>
                <p class="texto-3 max-w-prose">{{ topico.descricao }}</p>
                <p v-if="interpretes.length" class="text-sm texto-2"><i class="pi pi-users texto-3 mr-1" aria-hidden="true" />Intérprete de Libras da turma: {{ interpretes.map((d) => d.nome).join(', ') }}. Para pedir tradução em Libras, escreva no fórum ou fale com a mediação.</p>
                <template v-if="topico.objetivos?.length">
                    <h2 class="text-sm font-semibold pt-1">O que você vai aprender</h2>
                    <ul class="list-disc pl-5 texto-2 space-y-1"><li v-for="o in topico.objetivos" :key="o">{{ o }}</li></ul>
                </template>
            </section>

            <div v-if="!equipe" class="lg:hidden flex border-b border-[var(--ava-borda)]" role="group" aria-label="Seções da aula">
                <button v-for="a in abasCel" :key="a.valor" type="button" class="aba-cel" :class="{ ativa: abaCel === a.valor }" :aria-pressed="abaCel === a.valor" @click="abaCel = a.valor">{{ a.rotulo }}</button>
            </div>

            <section v-if="atividades.length" class="painel p-4" :class="{ 'max-lg:hidden': !equipe && abaCel !== 'atividades' }" aria-labelledby="atividades-aula">
                <h2 id="atividades-aula" class="text-sm font-semibold mb-1">Atividades desta aula</h2>
                <ul class="divisoria">
                    <li v-for="i in atividades" :id="`atividade-${i.id}`" :key="i.id" class="flex flex-wrap items-center gap-3 py-3 scroll-mt-20">
                        <i :class="tipoIcone[i.atividade.tipo]" class="texto-3" aria-hidden="true" />
                        <div class="min-w-0 flex-1 basis-[13rem]">
                            <Link :href="`${base}?item=${i.id}`" class="font-medium">{{ i.atividade.titulo }}</Link>
                            <div class="text-xs texto-3">
                                {{ i.atividade.tipo === 'encontro' ? `${data(i.atividade.prazo)} às ${hora(i.atividade.prazo)}` : `até ${data(i.atividade.prazo)}, ${hora(i.atividade.prazo)}` }}
                                · {{ i.atividade.avaliacao ?? i.atividade.descricao ?? 'não vale nota' }}
                            </div>
                            <div v-if="!equipe && i.atividade.conclusao && !i.atividade.concluida && !i.atividade.bloqueio" class="text-xs texto-2">{{ i.atividade.conclusao }}<template v-if="i.atividade.progresso"> ({{ i.atividade.progresso }})</template></div>
                        </div>
                        <Tag :value="modalidadeRotulo[i.atividade.modalidade]" :severity="modalidadeSeveridade[i.atividade.modalidade]" />
                        <Tag v-if="!equipe && i.atividade.bloqueio" value="Bloqueada" severity="secondary" icon="pi pi-lock" />
                        <Tag v-else-if="!equipe" :value="etiqueta(i.atividade).rotulo" :severity="etiqueta(i.atividade).severidade" />
                        <template v-if="i.atividade.tipo === 'encontro'">
                            <Tag v-if="!equipe && i.atividade.presenca !== null" :value="i.atividade.presenca ? 'Presente' : 'Falta'" :severity="i.atividade.presenca ? 'success' : 'danger'" />
                            <BotaoLink v-if="i.atividade.gravacao" :href="i.atividade.gravacao" externo label="Gravação" :aria-label="`Gravação de ${i.atividade.titulo} (abre em nova aba)`" icon="pi pi-video" size="small" outlined />
                            <BotaoLink v-else-if="i.atividade.link && i.atividade.situacao === 'agendada'" :href="i.atividade.link" externo label="Entrar na aula" icon="pi pi-external-link" icon-pos="right" size="small" :outlined="urgente !== i.id" />
                        </template>
                        <p v-else-if="!equipe && i.atividade.bloqueio" class="basis-full text-xs texto-2 pl-7"><i class="pi pi-lock text-[0.7rem] mr-1" aria-hidden="true" />{{ i.atividade.bloqueio }}.</p>
                        <BotaoLink v-else-if="i.atividade.tipo === 'forum' && (equipe || !i.atividade.concluida)" :href="forumDe(i.atividade)" :label="equipe ? 'Acompanhar' : 'Participar do fórum'" :aria-label="`${equipe ? 'Acompanhar' : 'Participar do'} fórum ${i.atividade.titulo}`" icon="pi pi-comments" size="small" :outlined="equipe || urgente !== i.id" />
                        <template v-else-if="!equipe && !i.atividade.concluida && ['pendente', 'atrasada'].includes(i.atividade.situacao)">
                            <BotaoLink
                                :href="turma.url_sigaa"
                                externo
                                :label="acaoSigaa[i.atividade.tipo] ?? 'Enviar no SIGAA'"
                                icon="pi pi-external-link"
                                icon-pos="right"
                                size="small"
                                :outlined="urgente !== i.id"
                            />
                        </template>
                    </li>
                </ul>
            </section>

            <Forum v-if="!equipe" :class="{ 'max-lg:hidden': abaCel !== 'duvidas' }" :posts="forum" :acao="`${base}/forum`" />
        </div>

        <aside class="painel p-2.5 lg:sticky lg:top-16" :class="{ 'max-lg:hidden': !equipe && abaCel !== 'roteiro' }" aria-labelledby="roteiro">
            <div class="flex items-baseline justify-between px-1.5 pt-1">
                <h2 id="roteiro" class="text-sm font-semibold">{{ topico.titulo.split(':')[0] }} · roteiro</h2>
                <span v-if="!equipe" class="text-xs texto-3 numero">{{ topico.entregues }} de {{ topico.total }} {{ topico.total === 1 ? 'entrega' : 'entregas' }}</span>
            </div>
            <div v-if="!equipe" class="barra mx-1.5 my-2.5" role="img" :aria-label="`${topico.entregues} de ${topico.total} atividades concluídas na unidade`"><i :style="{ width: `${topico.total ? Math.round(100 * topico.entregues / topico.total) : 0}%` }" /></div>
            <div v-else class="h-2" />
            <ol class="space-y-0.5">
                <li v-for="(i, n) in itens" :key="i.id">
                    <Link
                        :href="`${base}?item=${i.id}`"
                        class="passo"
                        :class="{ atual: atual?.id === i.id }"
                        :aria-current="atual?.id === i.id ? 'step' : undefined"
                    >
                        <i :class="!equipe && i.tipo !== 'atividade' && feitos.includes(i.id) ? 'pi pi-check-circle text-[var(--ava-sucesso)]' : i.tipo === 'atividade' ? (!equipe && i.atividade?.concluida ? 'pi pi-check-circle text-[var(--ava-sucesso)]' : i.atividade?.situacao === 'nao_aberta' || i.atividade?.bloqueio ? 'pi pi-lock texto-3' : !equipe && ['pendente', 'atrasada'].includes(i.atividade?.situacao) ? 'pi pi-circle text-[var(--ava-aviso)]' : 'pi pi-circle texto-3') : atual?.id === i.id ? (i.tipo === 'video' ? 'pi pi-play text-[var(--ava-marca)]' : 'pi pi-file text-[var(--ava-marca)]') : tipoIcone[i.tipo] + ' texto-3'" class="mt-0.5" aria-hidden="true" />
                        <span class="min-w-0">
                            <span class="block font-semibold leading-snug">{{ n + 1 }}. {{ i.titulo }}</span>
                            <span class="block text-xs texto-3">
                                <template v-if="i.tipo === 'atividade' && i.atividade">
                                    <template v-if="i.atividade.situacao === 'nao_aberta'">Abre em {{ data(i.atividade.abre ?? i.atividade.prazo) }}</template>
                                    <template v-else>Atividade<template v-if="!equipe"> · <span :class="i.atividade.bloqueio ? '' : i.atividade.concluida ? 'text-[var(--ava-sucesso)]' : ['pendente', 'atrasada'].includes(i.atividade.situacao) ? 'text-[var(--ava-aviso)]' : ''">{{ i.atividade.bloqueio ? 'bloqueada' : i.atividade.concluida ? (i.atividade.entrega ? `enviado ${data(i.atividade.entrega)}` : 'concluída') : ['pendente', 'atrasada'].includes(i.atividade.situacao) ? `${etiqueta(i.atividade).rotulo.toLowerCase()}, até ${data(i.atividade.prazo)}` : etiqueta(i.atividade).rotulo.toLowerCase() }}</span></template></template>
                                </template>
                                <template v-else>{{ tipoRotulo[i.tipo] }} · {{ i.duracao ?? i.formato }}<template v-if="!equipe && conta_frequencia.includes(i.id)"> · <span :class="feitos.includes(i.id) ? 'text-[var(--ava-sucesso)]' : ''">{{ feitos.includes(i.id) ? 'feito' : 'marcar como feito' }}</span></template></template><template v-if="atual?.id === i.id"> · você está aqui</template>
                            </span>
                        </span>
                    </Link>
                </li>
            </ol>
        </aside>
    </div>
</template>

<style scoped>
/* "Feito": o verde do AVA (passa AA), não o verde do PrimeVue. */
.botao-feito {
    color: var(--ava-sucesso) !important;
    border-color: var(--ava-sucesso) !important;
}
.aba-cel {
    flex: 1;
    min-height: 2.75rem;
    padding: 0.5rem 0.25rem;
    border: 0;
    border-bottom: 2px solid transparent;
    margin-bottom: -1px;
    background: none;
    font: inherit;
    font-size: 0.85rem;
    font-weight: 500;
    color: var(--ava-texto-3);
    cursor: pointer;
}
.aba-cel.ativa {
    color: var(--ava-marca-texto);
    border-color: var(--ava-marca);
    font-weight: 600;
}
.passo {
    display: flex;
    gap: 0.65rem;
    padding: 0.6rem 0.6rem;
    border-radius: 0.5rem;
    color: inherit;
    text-decoration: none;
}
.passo:hover {
    background: var(--ava-suave);
}
.passo.atual {
    background: var(--ava-marca-suave);
    color: var(--ava-marca-texto);
}
.aviso-unidade {
    display: flex;
    gap: 0.5rem;
    align-items: baseline;
    padding: 0.625rem 0.875rem;
    border: 1px solid var(--ava-borda);
    border-radius: 0.75rem;
    background: var(--ava-suave);
    color: var(--ava-texto-2);
}
/* Quadro do player da proposta (escuro, 16:9), também quando o link ainda não foi cadastrado. */
.video-sem-player {
    border-radius: 0.625rem;
    background: #1c1f26;
    color: #e8e8ea;
}
</style>
