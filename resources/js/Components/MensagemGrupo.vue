<script setup>
import { computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Button from '@/Components/ds/Button.vue';
import Dialog from '@/Components/ds/Dialog.vue';
import Message from '@/Components/ds/Message.vue';
import { RadioGroup, RadioGroupItem } from '@/Components/ui/radio-group';
import Select from '@/Components/ds/Select.vue';
import Textarea from '@/Components/ds/Textarea.vue';
import { plural } from '@/formato';

// Mensagem em lote da mediação (ou do professor) aos alunos do seu escopo. Vira aviso no sininho de cada um.
// A contagem aqui é uma prévia; quem decide os destinatários é o servidor.
const visivel = defineModel('visivel', { type: Boolean });
const props = defineProps({
    turmaId: String,
    alunos: Array, // escopo de quem manda, com o nível (risco/atencao/em_dia)
    envios: Array, // [{id, titulo, sem_envio: [matrículas]}]
    inicial: { type: Object, default: () => ({}) }, // { destinatarios, atividade_id } ao abrir pelo resumo da tarefa
    grupo: String, // "polo Codó · subgrupo Codó 1", para dizer a quem vai
    selecionados: { type: Array, default: () => [] }, // matrículas marcadas na tabela de alunos (proposta V3)
});

const form = useForm({ destinatarios: 'todos', atividade_id: null, matriculas: [], texto: '' });
watch(visivel, (v) => {
    if (!v) return;
    form.clearErrors();
    form.destinatarios = props.selecionados.length ? 'selecionados' : props.inicial.destinatarios ?? 'todos';
    form.matriculas = [...props.selecionados];
    form.atividade_id = props.inicial.atividade_id ?? null;
});

const matriculas = computed(() => new Set(props.alunos.map((a) => a.matricula)));
const contagem = computed(() => {
    if (form.destinatarios === 'selecionados') return props.selecionados.length;
    if (form.destinatarios === 'atencao') return props.alunos.filter((a) => a.nivel !== 'em_dia').length;
    if (form.destinatarios === 'sem_envio') return (props.envios.find((e) => e.id === form.atividade_id)?.sem_envio ?? []).filter((m) => matriculas.value.has(m)).length;
    return props.alunos.length;
});
// "Atenção ou Risco" só quando a tela tem a situação dos alunos (na página da atividade não tem).
const opcoes = computed(() => [
    props.selecionados.length && { valor: 'selecionados', rotulo: `Os selecionados na tabela (${props.selecionados.length})` },
    { valor: 'todos', rotulo: 'Todos os meus alunos' },
    props.alunos.some((a) => a.nivel) && { valor: 'atencao', rotulo: 'Quem está em Atenção ou Risco' },
    { valor: 'sem_envio', rotulo: 'Quem não enviou uma atividade' },
].filter(Boolean));
const enviar = () => form.post(`/turmas/${props.turmaId}/mensagens`, { preserveScroll: true, onSuccess: () => { form.reset(); visivel.value = false; } });
</script>

<template>
    <Dialog v-model:visible="visivel" header="Mensagem aos alunos" class="w-[min(32rem,calc(100vw-2rem))]">
        <form class="space-y-4" @submit.prevent="enviar">
            <fieldset class="space-y-2">
                <legend class="text-sm font-medium mb-1">Para quem<template v-if="grupo"> <span class="font-normal text-muted-foreground">({{ grupo }})</span></template></legend>
                <RadioGroup v-model="form.destinatarios" name="destinatarios" aria-label="Para quem">
                    <div v-for="o in opcoes" :key="o.valor" class="flex items-center gap-2">
                        <RadioGroupItem :id="`dest-${o.valor}`" :value="o.valor" />
                        <label :for="`dest-${o.valor}`" class="text-sm">{{ o.rotulo }}</label>
                    </div>
                </RadioGroup>
                <div v-if="form.destinatarios === 'sem_envio'" class="pl-7 grid gap-1">
                    <label for="dest-atividade" class="text-xs text-muted-foreground">Atividade</label>
                    <Select input-id="dest-atividade" v-model="form.atividade_id" :options="envios" option-label="titulo" option-value="id" placeholder="Escolha a atividade" size="small" fluid :invalid="!!form.errors.atividade_id" />
                    <Message v-if="form.errors.atividade_id" severity="error" size="small" variant="simple">{{ form.errors.atividade_id }}</Message>
                </div>
            </fieldset>
            <p class="text-sm" aria-live="polite"><b class="numero">{{ contagem }}</b> {{ contagem === 1 ? 'aluno recebe' : 'alunos recebem' }} esta mensagem no sininho do AVA.</p>
            <Message v-if="form.errors.destinatarios" severity="error" size="small" variant="simple">{{ form.errors.destinatarios }}</Message>

            <div class="grid gap-1">
                <label for="msg-texto" class="text-sm font-medium">Mensagem</label>
                <Textarea id="msg-texto" v-model="form.texto" rows="4" fluid autofocus maxlength="2000" :invalid="!!form.errors.texto" :aria-describedby="form.errors.texto ? 'msg-erro' : undefined" />
                <Message v-if="form.errors.texto" id="msg-erro" severity="error" size="small" variant="simple">{{ form.errors.texto }}</Message>
            </div>

            <div class="flex justify-end gap-2">
                <Button label="Cancelar" text severity="secondary" @click="visivel = false" />
                <Button type="submit" :label="contagem ? `Enviar a ${plural(contagem, 'aluno', 'alunos')}` : 'Enviar'" icon="send" :disabled="!contagem || (form.destinatarios === 'sem_envio' && !form.atividade_id)" :loading="form.processing" />
            </div>
        </form>
    </Dialog>
</template>
