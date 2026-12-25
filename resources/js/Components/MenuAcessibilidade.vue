<script setup>
import { useId } from 'vue';
import Button from '@/Components/ds/Button.vue';
import Checkbox from '@/Components/ds/Checkbox.vue';
import { Popover, PopoverContent, PopoverTrigger } from '@/Components/ui/popover';
import { RadioGroup, RadioGroupItem } from '@/Components/ui/radio-group';
import { pref, restaurar, TAMANHOS } from '@/preferencias';

// Tema e acessibilidade no topo, à direita, como no painel da Tutoria UAB.
defineProps({ compacto: Boolean }); // no celular, só os ícones
const id = useId();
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
            :icon="pref.escuro ? 'sun' : 'moon'"
            :label="compacto ? undefined : 'Tema'"
            :aria-label="compacto ? 'Tema escuro' : undefined"
            :aria-pressed="pref.escuro"
            @click="pref.escuro = !pref.escuro"
        />
        <Popover>
            <PopoverTrigger as-child>
                <!-- Símbolo de acesso universal, como na Tutoria. -->
                <Button size="small" text severity="secondary" aria-label="Acessibilidade" class="px-2">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                <circle cx="12" cy="12" r="10" />
                <circle cx="12" cy="7" r="1.25" fill="currentColor" stroke="none" />
                <path d="M7 9.5l5 1 5-1M12 10.5v3.5M12 14l-2.5 4.5M12 14l2.5 4.5" />
            </svg>
                </Button>
            </PopoverTrigger>
            <PopoverContent align="end" class="w-80 max-w-[calc(100vw-2rem)] space-y-3 text-sm" aria-label="Acessibilidade">
                <p class="font-semibold">Acessibilidade</p>
                <fieldset>
                    <legend class="mb-1.5 font-medium">Tamanho do texto</legend>
                    <RadioGroup v-model="pref.fonte" aria-label="Tamanho do texto" class="flex flex-wrap gap-x-4 gap-y-1.5">
                        <div v-for="t in TAMANHOS" :key="t.valor" class="inline-flex items-center gap-1.5">
                            <RadioGroupItem :id="`${id}-t${t.valor}`" :value="t.valor" /><label :for="`${id}-t${t.valor}`">{{ t.rotulo }}</label>
                        </div>
                    </RadioGroup>
                </fieldset>
                <div v-for="o in opcoes" :key="o.chave" class="flex items-center gap-2">
                    <Checkbox v-model="pref[o.chave]" binary :input-id="`${id}-${o.chave}`" /><label :for="`${id}-${o.chave}`">{{ o.rotulo }}</label>
                </div>
                <button type="button" class="link-acao" @click="restaurar">Voltar ao padrão</button>
                <p class="border-t border-border pt-2 text-xs text-muted-foreground">Fica salvo só neste navegador. O tema claro ou escuro continua no botão ao lado.</p>
            </PopoverContent>
        </Popover>
    </div>
</template>

<style scoped>
.link-acao {
    padding: 0;
    border: 0;
    background: none;
    font: inherit;
    color: var(--accent-foreground);
    text-decoration: underline;
    text-underline-offset: 2px;
    cursor: pointer;
}
</style>
