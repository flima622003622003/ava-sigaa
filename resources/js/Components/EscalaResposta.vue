<script setup>
import { computed } from 'vue';
import { opcoesEscala } from '@/formato';

// Uma pergunta de escala (5 rótulos ou notas de 1 a 10), mais "Não se aplica" (0).
const props = defineProps({ texto: String, nome: String, escala: { type: Number, default: 10 } });
const valor = defineModel({ type: Number, default: null });

const opcoes = computed(() => [...opcoesEscala(props.escala), { valor: 0, rotulo: 'Não se aplica' }]);
</script>

<template>
    <fieldset class="space-y-2">
        <legend class="font-medium mb-2">{{ texto }}</legend>
        <div class="escala" :class="escala === 10 ? 'dez' : 'cinco'">
            <label v-for="o in opcoes" :key="o.valor" :class="{ na: o.valor === 0 }">
                <input v-model="valor" type="radio" :name="nome" :value="o.valor" class="sr-only" />
                <span :aria-label="escala === 10 && o.valor === 1 ? '1, péssimo' : escala === 10 && o.valor === 10 ? '10, excelente' : undefined">{{ o.rotulo }}</span>
            </label>
        </div>
    </fieldset>
</template>

<style scoped>
.escala {
    display: grid;
    gap: 0.375rem;
}
.escala.cinco {
    grid-template-columns: repeat(5, minmax(0, 1fr)) auto;
}
.escala.dez {
    grid-template-columns: repeat(10, minmax(2.5rem, 1fr)) auto;
}
@media (max-width: 40rem) {
    .escala.cinco {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .escala.dez {
        grid-template-columns: repeat(5, minmax(0, 1fr));
    }
    .escala.dez .na {
        grid-column: 1 / -1;
    }
}
.escala label {
    cursor: pointer;
}
.escala span {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 2.75rem;
    padding: 0.4rem 0.6rem;
    border: 1px solid var(--border);
    border-radius: var(--radius-md);
    font-size: 0.78rem;
    line-height: 1.2;
    text-align: center;
    color: var(--muted-foreground);
}
.escala.dez span {
    font-variant-numeric: tabular-nums;
    font-size: 0.85rem;
}
.escala label:hover span {
    background: var(--muted);
}
.escala .na span {
    border-style: dashed;
    color: var(--muted-foreground);
}
.escala input:checked + span {
    background: var(--accent);
    border-color: var(--primary);
    color: var(--accent-foreground);
    font-weight: 600;
}
.escala input:focus-visible + span {
    outline: 2px solid var(--primary);
    outline-offset: 2px;
}
</style>
