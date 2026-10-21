<script setup>
import { computed, ref, watch } from 'vue';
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
import { data, hora, nota, relativo, statusTopicoTag, tipoAvaliacao, tipoIcone, situacaoTag } from '@/formato';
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
// A aba vai para a URL, para o link poder ser compartilhado e o "voltar" funcionar.
watch(aba, (a) => window.history.replaceState(window.history.state, '', `/disciplinas/${props.turma.id}${a === 'visao' ? '' : `?aba=${a}`}`));

const atual = computed(() => props.topicos.find((t) => t.status === 'em_andamento' || t.status === 'pendencias') ?? props.topicos[0]);
const atividadesPorId = computed(() => Object.fromEntries(props.atividades.map((a) => [a.id, a])));

// Reposição e final não entram na conta das avaliações regulares.
const regulares = computed(() => props.avaliacoes.filter((a) => a.tipo === 'regular'));
const complementares = computed(() => props.avaliacoes.filter((a) => a.tipo !== 'regular'));


// Aulas on-line e encontros já realizados, com a presença do aluno e a gravação.
const encontros = computed(() => props.atividades.filter((a) => a.tipo === 'encontro' && new Date(a.prazo) <= new Date()).sort((a, b) => new Date(b.prazo) - new Date(a.prazo)));
</script>

<template>
    <Head :title="turma.nome" />

    <nav class="text-xs texto-3 mb-3" aria-label="Caminho">
        <Link href="/" class="texto-3">Início</Link> / <span class="texto-2">{{ turma.codigo }} {{ turma.nome }}</span>
    </nav>

    <header class="flex flex-wrap items-start justify-between gap-4 mb-5">
        <div class="space-y-1 min-w-0">
            <h1 class="text-2xl font-semibold tracking-tight">{{ turma.nome }}</h1>
            <p class="text-sm texto-3">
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
                        <section class="painel p-5 grid gap-4 sm:grid-cols-3" aria-label="Sua situação">
                            <div><div class="text-2xl font-bold numero">{{ resumo.avaliacoes_com_nota }} de {{ resumo.avaliacoes_regulares }}</div><div class="text-xs texto-3">Avaliações com nota no SIGAA</div></div>
                            <div><div class="text-2xl font-bold numero">{{ resumo.frequencia }}%</div><div class="text-xs texto-3">Frequência · {{ resumo.presencas }} de {{ resumo.aulas_registradas }} aulas</div></div>
                            <div><div class="text-2xl font-bold numero">{{ resumo.entregues }} de {{ resumo.total }}</div><div class="text-xs texto-3">Atividades entregues<template v-if="resumo.atrasadas"> · {{ resumo.atrasadas }} atrasada(s)</template></div></div>
                        </section>

                        <section class="painel p-5" aria-labelledby="unidades">
                            <div class="flex items-baseline justify-between mb-2"><h2 id="unidades" class="text-base font-semibold">Unidades</h2><span class="text-xs texto-3">status calculado pelas entregas</span></div>
                            <ul class="divisoria">
                                <li v-for="t in topicos" :key="t.id" class="flex flex-wrap items-center gap-3 py-3">
                                    <i :class="{ concluida: 'pi pi-check-circle text-[var(--ava-sucesso)]', em_andamento: 'pi pi-circle text-[var(--ava-aviso)]', pendencias: 'pi pi-exclamation-circle text-[var(--ava-perigo)]', nao_aberta: 'pi pi-lock texto-3' }[t.status]" aria-hidden="true" />
                                    <div class="min-w-0 flex-1">
                                        <div class="font-medium">{{ t.titulo }}</div>
                                        <div class="text-xs texto-3">
                                            {{ data(t.inicio) }} a {{ data(t.fim) }}
                                            <template v-if="t.status === 'nao_aberta'"> · abre em {{ data(t.inicio) }}</template>
                                            <template v-else> · {{ t.entregues }} de {{ t.total }} atividades entregues<template v-if="t.proximo_prazo"> · próximo prazo {{ data(t.proximo_prazo) }}</template></template>
                                        </div>
                                    </div>
                                    <Tag :value="statusTopicoTag[t.status].rotulo" :severity="statusTopicoTag[t.status].severidade" />
                                    <BotaoLink v-if="t.status !== 'nao_aberta'" :href="`/disciplinas/${turma.id}/aulas/${t.id}`" :label="t.status === 'concluida' ? 'Revisar' : 'Continuar'" size="small" :outlined="t.status === 'concluida'" />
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
                                        <div class="font-medium">{{ av.nome }}<Tag v-if="tipoAvaliacao[av.tipo]" :value="tipoAvaliacao[av.tipo]" severity="secondary" class="ml-2 !text-[0.65rem]" /></div>
                                        <div class="text-xs texto-3">{{ av.composicao }}</div>
                                    </div>
                                    <Tag v-if="av.resultado" :value="nota(av.resultado.nota)" :severity="av.resultado.nota >= turma.media_aprovacao ? 'success' : 'warn'" class="self-start" />
                                    <span v-else class="text-xs texto-3 numero shrink-0">{{ data(av.data) }}</span>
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
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm numero">
                                <thead class="text-xs texto-3 text-left">
                                    <tr class="border-b border-[var(--ava-borda)]"><th class="py-2 pr-3 font-medium">Avaliação</th><th class="py-2 pr-3 font-medium">Composição</th><th class="py-2 pr-3 font-medium text-right">Nota</th><th class="py-2 font-medium">Comentário do professor</th></tr>
                                </thead>
                                <tbody>
                                    <tr v-for="av in regulares" :key="av.id" class="border-b border-[var(--ava-borda)] align-top">
                                        <td class="py-3 pr-3 font-medium whitespace-nowrap">{{ av.nome }}</td>
                                        <td class="py-3 pr-3 texto-2">{{ av.composicao }}<div v-if="av.presencial || av.discursiva" class="text-xs texto-3">{{ [av.presencial && 'presencial', av.discursiva && 'discursiva'].filter(Boolean).join(' · ') }}</div></td>
                                        <td class="py-3 pr-3 text-right font-semibold">{{ av.resultado ? nota(av.resultado.nota) : data(av.data) }}</td>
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
                                    <span class="numero font-semibold">{{ av.resultado ? nota(av.resultado.nota) : data(av.data) }}</span>
                                </li>
                            </ul>
                            <p class="text-xs texto-3 mt-2">A reposição substitui a menor nota das avaliações regulares, se for maior. A final vale para quem não atingiu a média, conforme o regimento.</p>
                        </template>
                        <p class="mt-4 text-xs texto-3 max-w-prose">As notas aparecem como estão registradas no SIGAA. A média e a situação final são consolidadas pelo professor, no SIGAA.</p>
                    </section>

                    <section class="painel p-5 space-y-3" aria-labelledby="freq">
                        <h2 id="freq" class="text-base font-semibold">Frequência</h2>
                        <div><span class="text-2xl font-bold numero">{{ resumo.frequencia }}%</span> <span class="text-xs texto-3">{{ resumo.presencas }} de {{ resumo.aulas_registradas }} aulas · mínimo {{ turma.frequencia_minima }}%</span></div>
                        <ProgressBar :value="resumo.frequencia" :show-value="false" class="!h-1.5" aria-label="Frequência" />
                        <p class="text-sm">Você ainda pode faltar <b>{{ resumo.faltas_restantes }} {{ resumo.faltas_restantes === 1 ? 'aula' : 'aulas' }}</b> neste semestre.</p>
                        <template v-if="encontros.length">
                            <h3 class="text-sm font-semibold pt-2">Aulas on-line e encontros</h3>
                            <ul class="divisoria text-sm">
                                <li v-for="e in encontros" :key="e.id" class="flex flex-wrap items-center justify-between gap-2 py-2">
                                    <span class="min-w-0"><span class="block">{{ e.titulo }}</span><span class="text-xs texto-3 numero">{{ data(e.prazo) }} às {{ hora(e.prazo) }}</span></span>
                                    <span class="flex items-center gap-2">
                                        <a v-if="e.gravacao" :href="e.gravacao" target="_blank" rel="noopener" class="text-xs font-semibold">Gravação</a>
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
    padding: 0;
    border: 0;
    background: none;
    font: inherit;
    color: var(--ava-marca-texto);
    text-decoration: underline;
    text-underline-offset: 2px;
    cursor: pointer;
}
</style>
