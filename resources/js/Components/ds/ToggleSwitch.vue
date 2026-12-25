<script setup>
import { Switch } from '@/Components/ui/switch';

defineProps({ inputId: String });
const model = defineModel({ type: Boolean });
</script>

<template>
    <Switch :id="inputId" v-model="model" />
</template>
