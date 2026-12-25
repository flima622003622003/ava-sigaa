<script setup lang="ts">
// STED: prop `required` mostra o asterisco de campo obrigatório (decisão 2026-12-10, Fase 3).
// O * é só visual (aria-hidden): o controle deve ter `required` ou `aria-required="true"`,
// e o formulário avisa uma vez "Campos com * são obrigatórios".
import type { HTMLAttributes } from "vue"
import { cn } from "@/lib/utils"
import { Label } from '@/Components/ui/label'

const props = defineProps<{
  class?: HTMLAttributes["class"]
  required?: boolean
}>()
</script>

<template>
  <Label
    data-slot="field-label"
    :data-required="props.required || undefined"
    :class="cn(
      'group/field-label peer/field-label flex w-fit gap-2 leading-snug group-data-[disabled=true]/field:opacity-50',
      'has-[>[data-slot=field]]:w-full has-[>[data-slot=field]]:flex-col has-[>[data-slot=field]]:rounded-md has-[>[data-slot=field]]:border [&>*]:data-[slot=field]:p-4',
      'has-data-[state=checked]:bg-primary/5 has-data-[state=checked]:border-primary dark:has-data-[state=checked]:bg-primary/10',
      props.class,
    )"
  >
    <slot />
    <span v-if="props.required" data-slot="field-required" class="-ml-1 text-destructive" aria-hidden="true">*</span>
  </Label>
</template>
