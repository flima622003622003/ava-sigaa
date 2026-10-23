<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import InputText from 'primevue/inputtext';
import { tipoIcone, tipoRotulo } from '@/formato';

// Resultado da busca do Início: unidades, aulas, materiais e atividades, pelo título cadastrado no SIGAA.
const props = defineProps({ q: String, resultados: Array });

const busca = ref(props.q);
const buscar = () => busca.value.trim().length >= 2 && router.get('/busca', { q: busca.value.trim() });
const rotulo = { unidade: 'Unidade', ...tipoRotulo };
</script>

<template>
    <Head :title="q ? `Busca: ${q}` : 'Busca'" />

    <header class="mb-4 space-y-3">
        <h1 class="text-xl font-semibold">Busca</h1>
        <form role="search" class="relative max-w-xl" @submit.prevent="buscar">
            <label for="busca-pagina" class="sr-only">Buscar aula, material ou atividade</label>
            <i class="pi pi-search absolute left-3 top-1/2 -translate-y-1/2 text-xs texto-3" aria-hidden="true" />
            <InputText id="busca-pagina" v-model="busca" type="search" placeholder="Buscar aula, material ou atividade" fluid class="!pl-8" />
        </form>
        <p v-if="q" class="text-sm texto-3" role="status">{{ resultados.length ? `${resultados.length} ${resultados.length === 1 ? 'resultado' : 'resultados'} para "${q}"` : `Nada encontrado para "${q}". Tente outra palavra do título.` }}</p>
    </header>

    <ul v-if="resultados.length" class="painel divisoria max-w-3xl">
        <li v-for="(r, i) in resultados" :key="i">
            <Link :href="r.url" class="flex items-start gap-3 px-4 py-3 no-underline text-inherit hover:bg-[var(--ava-suave)]">
                <i :class="tipoIcone[r.tipo] ?? 'pi pi-folder'" class="texto-3 mt-1" aria-hidden="true" />
                <span class="min-w-0">
                    <span class="block font-semibold">{{ r.titulo }}</span>
                    <span class="block text-xs texto-3">{{ rotulo[r.tipo] }} · <span class="codigo">{{ r.turma.codigo }}</span><template v-if="r.detalhe && r.tipo !== 'unidade'"> · {{ r.detalhe }}</template></span>
                </span>
            </Link>
        </li>
    </ul>
</template>
