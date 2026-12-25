<script setup lang="ts">
// STED: mensagem de validação embaixo do campo, com 4 variantes. Estende o padrão do FieldError do
// shadcn-vue (text-sm, sem fundo), que só cobre erro.
// - error: role="alert" (anuncia na hora); as demais: role="status" (anuncia sem interromper)
// - sempre ícone + texto: o estado nunca é indicado só pela cor
// - warning: texto na cor normal; o amarelo não tem contraste como texto (DESIGN.md §1.4)
import type { HTMLAttributes } from "vue"
import { CircleExclamationPoint, CircleCheck, Info, TriangleExclamationPoint } from "@lucide/vue"
import { computed } from "vue"
import { cn } from "@/lib/utils"

type Variant = "error" | "success" | "warning" | "info"

const props = withDefaults(defineProps<{
  variant?: Variant
  class?: HTMLAttributes["class"]
}>(), {
  variant: "error",
})

const config = {
  error: { icon: CircleExclamationPoint, text: "text-destructive", iconColor: "" },
  success: { icon: CircleCheck, text: "text-success", iconColor: "" },
  warning: { icon: TriangleExclamationPoint, text: "text-foreground", iconColor: "text-warning-strong" },
  info: { icon: Info, text: "text-info", iconColor: "" },
} satisfies Record<Variant, { icon: unknown, text: string, iconColor: string }>

const current = computed(() => config[props.variant])
</script>

<template>
  <p
    data-slot="field-message"
    :data-variant="variant"
    :role="variant === 'error' ? 'alert' : 'status'"
    :class="cn('flex items-start gap-1.5 text-sm font-normal', current.text, props.class)"
  >
    <component :is="current.icon" class="mt-0.5 size-4 shrink-0" :class="current.iconColor" aria-hidden="true" />
    <span><slot /></span>
  </p>
</template>
