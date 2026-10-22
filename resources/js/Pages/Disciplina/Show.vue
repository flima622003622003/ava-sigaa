<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import Tabs from 'primevue/tabs';
import TabList from 'primevue/tablist';
import Tab from 'primevue/tab';
import TabPanels from 'primevue/tabpanels';
import TabPanel from 'primevue/tabpanel';
import Tag from 'primevue/tag';
import ProgressBar from 'primevue/progressbar';
import Select from 'primevue/select';
import PrazoItem from '@/Components/PrazoItem.vue';
import Pessoa from '@/Components/Pessoa.vue';
import { data, hora, nota, plural, relativo, statusTopicoTag, tipoAvaliacao, tipoIcone, situacaoTag } from '@/formato';
import BotaoLink from '@/Components/BotaoLink.vue';
import ListaParticipantes from '@/Components/ListaParticipantes.vue';

const props = defineProps({
    turma: Object,
    resumo: Object,
    topicos: Array,
    atividades: Array,
    avaliacoes: Array,
    frequencia: Object,
    participantes: Object,
    avisos: Array,
    frequencia_ead: Object, // EaD: % pela conclusão das atividades (Nota Técnica 6/2025)
});

// Percurso do curso: o que é, com quem, o que estudar, o que entregar, como está indo.
const secoes = [
    { valor: 'visao', rotulo: 'Visão geral' },
    { valor: 'plano', rotulo: 'Plano de curso' },
    { valor: 'participantes', rotulo: 'Participantes' },
    { valor: 'aulas', rotulo: 'Aulas' },
    { valor: 'atividades', rotulo: 'Atividades' },
    { valor: 'notas', rotulo: 'Notas e frequência' },
];
const abas = secoes.map((s) => s.valor);
const aba = ref(abas.includes(new URLSearchParams(location.search).get('aba')) ? new URLSearchParams(location.search).get('aba') : 'visao');
// A aba vai para a URL: o link pode ser compartilhado e o "voltar" do navegador volta à aba anterior.
const abaDaUrl = () => (abas.includes(new URLSearchParams(location.search).get('aba')) ? new URLSearchParams(location.search).get('aba') : 'visao');
let vindoDoVoltar = false;
watch(aba, (a) => {
    if (vindoDoVoltar) return (vindoDoVoltar = false);
    window.history.pushState(window.history.state, '', `/disciplinas/${props.turma.id}${a === 'visao' ? '' : `?aba=${a}`}`);
});
const aoVoltar = () => {
    vindoDoVoltar = true;
    aba.value = abaDaUrl();
};
window.addEventListener('popstate', aoVoltar);
onBeforeUnmount(() => window.removeEventListener('popstate', aoVoltar));

const atual = computed(() => props.topicos.find((t) => t.status === 'em_andamento' || t.status === 'pendencias') ?? props.topicos[0]);
const atividadesPorId = computed(() => Object.fromEntries(props.atividades.map((a) => [a.id, a])));

// Próximo passo (Regra do Agora Primeiro): o que está atrasado e o que vence ou acontece nos próximos 7 dias.
const proximos = computed(() => {
    const limite = Date.now() + 7 * 864e5;
    return props.atividades
        .filter((a) => a.situacao === 'atrasada' || (['pendente', 'agendada'].includes(a.situacao) && new Date(a.prazo) <= limite))
        .sort((a, b) => (b.situacao === 'atrasada') - (a.situacao === 'atrasada') || new Date(a.prazo) - new Date(b.prazo))
        .slice(0, 3);
});
// Cor da barra pela distância do mínimo: verde com folga, aviso perto do limite, perigo abaixo.
const corFrequencia = computed(() => {
    const f = props.resumo.frequencia;
    const minimo = props.turma.frequencia_minima;
    return f < minimo ? 'barra-perigo' : f < minimo + 10 ? 'barra-aviso' : 'barra-ok';
});

// Reposição e final não entram na conta das avaliações regulares.
const regulares = computed(() => props.avaliacoes.filter((a) => a.tipo === 'regular'));
const complementares = computed(() => props.avaliacoes.filter((a) => a.tipo !== 'regular'));


// Aulas on-line e encontros já realizados, com a presença do aluno e a gravação.
const encontros = computed(() => props.atividades.filter((a) => a.tipo === 'encontro' && new Date(a.prazo) <= new Date()).sort((a, b) => new Date(b.prazo) - new Date(a.prazo)));
</script>

<template>
    <Head :title="turma.nome" />

    <nav class="text-xs texto-3 mb-3" aria-label="Caminho">
        <Link href="/" class="texto-3">Início</Link> / <span class="texto-2">{{ turma.codigo }}</span>
    </nav>

    <header class="flex flex-wrap items-start justify-between gap-4 mb-5">
        <div class="space-y-1 min-w-0">
            <h1 class="text-2xl font-semibold tracking-tight">{{ turma.nome }}</h1>
            <p class="text-sm texto-3">
                <span class="etiqueta-modalidade mr-1">{{ turma.modalidade.rotulo }}</span>
                <span class="codigo">{{ turma.codigo }} · Turma {{ turma.turma }} · {{ turma.periodo }}</span>
                · {{ turma.ch_total }} h<template v-if="turma.ch_distancia"> ({{ turma.ch_presencial }} h presenciais + {{ turma.ch_distancia }} h a distância)</template>
                · {{ turma.horario }}<template v-if="$page.props.usuario.polo"> · polo {{ $page.props.usuario.polo }}</template>
                · <button type="button" class="link-texto" @click="aba = 'participantes'">{{ participantes.alunos.length }} {{ participantes.alunos.length === 1 ? 'aluno' : 'alunos' }}</button>
            </p>
        </div>
        <!-- A equipe fica aqui no topo; a aba Participantes lista só os alunos. -->
        <div class="flex flex-wrap items-center gap-x-5 gap-y-3">
            <Pessoa v-for="p in participantes.equipe" :key="p.login" :nome="p.nome" :papel="p.papel" :rotulo="p.polo ? `${p.papel_rotulo} · polo ${p.polo}` : p.papel_rotulo" />
            <BotaoLink :href="`/disciplinas/${turma.id}/aulas/${atual.id}#duvidas`" label="Tirar dúvida" icon="pi pi-comments" size="small" outlined />
        </div>
    </header>

    <!-- Celular: seis abas não cabem; um seletor mostra todas as seções sem cortar nenhuma. -->
    <div class="md:hidden mb-3 grid gap-1">
        <label for="secao" class="text-sm font-medium texto-2">Seção</label>
        <Select input-id="secao" v-model="aba" :options="secoes" option-label="rotulo" option-value="valor" fluid />
    </div>

    <Tabs v-model:value="aba" scrollable>
        <TabList class="max-md:!hidden">
            <Tab v-for="s in secoes" :key="s.valor" :value="s.valor">{{ s.rotulo }}</Tab>
        </TabList>
        <TabPanels class="!px-0 !bg-transparent">
            <!-- Visão geral -->
            <TabPanel value="visao">
                <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem] items-start">
                    <div class="space-y-6 min-w-0">
                        <section class="painel p-5" aria-labelledby="proximo-passo">
                            <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-2">
                                <div>
                                    <h2 id="proximo-passo" class="text-base font-semibold">Próximo passo</h2>
                                    <p class="text-xs texto-3">atrasados e o que vence nos próximos 7 dias</p>
                                </div>
                                <BotaoLink v-if="atual && atual.status !== 'nao_aberta'" :href="`/disciplinas/${turma.id}/aulas/${atual.id}`" :label="`Continuar ${atual.titulo.split(':')[0]}`" icon="pi pi-arrow-right" icon-pos="right" size="small" />
                            </div>
                            <div v-if="proximos.length" class="divisoria mt-1">
                                <PrazoItem v-for="a in proximos" :key="a.id" :atividade="a" :mostrar-turma="false" />
                            </div>
                            <p v-else class="py-3 text-sm texto-2">Nada vence nos próximos 7 dias nesta disciplina.</p>
                        </section>

                        <!-- Situação em uma linha: o que já está registrado no SIGAA, sem cartão de número grande. -->
                        <p class="resumo-linha text-sm texto-2" aria-label="Sua situação">
                            <span><b class="numero">{{ resumo.avaliacoes_com_nota }} de {{ resumo.avaliacoes_regulares }}</b> avaliações com nota no SIGAA</span>
                            <span v-if="resumo.frequencia_ead !== null"><b class="numero">{{ String(resumo.frequencia_ead).replace('.', ',') }}%</b> de frequência pelas atividades</span>
                            <span v-else><b class="numero">{{ resumo.frequencia }}%</b> de frequência ({{ resumo.presencas }} de {{ plural(resumo.aulas_registradas, 'aula', 'aulas') }})</span>
                            <span><b class="numero">{{ resumo.entregues }} de {{ resumo.total }}</b> atividades entregues<template v-if="resumo.atrasadas"> · <span class="text-[var(--ava-perigo)]">{{ plural(resumo.atrasadas, 'atrasada', 'atrasadas') }}</span></template></span>
                        </p>

                        <section class="painel p-5" aria-labelledby="unidades">
                            <div class="flex items-baseline justify-between mb-2"><h2 id="unidades" class="text-base font-semibold">Unidades</h2><span class="text-xs texto-3">situação pela entrega das atividades</span></div>
                            <ul class="divisoria">
                                <li v-for="t in topicos" :key="t.id" class="flex flex-wrap items-center gap-3 py-3">
                                    <i :class="{ concluida: 'pi pi-check-circle text-[var(--ava-sucesso)]', em_andamento: 'pi pi-circle text-[var(--ava-aviso)]', pendencias: 'pi pi-exclamation-circle text-[var(--ava-perigo)]', nao_aberta: 'pi pi-lock texto-3' }[t.status]" aria-hidden="true" />
                                    <div class="min-w-0 flex-1 basis-[calc(100%-2rem)] sm:basis-0">
                                        <div class="font-medium">{{ t.titulo }}</div>
                                        <div class="text-xs texto-3">
                                            {{ data(t.inicio) }} a {{ data(t.fim) }}
                                            <template v-if="t.bloqueio"> · {{ t.bloqueio }}</template>
                                            <template v-else-if="t.status !== 'nao_aberta'"> · {{ t.entregues }} de {{ t.total }} atividades entregues<template v-if="t.proximo_prazo"> · próximo prazo {{ data(t.proximo_prazo) }}</template></template>
                                        </div>
                                    </div>
                                    <Tag :value="statusTopicoTag[t.status].rotulo" :severity="statusTopicoTag[t.status].severidade" class="ml-7 sm:ml-0" />
                                    <!-- Contornado: o botão cheio da área é o "Continuar" do Próximo passo. -->
                                    <BotaoLink v-if="t.status !== 'nao_aberta' && !t.bloqueio" :href="`/disciplinas/${turma.id}/aulas/${t.id}`" :label="t.status === 'concluida' ? 'Revisar' : 'Abrir'" :aria-label="`${t.status === 'concluida' ? 'Revisar' : 'Abrir'} ${t.titulo}`" size="small" outlined />
                                </li>
                            </ul>
                        </section>
                    </div>

                    <aside class="space-y-6">
                        <section class="painel p-5" aria-labelledby="avaliado">
                            <h2 id="avaliado" class="text-base font-semibold mb-2">Como você é avaliado</h2>
                            <ul class="divisoria">
                                <li v-for="av in avaliacoes" :key="av.id" class="flex justify-between gap-3 py-2.5">
                                    <div class="min-w-0">
                                        <div class="font-medium">{{ av.nome }}<Tag v-if="tipoAvaliacao[av.tipo]" :value="tipoAvaliacao[av.tipo]" severity="secondary" class="ml-2 !text-[0.7rem]" /></div>
                                        <div class="text-xs texto-3">{{ av.composicao }}</div>
                                    </div>
                                    <Tag v-if="av.resultado" :value="nota(av.resultado.nota)" :severity="av.resultado.nota >= turma.media_aprovacao ? 'success' : 'warn'" class="self-start" />
                                    <span v-else class="text-xs texto-3 numero shrink-0">em {{ data(av.data) }}</span>
                                </li>
                            </ul>
                        </section>
                        <section class="painel p-5" aria-labelledby="avisos-turma" v-if="avisos.length">
                            <h2 id="avisos-turma" class="text-base font-semibold mb-2">Avisos</h2>
                            <ul class="divisoria">
                                <li v-for="a in avisos" :key="a.id" class="py-2.5">
                                    <div class="font-medium">{{ a.titulo }}</div>
                                    <p class="text-xs texto-2">{{ a.texto }}</p>
                                    <div class="text-xs texto-3">{{ a.autor }} · {{ relativo(a.publicado_em) }}</div>
                                </li>
                            </ul>
                        </section>
                    </aside>
                </div>
            </TabPanel>

            <!-- Aulas -->
            <TabPanel value="aulas">
                <div class="space-y-4">
                    <section v-for="t in topicos" :key="t.id" class="painel p-5">
                        <div class="flex flex-wrap items-center justify-between gap-3 mb-1">
                            <h2 class="font-semibold">{{ t.titulo }}</h2>
                            <Tag :value="statusTopicoTag[t.status].rotulo" :severity="statusTopicoTag[t.status].severidade" />
                        </div>
                        <p class="text-sm texto-2 mb-3">{{ t.descricao }}</p>
                        <ul v-if="t.status !== 'nao_aberta'" class="divisoria">
                            <li v-for="item in t.itens" :key="item.id">
                                <Link :href="`/disciplinas/${turma.id}/aulas/${t.id}${item.tipo === 'atividade' ? '' : `?item=${item.id}`}`" class="flex items-center gap-3 py-2.5 no-underline text-inherit hover:text-[var(--ava-marca-texto)]">
                                    <i :class="tipoIcone[item.tipo === 'atividade' ? atividadesPorId[item.atividade_id]?.tipo : item.tipo]" class="texto-3" aria-hidden="true" />
                                    <span class="flex-1">{{ item.tipo === 'atividade' ? atividadesPorId[item.atividade_id]?.titulo : item.titulo }}</span>
                                    <span class="text-xs texto-3">{{ item.duracao ?? item.formato }}</span>
                                    <Tag v-if="item.tipo === 'atividade' && atividadesPorId[item.atividade_id]" :value="situacaoTag[atividadesPorId[item.atividade_id].situacao].rotulo" :severity="situacaoTag[atividadesPorId[item.atividade_id].situacao].severidade" />
                                </Link>
                            </li>
                        </ul>
                        <p v-else class="text-sm texto-3">Abre em {{ data(t.inicio) }}.</p>
                    </section>
                </div>
            </TabPanel>

            <!-- Atividades -->
            <TabPanel value="atividades">
                <section class="painel p-5">
                    <div class="divisoria">
                        <PrazoItem v-for="a in atividades" :key="a.id" :atividade="a" :mostrar-turma="false" />
                    </div>
                </section>
            </TabPanel>

            <!-- Notas e frequência -->
            <TabPanel value="notas">
                <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem] items-start">
                    <section class="painel p-5 min-w-0" aria-labelledby="avaliacoes">
                        <div class="flex flex-wrap items-baseline justify-between gap-2 mb-3">
                            <h2 id="avaliacoes" class="text-base font-semibold">Avaliações</h2>
                            <span class="text-xs texto-3">Média para aprovação: {{ nota(turma.media_aprovacao) }}</span>
                        </div>
                        <!-- Celular: lista empilhada; a tabela de 4 colunas quebrava palavra por palavra. -->
                        <ul class="divisoria md:hidden text-sm">
                            <li v-for="av in regulares" :key="av.id" class="py-3 space-y-1">
                                <div class="flex items-baseline justify-between gap-3">
                                    <span class="font-medium">{{ av.nome }}</span>
                                    <span v-if="av.resultado" class="numero font-semibold">{{ nota(av.resultado.nota) }}</span>
                                    <span v-else class="numero text-xs texto-3">– · em {{ data(av.data) }}</span>
                                </div>
                                <p class="text-xs texto-2">{{ av.composicao }}</p>
                                <p v-if="av.resultado?.comentario" class="text-xs texto-2">Comentário do professor: {{ av.resultado.comentario }}</p>
                            </li>
                        </ul>
                        <div class="overflow-x-auto hidden md:block" tabindex="0" aria-label="Tabela de avaliações">
                            <table class="w-full text-sm numero">
                                <thead class="text-xs texto-3 text-left">
                                    <tr class="border-b border-[var(--ava-borda)]"><th class="py-2 pr-3 font-medium">Avaliação</th><th class="py-2 pr-3 font-medium">Composição</th><th class="py-2 pr-3 font-medium text-right">Nota</th><th class="py-2 font-medium">Comentário do professor</th></tr>
                                </thead>
                                <tbody>
                                    <tr v-for="av in regulares" :key="av.id" class="border-b border-[var(--ava-borda)] align-top">
                                        <td class="py-3 pr-3 font-medium whitespace-nowrap">{{ av.nome }}</td>
                                        <td class="py-3 pr-3 texto-2">{{ av.composicao }}<div v-if="av.presencial || av.discursiva" class="text-xs texto-3">{{ [av.presencial && 'presencial', av.discursiva && 'discursiva'].filter(Boolean).join(' · ') }}</div></td>
                                        <td class="py-3 pr-3 text-right"><span v-if="av.resultado" class="font-semibold">{{ nota(av.resultado.nota) }}</span><span v-else class="text-xs texto-3 whitespace-nowrap">– · em {{ data(av.data) }}</span></td>
                                        <td class="py-3 texto-2">{{ av.resultado?.comentario ?? '–' }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <template v-if="complementares.length">
                            <h3 class="text-sm font-semibold mt-5 mb-1">Reposição e avaliação final</h3>
                            <ul class="divisoria text-sm">
                                <li v-for="av in complementares" :key="av.id" class="flex flex-wrap justify-between gap-2 py-2.5">
                                    <div class="min-w-0"><span class="font-medium">{{ av.nome }}</span><div class="text-xs texto-3">{{ av.composicao }}</div></div>
                                    <span v-if="av.resultado" class="numero font-semibold">{{ nota(av.resultado.nota) }}</span><span v-else class="numero text-xs texto-3">em {{ data(av.data) }}</span>
                                </li>
                            </ul>
                            <p class="text-xs texto-3 mt-2">A reposição substitui a menor nota das avaliações regulares, se for maior. A final vale para quem não atingiu a média, conforme o regimento.</p>
                        </template>
                        <p class="mt-4 text-xs texto-3 max-w-prose">As notas aparecem como estão registradas no SIGAA. A média e a situação final são consolidadas pelo professor, no SIGAA.</p>
                    </section>

                    <section class="painel p-5 space-y-3" aria-labelledby="freq">
                        <h2 id="freq" class="text-base font-semibold">Frequência</h2>
                        <!-- EaD: a frequência vem da conclusão das atividades, cada uma com o seu peso. -->
                        <div v-if="frequencia_ead" class="space-y-2">
                            <div><span class="text-2xl font-bold numero">{{ String(frequencia_ead.percentual).replace('.', ',') }}%</span> <span class="text-xs texto-3">pelas atividades concluídas</span></div>
                            <!-- Neutra: no meio do curso um número baixo é normal, não é alerta. -->
                            <ProgressBar :value="frequencia_ead.percentual" :show-value="false" class="!h-1.5 barra-neutra" aria-label="Frequência pelas atividades" />
                            <ul class="divisoria text-sm">
                                <li v-for="i in frequencia_ead.itens" :key="i.titulo" class="flex items-center justify-between gap-2 py-1.5">
                                    <span class="flex items-center gap-2 min-w-0"><i :class="i.concluida ? 'pi pi-check-circle text-[var(--ava-sucesso)]' : 'pi pi-circle texto-3'" aria-hidden="true" /><span class="truncate">{{ i.titulo }}</span><span class="sr-only">{{ i.concluida ? ', concluída' : ', a fazer' }}</span></span>
                                    <span class="numero texto-2 shrink-0">{{ String(i.peso).replace('.', ',') }}%</span>
                                </li>
                            </ul>
                            <p class="text-xs texto-3">Cada atividade concluída soma o seu peso. O professor registra o percentual no SIGAA.</p>
                            <h3 class="text-sm font-semibold pt-2">Diário de frequência</h3>
                            <p class="text-xs texto-3">Os encontros presenciais registrados no SIGAA.</p>
                        </div>
                        <div v-if="!frequencia_ead"><span class="text-2xl font-bold numero">{{ resumo.frequencia }}%</span> <span class="text-xs texto-3">{{ resumo.presencas }} de {{ plural(resumo.aulas_registradas, 'aula', 'aulas') }} · mínimo {{ turma.frequencia_minima }}%</span></div>
                        <ProgressBar v-if="!frequencia_ead" :value="resumo.frequencia" :show-value="false" class="!h-1.5" :class="corFrequencia" aria-label="Frequência" />
                        <p v-if="!frequencia_ead" class="text-sm">Você ainda pode faltar <b>{{ resumo.faltas_restantes }} {{ resumo.faltas_restantes === 1 ? 'aula' : 'aulas' }}</b> neste semestre.</p>
                        <template v-if="encontros.length">
                            <h3 class="text-sm font-semibold pt-2">Aulas on-line e encontros</h3>
                            <ul class="divisoria text-sm">
                                <li v-for="e in encontros" :key="e.id" class="flex flex-wrap items-center justify-between gap-2 py-2">
                                    <span class="min-w-0"><span class="block">{{ e.titulo }}</span><span class="text-xs texto-3 numero">{{ data(e.prazo) }} às {{ hora(e.prazo) }}</span></span>
                                    <span class="flex items-center gap-2">
                                        <a v-if="e.gravacao" :href="e.gravacao" target="_blank" rel="noopener" class="inline-flex min-h-6 items-center text-xs font-semibold" :aria-label="`Gravação de ${e.titulo} (abre em nova aba)`">Gravação</a>
                                        <Tag :value="e.presenca === null ? 'Sem registro' : e.presenca ? 'Presente' : 'Falta'" :severity="e.presenca === null ? 'secondary' : e.presenca ? 'success' : 'danger'" />
                                    </span>
                                </li>
                            </ul>
                            <h3 class="text-sm font-semibold pt-2">Diário de frequência</h3>
                        </template>
                        <ul class="divisoria text-sm max-h-72 overflow-y-auto" tabindex="0" aria-label="Diário de frequência">
                            <li v-for="a in frequencia.aulas" :key="a.data" class="flex justify-between py-2">
                                <span class="numero">{{ data(a.data) }}</span>
                                <Tag :value="a.presente ? 'Presente' : 'Falta'" :severity="a.presente ? 'success' : 'danger'" />
                            </li>
                        </ul>
                    </section>
                </div>
            </TabPanel>

            <!-- Participantes: alunos com o grupo, como no Moodle (dados do SIGAA); a equipe está no topo -->
            <TabPanel value="participantes">
                <ListaParticipantes v-bind="participantes" />
            </TabPanel>

            <!-- Plano de curso -->
            <TabPanel value="plano">
                <div class="grid gap-6 lg:grid-cols-2 items-start">
                    <section class="painel p-5 space-y-3">
                        <h2 class="text-base font-semibold">Ementa</h2>
                        <p class="texto-2 max-w-prose">{{ turma.ementa ?? 'Ementa não cadastrada no SIGAA.' }}</p>
                        <template v-if="turma.objetivos.length">
                            <h2 class="text-base font-semibold pt-2">Objetivos</h2>
                            <ul class="list-disc pl-5 texto-2 space-y-1"><li v-for="o in turma.objetivos" :key="o">{{ o }}</li></ul>
                        </template>
                    </section>
                    <section class="painel p-5 space-y-3">
                        <h2 class="text-base font-semibold">Bibliografia básica</h2>
                        <ul class="space-y-2 text-sm"><li v-for="b in turma.bibliografia.basica" :key="b.referencia" class="flex gap-2 justify-between"><span class="texto-2">{{ b.referencia }}</span><Tag v-if="b.virtual" value="Biblioteca virtual" severity="success" class="self-start shrink-0" /></li></ul>
                        <h2 class="text-base font-semibold pt-2">Bibliografia complementar</h2>
                        <ul class="space-y-2 text-sm"><li v-for="b in turma.bibliografia.complementar" :key="b.referencia" class="flex gap-2 justify-between"><span class="texto-2">{{ b.referencia }}</span><Tag v-if="b.virtual" value="Biblioteca virtual" severity="success" class="self-start shrink-0" /></li></ul>
                        <p v-if="!turma.bibliografia.basica.length" class="texto-3 text-sm">Bibliografia não cadastrada no SIGAA.</p>
                    </section>
                </div>
            </TabPanel>
        </TabPanels>
    </Tabs>
</template>

<style scoped>
.link-texto {
    display: inline-flex;
    align-items: center;
    min-height: 1.5rem;
    padding: 0;
    border: 0;
    background: none;
    font: inherit;
    color: var(--ava-marca-texto);
    text-decoration: underline;
    text-underline-offset: 2px;
    cursor: pointer;
}
.resumo-linha {
    display: flex;
    flex-wrap: wrap;
    gap: 0.25rem 1.25rem;
    padding: 0 0.25rem;
}
.barra-neutra :deep(.p-progressbar-value) {
    background: var(--ava-texto-2);
}
.barra-ok :deep(.p-progressbar-value) {
    background: var(--ava-sucesso);
}
.barra-aviso :deep(.p-progressbar-value) {
    background: var(--ava-aviso);
}
.barra-perigo :deep(.p-progressbar-value) {
    background: var(--ava-perigo);
}
</style>
