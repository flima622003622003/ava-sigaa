<script setup>
import { Avatar, AvatarFallback } from '@/Components/ui/avatar';

// Iniciais da pessoa. "cor" traz o par fundo + texto (formato.js, papelCor).
defineProps({ label: String, cor: { type: String, default: 'bg-primary text-primary-foreground' } });
</script>

<template>
    <Avatar><AvatarFallback class="font-medium" :class="cor">{{ label }}</AvatarFallback></Avatar>
</template>
