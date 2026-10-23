<script setup>
import { computed, ref, useId } from 'vue';

// Barra do bloco "Completion Progress STED" do Moodle: um segmento por item que conta na frequência, na ordem do
// curso, com largura igual ao peso e cor da situação. O % é a soma dos pesos concluídos ("Concluído" e "Com nota").
// Mouse sobre o segmento (ou foco pelo teclado): o cartão abaixo da barra mostra o nome, a situação e o peso.
const props = defineProps({
    itens: Array, // [{titulo, peso, estado}] ou [[peso, estado, titulo]] (visão geral da equipe)
    percentual: Number,
    legenda: { type: Boolean, default: true },
    compacta: Boolean,
    rotulo: { type: String, default: 'Frequência pelas atividades' },
});

const id = useId();
const estados = {
    nao_iniciado: 'Não iniciado',
    visualizado: 'Visualizado',
    concluido: 'Concluído',
    atrasado: 'Atrasado',
    com_nota: 'Com nota',
};
const lista = computed(() => props.itens.map((i) => (Array.isArray(i) ? { peso: i[0], estado: i[1], titulo: i[2] } : i)));
const total = computed(() => lista.value.reduce((s, i) => s + Number(i.peso), 0) || 100);
const pct = (n) => `${String(n).replace('.', ',')}%`;

// Cartão do item: posição horizontal no meio do segmento (limitada às bordas da barra).
const ativo = ref(null);
const centro = computed(() => {
    if (ativo.value === null) return 0;
    const antes = lista.value.slice(0, ativo.value).reduce((s, i) => s + Number(i.peso), 0);
    return Math.min(85, Math.max(15, ((antes + Number(lista.value[ativo.value].peso) / 2) / Math.max(total.value, 100)) * 100));
});
const atual = computed(() => (ativo.value === null ? null : lista.value[ativo.value]));
</script>

<template>
    <div class="space-y-1.5">
        <div class="relative">
            <ul class="barra-moodle" :class="{ compacta }" :aria-label="`${rotulo}: ${pct(percentual)}`" @mouseleave="ativo = null">
                <li
                    v-for="(i, n) in lista"
                    :key="n"
                    :class="[`seg-${i.estado}`, { foco: ativo === n }]"
                    :style="{ flexGrow: Number(i.peso) || 0.5, flexBasis: 0 }"
                    tabindex="0"
                    :aria-label="`${i.titulo ?? 'Item'}: ${estados[i.estado]}, peso ${pct(i.peso)}`"
                    :aria-describedby="ativo === n ? `${id}-cartao` : undefined"
                    @mouseenter="ativo = n"
                    @focus="ativo = n"
                    @blur="ativo = null"
                />
                <li v-if="total < 100" class="seg-vazio" :style="{ flexGrow: 100 - total, flexBasis: 0 }" aria-hidden="true" />
            </ul>
            <div v-if="atual" :id="`${id}-cartao`" class="cartao" :style="{ left: `${centro}%` }" role="tooltip">
                <b class="block leading-snug">{{ atual.titulo }}</b>
                <span class="flex items-center gap-1.5"><span :class="`ponto seg-${atual.estado}`" aria-hidden="true" />{{ estados[atual.estado] }}</span>
                <span class="texto-3">Peso: <b class="numero texto-2">{{ pct(atual.peso) }}</b></span>
            </div>
        </div>
        <p v-if="!compacta" class="text-xs texto-3">Progresso: <b class="texto-2 numero">{{ pct(percentual) }}</b></p>
        <ul v-if="legenda" class="legenda text-xs texto-2" aria-hidden="true">
            <li v-for="(r, e) in estados" :key="e"><span :class="`ponto seg-${e}`" />{{ r }}</li>
        </ul>
    </div>
</template>

<style scoped>
/* Cores do bloco do Moodle: cinza não iniciado, amarelo visualizado, verde concluído, vermelho atrasado, azul com nota. */
.barra-moodle {
    display: flex;
    gap: 2px;
    height: 1.4rem;
    margin: 0;
    padding: 0;
    list-style: none;
    border-radius: 0.375rem;
    overflow: hidden;
    background: var(--ava-suave);
}
.barra-moodle.compacta {
    height: 0.9rem;
}
.barra-moodle li {
    cursor: default;
    transition: filter 0.1s;
}
.barra-moodle li.foco,
.barra-moodle li:hover {
    filter: brightness(1.15);
}
.barra-moodle li:focus-visible {
    outline: 2px solid var(--ava-texto);
    outline-offset: -2px;
}
.seg-nao_iniciado { background: #6b7280; }
.seg-visualizado { background: #f5b800; }
.seg-concluido { background: #5d9b2f; }
.seg-atrasado { background: #c8161d; }
.seg-com_nota { background: #0b5394; }
.seg-vazio { background: transparent; }
/* Cartão do item, logo abaixo da barra (como o do Moodle). */
.cartao {
    position: absolute;
    top: calc(100% + 6px);
    z-index: 20;
    transform: translateX(-50%);
    display: grid;
    gap: 0.2rem;
    min-width: 12rem;
    max-width: 18rem;
    padding: 0.5rem 0.65rem;
    border: 1px solid var(--ava-borda);
    border-top: 3px solid var(--ava-texto-2);
    border-radius: 0.5rem;
    background: var(--ava-painel);
    box-shadow: var(--ava-sombra);
    font-size: 0.75rem;
    pointer-events: none;
}
.legenda {
    display: flex;
    flex-wrap: wrap;
    gap: 0.25rem 0.9rem;
    list-style: none;
    padding: 0;
    margin: 0;
}
.legenda li {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
}
.ponto {
    width: 0.6rem;
    height: 0.6rem;
    border-radius: 999px;
    display: inline-block;
    flex: none;
}
</style>
