<script setup lang="ts">
// STED: configuração comum a todo sistema. Envolva o App.vue com ele, uma vez:
//   <StedConfig> <RouterView /> </StedConfig>
// - idioma pt-BR (datas, números, calendário)
// - textos para leitor de tela em português (sem ele, alguns botões são anunciados em inglês)
// - dica (Tooltip) com o mesmo tempo de espera em todo o sistema
import { ConfigProvider } from 'reka-ui'
import { TooltipProvider } from '@/Components/ui/tooltip'
import { traducoesPtBR } from './traducoes'
</script>

<template>
  <ConfigProvider locale="pt-BR" :translations="traducoesPtBR">
    <TooltipProvider :delay-duration="300">
      <slot />
    </TooltipProvider>
  </ConfigProvider>
</template>
