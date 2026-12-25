<script setup>
import { Tooltip, TooltipContent, TooltipTrigger } from '@/Components/ui/tooltip';

// Dica do DS em volta de um único elemento. Sem texto, só o elemento.
defineOptions({ inheritAttrs: false });
defineProps({ texto: String, lado: { type: String, default: 'top' } });
</script>

<template>
    <Tooltip v-if="texto">
        <TooltipTrigger as-child v-bind="$attrs"><slot /></TooltipTrigger>
        <TooltipContent :side="lado" class="max-w-xs">{{ texto }}</TooltipContent>
    </Tooltip>
    <slot v-else />
</template>
