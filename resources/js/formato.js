const fuso = 'America/Sao_Paulo';

export const diaSemana = (iso) => new Date(iso).toLocaleDateString('pt-BR', { weekday: 'short', timeZone: fuso }).replace('.', '');
export const diaMes = (iso) => new Date(iso).toLocaleDateString('pt-BR', { day: '2-digit', timeZone: fuso });
export const data = (iso) => new Date(iso).toLocaleDateString('pt-BR', { day: '2-digit', month: '2-digit', timeZone: fuso });
export const hora = (iso) => new Date(iso).toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit', timeZone: fuso }).replace(':', 'h');

export function relativo(iso) {
    const min = Math.round((Date.now() - new Date(iso)) / 60000);
    if (min < 1) return 'agora';
    if (min < 60) return `há ${min} min`;
    const h = Math.round(min / 60);
    if (h < 24) return `há ${h} h`;
    const d = Math.round(h / 24);
    return d === 1 ? 'ontem' : `há ${d} dias`;
}

export const nota = (n) => (n == null ? '–' : n.toLocaleString('pt-BR', { minimumFractionDigits: 1, maximumFractionDigits: 1 }));

export const iniciais = (nome) => nome.split(' ').filter(Boolean).map((p) => p[0]).slice(0, 2).join('').toUpperCase();

export const papelRotulo = { regente: 'Professor regente', mediador: 'Mediador pedagógico', discente: 'Discente' };

export const modalidadeRotulo = { assincrona: 'Assíncrona', sincrona: 'Síncrona', sincrona_mediada: 'Síncrona mediada' };

export const tipoIcone = {
    forum: 'pi pi-comments',
    questionario: 'pi pi-list-check',
    tarefa: 'pi pi-upload',
    encontro: 'pi pi-video',
    video: 'pi pi-play-circle',
    material: 'pi pi-file',
};

// Situação da atividade, calculada no servidor a partir do SIGAA.
export const situacaoTag = {
    entregue: { rotulo: 'Enviado', severidade: 'success' },
    pendente: { rotulo: 'Pendente', severidade: 'warn' },
    atrasada: { rotulo: 'Atrasada', severidade: 'danger' },
    nao_aberta: { rotulo: 'Ainda não aberta', severidade: 'secondary' },
    agendada: { rotulo: 'Agendado', severidade: 'info' },
    realizada: { rotulo: 'Realizado', severidade: 'secondary' },
};

export const statusTopicoTag = {
    concluida: { rotulo: 'Concluída', severidade: 'success' },
    em_andamento: { rotulo: 'Em andamento', severidade: 'warn' },
    pendencias: { rotulo: 'Com pendências', severidade: 'danger' },
    nao_aberta: { rotulo: 'Ainda não aberta', severidade: 'secondary' },
};

export const nivelTag = {
    risco: { rotulo: 'Risco', severidade: 'danger' },
    atencao: { rotulo: 'Atenção', severidade: 'warn' },
    em_dia: { rotulo: 'Em dia', severidade: 'success' },
};
