<script setup>
import { computed, nextTick, ref } from 'vue';
import Icone from '@/Components/ds/Icone.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import Button from '@/Components/ds/Button.vue';
import Checkbox from '@/Components/ds/Checkbox.vue';
import Select from '@/Components/ds/Select.vue';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/Components/ui/tabs';
import Tag from '@/Components/ds/Tag.vue';
import BotaoLink from '@/Components/BotaoLink.vue';
import ConversaEquipe from '@/Components/ConversaEquipe.vue';
import EncontrosTurma from '@/Components/EncontrosTurma.vue';
import LancarNotas from '@/Components/LancarNotas.vue';
import LiberacaoTurma from '@/Components/LiberacaoTurma.vue';
import FrequenciaTurma from '@/Components/FrequenciaTurma.vue';
import ListaParticipantes from '@/Components/ListaParticipantes.vue';
import RegraConclusao from '@/Components/RegraConclusao.vue';
import MensagemGrupo from '@/Components/MensagemGrupo.vue';
import { data, hora, nivelTag, nota, plural, relativo, rolagem, tipoAvaliacao, tipoIcone } from '@/formato';

// Turma da equipe, como na proposta V3: quem precisa de atenção, o que falta corrigir e as dúvidas sem resposta.
// Depois das abas da proposta, as que vieram depois (Presença, Notas, Frequência, Liberação, Conversa da equipe).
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
    participantes: Object,
    subgrupo: String, // subgrupo(s) do polo de que a mediação cuida (dividido no AVA)
    liberacao: Object,
    frequencia: Object, // só EaD: pesos da Nota Técnica e % por aluno
    envios: Array, // resumo de envios por atividade, no escopo de quem vê
    correcoes: Array, // entregas enviadas e sem nota no SIGAA
});

// Sem polo fixo, quem vê a turma toda pode filtrar por polo.
const poloFiltro = ref(null);
const polos = computed(() => props.turma.polos.map((p) => ({ rotulo: p, valor: p })));
const alunosVisiveis = computed(() => (poloFiltro.value ? props.alunos.filter((a) => a.polo === poloFiltro.value) : props.alunos));
const atual = computed(() => props.topicos.find((t) => new Date(t.inicio) <= new Date() && new Date(t.fim + 'T23:59') >= new Date()));
const prazoResposta = computed(() => props.turma.oferta.prazo_resposta_horas);
const foraDoPrazo = (d) => Date.now() - new Date(d.publicado_em) > prazoResposta.value * 3600e3;
const respondeDuvidas = computed(() => props.pode.forum_responder);
const mediacao = computed(() => props.participantes.equipe.filter((p) => p.papel === 'mediador'));
const escopoRotulo = computed(() => [props.polo && `polo ${props.polo}`, props.subgrupo && `subgrupo ${props.subgrupo}`].filter(Boolean).join(' · '));

// Os três números da proposta.
const atencao = computed(() => alunosVisiveis.value.filter((a) => a.nivel !== 'em_dia').length);
const aCorrigir = computed(() => props.correcoes.reduce((s, c) => s + c.alunos.length, 0));
const maisAntiga = computed(() => props.correcoes[0] ?? null);
const dias = (iso) => Math.max(0, Math.floor((Date.now() - new Date(iso)) / 864e5));
const duvidasAtrasadas = computed(() => props.duvidas.filter(foraDoPrazo).length);
// Registros pendentes do papel (aparecem como número na aba).
const proximaAvaliacao = computed(() => props.avaliacoes.find((a) => a.tipo === 'regular' && alunosVisiveis.value.some((al) => !a.notas[al.matricula])));
const notasPorLancar = computed(() => (props.pode.lancar_notas && proximaAvaliacao.value ? alunosVisiveis.value.filter((al) => !proximaAvaliacao.value.notas[al.matricula]).length : 0));
const semPresenca = computed(() => (props.pode.registrar_presenca ? props.encontros.filter((e) => new Date(e.prazo) <= new Date() && !alunosVisiveis.value.some((a) => a.matricula in (e.presencas ?? {}))).length : 0));

// Cada aba aparece para quem tem a permissão (Administração › Papéis e permissões).
const secoes = computed(() => [
    { valor: 'acompanhamento', rotulo: 'Acompanhamento', ver: true },
    { valor: 'correcoes', rotulo: 'Correções', n: aCorrigir.value, cor: 'danger', ver: props.pode.envios_ver },
    { valor: 'duvidas', rotulo: 'Dúvidas', n: props.duvidas.length, cor: respondeDuvidas.value ? 'warn' : 'secondary', ver: true },
    { valor: 'participantes', rotulo: 'Participantes', ver: props.pode.participantes },
    { valor: 'presenca', rotulo: 'Presença', n: semPresenca.value, cor: 'warn', ver: props.pode.presenca_registrar || props.pode.acompanhamento },
    { valor: 'notas', rotulo: 'Notas', n: notasPorLancar.value, cor: 'warn', ver: props.pode.notas_ver || props.pode.notas_lancar },
    { valor: 'frequencia', rotulo: 'Frequência', ver: !!props.frequencia && (props.pode.acompanhamento || props.pode.frequencia_pesos) },
    { valor: 'liberacao', rotulo: 'Liberação', ver: props.pode.liberacao || props.pode.acompanhamento },
    { valor: 'equipe', rotulo: 'Conversa da equipe', ver: props.pode.conversa_equipe },
].filter((s) => s.ver));
const aba = ref(secoes.value.some((s) => s.valor === new URLSearchParams(location.search).get('aba')) ? new URLSearchParams(location.search).get('aba') : 'acompanhamento');
const abas = ref(null);
// O cartão leva à aba e põe o foco no painel aberto, para o leitor de tela saber onde está.
const irPara = async (nome) => {
    aba.value = nome;
    // O painel do DS só fica visível depois que a troca de aba é desenhada.
    await nextTick();
    await new Promise(requestAnimationFrame);
    const painel = [...(abas.value?.$el?.querySelectorAll('[role="tabpanel"]') ?? [])].find((el) => el.offsetParent);
    abas.value?.$el?.scrollIntoView({ behavior: rolagem(), block: 'start' });
    painel?.focus({ preventScroll: true });
};
const notasCurtas = (a) => a.resumo.notas.map((n) => `${n.tipo === 'regular' ? n.avaliacao.replace(/[⁡⁢]/g, '').split(' ')[0] : tipoAvaliacao[n.tipo]} ${nota(n.nota)}`).join(' · ');
const freq = (r) => (r.frequencia_ead !== null ? r.frequencia_ead : r.frequencia);

// Seleção na tabela e mensagem aos selecionados.
const selecionados = ref([]);
const todosMarcados = computed({
    get: () => alunosVisiveis.value.length > 0 && alunosVisiveis.value.every((a) => selecionados.value.includes(a.matricula)),
    set: (v) => (selecionados.value = v ? alunosVisiveis.value.map((a) => a.matricula) : []),
});
const mensagem = ref(false);
const aosSelecionados = ref([]);
const abrirMensagem = (lista) => {
    aosSelecionados.value = lista;
    mensagem.value = true;
};
</script>

<template>
    <Head :title="`${turma.codigo} · Turma ${turma.turma}`" />

    <header class="flex flex-wrap items-start justify-between gap-x-4 gap-y-3 mb-4">
        <div class="min-w-0 space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">{{ turma.codigo }} · Turma {{ turma.turma }}</h1>
            <p class="text-sm text-muted-foreground">
                {{ turma.nome }} · {{ plural(alunos.length, 'aluno', 'alunos') }}<template v-if="polo"> do polo {{ polo }}<template v-if="subgrupo"> (subgrupo {{ subgrupo }})</template></template>
                <template v-if="mediacao.length"> · {{ mediacao[0].papel_rotulo.toLowerCase() }} {{ mediacao.map((m) => m.nome).join(', ') }}</template>
                <template v-if="atual"> · {{ atual.titulo.split(':')[0] }} em andamento</template>
            </p>
            <p class="text-xs text-muted-foreground">Você atua como {{ papel_rotulo.toLowerCase() }} · {{ turma.oferta.curso_nome }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <Button v-if="pode.mensagem" label="Aviso à turma" icon="bell" size="small" severity="secondary" outlined @click="abrirMensagem([])" />
            <BotaoLink v-if="pode.editar_sigaa" :href="turma.url_sigaa" externo label="Editar conteúdo no SIGAA" icon="external-link" size="small" severity="secondary" outlined />
        </div>
    </header>

    <div v-if="turma.polos.length && !polo" class="flex flex-wrap items-center gap-3 mb-3">
        <label for="polo" class="text-sm font-medium text-muted-foreground">Polo</label>
        <Select input-id="polo" v-model="poloFiltro" :options="polos" option-label="rotulo" option-value="valor" placeholder="Todos os polos" show-clear class="w-56" size="small" />
        <span class="text-xs text-muted-foreground">{{ alunosVisiveis.length }} de {{ alunos.length }} alunos</span>
    </div>

    <!-- Celular: nove abas não cabem; um seletor mostra todas as seções. -->
    <div class="md:hidden mb-3 grid gap-1">
        <label for="secao" class="text-sm font-medium text-muted-foreground">Seção</label>
        <Select input-id="secao" v-model="aba" :options="secoes" option-label="rotulo" option-value="valor" fluid />
    </div>

    <Tabs ref="abas" v-model="aba" :unmount-on-hide="false" class="gap-4">
        <!-- Muitas abas: quebram em mais de uma linha, nenhuma fica cortada. -->
        <TabsList class="hidden h-auto max-w-full flex-wrap justify-start md:inline-flex">
            <TabsTrigger v-for="s in secoes" :key="s.valor" :value="s.valor" class="h-8 flex-none px-3">{{ s.rotulo }}<Tag v-if="s.n" :value="s.n" :severity="s.cor" class="ml-1.5" /></TabsTrigger>
        </TabsList>
            <TabsContent value="acompanhamento">
                <!-- Resumo para agir: atender, corrigir, responder. -->
                <div class="grid gap-3 sm:grid-cols-3 mb-4">
                    <div class="cartao-numero estatico">
                        <span class="text-xs text-muted-foreground">Precisam de atenção</span>
                        <span class="estatistica"><b :class="{ 'text-destructive': atencao }">{{ plural(atencao, 'aluno', 'alunos') }}</b>
                            <small>frequência abaixo de {{ turma.oferta.atencao_frequencia }}% ou {{ turma.oferta.atencao_atrasadas }}+ entregas atrasadas</small></span>
                    </div>
                    <button type="button" class="cartao-numero" @click="irPara('correcoes')">
                        <span class="text-xs text-muted-foreground">Para corrigir</span>
                        <span class="estatistica"><b>{{ plural(aCorrigir, 'entrega', 'entregas') }}</b>
                            <small v-if="maisAntiga">{{ maisAntiga.atividade.titulo }} · a mais antiga {{ dias(maisAntiga.mais_antiga) === 0 ? 'de hoje' : `há ${dias(maisAntiga.mais_antiga)} ${dias(maisAntiga.mais_antiga) === 1 ? 'dia' : 'dias'}` }}</small>
                            <small v-else>nenhuma entrega esperando nota</small></span>
                    </button>
                    <button type="button" class="cartao-numero" @click="irPara('duvidas')">
                        <span class="text-xs text-muted-foreground">Dúvidas sem resposta</span>
                        <span class="estatistica"><b>{{ duvidas.length }}</b>
                            <small :class="{ '!text-destructive': duvidasAtrasadas }">{{ duvidasAtrasadas ? `${duvidasAtrasadas} há mais de ${prazoResposta} h` : `meta: até ${prazoResposta} h` }}</small></span>
                    </button>
                </div>

                <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_19rem] items-start">
                    <section class="painel p-4 min-w-0 space-y-3" aria-labelledby="alunos-titulo">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <h2 id="alunos-titulo" class="text-sm font-semibold">Alunos</h2>
                            <span class="text-xs text-muted-foreground">Ordenado por quem precisa de atenção</span>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm numero">
                                <caption class="sr-only">Situação de cada aluno</caption>
                                <thead class="text-xs text-muted-foreground text-left">
                                    <tr class="border-b border-border">
                                        <th v-if="pode.mensagem" scope="col" class="py-1.5 pr-2 w-8"><Checkbox v-model="todosMarcados" binary input-id="todos" aria-label="Selecionar todos" /></th>
                                        <th scope="col" class="py-1.5 pr-3 font-semibold">Aluno</th>
                                        <th scope="col" class="py-1.5 pr-3 font-semibold text-right">Entregas</th>
                                        <th scope="col" class="py-1.5 pr-3 font-semibold text-right">Frequência</th>
                                        <th scope="col" class="py-1.5 pr-3 font-semibold">Notas no SIGAA</th>
                                        <th scope="col" class="py-1.5 font-semibold">Situação</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="a in alunosVisiveis" :key="a.matricula" class="border-b border-border last:border-0 align-top">
                                        <td v-if="pode.mensagem" class="py-2 pr-2"><Checkbox v-model="selecionados" :value="a.matricula" :input-id="`sel-${a.matricula}`" :aria-label="`Selecionar ${a.nome}`" /></td>
                                        <th scope="row" class="py-2 pr-3 text-left font-medium">{{ a.nome }}<Button v-if="pode.ver_como_aluno" icon="eye" text size="small" class="!size-7 ml-1 align-middle" dica="Ver como este aluno" :aria-label="`Ver a disciplina como ${a.nome}`" @click="router.post(`/turmas/${turma.id}/ver-como-aluno`, { matricula: a.matricula })" /><span class="block text-xs font-normal text-muted-foreground">{{ a.matricula }}<template v-if="a.polo && !polo"> · {{ a.polo }}</template><template v-if="a.grupos.length"> · {{ a.grupos.join(', ') }}</template></span></th>
                                        <td class="py-2 pr-3 text-right whitespace-nowrap">{{ a.resumo.entregues }} de {{ a.resumo.total }}<span v-if="a.resumo.atrasadas" class="block text-xs text-destructive">{{ plural(a.resumo.atrasadas, 'atrasada', 'atrasadas') }}</span></td>
                                        <td class="py-2 pr-3 text-right whitespace-nowrap">{{ String(freq(a.resumo)).replace('.', ',') }}%<span class="block text-xs text-muted-foreground">{{ a.resumo.frequencia_ead !== null ? 'pelas atividades' : plural(a.resumo.faltas_restantes, 'falta restante', 'faltas restantes') }}</span></td>
                                        <td class="py-2 pr-3">{{ a.resumo.notas.length ? notasCurtas(a) : '–' }}</td>
                                        <td class="py-2">
                                            <Tag :value="nivelTag[a.nivel].rotulo" :severity="nivelTag[a.nivel].severidade" />
                                            <span v-if="a.motivos.length" class="block text-xs text-muted-foreground mt-1 max-w-56">{{ a.motivos.join('; ') }}</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div v-if="pode.mensagem" class="flex flex-wrap items-center gap-3">
                            <Button :label="selecionados.length ? `Enviar mensagem aos selecionados (${selecionados.length})` : 'Enviar mensagem aos selecionados'" icon="send" size="small" severity="secondary" outlined :disabled="!selecionados.length" @click="abrirMensagem(selecionados)" />
                            <span v-if="!selecionados.length" class="text-xs text-muted-foreground">Marque os alunos na tabela.</span>
                        </div>
                        <p class="text-xs text-muted-foreground max-w-prose">Tudo lido do SIGAA: entregas, frequência e notas como estão registradas. O AVA não calcula média; a consolidação é feita no SIGAA.</p>
                    </section>

                    <section class="painel p-4 space-y-2" aria-labelledby="fila-titulo">
                        <h2 id="fila-titulo" class="text-sm font-semibold">Dúvidas sem resposta</h2>
                        <ul class="divisoria text-sm">
                            <li v-for="d in duvidas.slice(0, 4)" :key="d.id" class="py-2">
                                <Link :href="`/disciplinas/${turma.id}/aulas/${d.topico.id}#duvidas`" class="font-semibold no-underline text-inherit hover:underline">"{{ d.texto }}"</Link>
                                <div class="text-xs text-muted-foreground">{{ d.topico.titulo.split(':')[0] }} · {{ d.autor }} · <span :class="{ 'text-destructive': foraDoPrazo(d) }">{{ relativo(d.publicado_em) }}</span></div>
                            </li>
                            <li v-if="!duvidas.length" class="py-3 text-xs text-muted-foreground">Nenhuma dúvida esperando resposta.</li>
                        </ul>
                        <button v-if="duvidas.length > 4" type="button" class="text-xs text-muted-foreground hover:text-primary" @click="irPara('duvidas')">Ver as {{ duvidas.length }} dúvidas</button>
                        <p class="text-xs text-muted-foreground">{{ turma.oferta.rotulos.mediador }} e {{ turma.oferta.rotulos.regente.toLowerCase() }} veem a mesma fila. Quem responder primeiro tira a dúvida da lista.</p>
                    </section>
                </div>
            </TabsContent>

            <TabsContent value="correcoes">
                <div class="space-y-4">
                    <section v-for="c in correcoes" :key="c.atividade.id" class="painel p-4 space-y-2" :aria-labelledby="`cor-${c.atividade.id}`">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h2 :id="`cor-${c.atividade.id}`" class="font-semibold flex items-center gap-2"><Icone :nome="tipoIcone[c.atividade.tipo]" class="text-muted-foreground size-4" />{{ c.atividade.titulo }}</h2>
                                <p class="text-xs text-muted-foreground">prazo {{ data(c.atividade.prazo) }}<template v-if="c.atividade.avaliacao"> · {{ c.atividade.avaliacao }}</template></p>
                            </div>
                            <p class="estatistica text-right"><b>{{ plural(c.alunos.length, 'entrega', 'entregas') }}</b><small>a mais antiga {{ dias(c.mais_antiga) === 0 ? 'de hoje' : `há ${dias(c.mais_antiga)} ${dias(c.mais_antiga) === 1 ? 'dia' : 'dias'}` }}</small></p>
                        </div>
                        <ul class="divisoria text-sm">
                            <li v-for="a in c.alunos" :key="a.matricula" class="flex flex-wrap justify-between gap-x-3 py-1.5"><span class="font-medium">{{ a.nome }}</span><span class="text-xs text-muted-foreground numero">enviou {{ data(a.enviado_em) }}, {{ hora(a.enviado_em) }}</span></li>
                        </ul>
                        <div class="flex flex-wrap gap-2">
                            <BotaoLink :href="`/turmas/${turma.id}/atividades/${c.atividade.id}`" :label="c.atividade.tipo === 'questionario' ? 'Ver envios' : 'Dar notas'" icon="list" size="small" outlined />
                            <BotaoLink v-if="c.atividade.tipo === 'questionario'" :href="turma.url_sigaa" externo label="Corrigir no SIGAA" icon="external-link" size="small" severity="secondary" outlined />
                        </div>
                    </section>
                    <p v-if="!correcoes.length" class="painel p-6 text-center text-muted-foreground"><Icone nome="check-circle" class="text-success mr-1" />Nenhuma entrega esperando nota.</p>

                    <!-- Por atividade: quantos do seu grupo enviaram; a lista nominal fica na página da atividade. -->
                    <section v-if="envios.length" class="painel" aria-labelledby="envios-titulo">
                        <h2 id="envios-titulo" class="text-sm font-semibold px-4 pt-4 pb-1">Envios por atividade</h2>
                        <ul class="divisoria">
                            <li v-for="e in envios" :key="e.id" class="flex flex-wrap items-center gap-x-4 gap-y-1 px-4 py-2.5 text-sm">
                                <Icone :nome="tipoIcone[e.tipo]" class="text-muted-foreground" />
                                <Link :href="`/turmas/${turma.id}/atividades/${e.id}`" class="flex-1 min-w-[12rem] font-medium">{{ e.titulo }}</Link>
                                <span class="text-xs text-muted-foreground">{{ e.encerrada ? 'encerrada' : 'até' }} {{ data(e.prazo) }}</span>
                                <span class="numero min-w-[9rem]">{{ e.enviados }} de {{ e.participantes }} enviaram</span>
                                <span class="text-xs min-w-[7rem]" :class="e.atrasados ? 'text-destructive' : 'text-muted-foreground'">{{ e.atrasados ? `${e.atrasados} sem envio no prazo` : e.a_avaliar ? `${e.a_avaliar} a avaliar` : '' }}</span>
                            </li>
                        </ul>
                    </section>
                </div>
            </TabsContent>

            <TabsContent value="duvidas">
                <div class="painel p-4">
                    <p class="text-sm text-muted-foreground mb-2 max-w-prose">Toda a equipe da turma vê a mesma fila. Quem responder primeiro tira a dúvida da lista. Meta deste curso: responder em até {{ prazoResposta }} horas.</p>
                    <ul v-if="duvidas.length" class="divisoria">
                        <li v-for="d in duvidas" :key="d.id" class="flex flex-wrap items-center gap-3 py-3">
                            <div class="min-w-0 flex-1 basis-[14rem]">
                                <p class="font-medium max-w-prose">"{{ d.texto }}"</p>
                                <p class="text-xs text-muted-foreground">
                                    {{ d.topico.titulo }} · {{ d.autor }} · {{ relativo(d.publicado_em) }}
                                    <span v-if="foraDoPrazo(d)" class="font-medium text-destructive"> · fora do prazo</span>
                                </p>
                            </div>
                            <BotaoLink :href="`/disciplinas/${turma.id}/aulas/${d.topico.id}#duvidas`" :label="respondeDuvidas ? 'Responder' : 'Ver dúvida'" :aria-label="`${respondeDuvidas ? 'Responder' : 'Ver'} dúvida de ${d.autor}`" size="small" :outlined="respondeDuvidas" :text="!respondeDuvidas" />
                        </li>
                    </ul>
                    <p v-else class="py-6 text-center text-muted-foreground">Nenhuma dúvida esperando resposta.</p>
                </div>
            </TabsContent>

            <TabsContent value="participantes">
                <ListaParticipantes v-bind="participantes" />
            </TabsContent>

            <TabsContent value="presenca">
                <EncontrosTurma :turma-id="turma.id" :encontros="encontros" :alunos="alunosVisiveis" :pode-registrar="pode.registrar_presenca" />
            </TabsContent>

            <TabsContent value="notas">
                <LancarNotas :turma-id="turma.id" :avaliacoes="avaliacoes" :alunos="alunosVisiveis" :pode-lancar="pode.lancar_notas" :rotulo-responsavel="turma.oferta.rotulos.regente" :rotulo-mediacao="turma.oferta.rotulos.mediador" :polo="polo" />
            </TabsContent>

            <TabsContent v-if="frequencia" value="frequencia">
                <FrequenciaTurma :turma-id="turma.id" :frequencia="frequencia" :alunos="alunosVisiveis" :topicos="topicos" :pode-editar="pode.pesos_frequencia" />
            </TabsContent>

            <TabsContent value="liberacao">
                <div class="space-y-5">
                    <LiberacaoTurma :turma-id="turma.id" :liberacao="liberacao" :avaliacoes="avaliacoes" :pode-editar="pode.liberar" />
                    <RegraConclusao :turma-id="turma.id" :conclusao="liberacao.conclusao" :topicos="liberacao.topicos" :pode-editar="pode.liberar" />
                </div>
            </TabsContent>

            <TabsContent value="equipe">
                <ConversaEquipe :mensagens="mensagens" :acao="`/turmas/${turma.id}/equipe`" />
            </TabsContent>
    </Tabs>

    <MensagemGrupo v-if="pode.mensagem" v-model:visivel="mensagem" :turma-id="turma.id" :alunos="alunos" :envios="envios" :grupo="escopoRotulo" :selecionados="aosSelecionados" />
</template>

<style scoped>
/* Cartões de número da proposta (atenção, corrigir, dúvidas); os dois últimos levam à aba. */
.cartao-numero {
    display: grid;
    gap: 0.35rem;
    align-content: start;
    padding: 0.875rem;
    text-align: left;
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    background: var(--card);
    font: inherit;
    color: inherit;
    cursor: pointer;
}
.cartao-numero:hover {
    border-color: var(--input);
}
.cartao-numero.estatico {
    cursor: default;
}
.cartao-numero.estatico:hover {
    border-color: var(--border);
}
</style>
