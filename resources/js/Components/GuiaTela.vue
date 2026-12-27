<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import Button from '@/Components/ds/Button.vue';
import Icone from '@/Components/ds/Icone.vue';
import { itensDaTela } from '@/guia';

// Números sobre a tela, com o que cada parte faz. Fechado por padrão; aberto, acompanha a troca de página e de aba.
const props = defineProps({ perfil: { type: String, required: true } }); // aluno | equipe | admin
const page = usePage();
const aberto = ref(false);
const itens = ref([]);
const pontos = ref([]);
const escolhido = ref(null);
const painel = ref(null);
const botao = ref(null);
let observador;
let quadro = 0;
let espera = 0;

function posicionar() {
    cancelAnimationFrame(quadro);
    quadro = requestAnimationFrame(() => {
        pontos.value = itens.value.map(({ el, fixo }) => {
            const r = el.getBoundingClientRect();
            const x = Math.max(14, r.left);
            const y = fixo ? Math.max(14, r.top) : r.top;
            // O que rolou para baixo da barra do topo não mostra número.
            return { x, y, mostra: r.width > 0 && (fixo || y > 62) && y < window.innerHeight };
        });
    });
}
function procurar() {
    clearTimeout(espera);
    espera = setTimeout(() => {
        const novos = itensDaTela(page.component, props.perfil);
        if (novos.length !== itens.value.length || novos.some((n, i) => n.el !== itens.value[i].el)) {
            itens.value = novos;
            escolhido.value = null;
        }
        posicionar();
    }, 120);
}
function mostrar(i) {
    escolhido.value = i;
    const calmo = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const { el, fixo } = itens.value[i];
    if (fixo) return;
    // No celular o painel cobre a metade de baixo: o alvo sobe para a parte livre.
    window.scrollTo({ top: Math.max(0, el.getBoundingClientRect().top + window.scrollY - 96), behavior: calmo ? 'auto' : 'smooth' });
}
function fechar() {
    aberto.value = false;
    nextTick(() => botao.value?.querySelector('button')?.focus());
}
function tecla(e) {
    // Com um diálogo aberto, o Esc é dele.
    if (e.key === 'Escape' && !e.defaultPrevented && !document.querySelector('[role="dialog"][data-state="open"]')) fechar();
}
function ligar() {
    document.documentElement.classList.add('guia-aberto');
    itens.value = [];
    procurar();
    window.addEventListener('scroll', posicionar, { passive: true, capture: true });
    window.addEventListener('resize', procurar);
    document.addEventListener('keydown', tecla);
    observador = new MutationObserver(procurar);
    observador.observe(document.getElementById('conteudo'), { childList: true, subtree: true, attributes: true, attributeFilter: ['data-state', 'hidden', 'open'] });
}
function desligar() {
    clearTimeout(espera);
    cancelAnimationFrame(quadro);
    document.documentElement.classList.remove('guia-aberto');
    window.removeEventListener('scroll', posicionar, { capture: true });
    window.removeEventListener('resize', procurar);
    document.removeEventListener('keydown', tecla);
    observador?.disconnect();
}
const LEMBRA = 'ava-guia';
watch(aberto, (v) => {
    sessionStorage.setItem(LEMBRA, v ? '1' : '');
    if (v) {
        ligar();
        nextTick(() => painel.value?.focus({ preventScroll: true }));
    } else desligar();
});
watch(() => page.url, () => aberto.value && nextTick(procurar));
// A casca pode ser remontada na troca de página: o guia continua aberto, sem tirar o foco de onde está.
onMounted(() => {
    if (!sessionStorage.getItem(LEMBRA)) return;
    aberto.value = true;
});
onBeforeUnmount(desligar);
</script>

<template>
    <span ref="botao" class="inline-flex">
        <Button size="small" text severity="secondary" aria-label="Guia da tela" :aria-expanded="aberto" class="px-2" @click="aberto ? fechar() : (aberto = true)">
            <Icone nome="question" /><span class="max-xl:hidden">Guia da tela</span>
        </Button>
    </span>
    <Teleport to="body">
        <template v-if="aberto">
            <template v-for="(p, i) in pontos" :key="i">
                <span v-if="p.mostra" class="ponto no-print" :class="{ escolhido: escolhido === i }" :style="{ left: `${p.x}px`, top: `${p.y}px` }" aria-hidden="true">{{ i + 1 }}</span>
            </template>
            <aside ref="painel" tabindex="-1" class="guia no-print" aria-labelledby="guia-titulo">
                <div class="flex items-center justify-between gap-2 border-b border-border px-4 py-2.5">
                    <h2 id="guia-titulo" class="text-sm font-semibold">Guia da tela</h2>
                    <Button icon="times" size="small" text severity="secondary" aria-label="Fechar o guia" dica-lado="left" @click="fechar" />
                </div>
                <ol v-if="itens.length" class="min-h-0 flex-1 overflow-y-auto p-2">
                    <li v-for="(item, i) in itens" :key="i">
                        <button type="button" class="item" :aria-current="escolhido === i ? 'true' : undefined" @click="mostrar(i)">
                            <span class="numero-guia" aria-hidden="true">{{ i + 1 }}</span>
                            <span><b class="block font-semibold">{{ item.titulo }}</b><span class="text-muted-foreground">{{ item.texto }}</span></span>
                        </button>
                    </li>
                </ol>
            </aside>
        </template>
    </Teleport>
</template>

<style scoped>
.ponto,
.numero-guia {
    display: grid;
    place-items: center;
    width: 1.5rem;
    height: 1.5rem;
    border-radius: 50%;
    background: var(--primary);
    color: var(--primary-foreground);
    font-size: 0.75rem;
    font-weight: 700;
    line-height: 1;
}
/* Fica no canto do que explica e não recebe clique: o botão embaixo continua funcionando. */
.ponto {
    position: fixed;
    z-index: 30;
    translate: -50% -50%;
    box-shadow: 0 0 0 2px var(--background);
    pointer-events: none;
}
.ponto.escolhido {
    scale: 1.35;
}
.guia {
    position: fixed;
    z-index: 40;
    inset: auto 0 0;
    display: flex;
    flex-direction: column;
    max-height: 45svh;
    border-top: 1px solid var(--border);
    background: var(--background);
    color: var(--foreground);
    outline: none;
}
.item {
    display: grid;
    grid-template-columns: 1.5rem minmax(0, 1fr);
    gap: 0.625rem;
    width: 100%;
    padding: 0.5rem;
    border-radius: var(--radius-md);
    font-size: 0.875rem;
    line-height: 1.4;
    text-align: left;
    cursor: pointer;
}
.item:hover,
.item[aria-current] {
    background: var(--muted);
}
/* Computador: coluna à direita, e a tela encolhe para nada ficar coberto (ver html.guia-aberto em app.css). */
@media (min-width: 1024px) {
    .guia {
        inset: 0 0 0 auto;
        width: 19rem;
        max-height: none;
        border-top: 0;
        border-left: 1px solid var(--border);
    }
}
</style>
