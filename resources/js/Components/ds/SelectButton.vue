<script setup>
import { computed } from 'vue';
import { ToggleGroup, ToggleGroupItem } from '@/Components/ui/toggle-group';

// Uma opção entre poucas, sempre com uma escolhida. O valor pode ser de qualquer tipo.
const props = defineProps({ options: Array, optionLabel: String, optionValue: String, size: String });
const model = defineModel({ type: null });
const escolhido = computed(() => String(props.options.findIndex((o) => o[props.optionValue] === model.value)));
// Clicar na opção já escolhida não desmarca.
const escolher = (v) => v && (model.value = props.options[Number(v)][props.optionValue]);
</script>

<template>
    <ToggleGroup type="single" variant="outline" :size="size === 'small' ? 'sm' : 'default'" :model-value="escolhido" class="max-w-full flex-wrap" @update:model-value="escolher">
        <ToggleGroupItem v-for="(o, i) in options" :key="i" :value="String(i)" class="flex-none px-3 data-[state=on]:bg-accent data-[state=on]:text-accent-foreground">{{ o[optionLabel] }}</ToggleGroupItem>
    </ToggleGroup>
</template>
