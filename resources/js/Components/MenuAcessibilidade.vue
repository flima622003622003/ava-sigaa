<script setup>
import { ref, useId } from 'vue';
import Button from 'primevue/button';
import Checkbox from 'primevue/checkbox';
import Popover from 'primevue/popover';
import RadioButton from 'primevue/radiobutton';
import { pref, restaurar, TAMANHOS } from '@/preferencias';

// Tema e acessibilidade no topo, à direita, como no painel da Tutoria UAB.
defineProps({ compacto: Boolean }); // no celular, só os ícones
const id = useId();
const painel = ref(null);
const aberto = ref(false);
const opcoes = [
    { chave: 'espaco', rotulo: 'Mais espaço entre linhas e letras' },
    { chave: 'links', rotulo: 'Links sempre sublinhados' },
    { chave: 'contraste', rotulo: 'Alto contraste' },
];
</script>

<template>
    <div class="flex items-center gap-1">
        <Button
            size="small"
            text
            severity="secondary"
            :icon="pref.escuro ? 'pi pi-sun' : 'pi pi-moon'"
            :label="compacto ? undefined : 'Tema'"
            :aria-label="compacto ? 'Tema escuro' : undefined"
            :aria-pressed="pref.escuro"
            @click="pref.escuro = !pref.escuro"
        />
        <!-- Símbolo de acesso universal, como na Tutoria. -->
        <Button
            size="small"
            text
            severity="secondary"
            aria-label="Acessibilidade"
            aria-haspopup="dialog"
            :aria-expanded="aberto"
            :aria-controls="`${id}-painel`"
            @click="painel.toggle($event)"
        >
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                <circle cx="12" cy="12" r="10" />
                <circle cx="12" cy="7" r="1.25" fill="currentColor" stroke="none" />
                <path d="M7 9.5l5 1 5-1M12 10.5v3.5M12 14l-2.5 4.5M12 14l2.5 4.5" />
            </svg>
        </Button>
        <Popover ref="painel" :id="`${id}-painel`" role="dialog" aria-label="Acessibilidade" @show="aberto = true" @hide="aberto = false">
            <div class="w-72 max-w-[calc(100vw-3rem)] space-y-3 text-sm">
                <p class="font-semibold">Acessibilidade</p>
                <fieldset>
                    <legend class="mb-1.5 font-medium">Tamanho do texto</legend>
                    <div class="flex flex-wrap gap-x-4 gap-y-1.5">
                        <label v-for="t in TAMANHOS" :key="t.valor" class="inline-flex items-center gap-1.5">
                            <RadioButton v-model="pref.fonte" :value="t.valor" :name="`${id}-texto`" /> {{ t.rotulo }}
                        </label>
                    </div>
                </fieldset>
                <label v-for="o in opcoes" :key="o.chave" class="flex items-center gap-2">
                    <Checkbox v-model="pref[o.chave]" binary /> {{ o.rotulo }}
                </label>
                <button type="button" class="link-acao" @click="restaurar">Voltar ao padrão</button>
                <p class="border-t border-[var(--ava-borda)] pt-2 text-xs texto-3">Fica salvo só neste navegador. O tema claro ou escuro continua no botão ao lado.</p>
            </div>
        </Popover>
    </div>
</template>

<style scoped>
.link-acao {
    padding: 0;
    border: 0;
    background: none;
    font: inherit;
    color: var(--ava-marca-texto);
    text-decoration: underline;
    text-underline-offset: 2px;
    cursor: pointer;
}
</style>
