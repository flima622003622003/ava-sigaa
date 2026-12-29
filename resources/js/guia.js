// Guia da tela: o que cada parte faz, por página do Inertia. A numeração é calculada na hora, de cima para baixo, só com o que está visível.
// Alvo: seletor CSS, ou "texto:Rótulo" para o primeiro botão ou link com esse começo. Com "h:id", aponta o painel que tem esse título.
const casca = {
    aluno: [
        ['.ambientes', 'Meu painel e Sala de Aula', 'Troca entre os dois ambientes: tudo o que é seu ou uma disciplina.'],
        ['header [aria-label^="Avisos"], header [aria-label*="aviso"]', 'Avisos', 'Mostra as novidades: notas, respostas e prazos.'],
        ['[data-guia="menu"]', 'Menu', 'Leva às outras páginas. Na Sala de Aula, troca de disciplina.'],
    ],
    equipe: [
        ['header [aria-label^="Avisos"], header [aria-label*="aviso"]', 'Avisos', 'Mostra as novidades das suas turmas.'],
        ['[data-guia="menu"]', 'Menu', 'Leva ao que espera resposta e às suas turmas.'],
    ],
    admin: [
        ['[data-guia="menu"]', 'Menu da administração', 'Reúne cursos, papéis, avaliações, login e e-mail.'],
    ],
};

const trocarDisciplina = ['.seletor', 'Disciplina', 'Mostra em qual você está. Tocar no nome abre a lista das outras.'];
const opcoesDisciplina = ['.opcoes', 'Opções da disciplina', 'Abre as aulas, as notas e a frequência, ou os dados da disciplina.'];

const paginas = {
    'Aluno/Inicio': [
        ['#busca', 'Busca', 'Encontra aula, material ou atividade pelo título.'],
        ['h:semana', 'Para esta semana', 'Lista o que vence, de todas as disciplinas. Clicar abre a atividade.'],
        ['h:disciplinas', 'Minhas disciplinas', 'Mostra suas entregas e a frequência em cada uma.'],
        ['h:avisos', 'Avisos recentes', 'Traz o que os professores publicaram.'],
        ['h:apoio', 'Apoio ao estudante', 'Leva aos serviços de apoio da UFMA.'],
        ['h:avaliar', 'Avaliação do AVA', 'Abre a pesquisa do semestre e mostra o que já mudou.'],
    ],
    'Aluno/Agenda': [
        ['main [aria-label="Disciplina"]', 'Filtro por disciplina', 'Mostra os prazos de uma disciplina só.'],
        ['main section.painel', 'Semana', 'Agrupa os prazos por semana, do mais próximo ao mais distante.'],
    ],
    'Aluno/Notas': [
        ['main section .painel:first-child', 'Notas da disciplina', 'Mostra as avaliações e as notas registradas no SIGAA.'],
        ['main section .painel:last-child', 'Frequência', 'Mostra o seu percentual na disciplina.'],
    ],
    'Aluno/Avisos': [
        ['h:noticias', 'Avisos das disciplinas', 'Lista o que os professores publicaram para a turma.'],
        ['h:para-voce', 'Para você', 'Lista os avisos que o AVA enviou só para você.'],
    ],
    'Aluno/Apoio': [['main ul.painel', 'Serviços de apoio', 'Cada link abre o serviço em outra aba.']],
    'Avaliacao/Responder': [
        ['h:mudou', 'O que já mudou', 'Mostra as melhorias feitas a partir das respostas anteriores.'],
        ['main form section.painel', 'Perguntas', 'Dê uma nota para cada frase.'],
        ['h:b-disciplinas', 'Professores e mediação', 'Avalie a equipe de cada disciplina.'],
        ['h:b-aberta', 'Comentário', 'Escreva o que quiser acrescentar.'],
        ['texto:Enviar avaliação', 'Enviar avaliação', 'Envia as suas respostas.'],
    ],
    Busca: [
        ['#busca-pagina', 'Busca', 'Digite parte do título e tecle Enter.'],
        ['main ul.painel', 'Resultados', 'Clicar abre a aula, o material ou a atividade.'],
    ],
    'Disciplina/Show': [
        trocarDisciplina,
        opcoesDisciplina,
        ['h:avaliacoes', 'Avaliações', 'Mostra como cada nota é formada e o comentário do professor.'],
        ['h:freq', 'Frequência', 'Mostra o percentual e o registro de cada aula.'],
        ['h:equipe', 'Quem acompanha a turma', 'Mostra o professor e a mediação, com o papel de cada um.'],
        ['texto:Tirar dúvida', 'Tirar dúvida', 'Abre o espaço de dúvidas da aula.'],
        ['texto:h2:Ementa', 'Ementa e objetivos', 'Mostra o plano de curso cadastrado no SIGAA.'],
        ['texto:h2:Bibliografia básica', 'Bibliografia', 'Lista a básica e a complementar.'],
        ['h:titulo-alunos', 'Participantes', 'Lista os colegas da turma.'],
    ],
    'SalaDeAula/Show': [
        trocarDisciplina,
        opcoesDisciplina,
        ['texto:Anterior, texto:Unidade anterior', 'Anterior', 'Volta ao item anterior da unidade.'],
        ['main [aria-label^="Próxim"], texto:Próxima', 'Próxima', 'Passa para o próximo vídeo, material ou atividade.'],
        ['main .aspect-video, main [aria-label="Atividade aberta"]', 'Conteúdo da aula', 'Mostra o vídeo, o material ou a atividade escolhida.'],
        ['texto:Marcar como feito, texto:Feito', 'Marcar como feito', 'Registra que o item foi concluído.'],
        ['texto:Transcrição, texto:Ocultar transcrição', 'Transcrição', 'Abre o texto do vídeo.'],
        ['texto:h2:Sobre esta unidade', 'Sobre esta unidade', 'Explica o tema e o que se vai aprender.'],
        ['h:atividades-aula', 'Atividades desta unidade', 'Lista as atividades e leva aos envios.'],
        ['h:duvidas-titulo', 'Dúvidas', 'Perguntas dos alunos e respostas do professor ou da mediação.'],
        ['h:roteiro', 'Aulas e atividades', 'Lista as unidades, com o que foi entregue, está pendente ou bloqueado.'],
    ],
    'ForumAvaliativo/Show': [
        trocarDisciplina,
        opcoesDisciplina,
        ['h:forum-titulo', 'Conversa', 'Reúne as postagens e as respostas de quem participa.'],
        ['texto:Responder', 'Responder', 'Responde à postagem de um colega.'],
        ['texto:Publicar', 'Publicar', 'Envia a sua postagem ao fórum.'],
    ],
    'Participantes/Index': [
        ['#busca-participante', 'Busca', 'Encontra um aluno pelo nome.'],
        ['h:titulo-alunos', 'Alunos', 'Lista quem está na turma.'],
    ],
    'Docente/Inicio': [
        ['h:avaliacao-equipe', 'Avaliação da equipe', 'Abre a pesquisa para professores e mediação.'],
        ['h:minhas-turmas', 'Minhas turmas', 'Mostra as turmas do SIGAA. Clicar abre o acompanhamento.'],
    ],
    'Docente/Correcoes': [
        ['main section.painel', 'Atividade para corrigir', 'Mostra a turma e quantas entregas esperam nota.'],
        ['texto:Dar notas, texto:Ver envios', 'Dar notas ou ver envios', 'Abre as entregas dos alunos.'],
    ],
    'Docente/Duvidas': [['main ul.painel', 'Fila de dúvidas', 'Reúne as perguntas sem resposta de todas as turmas.']],
    'Docente/Atividade': [
        ['texto:Abrir o fórum', 'Abrir o fórum', 'Mostra a conversa dos alunos.'],
        ['texto:Abrir no SIGAA', 'Abrir no SIGAA', 'Leva à atividade na Turma Virtual.'],
        ['h:dar-notas', 'Notas da atividade', 'Digite a nota e o comentário. Ao confirmar, vão para o SIGAA.'],
        ['h:lista-envios', 'Alunos', 'Mostra quem enviou e abre o arquivo de cada um.'],
        ['texto:Lembrar quem não enviou', 'Lembrar quem não enviou', 'Manda uma mensagem só a quem ainda não entregou.'],
    ],
    'Docente/Turma': [
        ['texto:Aviso à turma', 'Aviso à turma', 'Envia uma mensagem a todos os alunos.'],
        ['texto:Editar conteúdo no SIGAA', 'Editar conteúdo no SIGAA', 'Abre a Turma Virtual, onde aulas e atividades são montadas.'],
        ['main [role="tablist"]', 'Opções da turma', 'Separa correções, dúvidas, presença, notas e liberação.'],
        ['h:alunos-titulo', 'Situação de cada aluno', 'Mostra entregas, frequência e notas, com quem precisa de atenção primeiro.'],
        ['h:fila-titulo', 'Dúvidas sem resposta', 'Fila da turma. Quem responde primeiro tira a dúvida da lista.'],
        ['h:envios-titulo', 'Envios por atividade', 'Mostra quantos alunos entregaram cada atividade.'],
        ['texto:Dar notas', 'Dar notas', 'Abre as entregas da atividade para corrigir.'],
        ['h:titulo-alunos', 'Participantes', 'Lista os alunos da turma.'],
        ['h:encontros-titulo', 'Aulas on-line e encontros', 'Registra no SIGAA quem esteve presente.'],
        ['[role="tabpanel"][data-state="active"] div.painel table', 'Tabela', 'Mostra os dados de cada aluno nesta opção.'],
        ['h:pesos-titulo', 'Pesos das atividades', 'Define quanto cada atividade conta na frequência da EaD.'],
        ['h:freq-alunos-titulo', 'Frequência dos alunos', 'Mostra o percentual pelo que cada um concluiu.'],
        ['texto:Registrar no SIGAA', 'Registrar no SIGAA', 'Grava o percentual no SIGAA, depois de uma confirmação.'],
        ['texto:Definir regra, texto:Alterar', 'Regra de liberação', 'Define quando a unidade ou a atividade abre para o aluno.'],
        ['h:equipe-turma', 'Equipe da turma', 'Mostra quem atua na turma e em que papel.'],
        ['h:conversa-equipe', 'Conversa da equipe', 'Troca de mensagens que os alunos não veem.'],
    ],
    'Admin/Inicio': [
        ['main section[aria-label="Resumo"]', 'Resumo', 'Conta cursos, avaliações abertas e ações de melhoria.'],
        ['main [aria-labelledby="cursos"] .painel', 'Cursos', 'Mostra o tipo de oferta, a carga a distância e os papéis.'],
        ['texto:Configurar', 'Configurar', 'Ajusta papéis e critérios do curso.'],
        ['h:acoes', 'Ações de melhoria', 'Lista o que falta fazer.'],
        ['h:evidencias', 'Evidências para o INEP', 'Diz quais indicadores o painel ajuda a comprovar.'],
    ],
    'Admin/Equipe': [
        ['texto:Vincular pessoa', 'Vincular pessoa', 'Dá a alguém um papel em um curso.'],
        ['main section.painel', 'Equipe do curso', 'Mostra quem está vinculado e permite remover.'],
    ],
    'Admin/Papeis': [
        ['texto:Novo papel', 'Novo papel', 'Cria um papel com as permissões que você escolher.'],
        ['main nav.painel', 'Papéis', 'Escolha qual papel ver ou mudar.'],
        ['main form.painel', 'Permissões', 'Define o que esse papel pode fazer.'],
    ],
    'Admin/VerComoAluno': [
        ['#busca-pessoa', 'Buscar pessoa', 'Procura por nome, login ou matrícula.'],
        ['texto:Ver como', 'Ver como', 'Mostra o AVA como essa pessoa vê, sem gravar nada.'],
    ],
    'Admin/Subgrupos': [
        ['main section.painel', 'Turma e polos', 'Mostra os subgrupos de cada polo.'],
        ['texto:Criar subgrupo', 'Criar subgrupo', 'Separa os alunos de um polo em grupos menores.'],
    ],
    'Admin/Avaliacoes': [
        ['texto:Nova avaliação', 'Nova avaliação', 'Cria uma pesquisa para alunos ou equipe.'],
        ['main .painel', 'Avaliações', 'Lista as pesquisas. Clicar abre o resultado.'],
    ],
    'Admin/CicloNovo': [
        ['main [aria-label="Dados da avaliação"]', 'Dados da avaliação', 'Define título, público, período e escala.'],
        ['h:perguntas', 'Perguntas', 'Mude, retire ou inclua perguntas.'],
        ['texto:Criar avaliação', 'Criar avaliação', 'Salva a pesquisa.'],
    ],
    'Admin/Ciclo': [
        ['texto:Encerrar hoje', 'Encerrar hoje', 'Fecha a pesquisa antes do prazo.'],
        ['texto:Imprimir ou salvar PDF', 'Imprimir ou salvar PDF', 'Gera o relatório que serve de evidência.'],
        ['main section[aria-labelledby^="bloco-"]', 'Resultado por pergunta', 'Mostra a média e a distribuição das respostas.'],
        ['main section[aria-labelledby^="pessoas-"]', 'Resultado por pessoa', 'Só aparece com respostas suficientes, para manter o anonimato.'],
        ['h:acoes-titulo', 'Ações de melhoria', 'Registra o que será feito a partir do resultado.'],
    ],
    'Admin/Apoio': [
        ['texto:Incluir link', 'Incluir link', 'Acrescenta um serviço de apoio.'],
        ['main .painel', 'Links de apoio', 'São os que aparecem para o aluno.'],
    ],
    'Admin/Curso': [
        ['h:tipo', 'Tipo de oferta', 'Define se o curso é presencial ou a distância.'],
        ['h:papeis', 'Nome dos papéis', 'Muda como professor e mediação são chamados.'],
        ['h:criterios', 'Acompanhamento', 'Define quando um aluno aparece em atenção.'],
        ['texto:Salvar configuração', 'Salvar configuração', 'Guarda as mudanças do curso.'],
    ],
    'Admin/Ldap': [
        ['h:servidor', 'Servidor', 'Endereço do LDAP e tipo de conexão.'],
        ['h:usuarios', 'Como achar o usuário', 'Define onde as pessoas são procuradas.'],
        ['texto:Salvar configuração', 'Salvar configuração', 'Guarda os dados.'],
        ['h:teste-titulo', 'Testar', 'Confere a conexão antes de ligar.'],
        ['h:ligar-titulo', 'Login pelo LDAP', 'Liga a entrada com usuário e senha do SIGAA.'],
    ],
    'Admin/Email': [
        ['h:servidor', 'Servidor SMTP', 'Endereço de onde os e-mails saem.'],
        ['h:remetente', 'Remetente', 'Nome e endereço que as pessoas veem.'],
        ['texto:Salvar configuração', 'Salvar configuração', 'Guarda os dados.'],
        ['h:teste-titulo', 'Testar', 'Envia uma mensagem de teste.'],
    ],
};

const visivel = (el) => {
    const r = el.getBoundingClientRect();
    // Título só para leitor de tela (1 px) não conta.
    return r.width > 4 && r.height > 4 && getComputedStyle(el).visibility !== 'hidden';
};
const comTexto = (seletor, texto) => [...document.querySelectorAll(seletor)].find((el) => el.textContent.trim().startsWith(texto) && visivel(el));

function achar(alvo) {
    // Uma lista CSS com vírgulas segue inteira; só separa quando há "texto:".
    for (const a of alvo.includes('texto:') ? alvo.split(', ') : [alvo]) {
        let el;
        if (a.startsWith('texto:h2:')) el = comTexto('main h2', a.slice(9))?.closest('section');
        else if (a.startsWith('texto:')) el = comTexto('main button, main a', a.slice(6));
        else if (a.startsWith('h:')) {
            const titulo = document.getElementById(a.slice(2));
            el = titulo?.closest('section') ?? titulo;
        } else el = [...document.querySelectorAll(a)].find(visivel);
        if (el && visivel(el)) return el;
    }
    return null;
}

/** Itens visíveis da página, já na ordem de leitura: o topo primeiro, depois de cima para baixo e da esquerda para a direita. */
export function itensDaTela(pagina, perfil) {
    const vistos = new Set();
    return [...casca[perfil], ...(paginas[pagina] ?? [])]
        .map(([alvo, titulo, texto]) => ({ el: achar(alvo), titulo, texto }))
        .filter(({ el }) => el && !vistos.has(el) && vistos.add(el))
        .map((i) => {
            const r = i.el.getBoundingClientRect();
            const topo = !!i.el.closest('header[data-casca]');
            const menu = i.el.matches('[data-guia="menu"]');
            return { ...i, fixo: topo || menu, y: topo ? -1e6 : menu ? 0 : r.top + window.scrollY, x: r.left };
        })
        .sort((a, b) => (Math.abs(a.y - b.y) < 12 ? a.x - b.x : a.y - b.y));
}
