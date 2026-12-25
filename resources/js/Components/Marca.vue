<script setup>
import { StedLogo } from '@/Components/sted/brand';

// Logo oficial da STED (DS). LOCAL: o DS ainda não tem a versão para fundo escuro; no tema escuro fica a marca que o AVA já usava.
defineOptions({ inheritAttrs: false });
</script>

<template>
    <StedLogo class="marca-clara" v-bind="$attrs" />
    <img src="/img/marca-sted-escura-grande.png" alt="STED – Superintendência de Tecnologias na Educação, Universidade Federal do Maranhão" class="marca-escura w-auto max-w-full object-contain object-left" v-bind="$attrs" width="334" height="100">
</template>
