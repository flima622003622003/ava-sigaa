<script setup>
import { computed, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import Button from '@/Components/ds/Button.vue';
import { DatePicker } from '@/Components/sted/date-picker';
import InputText from '@/Components/ds/InputText.vue';
import Message from '@/Components/ds/Message.vue';
import Select from '@/Components/ds/Select.vue';
import SelectButton from '@/Components/ds/SelectButton.vue';
import BotaoLink from '@/Components/BotaoLink.vue';

const props = defineProps({ modelos: Object, blocos: Object, indicadores: Object, cursos: Array });

const hoje = new Date();
const emDias = (n) => new Date(hoje.getFullYear(), hoje.getMonth(), hoje.getDate() + n);
const iso = (d) => (d ? `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}` : null);
const copiar = (publico) => props.modelos[publico].perguntas.map((p) => ({ ...p }));

const form = useForm({
    titulo: '',
    publico: 'discentes',
    escala: props.modelos.discentes.escala,
    curso_codigo: null,
    abre_em: iso(hoje),
    fecha_em: iso(emDias(14)),
    perguntas: copiar('discentes'),
});

watch(() => form.publico, (p) => {
    form.perguntas = copiar(p);
    form.escala = props.modelos[p].escala;
});
const escalas = [{ valor: 10, rotulo: '1 a 10 (como na UAB)' }, { valor: 5, rotulo: '1 a 5 (discordo a concordo)' }];

const publicos = [{ valor: 'discentes', rotulo: 'Alunos' }, { valor: 'equipe', rotulo: 'Docentes, mediação e tutoria' }];
// Sem curso = vale para todos (o Select mostra isso como placeholder).
const opcoesCurso = props.cursos;
const opcoesBloco = computed(() => Object.entries(props.blocos)
    .filter(([b]) => (form.publico === 'discentes' ? !['interacao', 'capacitacao'].includes(b) : !['docente', 'tutoria'].includes(b)))
    .map(([valor, rotulo]) => ({ valor, rotulo })));
const opcoesIndicador = Object.entries(props.indicadores).map(([valor, nome]) => ({ valor, rotulo: `${valor} · ${nome}` }));
const tipos = [{ valor: 'escala', rotulo: 'Escala 1 a 5' }, { valor: 'texto', rotulo: 'Texto livre' }];

const incluir = () => form.perguntas.push({ id: null, bloco: 'ava', tipo: 'escala', indicador: '1.17', texto: '' });
const remover = (i) => form.perguntas.splice(i, 1);

const salvar = () => form
    .transform((d) => ({ ...d, abre_em: d.abre_em ?? null, fecha_em: d.fecha_em ?? null }))
    .post('/admin/avaliacoes');
</script>

<template>
    <Head title="Nova avaliação" />

    <nav class="text-xs text-muted-foreground mb-3" aria-label="Caminho">
        <Link href="/admin" class="text-muted-foreground">Administração</Link> / <Link href="/admin/avaliacoes" class="text-muted-foreground">Avaliação periódica</Link> / <span class="text-muted-foreground">Nova</span>
    </nav>

    <h1 class="text-2xl font-semibold tracking-tight mb-6">Nova avaliação</h1>

    <form class="space-y-6 max-w-4xl" @submit.prevent="salvar">
        <section class="painel p-5 space-y-4" aria-label="Dados da avaliação">
            <div class="space-y-1">
                <label for="titulo" class="font-medium">Título</label>
                <InputText id="titulo" v-model="form.titulo" fluid placeholder="Ex.: Avaliação do AVA e da tutoria 2027.1" :invalid="!!form.errors.titulo" />
                <Message v-if="form.errors.titulo" severity="error" size="small" variant="simple">{{ form.errors.titulo }}</Message>
            </div>
            <div class="space-y-1">
                <span id="publico-rotulo" class="font-medium block">Quem responde</span>
                <SelectButton v-model="form.publico" :options="publicos" option-label="rotulo" option-value="valor" aria-labelledby="publico-rotulo" />
            </div>
            <div class="space-y-1">
                <span id="escala-rotulo" class="font-medium block">Escala</span>
                <SelectButton v-model="form.escala" :options="escalas" option-label="rotulo" option-value="valor" aria-labelledby="escala-rotulo" />
            </div>
            <div class="grid gap-4 sm:grid-cols-3">
                <div class="space-y-1">
                    <label for="curso" class="font-medium">Curso</label>
                    <Select input-id="curso" v-model="form.curso_codigo" :options="opcoesCurso" option-label="nome" option-value="codigo" placeholder="Todos os cursos" show-clear fluid />
                </div>
                <div class="space-y-1">
                    <label id="abre-rotulo" for="abre" class="font-medium">Abre em</label>
                    <DatePicker id="abre" v-model="form.abre_em" aria-labelledby="abre-rotulo" />
                </div>
                <div class="space-y-1">
                    <label id="fecha-rotulo" for="fecha" class="font-medium">Encerra em</label>
                    <DatePicker id="fecha" v-model="form.fecha_em" aria-labelledby="fecha-rotulo" :aria-invalid="!!form.errors.fecha_em || undefined" />
                    <Message v-if="form.errors.fecha_em" severity="error" size="small" variant="simple">{{ form.errors.fecha_em }}</Message>
                </div>
            </div>
        </section>

        <section class="painel p-5 space-y-4" aria-labelledby="perguntas">
            <div>
                <h2 id="perguntas" class="font-semibold">Perguntas</h2>
                <p class="text-xs text-muted-foreground">Já vem com o modelo da STED, ligado aos indicadores. {{ form.publico === 'discentes' ? 'As perguntas dos blocos "Professor" e "Mediação pedagógica" se repetem para cada professor e cada mediador das disciplinas do aluno. Modelo baseado no formulário que a UAB já aplica.' : '' }}</p>
            </div>
            <ol class="space-y-3">
                <li v-for="(p, i) in form.perguntas" :key="i" class="rounded-lg border border-border p-3 space-y-2">
                    <div class="flex items-start gap-2">
                        <span class="numero text-muted-foreground pt-2 w-5 shrink-0">{{ i + 1 }}.</span>
                        <InputText v-model="p.texto" fluid :aria-label="`Texto da pergunta ${i + 1}`" :invalid="!!form.errors[`perguntas.${i}.texto`]" />
                        <Button icon="trash" text severity="danger" :aria-label="`Remover pergunta ${i + 1}`" @click="remover(i)" />
                    </div>
                    <!-- min-w-0 + fluid: no celular o rótulo longo encurta em vez de empurrar a página para o lado. -->
                    <div class="grid gap-2 sm:grid-cols-3 pl-7 [&>*]:min-w-0">
                        <Select v-model="p.bloco" :options="opcoesBloco" option-label="rotulo" option-value="valor" size="small" fluid :aria-label="`Bloco da pergunta ${i + 1}`" />
                        <Select v-model="p.tipo" :options="tipos" option-label="rotulo" option-value="valor" size="small" fluid :aria-label="`Tipo da pergunta ${i + 1}`" />
                        <Select v-model="p.indicador" :options="opcoesIndicador" option-label="rotulo" option-value="valor" size="small" fluid :aria-label="`Indicador da pergunta ${i + 1}`" />
                    </div>
                </li>
            </ol>
            <Button label="Incluir pergunta" icon="plus" size="small" outlined @click="incluir" />
            <Message v-if="form.errors.perguntas" severity="error" size="small" variant="simple">{{ form.errors.perguntas }}</Message>
        </section>

        <div class="flex gap-2">
            <Button type="submit" label="Criar avaliação" :loading="form.processing" />
            <BotaoLink href="/admin/avaliacoes" label="Cancelar" text severity="secondary" />
        </div>
    </form>
</template>
