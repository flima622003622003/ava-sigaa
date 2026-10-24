<script setup>
import { computed, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import Avatar from 'primevue/avatar';
import Button from 'primevue/button';
import Drawer from 'primevue/drawer';
import Tag from 'primevue/tag';
import MenuTurmas from '@/Components/MenuTurmas.vue';
import Toast from 'primevue/toast';
import { useToast } from 'primevue/usetoast';
import MenuAcessibilidade from '@/Components/MenuAcessibilidade.vue';
import Sininho from '@/Components/Sininho.vue';
import { iniciais } from '@/formato';

const page = usePage();
const toast = useToast();

const usuario = computed(() => page.props.usuario);
// Turmas do menu: chave própria, porque o Início da equipe tem uma prop "turmas" diferente.
const turmas = computed(() => page.props.menu_turmas ?? []);
// Equipe: docentes do SIGAA e cargos vinculados no AVA (coordenação, pedagogia, intérprete...).
const docente = computed(() => usuario.value?.perfil !== 'discente');
const temTurmas = computed(() => turmas.value.length > 0);
const secao = computed(() => (urlAtual.value.startsWith('/admin') ? ' · Administração' : docente.value ? ' · Equipe' : ''));
const menuAdmin = [
    { url: '/admin', rotulo: 'Visão geral', icone: 'pi pi-chart-bar' },
    { url: '/admin/equipe', rotulo: 'Equipe dos cursos', icone: 'pi pi-users' },
    { url: '/admin/papeis', rotulo: 'Papéis e permissões', icone: 'pi pi-shield' },
    { url: '/admin/ver-como', rotulo: 'Ver como', icone: 'pi pi-eye' },
    { url: '/admin/subgrupos', rotulo: 'Subgrupos de polo', icone: 'pi pi-sitemap' },
    { url: '/admin/avaliacoes', rotulo: 'Avaliação periódica', icone: 'pi pi-clipboard' },
    { url: '/admin/apoio', rotulo: 'Apoio ao estudante', icone: 'pi pi-heart' },
    { url: '/admin/ldap', rotulo: 'Login LDAP', icone: 'pi pi-key' },
    { url: '/admin/email', rotulo: 'E-mail de saída', icone: 'pi pi-envelope' },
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

const ativo = (url) => (url === '/' ? urlAtual.value === '/' : urlAtual.value.startsWith(url));

// Menu da proposta V3. Aluno: Início, Agenda, Notas e frequência, Avisos, disciplinas do período e Ajuda.
// Equipe: Início, Correções e Dúvidas (com os números), e as turmas.
const pendencias = computed(() => page.props.menu_pendencias);
const menuPrincipal = computed(() => (docente.value
    ? [
        { url: '/', rotulo: 'Início', icone: 'pi pi-home' },
        { url: '/correcoes', rotulo: 'Correções', icone: 'pi pi-file-check', n: pendencias.value?.correcoes, cor: 'danger' },
        { url: '/duvidas', rotulo: 'Dúvidas', icone: 'pi pi-comments', n: pendencias.value?.duvidas, cor: 'warn' },
    ]
    : [
        { url: '/', rotulo: 'Início', icone: 'pi pi-home' },
        { url: '/agenda', rotulo: 'Agenda', icone: 'pi pi-calendar' },
        { url: '/notas', rotulo: 'Notas e frequência', icone: 'pi pi-clipboard', curto: 'Notas' },
        // Avisos ficam no sininho do topo (decisão de 22/10): sem item repetido no menu.
    ]));
// Sala de Aula ocupa a tela toda, sem o menu lateral (proposta V3); o topo continua.
const telaCheia = computed(() => /^\/disciplinas\/[^/]+\/aulas\//.test(urlAtual.value));
const papelUsuario = computed(() => {
    if (!docente.value) return [usuario.value.matricula, page.props.curso_usuario?.nome].filter(Boolean).join(' · ');
    const papeis = [...new Set(turmas.value.map((t) => t.papel_rotulo).filter(Boolean))];
    return papeis.length ? papeis.join(' · ') : temTurmas.value ? 'Equipe' : 'Administração';
});
const urlTurma = (t) => (docente.value ? `/turmas/${t.id}` : `/disciplinas/${t.id}`);

watch(
    () => page.props.flash?.sucesso,
    (msg) => msg && toast.add({ severity: 'success', summary: msg, life: 4000 }),
    { immediate: true },
);
watch(
    () => page.props.flash?.aviso,
    (msg) => msg && toast.add({ severity: 'warn', summary: msg, life: 6000 }),
    { immediate: true },
);
// "Ver como" (suporte, como o "Acessar como" do Moodle): faixa fixa com o caminho de volta.
const verComo = computed(() => page.props.ver_como);
const voltarAoPapel = () => router.post('/ver-como/sair');

const sair = () => router.post('/sair');
const listaAberta = ref(false);
router.on('navigate', () => (listaAberta.value = false));
</script>

<template>
    <div class="min-h-dvh lg:grid" :class="telaCheia ? 'lg:grid-cols-1' : 'lg:grid-cols-[16rem_1fr]'">
        <a href="#conteudo" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-md focus:bg-[var(--ava-painel)] focus:px-3 focus:py-2">Pular para o conteúdo</a>

        <!-- Barra lateral (desktop) -->
        <aside v-if="!telaCheia" class="hidden lg:flex flex-col sticky top-0 h-dvh border-r border-[var(--ava-borda)] bg-[var(--ava-painel)]" aria-label="Menu principal">
            <Link href="/" class="block px-5 pt-4 pb-3 border-b border-[var(--ava-borda)] no-underline">
                <img src="/img/marca-sted.png" srcset="/img/marca-sted.png 1x, /img/marca-sted-grande.png 2x" alt="UFMA — Superintendência de Tecnologias na Educação (STED)" class="marca-clara h-14 w-auto" width="187" height="56">
                <img src="/img/marca-sted-escura.png" srcset="/img/marca-sted-escura.png 1x, /img/marca-sted-escura-grande.png 2x" alt="UFMA — Superintendência de Tecnologias na Educação (STED)" class="marca-escura h-14 w-auto" width="187" height="56">
                <span class="mt-2 block text-xs font-medium texto-3">Ambiente Virtual{{ secao }}</span>
            </Link>

            <nav class="flex-1 overflow-y-auto px-2.5 py-3 space-y-0.5">
                <template v-if="temTurmas">
                    <Link v-for="m in menuPrincipal" :key="m.url" :href="m.url" class="item-menu" :class="{ ativo: ativo(m.url) }" :aria-current="ativo(m.url) ? 'page' : undefined">
                        <i :class="m.icone" aria-hidden="true" />{{ m.rotulo }}
                        <Tag v-if="m.n" :value="m.n" :severity="m.cor" class="ml-auto" :aria-label="`${m.n} pendentes`" />
                    </Link>

                    <!-- Curso › período › disciplina, em cascata. -->
                    <MenuTurmas :turmas="turmas" :url-turma="urlTurma" :ativo="ativo" :rotulo="docente ? 'Minhas turmas' : 'Disciplinas'" :com-turma="docente" />

                    <!-- Ajuda/Apoio ao estudante fica no cartão do Início (decisão de 22/10), não no menu. -->
                </template>

                <template v-if="usuario.admin">
                    <div class="titulo-secao">Administração</div>
                    <Link v-for="m in menuAdmin" :key="m.url" :href="m.url" class="item-menu" :class="{ ativo: m.url === '/admin' ? urlAtual === '/admin' : ativo(m.url) }"><i :class="m.icone" aria-hidden="true" />{{ m.rotulo }}</Link>
                </template>
            </nav>

            <div class="border-t border-[var(--ava-borda)] p-4">
                <div class="flex items-center gap-3">
                    <Avatar :label="iniciais(usuario.nome)" shape="circle" class="!bg-[var(--ava-marca-forte)] !text-white shrink-0" />
                    <div class="min-w-0 flex-1 leading-tight">
                        <div class="font-medium truncate">{{ usuario.nome }}</div>
                        <div class="text-xs texto-3">{{ papelUsuario }}</div>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Topo (celular) -->
        <header class="lg:hidden sticky top-0 z-20 flex items-center justify-between gap-3 border-b border-[var(--ava-borda)] bg-[var(--ava-painel)] px-4 py-2.5">
            <Link href="/" class="block no-underline">
                <img src="/img/marca-sted.png" srcset="/img/marca-sted.png 1x, /img/marca-sted-grande.png 2x" alt="UFMA — STED · Ambiente Virtual" class="marca-clara h-10 w-auto" width="134" height="40">
                <img src="/img/marca-sted-escura.png" srcset="/img/marca-sted-escura.png 1x, /img/marca-sted-escura-grande.png 2x" alt="UFMA — STED · Ambiente Virtual" class="marca-escura h-10 w-auto" width="134" height="40">
            </Link>
            <div class="flex items-center gap-1">
                <Sininho />
                <MenuAcessibilidade compacto />
                <Button v-if="!verComo" size="small" text severity="secondary" @click="sair" aria-label="Sair" icon="pi pi-sign-out" />
            </div>
        </header>

        <div class="min-w-0">
            <div v-if="verComo" class="faixa-ver-como" role="status">
                <i class="pi pi-eye" aria-hidden="true" />
                <span>Você está vendo o AVA como <b>{{ verComo.nome }}</b> ({{ verComo.perfil.toLowerCase() }}), com as turmas, os papéis e os dados dessa pessoa. Nada é gravado.</span>
                <Button label="Voltar ao meu papel" icon="pi pi-undo" size="small" severity="secondary" class="ml-auto" @click="voltarAoPapel" />
            </div>
            <!-- TEMPORÁRIO: de-para com o SIGAA. -->
            <p v-if="page.props.destacar_sigaa" class="faixa-sigaa" role="note">
                Modo de-para: o texto em <b class="destaque-exemplo">vermelho e negrito</b> vem do SIGAA. O restante é do AVA.
            </p>
            <!-- Topo (desktop): curso e disciplina à esquerda; tema, acessibilidade e sair à direita, como no painel da Tutoria UAB. Fica fixo ao rolar. -->
            <header class="hidden lg:flex sticky top-0 z-30 items-center justify-end gap-2 border-b border-[var(--ava-borda)] bg-[var(--ava-painel)] px-8 py-1.5" aria-label="Curso, preferências e saída">
                <!-- Sem o menu lateral (Sala de Aula), a marca vai para o topo e leva ao Início. -->
                <Link v-if="telaCheia" href="/" class="mr-4 block shrink-0 no-underline" aria-label="Início">
                    <img src="/img/marca-sted.png" alt="UFMA — STED · Ambiente Virtual" class="marca-clara h-9 w-auto" width="120" height="36">
                    <img src="/img/marca-sted-escura.png" alt="UFMA — STED · Ambiente Virtual" class="marca-escura h-9 w-auto" width="120" height="36">
                </Link>
                <!-- Em que curso a pessoa está; quem atua em vários vê o primeiro e quantos mais (lista completa no tooltip). -->
                <p v-if="contexto" v-tooltip.bottom="contexto.todos ? { value: contexto.todos, showDelay: 300 } : null" class="mr-auto min-w-0 truncate text-sm" :tabindex="contexto.todos ? 0 : undefined">
                    <span class="font-medium">{{ contexto.texto }}</span><span v-if="contexto.detalhe" class="texto-3"> · {{ contexto.detalhe }}</span>
                    <span v-if="contexto.polo" class="etiqueta-modalidade ml-2 align-middle">polo {{ contexto.polo }}</span>
                </p>
                <Sininho />
                <MenuAcessibilidade />
                <!-- No "ver como", sai-se pela faixa ("Voltar ao meu papel"), não da conta de quem dá suporte. -->
                <template v-if="!verComo">
                    <span class="h-5 w-px bg-[var(--ava-borda)]" aria-hidden="true" />
                    <Button label="Sair" icon="pi pi-sign-out" size="small" text severity="secondary" @click="sair" />
                </template>
            </header>

            <main id="conteudo" class="min-w-0 px-4 py-5 pb-24 sm:px-6 lg:px-8 lg:py-7 lg:pb-10">
                <div class="mx-auto" :class="telaCheia ? 'max-w-7xl' : 'max-w-6xl'">
                    <slot />
                </div>
            </main>
        </div>

        <!-- Abas (celular), como na proposta V3: Início, Disciplinas, Agenda e Notas (Avisos ficam no sininho); equipe: Início, Turmas, Correções, Dúvidas. -->
        <nav class="lg:hidden fixed inset-x-0 bottom-0 z-20 grid border-t border-[var(--ava-borda)] bg-[var(--ava-painel)] pb-[env(safe-area-inset-bottom)]" :class="temTurmas ? 'grid-cols-4' : 'grid-cols-2'" aria-label="Menu">
            <Link href="/" class="aba" :class="{ ativo: ativo('/') && !listaAberta }" :aria-current="ativo('/') ? 'page' : undefined"><i class="pi pi-home" aria-hidden="true" />Início</Link>
            <button type="button" class="aba" :class="{ ativo: listaAberta || /^\/(disciplinas|turmas)\//.test(urlAtual) }" @click="listaAberta = true"><i :class="temTurmas ? 'pi pi-book' : 'pi pi-bars'" aria-hidden="true" />{{ !temTurmas ? 'Menu' : docente ? 'Turmas' : 'Disciplinas' }}</button>
            <template v-if="temTurmas">
                <Link v-for="m in menuPrincipal.filter((x) => ['/agenda', '/notas', '/correcoes', '/duvidas'].includes(x.url))" :key="m.url" :href="m.url" class="aba" :class="{ ativo: ativo(m.url) && !listaAberta }" :aria-current="ativo(m.url) ? 'page' : undefined">
                    <span class="relative"><i :class="m.icone" aria-hidden="true" /><span v-if="m.n" class="contador">{{ m.n }}</span></span>{{ m.curto ?? m.rotulo }}
                </Link>
            </template>
        </nav>

        <Drawer v-model:visible="listaAberta" position="bottom" :header="!temTurmas ? 'Administração' : docente ? 'Minhas turmas' : 'Minhas disciplinas'" class="!h-auto">
            <nav v-if="usuario.admin" class="space-y-0.5 mb-3" aria-label="Administração">
                <Link v-for="m in menuAdmin" :key="m.url" :href="m.url" class="item-menu" :class="{ ativo: m.url === '/admin' ? urlAtual === '/admin' : ativo(m.url) }"><i :class="m.icone" aria-hidden="true" />{{ m.rotulo }}</Link>
            </nav>
            <nav v-if="temTurmas" class="space-y-0.5" :aria-label="docente ? 'Minhas turmas' : 'Minhas disciplinas'">
                <MenuTurmas :turmas="turmas" :url-turma="urlTurma" :ativo="ativo" :rotulo="docente ? 'Minhas turmas' : 'Disciplinas'" :com-turma="docente" />
            </nav>
        </Drawer>

        <Toast position="bottom-right" />
    </div>
</template>

<style scoped>
.faixa-ver-como {
    position: sticky;
    top: 0;
    z-index: 31;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.5rem 0.75rem;
    padding: 0.5rem 2rem;
    background: var(--ava-info-suave);
    color: var(--ava-texto);
    border-bottom: 1px solid var(--ava-borda);
    font-size: 0.85rem;
}
.faixa-ver-como > i {
    color: var(--ava-info);
}
.item-menu {
    display: flex;
    align-items: center;
    gap: 0.625rem;
    padding: 0.5rem 0.75rem;
    border-radius: 0.5rem;
    color: var(--ava-texto-2);
    font-weight: 500;
    text-decoration: none;
    min-height: 2.5rem;
}
.item-menu:hover {
    background: var(--ava-suave);
    color: var(--ava-texto);
}
.item-menu.ativo {
    background: var(--ava-marca-suave);
    color: var(--ava-marca-texto);
    font-weight: 600;
}
.item-menu.ativo .codigo-menu {
    color: inherit;
}
/* Disciplina no menu: código em fonte de dados à esquerda e o nome quebrando linha, como na proposta. */
.item-menu.disciplina {
    align-items: flex-start;
    font-size: 0.8rem;
    padding-block: 0.4rem;
    min-height: 2.25rem;
}
.codigo-menu {
    font-family: 'IBM Plex Mono', ui-monospace, Consolas, monospace;
    font-size: 0.7rem;
    color: var(--ava-texto-3);
    min-width: 4.4rem;
    padding-top: 0.1rem;
    white-space: nowrap;
}
.titulo-secao {
    padding: 0.9rem 0.75rem 0.3rem;
    font-size: 0.7rem;
    font-weight: 600;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: var(--ava-texto-3);
}
.contador {
    position: absolute;
    top: -0.4rem;
    right: -0.7rem;
    min-width: 1rem;
    padding: 0 0.25rem;
    border-radius: 999px;
    background: var(--ava-marca-forte);
    color: #fff;
    font-size: 0.6rem;
    line-height: 1rem;
    font-weight: 700;
}
.aba {
    display: grid;
    background: none;
    border: 0;
    font: inherit;
    cursor: pointer;
    justify-items: center;
    gap: 0.15rem;
    padding: 0.55rem 0 0.6rem;
    font-size: 0.72rem;
    color: var(--ava-texto-3);
    text-decoration: none;
    min-height: 3.25rem;
}
.aba i {
    font-size: 1.1rem;
}
.aba.ativo {
    color: var(--ava-marca-texto);
    font-weight: 600;
}
</style>
