<script setup>
import { computed, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import Icone from '@/Components/ds/Icone.vue';
import { Popover, PopoverContent, PopoverTrigger } from '@/Components/ui/popover';

// Celular: o nome da disciplina abre a lista das outras. No computador elas estão no menu ao lado, então fica só o nome.
const props = defineProps({ turma: Object });
const page = usePage();
const aberto = ref(false);
const turmas = computed(() => page.props.menu_turmas ?? []);
const periodos = computed(() => {
    const mapa = new Map();
    for (const t of turmas.value) mapa.set(t.periodo, [...(mapa.get(t.periodo) ?? []), t]);
    return [...mapa.entries()].sort((a, b) => b[0].localeCompare(a[0]));
});
</script>

<template>
    <span v-if="turmas.length < 2">{{ props.turma.nome }}</span>
    <template v-else>
        <span class="max-md:hidden">{{ props.turma.nome }}</span>
        <Popover v-model:open="aberto">
            <PopoverTrigger as-child>
                <button type="button" class="seletor md:hidden" :aria-label="`${props.turma.nome}, trocar de disciplina`">
                    <span class="min-w-0">{{ props.turma.nome }}</span>
                    <span class="seta" aria-hidden="true"><Icone nome="chevron-down" class="size-4" /></span>
                </button>
            </PopoverTrigger>
            <PopoverContent align="start" class="max-h-[60vh] w-[calc(100vw-2rem)] max-w-sm overflow-y-auto p-2" aria-label="Trocar de disciplina">
                <template v-for="[periodo, lista] in periodos" :key="periodo">
                    <p class="numero px-2 pt-1.5 pb-1 text-xs font-medium text-muted-foreground">{{ periodo }}</p>
                    <ul>
                        <li v-for="t in lista" :key="t.id">
                            <Link :href="`/disciplinas/${t.id}`" class="opcao" :class="{ atual: t.id === props.turma.id }" :aria-current="t.id === props.turma.id ? 'true' : undefined" @click="aberto = false">
                                <span class="min-w-0 flex-1"><span class="codigo block text-xs text-muted-foreground">{{ t.codigo }}</span>{{ t.nome }}</span>
                                <Icone v-if="t.id === props.turma.id" nome="check" class="size-4 shrink-0" />
                            </Link>
                        </li>
                    </ul>
                </template>
            </PopoverContent>
        </Popover>
    </template>
</template>

<style scoped>
.seletor {
    display: inline-flex;
    max-width: 100%;
    min-height: 2.75rem;
    align-items: center;
    gap: 0.5rem;
    padding: 0;
    border: 0;
    background: none;
    font: inherit;
    letter-spacing: inherit;
    color: inherit;
    text-align: left;
    cursor: pointer;
}
@media (min-width: 768px) {
    .seletor {
        display: none;
    }
}
.seletor:focus-visible {
    outline: 2px solid var(--ring);
    outline-offset: 2px;
    border-radius: var(--radius-md);
}
.seta {
    display: grid;
    flex: none;
    place-items: center;
    width: 1.5rem;
    height: 1.5rem;
    border-radius: 999px;
    background: var(--accent);
    color: var(--accent-foreground);
}
.opcao {
    display: flex;
    min-height: 2.75rem;
    align-items: center;
    gap: 0.5rem;
    padding: 0.375rem 0.5rem;
    border-radius: var(--radius-md);
    font-size: 0.875rem;
    color: var(--foreground);
    text-decoration: none;
}
.opcao:hover {
    background: var(--muted);
}
.opcao.atual {
    background: var(--accent);
    color: var(--accent-foreground);
    font-weight: 600;
}
</style>
