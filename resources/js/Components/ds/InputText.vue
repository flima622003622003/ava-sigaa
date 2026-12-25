<script setup>
import { Input } from '@/Components/ui/input';

defineProps({ size: String, fluid: Boolean, invalid: Boolean });
const model = defineModel({ type: [String, Number] });
</script>

<template>
    <Input v-model="model" :aria-invalid="invalid || undefined" :class="[size === 'small' && 'h-8', !fluid && 'w-auto']" />
</template>
