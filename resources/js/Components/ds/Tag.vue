<script setup>
import { computed } from 'vue';
import { Badge } from '@/Components/ui/badge';
import Icone from './Icone.vue';

const props = defineProps({ value: [String, Number], severity: String, icon: String });
const variante = computed(() => ({ success: 'success', warn: 'warning', danger: 'destructive', info: 'info', secondary: 'outline' })[props.severity] ?? 'default');
</script>

<template>
    <Badge :variant="variante"><Icone v-if="icon" :nome="icon" class="size-3" /><slot>{{ value }}</slot></Badge>
</template>
