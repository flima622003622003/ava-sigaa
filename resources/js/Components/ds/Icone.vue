<script setup>
import { computed } from 'vue';
import {
    ArrowLeft, ArrowRight, Bell, Book, Briefcase, Calendar, ChartColumn, Check, ChevronDown, ChevronRight, Circle, CircleCheck,
    CircleExclamationPoint, CirclePlay, CircleQuestionMark, CircleX, ClipboardList, Clock, Download, ExternalLink, Eye, File, FileCheck, FilePenLine,
    Flag, Folder, FunnelX, Globe, Heart, House, Info, Key, Link, List, ListChecks, LockKeyhole, LogOut, Mail, MapPin, MessageCircle,
    MessagesSquare, Minus, Moon, Network, Pencil, Play, Plus, Printer, Reply, Search, Send, Shield, Sparkles, Star, Sun, TextAlignStart,
    Trash, TriangleExclamationPoint, Undo2, Upload, Users, Video, X,
} from '@lucide/vue';

// Ícones Lucide (padrão do design system STED) pelo nome. Ícone novo: importe acima e inclua no mapa.
const icones = {
    'arrow-left': ArrowLeft, 'arrow-right': ArrowRight, bell: Bell, book: Book, briefcase: Briefcase, calendar: Calendar, 'chart-bar': ChartColumn,
    check: Check, 'chevron-down': ChevronDown, 'chevron-right': ChevronRight, circle: Circle, 'check-circle': CircleCheck,
    'exclamation-circle': CircleExclamationPoint, 'play-circle': CirclePlay, 'times-circle': CircleX, clipboard: ClipboardList, clock: Clock,
    download: Download, 'external-link': ExternalLink, eye: Eye, file: File, 'file-check': FileCheck, 'file-edit': FilePenLine, flag: Flag,
    folder: Folder, 'filter-slash': FunnelX, globe: Globe, heart: Heart, home: House, 'info-circle': Info, key: Key, link: Link, list: List,
    'list-check': ListChecks, lock: LockKeyhole, 'sign-out': LogOut, envelope: Mail, 'map-marker': MapPin, comment: MessageCircle,
    comments: MessagesSquare, minus: Minus, moon: Moon, sitemap: Network, pencil: Pencil, play: Play, plus: Plus, print: Printer, question: CircleQuestionMark, reply: Reply,
    search: Search, send: Send, shield: Shield, sparkles: Sparkles, star: Star, sun: Sun, 'align-left': TextAlignStart, trash: Trash,
    'exclamation-triangle': TriangleExclamationPoint, undo: Undo2, upload: Upload, users: Users, video: Video, times: X,
};

const props = defineProps({ nome: String });
// Os links de apoio gravados no banco guardam o nome com o prefixo "pi pi-"; ele é ignorado.
const icone = computed(() => icones[props.nome?.replace(/^pi pi-/, '')] ?? Link);
</script>

<template>
    <component :is="icone" class="icone" aria-hidden="true" />
</template>
