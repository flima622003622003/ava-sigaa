<script setup>
import { computed, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Button from '@/Components/ds/Button.vue';
import Dialog from '@/Components/ds/Dialog.vue';
import Icone from '@/Components/ds/Icone.vue';
import Message from '@/Components/ds/Message.vue';
import Textarea from '@/Components/ds/Textarea.vue';
import BotaoLink from '@/Components/BotaoLink.vue';
import { Input } from '@/Components/ui/input';
import { RadioGroup, RadioGroupItem } from '@/Components/ui/radio-group';
import { data, hora } from '@/formato';

// O aluno entrega a tarefa e responde ao questionário aqui; o AVA grava no SIGAA. O questionário tem uma tentativa,
// por isso pede confirmação; a tarefa pode ser reenviada até o prazo ou até a nota.
const props = defineProps({
    turmaId: String,
    matricula: String,
    atividade: Object,
    // { questoes, envio: { enviado_em, texto, arquivo, respostas, correcao, nota } | null, limite_mb, extensoes }
    entrega: Object,
});

const base = `/disciplinas/${props.turmaId}/atividades/${props.atividade.id}`;
const questionario = props.atividade.tipo === 'questionario';
const envio = computed(() => props.entrega.envio);
const encerrada = new Date(props.atividade.prazo) < new Date();
const reenviando = ref(false);
const confirmar = ref(false);
const arquivoErro = ref('');
const campoArquivo = ref(0); // recria o campo depois do envio

const form = useForm({ texto: '', arquivo: null, respostas: {} });
const aberto = computed(() => !encerrada && props.atividade.situacao !== 'nao_aberta' && (!envio.value || (!questionario && reenviando.value)));
const podeReenviar = computed(() => !questionario && !encerrada && envio.value && envio.value.nota === null);
const faltam = computed(() => props.entrega.questoes.filter((q) => !String(form.respostas[q.id] ?? '').trim()).length);

function escolher(e) {
    const f = e.target.files[0] ?? null;
    arquivoErro.value = f && f.size > props.entrega.limite_mb * 1048576 ? `O arquivo passa de ${props.entrega.limite_mb} MB.` : '';
    form.arquivo = arquivoErro.value ? null : f;
    form.clearErrors('arquivo', 'texto');
}
function reenviar() {
    form.texto = envio.value.texto ?? '';
    reenviando.value = true;
}
function enviar() {
    form.transform((d) => (questionario ? { respostas: d.respostas } : { texto: d.texto, arquivo: d.arquivo }))
        .post(`${base}/entrega`, {
            preserveScroll: true,
            onSuccess: () => { reenviando.value = false; form.reset(); campoArquivo.value++; },
            onFinish: () => { confirmar.value = false; },
        });
}
const textoOpcao = (q) => q.opcoes?.find((o) => o.id === envio.value.respostas[q.id])?.texto ?? envio.value.respostas[q.id];
</script>

<template>
    <div class="space-y-4 border-t border-border pt-4">
        <div v-if="envio" class="space-y-3">
            <p class="text-sm"><Icone nome="check" class="mr-1 text-success" />Enviado em {{ data(envio.enviado_em) }}, {{ hora(envio.enviado_em) }}, e registrado no SIGAA.</p>
            <template v-if="!questionario && !reenviando">
                <p v-if="envio.texto" class="max-w-prose whitespace-pre-line text-sm">{{ envio.texto }}</p>
                <div class="flex flex-wrap gap-2 empty:hidden">
                    <BotaoLink v-if="envio.arquivo" :href="`${base}/entregas/${matricula}/arquivo`" externo :label="envio.arquivo" icon="download" size="small" severity="secondary" outlined />
                    <Button v-if="podeReenviar" label="Substituir a entrega" icon="upload" size="small" outlined @click="reenviar" />
                </div>
            </template>
            <ol v-if="questionario && envio.respostas" class="space-y-3 text-sm">
                <li v-for="(q, i) in entrega.questoes" :key="q.id" class="space-y-0.5">
                    <p class="font-medium">{{ i + 1 }}. {{ q.enunciado }}</p>
                    <p>Sua resposta: {{ textoOpcao(q) }}</p>
                    <p v-if="envio.correcao?.[q.id]" class="text-muted-foreground"><b>{{ envio.correcao[q.id].acertou ? 'Certa.' : 'Errada.' }}</b> {{ envio.correcao[q.id].comentario }}</p>
                </li>
            </ol>
            <p v-if="questionario && envio.respostas && !envio.correcao" class="text-xs text-muted-foreground">A correção de cada questão aparece depois do prazo.</p>
        </div>
        <p v-else-if="encerrada" class="text-sm text-muted-foreground">O prazo terminou e a atividade não recebe mais envios. Se precisar, fale com o professor.</p>
        <p v-else-if="atividade.situacao === 'nao_aberta'" class="text-sm text-muted-foreground">Abre em {{ data(atividade.abre) }}, {{ hora(atividade.abre) }}.</p>

        <p v-if="aberto && questionario && !entrega.questoes.length" class="text-sm text-muted-foreground">As questões ainda não foram publicadas.</p>
        <form v-else-if="aberto && questionario" class="space-y-5" @submit.prevent="confirmar = true">
            <div v-for="(q, i) in entrega.questoes" :key="q.id" class="space-y-2">
                <p :id="`q-${q.id}`" class="text-sm font-medium">{{ i + 1 }}. {{ q.enunciado }}</p>
                <RadioGroup v-if="q.opcoes" v-model="form.respostas[q.id]" :name="q.id" :aria-labelledby="`q-${q.id}`">
                    <div v-for="o in q.opcoes" :key="o.id" class="flex items-start gap-2">
                        <RadioGroupItem :id="`q-${q.id}-${o.id}`" :value="o.id" class="mt-0.5" />
                        <label :for="`q-${q.id}-${o.id}`" class="text-sm">{{ o.texto }}</label>
                    </div>
                </RadioGroup>
                <Textarea v-else v-model="form.respostas[q.id]" rows="4" maxlength="5000" :aria-labelledby="`q-${q.id}`" />
                <Message v-if="form.errors[`respostas.${q.id}`]" severity="error" size="small" variant="simple">{{ form.errors[`respostas.${q.id}`] }}</Message>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <Button type="submit" label="Enviar respostas" icon="send" :disabled="faltam > 0" />
                <span class="text-xs text-muted-foreground" aria-live="polite">{{ faltam ? `${faltam === 1 ? 'Falta 1 questão' : `Faltam ${faltam} questões`}.` : 'Tudo respondido.' }} Você envia uma única vez.</span>
            </div>
        </form>
        <form v-else-if="aberto" class="space-y-4" @submit.prevent="enviar">
            <p v-if="envio" class="text-sm text-muted-foreground">A nova entrega substitui a anterior, inclusive o arquivo.</p>
            <div class="grid gap-1">
                <label for="entrega-arquivo" class="text-sm font-medium">Arquivo</label>
                <Input id="entrega-arquivo" :key="campoArquivo" type="file" :accept="entrega.extensoes.map((e) => `.${e}`).join(',')" :aria-invalid="!!(arquivoErro || form.errors.arquivo) || undefined" aria-describedby="entrega-ajuda" @change="escolher" />
                <p id="entrega-ajuda" class="text-xs text-muted-foreground">Até {{ entrega.limite_mb }} MB: PDF, texto, planilha, apresentação, imagem, ZIP ou GeoGebra.</p>
                <Message v-if="arquivoErro || form.errors.arquivo" severity="error" size="small" variant="simple">{{ arquivoErro || form.errors.arquivo }}</Message>
            </div>
            <div class="grid gap-1">
                <label for="entrega-texto" class="text-sm font-medium">Texto ou comentário <span class="font-normal text-muted-foreground">(opcional com arquivo)</span></label>
                <Textarea id="entrega-texto" v-model="form.texto" rows="4" maxlength="20000" :invalid="!!form.errors.texto" />
                <Message v-if="form.errors.texto" severity="error" size="small" variant="simple">{{ form.errors.texto }}</Message>
            </div>
            <div class="flex flex-wrap gap-2">
                <Button type="submit" label="Enviar tarefa" icon="send" :loading="form.processing" :disabled="!!arquivoErro || (!form.arquivo && !form.texto.trim())" />
                <Button v-if="envio" label="Cancelar" text severity="secondary" @click="reenviando = false" />
            </div>
        </form>

        <Dialog v-model:visible="confirmar" header="Enviar respostas" class="w-[min(28rem,calc(100vw-2rem))]">
            <p class="text-sm">Depois de enviar, você não pode mudar as respostas.</p>
            <div class="mt-4 flex justify-end gap-2">
                <Button label="Voltar" text severity="secondary" autofocus @click="confirmar = false" />
                <Button label="Confirmar e enviar" icon="send" :loading="form.processing" @click="enviar" />
            </div>
        </Dialog>
    </div>
</template>
