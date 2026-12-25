<script setup>
import { computed, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Button from '@/Components/ds/Button.vue';
import Message from '@/Components/ds/Message.vue';
import Textarea from '@/Components/ds/Textarea.vue';
import Pessoa from '@/Components/Pessoa.vue';
import { relativo } from '@/formato';

// Conversa da equipe da turma, fora da vista dos alunos (registro da interação, IACG 2.15).
const props = defineProps({ mensagens: Array, acao: String, equipe: { type: Array, default: () => [] } });

const fios = computed(() => props.mensagens
    .filter((m) => !m.resposta_a)
    .map((m) => ({ ...m, respostas: props.mensagens.filter((r) => r.resposta_a === m.id) }))
    .reverse());

const respondendo = ref(null);
const nova = useForm({ texto: '', resposta_a: null });
const resposta = useForm({ texto: '', resposta_a: null });

const enviar = () => nova.post(props.acao, { preserveScroll: true, onSuccess: () => nova.reset() });
const responder = (fio) => {
    resposta.resposta_a = fio.id;
    resposta.post(props.acao, { preserveScroll: true, onSuccess: () => { resposta.reset(); respondendo.value = null; } });
};
</script>

<template>
    <section v-if="equipe.length" class="painel p-5 mb-4" aria-labelledby="equipe-turma">
        <h2 id="equipe-turma" class="font-semibold mb-3">Equipe da turma</h2>
        <ul class="grid gap-x-6 gap-y-3 sm:grid-cols-2 lg:grid-cols-3">
            <li v-for="p in equipe" :key="p.login"><Pessoa :nome="p.nome" :papel="p.papel" :rotulo="p.polo ? `${p.papel_rotulo} · polo ${p.polo}` : p.papel_rotulo" /></li>
        </ul>
    </section>

    <section class="painel p-5 space-y-4" aria-labelledby="conversa-equipe">
        <div>
            <h2 id="conversa-equipe" class="font-semibold">Conversa da equipe</h2>
            <p class="text-xs text-muted-foreground max-w-prose">Os alunos não veem. Fica registrada no AVA como evidência da interação da equipe.</p>
        </div>

        <form class="space-y-2" @submit.prevent="enviar">
            <label for="msg-equipe" class="sr-only">Nova mensagem para a equipe</label>
            <Textarea id="msg-equipe" v-model="nova.texto" rows="2" fluid placeholder="Combine encaminhamentos, avise sobre alunos, peça apoio..." :invalid="!!nova.errors.texto" />
            <Message v-if="nova.errors.texto" severity="error" size="small" variant="simple">{{ nova.errors.texto }}</Message>
            <Button type="submit" label="Enviar à equipe" size="small" :loading="nova.processing" />
        </form>

        <ul v-if="fios.length" class="divisoria">
            <li v-for="f in fios" :key="f.id" class="py-4 space-y-2">
                <div class="flex flex-wrap items-center gap-2"><Pessoa :nome="f.autor_nome" :rotulo="f.autor_papel" pequeno /><span class="text-xs text-muted-foreground">· {{ relativo(f.created_at) }}</span></div>
                <p class="text-muted-foreground pl-9 max-w-prose">{{ f.texto }}</p>
                <ul v-if="f.respostas.length" class="ml-9 space-y-3 border-l-2 border-border pl-4">
                    <li v-for="r in f.respostas" :key="r.id" class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2"><Pessoa :nome="r.autor_nome" :rotulo="r.autor_papel" pequeno /><span class="text-xs text-muted-foreground">· {{ relativo(r.created_at) }}</span></div>
                        <p class="text-muted-foreground pl-9 max-w-prose">{{ r.texto }}</p>
                    </li>
                </ul>
                <div class="pl-9">
                    <Button v-if="respondendo !== f.id" label="Responder" :aria-label="`Responder a ${f.autor_nome}`" size="small" text @click="respondendo = f.id; resposta.clearErrors()" />
                    <form v-else class="space-y-2" @submit.prevent="responder(f)">
                        <label :for="`resp-${f.id}`" class="sr-only">Resposta</label>
                        <Textarea :id="`resp-${f.id}`" v-model="resposta.texto" rows="2" fluid :invalid="!!resposta.errors.texto" />
                        <Message v-if="resposta.errors.texto" severity="error" size="small" variant="simple">{{ resposta.errors.texto }}</Message>
                        <div class="flex gap-2">
                            <Button type="submit" label="Responder" size="small" :loading="resposta.processing" />
                            <Button label="Cancelar" size="small" text severity="secondary" @click="respondendo = null" />
                        </div>
                    </form>
                </div>
            </li>
        </ul>
        <p v-else class="py-4 text-center text-muted-foreground">Nenhuma mensagem da equipe ainda.</p>
    </section>
</template>
