<script setup lang="ts">
// STED: seletor de data. Digita-se a data (dia/mês/ano, cada parte com as setas ou números) ou escolhe-se no
// calendário. Formato brasileiro (pt-BR) e o v-model é texto ISO 'AAAA-MM-DD', o formato que as APIs usam.
//
// Rótulo: o campo é um grupo de partes (dia, mês, ano), não um <input> único. Ligue o rótulo com
// aria-labelledby:  <FieldLabel id="nasc-rotulo" for="nasc">  +  <DatePicker id="nasc" aria-labelledby="nasc-rotulo" />
// Validação: aria-invalid="true" (erro) ou data-validation="success|warning", como no Input.
import { computed, ref } from 'vue'
import { CalendarDays, X } from '@lucide/vue'
import { parseDate, type DateValue } from '@internationalized/date'
import { DateFieldInput, DateFieldRoot } from 'reka-ui'
import { Button } from '@/Components/ui/button'
import { Calendar } from '@/Components/ui/calendar'
import { Popover, PopoverContent, PopoverTrigger } from '@/Components/ui/popover'
import { cn } from '@/lib/utils'

defineOptions({ inheritAttrs: false })

const props = withDefaults(
  defineProps<{
    id?: string
    /** menor data aceita, 'AAAA-MM-DD' */
    min?: string
    /** maior data aceita, 'AAAA-MM-DD' */
    max?: string
    disabled?: boolean
    /** mostra o botão de limpar quando há data */
    limpavel?: boolean
    class?: string
  }>(),
  { disabled: false, limpavel: true },
)

const model = defineModel<string | undefined>()

const lerData = (s?: string) => {
  if (!s) return undefined
  try {
    return parseDate(s)
  } catch {
    return undefined
  }
}
const valor = computed<DateValue | undefined>({
  get: () => lerData(model.value),
  set: (d) => (model.value = d ? d.toString() : undefined),
})
const minimo = computed(() => lerData(props.min))
const maximo = computed(() => lerData(props.max))
const aberto = ref(false)

function escolher(d: DateValue | undefined) {
  valor.value = d
  aberto.value = false
}
</script>

<template>
  <DateFieldRoot data-ds="DatePicker"
    :id="id"
    v-slot="{ segments }"
    v-model="valor"
    locale="pt-BR"
    :min-value="minimo"
    :max-value="maximo"
    :disabled="disabled"
    v-bind="$attrs"
    :class="cn(
      'flex h-9 w-full min-w-0 items-center gap-1 rounded-md border border-input bg-transparent pr-1 pl-3 text-base shadow-xs transition-[color,box-shadow] md:text-sm',
      'focus-within:border-ring focus-within:ring-[3px] focus-within:ring-ring/50',
      'aria-invalid:border-destructive aria-invalid:ring-destructive/20 data-[invalid]:border-destructive',
      'data-[validation=success]:border-success data-[validation=warning]:border-warning-strong',
      'data-[disabled]:cursor-not-allowed data-[disabled]:opacity-50',
      props.class,
    )"
    data-slot="date-picker"
  >
    <div class="flex flex-1 items-center tabular-nums">
      <template v-for="item in segments" :key="item.part">
        <DateFieldInput v-if="item.part === 'literal'" :part="item.part" class="text-muted-foreground">
          {{ item.value }}
        </DateFieldInput>
        <DateFieldInput
          v-else
          :part="item.part"
          class="inline-flex min-h-6 min-w-6 items-center justify-center rounded-sm px-0.5 outline-none focus:bg-primary focus:text-primary-foreground data-[placeholder]:text-muted-foreground focus:data-[placeholder]:text-primary-foreground"
        >
          {{ item.value }}
        </DateFieldInput>
      </template>
    </div>

    <Button
      v-if="limpavel && model && !disabled"
      type="button"
      variant="ghost"
      size="icon-xs"
      aria-label="Limpar data"
      @click="valor = undefined"
    >
      <X />
    </Button>
    <Popover v-model:open="aberto">
      <PopoverTrigger as-child>
        <Button type="button" variant="ghost" size="icon-xs" :disabled="disabled" aria-label="Abrir calendário">
          <CalendarDays />
        </Button>
      </PopoverTrigger>
      <PopoverContent class="w-auto p-0" align="end">
        <Calendar
          :model-value="valor"
          locale="pt-BR"
          :min-value="minimo"
          :max-value="maximo"
          :default-placeholder="valor"
          layout="month-and-year"
          initial-focus
          @update:model-value="(d) => escolher(d as DateValue | undefined)"
        />
      </PopoverContent>
    </Popover>
  </DateFieldRoot>
</template>
