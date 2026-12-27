<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import { Separator } from '@/Components/ui/separator';
import { SidebarProvider, SidebarTrigger } from '@/Components/ui/sidebar';
import { Toaster } from '@/Components/ui/sonner';
import Button from '@/Components/ds/Button.vue';
import Dica from '@/Components/ds/Dica.vue';
import Icone from '@/Components/ds/Icone.vue';
import Marca from '@/Components/Marca.vue';
import GuiaTela from '@/Components/GuiaTela.vue';
import MenuAcessibilidade from '@/Components/MenuAcessibilidade.vue';
import Sininho from '@/Components/Sininho.vue';
import AbasCelular from './AbasCelular.vue';
import MenuLateral from './MenuLateral.vue';

const page = usePage();

const usuario = computed(() => page.props.usuario);
// Turmas do menu: chave própria, porque o Início da equipe tem uma prop "turmas" diferente.
const turmas = computed(() => page.props.menu_turmas ?? []);
// Equipe: docentes do SIGAA e cargos vinculados no AVA (coordenação, pedagogia, intérprete...).
const docente = computed(() => usuario.value?.perfil !== 'discente');
const temTurmas = computed(() => turmas.value.length > 0);
const secao = computed(() => (urlAtual.value.startsWith('/admin') ? 'Administração' : docente.value ? 'Equipe' : ''));
const menuAdmin = [
    { url: '/admin', rotulo: 'Visão geral', icone: 'chart-bar' },
    { url: '/admin/equipe', rotulo: 'Equipe dos cursos', icone: 'users' },
    { url: '/admin/papeis', rotulo: 'Papéis e permissões', icone: 'shield' },
    { url: '/admin/ver-como', rotulo: 'Ver como', icone: 'eye' },
    { url: '/admin/subgrupos', rotulo: 'Subgrupos de polo', icone: 'sitemap' },
    { url: '/admin/avaliacoes', rotulo: 'Avaliação periódica', icone: 'clipboard' },
    { url: '/admin/apoio', rotulo: 'Apoio ao estudante', icone: 'heart' },
    { url: '/admin/ldap', rotulo: 'Login LDAP', icone: 'key' },
    { url: '/admin/email', rotulo: 'E-mail de saída', icone: 'envelope' },
];
const urlAtual = computed(() => page.url.split('?')[0]);

// Contexto na barra do topo: em que curso a pessoa está (o aluno tem um; a equipe pode ter vários).
const tipoRotulo = { presencial: 'Presencial', ead: 'A distância (UAB)' };
const contexto = computed(() => {
    if (urlAtual.value.startsWith('/admin')) return { texto: 'Administração do AVA' };
    const aluno = page.props.curso_usuario;
    if (aluno) return { texto: aluno.nome, detalhe: tipoRotulo[aluno.tipo_oferta], polo: aluno.polo };
    const lista = turmas.value;
    const id = urlAtual.value.match(/^\/(?:turmas|disciplinas)\/([^/]+)/)?.[1];
    const daTurma = lista.find((t) => t.id === id);
    if (daTurma) return { texto: daTurma.curso_nome, detalhe: `${tipoRotulo[daTurma.tipo_oferta]} · ${daTurma.codigo}`, polo: daTurma.polo };
    const cursos = [...new Map(lista.map((t) => [t.curso_codigo, t])).values()];
    if (!cursos.length) return null;
    // Um curso só: o polo aparece se for o mesmo em todas as turmas.
    const polos = [...new Set(lista.map((t) => t.polo))];
    if (cursos.length === 1) return { texto: cursos[0].curso_nome, detalhe: tipoRotulo[cursos[0].tipo_oferta], polo: polos.length === 1 ? polos[0] : null };
    return { texto: cursos[0].curso_nome, detalhe: `e mais ${cursos.length - 1 === 1 ? '1 curso' : `${cursos.length - 1} cursos`}`, todos: cursos.map((c) => c.curso_nome).join(' · ') };
});

const ativo = (url) => (['/', '/admin'].includes(url) ? urlAtual.value === url : urlAtual.value.startsWith(url));

// Menu. Aluno: Início, Agenda, Notas e frequência, Avisos, disciplinas do período e Ajuda.
// Equipe: Início, Correções e Dúvidas (com os números), e as turmas.
const pendencias = computed(() => page.props.menu_pendencias);
const menuPrincipal = computed(() => (docente.value
    ? [
        { url: '/', rotulo: 'Início', icone: 'home' },
        { url: '/correcoes', rotulo: 'Correções', icone: 'file-check', n: pendencias.value?.correcoes, cor: 'danger' },
        { url: '/duvidas', rotulo: 'Dúvidas', icone: 'comments', n: pendencias.value?.duvidas, cor: 'warn' },
    ]
    : [
        { url: '/', rotulo: 'Início', icone: 'home' },
        { url: '/agenda', rotulo: 'Agenda', icone: 'calendar' },
        { url: '/notas', rotulo: 'Notas e frequência', icone: 'clipboard', curto: 'Notas' },
        // Avisos ficam no sininho do topo (decisão de 22/10): sem item repetido no menu.
    ]));
// Aluno: dois ambientes. Meu painel reúne tudo dele; Sala de Aula é uma disciplina, com as outras no menu.
const ambiente = computed(() => (docente.value ? null : /^\/disciplinas\//.test(urlAtual.value) ? 'sala' : 'painel'));
// Para a equipe, a Sala de Aula ocupa a tela toda, sem o menu lateral.
const telaCheia = computed(() => docente.value && /^\/disciplinas\/[^/]+\/aulas\//.test(urlAtual.value));
const papelUsuario = computed(() => {
    if (!docente.value) return [usuario.value.matricula, page.props.curso_usuario?.nome].filter(Boolean).join(' · ');
    const papeis = [...new Set(turmas.value.map((t) => t.papel_rotulo).filter(Boolean))];
    return papeis.length ? papeis.join(' · ') : temTurmas.value ? 'Equipe' : 'Administração';
});
const urlTurma = (t) => (docente.value ? `/turmas/${t.id}` : `/disciplinas/${t.id}`);

watch(
    () => page.props.flash?.sucesso,
    (msg) => msg && toast.success(msg, { duration: 4000 }),
    { immediate: true },
);
watch(
    () => page.props.flash?.aviso,
    (msg) => msg && toast.warning(msg, { duration: 6000 }),
    { immediate: true },
);
// "Ver como" (suporte, como o "Acessar como" do Moodle): faixa fixa com o caminho de volta.
const verComo = computed(() => page.props.ver_como);
const voltarAoPapel = () => router.post('/ver-como/sair');

const sair = () => router.post('/sair');

// Menu recolhido ou aberto: a escolha fica no navegador. Na Sala de Aula ele começa sempre escondido.
const menuAberto = ref(!document.cookie.includes('sidebar_state=false'));
const menuNaSala = ref(false);
watch(telaCheia, () => (menuNaSala.value = false));
const menu = computed({
    get: () => (telaCheia.value ? menuNaSala.value : menuAberto.value),
    set: (v) => {
        if (telaCheia.value) menuNaSala.value = v;
        else menuAberto.value = v;
        // O componente do DS grava no cookie o valor de antes do clique; aqui fica a escolha certa, e a Sala não muda a das outras telas.
        nextTick(() => (document.cookie = `sidebar_state=${menuAberto.value}; path=/; max-age=604800`));
    },
});
</script>

<template>
    <!-- Casca do design system STED: barra superior de largura total (botão do menu, logo, nome do sistema) e o menu lateral abaixo dela. -->
    <SidebarProvider v-model:open="menu" class="flex flex-col">
        <a href="#conteudo" class="sr-only z-50 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground focus:not-sr-only focus:fixed focus:top-3 focus:left-3">Pular para o conteúdo</a>

        <header data-casca class="sticky top-0 z-20 flex h-14 w-full shrink-0 items-center gap-2 border-b bg-background px-4">
            <SidebarTrigger class="-ml-1 max-md:hidden" />
            <Link href="/" class="flex min-w-0 shrink-0 items-center gap-3 text-foreground no-underline max-sm:shrink" aria-label="Ambiente Virtual, início">
                <Marca class="h-8 shrink-0" />
                <Separator orientation="vertical" class="data-[orientation=vertical]:h-6 max-sm:hidden" />
                <span class="flex items-baseline gap-2 text-sm max-sm:hidden"><span class="font-semibold">Ambiente Virtual</span><span v-if="secao" class="text-muted-foreground max-lg:hidden">{{ secao }}</span></span>
            </Link>
            <!-- Em que curso a pessoa está; quem atua em vários vê o primeiro e quantos mais (lista completa na dica). -->
            <template v-if="contexto && !urlAtual.startsWith('/admin')">
                <Separator orientation="vertical" class="mx-2 data-[orientation=vertical]:h-4 max-lg:hidden" />
                <Dica :texto="contexto.todos" lado="bottom">
                    <p class="min-w-0 truncate text-sm max-lg:hidden" :tabindex="contexto.todos ? 0 : undefined">
                        <span class="font-medium">{{ contexto.texto }}</span><span v-if="contexto.detalhe" class="text-muted-foreground"> · {{ contexto.detalhe }}</span>
                        <span v-if="contexto.polo" class="etiqueta-modalidade ml-2 align-middle">polo {{ contexto.polo }}</span>
                    </p>
                </Dica>
            </template>
            <nav v-if="ambiente && temTurmas" class="ambientes ml-auto" aria-label="Ambientes">
                <Link href="/" :class="{ ativo: ambiente === 'painel' }" :aria-current="ambiente === 'painel' ? 'true' : undefined">Meu painel</Link>
                <Link href="/sala" :class="{ ativo: ambiente === 'sala' }" :aria-current="ambiente === 'sala' ? 'true' : undefined">Sala de Aula</Link>
            </nav>
            <div class="flex shrink-0 items-center gap-1" :class="ambiente && temTurmas ? 'max-md:ml-auto md:ml-2' : 'ml-auto'">
                <Sininho />
                <GuiaTela :perfil="urlAtual.startsWith('/admin') ? 'admin' : docente ? 'equipe' : 'aluno'" />
                <MenuAcessibilidade />
                <!-- No "ver como", sai-se pela faixa ("Voltar ao meu papel"), não da conta de quem dá suporte. -->
                <Button v-if="!verComo" size="small" text severity="secondary" aria-label="Sair" class="max-sm:px-2" @click="sair"><Icone nome="sign-out" /><span class="max-sm:hidden">Sair</span></Button>
            </div>
        </header>

        <div class="flex flex-1">
            <MenuLateral :principal="menuPrincipal" :admin="menuAdmin" :turmas="turmas" :docente="docente" :ativo="ativo" :url-turma="urlTurma" :usuario="usuario" :papel="papelUsuario" :tela-cheia="telaCheia" :ambiente="ambiente" />

            <div class="min-w-0 flex-1">
                <div v-if="verComo" class="sticky top-14 z-10 flex flex-wrap items-center gap-x-3 gap-y-2 border-b bg-accent px-4 py-2 text-sm text-foreground md:px-6" role="status">
                    <Icone nome="eye" class="text-accent-foreground" />
                    <span>Você está vendo o AVA como <b>{{ verComo.nome }}</b> ({{ verComo.perfil.toLowerCase() }}), com as turmas, os papéis e os dados dessa pessoa. Nada é gravado.</span>
                    <Button label="Voltar ao meu papel" icon="undo" size="small" outlined class="ml-auto" @click="voltarAoPapel" />
                </div>
                <!-- TEMPORÁRIO: de-para com o SIGAA. -->
                <p v-if="page.props.destacar_sigaa" class="faixa-sigaa" role="note">
                    Modo de-para: o texto em <b class="destaque-exemplo">vermelho e negrito</b> vem do SIGAA. O restante é do AVA.
                </p>

                <main id="conteudo" tabindex="-1" class="min-w-0 px-4 py-5 pb-24 outline-none md:p-6">
                    <div class="mx-auto" :class="telaCheia || ambiente === 'sala' ? 'max-w-7xl' : 'max-w-6xl'">
                        <slot />
                    </div>
                </main>
            </div>
        </div>

        <AbasCelular :principal="menuPrincipal" :ativo="ativo" :tem-turmas="temTurmas" :docente="docente" :na-turma="/^\/(disciplinas|turmas)\//.test(urlAtual)" />
        <Toaster position="bottom-right" close-button />
    </SidebarProvider>
</template>

<style scoped>
/* Troca de ambiente do aluno, sempre no mesmo lugar do topo. */
.ambientes {
    display: flex;
    flex: none;
    padding: 0.1875rem;
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
}
.ambientes a {
    display: inline-flex;
    align-items: center;
    min-height: 1.75rem;
    padding: 0 0.75rem;
    border-radius: var(--radius-md);
    font-size: 0.875rem;
    font-weight: 500;
    color: var(--foreground);
    text-decoration: none;
    white-space: nowrap;
}
/* Celular: a barra de baixo faz a troca (Início e Sala de Aula). */
@media (max-width: 767px) {
    .ambientes {
        display: none;
    }
}
.ambientes a:hover {
    background: var(--muted);
}
.ambientes a.ativo {
    background: var(--accent);
    color: var(--accent-foreground);
    font-weight: 600;
}
</style>
