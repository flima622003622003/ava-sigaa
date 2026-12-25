const fuso = 'America/Sao_Paulo';

// "2026-10-20" sozinho é meia-noite UTC (dia anterior em Brasília); meio-dia evita o deslize.
const quando = (iso) => new Date(/^\d{4}-\d{2}-\d{2}$/.test(iso) ? `${iso}T12:00:00` : iso);

export const diaSemana = (iso) => quando(iso).toLocaleDateString('pt-BR', { weekday: 'short', timeZone: fuso }).replace('.', '');
export const mesCurto = (iso) => quando(iso).toLocaleDateString('pt-BR', { month: 'short', timeZone: fuso }).replace('.', '');
export const dataExtenso = (iso) => quando(iso).toLocaleDateString('pt-BR', { weekday: 'long', day: 'numeric', month: 'long', timeZone: fuso });
export const diaMes = (iso) => quando(iso).toLocaleDateString('pt-BR', { day: '2-digit', timeZone: fuso });
export const data = (iso) => quando(iso).toLocaleDateString('pt-BR', { day: '2-digit', month: '2-digit', timeZone: fuso });
export const hora = (iso) => quando(iso).toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit', timeZone: fuso }).replace(':', 'h');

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

// "1 entrega atrasada" / "3 entregas atrasadas", sem "(s)".
export const plural = (n, um, varios) => `${n} ${n === 1 ? um : varios}`;

// Sem as marcas invisíveis do de-para com o SIGAA (destaqueSigaa.js).
// Rolagem suave respeita "reduzir movimento" do sistema.
export const rolagem = () => (window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth');

export const iniciais =(nome) => nome.replace(/[⁡⁢]/g, '').split(' ').filter(Boolean).map((p) => p[0]).slice(0, 2).join('').toUpperCase();

// Rótulo padrão; nas telas de turma vale o nome configurado para o curso (papel_rotulo).
export const papelRotulo = {
    regente: 'Professor',
    mediador: 'Mediador pedagógico',
    acompanhamento: 'Acompanhamento',
    interprete: 'Intérprete de Libras',
    monitoria: 'Monitoria',
    discente: 'Discente',
    admin: 'Administração',
};

// Fundo e texto do avatar, sempre em pares do design system.
export const papelCor = {
    mediador: 'bg-info text-info-foreground',
    acompanhamento: 'bg-accent text-accent-foreground',
    interprete: 'bg-warning text-warning-foreground',
    monitoria: 'bg-success text-success-foreground',
    discente: 'bg-muted text-foreground',
    admin: 'bg-foreground text-background',
};

// Escala da avaliação periódica (5 ou 10 pontos); 0 = não se aplica.
export const opcoesEscala = (max) =>
    max === 5
        ? [
              { valor: 1, rotulo: 'Discordo totalmente' },
              { valor: 2, rotulo: 'Discordo' },
              { valor: 3, rotulo: 'Nem concordo nem discordo' },
              { valor: 4, rotulo: 'Concordo' },
              { valor: 5, rotulo: 'Concordo totalmente' },
          ]
        : Array.from({ length: max }, (_, i) => ({ valor: i + 1, rotulo: String(i + 1) }));

export const tipoAvaliacao = { regular: null, reposicao: 'Reposição', final: 'Final' };

export const modalidadeRotulo = { assincrona: 'Assíncrona', sincrona: 'Síncrona', sincrona_mediada: 'Síncrona mediada', presencial: 'Presencial no polo' };
// Na proposta V3, assíncrona é azul (c-info) e as síncronas ficam neutras (c-mute).
export const modalidadeSeveridade = { assincrona: 'info', sincrona: 'secondary', sincrona_mediada: 'secondary', presencial: 'secondary' };

export const tipoOfertaRotulo = { presencial: 'Presencial com carga a distância', ead: 'A distância (UAB)' };

// Escala da avaliação periódica; 0 = não se aplica.
export const statusAcao = {
    planejada: { rotulo: 'Planejada', severidade: 'secondary' },
    em_andamento: { rotulo: 'Em andamento', severidade: 'warn' },
    concluida: { rotulo: 'Concluída', severidade: 'success' },
};

export const situacaoCiclo = {
    aberto: { rotulo: 'Aberto', severidade: 'success' },
    agendado: { rotulo: 'Agendado', severidade: 'info' },
    encerrado: { rotulo: 'Encerrado', severidade: 'secondary' },
};

export const tipoIcone = {
    forum: 'comments',
    questionario: 'list-check',
    tarefa: 'upload',
    encontro: 'video',
    video: 'play-circle',
    material: 'file',
};

// Nome do tipo de item, para leitor de tela e para "Próximo: fórum, …".
export const tipoRotulo = { forum: 'Fórum', questionario: 'Questionário', tarefa: 'Tarefa', encontro: 'Aula ou encontro', video: 'Vídeo', material: 'Material' };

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
    em_andamento: { rotulo: 'Em andamento', severidade: 'info' },
    pendencias: { rotulo: 'Com pendências', severidade: 'danger' },
    nao_aberta: { rotulo: 'Ainda não aberta', severidade: 'secondary' },
};

export const nivelTag = {
    risco: { rotulo: 'Risco', severidade: 'danger' },
    atencao: { rotulo: 'Atenção', severidade: 'warn' },
    em_dia: { rotulo: 'Em dia', severidade: 'success' },
};
