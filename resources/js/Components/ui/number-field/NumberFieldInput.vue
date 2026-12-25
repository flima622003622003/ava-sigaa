<script setup lang="ts">
// STED: foco e estados de validação iguais aos do Input (marcados com STED: abaixo)
import type { HTMLAttributes } from "vue"
import { cn } from "@/lib/utils"
import { NumberFieldInput } from "reka-ui"

const props = defineProps<{
  class?: HTMLAttributes["class"]
}>()
</script>

<template>
  <NumberFieldInput
    data-slot="input"
    :class="cn(
      'flex h-9 w-full rounded-md border border-input bg-transparent py-1 text-base md:text-sm text-center tabular-nums shadow-xs transition-[color,box-shadow] placeholder:text-muted-foreground outline-none disabled:cursor-not-allowed disabled:opacity-50',
      // STED: mesmo foco e estados de validação do Input
      'focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-3',
      'aria-invalid:ring-destructive/20 aria-invalid:border-destructive',
      'data-[validation=success]:border-success data-[validation=warning]:border-warning-strong',
      props.class,
    )"
  />
</template>
