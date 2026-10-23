<script setup>
import { computed, ref, useId } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Popover from 'primevue/popover';
import { relativo } from '@/formato';

// Avisos da pessoa: dúvida respondida, nova dúvida, nota lançada, prazo chegando. Abrir marca como lido.
const page = usePage();
const avisos = computed(() => page.props.sininho ?? { nao_lidos: 0, itens: [] });
const id = useId();
const painel = ref(null);
const aberto = ref(false);
const icone = { duvida_respondida: 'pi pi-reply', nova_duvida: 'pi pi-comments', nota_lancada: 'pi pi-pencil', prazo: 'pi pi-clock', mensagem: 'pi pi-envelope', forum_resposta: 'pi pi-reply' };
const marcarTodos = () => router.post('/avisos/lidos', {}, { preserveScroll: true, preserveState: true });
const rotulo = computed(() => (avisos.value.nao_lidos ? `Avisos: ${avisos.value.nao_lidos} ${avisos.value.nao_lidos === 1 ? 'não lido' : 'não lidos'}` : 'Avisos'));
</script>

<template>
    <div class="relative">
        <Button size="small" text severity="secondary" icon="pi pi-bell" :aria-label="rotulo" aria-haspopup="dialog" :aria-expanded="aberto" :aria-controls="`${id}-avisos`" @click="painel.toggle($event)" />
        <span v-if="avisos.nao_lidos" class="contador numero" aria-hidden="true">{{ avisos.nao_lidos > 9 ? '9+' : avisos.nao_lidos }}</span>
        <Popover ref="painel" :id="`${id}-avisos`" role="dialog" aria-label="Avisos" @show="aberto = true" @hide="aberto = false">
            <div class="w-80 max-w-[calc(100vw-3rem)]">
                <div class="flex items-center justify-between gap-2 pb-2 border-b border-[var(--ava-borda)]">
                    <p class="font-semibold">Avisos</p>
                    <button v-if="avisos.nao_lidos" type="button" class="link-acao text-xs" @click="marcarTodos">Marcar todos como lidos</button>
                </div>
                <ul v-if="avisos.itens.length" class="divisoria max-h-96 overflow-y-auto">
                    <li v-for="a in avisos.itens" :key="a.id">
                        <!-- Abrir marca como lido e leva à dúvida, à nota ou à atividade. -->
                        <a :href="`/avisos/${a.id}`" class="aviso" :class="{ 'nao-lido': !a.lido_em }">
                            <i :class="icone[a.tipo] ?? 'pi pi-info-circle'" class="texto-3 mt-0.5" aria-hidden="true" />
                            <span class="min-w-0">
                                <span class="block font-medium leading-snug">{{ a.titulo }}<span v-if="!a.lido_em" class="sr-only"> (não lido)</span></span>
                                <span v-if="a.texto" class="block text-xs texto-2">{{ a.texto }}</span>
                                <span class="block text-xs texto-3">{{ relativo(a.created_at) }}</span>
                            </span>
                        </a>
                    </li>
                </ul>
                <p v-else class="py-6 text-center text-sm texto-3">Nenhum aviso por enquanto.</p>
                <!-- Página de avisos: notícias de todas as disciplinas e o histórico do sininho (fora do menu, para não repetir). -->
                <a href="/avisos" class="flex min-h-8 items-center justify-center border-t border-[var(--ava-borda)] pt-2 text-sm font-medium">Ver todos os avisos</a>
            </div>
        </Popover>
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
    background: var(--ava-marca-forte);
    color: #fff;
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
    border-radius: 0.375rem;
}
.aviso:hover {
    background: var(--ava-suave);
}
.aviso.nao-lido {
    background: var(--ava-marca-suave);
}
.link-acao {
    padding: 0;
    border: 0;
    background: none;
    font: inherit;
    color: var(--ava-marca-texto);
    text-decoration: underline;
    text-underline-offset: 2px;
    cursor: pointer;
    min-height: 1.5rem;
}
</style>
