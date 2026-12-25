<script setup>
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/Components/ui/dialog';

defineOptions({ inheritAttrs: false });
defineProps({ header: String });
const visible = defineModel('visible', { type: Boolean });
// O foco abre no elemento marcado com autofocus (ex.: "Voltar" nas confirmações); sem ele, no primeiro campo.
const focar = (e) => {
    const alvo = e.target?.querySelector?.('[autofocus]');
    if (!alvo) return;
    e.preventDefault();
    alvo.focus();
};
</script>

<template>
    <Dialog v-model:open="visible">
        <DialogContent class="max-h-[calc(100dvh-2rem)] overflow-y-auto sm:max-w-none" v-bind="$attrs" @open-auto-focus="focar">
            <DialogHeader>
                <DialogTitle class="pr-6">{{ header }}</DialogTitle>
                <DialogDescription class="sr-only">{{ header }}</DialogDescription>
            </DialogHeader>
            <slot />
        </DialogContent>
    </Dialog>
</template>
