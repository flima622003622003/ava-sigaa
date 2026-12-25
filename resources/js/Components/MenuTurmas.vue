<script setup>
import { computed, ref, useId, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import Icone from '@/Components/ds/Icone.vue';

// Disciplinas (ou turmas) do menu em cascata: curso › período › disciplina (pedido de 22/10). Cada curso
// abre e fecha; o curso da página atual começa aberto (com um curso só, ele fica aberto).
const props = defineProps({
    turmas: Array, // menu_turmas: id, codigo, nome, periodo, curso_codigo, curso_nome, tipo_oferta, polo
    urlTurma: Function,
    ativo: Function,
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
    <div v-for="g in grupos" :key="g.codigo" class="space-y-0.5">
        <button type="button" class="grupo" :aria-expanded="abertos.has(g.codigo)" :aria-controls="`${id}-${g.codigo}`" @click="alternar(g.codigo)">
            <Icone :nome="abertos.has(g.codigo) ? 'chevron-down' : 'chevron-right'" class="mt-0.5 text-muted-foreground" />
            <span class="min-w-0 flex-1 text-left">
                <span class="block font-semibold leading-snug">{{ g.nome }}</span>
                <span class="block text-xs text-muted-foreground">{{ tipoRotulo[g.tipo] }}</span>
            </span>
        </button>
        <div v-show="abertos.has(g.codigo)" :id="`${id}-${g.codigo}`" class="ml-4 space-y-0.5 border-l pl-2">
            <template v-for="[periodo, lista] in g.periodos" :key="periodo">
                <div class="numero px-2 pt-1.5 pb-0.5 text-xs font-medium text-muted-foreground">{{ periodo }}</div>
                <Link v-for="t in lista" :key="t.id" :href="urlTurma(t)" class="turma" :class="{ ativo: ativo(urlTurma(t)) }" :aria-current="ativo(urlTurma(t)) ? 'page' : undefined">
                    <span class="numero block text-xs" :class="ativo(urlTurma(t)) ? '' : 'text-muted-foreground'">{{ t.codigo }}</span>
                    <span class="block leading-snug">{{ t.nome }}<template v-if="comTurma"> · T{{ t.turma }}</template></span>
                </Link>
            </template>
        </div>
    </div>
</template>

<style scoped>
/* Mesmo item do menu lateral do DS (SidebarMenuButton), em duas linhas. */
.grupo,
.turma {
    display: flex;
    width: 100%;
    gap: 0.5rem;
    padding: 0.5rem;
    border-radius: var(--radius-md);
    font-size: 0.875rem;
    color: var(--sidebar-foreground);
    text-decoration: none;
}
.turma {
    display: block;
    padding-block: 0.375rem;
}
.grupo:hover,
.turma:hover,
.turma.ativo {
    background: var(--sidebar-accent);
    color: var(--sidebar-accent-foreground);
}
.turma.ativo {
    font-weight: 500;
}
</style>
