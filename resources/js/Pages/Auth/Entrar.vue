<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import Password from 'primevue/password';
import Message from 'primevue/message';
import Pessoa from '@/Components/Pessoa.vue';

const props = defineProps({
    demo: Boolean,
    perfis: Array,
});

const form = useForm({ login: '', senha: '' });
const entrarComo = (login) => {
    form.login = login;
    form.post('/entrar');
};
const descricao = (p) => (p.perfil === 'discente' ? `Discente · ${p.curso}` : p.login === 'davi.viana' ? 'Professor regente de COMP-301' : 'Mediadora pedagógica');
</script>

<template>
    <Head title="Entrar" />
    <main class="min-h-dvh grid place-items-center px-4 py-10">
        <div class="w-full max-w-md space-y-6">
            <div class="flex items-center gap-3">
                <span class="grid size-11 place-items-center rounded-full bg-[var(--ava-marca)] text-[0.65rem] font-bold text-white" aria-hidden="true">UFMA</span>
                <div class="leading-tight">
                    <h1 class="text-xl font-semibold">Ambiente Virtual da UFMA</h1>
                    <p class="texto-3">Use o mesmo usuário e senha do SIGAA</p>
                </div>
            </div>

            <form class="painel p-6 space-y-4" @submit.prevent="form.post('/entrar')">
                <div class="space-y-1.5">
                    <label for="login" class="font-medium">Usuário</label>
                    <InputText id="login" v-model="form.login" autocomplete="username" fluid :invalid="!!form.errors.login" />
                </div>
                <div class="space-y-1.5">
                    <label for="senha" class="font-medium">Senha</label>
                    <Password input-id="senha" v-model="form.senha" :feedback="false" toggle-mask autocomplete="current-password" fluid />
                </div>
                <Message v-if="form.errors.login" severity="error" size="small" variant="simple">{{ form.errors.login }}</Message>
                <Button type="submit" label="Entrar" fluid :loading="form.processing" />
            </form>

            <section v-if="demo" class="space-y-3" aria-labelledby="demo-titulo">
                <div>
                    <h2 id="demo-titulo" class="font-semibold">Ambiente de demonstração</h2>
                    <p class="texto-2">O login institucional ainda não está ligado. Escolha um perfil para ver o AVA com dados de exemplo.</p>
                </div>
                <div class="painel divisoria overflow-hidden">
                    <button v-for="p in perfis" :key="p.login" type="button" class="perfil" :disabled="form.processing" @click="entrarComo(p.login)">
                        <Pessoa :nome="p.nome" :papel="p.perfil === 'discente' ? 'discente' : p.login === 'marina.costa' ? 'mediador' : 'regente'" />
                        <span class="text-xs texto-3 text-right">{{ descricao(p) }}</span>
                    </button>
                </div>
            </section>
        </div>
    </main>
</template>

<style scoped>
.perfil {
    display: flex;
    width: 100%;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding: 0.85rem 1rem;
    background: none;
    border: 0;
    font: inherit;
    color: inherit;
    text-align: left;
    cursor: pointer;
}
.perfil:hover {
    background: var(--ava-suave);
}
</style>
