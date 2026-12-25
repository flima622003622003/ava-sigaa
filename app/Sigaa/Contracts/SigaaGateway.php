<?php

namespace App\Sigaa\Contracts;

/**
 * Único ponto de acesso do AVA ao SIGAA.
 *
 * As telas nunca falam com o SIGAA diretamente: pedem os dados por aqui.
 * Hoje a implementação é o MockSigaaGateway; quando a TI definir o acesso
 * (API ou views somente leitura), basta criar outra implementação e
 * trocar SIGAA_DRIVER no .env.
 *
 * Toda nota, presença, frequência e postagem fica no SIGAA. O que é "Leitura" só sai do SIGAA para a tela (inclui a
 * nota automática do questionário); o que é "Escrita" é digitado no AVA e gravado lá, sem cópia no banco do AVA.
 */
interface SigaaGateway
{
    // --- Leitura -----------------------------------------------------------

    /**
     * Usuário pelo login institucional (o mesmo do LDAP).
     * O perfil vem do SIGAA, que cruza o login com as tabelas de servidor, discente e tutor.
     */
    public function usuario(string $login): ?array;

    /**
     * Pessoas pelo nome ou login (ou matrícula), para o "ver como" da administração:
     * [{login (null se o aluno ainda não tem), matricula, nome, perfil (discente|docente|tecnico), curso (do aluno), polo}].
     */
    public function buscarPessoas(string $termo, int $limite = 30): array;

    /** Aluno pela matrícula, no mesmo formato de usuario() (para o "ver como" de quem não tem login no exemplo). */
    public function alunoPorMatricula(string $matricula): ?array;

    /** Turmas em que o usuário é discente, docente, mediador ou tutor no período atual. */
    public function turmasDoUsuario(array $usuario): array;

    public function turma(string $turmaId): ?array;

    /** Cursos com turmas no período atual: código, nome e modalidade (presencial | ead). */
    public function cursos(): array;

    /** Turmas do período atual vinculadas ao curso. */
    public function turmasDoCurso(string $cursoCodigo): array;

    /** Tópicos de aula (unidades) com seus itens: vídeos, materiais e atividades. */
    public function topicos(string $turmaId): array;

    /**
     * Atividades da turma; com $matricula, inclui a entrega e a presença desse aluno.
     * Sem $matricula (visão da equipe), aulas on-line e encontros trazem a lista de presença.
     */
    public function atividades(string $turmaId, ?string $matricula = null): array;

    /** Notícias publicadas pelos docentes nas turmas informadas. */
    public function avisos(array $turmaIds): array;

    /** Avaliações (tipo regular, reposicao ou final), com nota e comentário do aluno quando houver. */
    public function avaliacoes(string $turmaId, ?string $matricula = null): array;

    /** Aulas registradas e presença do aluno. */
    public function frequencia(string $turmaId, string $matricula): array;

    /** Discentes matriculados na turma (com o polo, nos cursos a distância: o grupo da turma). */
    public function participantes(string $turmaId): array;

    /**
     * Grupos de atividade da turma, montados no SIGAA: [{id, agrupamento, nome, atividades: [ids], membros: [matrículas]}].
     * Turma sem grupos devolve []: todos trabalham juntos. Mudanças de grupo são feitas no SIGAA e aparecem aqui.
     */
    public function gruposDeAtividade(string $turmaId): array;

    /** Postagens do fórum vinculado a um tópico de aula. Postagem de discente traz a matrícula do autor (para o recorte por polo). */
    public function forum(string $turmaId, string $topicoId): array;

    /**
     * Postagens do fórum avaliativo de uma atividade (tipo forum), no mesmo formato de forum(): {id, resposta_a, autor,
     * papel, matricula, texto, publicado_em}. O recorte por grupo (polo ou subgrupo) é feito no AVA pela matrícula.
     */
    public function forumDaAtividade(string $turmaId, string $atividadeId): array;

    /**
     * Envios de uma atividade (tarefa, questionário ou fórum) por aluno:
     * [matrícula => ['enviado_em' => iso, 'nota' => ?float, 'avaliado_em' => ?iso, 'lancada_por' => ?string,
     * 'texto' => ?string, 'arquivo' => ?nome, 'respostas' => ?[questão => resposta], 'correcao' => ?[questão => ['acertou', 'comentario']]]]. Quem não
     * enviou não aparece. No questionário, a nota é a que o SIGAA calculou na correção automática: o AVA só mostra.
     */
    public function envios(string $turmaId, string $atividadeId): array;

    // --- Escrita -----------------------------------------------------------

    public function responderForum(string $turmaId, string $topicoId, array $autor, string $texto, ?string $respostaA = null): array;

    public function responderForumDaAtividade(string $turmaId, string $atividadeId, array $autor, string $texto, ?string $respostaA = null): array;

    /** Grava a nota no SIGAA. A leitura (avaliacoes) devolve quem lançou e quando: lancada_por, lancada_em. */
    public function lancarNota(string $turmaId, string $avaliacaoId, string $matricula, float $nota, ?string $comentario, array $docente): void;

    /** Questões do questionário, sem gabarito: [['id', 'enunciado', 'opcoes' => ?[['id', 'texto']]]] (sem opções = discursiva). */
    public function questoes(string $turmaId, string $atividadeId): array;

    /** Arquivos trazidos do SIGAA na hora: ?['nome' => string, 'conteudo' => string]. */
    public function arquivoDoMaterial(string $turmaId, string $topicoId, string $itemId): ?array;

    public function arquivoDaEntrega(string $turmaId, string $atividadeId, string $matricula): ?array;

    /** Entrega da tarefa; substitui a anterior. Atividade em grupo: vale para todos os membros. $arquivo: ?['nome', 'caminho']. */
    public function entregarTarefa(string $turmaId, string $atividadeId, string $matricula, ?string $texto, ?array $arquivo): void;

    /** Respostas do questionário, em tentativa única: [questão => opção ou texto]. O SIGAA corrige; a nota volta em envios(). */
    public function responderQuestionario(string $turmaId, string $atividadeId, string $matricula, array $respostas): void;

    /**
     * Grava no SIGAA a nota de uma atividade corrigida por pessoa (fórum ou tarefa), de 0 a 10. A leitura é envios().
     * O questionário não passa por aqui: quem corrige é o SIGAA. A composição da avaliação também é feita lá.
     */
    public function lancarNotaDaAtividade(string $turmaId, string $atividadeId, string $matricula, float $nota, array $autor): void;

    /**
     * Frequência da EaD calculada pelo AVA (Nota Técnica 6/2025): [matrícula => percentual]. Substitui a integração
     * que hoje leva o % do bloco de progresso do Moodle ao diário do SIGAA.
     */
    public function registrarFrequenciaPercentual(string $turmaId, array $percentuais, array $registradoPor): void;

    /** Percentuais de frequência já gravados no SIGAA: [matrícula => ['percentual' => n, 'em' => iso]]. */
    public function frequenciaPercentual(string $turmaId): array;

    /** Presença em aula on-line ou encontro: [matrícula => presente]. Entra na frequência do SIGAA. */
    public function registrarPresenca(string $turmaId, string $atividadeId, array $presencas, array $registradoPor): void;
}
