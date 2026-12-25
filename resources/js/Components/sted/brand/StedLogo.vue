<script setup lang="ts">
// STED: logo horizontal oficial da STED/UFMA (Marca UFMA 2024, variação 05 colorida; _1 monocromática).
// Arquivos recortados e reduzidos a partir do Drive da marca. Ajuste a altura pela classe (ex.: h-9).
// Não recolorir, distorcer nem aplicar sobre fundo escuro (para fundo escuro falta a versão negativa).
// Os PNGs ficam em public/brand/ (o registry não transporta binários: o script sted-assets os copia).
import { cn } from '@/lib/utils'

// LOCAL: no Laravel os arquivos de public/ ficam na raiz do site, não na base do build (/build/).
const base = '/'
const colorida = `${base}brand/sted-horizontal.png`
const mono = `${base}brand/sted-horizontal-mono.png`

const props = withDefaults(defineProps<{
  variant?: 'color' | 'mono'
  class?: string
}>(), { variant: 'color' })
</script>

<template>
  <img data-ds="StedLogo"
    :src="props.variant === 'mono' ? mono : colorida"
    alt="STED – Superintendência de Tecnologias na Educação, Universidade Federal do Maranhão"
    width="547"
    height="160"
    decoding="async"
    :class="cn('h-10 w-auto max-w-full object-contain object-left select-none', props.class)"
  />
</template>
