<?php

namespace Tests\Feature;

use App\Sigaa\Contracts\SigaaGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** O aluno entrega, responde e abre material sem sair do AVA; tudo é gravado e lido no SIGAA. */
class EntregaDoAlunoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function como(string $login): static
    {
        return $this->withSession(['usuario' => app(SigaaGateway::class)->usuario($login) + ['admin' => false]]);
    }

    public function test_tarefa_com_arquivo_e_entregue_substituida_e_baixada(): void
    {
        $url = '/disciplinas/lc110-01/atividades/e2';
        $enviar = fn (string $conteudo) => $this->como('bianca.sousa')->post("{$url}/entrega", ['texto' => 'Segue.', 'arquivo' => UploadedFile::fake()->createWithContent('plano.pdf', $conteudo)])->assertSessionHasNoErrors();
        $enviar('um');
        $enviar('dois'); // mesmo nome e texto, em seguida: não pode ser tomado por duplo clique

        $this->como('bianca.sousa')->get('/disciplinas/lc110-01/aulas/u1?atividade=e2')->assertInertia(fn (Assert $p) => $p
            ->where('atual.atividade.situacao', 'entregue')->where('entrega.envio.arquivo', 'plano.pdf')->where('entrega.envio.texto', 'Segue.'));
        $baixado = $this->como('paulo.ramos')->get("{$url}/entregas/2025200101/arquivo")->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame('dois', $baixado->streamedContent());
        $this->assertStringStartsWith('attachment', $baixado->headers->get('Content-Disposition'));

        // Aluno de outra turma e colega não baixam; depois da nota, não há nova entrega.
        $this->assertContains($this->como('joao.silva')->get("{$url}/entregas/2025200101/arquivo")->status(), [403, 404]);
        $this->como('bianca.sousa')->get("{$url}/entregas/2025200102/arquivo")->assertForbidden();
        $this->como('paulo.ramos')->post('/turmas/lc110-01/atividades/e2/notas', ['notas' => [['matricula' => '2025200101', 'nota' => 8]]])->assertSessionHasNoErrors();
        $this->como('bianca.sousa')->post("{$url}/entrega", ['texto' => 'De novo'])->assertStatus(422);
    }

    public function test_entrega_em_grupo_vale_para_todos_e_recusas(): void
    {
        $url = '/disciplinas/lc110-01/atividades/e5/entrega';
        // Bloqueada pela regra de liberação da turma; sem a regra, segue a validação.
        $this->como('bianca.sousa')->post($url, ['texto' => 'Antes da hora'])->assertForbidden();
        \App\Models\Restricao::where('turma_id', 'lc110-01')->delete();
        $this->como('bianca.sousa')->post($url, [])->assertStatus(302)->assertSessionHasErrors('texto');
        $this->como('bianca.sousa')->post($url, ['arquivo' => UploadedFile::fake()->createWithContent('x.php', '<?php')])->assertSessionHasErrors('arquivo');
        $this->como('paulo.ramos')->post($url, ['texto' => 'x'])->assertForbidden();
        $this->como('bianca.sousa')->post($url, ['texto' => 'Mapa do grupo A'])->assertSessionHasNoErrors();
        $envios = app(SigaaGateway::class)->envios('lc110-01', 'e5');
        $this->assertSame('Mapa do grupo A', $envios['2025200102']['texto']);
        $this->assertArrayNotHasKey('2025200104', $envios);
    }

    public function test_questionario_tem_uma_tentativa_e_nota_do_sigaa(): void
    {
        $url = '/disciplinas/comp301-01/atividades/a5/entrega';
        $pagina = $this->como('joao.silva')->get('/disciplinas/comp301-01/aulas/u2?atividade=a5')->assertOk();
        $pagina->assertInertia(fn (Assert $p) => $p->has('entrega.questoes', 3)->missing('entrega.questoes.0.certa')->where('entrega.envio', null));
        $this->assertStringNotContainsString('portanto não funcional', html_entity_decode($pagina->getContent()));

        $this->como('joao.silva')->post($url, ['respostas' => ['q1' => 'a', 'q2' => 'z']])->assertSessionHasErrors(['respostas.q2', 'respostas.q3']);
        $this->como('joao.silva')->post($url, ['respostas' => ['q1' => 'a', 'q2' => 'b', 'q3' => 'a']])->assertSessionHasNoErrors();
        $envio = app(SigaaGateway::class)->envios('comp301-01', 'a5')['2024001234'];
        $this->assertSame(6.7, $envio['nota']);
        $this->assertFalse($envio['correcao']['q3']['acertou']);
        $this->como('joao.silva')->post($url, ['respostas' => ['q1' => 'a', 'q2' => 'b', 'q3' => 'c']])->assertStatus(422);
        // Prazo vencido e ainda não aberto.
        $this->como('joao.silva')->post('/disciplinas/comp301-01/atividades/a2/entrega', ['respostas' => ['q1' => 'a']])->assertStatus(422);
        $this->como('joao.silva')->post('/disciplinas/comp301-01/atividades/a8/entrega', ['respostas' => ['q1' => 'a']])->assertStatus(422);
    }

    public function test_material_abre_pelo_ava(): void
    {
        $r = $this->como('joao.silva')->get('/disciplinas/comp301-01/aulas/u2/itens/u2-i1/arquivo')->assertOk();
        $this->assertStringStartsWith('%PDF', $r->streamedContent());
        $this->como('joao.silva')->get('/disciplinas/comp301-01/aulas/u2/itens/u2-i2/arquivo')->assertNotFound();
        $this->assertContains($this->como('bianca.sousa')->get('/disciplinas/comp301-01/aulas/u2/itens/u2-i1/arquivo')->status(), [403, 404]);
    }
}
