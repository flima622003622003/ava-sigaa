<script setup>
import { Head, Link } from '@inertiajs/vue3';
import Tag from '@/Components/ds/Tag.vue';
import { data, nota, tipoAvaliacao } from '@/formato';

// Notas e frequência de todas as disciplinas (menu da proposta V3). As notas como estão no SIGAA:
// o AVA não calcula média; a consolidação é feita pelo professor no SIGAA.
defineProps({ disciplinas: Array });

const pct = (n) => `${String(n).replace('.', ',')}%`;
const freq = (r) => (r.frequencia_ead !== null ? r.frequencia_ead : r.frequencia);
const corFreq = (d) => {
    const f = freq(d.resumo);
    if (f < d.frequencia_minima) return 'aviso';
    return d.resumo.frequencia_ead === null && d.resumo.faltas_restantes <= 2 ? 'aviso' : 'ok';
};
</script>

<template>
    <Head title="Notas e frequência" />

    <header class="mb-5 space-y-1">
        <h1 class="text-2xl font-semibold tracking-tight">Notas e frequência</h1>
        <p class="text-sm text-muted-foreground">As notas e a frequência como estão no SIGAA, em todas as disciplinas. A média e a situação final são consolidadas pelo professor no SIGAA.</p>
    </header>

    <div class="space-y-4">
        <section v-for="d in disciplinas" :key="d.id" class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_18rem] items-start" :aria-labelledby="`n-${d.id}`">
            <div class="painel p-4 min-w-0 space-y-3">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h2 :id="`n-${d.id}`" class="text-sm font-semibold"><span class="codigo mr-1.5">{{ d.codigo }}</span>{{ d.nome }}</h2>
                    <Link :href="`/disciplinas/${d.id}?aba=notas`" class="text-xs">Abrir na disciplina</Link>
                </div>
                <div class="overflow-x-auto" tabindex="0" :aria-label="`Avaliações de ${d.nome} (role para o lado)`">
                    <table class="w-full text-sm numero">
                        <caption class="sr-only">Avaliações de {{ d.nome }}</caption>
                        <thead class="text-xs text-muted-foreground text-left">
                            <tr class="border-b border-border"><th scope="col" class="py-1.5 pr-3 font-semibold">Avaliação</th><th scope="col" class="py-1.5 pr-3 font-semibold">Composição</th><th scope="col" class="py-1.5 pr-3 font-semibold text-right">Nota</th><th scope="col" class="py-1.5 font-semibold">Comentário do professor</th></tr>
                        </thead>
                        <tbody>
                            <tr v-for="a in d.avaliacoes" :key="a.id" class="border-b border-border last:border-0 align-top">
                                <th scope="row" class="py-2 pr-3 text-left font-semibold whitespace-nowrap">{{ a.nome }}<Tag v-if="tipoAvaliacao[a.tipo]" :value="tipoAvaliacao[a.tipo]" severity="secondary" class="ml-1.5" /></th>
                                <td class="py-2 pr-3 text-muted-foreground">{{ a.composicao }}</td>
                                <td class="py-2 pr-3 text-right"><b v-if="a.nota !== null">{{ nota(a.nota) }}</b><span v-else class="text-muted-foreground">{{ data(a.data) }}</span></td>
                                <td class="py-2 text-muted-foreground">{{ a.comentario ? `"${a.comentario}"` : '·' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="painel p-4 space-y-2">
                <h3 class="text-sm font-semibold">Frequência</h3>
                <div class="estatistica"><b>{{ pct(freq(d.resumo)) }}</b>
                    <small v-if="d.resumo.frequencia_ead !== null">pelas atividades concluídas · mínimo {{ d.frequencia_minima }}%</small>
                    <small v-else>{{ d.resumo.presencas }} de {{ d.resumo.aulas_registradas }} aulas · mínimo {{ d.frequencia_minima }}%</small>
                </div>
                <div class="barra" :class="corFreq(d)"><i :style="{ width: `${Math.min(100, freq(d.resumo))}%` }" /></div>
                <p v-if="d.resumo.frequencia_ead === null" class="text-sm">{{ d.resumo.faltas_restantes === 0 ? 'Você atingiu o limite de faltas.' : 'Você ainda pode faltar' }} <b v-if="d.resumo.faltas_restantes">{{ d.resumo.faltas_restantes }} {{ d.resumo.faltas_restantes === 1 ? 'aula' : 'aulas' }}</b><template v-if="d.resumo.faltas_restantes"> neste semestre.</template></p>
                <p v-else class="text-sm text-muted-foreground">Conta a conclusão das atividades com peso (Nota Técnica 6/2025).</p>
            </div>
        </section>
    </div>
</template>
