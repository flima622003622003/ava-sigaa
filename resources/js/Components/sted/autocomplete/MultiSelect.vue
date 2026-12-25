<script setup lang="ts">
// STED: seleção múltipla com busca. Os escolhidos aparecem como etiquetas no campo, cada uma com botão de
// remover. Para vários itens de uma lista: disciplinas, perfis de acesso, unidades.
// Poucas opções (até ~6) que cabem na tela: prefira caixas de marcar (Checkbox).
// v-model: lista de valores. Rótulo: FieldLabel for = id.
import { computed, ref } from 'vue'
import { Check, ChevronsUpDown, X } from '@lucide/vue'
import {
  ComboboxAnchor, ComboboxContent, ComboboxEmpty, ComboboxInput, ComboboxItem, ComboboxItemIndicator, ComboboxPortal,
  ComboboxRoot, ComboboxTrigger, ComboboxViewport,
} from 'reka-ui'
import { cn } from '@/lib/utils'
import type { Opcao } from './types'
import { useFiltroOpcoes } from './filtro'

defineOptions({ inheritAttrs: false })

const props = withDefaults(
  defineProps<{
    id?: string
    opcoes: Opcao[]
    placeholder?: string
    vazio?: string
    /** máximo de itens escolhidos */
    maximo?: number
    disabled?: boolean
    class?: string
  }>(),
  { placeholder: 'Digite para buscar', vazio: 'Nada encontrado.', disabled: false },
)
const model = defineModel<string[]>({ default: () => [] })

const termo = ref('')
const visiveis = useFiltroOpcoes(() => props.opcoes, termo, false)
const escolhidas = computed(() => model.value.map((v) => props.opcoes.find((o) => o.valor === v) ?? { valor: v, rotulo: v }))
const cheio = computed(() => props.maximo !== undefined && model.value.length >= props.maximo)

function remover(valor: string) {
  model.value = model.value.filter((v) => v !== valor)
}
function aoApagar(e: KeyboardEvent) {
  // Backspace com a busca vazia remove o último escolhido
  if (e.key === 'Backspace' && !termo.value && model.value.length) remover(model.value[model.value.length - 1])
}
</script>

<template>
  <ComboboxRoot data-ds="MultiSelect"
    v-model="model"
    multiple
    :ignore-filter="true"
    :disabled="disabled"
    reset-search-term-on-select
    open-on-click
    :class="cn('relative w-full', props.class)"
    data-slot="multi-select"
  >
    <ComboboxAnchor
      class="flex min-h-9 w-full flex-wrap items-center gap-1 rounded-md border border-input bg-transparent py-1 pr-1 pl-1.5 shadow-xs transition-[color,box-shadow] focus-within:border-ring focus-within:ring-[3px] focus-within:ring-ring/50 has-[[aria-invalid=true]]:border-destructive has-[[data-validation=success]]:border-success has-[[data-validation=warning]]:border-warning-strong has-[:disabled]:cursor-not-allowed has-[:disabled]:opacity-50"
    >
      <span
        v-for="o in escolhidas"
        :key="o.valor"
        class="inline-flex max-w-full items-center gap-1 rounded-md bg-secondary py-0.5 pr-0.5 pl-2 text-xs font-medium text-secondary-foreground"
      >
        <span class="truncate">{{ o.rotulo }}</span>
        <button
          type="button"
          class="flex size-5 items-center justify-center rounded hover:bg-background/60 focus-visible:outline-2 focus-visible:outline-ring"
          :aria-label="`Remover ${o.rotulo}`"
          :disabled="disabled"
          @click.stop="remover(o.valor)"
        >
          <X class="size-3" aria-hidden="true" />
        </button>
      </span>
      <ComboboxInput
        :id="id"
        v-model="termo"
        v-bind="$attrs"
        :placeholder="model.length ? '' : placeholder"
        class="h-7 min-w-24 flex-1 bg-transparent px-1.5 text-base outline-none placeholder:text-muted-foreground md:text-sm"
        @keydown="aoApagar"
      />
      <ComboboxTrigger class="flex size-6 shrink-0 items-center justify-center self-center rounded text-muted-foreground hover:bg-accent hover:text-foreground">
        <ChevronsUpDown class="size-4" aria-hidden="true" />
      </ComboboxTrigger>
    </ComboboxAnchor>
    <p class="sr-only" aria-live="polite">{{ model.length }} {{ model.length === 1 ? 'item escolhido' : 'itens escolhidos' }}</p>

    <ComboboxPortal>
      <ComboboxContent
        position="popper"
        :side-offset="4"
        class="z-50 max-h-72 w-max min-w-(--reka-combobox-trigger-width) max-w-[min(24rem,calc(100vw-2rem))] overflow-hidden rounded-md border bg-popover text-popover-foreground shadow-md data-[state=open]:animate-in data-[state=open]:fade-in-0"
      >
        <ComboboxViewport class="max-h-72 overflow-y-auto p-1">
          <p v-if="cheio" class="px-2 py-1.5 text-xs text-muted-foreground">Limite de {{ maximo }} itens. Remova um para escolher outro.</p>
          <ComboboxEmpty class="px-2 py-3 text-center text-sm text-muted-foreground">{{ vazio }}</ComboboxEmpty>
          <ComboboxItem
            v-for="o in visiveis"
            :key="o.valor"
            :value="o.valor"
            :text-value="o.rotulo"
            :disabled="o.desabilitado || (cheio && !model.includes(o.valor))"
            class="relative flex cursor-default items-center gap-2 rounded-sm py-1.5 pr-2 pl-8 text-sm outline-none select-none data-[disabled]:pointer-events-none data-[disabled]:opacity-50 data-[highlighted]:bg-accent data-[highlighted]:text-accent-foreground"
          >
            <span
              class="absolute left-2 flex size-4 items-center justify-center rounded-[4px] border border-input"
              :class="model.includes(o.valor) && 'border-primary bg-primary text-primary-foreground'"
              aria-hidden="true"
            >
              <ComboboxItemIndicator><Check class="size-3" /></ComboboxItemIndicator>
            </span>
            <span class="flex min-w-0 flex-col">
              <span class="truncate">{{ o.rotulo }}</span>
              <span v-if="o.descricao" class="truncate text-xs text-muted-foreground">{{ o.descricao }}</span>
            </span>
          </ComboboxItem>
        </ComboboxViewport>
      </ComboboxContent>
    </ComboboxPortal>
  </ComboboxRoot>
</template>
