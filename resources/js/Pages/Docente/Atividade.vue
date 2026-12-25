<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import Button from '@/Components/ds/Button.vue';
import SelectButton from '@/Components/ds/SelectButton.vue';
import Tag from '@/Components/ds/Tag.vue';
import BotaoLink from '@/Components/BotaoLink.vue';
import LancarNotas from '@/Components/LancarNotas.vue';
import MensagemGrupo from '@/Components/MensagemGrupo.vue';
import { data, hora, nota, tipoRotulo } from '@/formato';

// Resumo de envios de uma atividade para a equipe (F12): números do escopo e a lista, quem precisa de ação primeiro.
const props = defineProps({
    turma: Object,
    atividade: Object,
    resumo: Object, // { participantes, enviados, a_avaliar, atrasados, encerrada, alunos: [...] }
    polo: String,
    subgrupo: String,
    pode: Object,
    unidade: Object,
    nota_pelo_ava: Boolean, // fórum e tarefa que valem nota; a do questionário é calculada pelo SIGAA
});

// Mesma entrada de notas da aba Notas, com a atividade no lugar da avaliação: só quem enviou recebe nota.
const enviaram = computed(() => props.resumo.alunos.filter((a) => a.enviado_em));
const comoAvaliacao = computed(() => [{
    id: props.atividade.id,
    nome: props.atividade.titulo,
    composicao: props.atividade.avaliacao,
    tipo: 'regular',
    notas: Object.fromEntries(enviaram.value.filter((a) => a.nota !== null).map((a) => [a.matricula, { nota: a.nota, lancada_por: a.lancada_por, lancada_em: a.avaliado_em }])),
}]);
const explicacao = computed(() => {
    if (props.atividade.tipo === 'questionario') return 'A nota do questionário é calculada pelo SIGAA e só aparece aqui. Questão discursiva é corrigida lá.';
    if (!props.nota_pelo_ava) return 'Esta atividade não vale nota.';
    return 'Envios e notas como estão no SIGAA.';
});

const situacao = {
    atrasado: { rotulo: 'Sem envio · prazo vencido', severidade: 'danger' },
    sem_envio: { rotulo: 'Sem envio', severidade: 'warn' },
    a_avaliar: { rotulo: 'A avaliar', severidade: 'info' },
    enviado: { rotulo: 'Enviado', severidade: 'success' },
    avaliado: { rotulo: 'Avaliado', severidade: 'success' },
};
const filtros = [
    { valor: 'todos', rotulo: 'Todos' },
    { valor: 'sem_envio', rotulo: 'Sem envio' },
    { valor: 'a_avaliar', rotulo: 'A avaliar' },
];
const filtro = ref('todos');
const lista = computed(() => props.resumo.alunos.filter((a) => filtro.value === 'todos'
    || (filtro.value === 'sem_envio' ? ['sem_envio', 'atrasado'].includes(a.situacao) : a.situacao === 'a_avaliar')));
const semEnvio = computed(() => props.resumo.alunos.filter((a) => ['sem_envio', 'atrasado'].includes(a.situacao)));
const escopo = computed(() => [props.polo && `polo ${props.polo}`, props.subgrupo && `subgrupo ${props.subgrupo}`].filter(Boolean).join(' · '));

const mensagem = ref(false);
// A prévia da mensagem usa os mesmos números desta página.
const alunosMsg = computed(() => props.resumo.alunos.map((a) => ({ matricula: a.matricula })));
const enviosMsg = computed(() => [{ id: props.atividade.id, titulo: props.atividade.titulo, sem_envio: semEnvio.value.map((a) => a.matricula) }]);
</script>

<template>
    <Head :title="`Envios · ${atividade.titulo}`" />

    <nav class="text-xs text-muted-foreground mb-3" aria-label="Caminho">
        <Link href="/" class="text-muted-foreground">Início</Link> /
        <Link :href="`/turmas/${turma.id}`" class="text-muted-foreground">{{ turma.codigo }} · Turma {{ turma.turma }}</Link> /
        <span class="text-muted-foreground">Envios</span>
    </nav>

    <header class="flex flex-wrap items-start justify-between gap-3 mb-5">
        <div class="min-w-0 space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">{{ atividade.titulo }}</h1>
            <p class="text-sm text-muted-foreground">
                {{ tipoRotulo[atividade.tipo] }} · {{ resumo.encerrada ? `encerrada em ${data(atividade.prazo)}` : `até ${data(atividade.prazo)}, ${hora(atividade.prazo)}` }}<template v-if="unidade"> · {{ unidade.titulo }}</template>
            </p>
            <p class="text-xs text-muted-foreground">{{ atividade.conclusao }}<template v-if="escopo"> · você vê os alunos do {{ escopo }}</template></p>
        </div>
        <div class="flex flex-wrap gap-2">
            <BotaoLink v-if="atividade.tipo === 'forum'" :href="`/disciplinas/${turma.id}/atividades/${atividade.id}/forum`" label="Abrir o fórum" icon="comments" size="small" outlined />
            <BotaoLink v-if="atividade.tipo === 'questionario'" :href="turma.url_sigaa" externo label="Abrir no SIGAA" icon="external-link" icon-pos="right" size="small" severity="secondary" outlined />
        </div>
    </header>

    <dl class="numeros painel mb-5">
        <div><dt>Alunos</dt><dd class="numero">{{ resumo.participantes }}</dd></div>
        <div><dt>Enviaram</dt><dd class="numero">{{ resumo.enviados }}</dd></div>
        <div v-if="atividade.tipo !== 'forum' || nota_pelo_ava"><dt>A avaliar</dt><dd class="numero">{{ resumo.a_avaliar }}</dd></div>
        <div><dt>{{ resumo.encerrada ? 'Sem envio no prazo' : 'Ainda sem envio' }}</dt><dd class="numero" :class="{ 'text-destructive': resumo.atrasados }">{{ resumo.encerrada ? resumo.atrasados : resumo.participantes - resumo.enviados }}</dd></div>
    </dl>

    <section v-if="nota_pelo_ava && pode.lancar_notas && enviaram.length" class="mb-6 space-y-3" aria-labelledby="dar-notas">
        <h2 id="dar-notas" class="font-semibold">Notas da atividade</h2>
        <LancarNotas :turma-id="turma.id" :url="`/turmas/${turma.id}/atividades/${atividade.id}/notas`" :avaliacoes="comoAvaliacao" :alunos="enviaram" pode-lancar :rotulo-responsavel="turma.oferta.rotulos.regente" :rotulo-mediacao="turma.oferta.rotulos.mediador" :polo="polo" />
    </section>

    <section class="painel" aria-labelledby="lista-envios">
        <div class="flex flex-wrap items-center justify-between gap-3 px-5 pt-5 pb-3">
            <h2 id="lista-envios" class="font-semibold">Alunos</h2>
            <div class="flex flex-wrap items-center gap-2">
                <SelectButton v-model="filtro" :options="filtros" option-label="rotulo" option-value="valor" size="small" aria-label="Filtrar alunos" />
                <Button v-if="pode.mensagem && semEnvio.length" label="Lembrar quem não enviou" icon="send" size="small" outlined @click="mensagem = true" />
            </div>
        </div>

        <ul class="divisoria" aria-live="polite">
            <li v-for="a in lista" :key="a.matricula" class="grid gap-x-4 gap-y-1 px-5 py-2.5 text-sm sm:grid-cols-[minmax(0,1fr)_12rem_9rem_4rem] sm:items-center">
                <span class="min-w-0"><span class="block font-medium">{{ a.nome }}</span><span class="block text-xs text-muted-foreground numero">{{ a.matricula }}<template v-if="a.polo && !polo"> · {{ a.polo }}</template></span></span>
                <span><Tag :value="situacao[a.situacao].rotulo" :severity="situacao[a.situacao].severidade" /></span>
                <span class="text-xs text-muted-foreground numero">{{ a.enviado_em ? `enviou ${data(a.enviado_em)}, ${hora(a.enviado_em)}` : '—' }}</span>
                <span class="numero sm:text-right"><span class="sm:sr-only text-muted-foreground text-xs">Nota no SIGAA: </span>{{ nota(a.nota) }}</span>
                <div v-if="a.texto || a.arquivo" class="space-y-1.5 sm:col-span-4">
                    <p v-if="a.texto" class="max-w-prose whitespace-pre-line rounded-md bg-muted p-3">{{ a.texto }}</p>
                    <BotaoLink v-if="a.arquivo" :href="`/disciplinas/${turma.id}/atividades/${atividade.id}/entregas/${a.matricula}/arquivo`" externo :label="a.arquivo" icon="download" size="small" severity="secondary" outlined />
                </div>
            </li>
            <li v-if="!lista.length" class="px-5 py-4 text-sm text-muted-foreground">{{ filtro === 'todos' ? 'Nenhum aluno no seu grupo.' : 'Ninguém nesta situação.' }}</li>
        </ul>
        <p class="px-5 py-3 text-xs text-muted-foreground border-t border-border">{{ explicacao }}</p>
    </section>

    <MensagemGrupo v-if="pode.mensagem" v-model:visivel="mensagem" :turma-id="turma.id" :alunos="alunosMsg" :envios="enviosMsg" :inicial="{ destinatarios: 'sem_envio', atividade_id: atividade.id }" :grupo="escopo" />
</template>

<style scoped>
.numeros {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(9rem, 1fr));
    gap: 1px;
    overflow: hidden;
    background: var(--border);
}
.numeros > div {
    padding: 0.875rem 1.25rem;
    background: var(--card);
}
.numeros dt {
    font-size: 0.75rem;
    color: var(--muted-foreground);
}
.numeros dd {
    font-size: 1.5rem;
    font-weight: 600;
}
</style>
