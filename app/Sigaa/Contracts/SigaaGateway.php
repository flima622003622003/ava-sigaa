<?php

namespace App\Sigaa\Contracts;

/**
 * Único ponto de acesso do AVA ao SIGAA.
 *
 * As telas nunca falam com o SIGAA diretamente: pedem os dados por aqui.
 * Hoje a implementação é o MockSigaaGateway; quando a TI definir o acesso
 * (API ou views somente leitura), basta criar outra implementação e
 * trocar SIGAA_DRIVER no .env.
 */
interface SigaaGateway
{
    // --- Leitura -----------------------------------------------------------

    /** Usuário pelo login institucional (o mesmo do LDAP). */
    public function usuario(string $login): ?array;

    /** Turmas em que o usuário é discente, docente ou mediador no período atual. */
    public function turmasDoUsuario(array $usuario): array;

    public function turma(string $turmaId): ?array;

    /** Tópicos de aula (unidades) com seus itens: vídeos, materiais e atividades. */
    public function topicos(string $turmaId): array;

    /** Atividades da turma; com $matricula, inclui a entrega desse aluno. */
    public function atividades(string $turmaId, ?string $matricula = null): array;

    /** Notícias publicadas pelos docentes nas turmas informadas. */
    public function avisos(array $turmaIds): array;

    /** Avaliações do plano de curso, com nota e comentário do aluno quando houver. */
    public function avaliacoes(string $turmaId, ?string $matricula = null): array;

    /** Aulas registradas e presença do aluno. */
    public function frequencia(string $turmaId, string $matricula): array;

    /** Discentes matriculados na turma. */
    public function participantes(string $turmaId): array;

    /** Postagens do fórum vinculado a um tópico de aula. */
    public function forum(string $turmaId, string $topicoId): array;

    // --- Escrita -----------------------------------------------------------

    public function responderForum(string $turmaId, string $topicoId, array $autor, string $texto, ?string $respostaA = null): array;

    public function lancarNota(string $turmaId, string $avaliacaoId, string $matricula, float $nota, ?string $comentario, array $docente): void;
}
