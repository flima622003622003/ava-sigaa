<script setup>
import { computed, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import Avatar from 'primevue/avatar';
import Button from 'primevue/button';
import Drawer from 'primevue/drawer';
import Toast from 'primevue/toast';
import { useToast } from 'primevue/usetoast';
import MenuAcessibilidade from '@/Components/MenuAcessibilidade.vue';
import MenuTurmas from '@/Components/MenuTurmas.vue';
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
    { url: '/admin/subgrupos', rotulo: 'Subgrupos de polo', icone: 'pi pi-sitemap' },
    { url: '/admin/avaliacoes', rotulo: 'Avaliação periódica', icone: 'pi pi-clipboard' },
    { url: '/admin/apoio', rotulo: 'Apoio ao estudante', icone: 'pi pi-heart' },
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
const urlTurma = (t) => (docente.value ? `/turmas/${t.id}` : `/disciplinas/${t.id}`);

watch(
    () => page.props.flash?.sucesso,
    (msg) => msg && toast.add({ severity: 'success', summary: msg, life: 4000 }),
    { immediate: true },
);

const sair = () => router.post('/sair');
const listaAberta = ref(false);
router.on('navigate', () => (listaAberta.value = false));
</script>

<template>
    <div class="min-h-dvh lg:grid lg:grid-cols-[16rem_1fr]">
        <a href="#conteudo" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-md focus:bg-[var(--ava-painel)] focus:px-3 focus:py-2">Pular para o conteúdo</a>

        <!-- Barra lateral (desktop) -->
        <aside class="hidden lg:flex flex-col sticky top-0 h-dvh border-r border-[var(--ava-borda)] bg-[var(--ava-painel)]" aria-label="Menu principal">
            <Link href="/" class="block px-5 pt-4 pb-3 border-b border-[var(--ava-borda)] no-underline">
                <img src="/img/marca-sted.png" srcset="/img/marca-sted.png 1x, /img/marca-sted-grande.png 2x" alt="UFMA — Superintendência de Tecnologias na Educação (STED)" class="marca-clara h-14 w-auto" width="187" height="56">
                <img src="/img/marca-sted-escura.png" srcset="/img/marca-sted-escura.png 1x, /img/marca-sted-escura-grande.png 2x" alt="UFMA — Superintendência de Tecnologias na Educação (STED)" class="marca-escura h-14 w-auto" width="187" height="56">
                <span class="mt-2 block text-xs font-medium texto-3">Ambiente Virtual{{ secao }}</span>
            </Link>

            <nav class="flex-1 overflow-y-auto px-3 py-3 space-y-0.5">
                <Link v-if="temTurmas" href="/" class="item-menu" :class="{ ativo: ativo('/') }"><i class="pi pi-home" aria-hidden="true" />Início</Link>

                <template v-if="usuario.admin">
                    <div class="px-3 pt-5 pb-1.5 text-[0.7rem] font-semibold uppercase tracking-wider texto-3">Administração</div>
                    <Link v-for="m in menuAdmin" :key="m.url" :href="m.url" class="item-menu" :class="{ ativo: m.url === '/admin' ? urlAtual === '/admin' : ativo(m.url) }"><i :class="m.icone" aria-hidden="true" />{{ m.rotulo }}</Link>
                </template>

                <!-- Curso > período > disciplina; o nome longo é cortado e o tooltip mostra o nome inteiro. -->
                <MenuTurmas v-if="temTurmas" :turmas="turmas" :url-turma="urlTurma" :ativo="ativo" :rotulo="docente ? 'Minhas turmas' : 'Disciplinas'" />
            </nav>

            <div class="border-t border-[var(--ava-borda)] p-4">
                <div class="flex items-center gap-3">
                    <Avatar :label="iniciais(usuario.nome)" shape="circle" class="!bg-[var(--ava-marca-forte)] !text-white shrink-0" />
                    <div class="min-w-0 flex-1 leading-tight">
                        <div class="font-medium truncate">{{ usuario.nome }}</div>
                        <div class="text-xs texto-3 truncate">{{ usuario.matricula ?? (temTurmas ? 'Equipe' : 'Administração') }}</div>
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
                <Button size="small" text severity="secondary" @click="sair" aria-label="Sair" icon="pi pi-sign-out" />
            </div>
        </header>

        <div class="min-w-0">
            <!-- TEMPORÁRIO: de-para com o SIGAA. -->
            <p v-if="page.props.destacar_sigaa" class="faixa-sigaa" role="note">
                Modo de-para: o texto em <b class="destaque-exemplo">vermelho e negrito</b> vem do SIGAA. O restante é do AVA.
            </p>
            <!-- Topo (desktop): tema, acessibilidade e sair à direita, como no painel da Tutoria UAB. -->
            <header class="hidden lg:flex items-center justify-end gap-2 border-b border-[var(--ava-borda)] bg-[var(--ava-painel)] px-8 py-1.5" aria-label="Curso, preferências e saída">
                <!-- Em que curso a pessoa está; quem atua em vários vê o primeiro e quantos mais (lista completa no tooltip). -->
                <p v-if="contexto" v-tooltip.bottom="contexto.todos ? { value: contexto.todos, showDelay: 300 } : null" class="mr-auto min-w-0 truncate text-sm" :tabindex="contexto.todos ? 0 : undefined">
                    <span class="font-medium">{{ contexto.texto }}</span><span v-if="contexto.detalhe" class="texto-3"> · {{ contexto.detalhe }}</span>
                    <span v-if="contexto.polo" class="etiqueta-modalidade ml-2 align-middle">polo {{ contexto.polo }}</span>
                </p>
                <Sininho />
                <MenuAcessibilidade />
                <span class="h-5 w-px bg-[var(--ava-borda)]" aria-hidden="true" />
                <Button label="Sair" icon="pi pi-sign-out" size="small" text severity="secondary" @click="sair" />
            </header>

            <main id="conteudo" class="min-w-0 px-4 py-5 pb-24 sm:px-6 lg:px-8 lg:py-7 lg:pb-10">
                <div class="mx-auto max-w-6xl">
                    <slot />
                </div>
            </main>
        </div>

        <!-- Abas (celular) -->
        <nav class="lg:hidden fixed inset-x-0 bottom-0 z-20 grid grid-cols-2 border-t border-[var(--ava-borda)] bg-[var(--ava-painel)] pb-[env(safe-area-inset-bottom)]" aria-label="Menu">
            <Link href="/" class="aba" :class="{ ativo: ativo('/') }"><i class="pi pi-home" aria-hidden="true" />Início</Link>
            <button type="button" class="aba" :class="{ ativo: urlAtual !== '/' }" @click="listaAberta = true"><i :class="temTurmas ? 'pi pi-book' : 'pi pi-bars'" aria-hidden="true" />{{ !temTurmas ? 'Menu' : docente ? 'Turmas' : 'Disciplinas' }}</button>
        </nav>

        <Drawer v-model:visible="listaAberta" position="bottom" :header="!temTurmas ? 'Administração' : docente ? 'Minhas turmas' : 'Minhas disciplinas'" class="!h-auto">
            <nav v-if="usuario.admin" class="space-y-0.5 mb-3" aria-label="Administração">
                <Link v-for="m in menuAdmin" :key="m.url" :href="m.url" class="item-menu" :class="{ ativo: m.url === '/admin' ? urlAtual === '/admin' : ativo(m.url) }"><i :class="m.icone" aria-hidden="true" />{{ m.rotulo }}</Link>
            </nav>
            <nav class="space-y-0.5">
                <MenuTurmas v-if="temTurmas" :turmas="turmas" :url-turma="urlTurma" :ativo="ativo" :rotulo="docente ? 'Minhas turmas' : 'Disciplinas'" />
            </nav>
        </Drawer>

        <Toast position="bottom-right" />
    </div>
</template>

<style scoped>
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
.item-menu.ativo .codigo {
    color: inherit;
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
