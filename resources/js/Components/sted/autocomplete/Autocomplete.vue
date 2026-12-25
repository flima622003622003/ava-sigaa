<script setup lang="ts">
// STED: busca em lista (combobox). Para escolher UM item de uma lista longa digitando parte do nome:
// curso, servidor, município. Lista curta (até ~10 itens) continua sendo Select.
//
// Duas formas de usar:
// - lista local: passe todas as opções em :opcoes; o filtro (sem diferenciar acento e maiúscula) é automático;
// - busca no servidor: :busca-no-servidor="true", ouça @buscar(termo), atualize :opcoes e :carregando.
// v-model: o valor (Opcao.valor) escolhido. Rótulo: FieldLabel for = id.
import { computed, ref } from 'vue'
import { Check, ChevronsUpDown, X } from '@lucide/vue'
import {
  ComboboxAnchor, ComboboxCancel, ComboboxContent, ComboboxEmpty, ComboboxInput, ComboboxItem, ComboboxItemIndicator,
  ComboboxPortal, ComboboxRoot, ComboboxTrigger, ComboboxViewport,
} from 'reka-ui'
import { Spinner } from '@/Components/ui/spinner'
import { cn } from '@/lib/utils'
import type { Opcao } from './types'
import { useFiltroOpcoes } from './filtro'

defineOptions({ inheritAttrs: false })

const props = withDefaults(
  defineProps<{
    id?: string
    opcoes: Opcao[]
    placeholder?: string
    /** texto quando nada é encontrado */
    vazio?: string
    buscaNoServidor?: boolean
    carregando?: boolean
    disabled?: boolean
    class?: string
  }>(),
  { placeholder: 'Digite para buscar', vazio: 'Nada encontrado.', buscaNoServidor: false, carregando: false, disabled: false },
)
const model = defineModel<string | undefined>()
const emit = defineEmits<{ buscar: [termo: string] }>()

const termo = ref('')
const rotuloDe = (valor?: string) => props.opcoes.find((o) => o.valor === valor)?.rotulo ?? ''
// o rótulo do escolhido fica guardado: na busca no servidor, a opção pode sair da lista
const rotuloEscolhido = ref(rotuloDe(model.value))
const escolhido = computed({
  get: () => model.value,
  set: (v: string | undefined) => {
    rotuloEscolhido.value = rotuloDe(v)
    model.value = v
  },
})
const visiveis = useFiltroOpcoes(() => props.opcoes, termo, () => props.buscaNoServidor)

function aoDigitar(v: string) {
  termo.value = v
  if (props.buscaNoServidor) emit('buscar', v)
}
</script>

<template>
  <ComboboxRoot data-ds="Autocomplete"
    v-model="escolhido"
    :ignore-filter="true"
    :disabled="disabled"
    reset-search-term-on-blur
    open-on-click
    :class="cn('relative w-full', props.class)"
    data-slot="autocomplete"
  >
    <ComboboxAnchor
      class="flex h-9 w-full items-center gap-1 rounded-md border border-input bg-transparent pr-1 shadow-xs transition-[color,box-shadow] focus-within:border-ring focus-within:ring-[3px] focus-within:ring-ring/50 has-[[aria-invalid=true]]:border-destructive has-[[data-validation=success]]:border-success has-[[data-validation=warning]]:border-warning-strong has-[:disabled]:cursor-not-allowed has-[:disabled]:opacity-50"
    >
      <ComboboxInput
        :id="id"
        v-bind="$attrs"
        :display-value="() => rotuloEscolhido"
        :placeholder="placeholder"
        class="h-full min-w-0 flex-1 bg-transparent pl-3 text-base outline-none placeholder:text-muted-foreground md:text-sm"
        @update:model-value="aoDigitar"
      />
      <Spinner v-if="carregando" class="size-4 text-muted-foreground" />
      <ComboboxCancel
        v-if="escolhido && !disabled"
        class="flex size-6 items-center justify-center rounded text-muted-foreground hover:bg-accent hover:text-foreground"
        aria-label="Limpar"
        @click="escolhido = undefined"
      >
        <X class="size-4" />
      </ComboboxCancel>
      <ComboboxTrigger class="flex size-6 items-center justify-center rounded text-muted-foreground hover:bg-accent hover:text-foreground">
        <ChevronsUpDown class="size-4" aria-hidden="true" />
      </ComboboxTrigger>
    </ComboboxAnchor>

    <ComboboxPortal>
      <ComboboxContent
        position="popper"
        :side-offset="4"
        class="z-50 max-h-72 w-max min-w-(--reka-combobox-trigger-width) max-w-[min(24rem,calc(100vw-2rem))] overflow-hidden rounded-md border bg-popover text-popover-foreground shadow-md data-[state=open]:animate-in data-[state=open]:fade-in-0"
      >
        <ComboboxViewport class="max-h-72 overflow-y-auto p-1">
          <ComboboxEmpty class="px-2 py-3 text-center text-sm text-muted-foreground">
            {{ carregando ? 'Buscando…' : vazio }}
          </ComboboxEmpty>
          <ComboboxItem
            v-for="o in visiveis"
            :key="o.valor"
            :value="o.valor"
            :text-value="o.rotulo"
            :disabled="o.desabilitado"
            class="relative flex cursor-default items-center gap-2 rounded-sm py-1.5 pr-8 pl-2 text-sm outline-none select-none data-[disabled]:pointer-events-none data-[disabled]:opacity-50 data-[highlighted]:bg-accent data-[highlighted]:text-accent-foreground"
          >
            <span class="flex min-w-0 flex-col">
              <span class="truncate">{{ o.rotulo }}</span>
              <span v-if="o.descricao" class="truncate text-xs text-muted-foreground">{{ o.descricao }}</span>
            </span>
            <ComboboxItemIndicator class="absolute right-2 flex items-center">
              <Check class="size-4 text-primary" aria-hidden="true" />
            </ComboboxItemIndicator>
          </ComboboxItem>
        </ComboboxViewport>
      </ComboboxContent>
    </ComboboxPortal>
  </ComboboxRoot>
</template>
