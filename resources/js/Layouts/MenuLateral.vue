<script setup>
import { onUnmounted } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import {
    Sidebar, SidebarContent, SidebarFooter, SidebarGroup, SidebarGroupContent, SidebarGroupLabel, SidebarHeader, SidebarMenu,
    SidebarMenuButton, SidebarMenuItem, useSidebar,
} from '@/Components/ui/sidebar';
import Avatar from '@/Components/ds/Avatar.vue';
import Icone from '@/Components/ds/Icone.vue';
import Tag from '@/Components/ds/Tag.vue';
import Marca from '@/Components/Marca.vue';
import MenuTurmas from '@/Components/MenuTurmas.vue';
import { iniciais } from '@/formato';

// Menu lateral do design system (AppSidebar), com os links do Inertia. No celular ele abre como gaveta.
defineProps({
    principal: Array, // [{ url, rotulo, icone, n, cor }]
    admin: Array,
    turmas: Array,
    docente: Boolean,
    ativo: Function,
    urlTurma: Function,
    usuario: Object,
    papel: String,
    telaCheia: Boolean,
    ambiente: String, // aluno: painel (páginas gerais) ou sala (as disciplinas); equipe: vazio, mostra tudo
});
const { isMobile, setOpenMobile } = useSidebar();
onUnmounted(router.on('navigate', () => setOpenMobile(false)));
</script>

<template>
    <Sidebar :collapsible="telaCheia || ambiente === 'sala' ? 'offcanvas' : 'icon'" class="top-14 h-[calc(100svh-3.5rem)]!">
        <SidebarHeader v-if="isMobile" class="gap-3 border-b px-4 py-4">
            <Marca class="h-9" />
            <p class="text-sm font-semibold">Ambiente Virtual da UFMA</p>
        </SidebarHeader>
        <SidebarContent>
            <nav aria-label="Menu principal" class="contents">
                <SidebarGroup data-guia="menu" v-if="turmas.length && ambiente !== 'sala'">
                    <SidebarGroupContent>
                        <SidebarMenu>
                            <SidebarMenuItem v-for="m in principal" :key="m.url">
                                <SidebarMenuButton as-child :is-active="ativo(m.url)" :tooltip="m.rotulo">
                                    <Link :href="m.url" :aria-current="ativo(m.url) ? 'page' : undefined">
                                        <Icone :nome="m.icone" /><span>{{ m.rotulo }}</span>
                                        <Tag v-if="m.n" :severity="m.cor" class="ml-auto group-data-[collapsible=icon]:hidden">{{ m.n }}<span class="sr-only"> pendentes</span></Tag>
                                    </Link>
                                </SidebarMenuButton>
                            </SidebarMenuItem>
                        </SidebarMenu>
                    </SidebarGroupContent>
                </SidebarGroup>
                <!-- Curso › período › disciplina, em cascata. -->
                <SidebarGroup data-guia="menu" v-if="turmas.length && ambiente !== 'painel'" class="group-data-[collapsible=icon]:hidden">
                    <SidebarGroupLabel>{{ docente ? 'Minhas turmas' : 'Disciplinas' }}</SidebarGroupLabel>
                    <SidebarGroupContent><MenuTurmas :turmas="turmas" :url-turma="urlTurma" :ativo="ativo" :com-turma="docente" /></SidebarGroupContent>
                </SidebarGroup>
                <!-- Ajuda/Apoio ao estudante fica no cartão do Início (decisão de 22/10), não no menu. -->
                <SidebarGroup data-guia="menu" v-if="usuario.admin">
                    <SidebarGroupLabel>Administração</SidebarGroupLabel>
                    <SidebarGroupContent>
                        <SidebarMenu>
                            <SidebarMenuItem v-for="m in admin" :key="m.url">
                                <SidebarMenuButton as-child :is-active="ativo(m.url)" :tooltip="m.rotulo">
                                    <Link :href="m.url" :aria-current="ativo(m.url) ? 'page' : undefined"><Icone :nome="m.icone" /><span>{{ m.rotulo }}</span></Link>
                                </SidebarMenuButton>
                            </SidebarMenuItem>
                        </SidebarMenu>
                    </SidebarGroupContent>
                </SidebarGroup>
            </nav>
        </SidebarContent>
        <SidebarFooter class="border-t">
            <div class="flex items-center gap-2 p-2 text-sm group-data-[collapsible=icon]:p-0">
                <Avatar :label="iniciais(usuario.nome)" class="shrink-0" aria-hidden="true" />
                <div class="min-w-0 flex-1 leading-tight group-data-[collapsible=icon]:hidden">
                    <div class="truncate font-semibold">{{ usuario.nome }}</div>
                    <div class="text-xs text-muted-foreground">{{ papel }}</div>
                </div>
            </div>
        </SidebarFooter>
    </Sidebar>
</template>
