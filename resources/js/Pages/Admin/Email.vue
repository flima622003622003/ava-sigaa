<script setup>
import { ref } from 'vue';
import Icone from '@/Components/ds/Icone.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import Button from '@/Components/ds/Button.vue';
import Checkbox from '@/Components/ds/Checkbox.vue';
import InputNumber from '@/Components/ds/InputNumber.vue';
import InputText from '@/Components/ds/InputText.vue';
import Message from '@/Components/ds/Message.vue';
import { PasswordInput } from '@/Components/sted/form';
import SelectButton from '@/Components/ds/SelectButton.vue';
import ToggleSwitch from '@/Components/ds/ToggleSwitch.vue';
import { data, hora } from '@/formato';

// E-mail de saída (como Servidor › E-mail de saída no Moodle): por onde saem os avisos do AVA.
const props = defineProps({
    config: Object, // salva no painel (sem a senha)
    env: Object, // sem configuração no painel: o que está no .env
    teste: Object, // { passou, detalhe, em }
    avisos_por_email: Boolean,
});

const base = props.config ?? props.env ?? {};
const form = useForm({
    host: base.host ?? '',
    porta: base.porta ?? 587,
    seguranca: base.seguranca ?? (base.porta === 465 ? 'ssl' : 'starttls'),
    usuario: base.usuario ?? '',
    senha: '',
    apagar_senha: false,
    remetente_email: base.remetente_email ?? '',
    remetente_nome: base.remetente_nome ?? 'AVA UFMA',
    responder_para: base.responder_para ?? '',
    timeout: base.timeout ?? 10,
});
const segurancas = [
    { valor: 'starttls', rotulo: 'STARTTLS (587)' },
    { valor: 'ssl', rotulo: 'SSL/TLS (465)' },
    { valor: 'nenhuma', rotulo: 'Nenhuma' },
];
// A porta acompanha a segurança enquanto não foi mudada à mão.
const portaPadrao = { starttls: 587, ssl: 465, nenhuma: 25 };
const trocarSeguranca = (v) => {
    if (Object.values(portaPadrao).includes(form.porta)) form.porta = portaPadrao[v];
    form.seguranca = v;
};
// Salvo: a senha digitada sai do campo e o que está na tela vira o novo ponto de partida (libera o teste).
const salvar = () => form.put('/admin/email', {
    preserveScroll: true,
    onSuccess: () => {
        form.senha = '';
        form.apagar_senha = false;
        form.defaults();
    },
});

const teste = useForm({ para: '' });
const testar = () => teste.post('/admin/email/testar', { preserveScroll: true });

const ativo = ref(!!props.config?.ativo);
const erroAtivar = ref(null);
const ativar = (v) => router.post('/admin/email/ativar', { ativo: v }, {
    preserveScroll: true,
    onError: (e) => { erroAtivar.value = e.ativo; ativo.value = !v; },
    onSuccess: () => (erroAtivar.value = null),
});
</script>

<template>
    <Head title="E-mail de saída" />

    <nav class="text-xs text-muted-foreground mb-3" aria-label="Caminho"><Link href="/admin" class="text-muted-foreground">Administração</Link> / <span class="text-muted-foreground">E-mail de saída</span></nav>

    <header class="mb-6 space-y-1 max-w-prose">
        <h1 class="text-2xl font-semibold tracking-tight">E-mail de saída</h1>
        <p class="text-muted-foreground">Por onde saem os e-mails do AVA: dúvida respondida, nova dúvida, nota lançada, prazo e mensagens da mediação. O sininho funciona sem e-mail.</p>
        <p v-if="!avisos_por_email" class="text-xs text-foreground">Os avisos por e-mail estão desligados no servidor (AVA_AVISOS_EMAIL=false): só o teste sai.</p>
        <p v-if="config" class="text-xs text-muted-foreground">Alterado por {{ config.atualizado_por }} em {{ data(config.updated_at) }}, {{ hora(config.updated_at) }}</p>
        <p v-else class="text-xs text-muted-foreground">Ainda sem configuração no painel: hoje vale o .env do servidor (envio: {{ env.mailer }}). Ao salvar e ligar, passa a valer o que está aqui.</p>
    </header>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem] items-start">
        <form class="space-y-6 min-w-0" @submit.prevent="salvar">
            <section class="painel p-5 space-y-4" aria-labelledby="servidor">
                <h2 id="servidor" class="font-semibold">Servidor SMTP</h2>
                <div class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_9rem]">
                    <div class="space-y-1">
                        <label for="host" class="font-medium">Servidor</label>
                        <InputText id="host" v-model="form.host" placeholder="smtp.ufma.br" fluid spellcheck="false" :invalid="!!form.errors.host" />
                        <Message v-if="form.errors.host" severity="error" size="small" variant="simple">{{ form.errors.host }}</Message>
                    </div>
                    <div class="space-y-1">
                        <label for="porta" class="font-medium">Porta</label>
                        <InputNumber input-id="porta" v-model="form.porta" :min="1" :max="65535" :use-grouping="false" fluid />
                    </div>
                </div>
                <div class="space-y-1">
                    <span id="seguranca-rotulo" class="font-medium block">Segurança</span>
                    <SelectButton :model-value="form.seguranca" :options="segurancas" option-label="rotulo" option-value="valor" aria-labelledby="seguranca-rotulo" @update:model-value="trocarSeguranca" />
                    <Message v-if="form.seguranca === 'nenhuma'" severity="warn" size="small">Sem segurança, usuário, senha e mensagens trafegam abertos. Use só numa rede interna, sem autenticação.</Message>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1">
                        <label for="usuario" class="font-medium">Usuário <span class="font-normal text-muted-foreground">(se o servidor pedir)</span></label>
                        <InputText id="usuario" v-model="form.usuario" fluid spellcheck="false" autocomplete="off" />
                    </div>
                    <div class="space-y-1">
                        <label for="senha" class="font-medium">Senha</label>
                        <PasswordInput v-model="form.senha" id="senha" autocomplete="new-password" :disabled="form.apagar_senha" aria-describedby="senha-ajuda" />
                        <p id="senha-ajuda" class="text-xs text-muted-foreground">{{ config?.tem_senha ? 'Há uma senha guardada (criptografada). Deixe em branco para manter.' : 'Nenhuma senha guardada.' }}</p>
                        <label v-if="config?.tem_senha" class="flex items-center gap-2 text-sm"><Checkbox v-model="form.apagar_senha" binary input-id="apagar-senha" /> Apagar a senha guardada</label>
                    </div>
                </div>
                <div class="space-y-1 max-w-[12rem]">
                    <label for="timeout" class="font-medium">Tempo limite</label>
                    <InputNumber input-id="timeout" v-model="form.timeout" :min="1" :max="60" suffix=" s" fluid />
                </div>
            </section>

            <section class="painel p-5 space-y-4" aria-labelledby="remetente">
                <div>
                    <h2 id="remetente" class="font-semibold">Remetente</h2>
                    <p class="text-xs text-muted-foreground">Use um endereço do domínio da UFMA autorizado no servidor; outro endereço costuma cair no spam ou ser recusado.</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1">
                        <label for="de-email" class="font-medium">Endereço</label>
                        <InputText id="de-email" v-model="form.remetente_email" type="email" placeholder="nao-responda@ufma.br" fluid spellcheck="false" :invalid="!!form.errors.remetente_email" />
                        <Message v-if="form.errors.remetente_email" severity="error" size="small" variant="simple">{{ form.errors.remetente_email }}</Message>
                    </div>
                    <div class="space-y-1">
                        <label for="de-nome" class="font-medium">Nome</label>
                        <InputText id="de-nome" v-model="form.remetente_nome" fluid :invalid="!!form.errors.remetente_nome" />
                    </div>
                    <div class="space-y-1 sm:col-span-2">
                        <label for="responder" class="font-medium">Responder para <span class="font-normal text-muted-foreground">(opcional)</span></label>
                        <InputText id="responder" v-model="form.responder_para" type="email" placeholder="ava@sted.ufma.br" fluid spellcheck="false" :invalid="!!form.errors.responder_para" aria-describedby="responder-ajuda" />
                        <p id="responder-ajuda" class="text-xs text-muted-foreground">Para onde vai a resposta de quem responder ao e-mail. Em branco, ela volta ao remetente.</p>
                        <Message v-if="form.errors.responder_para" severity="error" size="small" variant="simple">{{ form.errors.responder_para }}</Message>
                    </div>
                </div>
            </section>

            <div class="flex flex-wrap items-center gap-3">
                <Button type="submit" label="Salvar configuração" :loading="form.processing" :disabled="config && !form.isDirty" />
                <span v-if="config?.ativo && form.isDirty" class="text-xs text-muted-foreground">Ao salvar uma mudança no servidor, o envio por aqui desliga até um novo teste.</span>
            </div>
        </form>

        <aside class="space-y-6">
            <section class="painel p-5 space-y-3" aria-labelledby="teste-titulo">
                <h2 id="teste-titulo" class="font-semibold">Enviar um teste</h2>
                <form class="space-y-2" @submit.prevent="testar">
                    <label for="para" class="text-sm font-medium">Para</label>
                    <InputText id="para" v-model="teste.para" type="email" placeholder="seu.email@ufma.br" size="small" fluid :invalid="!!teste.errors.para" />
                    <Message v-if="teste.errors.para" severity="error" size="small" variant="simple">{{ teste.errors.para }}</Message>
                    <Button type="submit" label="Enviar e-mail de teste" icon="send" size="small" outlined fluid :loading="teste.processing" :disabled="!config || form.isDirty" />
                    <p v-if="form.isDirty" class="text-xs text-muted-foreground">Salve antes de testar.</p>
                </form>
                <div v-if="props.teste" role="status" class="space-y-1">
                    <p class="text-sm font-medium" :class="props.teste.passou ? 'text-success' : 'text-destructive'">
                        <Icone :nome="props.teste.passou ? 'check-circle' : 'times-circle'" /> {{ props.teste.passou ? 'Enviado' : 'Não enviado' }} · {{ hora(props.teste.em) }}
                    </p>
                    <p class="text-xs text-muted-foreground break-words">{{ props.teste.detalhe }}</p>
                </div>
            </section>

            <section class="painel p-5 space-y-3" aria-labelledby="ligar-titulo">
                <h2 id="ligar-titulo" class="font-semibold">Usar este servidor</h2>
                <label class="flex items-center gap-3">
                    <ToggleSwitch v-model="ativo" input-id="ativo" class="shrink-0" :disabled="!ativo && !(config?.teste_valido && !form.isDirty)" @update:model-value="ativar" />
                    <span class="font-medium">{{ ativo ? 'Ligado' : 'Desligado' }}</span>
                </label>
                <Message v-if="erroAtivar" severity="error" size="small" variant="simple">{{ erroAtivar }}</Message>
                <p v-if="!ativo" class="text-xs text-muted-foreground">Liga depois de um e-mail de teste que saiu com a configuração salva.</p>
                <p class="text-xs text-muted-foreground">Os e-mails saem por uma fila, com 3 tentativas; quem recebe também vê o aviso no sininho.</p>
            </section>
        </aside>
    </div>
</template>
