<script setup>
import { computed, ref } from 'vue';
import Icone from '@/Components/ds/Icone.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import Button from '@/Components/ds/Button.vue';
import Tag from '@/Components/ds/Tag.vue';
import Forum from '@/Components/Forum.vue';
import { data, hora, modalidadeRotulo, modalidadeSeveridade, nota, situacaoTag, tipoIcone, tipoRotulo } from '@/formato';
import BotaoLink from '@/Components/BotaoLink.vue';
import EntregaAtividade from '@/Components/EntregaAtividade.vue';
import CabecalhoDisciplina from '@/Components/CabecalhoDisciplina.vue';
import RoteiroUnidades from '@/Components/RoteiroUnidades.vue';

const props = defineProps({
    turma: Object,
    topico: Object,
    itens: Array,
    unidades: Array, // a disciplina inteira, para o roteiro
    atual: Object,
    matricula: String,
    entrega: Object, // tarefa ou questionário aberto pelo aluno
    nota_atual: Number, // nota da atividade aberta, como está no SIGAA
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
const arquivoDe = (item) => `/disciplinas/${props.turma.id}/aulas/${props.topico.id}/itens/${item.id}/arquivo`;
// Fórum, tarefa e questionário acontecem no AVA, que grava no SIGAA.
const forumDe = (a) => `/disciplinas/${props.turma.id}/atividades/${a.id}/forum`;
const interpretes = computed(() => (props.turma.docentes ?? []).filter((d) => d.papel === 'interprete'));

// Onde estou (proposta V3): "Unidade 2 · aula 3 de 7". Aula anterior/próxima no topo, item a item; no começo e no
// fim da unidade, leva à unidade vizinha. Atividade bloqueada não vira link.
const posicao = computed(() => props.itens.findIndex((i) => i.id === props.atual?.id) + 1);
const urlAnterior = computed(() => (props.item_anterior && !props.item_anterior.bloqueio ? `${base.value}?item=${props.item_anterior.id}` : !props.item_anterior && props.anterior ? `/disciplinas/${props.turma.id}/aulas/${props.anterior}` : null));
const urlProxima = computed(() => (props.item_proximo ? (props.item_proximo.bloqueio ? null : `${base.value}?item=${props.item_proximo.id}`) : props.proxima_unidade ? `/disciplinas/${props.turma.id}/aulas/${props.proxima_unidade.id}` : null));
const rotuloProxima = computed(() => (props.item_proximo ? `Próxima: ${tipoRotulo[props.item_proximo.tipo]?.toLowerCase()}, ${props.item_proximo.titulo}` : props.proxima_unidade ? `Próxima unidade: ${props.proxima_unidade.titulo}` : ''));
// Celular: abaixo da aula, o roteiro ou as dúvidas, em vez de empilhar tudo.
const abaCel = ref(location.hash === '#duvidas' ? 'duvidas' : 'roteiro'); // "Tirar dúvida" chega com #duvidas
const abasCel = computed(() => [
    { valor: 'roteiro', rotulo: 'Aulas e atividades' },
    { valor: 'unidade', rotulo: 'A unidade' },
    { valor: 'duvidas', rotulo: `Dúvidas (${props.forum.filter((f) => !f.resposta_a).length})` },
]);
// "Marcar como feito" (como no Moodle): só materiais que contam na frequência da EaD; dá para desfazer.
const podeMarcar = computed(() => !props.equipe && !usePage().props.ver_como && props.atual && props.atual.tipo !== 'atividade' && props.conta_frequencia.includes(props.atual.id));
const feito = computed(() => props.feitos.includes(props.atual?.id));
const marcando = ref(false);
const marcar = () => router.post(`/disciplinas/${props.turma.id}/itens/${props.atual.id}/feito`, { feito: !feito.value }, {
    preserveScroll: true,
    onStart: () => (marcando.value = true),
    onFinish: () => (marcando.value = false),
});
</script>

<template>
    <Head :title="`${atual?.titulo ?? topico.titulo} · ${turma.codigo}`" />

    <nav v-if="equipe" class="mb-3 min-w-0 text-xs text-muted-foreground" aria-label="Caminho">
        <Link href="/" class="text-muted-foreground">Início</Link> /
        <Link :href="`/turmas/${turma.id}`" class="text-muted-foreground">{{ turma.codigo }}</Link> /
        <span class="font-medium">{{ topico.titulo.split(':')[0] }}</span>
    </nav>
    <CabecalhoDisciplina v-else :turma="turma" aba="aulas" />

    <!-- Onde estou: a unidade, a posição nela e o nome da aula, com o caminho para a anterior e a próxima. -->
    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <div class="min-w-0">
            <p class="text-xs text-muted-foreground">{{ topico.titulo }}<template v-if="posicao"> · {{ posicao }} de {{ itens.length }}</template> · {{ data(topico.inicio) }} a {{ data(topico.fim) }}<template v-if="equipe"> · você está vendo como equipe<template v-if="polo"> do polo {{ polo }}</template></template></p>
            <h1 class="text-lg font-semibold leading-snug">{{ atual?.titulo ?? topico.titulo }}</h1>
        </div>
        <div class="flex flex-wrap gap-2">
            <BotaoLink v-if="urlAnterior" :href="urlAnterior" :label="item_anterior ? 'Anterior' : 'Unidade anterior'" icon="arrow-left" size="small" severity="secondary" outlined />
            <BotaoLink v-if="urlProxima" :href="urlProxima" :label="item_proximo ? 'Próxima' : 'Próxima unidade'" :aria-label="rotuloProxima" icon="arrow-right" icon-pos="right" size="small" severity="secondary" outlined />
            <span v-else-if="item_proximo?.bloqueio" class="inline-flex items-center gap-1.5 text-xs text-muted-foreground" role="note"><Icone nome="lock" />Próxima bloqueada: {{ item_proximo.bloqueio }}</span>
        </div>
    </div>

    <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_20rem] items-start">
        <div class="space-y-4 min-w-0">
            <p v-if="topico.bloqueio && !equipe" class="aviso-unidade text-sm" role="note">
                <Icone nome="lock" /> {{ topico.bloqueio }}. O conteúdo desta unidade aparece assim que a condição for cumprida.
            </p>
            <p v-else-if="topico.status === 'nao_aberta'" class="aviso-unidade text-sm" role="note">
                <Icone nome="lock" /> Esta unidade abre em {{ data(topico.inicio) }}. O que já foi publicado aparece para consulta; as atividades ainda não recebem entregas.
            </p>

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
                            <Icone nome="video" class="size-6" />
                            <p class="font-semibold">{{ atual.titulo }}<template v-if="atual.duracao"> · {{ atual.duracao }}</template></p>
                            <p v-if="video.tipo === 'externo'" class="text-sm">Este vídeo abre no site de origem.</p>
                            <p v-else class="text-sm">O professor ainda não publicou o link deste vídeo.<template v-if="atual.transcricao"> A transcrição já está disponível abaixo.</template></p>
                            <BotaoLink v-if="video.tipo === 'externo'" :href="video.url" externo label="Abrir em nova janela" icon="external-link" icon-pos="right" size="small" outlined />
                        </div>
                    </div>
                </template>
                <section v-else-if="aberta" class="painel p-5 space-y-3" aria-label="Atividade aberta">
                    <div class="flex flex-wrap items-center gap-2">
                        <Icone :nome="tipoIcone[aberta.tipo]" class="text-muted-foreground" />
                        <span class="text-xs text-muted-foreground">{{ tipoRotulo[aberta.tipo] }} · {{ modalidadeRotulo[aberta.modalidade] }}</span>
                        <Tag v-if="!equipe && aberta.bloqueio" value="Bloqueada" severity="secondary" icon="lock" />
                        <Tag v-else-if="!equipe" :value="etiqueta(aberta).rotulo" :severity="etiqueta(aberta).severidade" />
                        <Tag v-if="!equipe && aberta.tipo === 'encontro' && aberta.presenca != null" :value="aberta.presenca ? 'Presente' : 'Falta'" :severity="aberta.presenca ? 'success' : 'danger'" />
                    </div>
                    <p class="text-sm text-muted-foreground">
                        {{ aberta.tipo === 'encontro' ? `${data(aberta.prazo)} às ${hora(aberta.prazo)}` : `Prazo: ${data(aberta.prazo)}, ${hora(aberta.prazo)}` }}
                        · {{ aberta.avaliacao ?? 'não vale nota' }}
                    </p>
                    <p v-if="nota_atual != null" class="text-sm">Sua nota: <b class="numero">{{ nota(nota_atual) }}</b> <span class="text-muted-foreground">(registrada no SIGAA)</span></p>
                    <p v-if="aberta.descricao" class="max-w-prose">{{ aberta.descricao }}</p>
                    <p v-if="!equipe && aberta.bloqueio" class="text-sm text-muted-foreground"><Icone nome="lock" class="size-3 mr-1" />{{ aberta.bloqueio }}.</p>
                    <p v-else-if="aberta.conclusao" class="text-sm">
                        <Icone nome="flag" class="text-muted-foreground mr-1" />{{ aberta.conclusao }}<span v-if="!equipe && aberta.progresso" class="text-muted-foreground"> ({{ aberta.progresso }})</span>
                    </p>
                    <div v-if="equipe" class="flex flex-wrap gap-2">
                        <BotaoLink v-if="aberta.tipo === 'forum'" :href="forumDe(aberta)" label="Acompanhar o fórum" icon="comments" size="small" outlined />
                        <BotaoLink v-if="aberta.tipo !== 'encontro'" :href="`/turmas/${turma.id}/atividades/${aberta.id}`" label="Ver envios" icon="list" size="small" severity="secondary" outlined />
                    </div>
                    <div v-if="!equipe && !aberta.bloqueio" class="flex flex-wrap gap-2">
                        <template v-if="aberta.tipo === 'encontro'">
                            <BotaoLink v-if="aberta.gravacao" :href="aberta.gravacao" externo label="Gravação" icon="video" size="small" outlined />
                            <BotaoLink v-else-if="aberta.link && aberta.situacao === 'agendada'" :href="aberta.link" externo label="Entrar na aula" icon="external-link" icon-pos="right" size="small" />
                        </template>
                        <BotaoLink v-else-if="aberta.tipo === 'forum'" :href="forumDe(aberta)" :label="aberta.concluida || aberta.situacao === 'atrasada' ? 'Abrir o fórum' : 'Participar do fórum'" icon="comments" size="small" :outlined="aberta.concluida" />
                    </div>
                    <EntregaAtividade v-if="entrega" :key="aberta.id" :turma-id="turma.id" :matricula="matricula" :atividade="aberta" :entrega="entrega" />
                </section>
                <div v-else class="painel p-6 flex items-center gap-4">
                    <Icone :nome="tipoIcone[atual.tipo]" class="size-6 text-muted-foreground" />
                    <div class="flex-1"><div class="font-semibold">{{ atual.titulo }}</div><div class="text-xs text-muted-foreground">{{ atual.formato }}</div></div>
                    <BotaoLink :href="arquivoDe(atual)" externo label="Abrir material" icon="external-link" size="small" outlined />
                </div>

                <div class="flex flex-wrap gap-2 empty:hidden">
                    <Button v-if="podeMarcar" :label="feito ? 'Feito' : 'Marcar como feito'" :icon="feito ? 'check' : 'circle'" size="small" :severity="feito ? 'secondary' : undefined" :outlined="feito" :class="{ 'botao-feito': feito }" :aria-pressed="feito" :loading="marcando" :dica="feito ? 'Clique para desmarcar' : 'Conta na sua frequência'" dica-lado="bottom" @click="marcar" />
                    <Button v-if="atual.transcricao" :label="transcricaoAberta ? 'Ocultar transcrição' : 'Transcrição'" icon="align-left" size="small" severity="secondary" outlined :aria-expanded="transcricaoAberta" aria-controls="transcricao" @click="transcricaoAberta = !transcricaoAberta" />
                    <BotaoLink v-if="atual.arquivo" :href="arquivoDe(atual)" externo :label="atual.arquivo" icon="download" size="small" severity="secondary" outlined />
                    <BotaoLink v-if="atual.url && video.tipo !== 'externo'" :href="atual.url" externo label="Abrir em nova janela" icon="external-link" size="small" severity="secondary" text />
                </div>
                <div v-if="transcricaoAberta" id="transcricao" class="painel p-5 max-h-72 overflow-y-auto text-muted-foreground space-y-3 max-w-prose">
                    <p>[00:00] Olá, pessoal. Nesta aula vamos ver o que é um processo de desenvolvimento de software e por que ele importa.</p>
                    <p>[01:12] Todo processo tem quatro atividades básicas: especificação, projeto e implementação, validação e evolução.</p>
                    <p class="text-xs text-muted-foreground">Transcrição de exemplo. Na versão real, vem do arquivo publicado pelo professor.</p>
                </div>
            </template>

            <div v-if="!equipe" class="lg:hidden flex border-b border-border" role="group" aria-label="Seções da aula">
                <button v-for="a in abasCel" :key="a.valor" type="button" class="aba-cel" :class="{ ativa: abaCel === a.valor }" :aria-pressed="abaCel === a.valor" @click="abaCel = a.valor">{{ a.rotulo }}</button>
            </div>

            <section class="painel p-4 space-y-2.5" :class="{ 'max-lg:hidden': !equipe && abaCel !== 'unidade' }">
                <h2 class="text-sm font-semibold">Sobre esta unidade</h2>
                <p class="text-muted-foreground max-w-prose">{{ topico.descricao }}</p>
                <p v-if="interpretes.length" class="text-sm text-muted-foreground"><Icone nome="users" class="text-muted-foreground mr-1" />Intérprete de Libras da turma: {{ interpretes.map((d) => d.nome).join(', ') }}. Para pedir tradução em Libras, escreva no fórum ou fale com a mediação.</p>
                <template v-if="topico.objetivos?.length">
                    <h3 class="text-sm font-semibold pt-1">O que você vai aprender</h3>
                    <ul class="list-disc pl-5 text-muted-foreground space-y-1"><li v-for="o in topico.objetivos" :key="o">{{ o }}</li></ul>
                </template>
            </section>

            <!-- Equipe: atalhos das atividades da unidade. Para o aluno, elas ficam só no roteiro ao lado. -->
            <section v-if="equipe && atividades.length" class="painel p-4" aria-labelledby="atividades-aula">
                <h2 id="atividades-aula" class="text-sm font-semibold mb-1">Atividades desta unidade</h2>
                <ul class="divisoria">
                    <li v-for="i in atividades" :key="i.id" class="flex flex-wrap items-center gap-3 py-3">
                        <Icone :nome="tipoIcone[i.atividade.tipo]" class="text-muted-foreground" />
                        <div class="min-w-0 flex-1 basis-[13rem]">
                            <Link :href="`${base}?item=${i.id}`" class="font-medium">{{ i.atividade.titulo }}</Link>
                            <div class="text-xs text-muted-foreground">
                                {{ i.atividade.tipo === 'encontro' ? `${data(i.atividade.prazo)} às ${hora(i.atividade.prazo)}` : `até ${data(i.atividade.prazo)}, ${hora(i.atividade.prazo)}` }}
                                · {{ i.atividade.avaliacao ?? i.atividade.descricao ?? 'não vale nota' }}
                            </div>
                        </div>
                        <Tag :value="modalidadeRotulo[i.atividade.modalidade]" :severity="modalidadeSeveridade[i.atividade.modalidade]" />
                        <BotaoLink v-if="i.atividade.gravacao" :href="i.atividade.gravacao" externo label="Gravação" :aria-label="`Gravação de ${i.atividade.titulo} (abre em nova aba)`" icon="video" size="small" outlined />
                        <BotaoLink v-else-if="i.atividade.tipo === 'encontro' && i.atividade.link && i.atividade.situacao === 'agendada'" :href="i.atividade.link" externo label="Entrar na aula" icon="external-link" icon-pos="right" size="small" outlined />
                        <BotaoLink v-else-if="i.atividade.tipo === 'forum'" :href="forumDe(i.atividade)" label="Acompanhar" :aria-label="`Acompanhar fórum ${i.atividade.titulo}`" icon="comments" size="small" outlined />
                    </li>
                </ul>
            </section>

            <Forum v-if="!equipe" :class="{ 'max-lg:hidden': abaCel !== 'duvidas' }" :posts="forum" :acao="`${base}/forum`" />
        </div>

        <aside class="lg:sticky lg:top-16 lg:max-h-[calc(100svh-5rem)] lg:overflow-y-auto" :class="{ 'max-lg:hidden': !equipe && abaCel !== 'roteiro' }" aria-label="Roteiro da disciplina">
            <RoteiroUnidades :turma-id="turma.id" :unidades="unidades" :topico-id="topico.id" :item-id="atual?.id" :equipe="equipe" :feitos="feitos" :conta-frequencia="conta_frequencia" />
        </aside>
    </div>
</template>

<style scoped>
/* "Feito": verde de sucesso do design system. */
.botao-feito {
    color: var(--success) !important;
    border-color: var(--success) !important;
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
    color: var(--muted-foreground);
    cursor: pointer;
}
.aba-cel.ativa {
    color: var(--accent-foreground);
    border-color: var(--primary);
    font-weight: 600;
}
.aviso-unidade {
    display: flex;
    gap: 0.5rem;
    align-items: baseline;
    padding: 0.625rem 0.875rem;
    border: 1px solid var(--border);
    border-radius: var(--radius-xl);
    background: var(--muted);
    color: var(--muted-foreground);
}
/* Quadro do player da proposta (escuro, 16:9), também quando o link ainda não foi cadastrado. */
.video-sem-player {
    border-radius: var(--radius-lg);
    background: var(--foreground);
    color: var(--background);
}
</style>
