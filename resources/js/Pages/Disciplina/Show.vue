<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import Tag from '@/Components/ds/Tag.vue';
import { Progress } from '@/Components/ui/progress';
import BarraFrequencia from '@/Components/BarraFrequencia.vue';
import BotaoLink from '@/Components/BotaoLink.vue';
import CabecalhoDisciplina from '@/Components/CabecalhoDisciplina.vue';
import ListaParticipantes from '@/Components/ListaParticipantes.vue';
import Pessoa from '@/Components/Pessoa.vue';
import { data, hora, nota, plural } from '@/formato';

// "Notas e frequência" e "Sobre a disciplina". As aulas e atividades ficam só na Sala de Aula, onde a disciplina abre.
const props = defineProps({
    turma: Object,
    aba: String, // notas ou sobre
    aula: String, // endereço da aula em que o aluno parou
    resumo: Object,
    atividades: Array,
    avaliacoes: Array,
    notas_atividades: Array, // [{ id, titulo, topico_id, avaliacao, nota }], como estão no SIGAA
    frequencia: Object,
    participantes: Object,
    frequencia_ead: Object, // EaD: % pela conclusão das atividades (Nota Técnica 6/2025)
});

// Cor da barra pela distância do mínimo: verde com folga, aviso perto do limite, perigo abaixo.
const corFrequencia = computed(() => {
    const f = props.resumo.frequencia;
    const minimo = props.turma.frequencia_minima;
    return f < minimo ? 'barra-perigo' : f < minimo + 10 ? 'barra-aviso' : 'barra-ok';
});

// Situação de cada item na frequência da EaD (as mesmas do bloco do Moodle).
const estadoTag = {
    nao_iniciado: { rotulo: 'Não iniciado', cor: 'secondary' },
    visualizado: { rotulo: 'Visualizado', cor: 'warn' },
    concluido: { rotulo: 'Concluído', cor: 'success' },
    atrasado: { rotulo: 'Atrasado', cor: 'danger' },
    com_nota: { rotulo: 'Com nota', cor: 'info' },
};

// Reposição e final não entram na conta das avaliações regulares.
const regulares = computed(() => props.avaliacoes.filter((a) => a.tipo === 'regular'));
const complementares = computed(() => props.avaliacoes.filter((a) => a.tipo !== 'regular'));


// Aulas on-line e encontros já realizados, com a presença do aluno e a gravação.
const encontros = computed(() => props.atividades.filter((a) => a.tipo === 'encontro' && new Date(a.prazo) <= new Date()).sort((a, b) => new Date(b.prazo) - new Date(a.prazo)));
</script>

<template>
    <Head :title="`${aba === 'notas' ? 'Notas e frequência' : 'Sobre a disciplina'} · ${turma.nome}`" />
    <CabecalhoDisciplina :turma="turma" :aba="aba" titulo />

    <!-- Notas e frequência -->
    <div v-if="aba === 'notas'" class="grid grid-cols-[minmax(0,1fr)] gap-6 lg:grid-cols-[minmax(0,1fr)_20rem] items-start">
        <section class="painel p-5 min-w-0" aria-labelledby="avaliacoes">
            <div class="flex flex-wrap items-baseline justify-between gap-2 mb-3">
                <h2 id="avaliacoes" class="text-base font-semibold">Avaliações</h2>
                <span class="text-xs text-muted-foreground">Média para aprovação: {{ nota(turma.media_aprovacao) }}</span>
            </div>
            <!-- Celular: lista empilhada; a tabela de 4 colunas quebrava palavra por palavra. -->
            <ul class="divisoria md:hidden text-sm">
                <li v-for="av in regulares" :key="av.id" class="py-3 space-y-1">
                    <div class="flex items-baseline justify-between gap-3">
                        <span class="font-medium">{{ av.nome }}</span>
                        <span v-if="av.resultado" class="numero font-semibold">{{ nota(av.resultado.nota) }}</span>
                        <span v-else class="numero text-xs text-muted-foreground">– · em {{ data(av.data) }}</span>
                    </div>
                    <p class="text-xs text-muted-foreground">{{ av.composicao }}</p>
                    <p v-if="av.resultado?.comentario" class="text-xs text-muted-foreground">Comentário do professor: {{ av.resultado.comentario }}</p>
                </li>
            </ul>
            <div class="overflow-x-auto hidden md:block" tabindex="0" aria-label="Tabela de avaliações">
                <table class="w-full text-sm numero">
                    <thead class="text-xs text-muted-foreground text-left">
                        <tr class="border-b border-border"><th class="py-2 pr-3 font-medium">Avaliação</th><th class="py-2 pr-3 font-medium">Composição</th><th class="py-2 pr-3 font-medium text-right">Nota</th><th class="py-2 font-medium">Comentário do professor</th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="av in regulares" :key="av.id" class="border-b border-border align-top">
                            <td class="py-3 pr-3 font-medium whitespace-nowrap">{{ av.nome }}</td>
                            <td class="py-3 pr-3 text-muted-foreground">{{ av.composicao }}<div v-if="av.presencial || av.discursiva" class="text-xs text-muted-foreground">{{ [av.presencial && 'presencial', av.discursiva && 'discursiva'].filter(Boolean).join(' · ') }}</div></td>
                            <td class="py-3 pr-3 text-right"><span v-if="av.resultado" class="font-semibold">{{ nota(av.resultado.nota) }}</span><span v-else class="text-xs text-muted-foreground whitespace-nowrap">– · em {{ data(av.data) }}</span></td>
                            <td class="py-3 text-muted-foreground">{{ av.resultado?.comentario ?? '–' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <template v-if="notas_atividades.length">
                <h3 class="text-sm font-semibold mt-5 mb-1">Notas das atividades</h3>
                <ul class="divisoria text-sm">
                    <li v-for="a in notas_atividades" :key="a.id" class="flex items-start justify-between gap-3 py-2.5">
                        <div class="min-w-0"><Link :href="`/disciplinas/${turma.id}/aulas/${a.topico_id}?atividade=${a.id}`" class="font-medium">{{ a.titulo }}</Link><div class="text-xs text-muted-foreground">{{ a.avaliacao }}</div></div>
                        <span v-if="a.nota !== null" class="numero font-semibold">{{ nota(a.nota) }}</span><span v-else class="shrink-0 text-xs text-muted-foreground">sem nota ainda</span>
                    </li>
                </ul>
            </template>
            <template v-if="complementares.length">
                <h3 class="text-sm font-semibold mt-5 mb-1">Reposição e avaliação final</h3>
                <ul class="divisoria text-sm">
                    <li v-for="av in complementares" :key="av.id" class="flex flex-wrap justify-between gap-2 py-2.5">
                        <div class="min-w-0"><span class="font-medium">{{ av.nome }}</span><div class="text-xs text-muted-foreground">{{ av.composicao }}</div></div>
                        <span v-if="av.resultado" class="numero font-semibold">{{ nota(av.resultado.nota) }}</span><span v-else class="numero text-xs text-muted-foreground">em {{ data(av.data) }}</span>
                    </li>
                </ul>
                <p class="text-xs text-muted-foreground mt-2">A reposição substitui a menor nota das avaliações regulares, se for maior. A final vale para quem não atingiu a média, conforme o regimento.</p>
            </template>
            <p class="mt-4 text-xs text-muted-foreground max-w-prose">As notas aparecem como estão registradas no SIGAA. A média e a situação final são consolidadas pelo professor, no SIGAA.</p>
        </section>

        <section class="painel p-5 space-y-3 min-w-0" aria-labelledby="freq">
            <h2 id="freq" class="text-base font-semibold">Frequência</h2>
            <!-- EaD: a frequência vem da conclusão das atividades, cada uma com o seu peso. -->
            <div v-if="frequencia_ead" class="space-y-2">
                <p class="estatistica"><b>{{ String(frequencia_ead.percentual).replace('.', ',') }}%</b><small>pelas atividades concluídas · mínimo {{ turma.frequencia_minima }}%</small></p>
                <BarraFrequencia :itens="frequencia_ead.itens" :percentual="frequencia_ead.percentual" :legenda="false" compacta />
                <ul class="divisoria text-sm">
                    <li v-for="i in frequencia_ead.itens" :key="i.id" class="flex items-center justify-between gap-2 py-1.5">
                        <span class="min-w-0"><span class="block truncate">{{ i.titulo }}</span><span class="block text-xs text-muted-foreground">{{ i.material ? 'Material · marcar como feito' : (i.prazo ? `até ${data(i.prazo)}` : 'Atividade') }}</span></span>
                        <span class="flex items-center gap-2 shrink-0"><Tag :value="estadoTag[i.estado].rotulo" :severity="estadoTag[i.estado].cor" /><span class="numero text-muted-foreground w-10 text-right">{{ String(i.peso).replace('.', ',') }}%</span></span>
                    </li>
                </ul>
                <p class="text-xs text-muted-foreground">Cada item concluído soma o seu peso ("Concluído" ou "Com nota"). O professor registra o percentual no SIGAA.</p>
                <h3 class="text-sm font-semibold pt-2">Diário de frequência</h3>
                <p class="text-xs text-muted-foreground">Os encontros presenciais registrados no SIGAA.</p>
            </div>
            <p v-if="!frequencia_ead" class="estatistica"><b>{{ resumo.frequencia }}%</b><small>{{ resumo.presencas }} de {{ plural(resumo.aulas_registradas, 'aula', 'aulas') }} · mínimo {{ turma.frequencia_minima }}%</small></p>
            <Progress v-if="!frequencia_ead" :model-value="resumo.frequencia" :class="corFrequencia" aria-label="Frequência" />
            <p v-if="!frequencia_ead" class="text-sm">Você ainda pode faltar <b>{{ resumo.faltas_restantes }} {{ resumo.faltas_restantes === 1 ? 'aula' : 'aulas' }}</b> neste semestre.</p>
            <template v-if="encontros.length">
                <h3 class="text-sm font-semibold pt-2">Aulas on-line e encontros</h3>
                <ul class="divisoria text-sm">
                    <li v-for="e in encontros" :key="e.id" class="flex flex-wrap items-center justify-between gap-2 py-2">
                        <span class="min-w-0"><span class="block">{{ e.titulo }}</span><span class="text-xs text-muted-foreground numero">{{ data(e.prazo) }} às {{ hora(e.prazo) }}</span></span>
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
                    <span class="numero">{{ data(a.data) }} · Aula presencial</span>
                    <Tag :value="a.presente ? 'Presente' : 'Falta'" :severity="a.presente ? 'success' : 'danger'" />
                </li>
            </ul>
        </section>
    </div>

    <!-- Sobre a disciplina: quem acompanha, plano de curso e colegas -->
    <div v-else class="space-y-6">
        <section class="painel p-5 space-y-3" aria-labelledby="equipe">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 id="equipe" class="text-base font-semibold">Quem acompanha a turma</h2>
                <BotaoLink v-if="aula" :href="`${aula}#duvidas`" label="Tirar dúvida" icon="comments" size="small" severity="secondary" outlined />
            </div>
            <div class="flex flex-wrap items-center gap-x-6 gap-y-3">
                <Pessoa v-for="p in participantes.equipe" :key="p.login" :nome="p.nome" :papel="p.papel" :rotulo="p.polo ? `${p.papel_rotulo} · polo ${p.polo}` : p.papel_rotulo" pequeno />
            </div>
            <p class="text-sm text-muted-foreground">Carga horária: {{ turma.ch_total }} h<template v-if="turma.ch_distancia"> ({{ turma.ch_presencial }} h presenciais e {{ turma.ch_distancia }} h a distância)</template><template v-if="$page.props.usuario.polo"> · polo {{ $page.props.usuario.polo }}</template></p>
        </section>

        <div class="grid gap-6 lg:grid-cols-2 items-start">
            <section class="painel p-5 space-y-3">
                <h2 class="text-base font-semibold">Ementa</h2>
                <p class="text-muted-foreground max-w-prose">{{ turma.ementa ?? 'Ementa não cadastrada no SIGAA.' }}</p>
                <template v-if="turma.objetivos.length">
                    <h2 class="text-base font-semibold pt-2">Objetivos</h2>
                    <ul class="list-disc pl-5 text-muted-foreground space-y-1"><li v-for="o in turma.objetivos" :key="o">{{ o }}</li></ul>
                </template>
            </section>
            <section class="painel p-5 space-y-3">
                <h2 class="text-base font-semibold">Bibliografia básica</h2>
                <ul class="space-y-2 text-sm"><li v-for="b in turma.bibliografia.basica" :key="b.referencia" class="flex gap-2 justify-between"><span class="text-muted-foreground">{{ b.referencia }}</span><Tag v-if="b.virtual" value="Biblioteca virtual" severity="success" class="self-start shrink-0" /></li></ul>
                <h2 class="text-base font-semibold pt-2">Bibliografia complementar</h2>
                <ul class="space-y-2 text-sm"><li v-for="b in turma.bibliografia.complementar" :key="b.referencia" class="flex gap-2 justify-between"><span class="text-muted-foreground">{{ b.referencia }}</span><Tag v-if="b.virtual" value="Biblioteca virtual" severity="success" class="self-start shrink-0" /></li></ul>
                <p v-if="!turma.bibliografia.basica.length" class="text-muted-foreground text-sm">Bibliografia não cadastrada no SIGAA.</p>
            </section>
        </div>

        <ListaParticipantes v-bind="participantes" />
    </div>
</template>

<style scoped>
.barra-ok :deep([data-slot='progress-indicator']) {
    background: var(--success);
}
.barra-aviso :deep([data-slot='progress-indicator']) {
    background: var(--warning-strong);
}
.barra-perigo :deep([data-slot='progress-indicator']) {
    background: var(--destructive);
}
</style>
