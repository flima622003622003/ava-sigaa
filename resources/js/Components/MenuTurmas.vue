<script setup>
import { computed, ref, useId, watch } from 'vue';
import { Link } from '@inertiajs/vue3';

// Disciplinas (ou turmas) do menu em cascata: curso › período › disciplina (pedido de 22/10). Cada curso
// abre e fecha; o curso da página atual começa aberto (com um curso só, ele fica aberto).
const props = defineProps({
    turmas: Array, // menu_turmas: id, codigo, nome, periodo, curso_codigo, curso_nome, tipo_oferta, polo
    urlTurma: Function,
    ativo: Function,
    rotulo: String, // "Minhas turmas" | "Disciplinas"
    comTurma: Boolean, // equipe: "· T01" depois do nome
});

const id = useId();
const tipoRotulo = { presencial: 'Presencial', ead: 'A distância (UAB)' };
const grupos = computed(() => {
    const mapa = new Map();
    for (const t of props.turmas) {
        if (!mapa.has(t.curso_codigo)) mapa.set(t.curso_codigo, { codigo: t.curso_codigo, nome: t.curso_nome, tipo: t.tipo_oferta, periodos: new Map() });
        const g = mapa.get(t.curso_codigo);
        if (!g.periodos.has(t.periodo)) g.periodos.set(t.periodo, []);
        g.periodos.get(t.periodo).push(t);
    }
    return [...mapa.values()].map((g) => ({ ...g, periodos: [...g.periodos.entries()].sort((a, b) => b[0].localeCompare(a[0])) }));
});
const agrupar = computed(() => props.turmas.length > 0);

const abertos = ref(new Set());
const doAtual = () => grupos.value.find((g) => g.periodos.flatMap(([, lista]) => lista).some((t) => props.ativo(props.urlTurma(t))))?.codigo;
// Abre o curso da página atual; com um curso só, ele fica aberto.
watch(
    () => [doAtual(), grupos.value.length],
    ([atual, n]) => {
        if (atual) abertos.value.add(atual);
        if (n === 1) abertos.value.add(grupos.value[0].codigo);
    },
    { immediate: true },
);
const alternar = (codigo) => (abertos.value.has(codigo) ? abertos.value.delete(codigo) : abertos.value.add(codigo));
</script>

<template>
    <template v-if="!agrupar">
        <div class="titulo-secao">{{ rotulo }} {{ turmas[0]?.periodo }}</div>
        <Link v-for="t in turmas" :key="t.id" v-tooltip.right="{ value: `${t.codigo} · ${t.nome}`, showDelay: 300 }" :href="urlTurma(t)" class="item-menu" :class="{ ativo: ativo(urlTurma(t)) }">
            <span class="codigo text-[0.7rem] w-[4.6rem] shrink-0 whitespace-nowrap">{{ t.codigo }}</span>
            <span class="truncate">{{ t.nome }}</span>
        </Link>
    </template>

    <template v-else>
        <div class="titulo-secao">{{ rotulo }}</div>
        <div v-for="g in grupos" :key="g.codigo" class="space-y-0.5">
            <button
                type="button"
                class="grupo"
                :aria-expanded="abertos.has(g.codigo)"
                :aria-controls="`${id}-${g.codigo}`"
                v-tooltip.right="{ value: g.nome, showDelay: 300 }"
                @click="alternar(g.codigo)"
            >
                <i class="pi text-xs texto-3" :class="abertos.has(g.codigo) ? 'pi-chevron-down' : 'pi-chevron-right'" aria-hidden="true" />
                <span class="min-w-0 flex-1 text-left">
                    <span class="block truncate font-semibold">{{ g.nome }}</span>
                    <span class="block text-xs texto-3">{{ tipoRotulo[g.tipo] }}</span>
                </span>
            </button>
            <div v-show="abertos.has(g.codigo)" :id="`${id}-${g.codigo}`" class="pl-3 space-y-0.5">
                <template v-for="[periodo, lista] in g.periodos" :key="periodo">
                    <div class="px-3 pt-1.5 pb-0.5 text-[0.7rem] font-semibold texto-3 numero">{{ periodo }}</div>
                    <Link v-for="t in lista" :key="t.id" :href="urlTurma(t)" class="item-menu disciplina" :class="{ ativo: ativo(urlTurma(t)) }" :aria-current="ativo(urlTurma(t)) ? 'page' : undefined">
                        <span class="codigo-menu">{{ t.codigo }}</span>
                        <span class="min-w-0">{{ t.nome }}<template v-if="comTurma"> · T{{ t.turma }}</template></span>
                    </Link>
                </template>
            </div>
        </div>
    </template>
</template>

<style scoped>
.titulo-secao {
    padding: 0.9rem 0.75rem 0.3rem;
    font-size: 0.7rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: var(--ava-texto-3);
}
.grupo {
    display: flex;
    width: 100%;
    align-items: center;
    gap: 0.625rem;
    min-height: 2.75rem;
    padding: 0.375rem 0.75rem;
    border: 0;
    border-radius: 0.5rem;
    background: none;
    font: inherit;
    color: var(--ava-texto);
    cursor: pointer;
}
.grupo:hover {
    background: var(--ava-suave);
}
.item-menu {
    display: flex;
    align-items: center;
    gap: 0.625rem;
    padding: 0.5rem 0.75rem;
    border-radius: 0.5rem;
    color: var(--ava-texto-2);
    font-weight: 500;
    text-decoration: none;
    min-height: 2.5rem;
}
.item-menu:hover {
    background: var(--ava-suave);
    color: var(--ava-texto);
}
.item-menu.ativo {
    background: var(--ava-marca-suave);
    color: var(--ava-marca-texto);
    font-weight: 600;
}
.item-menu.ativo .codigo-menu {
    color: inherit;
}
/* Disciplina como na proposta V3: código em fonte de dados e o nome quebrando linha. */
.item-menu.disciplina {
    align-items: flex-start;
    font-size: 0.8rem;
    padding-block: 0.4rem;
    min-height: 2.25rem;
}
.codigo-menu {
    font-family: var(--font-dados);
    font-size: 0.7rem;
    color: var(--ava-texto-3);
    min-width: 4.4rem;
    padding-top: 0.1rem;
    white-space: nowrap;
}
</style>
