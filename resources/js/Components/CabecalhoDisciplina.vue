<script setup>
import { Link } from '@inertiajs/vue3';
import Button from '@/Components/ds/Button.vue';
import { useSidebar } from '@/Components/ui/sidebar';

// Topo da Sala de Aula do aluno: em que disciplina estou e as três opções dela. Igual em todas as telas da disciplina.
defineProps({
    turma: Object,
    aba: String, // aulas, notas ou sobre
    titulo: Boolean, // nas aulas, o título da página é o da aula; nas outras, o nome da disciplina
});
const { setOpenMobile } = useSidebar();
const abas = [
    { valor: 'aulas', rotulo: 'Aulas', busca: '' },
    { valor: 'notas', rotulo: 'Notas', resto: ' e frequência', busca: '?aba=notas' },
    { valor: 'sobre', rotulo: 'Sobre', resto: ' a disciplina', busca: '?aba=sobre' },
];
</script>

<template>
    <header class="mb-5 space-y-3">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="text-xs text-muted-foreground"><span class="codigo">{{ turma.codigo }} · Turma {{ turma.turma }} · {{ turma.periodo }}</span></p>
                <component :is="titulo ? 'h1' : 'p'" class="text-xl font-semibold leading-snug tracking-tight">{{ turma.nome }}</component>
            </div>
            <!-- No computador as disciplinas estão no menu ao lado; no celular, abrem daqui. -->
            <Button label="Trocar" aria-label="Trocar de disciplina" icon="book" size="small" severity="secondary" outlined class="shrink-0 md:hidden" @click="setOpenMobile(true)" />
        </div>
        <nav class="opcoes" aria-label="Nesta disciplina">
            <Link v-for="a in abas" :key="a.valor" :href="`/disciplinas/${turma.id}${a.busca}`" :class="{ ativa: aba === a.valor }" :aria-current="aba === a.valor ? 'page' : undefined"><span>{{ a.rotulo }}<span v-if="a.resto" class="max-sm:sr-only">{{ a.resto }}</span></span></Link>
        </nav>
    </header>
</template>

<style scoped>
/* Mesmo desenho das abas do DS (TabsList), com links de verdade: cada opção tem endereço e o "voltar" funciona. */
.opcoes {
    display: inline-flex;
    max-width: 100%;
    padding: 0.1875rem;
    border-radius: var(--radius-lg);
    background: var(--muted);
}
.opcoes a {
    display: inline-flex;
    align-items: center;
    min-height: 2rem;
    padding: 0 0.875rem;
    border: 1px solid transparent;
    border-radius: var(--radius-md);
    font-size: 0.875rem;
    font-weight: 500;
    color: var(--foreground);
    text-decoration: none;
    white-space: nowrap;
}
.opcoes a.ativa {
    border-color: var(--border);
    background: var(--card);
    color: var(--accent-foreground);
    font-weight: 600;
}
@media (max-width: 639px) {
    .opcoes {
        display: flex;
    }
    .opcoes a {
        flex: 1;
        justify-content: center;
        min-height: 2.5rem;
        padding: 0 0.5rem;
    }
}
</style>
