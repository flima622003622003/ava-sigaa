<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import Tag from 'primevue/tag';
import { papelRotulo } from '@/formato';

defineProps({ turmas: Array });

const usuario = computed(() => usePage().props.usuario);
</script>

<template>
    <Head title="Início" />

    <header class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight">Olá, {{ usuario.nome.split(' ')[0] }}</h1>
        <p class="texto-3">Suas turmas neste semestre. Aulas, materiais e atividades continuam sendo cadastrados na Turma Virtual do SIGAA.</p>
    </header>

    <div class="grid gap-4 sm:grid-cols-2">
        <Link v-for="t in turmas" :key="t.id" :href="`/turmas/${t.id}`" class="painel p-5 grid gap-4 no-underline text-inherit hover:border-[var(--ava-marca)] transition-colors">
            <div class="flex items-center justify-between gap-2">
                <span class="codigo text-xs">{{ t.codigo }} · Turma {{ t.turma }}</span>
                <Tag :value="papelRotulo[t.papel]" :severity="t.papel === 'regente' ? 'contrast' : 'info'" />
            </div>
            <h2 class="font-semibold text-base">{{ t.nome }}</h2>
            <dl class="grid grid-cols-3 gap-3">
                <div><dt class="text-xs texto-3">Alunos</dt><dd class="text-xl font-bold numero">{{ t.alunos }}</dd></div>
                <div><dt class="text-xs texto-3">Precisam de atenção</dt><dd class="text-xl font-bold numero" :class="{ 'text-[var(--p-red-600)]': t.precisam_atencao }">{{ t.precisam_atencao }}</dd></div>
                <div><dt class="text-xs texto-3">Dúvidas sem resposta</dt><dd class="text-xl font-bold numero" :class="{ 'text-[var(--p-orange-600)]': t.duvidas }">{{ t.duvidas }}</dd></div>
            </dl>
        </Link>
    </div>
</template>
