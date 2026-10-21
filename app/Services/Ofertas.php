<?php

namespace App\Services;

use App\Models\CursoConfig;
use App\Sigaa\Contracts\SigaaGateway;
use App\Sigaa\Destaque;

/**
 * Como o AVA se comporta em cada curso. O tipo vem do SIGAA (modalidade do
 * curso) e o painel de administração pode ajustar rótulos e critérios.
 */
class Ofertas
{
    private array $cache = [];

    public function __construct(private SigaaGateway $sigaa) {}

    /** Configuração efetiva de um curso: padrão do tipo + ajustes gravados no painel. */
    public function doCurso(array $curso): array
    {
        return $this->cache[$curso['codigo']] ??= $this->montar($curso);
    }

    public function padrao(string $tipo): array
    {
        return config("ava.ofertas.$tipo") + ['tipo_oferta' => $tipo];
    }

    /** Turma com a configuração do curso e o nome de cada papel já resolvido. */
    public function decorar(array $turma, ?array $usuario = null): array
    {
        $oferta = $this->doCurso($turma['curso']);

        $docentes = collect($turma['docentes'])
            // O aluno de EaD vê só a mediação e o apoio do seu polo.
            ->reject(fn ($d) => ($usuario['perfil'] ?? null) === 'discente' && isset($d['polo'], $usuario['polo']) && $d['polo'] !== $usuario['polo'])
            // Cargos vinculados no AVA já têm nome; os do SIGAA usam o nome configurado no curso (destacado no de-para).
            ->map(fn ($d) => $d + ['papel_rotulo' => $d['cargo'] ?? Destaque::marcar($oferta['rotulos'][$d['papel']] ?? $d['papel'])])
            ->values()
            ->all();

        return ['docentes' => $docentes, 'oferta' => $oferta, 'modalidade' => $this->modalidade($turma, $oferta)] + $turma;
    }

    /**
     * Como a turma é oferecida, para mostrar em toda tela: presencial com o percentual a distância da própria
     * turma (horas do SIGAA) ou curso 100% a distância.
     */
    public function modalidade(array $turma, array $oferta): array
    {
        $total = (int) ($turma['ch_total'] ?? 0);
        $percentual = $total ? (int) round(100 * ($turma['ch_distancia'] ?? 0) / $total) : 0;

        return $oferta['tipo_oferta'] === 'ead'
            ? ['tipo' => 'ead', 'percentual_ead' => 100, 'rotulo' => '100% a distância (UAB)']
            : ['tipo' => 'presencial', 'percentual_ead' => $percentual, 'rotulo' => $percentual ? "Presencial · {$percentual}% a distância" : 'Presencial'];
    }

    /**
     * Grupos de atividade montados no SIGAA, quando o curso usa (padrão: EaD sim, presencial não).
     * Com a opção desligada, o AVA ignora esses grupos e a turma trabalha toda junta.
     */
    public function gruposDeAtividade(array|string $turma): array
    {
        $turma = is_string($turma) ? $this->sigaa->turma($turma) : $turma;

        return $turma && $this->doCurso($turma['curso'])['grupos_atividade'] ? $this->sigaa->gruposDeAtividade($turma['id']) : [];
    }

    private function montar(array $curso): array
    {
        $salvo = CursoConfig::firstWhere('curso_codigo', $curso['codigo']);
        $tipo = $salvo->tipo_oferta ?? ($curso['modalidade'] === 'ead' ? 'ead' : 'presencial');
        $padrao = $this->padrao($tipo);

        return [
            'curso_codigo' => $curso['codigo'],
            'curso_nome' => $curso['nome'],
            'tipo_oferta' => $tipo,
            'tipo_rotulo' => $padrao['rotulo'],
            'configurado' => (bool) $salvo,
            'percentual_ead' => $salvo ? $salvo->percentual_ead : $padrao['percentual_ead'],
            'polos' => $salvo->polos ?? $padrao['polos'],
            'grupos_atividade' => $salvo->grupos_atividade ?? $padrao['grupos_atividade'],
            'rotulos' => array_merge($padrao['rotulos'], $salvo->rotulos ?? [], ['discente' => 'Discente']),
            'atencao_frequencia' => $salvo->atencao_frequencia ?? $padrao['atencao_frequencia'],
            'atencao_atrasadas' => $salvo->atencao_atrasadas ?? $padrao['atencao_atrasadas'],
            'prazo_resposta_horas' => $salvo->prazo_resposta_horas ?? $padrao['prazo_resposta_horas'],
        ];
    }
}
