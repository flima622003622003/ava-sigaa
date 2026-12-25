<script setup>
import { computed, ref } from 'vue';
import Icone from '@/Components/ds/Icone.vue';
import { Head, Link } from '@inertiajs/vue3';
import Checkbox from '@/Components/ds/Checkbox.vue';
import SelectButton from '@/Components/ds/SelectButton.vue';
import Tag from '@/Components/ds/Tag.vue';
import PrazoItem from '@/Components/PrazoItem.vue';
import { dataExtenso, diaMes, diaSemana, nota } from '@/formato';

// Agenda (menu da proposta V3): prazos, encontros e avaliações de todas as disciplinas, por semana.
const props = defineProps({ itens: Array });

const disciplinas = computed(() => [{ valor: null, rotulo: 'Todas' }, ...[...new Map(props.itens.map((i) => [i.turma.id, i.turma])).values()].map((t) => ({ valor: t.id, rotulo: t.codigo }))]);
const filtro = ref(null);
const mostrarPassados = ref(false);

const inicioSemana = (d) => { const x = new Date(d); x.setHours(0, 0, 0, 0); x.setDate(x.getDate() - ((x.getDay() + 6) % 7)); return x; };
const hoje = new Date();
const semanaAtual = inicioSemana(hoje).getTime();
const rotuloSemana = (t) => {
    const dias = Math.round((t - semanaAtual) / 864e5);
    if (dias === 0) return 'Esta semana';
    if (dias === 7) return 'Próxima semana';
    if (dias === -7) return 'Semana passada';
    const fim = new Date(t + 6 * 864e5);
    return `${new Date(t).toLocaleDateString('pt-BR', { day: '2-digit', month: '2-digit' })} a ${fim.toLocaleDateString('pt-BR', { day: '2-digit', month: '2-digit' })}`;
};
const visiveis = computed(() => props.itens.filter((i) => (!filtro.value || i.turma.id === filtro.value)
    && (mostrarPassados.value || new Date(i.prazo) >= inicioSemana(hoje) || i.situacao === 'atrasada')));
const semanas = computed(() => {
    const mapa = new Map();
    for (const i of visiveis.value) {
        const k = i.situacao === 'atrasada' && new Date(i.prazo) < inicioSemana(hoje) ? 'atrasadas' : inicioSemana(i.prazo).getTime();
        mapa.set(k, [...(mapa.get(k) ?? []), i]);
    }
    return [...mapa.entries()].sort((a, b) => (a[0] === 'atrasadas' ? -1 : b[0] === 'atrasadas' ? 1 : a[0] - b[0]));
});
const passados = computed(() => props.itens.filter((i) => new Date(i.prazo) < inicioSemana(hoje) && i.situacao !== 'atrasada').length);
</script>

<template>
    <Head title="Agenda" />

    <header class="mb-5 space-y-1">
        <h1 class="text-2xl font-semibold tracking-tight">Agenda</h1>
        <p class="text-sm text-muted-foreground">Prazos, aulas on-line, encontros e avaliações de todas as disciplinas, como estão no SIGAA.</p>
    </header>

    <div class="flex flex-wrap items-center gap-3 mb-4">
        <SelectButton v-model="filtro" :options="disciplinas" option-label="rotulo" option-value="valor" size="small" aria-label="Disciplina" />
        <div v-if="passados" class="text-sm text-muted-foreground flex items-center gap-2 ml-auto"><Checkbox v-model="mostrarPassados" binary input-id="passados" /><label for="passados">Mostrar o que já passou ({{ passados }})</label></div>
    </div>

    <div class="space-y-4">
        <section v-for="[k, lista] in semanas" :key="k" class="painel p-4" :aria-labelledby="`sem-${k}`">
            <div class="flex items-baseline justify-between gap-2 mb-1">
                <h2 :id="`sem-${k}`" class="text-sm font-semibold">{{ k === 'atrasadas' ? 'Atrasadas' : rotuloSemana(k) }}</h2>
                <span class="text-xs text-muted-foreground">{{ lista.length }} {{ lista.length === 1 ? 'item' : 'itens' }}</span>
            </div>
            <div class="divisoria">
                <template v-for="i in lista" :key="i.id + i.turma.id">
                    <PrazoItem v-if="i.evento === 'atividade'" :atividade="i" />
                    <Link v-else :href="`/disciplinas/${i.turma.id}?aba=notas`" class="flex flex-wrap items-center gap-3 py-2.5 px-1 rounded-lg no-underline text-inherit hover:bg-muted">
                        <span class="caixa-data" aria-hidden="true"><small class="block text-xs uppercase text-muted-foreground">{{ diaSemana(i.prazo) }}</small><b class="block numero">{{ diaMes(i.prazo) }}</b></span>
                        <span class="min-w-0 flex-1 basis-[11rem]">
                            <span class="flex items-center gap-2 font-medium"><Icone nome="file-edit" class="text-muted-foreground size-3.5" />{{ i.titulo }}</span>
                            <span class="block text-xs text-muted-foreground"><span class="sr-only">{{ dataExtenso(i.prazo) }}, </span>{{ i.turma.codigo }} · {{ i.descricao }}</span>
                        </span>
                        <span class="flex gap-1.5 ml-auto">
                            <Tag :value="i.presencial ? 'Avaliação presencial' : 'Avaliação'" severity="secondary" />
                            <Tag v-if="i.nota !== null" :value="nota(i.nota)" severity="success" />
                        </span>
                    </Link>
                </template>
            </div>
        </section>
        <p v-if="!semanas.length" class="painel p-6 text-center text-muted-foreground">Nada na agenda{{ filtro ? ' desta disciplina' : '' }}.</p>
    </div>
</template>
