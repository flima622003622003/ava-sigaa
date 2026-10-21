<script setup>
import { computed, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import Button from 'primevue/button';
import InputNumber from 'primevue/inputnumber';
import InputText from 'primevue/inputtext';
import Message from 'primevue/message';
import SelectButton from 'primevue/selectbutton';
import ToggleSwitch from 'primevue/toggleswitch';
import { tipoOfertaRotulo } from '@/formato';
import BotaoLink from '@/Components/BotaoLink.vue';

const props = defineProps({ curso: Object, oferta: Object, padroes: Object, turmas_sigaa: Array });

const campos = ['percentual_ead', 'polos', 'grupos_atividade', 'atencao_frequencia', 'atencao_atrasadas', 'prazo_resposta_horas'];
const form = useForm({
    tipo_oferta: props.oferta.tipo_oferta,
    ...Object.fromEntries(campos.map((c) => [c, props.oferta[c]])),
    rotulos: { regente: props.oferta.rotulos.regente, mediador: props.oferta.rotulos.mediador, apoio_polo: props.oferta.rotulos.apoio_polo },
});

const tipos = Object.entries(tipoOfertaRotulo).map(([valor, rotulo]) => ({ valor, rotulo }));

// Ao trocar o tipo, o que ainda estava no padrão antigo passa para o padrão novo.
watch(() => form.tipo_oferta, (novo, antigo) => {
    if (!novo || !antigo) return;
    const [de, para] = [props.padroes[antigo], props.padroes[novo]];
    campos.forEach((c) => { if (form[c] === de[c]) form[c] = para[c]; });
    Object.keys(form.rotulos).forEach((p) => { if (form.rotulos[p] === de.rotulos[p]) form.rotulos[p] = para.rotulos[p]; });
});

const cargaAtual = computed(() => {
    const total = props.turmas_sigaa.reduce((s, t) => s + t.ch_total, 0);
    return total ? Math.round((100 * props.turmas_sigaa.reduce((s, t) => s + t.ch_distancia, 0)) / total) : 0;
});

const salvar = () => form.put(`/admin/cursos/${props.curso.codigo}`);
const restaurar = () => router.delete(`/admin/cursos/${props.curso.codigo}`);
</script>

<template>
    <Head :title="`Configurar ${curso.nome}`" />

    <nav class="text-xs texto-3 mb-3" aria-label="Caminho"><Link href="/admin" class="texto-3">Administração</Link> / <span class="texto-2">{{ curso.nome }}</span></nav>

    <header class="mb-6 space-y-1">
        <h1 class="text-2xl font-semibold tracking-tight">{{ curso.nome }}</h1>
        <p class="texto-3">
            <span class="codigo">{{ curso.codigo }}</span> · no SIGAA: {{ curso.modalidade === 'ead' ? 'curso a distância' : 'curso presencial' }}
            · {{ oferta.configurado ? 'configuração própria' : 'usando o padrão do tipo de oferta' }}
        </p>
    </header>

    <form class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_18rem] items-start" @submit.prevent="salvar">
        <div class="space-y-6 min-w-0">
            <section class="painel p-5 space-y-4" aria-labelledby="tipo">
                <div>
                    <h2 id="tipo" class="font-semibold">Tipo de oferta</h2>
                    <p class="text-xs texto-3">Define os papéis da equipe, os polos e os critérios padrão. O mesmo AVA atende os dois tipos.</p>
                </div>
                <SelectButton v-model="form.tipo_oferta" :options="tipos" option-label="rotulo" option-value="valor" :allow-empty="false" aria-label="Tipo de oferta" />
                <div v-if="form.tipo_oferta === 'presencial'" class="space-y-1 max-w-xs">
                    <label for="percentual" class="font-medium">Limite de carga a distância no PPC (%)</label>
                    <InputNumber input-id="percentual" v-model="form.percentual_ead" :min="0" :max="100" suffix="%" fluid :invalid="!!form.errors.percentual_ead" />
                    <p class="text-xs texto-3">Hoje as turmas do período somam {{ cargaAtual }}% a distância. O Decreto 12.456/2025 trata desse limite para cursos presenciais.</p>
                    <Message v-if="form.errors.percentual_ead" severity="error" size="small" variant="simple">{{ form.errors.percentual_ead }}</Message>
                </div>
                <label class="flex items-center gap-3">
                    <ToggleSwitch v-model="form.polos" input-id="polos" />
                    <span><span class="font-medium">Usa polos</span><span class="block text-xs texto-3">Mostra o polo do aluno, o tutor presencial e o filtro por polo para a equipe.</span></span>
                </label>
                <label class="flex items-center gap-3">
                    <ToggleSwitch v-model="form.grupos_atividade" input-id="grupos-atividade" />
                    <span><span class="font-medium">Usa grupos de atividade</span><span class="block text-xs texto-3">Mostra as equipes que o professor monta no SIGAA para trabalhos em grupo. Padrão: ligado na EaD; no presencial, o curso decide. Desligado, a turma aparece toda junta.</span></span>
                </label>
            </section>

            <section class="painel p-5 space-y-4" aria-labelledby="papeis">
                <div>
                    <h2 id="papeis" class="font-semibold">Nome dos papéis</h2>
                    <p class="text-xs texto-3">Como cada papel aparece para alunos e equipe neste curso. Quem ocupa cada papel vem do SIGAA.</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="space-y-1">
                        <label for="r-regente" class="font-medium">Responsável pela disciplina</label>
                        <InputText id="r-regente" v-model="form.rotulos.regente" fluid :invalid="!!form.errors['rotulos.regente']" />
                        <p class="text-xs texto-3">Lança as notas.</p>
                    </div>
                    <div class="space-y-1">
                        <label for="r-mediador" class="font-medium">Mediação a distância</label>
                        <InputText id="r-mediador" v-model="form.rotulos.mediador" fluid :invalid="!!form.errors['rotulos.mediador']" />
                        <p class="text-xs texto-3">Responde dúvidas e acompanha os alunos.</p>
                    </div>
                    <div v-if="form.polos" class="space-y-1">
                        <label for="r-tutor" class="font-medium">Apoio no polo</label>
                        <InputText id="r-tutor" v-model="form.rotulos.apoio_polo" fluid :invalid="!!form.errors['rotulos.apoio_polo']" />
                        <p class="text-xs texto-3">Encontros presenciais no polo.</p>
                    </div>
                </div>
                <Message v-if="Object.keys(form.errors).some((k) => k.startsWith('rotulos'))" severity="error" size="small" variant="simple">Dê um nome a cada papel.</Message>
            </section>

            <section class="painel p-5 space-y-4" aria-labelledby="criterios">
                <div>
                    <h2 id="criterios" class="font-semibold">Acompanhamento</h2>
                    <p class="text-xs texto-3">Quando um aluno aparece como "precisa de atenção" para a equipe, e a meta de resposta às dúvidas.</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="space-y-1">
                        <label for="freq" class="font-medium">Frequência abaixo de</label>
                        <InputNumber input-id="freq" v-model="form.atencao_frequencia" :min="50" :max="100" suffix="%" fluid />
                    </div>
                    <div class="space-y-1">
                        <label for="atrasos" class="font-medium">Entregas atrasadas a partir de</label>
                        <InputNumber input-id="atrasos" v-model="form.atencao_atrasadas" :min="1" :max="20" fluid />
                    </div>
                    <div class="space-y-1">
                        <label for="prazo" class="font-medium">Responder dúvidas em até</label>
                        <InputNumber input-id="prazo" v-model="form.prazo_resposta_horas" :min="1" :max="240" suffix=" h" fluid />
                    </div>
                </div>
            </section>

            <div class="flex flex-wrap gap-2">
                <Button type="submit" label="Salvar configuração" :loading="form.processing" />
                <BotaoLink href="/admin" label="Cancelar" text severity="secondary" />
                <Button v-if="oferta.configurado" label="Voltar ao padrão" text severity="secondary" class="ml-auto" @click="restaurar" />
            </div>
        </div>

        <aside class="painel p-4 space-y-3" aria-labelledby="turmas">
            <h2 id="turmas" class="font-semibold">Turmas no SIGAA</h2>
            <ul class="divisoria text-sm">
                <li v-for="t in turmas_sigaa" :key="t.codigo" class="py-2">
                    <div class="font-medium">{{ t.nome }}</div>
                    <div class="text-xs texto-3"><span class="codigo">{{ t.codigo }}</span> · {{ t.ch_total }} h, {{ t.ch_distancia }} h a distância</div>
                </li>
            </ul>
            <p class="text-xs texto-3">Para mudar turmas, carga horária ou equipe, use o SIGAA.</p>
        </aside>
    </form>
</template>
