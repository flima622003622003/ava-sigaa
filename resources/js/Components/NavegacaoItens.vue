<script setup>
import { Link } from '@inertiajs/vue3';
import { tipoRotulo } from '@/formato';

// Anterior/próximo item a item, na ordem da unidade no SIGAA. Lado sem item some; atividade bloqueada não vira link.
defineProps({
    base: String,
    anterior: Object,
    proximo: Object,
    proximaUnidade: Object,
    turmaId: String,
});
</script>

<template>
    <nav v-if="anterior || proximo || proximaUnidade" class="navegacao-itens" aria-label="Itens da unidade">
        <Link v-if="anterior && !anterior.bloqueio" :href="`${base}?item=${anterior.id}`" class="lado" :aria-label="`Anterior: ${tipoRotulo[anterior.tipo]}, ${anterior.titulo}`">
            <i class="pi pi-arrow-left texto-3" aria-hidden="true" />
            <span class="min-w-0"><span class="block text-xs texto-3">Anterior</span><span class="block truncate font-medium">{{ anterior.titulo }}</span></span>
        </Link>
        <span v-else />

        <span v-if="proximo?.bloqueio" class="lado justify-end text-right bloqueado">
            <span class="min-w-0"><span class="block text-xs texto-3">Próximo · bloqueado</span><span class="block font-medium">{{ proximo.titulo }}</span><span class="block text-xs texto-2">{{ proximo.bloqueio }}.</span></span>
            <i class="pi pi-lock texto-3" aria-hidden="true" />
        </span>
        <Link v-else-if="proximo" :href="`${base}?item=${proximo.id}`" class="lado justify-end text-right" :aria-label="`Próximo: ${tipoRotulo[proximo.tipo]}, ${proximo.titulo}`">
            <span class="min-w-0"><span class="block text-xs texto-3">Próximo</span><span class="block truncate font-medium">{{ proximo.titulo }}</span></span>
            <i class="pi pi-arrow-right texto-3" aria-hidden="true" />
        </Link>
        <Link v-else-if="proximaUnidade" :href="`/disciplinas/${turmaId}/aulas/${proximaUnidade.id}`" class="lado justify-end text-right" :aria-label="`Próxima unidade: ${proximaUnidade.titulo}`">
            <span class="min-w-0"><span class="block text-xs texto-3">Fim da unidade · próxima</span><span class="block truncate font-medium">{{ proximaUnidade.titulo }}</span></span>
            <i class="pi pi-arrow-right texto-3" aria-hidden="true" />
        </Link>
    </nav>
</template>

<style scoped>
.navegacao-itens {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.5rem;
    border-top: 1px solid var(--ava-borda);
    padding-top: 0.75rem;
}
.lado {
    display: flex;
    align-items: center;
    gap: 0.6rem;
    padding: 0.5rem 0.6rem;
    border-radius: 0.5rem;
    color: inherit;
    text-decoration: none;
}
a.lado:hover {
    background: var(--ava-suave);
}
.bloqueado {
    color: var(--ava-texto-2);
}
</style>
