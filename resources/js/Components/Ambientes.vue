<script setup>
import { Link } from '@inertiajs/vue3';

// Troca de ambiente do aluno: Meu painel (tudo dele) ou Sala de Aula (uma disciplina). No computador fica no topo; no celular, acima do conteúdo.
defineProps({ ambiente: String });
</script>

<template>
    <nav class="ambientes" aria-label="Ambientes">
        <Link href="/" :class="{ ativo: ambiente === 'painel' }" :aria-current="ambiente === 'painel' ? 'true' : undefined">Meu painel</Link>
        <Link href="/sala" :class="{ ativo: ambiente === 'sala' }" :aria-current="ambiente === 'sala' ? 'true' : undefined">Sala de Aula</Link>
    </nav>
</template>

<style scoped>
.ambientes {
    display: flex;
    flex: none;
    padding: 0.1875rem;
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
}
.ambientes a {
    display: inline-flex;
    align-items: center;
    min-height: 1.75rem;
    padding: 0 0.75rem;
    border-radius: var(--radius-md);
    font-size: 0.875rem;
    font-weight: 500;
    color: var(--foreground);
    text-decoration: none;
    white-space: nowrap;
}
.ambientes a:hover {
    background: var(--muted);
}
.ambientes a.ativo {
    background: var(--accent);
    color: var(--accent-foreground);
    font-weight: 600;
}
/* Celular: ocupa a largura, com 44 px de altura para o toque. */
@media (max-width: 767px) {
    .ambientes a {
        flex: 1;
        justify-content: center;
        min-height: 2.75rem;
    }
}
</style>
