<?php

namespace App\Http\Controllers;

use App\Services\Acompanhamento;
use App\Services\Conclusao;
use App\Services\Escopo;
use App\Services\Liberacao;
use App\Sigaa\Contracts\SigaaGateway;
use App\Sigaa\Destaque;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

/**
 * O aluno faz tudo no AVA: entrega a tarefa, responde ao questionário e abre o material. O conteúdo é gravado no
 * SIGAA e lido de lá; o AVA não guarda cópia de arquivo, texto nem resposta.
 */
class EntregaController extends Controller
{
    public const EXTENSOES = ['pdf', 'doc', 'docx', 'odt', 'ppt', 'pptx', 'odp', 'xls', 'xlsx', 'ods', 'txt', 'png', 'jpg', 'jpeg', 'zip', 'ggb'];

    /** Limite do arquivo em MB: 20, ou menos se o PHP do servidor aceitar menos. */
    public static function limiteMb(): int
    {
        return max(1, (int) floor(min(20 * 1048576, UploadedFile::getMaxFilesize()) / 1048576));
    }

    public function store(Request $request, SigaaGateway $sigaa, Acompanhamento $acomp, Conclusao $conclusao, string $turmaId, string $atividadeId)
    {
        $turma = $this->turmaDoUsuario($turmaId);
        abort_unless($this->papelNaTurma($turma) === 'discente', 403, 'Só o aluno envia a atividade.');
        $matricula = $this->usuario()['matricula'];
        $atividade = collect($acomp->atividadesComSituacao($turmaId, $matricula))->firstWhere('id', $atividadeId) ?? abort(404);
        abort_unless(in_array($atividade['tipo'], ['tarefa', 'questionario'], true), 404);

        $bloqueios = app(Liberacao::class)->doAluno($turmaId, $matricula);
        abort_if(($bloqueios['atividade:'.$atividadeId]['motivo'] ?? null) || ($bloqueios['topico:'.$atividade['topico_id']]['motivo'] ?? null), 403, 'Esta atividade ainda está bloqueada.');
        abort_if($atividade['situacao'] === 'nao_aberta', 422, 'Esta atividade ainda não abriu.');
        abort_if(Carbon::parse($atividade['prazo'])->isPast(), 422, 'O prazo desta atividade terminou.');
        $envio = $conclusao->enviosDe($turmaId, $atividadeId)[$matricula] ?? null;

        if ($atividade['tipo'] === 'questionario') {
            abort_if($envio, 422, 'Você já respondeu a este questionário.');
            $questoes = $sigaa->questoes($turmaId, $atividadeId);
            abort_unless($questoes, 422, 'As questões ainda não foram publicadas.');

            $regras = ['respostas' => ['required', 'array']];
            foreach ($questoes as $q) {
                $regras['respostas.'.$q['id']] = $q['opcoes'] ? ['required', Rule::in(array_column($q['opcoes'], 'id'))] : ['required', 'string', 'max:5000'];
            }
            $dados = $request->validate($regras, ['respostas.required' => 'Responda às questões antes de enviar.', 'respostas.*.required' => 'Responda a esta questão.', 'respostas.*.in' => 'Escolha uma das opções.']);
            $sigaa->responderQuestionario($turmaId, $atividadeId, $matricula, $dados['respostas']);
            $conclusao->esquecerEnvios($turmaId, $atividadeId);

            return back()->with('sucesso', 'Questionário enviado e registrado no SIGAA.');
        }

        abort_if(($envio['nota'] ?? null) !== null, 422, 'Esta tarefa já foi corrigida e não recebe nova entrega.');
        $mb = self::limiteMb();
        $dados = $request->validate([
            'texto' => ['nullable', 'string', 'max:20000', 'required_without:arquivo'],
            'arquivo' => ['nullable', 'file', 'max:'.($mb * 1024), 'extensions:'.implode(',', self::EXTENSOES)],
        ], [
            'texto.required_without' => 'Escreva o texto ou escolha um arquivo antes de enviar.',
            'arquivo.max' => "O arquivo passa de {$mb} MB.",
            'arquivo.uploaded' => "O arquivo não foi recebido. O limite é de {$mb} MB.",
            'arquivo.extensions' => 'Este tipo de arquivo não é aceito.',
        ]);
        $arquivo = $request->file('arquivo');
        $sigaa->entregarTarefa($turmaId, $atividadeId, $matricula, $dados['texto'] ?? null, $arquivo ? ['nome' => $arquivo->getClientOriginalName(), 'caminho' => $arquivo->getRealPath()] : null);
        $conclusao->esquecerEnvios($turmaId, $atividadeId);

        return back()->with('sucesso', 'Tarefa enviada e registrada no SIGAA.');
    }

    /** Arquivo entregue: o próprio aluno, ou a equipe que vê os envios (só os alunos do seu polo ou subgrupo). */
    public function arquivo(SigaaGateway $sigaa, Escopo $escopo, string $turmaId, string $atividadeId, string $matricula): Response
    {
        $turma = $this->turmaDoUsuario($turmaId);
        if ($this->papelNaTurma($turma) === 'discente') {
            abort_unless($matricula === (string) $this->usuario()['matricula'], 403);
        } else {
            abort_unless($this->pode($turma, 'envios_ver'), 403, 'Seu papel nesta turma não vê os envios.');
            $visiveis = $escopo->alunosDaEquipe($turma, $this->vinculo($turma));
            abort_unless($visiveis === null || in_array($matricula, $visiveis, true), 403);
        }

        return $this->baixar($sigaa->arquivoDaEntrega($turmaId, $atividadeId, $matricula) ?? abort(404));
    }

    /** Material da aula, trazido do SIGAA pelo AVA. */
    public function material(SigaaGateway $sigaa, string $turmaId, string $topicoId, string $itemId): Response
    {
        $turma = $this->turmaDoUsuario($turmaId);
        $topico = collect($sigaa->topicos($turmaId))->firstWhere('id', $topicoId) ?? abort(404);
        abort_unless(collect($topico['itens'])->contains('id', $itemId), 404);
        if ($this->papelNaTurma($turma) === 'discente') {
            abort_if(app(Liberacao::class)->doAluno($turmaId, $this->usuario()['matricula'])['topico:'.$topicoId]['motivo'] ?? null, 403, 'Esta unidade ainda está bloqueada.');
        }

        return $this->baixar($sigaa->arquivoDoMaterial($turmaId, $topicoId, $itemId) ?? abort(404), true);
    }

    /** Só o PDF de material abre no navegador; o resto é sempre download, sem o navegador adivinhar o tipo. */
    private function baixar(array $arquivo, bool $abrir = false): Response
    {
        $nome = str_replace(['/', '\\', '%'], '-', Destaque::limpar($arquivo['nome']));
        $pdf = $abrir && str_ends_with(strtolower($nome), '.pdf');

        return response()->streamDownload(fn () => print $arquivo['conteudo'], $nome, [
            'Content-Type' => $pdf ? 'application/pdf' : 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ], $pdf ? 'inline' : 'attachment');
    }
}
