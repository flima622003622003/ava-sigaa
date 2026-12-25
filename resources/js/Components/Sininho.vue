<script setup>
import { computed } from 'vue';
import Icone from '@/Components/ds/Icone.vue';
import { router, usePage } from '@inertiajs/vue3';
import Button from '@/Components/ds/Button.vue';
import { Popover, PopoverContent, PopoverTrigger } from '@/Components/ui/popover';
import { relativo } from '@/formato';

// Avisos da pessoa: dúvida respondida, nova dúvida, nota lançada, prazo chegando. Abrir marca como lido.
const page = usePage();
const avisos = computed(() => page.props.sininho ?? { nao_lidos: 0, itens: [] });
const icone = { duvida_respondida: 'reply', nova_duvida: 'comments', nota_lancada: 'pencil', prazo: 'clock', mensagem: 'envelope', forum_resposta: 'reply' };
const marcarTodos = () => router.post('/avisos/lidos', {}, { preserveScroll: true, preserveState: true });
const rotulo = computed(() => (avisos.value.nao_lidos ? `Avisos: ${avisos.value.nao_lidos} ${avisos.value.nao_lidos === 1 ? 'não lido' : 'não lidos'}` : 'Avisos'));
</script>

<template>
    <div class="relative">
        <Popover>
            <PopoverTrigger as-child><Button size="small" text severity="secondary" :aria-label="rotulo" class="px-2"><Icone nome="bell" /></Button></PopoverTrigger>
            <PopoverContent align="end" class="w-88 max-w-[calc(100vw-2rem)]" aria-label="Avisos">
                <div class="flex items-center justify-between gap-2 pb-2 border-b border-border">
                    <p class="font-semibold">Avisos</p>
                    <button v-if="avisos.nao_lidos" type="button" class="link-acao text-xs" @click="marcarTodos">Marcar todos como lidos</button>
                </div>
                <ul v-if="avisos.itens.length" class="divisoria max-h-96 overflow-y-auto">
                    <li v-for="a in avisos.itens" :key="a.id">
                        <!-- Abrir marca como lido e leva à dúvida, à nota ou à atividade. -->
                        <a :href="`/avisos/${a.id}`" class="aviso" :class="{ 'nao-lido': !a.lido_em }">
                            <Icone :nome="icone[a.tipo] ?? 'info-circle'" class="text-muted-foreground mt-0.5" />
                            <span class="min-w-0">
                                <span class="block font-medium leading-snug">{{ a.titulo }}<span v-if="!a.lido_em" class="sr-only"> (não lido)</span></span>
                                <span v-if="a.texto" class="block text-xs text-muted-foreground">{{ a.texto }}</span>
                                <span class="block text-xs text-muted-foreground">{{ relativo(a.created_at) }}</span>
                            </span>
                        </a>
                    </li>
                </ul>
                <p v-else class="py-6 text-center text-sm text-muted-foreground">Nenhum aviso por enquanto.</p>
                <!-- Página de avisos: notícias de todas as disciplinas e o histórico do sininho (fora do menu, para não repetir). -->
                <a href="/avisos" class="flex min-h-8 items-center justify-center border-t border-border pt-2 text-sm font-medium">Ver todos os avisos</a>
            </PopoverContent>
        </Popover>
        <span v-if="avisos.nao_lidos" class="contador numero" aria-hidden="true">{{ avisos.nao_lidos > 9 ? '9+' : avisos.nao_lidos }}</span>
    </div>
</template>

<style scoped>
.contador {
    position: absolute;
    top: 0.125rem;
    right: 0.125rem;
    min-width: 1.05rem;
    height: 1.05rem;
    padding: 0 0.25rem;
    border-radius: 999px;
    background: var(--primary);
    color: var(--primary-foreground);
    font-size: 0.7rem;
    line-height: 1.05rem;
    text-align: center;
    pointer-events: none;
}
.aviso {
    display: flex;
    gap: 0.625rem;
    padding: 0.625rem 0.25rem;
    color: inherit;
    text-decoration: none;
    border-radius: var(--radius-md);
}
.aviso:hover {
    background: var(--muted);
}
.aviso.nao-lido {
    background: var(--accent);
}
.link-acao {
    padding: 0;
    border: 0;
    background: none;
    font: inherit;
    color: var(--accent-foreground);
    text-decoration: underline;
    text-underline-offset: 2px;
    cursor: pointer;
    min-height: 1.5rem;
}
</style>
