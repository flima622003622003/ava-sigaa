<script setup>
import { Link } from '@inertiajs/vue3';
import { useSidebar } from '@/Components/ui/sidebar';
import Icone from '@/Components/ds/Icone.vue';

// Abas do celular: Início, Sala de Aula, Agenda e Notas (avisos ficam no sininho); equipe: Início, Turmas, Correções, Dúvidas.
defineProps({ principal: Array, ativo: Function, temTurmas: Boolean, docente: Boolean, naTurma: Boolean });
const { openMobile, setOpenMobile } = useSidebar();
</script>

<template>
    <nav data-casca class="fixed inset-x-0 bottom-0 z-20 grid border-t bg-background pb-[env(safe-area-inset-bottom)] md:hidden" :class="temTurmas ? 'grid-cols-4' : 'grid-cols-2'" aria-label="Atalhos">
        <Link href="/" class="aba" :class="{ ativo: ativo('/') && !openMobile }" :aria-current="ativo('/') ? 'page' : undefined"><Icone nome="home" class="size-5" />Início</Link>
        <Link v-if="temTurmas && !docente" href="/sala" class="aba" :class="{ ativo: naTurma }" :aria-current="naTurma ? 'true' : undefined"><Icone nome="book" class="size-5" />Sala de Aula</Link>
        <button v-else type="button" class="aba" :class="{ ativo: openMobile || naTurma }" :aria-expanded="openMobile" @click="setOpenMobile(true)"><Icone :nome="temTurmas ? 'book' : 'list'" class="size-5" />{{ temTurmas ? 'Turmas' : 'Menu' }}</button>
        <template v-if="temTurmas">
            <Link v-for="m in principal.filter((x) => x.url !== '/')" :key="m.url" :href="m.url" class="aba" :class="{ ativo: ativo(m.url) && !openMobile }" :aria-current="ativo(m.url) ? 'page' : undefined">
                <span class="relative"><Icone :nome="m.icone" class="size-5" /><span v-if="m.n" class="contador">{{ m.n }}</span></span>{{ m.curto ?? m.rotulo }}
            </Link>
        </template>
    </nav>
</template>

<style scoped>
.aba {
    display: grid;
    justify-items: center;
    gap: 0.15rem;
    min-height: 3.25rem;
    padding: 0.55rem 0 0.6rem;
    font-size: 0.75rem;
    color: var(--muted-foreground);
    text-decoration: none;
}
.aba.ativo {
    color: var(--primary);
    font-weight: 600;
}
.contador {
    position: absolute;
    top: -0.4rem;
    right: -0.7rem;
    min-width: 1rem;
    padding: 0 0.25rem;
    border-radius: 999px;
    background: var(--destructive);
    color: var(--destructive-foreground);
    font-size: 0.65rem;
    line-height: 1rem;
    font-weight: 700;
    text-align: center;
}
</style>
