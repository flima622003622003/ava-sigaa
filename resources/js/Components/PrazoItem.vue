<script setup>
import { Link } from '@inertiajs/vue3';
import Tag from 'primevue/tag';
import { dataExtenso, diaMes, diaSemana, hora, mesCurto, modalidadeRotulo, situacaoTag, tipoIcone } from '@/formato';

defineProps({
    atividade: { type: Object, required: true },
    mostrarTurma: { type: Boolean, default: true },
});
</script>

<template>
    <Link :href="`/disciplinas/${atividade.turma_id}/aulas/${atividade.topico_id}`" class="prazo">
        <span class="data" :class="{ atrasada: atividade.situacao === 'atrasada' }" aria-hidden="true">
            <small>{{ diaSemana(atividade.prazo) }}</small>
            <b class="numero">{{ diaMes(atividade.prazo) }}</b>
            <small class="mes">{{ mesCurto(atividade.prazo) }}</small>
        </span>
        <span class="min-w-0 flex-1 basis-[11rem]">
            <span class="flex items-center gap-2 font-medium">
                <i :class="tipoIcone[atividade.tipo]" class="texto-3 text-xs" aria-hidden="true" />
                <span class="truncate">{{ atividade.titulo }}</span>
            </span>
            <span class="block text-xs texto-3 truncate">
                <!-- A caixa de data é só visual; quem usa leitor de tela ouve a data completa aqui. -->
                <span class="sr-only">{{ dataExtenso(atividade.prazo) }}, </span>
                <template v-if="mostrarTurma">{{ atividade.turma?.codigo }} · </template>
                {{ atividade.tipo === 'encontro' ? hora(atividade.prazo) : `até ${hora(atividade.prazo)}` }}
                <template v-if="atividade.grupo"> · em grupo: {{ atividade.grupo }}</template>
                <template v-if="atividade.avaliacao"> · {{ atividade.avaliacao }}</template>
                <template v-if="atividade.bloqueio"> · {{ atividade.bloqueio }}</template>
            </span>
        </span>
        <span class="flex flex-wrap justify-end gap-1.5 shrink-0 ml-auto">
            <span class="hidden sm:inline"><Tag :value="modalidadeRotulo[atividade.modalidade]" severity="secondary" /></span>
            <Tag v-if="atividade.bloqueio" value="Bloqueada" severity="secondary" icon="pi pi-lock" />
            <Tag v-else :value="situacaoTag[atividade.situacao].rotulo" :severity="situacaoTag[atividade.situacao].severidade" />
        </span>
    </Link>
</template>

<style scoped>
.prazo {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.75rem;
    padding: 0.7rem 0.25rem;
    color: inherit;
    text-decoration: none;
    border-radius: 0.5rem;
}
.prazo:hover {
    background: var(--ava-suave);
}
.data {
    display: grid;
    width: 2.75rem;
    flex: none;
    text-align: center;
    line-height: 1.1;
    border: 1px solid var(--ava-borda);
    border-radius: 0.5rem;
    padding: 0.25rem 0;
}
.data small {
    font-size: 0.7rem;
    text-transform: uppercase;
    color: var(--ava-texto-3);
}
.data b {
    font-size: 1rem;
}
.data .mes {
    font-size: 0.7rem;
    color: var(--ava-texto-3);
}
.data.atrasada {
    border-color: var(--p-red-400);
    color: var(--ava-perigo);
}
</style>
