<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Checkbox from 'primevue/checkbox';
import InputNumber from 'primevue/inputnumber';
import InputText from 'primevue/inputtext';
import Message from 'primevue/message';
import Password from 'primevue/password';
import SelectButton from 'primevue/selectbutton';
import Textarea from 'primevue/textarea';
import ToggleSwitch from 'primevue/toggleswitch';
import { data, hora } from '@/formato';
import { vSemPopup } from '@/diretivas';

// Login pelo LDAP da UFMA (como Autenticação › LDAP no Moodle): servidor, conta de serviço, busca, teste e ligar.
const props = defineProps({
    config: Object, // salva no painel (sem a senha)
    env: Object, // sem configuração no painel: o que vem do .env, para partir dele
    teste: Object, // { passos, passou, em } do último teste
    admins: Array,
});

const base = props.config ?? props.env ?? {};
const form = useForm({
    url: base.url ?? '',
    starttls: !!base.starttls,
    timeout: base.timeout ?? 5,
    modo: base.modo ?? 'busca',
    user_dn: base.user_dn ?? '',
    bind_dn: base.bind_dn ?? '',
    bind_password: '',
    apagar_senha: false,
    contextos: base.contextos ?? '',
    subcontextos: base.subcontextos ?? true,
    atributo_usuario: base.atributo_usuario ?? 'uid',
    filtro_objeto: base.filtro_objeto ?? '(objectClass=person)',
});
const modos = [
    { valor: 'busca', rotulo: 'Buscar o usuário (conta de serviço)' },
    { valor: 'direto', rotulo: 'DN montado pelo login' },
];
const inseguro = computed(() => !form.starttls && form.url && !form.url.trim().split(/\s+/).every((u) => u.toLowerCase().startsWith('ldaps://')));
// Salvo: a senha digitada sai do campo e o que está na tela vira o novo ponto de partida (libera o teste).
const salvar = () => form.put('/admin/ldap', {
    preserveScroll: true,
    onSuccess: () => {
        form.bind_password = '';
        form.apagar_senha = false;
        form.defaults();
    },
});

const loginTeste = ref('');
const testando = ref(false);
const testar = () => router.post('/admin/ldap/testar', { login_teste: loginTeste.value || null }, {
    preserveScroll: true,
    onStart: () => (testando.value = true),
    onFinish: () => (testando.value = false),
});

const ativo = ref(!!props.config?.ativo);
const erroAtivar = ref(null);
const ativar = (v) => router.post('/admin/ldap/ativar', { ativo: v }, {
    preserveScroll: true,
    onError: (e) => { erroAtivar.value = e.ativo; ativo.value = !v; },
    onSuccess: () => (erroAtivar.value = null),
});
const podeLigar = computed(() => props.config && props.config.teste_valido && props.config.seguro && !form.isDirty);
</script>

<template>
    <Head title="Login LDAP" />

    <nav class="text-xs texto-3 mb-3" aria-label="Caminho"><Link href="/admin" class="texto-3">Administração</Link> / <span class="texto-2">Login LDAP</span></nav>

    <header class="mb-6 space-y-1 max-w-prose">
        <h1 class="text-2xl font-semibold tracking-tight">Login LDAP</h1>
        <p class="texto-2">Alunos e equipe entram com o mesmo usuário e senha do SIGAA, conferidos no LDAP da UFMA. Os dados de acesso vêm da TI.</p>
        <p v-if="config" class="text-xs texto-3">Alterado por {{ config.atualizado_por }} em {{ data(config.updated_at) }}, {{ hora(config.updated_at) }}</p>
        <p v-else class="text-xs texto-3">Ainda sem configuração no painel: os campos vêm do .env do servidor. Ao salvar, passa a valer o que está aqui.</p>
    </header>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem] items-start">
        <form class="space-y-6 min-w-0" @submit.prevent="salvar">
            <section class="painel p-5 space-y-4" aria-labelledby="servidor">
                <h2 id="servidor" class="font-semibold">Servidor</h2>
                <div class="space-y-1">
                    <label for="url" class="font-medium">Endereço</label>
                    <InputText id="url" v-model="form.url" placeholder="ldaps://ldap.ufma.br:636" fluid spellcheck="false" :invalid="!!form.errors.url" aria-describedby="url-ajuda" />
                    <p id="url-ajuda" class="text-xs texto-3">Mais de um servidor (reserva): separe por espaço. O primeiro que responder é usado.</p>
                    <Message v-if="form.errors.url" severity="error" size="small" variant="simple">{{ form.errors.url }}</Message>
                </div>
                <label class="flex items-center gap-3">
                    <ToggleSwitch v-model="form.starttls" input-id="starttls" class="shrink-0" />
                    <span><span class="font-medium">Usar STARTTLS</span><span class="block text-xs texto-3">Para ldap:// na porta 389. Com ldaps:// não é preciso.</span></span>
                </label>
                <Message v-if="inseguro" severity="warn" size="small">Sem ldaps:// nem STARTTLS a senha das pessoas trafega aberta. Dá para salvar e testar, mas não para ligar o login.</Message>
                <div class="space-y-1 max-w-[12rem]">
                    <label for="timeout" class="font-medium">Tempo limite</label>
                    <InputNumber input-id="timeout" v-model="form.timeout" :min="1" :max="30" suffix=" s" fluid />
                </div>
            </section>

            <section class="painel p-5 space-y-4" aria-labelledby="usuarios">
                <div>
                    <h2 id="usuarios" class="font-semibold">Como achar o usuário</h2>
                    <p class="text-xs texto-3">O mais comum é buscar o usuário com uma conta de serviço só de leitura.</p>
                </div>
                <SelectButton v-model="form.modo" :options="modos" option-label="rotulo" option-value="valor" :allow-empty="false" aria-label="Como achar o usuário" />

                <template v-if="form.modo === 'busca'">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="space-y-1 sm:col-span-2">
                            <label for="bind-dn" class="font-medium">DN da conta de serviço</label>
                            <InputText id="bind-dn" v-model="form.bind_dn" placeholder="cn=ava-leitura,ou=servicos,dc=ufma,dc=br" fluid spellcheck="false" :invalid="!!form.errors.bind_dn" />
                            <Message v-if="form.errors.bind_dn" severity="error" size="small" variant="simple">{{ form.errors.bind_dn }}</Message>
                        </div>
                        <div class="space-y-1 sm:col-span-2">
                            <label for="bind-senha" class="font-medium">Senha da conta de serviço</label>
                            <Password v-sem-popup v-model="form.bind_password" input-id="bind-senha" :feedback="false" toggle-mask autocomplete="new-password" fluid :disabled="form.apagar_senha" aria-describedby="senha-ajuda" />
                            <p id="senha-ajuda" class="text-xs texto-3">{{ (config ?? env)?.tem_senha ? 'Há uma senha guardada (criptografada). Deixe em branco para manter.' : 'Nenhuma senha guardada.' }}</p>
                            <label v-if="config?.tem_senha" class="flex items-center gap-2 text-sm"><Checkbox v-model="form.apagar_senha" binary input-id="apagar-senha" /> Apagar a senha guardada</label>
                        </div>
                        <div class="space-y-1 sm:col-span-2">
                            <label for="contextos" class="font-medium">Contextos (DN base)</label>
                            <Textarea id="contextos" v-model="form.contextos" rows="2" auto-resize fluid spellcheck="false" placeholder="ou=discentes,dc=ufma,dc=br; ou=servidores,dc=ufma,dc=br" :invalid="!!form.errors.contextos" aria-describedby="contextos-ajuda" />
                            <p id="contextos-ajuda" class="text-xs texto-3">Um ou mais, separados por ponto e vírgula. Quem aparecer em dois contextos não entra (login ambíguo).</p>
                            <Message v-if="form.errors.contextos" severity="error" size="small" variant="simple">{{ form.errors.contextos }}</Message>
                        </div>
                        <label class="flex items-center gap-3 sm:col-span-2">
                            <ToggleSwitch v-model="form.subcontextos" input-id="subcontextos" class="shrink-0" />
                            <span><span class="font-medium">Procurar nos subcontextos</span><span class="block text-xs texto-3">Desligado, procura só no nível de cada contexto.</span></span>
                        </label>
                        <div class="space-y-1">
                            <label for="atributo" class="font-medium">Atributo do usuário</label>
                            <InputText id="atributo" v-model="form.atributo_usuario" placeholder="uid" fluid spellcheck="false" :invalid="!!form.errors.atributo_usuario" aria-describedby="atributo-ajuda" />
                            <p id="atributo-ajuda" class="text-xs texto-3">uid no OpenLDAP; sAMAccountName no Active Directory.</p>
                            <Message v-if="form.errors.atributo_usuario" severity="error" size="small" variant="simple">{{ form.errors.atributo_usuario }}</Message>
                        </div>
                        <div class="space-y-1">
                            <label for="filtro" class="font-medium">Filtro de classe <span class="font-normal texto-3">(opcional)</span></label>
                            <InputText id="filtro" v-model="form.filtro_objeto" placeholder="(objectClass=person)" fluid spellcheck="false" :invalid="!!form.errors.filtro_objeto" />
                            <Message v-if="form.errors.filtro_objeto" severity="error" size="small" variant="simple">{{ form.errors.filtro_objeto }}</Message>
                        </div>
                    </div>
                </template>
                <div v-else class="space-y-1">
                    <label for="user-dn" class="font-medium">Modelo do DN</label>
                    <InputText id="user-dn" v-model="form.user_dn" placeholder="uid={login},ou=people,dc=ufma,dc=br" fluid spellcheck="false" :invalid="!!form.errors.user_dn" aria-describedby="user-dn-ajuda" />
                    <p id="user-dn-ajuda" class="text-xs texto-3">{login} é trocado pelo usuário digitado. Sem conta de serviço, o teste só prova a conexão.</p>
                    <Message v-if="form.errors.user_dn" severity="error" size="small" variant="simple">{{ form.errors.user_dn }}</Message>
                </div>
            </section>

            <div class="flex flex-wrap items-center gap-3">
                <Button type="submit" label="Salvar configuração" :loading="form.processing" :disabled="config && !form.isDirty" />
                <span v-if="config?.ativo && form.isDirty" class="text-xs texto-2">Ao salvar uma mudança, o login pelo LDAP desliga até um novo teste.</span>
            </div>
        </form>

        <aside class="space-y-6">
            <section class="painel p-5 space-y-3" aria-labelledby="teste-titulo">
                <h2 id="teste-titulo" class="font-semibold">Testar</h2>
                <p class="text-xs texto-3">Confere a conexão, a conta de serviço, os contextos e, se informar um login, se ele é encontrado. Não pede a senha de ninguém.</p>
                <div class="space-y-1">
                    <label for="login-teste" class="text-sm font-medium">Login de exemplo <span class="font-normal texto-3">(opcional)</span></label>
                    <InputText id="login-teste" v-model="loginTeste" placeholder="fulano.silva" size="small" fluid spellcheck="false" autocomplete="off" />
                </div>
                <Button label="Testar a configuração salva" icon="pi pi-play" size="small" outlined fluid :loading="testando" :disabled="!config || form.isDirty" @click="testar" />
                <p v-if="form.isDirty" class="text-xs texto-3">Salve antes de testar.</p>

                <div v-if="teste" role="status" class="space-y-2 pt-1">
                    <p class="text-sm font-medium" :class="teste.passou ? 'text-[var(--ava-sucesso)]' : 'text-[var(--ava-perigo)]'">
                        <i :class="teste.passou ? 'pi pi-check-circle' : 'pi pi-times-circle'" aria-hidden="true" /> {{ teste.passou ? 'Passou' : 'Não passou' }} · {{ hora(teste.em) }}
                    </p>
                    <ul class="space-y-1.5 text-xs">
                        <li v-for="p in teste.passos" :key="p.passo" class="flex gap-2">
                            <i :class="p.ok === true ? 'pi pi-check text-[var(--ava-sucesso)]' : p.ok === false ? 'pi pi-times text-[var(--ava-perigo)]' : 'pi pi-minus texto-3'" class="mt-0.5" aria-hidden="true" />
                            <span><span class="font-medium">{{ p.passo }}</span><span class="sr-only">: {{ p.ok === true ? 'ok' : p.ok === false ? 'falhou' : 'sem verificação' }}</span><span class="block texto-2 break-all">{{ p.detalhe }}</span></span>
                        </li>
                    </ul>
                </div>
            </section>

            <section class="painel p-5 space-y-3" aria-labelledby="ligar-titulo">
                <h2 id="ligar-titulo" class="font-semibold">Login pelo LDAP</h2>
                <label class="flex items-center gap-3">
                    <ToggleSwitch v-model="ativo" input-id="ativo" class="shrink-0" :disabled="!ativo && !podeLigar" @update:model-value="ativar" />
                    <span class="font-medium">{{ ativo ? 'Ligado' : 'Desligado' }}</span>
                </label>
                <Message v-if="erroAtivar" severity="error" size="small" variant="simple">{{ erroAtivar }}</Message>
                <ul v-if="!ativo" class="text-xs texto-2 space-y-1 list-disc pl-4">
                    <li :class="{ 'line-through texto-3': config?.seguro }">ldaps:// ou STARTTLS</li>
                    <li :class="{ 'line-through texto-3': config?.teste_valido }">teste que passou com a configuração salva</li>
                </ul>
                <p class="text-xs texto-3">Ligado, a tela de entrada pede usuário e senha e os perfis de demonstração somem. A administração entra pelo LDAP com os logins {{ admins.join(', ') }}.</p>
                <p class="text-xs texto-3">Se uma configuração errada travar a entrada de todos, no servidor: <code class="codigo">php artisan ava:ldap-desligar</code>.</p>
            </section>
        </aside>
    </div>
</template>
