<script setup lang="ts">
// STED: período (data inicial e final num campo só). Digita-se as duas datas ou escolhe-se no calendário de
// dois meses (primeiro clique = início, segundo = fim).
// v-model: { inicio, fim } em ISO ('AAAA-MM-DD'). Rótulo: aria-labelledby, como no DatePicker.
import { computed, ref } from 'vue'
import { CalendarDays, X } from '@lucide/vue'
import { parseDate, type DateValue } from '@internationalized/date'
import { DateRangeFieldInput, DateRangeFieldRoot, type DateRange } from 'reka-ui'
import { Button } from '@/Components/ui/button'
import { Popover, PopoverContent, PopoverTrigger } from '@/Components/ui/popover'
import { RangeCalendar } from '@/Components/ui/range-calendar'
import { cn } from '@/lib/utils'
import type { Periodo } from './types'

defineOptions({ inheritAttrs: false })

const props = withDefaults(
  defineProps<{
    id?: string
    min?: string
    max?: string
    disabled?: boolean
    class?: string
  }>(),
  { disabled: false },
)
const model = defineModel<Periodo>({ default: () => ({}) })

const ler = (s?: string) => {
  if (!s) return undefined
  try {
    return parseDate(s)
  } catch {
    return undefined
  }
}
const valor = computed<DateRange>({
  get: () => ({ start: ler(model.value?.inicio), end: ler(model.value?.fim) }),
  set: (r) => {
    model.value = { inicio: r?.start?.toString(), fim: r?.end?.toString() }
  },
})
const minimo = computed(() => ler(props.min))
const maximo = computed(() => ler(props.max))
const aberto = ref(false)
const temValor = computed(() => Boolean(model.value?.inicio || model.value?.fim))

function escolher(r: DateRange) {
  valor.value = r
  if (r.start && r.end) aberto.value = false
}
</script>

<template>
  <DateRangeFieldRoot data-ds="DateRangePicker"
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
      'aria-invalid:border-destructive data-[invalid]:border-destructive',
      'data-[disabled]:cursor-not-allowed data-[disabled]:opacity-50',
      props.class,
    )"
    data-slot="date-range-picker"
  >
    <div class="flex flex-1 flex-wrap items-center gap-x-2 tabular-nums">
      <span v-for="tipo in (['start', 'end'] as const)" :key="tipo" class="flex items-center">
        <template v-for="item in segments[tipo]" :key="item.part">
          <DateRangeFieldInput v-if="item.part === 'literal'" :part="item.part" :type="tipo" class="text-muted-foreground">
            {{ item.value }}
          </DateRangeFieldInput>
          <DateRangeFieldInput
            v-else
            :part="item.part"
            :type="tipo"
            class="inline-flex min-h-6 min-w-6 items-center justify-center rounded-sm px-0.5 outline-none focus:bg-primary focus:text-primary-foreground data-[placeholder]:text-muted-foreground focus:data-[placeholder]:text-primary-foreground"
          >
            {{ item.value }}
          </DateRangeFieldInput>
        </template>
        <span v-if="tipo === 'start'" class="ml-2 text-muted-foreground" aria-hidden="true">até</span>
      </span>
    </div>
    <Button v-if="temValor && !disabled" type="button" variant="ghost" size="icon-xs" aria-label="Limpar período" @click="valor = { start: undefined, end: undefined }">
      <X />
    </Button>
    <Popover v-model:open="aberto">
      <PopoverTrigger as-child>
        <Button type="button" variant="ghost" size="icon-xs" :disabled="disabled" aria-label="Abrir calendário">
          <CalendarDays />
        </Button>
      </PopoverTrigger>
      <PopoverContent class="w-auto p-0" align="end">
        <RangeCalendar
          :model-value="valor"
          locale="pt-BR"
          :number-of-months="2"
          :min-value="minimo"
          :max-value="maximo"
          :default-placeholder="valor.start as DateValue | undefined"
          initial-focus
          @update:model-value="(r) => escolher(r as DateRange)"
        />
      </PopoverContent>
    </Popover>
  </DateRangeFieldRoot>
</template>
