<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import Icone from '@/Components/ds/Icone.vue';
import Button from '@/Components/ds/Button.vue';
import InputText from '@/Components/ds/InputText.vue';
import { PasswordInput } from '@/Components/sted/form';
import Message from '@/Components/ds/Message.vue';
import Marca from '@/Components/Marca.vue';
import Pessoa from '@/Components/Pessoa.vue';

const props = defineProps({
    demo: Boolean,
    grupos: Array,
});


const form = useForm({ login: '', senha: '' });

const entrarComo = (login) => {
    form.login = login;
    form.post('/entrar');
};
</script>

<template>
    <Head title="Entrar" />
    <main class="min-h-dvh grid place-items-center px-4 py-10">
        <div class="w-full max-w-md space-y-6">
            <div class="space-y-5">
                <Marca class="h-20" />
                <div class="leading-tight">
                    <h1 class="text-2xl font-semibold tracking-tight">Ambiente Virtual da UFMA</h1>
                    <p class="text-muted-foreground">Use o mesmo usuário e senha do SIGAA</p>
                </div>
            </div>

            <form class="painel p-6 space-y-4" @submit.prevent="form.post('/entrar')">
                <div class="space-y-1.5">
                    <label for="login" class="font-medium">Usuário</label>
                    <InputText id="login" v-model="form.login" autocomplete="username" fluid :invalid="!!form.errors.login" />
                </div>
                <div class="space-y-1.5">
                    <label for="senha" class="font-medium">Senha</label>
                    <PasswordInput id="senha" v-model="form.senha" autocomplete="current-password" />
                </div>
                <Message v-if="form.errors.login" severity="error" size="small" variant="simple">{{ form.errors.login }}</Message>
                <Button type="submit" label="Entrar" fluid :loading="form.processing" />
            </form>

            <section v-if="demo" class="space-y-3" aria-labelledby="demo-titulo">
                <div>
                    <h2 id="demo-titulo" class="font-semibold">Ambiente de demonstração</h2>
                    <p class="text-muted-foreground">O login institucional ainda não está ligado. Escolha um perfil para ver o AVA com dados de exemplo.</p>
                </div>
                <div v-for="g in grupos" :key="g.titulo" class="space-y-1.5">
                    <h3 class="text-xs font-semibold text-muted-foreground">{{ g.titulo }}</h3>
                    <div class="painel divisoria overflow-hidden">
                        <button v-for="p in g.perfis" :key="p.login" type="button" class="perfil" :disabled="form.processing" @click="entrarComo(p.login)">
                            <Pessoa :nome="p.nome" :papel="p.papel" :rotulo="p.descricao" />
                            <Icone nome="arrow-right" class="size-3.5 text-muted-foreground" />
                        </button>
                    </div>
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
    background: var(--muted);
}
</style>
