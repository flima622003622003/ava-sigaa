<script setup>
import { Textarea } from '@/Components/ui/textarea';

defineProps({ fluid: Boolean, invalid: Boolean, autoResize: Boolean, rows: [String, Number] });
const model = defineModel({ type: String });
</script>

<template>
    <!-- O campo cresce com o texto; "rows" dá a altura inicial. -->
    <Textarea v-model="model" :aria-invalid="invalid || undefined" :style="{ minHeight: `calc(${rows ?? 2} * 1.25rem + 1.125rem)` }" />
</template>
