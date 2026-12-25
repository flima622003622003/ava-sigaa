<?php

namespace App\Sigaa;

use App\Sigaa\Contracts\SigaaGateway;

/**
 * TEMPORÁRIO (de-para com o SIGAA): envolve o gateway real e marca os textos de exibição
 * que vêm do SIGAA (ver Destaque). O que vai ao SIGAA segue sem as marcas.
 */
final class DestaqueSigaaGateway implements SigaaGateway
{
    public function __construct(private SigaaGateway $sigaa) {}

    public function usuario(string $login): ?array
    {
        return Destaque::dados($this->sigaa->usuario(Destaque::limpar($login)));
    }

    public function buscarPessoas(string $termo, int $limite = 30): array
    {
        return Destaque::dados($this->sigaa->buscarPessoas(Destaque::limpar($termo), $limite));
    }

    public function alunoPorMatricula(string $matricula): ?array
    {
        return Destaque::dados($this->sigaa->alunoPorMatricula(Destaque::limpar($matricula)));
    }

    public function turmasDoUsuario(array $usuario): array
    {
        return Destaque::dados($this->sigaa->turmasDoUsuario(Destaque::limpar($usuario)));
    }

    public function turma(string $turmaId): ?array
    {
        return Destaque::dados($this->sigaa->turma(Destaque::limpar($turmaId)));
    }

    public function cursos(): array
    {
        return Destaque::dados($this->sigaa->cursos());
    }

    public function turmasDoCurso(string $cursoCodigo): array
    {
        return Destaque::dados($this->sigaa->turmasDoCurso(Destaque::limpar($cursoCodigo)));
    }

    public function topicos(string $turmaId): array
    {
        return Destaque::dados($this->sigaa->topicos(Destaque::limpar($turmaId)));
    }

    public function atividades(string $turmaId, ?string $matricula = null): array
    {
        return Destaque::dados($this->sigaa->atividades(Destaque::limpar($turmaId), Destaque::limpar($matricula)));
    }

    public function avisos(array $turmaIds): array
    {
        return Destaque::dados($this->sigaa->avisos(Destaque::limpar($turmaIds)));
    }

    public function avaliacoes(string $turmaId, ?string $matricula = null): array
    {
        return Destaque::dados($this->sigaa->avaliacoes(Destaque::limpar($turmaId), Destaque::limpar($matricula)));
    }

    public function frequencia(string $turmaId, string $matricula): array
    {
        return Destaque::dados($this->sigaa->frequencia(Destaque::limpar($turmaId), Destaque::limpar($matricula)));
    }

    public function participantes(string $turmaId): array
    {
        return Destaque::dados($this->sigaa->participantes(Destaque::limpar($turmaId)));
    }

    public function gruposDeAtividade(string $turmaId): array
    {
        return Destaque::dados($this->sigaa->gruposDeAtividade(Destaque::limpar($turmaId)));
    }

    public function forum(string $turmaId, string $topicoId): array
    {
        return Destaque::dados($this->sigaa->forum(Destaque::limpar($turmaId), Destaque::limpar($topicoId)));
    }

    public function forumDaAtividade(string $turmaId, string $atividadeId): array
    {
        return Destaque::dados($this->sigaa->forumDaAtividade(Destaque::limpar($turmaId), Destaque::limpar($atividadeId)));
    }

    public function envios(string $turmaId, string $atividadeId): array
    {
        return $this->sigaa->envios(Destaque::limpar($turmaId), Destaque::limpar($atividadeId));
    }

    public function responderForumDaAtividade(string $turmaId, string $atividadeId, array $autor, string $texto, ?string $respostaA = null): array
    {
        return Destaque::dados($this->sigaa->responderForumDaAtividade(Destaque::limpar($turmaId), Destaque::limpar($atividadeId), Destaque::limpar($autor), Destaque::limpar($texto), Destaque::limpar($respostaA)));
    }

    public function responderForum(string $turmaId, string $topicoId, array $autor, string $texto, ?string $respostaA = null): array
    {
        return Destaque::dados($this->sigaa->responderForum(Destaque::limpar($turmaId), Destaque::limpar($topicoId), Destaque::limpar($autor), Destaque::limpar($texto), Destaque::limpar($respostaA)));
    }

    public function lancarNota(string $turmaId, string $avaliacaoId, string $matricula, float $nota, ?string $comentario, array $docente): void
    {
        $this->sigaa->lancarNota(Destaque::limpar($turmaId), Destaque::limpar($avaliacaoId), Destaque::limpar($matricula), Destaque::limpar($nota), Destaque::limpar($comentario), Destaque::limpar($docente));
    }

    public function questoes(string $turmaId, string $atividadeId): array
    {
        return $this->sigaa->questoes(Destaque::limpar($turmaId), Destaque::limpar($atividadeId));
    }

    public function arquivoDoMaterial(string $turmaId, string $topicoId, string $itemId): ?array
    {
        return $this->sigaa->arquivoDoMaterial(Destaque::limpar($turmaId), Destaque::limpar($topicoId), Destaque::limpar($itemId));
    }

    public function arquivoDaEntrega(string $turmaId, string $atividadeId, string $matricula): ?array
    {
        return $this->sigaa->arquivoDaEntrega(Destaque::limpar($turmaId), Destaque::limpar($atividadeId), Destaque::limpar($matricula));
    }

    public function entregarTarefa(string $turmaId, string $atividadeId, string $matricula, ?string $texto, ?array $arquivo): void
    {
        $this->sigaa->entregarTarefa(Destaque::limpar($turmaId), Destaque::limpar($atividadeId), Destaque::limpar($matricula), Destaque::limpar($texto), $arquivo);
    }

    public function responderQuestionario(string $turmaId, string $atividadeId, string $matricula, array $respostas): void
    {
        $this->sigaa->responderQuestionario(Destaque::limpar($turmaId), Destaque::limpar($atividadeId), Destaque::limpar($matricula), Destaque::limpar($respostas));
    }

    public function lancarNotaDaAtividade(string $turmaId, string $atividadeId, string $matricula, float $nota, array $autor): void
    {
        $this->sigaa->lancarNotaDaAtividade(Destaque::limpar($turmaId), Destaque::limpar($atividadeId), Destaque::limpar($matricula), $nota, Destaque::limpar($autor));
    }

    public function registrarFrequenciaPercentual(string $turmaId, array $percentuais, array $registradoPor): void
    {
        $this->sigaa->registrarFrequenciaPercentual(Destaque::limpar($turmaId), Destaque::limpar($percentuais), Destaque::limpar($registradoPor));
    }

    public function frequenciaPercentual(string $turmaId): array
    {
        return $this->sigaa->frequenciaPercentual(Destaque::limpar($turmaId));
    }

    public function registrarPresenca(string $turmaId, string $atividadeId, array $presencas, array $registradoPor): void
    {
        $this->sigaa->registrarPresenca(Destaque::limpar($turmaId), Destaque::limpar($atividadeId), Destaque::limpar($presencas), Destaque::limpar($registradoPor));
    }
}
