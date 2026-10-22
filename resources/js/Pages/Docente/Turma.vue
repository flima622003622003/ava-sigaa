<script setup>
import { computed, nextTick, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Column from 'primevue/column';
import DataTable from 'primevue/datatable';
import Select from 'primevue/select';
import Tab from 'primevue/tab';
import TabList from 'primevue/tablist';
import TabPanel from 'primevue/tabpanel';
import TabPanels from 'primevue/tabpanels';
import Tabs from 'primevue/tabs';
import Tag from 'primevue/tag';
import BotaoLink from '@/Components/BotaoLink.vue';
import ConversaEquipe from '@/Components/ConversaEquipe.vue';
import EncontrosTurma from '@/Components/EncontrosTurma.vue';
import LancarNotas from '@/Components/LancarNotas.vue';
import LiberacaoTurma from '@/Components/LiberacaoTurma.vue';
import FrequenciaTurma from '@/Components/FrequenciaTurma.vue';
import RegraConclusao from '@/Components/RegraConclusao.vue';
import Pessoa from '@/Components/Pessoa.vue';
import MensagemGrupo from '@/Components/MensagemGrupo.vue';
import { data, nivelTag, nota, plural, relativo, rolagem, tipoAvaliacao, tipoIcone } from '@/formato';

const props = defineProps({
    turma: Object,
    papel: String,
    papel_rotulo: String,
    polo: String, // quem atua em um polo já recebe só os alunos dele
    pode: Object,
    alunos: Array,
    duvidas: Array,
    avaliacoes: Array,
    topicos: Array,
    encontros: Array,
    mensagens: Array,
    participantes: Object, // aqui só a equipe, mostrada no topo; a lista de alunos é a aba Alunos
    subgrupo: String, // subgrupo(s) do polo de que a mediação cuida (dividido no AVA)
    liberacao: Object,
    frequencia: Object, // só EaD: pesos da Nota Técnica e % por aluno
    envios: Array, // resumo de envios por atividade, no escopo de quem vê
});

const mensagem = ref(false);
const escopoRotulo = computed(() => [props.polo && `polo ${props.polo}`, props.subgrupo && `subgrupo ${props.subgrupo}`].filter(Boolean).join(' · '));

// Mesma lógica da disciplina: situação dos alunos, o que acontece nas aulas, o que registrar e, por fim, a conversa interna.
const secoes = computed(() => [
    { valor: 'acompanhamento', rotulo: 'Alunos' },
    { valor: 'duvidas', rotulo: props.duvidas.length ? `Dúvidas (${props.duvidas.length})` : 'Dúvidas' },
    { valor: 'presenca', rotulo: 'Presença' },
    { valor: 'notas', rotulo: 'Notas' },
    ...(props.frequencia ? [{ valor: 'frequencia', rotulo: 'Frequência' }] : []),
    { valor: 'liberacao', rotulo: 'Liberação' },
    { valor: 'equipe', rotulo: 'Conversa da equipe' },
]);
const aba = ref('acompanhamento');
const abas = ref(null);
// A pendência leva à aba e põe o foco no painel aberto, para o leitor de tela saber onde está.
const irPara = async (nome) => {
    aba.value = nome;
    await nextTick();
    const painel = [...(abas.value?.$el?.querySelectorAll('[role="tabpanel"]') ?? [])].find((el) => el.offsetParent);
    abas.value?.$el?.scrollIntoView({ behavior: rolagem(), block: 'start' });
    painel?.focus({ preventScroll: true });
};
const notasCurtas = (a) => a.resumo.notas.map((n) => `${n.tipo === 'regular' ? n.avaliacao.split(' ')[0] : tipoAvaliacao[n.tipo]} ${nota(n.nota)}`).join(' · ');

// Sem polo fixo, quem vê a turma toda pode filtrar por polo.
const poloFiltro = ref(null);
const polos = computed(() => props.turma.polos.map((p) => ({ rotulo: p, valor: p })));
const alunosVisiveis = computed(() => (poloFiltro.value ? props.alunos.filter((a) => a.polo === poloFiltro.value) : props.alunos));
const atual = computed(() => props.topicos.find((t) => new Date(t.inicio) <= new Date() && new Date(t.fim + 'T23:59') >= new Date()));
const prazoResposta = computed(() => props.turma.oferta.prazo_resposta_horas);
const foraDoPrazo = (d) => Date.now() - new Date(d.publicado_em) > prazoResposta.value * 3600e3;
const respondeDuvidas = computed(() => ['regente', 'mediador', 'monitoria', 'interprete'].includes(props.papel));

// Pendências do papel de quem vê: o topo responde "o que eu faço agora" (DESIGN.md, Regra do Agora Primeiro).
const atencao = computed(() => alunosVisiveis.value.filter((a) => a.nivel !== 'em_dia').length);
const proximaAvaliacao = computed(() => props.avaliacoes.find((a) => a.tipo === 'regular' && alunosVisiveis.value.some((al) => !a.notas[al.matricula])));
const notasPorLancar = computed(() => (proximaAvaliacao.value ? alunosVisiveis.value.filter((al) => !proximaAvaliacao.value.notas[al.matricula]).length : 0));
const semPresenca = computed(() => props.encontros.filter((e) => new Date(e.prazo) <= new Date() && !alunosVisiveis.value.some((a) => a.matricula in (e.presencas ?? {}))).length);
const duvidasAtrasadas = computed(() => props.duvidas.filter(foraDoPrazo).length);
// Quem não responde dúvidas só acompanha a fila: informação neutra, nunca em vermelho.
const pendencias = computed(() => [
    { aba: 'acompanhamento', icone: 'pi pi-user', n: atencao.value, texto: atencao.value === 1 ? 'aluno precisa de atenção' : 'alunos precisam de atenção', detalhe: 'veja o motivo de cada um', emDia: 'todos os alunos em dia', alerta: true },
    props.pode.lancar_notas && { aba: 'notas', icone: 'pi pi-pencil', n: notasPorLancar.value, texto: notasPorLancar.value === 1 ? 'nota por lançar' : 'notas por lançar', detalhe: proximaAvaliacao.value?.nome, emDia: 'notas lançadas' },
    props.pode.registrar_presenca && { aba: 'presenca', icone: 'pi pi-check-square', n: semPresenca.value, texto: semPresenca.value === 1 ? 'presença por registrar' : 'presenças por registrar', detalhe: 'aulas on-line e encontros já realizados', emDia: 'presenças registradas' },
    respondeDuvidas.value
        ? { aba: 'duvidas', icone: 'pi pi-comments', n: props.duvidas.length, texto: props.duvidas.length === 1 ? 'dúvida sem resposta' : 'dúvidas sem resposta', detalhe: duvidasAtrasadas.value ? `${duvidasAtrasadas.value} fora do prazo de ${prazoResposta.value} h` : `meta: responder em até ${prazoResposta.value} h`, emDia: 'nenhuma dúvida esperando', alerta: duvidasAtrasadas.value > 0 }
        : { aba: 'duvidas', icone: 'pi pi-comments', n: props.duvidas.length, texto: props.duvidas.length === 1 ? 'dúvida aguardando a mediação' : 'dúvidas aguardando a mediação', detalhe: 'você acompanha; quem responde é a mediação e o professor', emDia: 'nenhuma dúvida esperando' },
].filter(Boolean));
// Zerado não ocupa célula: vai para uma linha "Em dia".
const ativas = computed(() => pendencias.value.filter((p) => p.n));
const emDia = computed(() => pendencias.value.filter((p) => !p.n));
const colunasLg = { 1: 'lg:grid-cols-1', 2: 'lg:grid-cols-2', 3: 'lg:grid-cols-3', 4: 'lg:grid-cols-4' };
</script>

<template>
    <Head :title="`${turma.codigo} · Turma ${turma.turma}`" />

    <nav class="text-xs texto-3 mb-3" aria-label="Caminho"><Link href="/" class="texto-3">Início</Link> / <span class="texto-2">{{ turma.codigo }} · Turma {{ turma.turma }}</span></nav>

    <header class="flex flex-wrap items-start justify-between gap-x-4 gap-y-3 mb-5">
        <div class="min-w-0 space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">{{ turma.nome }}</h1>
            <p class="text-sm texto-3">
                <span class="codigo">{{ turma.codigo }} · Turma {{ turma.turma }}</span> · {{ turma.oferta.curso_nome }} · <span class="etiqueta-modalidade">{{ turma.modalidade.rotulo }}</span><template v-if="atual"> · {{ atual.titulo.split(':')[0] }} em andamento</template>
            </p>
            <p class="text-sm texto-2">Você atua como <b class="font-medium">{{ papel_rotulo.toLowerCase() }}</b><template v-if="polo"> do polo {{ polo }}<template v-if="subgrupo"> · subgrupo {{ subgrupo }}</template> · {{ plural(alunos.length, 'aluno', 'alunos') }}</template><template v-else> · {{ plural(alunos.length, 'aluno', 'alunos') }}</template></p>
            <ul class="flex flex-wrap gap-x-5 gap-y-2 pt-2" aria-label="Equipe da turma">
                <li v-for="p in participantes.equipe" :key="p.login"><Pessoa :nome="p.nome" :papel="p.papel" :rotulo="p.polo ? `${p.papel_rotulo} · polo ${p.polo}` : p.papel_rotulo" /></li>
            </ul>
        </div>
        <BotaoLink v-if="papel === 'regente'" :href="turma.url_sigaa" externo label="Editar conteúdo no SIGAA" icon="pi pi-external-link" icon-pos="right" size="small" severity="secondary" outlined />
    </header>

    <!-- Divisórias de 1px pela própria grade (gap sobre o fundo da borda), em qualquer número de colunas. -->
    <section class="mb-6" aria-label="Pendências">
        <div v-if="ativas.length" class="painel grid grid-cols-2 gap-px overflow-hidden !bg-[var(--ava-borda)]" :class="colunasLg[ativas.length]">
            <button
                v-for="(p, i) in ativas"
                :key="p.aba"
                type="button"
                class="pendencia"
                :class="{ 'col-span-2 lg:col-span-1': ativas.length % 2 && i === ativas.length - 1 }"
                @click="irPara(p.aba)"
            >
                <i :class="p.icone" class="texto-3 mt-1" aria-hidden="true" />
                <span class="min-w-0">
                    <span class="block leading-snug"><b class="numero text-xl" :class="{ 'text-[var(--ava-perigo)]': p.alerta && p.aba === 'acompanhamento' }">{{ p.n }}</b> <span class="text-sm">{{ p.texto }}</span></span>
                    <span v-if="p.detalhe" class="block text-xs texto-3" :class="{ '!text-[var(--ava-perigo)]': p.alerta && p.aba === 'duvidas' }">{{ p.detalhe }}<span class="sr-only">. Abre a aba correspondente.</span></span>
                </span>
            </button>
        </div>
        <p v-if="emDia.length" class="text-xs texto-2" :class="{ 'mt-2': ativas.length }">
            <i class="pi pi-check-circle text-[var(--ava-sucesso)] mr-1" aria-hidden="true" />Em dia: {{ emDia.map((p) => p.emDia).join(' · ') }}
        </p>
    </section>

    <div v-if="turma.polos.length && !polo" class="flex flex-wrap items-center gap-3 mb-4">
        <label for="polo" class="text-sm font-medium texto-2">Polo</label>
        <Select input-id="polo" v-model="poloFiltro" :options="polos" option-label="rotulo" option-value="valor" placeholder="Todos os polos" show-clear class="w-56" />
        <span class="text-xs texto-3">{{ alunosVisiveis.length }} de {{ alunos.length }} alunos</span>
    </div>

    <!-- Celular: seis abas não cabem; um seletor mostra todas as seções sem cortar nenhuma. -->
    <div class="md:hidden mb-3 grid gap-1">
        <label for="secao" class="text-sm font-medium texto-2">Seção</label>
        <Select input-id="secao" v-model="aba" :options="secoes" option-label="rotulo" option-value="valor" fluid />
    </div>

    <Tabs ref="abas" v-model:value="aba" scrollable>
        <TabList class="max-md:!hidden">
            <Tab value="acompanhamento">Alunos</Tab>
            <Tab value="duvidas">Dúvidas <Tag v-if="duvidas.length" :value="duvidas.length" :severity="respondeDuvidas ? 'warn' : 'secondary'" class="ml-1" /></Tab>
            <Tab value="presenca">Presença</Tab>
            <Tab value="notas">Notas</Tab>
            <Tab v-if="frequencia" value="frequencia">Frequência</Tab>
            <Tab value="liberacao">Liberação</Tab>
            <Tab value="equipe">Conversa da equipe</Tab>
        </TabList>
        <TabPanels class="!px-0 !bg-transparent">
            <TabPanel value="acompanhamento">
                <div v-if="pode.mensagem" class="flex justify-end mb-3">
                    <Button label="Mensagem aos alunos" icon="pi pi-send" size="small" outlined @click="mensagem = true" />
                </div>
                <!-- Desktop: tabela ordenável. -->
                <div class="painel overflow-hidden hidden md:block">
                    <DataTable :value="alunosVisiveis" data-key="matricula" size="small" striped-rows sort-mode="single" scrollable>
                        <Column field="nome" header="Aluno" sortable>
                            <template #body="{ data: a }"><div class="font-medium">{{ a.nome }}</div><div class="text-xs texto-3 numero">{{ a.matricula }}<template v-if="a.polo && !polo"> · {{ a.polo }}</template><template v-if="a.grupos.length"> · {{ a.grupos.join(', ') }}</template></div></template>
                        </Column>
                        <Column header="Situação" sort-field="nivel" sortable>
                            <template #body="{ data: a }">
                                <Tag :value="nivelTag[a.nivel].rotulo" :severity="nivelTag[a.nivel].severidade" />
                                <div v-if="a.motivos.length" class="text-xs texto-3 mt-1 max-w-56">{{ a.motivos.join('; ') }}</div>
                            </template>
                        </Column>
                        <Column header="Entregas" sort-field="resumo.entregues" sortable>
                            <template #body="{ data: a }"><span class="numero">{{ a.resumo.entregues }} de {{ a.resumo.total }}</span><div v-if="a.resumo.atrasadas" class="text-xs text-[var(--ava-perigo)]">{{ plural(a.resumo.atrasadas, 'atrasada', 'atrasadas') }}</div></template>
                        </Column>
                        <!-- EaD com pesos: a frequência é a das atividades; presencial: o diário do SIGAA. -->
                        <Column header="Frequência" :sort-field="(a) => a.resumo.frequencia_ead ?? a.resumo.frequencia" sortable>
                            <template #body="{ data: a }">
                                <template v-if="a.resumo.frequencia_ead !== null"><span class="numero">{{ String(a.resumo.frequencia_ead).replace('.', ',') }}%</span><div class="text-xs texto-3">pelas atividades</div></template>
                                <template v-else><span class="numero">{{ a.resumo.frequencia }}%</span><div class="text-xs texto-3">{{ plural(a.resumo.faltas_restantes, 'falta restante', 'faltas restantes') }}</div></template>
                            </template>
                        </Column>
                        <Column header="Aulas on-line" sort-field="resumo.encontros_presente" sortable>
                            <template #body="{ data: a }"><span class="numero">{{ a.resumo.encontros_registrados ? `${a.resumo.encontros_presente} de ${a.resumo.encontros_registrados}` : '–' }}</span></template>
                        </Column>
                        <Column header="Notas no SIGAA" sort-field="resumo.avaliacoes_com_nota" sortable>
                            <template #body="{ data: a }">
                                <span class="numero">{{ a.resumo.notas.length ? notasCurtas(a) : '–' }}</span>
                                <div class="text-xs texto-3">{{ a.resumo.avaliacoes_com_nota }} de {{ a.resumo.avaliacoes_regulares }} avaliações</div>
                            </template>
                        </Column>
                    </DataTable>
                </div>

                <!-- Celular: cada aluno vira um cartão, com a situação à vista. -->
                <ul class="painel divisoria md:hidden" aria-label="Alunos">
                    <li v-for="a in alunosVisiveis" :key="a.matricula" class="px-4 py-3 space-y-1.5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0"><div class="font-medium">{{ a.nome }}</div><div class="text-xs texto-3 numero">{{ a.matricula }}<template v-if="a.polo && !polo"> · {{ a.polo }}</template><template v-if="a.grupos.length"> · {{ a.grupos.join(', ') }}</template></div></div>
                            <Tag :value="nivelTag[a.nivel].rotulo" :severity="nivelTag[a.nivel].severidade" class="shrink-0" />
                        </div>
                        <p v-if="a.motivos.length" class="text-xs texto-2">{{ a.motivos.join('; ') }}</p>
                        <dl class="grid grid-cols-2 gap-2 text-xs">
                            <div><dt class="texto-3">Entregas</dt><dd class="numero font-medium">{{ a.resumo.entregues }} de {{ a.resumo.total }}</dd></div>
                            <div><dt class="texto-3">Frequência</dt><dd class="numero font-medium">{{ String(a.resumo.frequencia_ead ?? a.resumo.frequencia).replace('.', ',') }}%</dd></div>
                            <div><dt class="texto-3">Aulas on-line</dt><dd class="numero font-medium">{{ a.resumo.encontros_registrados ? `${a.resumo.encontros_presente} de ${a.resumo.encontros_registrados}` : '–' }}</dd></div>
                            <div><dt class="texto-3">Notas no SIGAA</dt><dd class="numero font-medium">{{ a.resumo.notas.length ? notasCurtas(a) : '–' }}</dd></div>
                        </dl>
                    </li>
                </ul>

                <p class="mt-3 text-xs texto-3 max-w-prose">
                    Tudo lido do SIGAA: entregas, diário de frequência e notas como estão registradas. O AVA não calcula média; a consolidação é feita no SIGAA.
                    <template v-if="frequencia?.resumo.configurada">
                        Na EaD, a frequência é a das atividades (Nota Técnica 6/2025): <b class="font-medium">Risco</b> se, mesmo concluindo o que ainda está aberto, não alcança {{ turma.frequencia_minima }}%, ou nota registrada abaixo de 5;
                        <b class="font-medium">Atenção</b> se está abaixo do esperado até hoje, {{ turma.oferta.atencao_atrasadas }} ou mais entregas atrasadas, ou nota registrada abaixo de {{ nota(turma.media_aprovacao) }}.
                    </template>
                    <template v-else>
                    <b class="font-medium">Risco</b>: no limite de faltas ou alguma nota registrada abaixo de 5.
                    <b class="font-medium">Atenção</b>: frequência abaixo de {{ turma.oferta.atencao_frequencia }}%, {{ turma.oferta.atencao_atrasadas }} ou mais entregas atrasadas, ou alguma nota registrada abaixo de {{ nota(turma.media_aprovacao) }}.
                    </template>
                </p>

                <!-- Por atividade: quantos do seu grupo enviaram; a lista nominal fica na página da atividade. -->
                <section v-if="envios.length" class="painel mt-5" aria-labelledby="envios-titulo">
                    <h2 id="envios-titulo" class="font-semibold px-5 pt-5 pb-2">Envios por atividade</h2>
                    <ul class="divisoria">
                        <li v-for="e in envios" :key="e.id" class="flex flex-wrap items-center gap-x-4 gap-y-1 px-5 py-2.5 text-sm">
                            <i :class="tipoIcone[e.tipo]" class="texto-3" aria-hidden="true" />
                            <Link :href="`/turmas/${turma.id}/atividades/${e.id}`" class="flex-1 min-w-[12rem] font-medium">{{ e.titulo }}</Link>
                            <span class="text-xs texto-3">{{ e.encerrada ? 'encerrada' : 'até' }} {{ data(e.prazo) }}</span>
                            <span class="numero min-w-[9rem]">{{ e.enviados }} de {{ e.participantes }} enviaram</span>
                            <span class="text-xs min-w-[7rem]" :class="e.atrasados ? 'text-[var(--ava-perigo)]' : 'texto-3'">{{ e.atrasados ? `${e.atrasados} sem envio no prazo` : e.a_avaliar ? `${e.a_avaliar} a avaliar` : '' }}</span>
                        </li>
                    </ul>
                </section>
            </TabPanel>

            <TabPanel value="notas">
                <LancarNotas :turma-id="turma.id" :avaliacoes="avaliacoes" :alunos="alunosVisiveis" :pode-lancar="pode.lancar_notas" :rotulo-responsavel="turma.oferta.rotulos.regente" :rotulo-mediacao="turma.oferta.rotulos.mediador" :polo="polo" />
            </TabPanel>

            <TabPanel value="presenca">
                <EncontrosTurma :turma-id="turma.id" :encontros="encontros" :alunos="alunosVisiveis" :pode-registrar="pode.registrar_presenca" />
            </TabPanel>

            <TabPanel value="duvidas">
                <div class="painel p-5">
                    <p class="text-sm texto-2 mb-3 max-w-prose">Toda a equipe da turma vê a mesma fila. Quem responder primeiro tira a dúvida da lista. Meta deste curso: responder em até {{ prazoResposta }} horas.</p>
                    <ul v-if="duvidas.length" class="divisoria">
                        <li v-for="d in duvidas" :key="d.id" class="flex flex-wrap items-center gap-3 py-3">
                            <div class="min-w-0 flex-1 basis-[14rem]">
                                <p class="font-medium max-w-prose">"{{ d.texto }}"</p>
                                <p class="text-xs texto-3">
                                    {{ d.topico.titulo }} · {{ d.autor }} · {{ relativo(d.publicado_em) }}
                                    <span v-if="foraDoPrazo(d)" class="font-medium text-[var(--ava-perigo)]"> · fora do prazo</span>
                                </p>
                            </div>
                            <BotaoLink
                                :href="`/disciplinas/${turma.id}/aulas/${d.topico.id}#duvidas`"
                                :label="respondeDuvidas ? 'Responder' : 'Ver dúvida'"
                                :aria-label="`${respondeDuvidas ? 'Responder' : 'Ver'} dúvida de ${d.autor}`"
                                size="small"
                                :outlined="respondeDuvidas"
                                :text="!respondeDuvidas"
                            />
                        </li>
                    </ul>
                    <p v-else class="py-6 text-center texto-3">Nenhuma dúvida esperando resposta.</p>
                </div>
            </TabPanel>

            <TabPanel v-if="frequencia" value="frequencia">
                <FrequenciaTurma :turma-id="turma.id" :frequencia="frequencia" :alunos="alunosVisiveis" :topicos="topicos" :pode-editar="pode.pesos_frequencia" />
            </TabPanel>

            <TabPanel value="liberacao">
                <div class="space-y-5">
                    <LiberacaoTurma :turma-id="turma.id" :liberacao="liberacao" :avaliacoes="avaliacoes" :pode-editar="pode.liberar" />
                    <RegraConclusao :turma-id="turma.id" :conclusao="liberacao.conclusao" :topicos="liberacao.topicos" :pode-editar="pode.liberar" />
                </div>
            </TabPanel>

            <TabPanel value="equipe">
                <ConversaEquipe :mensagens="mensagens" :acao="`/turmas/${turma.id}/equipe`" />
            </TabPanel>
        </TabPanels>
    </Tabs>

    <MensagemGrupo v-if="pode.mensagem" v-model:visivel="mensagem" :turma-id="turma.id" :alunos="alunos" :envios="envios" :grupo="escopoRotulo" />
</template>

<style scoped>
.pendencia {
    display: flex;
    gap: 0.625rem;
    align-items: flex-start;
    padding: 0.75rem 0.875rem;
    text-align: left;
    background: var(--ava-painel);
    border: 0;
    font: inherit;
    color: inherit;
    cursor: pointer;
}
.pendencia:hover {
    background: var(--ava-suave);
}
/* Sobre o fundo suave, o texto 3 cai abaixo de 4,5:1; no hover ele sobe para o texto 2. */
.pendencia:hover .texto-3 {
    color: var(--ava-texto-2);
}
.pendencia:focus-visible {
    outline-offset: -2px;
}
</style>
