<?php

namespace Tests\Feature;

use App\Services\Frequencia;
use App\Sigaa\Contracts\SigaaGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Frequência da EaD na lógica do bloco "Completion Progress STED" do Moodle: soma dos pesos dos itens concluídos
 * (atividades pela regra delas, materiais pelo "Marcar como feito"), com a situação de cada item.
 */
class FrequenciaEadTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private const BIANCA = '2025200101';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function como(string $login): static
    {
        return $this->withSession(['usuario' => app(SigaaGateway::class)->usuario($login) + ['admin' => false]]);
    }

    private function bianca(): array
    {
        return app(Frequencia::class)->doAluno('lc110-01', self::BIANCA);
    }

    public function test_percentual_e_a_soma_dos_pesos_concluidos_com_a_situacao_de_cada_item(): void
    {
        $f = $this->bianca();
        $estados = array_column($f['itens'], 'estado', 'id');

        // Guia (material, feito) 10 + fórum (postou e respondeu) 10 + aula on-line (presença) 25.
        $this->assertSame(45.0, (float) $f['percentual']);
        $this->assertSame('concluido', $estados['e1-i2']);
        $this->assertSame('concluido', $estados['e1']);
        $this->assertSame('com_nota', $estados['e4']);
        $this->assertSame('nao_iniciado', $estados['e2']);
        // Na ordem do curso, como a barra do Moodle.
        $this->assertSame(['e1-i2', 'e1', 'e2', 'e5', 'e4', 'e3'], array_column($f['itens'], 'id'));
    }

    public function test_marcar_e_desmarcar_material_como_feito(): void
    {
        $this->como('bianca.sousa')->post('/disciplinas/lc110-01/itens/e1-i2/feito', ['feito' => false])->assertRedirect();
        $this->assertSame(35.0, (float) $this->bianca()['percentual']);
        $this->assertSame('visualizado', array_column($this->bianca()['itens'], 'estado', 'id')['e1-i2']);

        $this->como('bianca.sousa')->post('/disciplinas/lc110-01/itens/e1-i2/feito', ['feito' => true])->assertRedirect();
        $this->assertSame(45.0, (float) $this->bianca()['percentual']);
    }

    public function test_atividade_e_material_que_nao_conta_nao_se_marcam_a_mao(): void
    {
        // Atividade conclui pela regra dela (envio, presença, fórum), não por clique.
        $this->como('bianca.sousa')->post('/disciplinas/lc110-01/itens/e2/feito', ['feito' => true])->assertNotFound();
        // Vídeo sem peso: não conta na frequência.
        $this->como('bianca.sousa')->post('/disciplinas/lc110-01/itens/e1-i1/feito', ['feito' => true])->assertNotFound();
        // A equipe não marca pelo aluno.
        $this->como('paulo.ramos')->post('/disciplinas/lc110-01/itens/e1-i2/feito', ['feito' => true])->assertForbidden();
    }

    public function test_abrir_o_item_marca_visualizado(): void
    {
        $this->como('bianca.sousa')->get('/disciplinas/lc110-01/aulas/u1?item=e1-i4')->assertOk();
        $this->assertSame('visualizado', array_column($this->bianca()['itens'], 'estado', 'id')['e2']);
    }
}
