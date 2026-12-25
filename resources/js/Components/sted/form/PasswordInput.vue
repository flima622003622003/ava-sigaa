<script setup lang="ts">
// STED: campo de senha com botão mostrar/ocultar.
// Composição de InputGroup do shadcn-vue. Atributos extras (id, aria-*, data-validation, placeholder,
// autocomplete) vão para o <input>.
import { Eye, EyeOff } from '@lucide/vue'
import { ref } from 'vue'
import { InputGroup, InputGroupAddon, InputGroupButton, InputGroupInput } from '@/Components/ui/input-group'

defineOptions({ inheritAttrs: false })

const model = defineModel<string>({ default: '' })
const visivel = ref(false)
</script>

<template>
  <InputGroup data-ds="PasswordInput">
    <InputGroupInput v-bind="$attrs" v-model="model" :type="visivel ? 'text' : 'password'" />
    <InputGroupAddon align="inline-end">
      <InputGroupButton
        size="icon-xs"
        :aria-label="visivel ? 'Ocultar senha' : 'Mostrar senha'"
        :aria-pressed="visivel"
        @click="visivel = !visivel"
      >
        <EyeOff v-if="visivel" />
        <Eye v-else />
      </InputGroupButton>
    </InputGroupAddon>
  </InputGroup>
</template>
