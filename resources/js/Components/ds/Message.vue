<script setup>
import { computed } from 'vue';
import { Alert, AlertDescription } from '@/Components/ui/alert';
import { FieldMessage } from '@/Components/ui/field';
import Icone from './Icone.vue';

// "simple": mensagem de campo (FieldMessage). Sem ele: aviso em bloco (Alert).
const props = defineProps({ severity: { type: String, default: 'info' }, variant: String, size: String });
const variante = computed(() => ({ error: 'destructive', warn: 'warning', success: 'success', info: 'info' })[props.severity] ?? 'default');
const icone = computed(() => ({ error: 'exclamation-circle', warn: 'exclamation-triangle', success: 'check-circle' })[props.severity] ?? 'info-circle');
</script>

<template>
    <FieldMessage v-if="variant === 'simple'" :variant="severity === 'warn' ? 'warning' : severity"><slot /></FieldMessage>
    <Alert v-else :variant="variante" :role="severity === 'error' ? 'alert' : 'status'">
        <Icone :nome="icone" />
        <AlertDescription :class="variante === 'default' || variante === 'warning' ? 'text-foreground' : ''"><slot /></AlertDescription>
    </Alert>
</template>
