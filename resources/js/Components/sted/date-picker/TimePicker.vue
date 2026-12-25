<script setup lang="ts">
// STED: campo de hora (hh:mm, 24 horas). Digita-se hora e minuto, ou ajusta-se com as setas.
// v-model: texto 'HH:mm' ('14:30'). Rótulo: aria-labelledby, como no DatePicker.
import { computed } from 'vue'
import { Clock } from '@lucide/vue'
import { Time } from '@internationalized/date'
import { TimeFieldInput, TimeFieldRoot } from 'reka-ui'
import { cn } from '@/lib/utils'

defineOptions({ inheritAttrs: false })

const props = withDefaults(
  defineProps<{
    id?: string
    /** intervalo dos minutos nas setas (ex.: 15) */
    passoMinutos?: number
    disabled?: boolean
    class?: string
  }>(),
  { passoMinutos: 1, disabled: false },
)
const model = defineModel<string | undefined>()

const valor = computed<Time | undefined>({
  get: () => {
    const m = model.value?.match(/^(\d{1,2}):(\d{2})/)
    return m ? new Time(Number(m[1]), Number(m[2])) : undefined
  },
  set: (t) => {
    model.value = t ? `${String(t.hour).padStart(2, '0')}:${String(t.minute).padStart(2, '0')}` : undefined
  },
})
</script>

<template>
  <TimeFieldRoot data-ds="TimePicker"
    :id="id"
    v-slot="{ segments }"
    v-model="valor"
    locale="pt-BR"
    :hour-cycle="24"
    granularity="minute"
    :step="{ minute: passoMinutos }"
    :disabled="disabled"
    v-bind="$attrs"
    :class="cn(
      'flex h-9 w-full min-w-0 items-center gap-2 rounded-md border border-input bg-transparent px-3 text-base shadow-xs transition-[color,box-shadow] md:text-sm',
      'focus-within:border-ring focus-within:ring-[3px] focus-within:ring-ring/50',
      'aria-invalid:border-destructive data-[invalid]:border-destructive',
      'data-[validation=success]:border-success data-[validation=warning]:border-warning-strong',
      'data-[disabled]:cursor-not-allowed data-[disabled]:opacity-50',
      props.class,
    )"
    data-slot="time-picker"
  >
    <div class="flex flex-1 items-center tabular-nums">
      <template v-for="item in segments" :key="item.part">
        <TimeFieldInput v-if="item.part === 'literal'" :part="item.part" class="text-muted-foreground">{{ item.value }}</TimeFieldInput>
        <TimeFieldInput
          v-else
          :part="item.part"
          class="inline-flex min-h-6 min-w-6 items-center justify-center rounded-sm px-0.5 outline-none focus:bg-primary focus:text-primary-foreground data-[placeholder]:text-muted-foreground focus:data-[placeholder]:text-primary-foreground"
        >
          {{ item.value }}
        </TimeFieldInput>
      </template>
    </div>
    <Clock class="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
  </TimeFieldRoot>
</template>
