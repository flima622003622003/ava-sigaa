<?php

namespace Database\Seeders;

use App\Models\AcaoMelhoria;
use App\Models\CicloAvaliacao;
use App\Models\EquipeVinculo;
use App\Models\MensagemEquipe;
use App\Models\LinkApoio;
use Illuminate\Database\Seeder;

/**
 * Dados de demonstração do painel: links de apoio, ciclos de avaliação com
 * respostas fictícias e ações de melhoria. Nenhum dado de pessoa real.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(2026);

        // TODO: trocar pelos endereços reais de cada setor (pelo painel, em Apoio ao estudante).
        foreach ([
            [null, 'Núcleo de acessibilidade', 'pi pi-heart'],
            [null, 'Monitoria das disciplinas', 'pi pi-users'],
            [null, 'Apoio psicopedagógico', 'pi pi-comment'],
            [null, 'Nivelamento: matemática básica', 'pi pi-book'],
            ['ead', 'Coordenação do polo', 'pi pi-map-marker'],
        ] as $i => [$tipo, $rotulo, $icone]) {
            // Tipo de oferta: null = todos; 'ead' = só os cursos a distância (UAB).
            LinkApoio::create(['tipo_oferta' => $tipo, 'rotulo' => $rotulo, 'icone' => $icone, 'url' => 'https://www.ufma.br', 'ordem' => $i]);
        }

        $discentes = config('ava.questionarios.discentes');
        $equipe = config('ava.questionarios.equipe');

        $anterior = CicloAvaliacao::create([
            'titulo' => 'Avaliação do AVA e da tutoria 2026.1', 'publico' => 'discentes', 'curso_codigo' => null,
            'abre_em' => today()->subMonths(4), 'fecha_em' => today()->subMonths(4)->addDays(14),
            'escala' => $discentes['escala'], 'perguntas' => $discentes['perguntas'], 'criado_por' => 'equipe.sted',
        ]);
        $this->respostas($anterior, 14, 5.4);

        AcaoMelhoria::create([
            'ciclo_id' => $anterior->id, 'indicador' => '1.17', 'status' => 'concluida', 'criado_por' => 'equipe.sted',
            'constatacao' => '41% dos alunos não encontravam os prazos das disciplinas (pergunta "Encontro com facilidade...").',
            'acao' => 'O Início passou a reunir os prazos da semana de todas as disciplinas.',
            'responsavel' => 'Equipe STED', 'prazo' => today()->subMonths(2), 'resultado' => 'Entrou no ar em agosto; acompanhar na avaliação 2026.2.',
        ]);
        AcaoMelhoria::create([
            'ciclo_id' => $anterior->id, 'indicador' => '1.14', 'status' => 'concluida', 'criado_por' => 'equipe.sted',
            'constatacao' => 'Comentários apontaram demora nas respostas do fórum.',
            'acao' => 'Dúvidas sem resposta agora aparecem em uma fila única para professor e mediação, com meta de prazo por curso.',
            'responsavel' => 'Equipe STED', 'prazo' => today()->subMonths(2), 'resultado' => 'Fila disponível no painel da turma.',
        ]);
        AcaoMelhoria::create([
            'ciclo_id' => $anterior->id, 'indicador' => '1.15', 'status' => 'em_andamento', 'criado_por' => 'equipe.sted',
            'constatacao' => 'Mediadores pediram formação sobre avaliação formativa.',
            'acao' => 'Oficina de 8 h sobre comentários formativos nas notas.',
            'responsavel' => 'Coordenação pedagógica STED', 'prazo' => today()->addDays(20),
        ]);

        $atual = CicloAvaliacao::create([
            'titulo' => 'Avaliação do AVA e da tutoria 2026.2', 'publico' => 'discentes', 'curso_codigo' => null,
            'abre_em' => today()->subDays(5), 'fecha_em' => today()->addDays(10),
            'escala' => $discentes['escala'], 'perguntas' => $discentes['perguntas'], 'criado_por' => 'equipe.sted',
        ]);
        $this->respostas($atual, 9, 7.0);

        $daEquipe = CicloAvaliacao::create([
            'titulo' => 'Avaliação da equipe 2026.2', 'publico' => 'equipe', 'curso_codigo' => null,
            'abre_em' => today()->subDays(5), 'fecha_em' => today()->addDays(10),
            'escala' => $equipe['escala'], 'perguntas' => $equipe['perguntas'], 'criado_por' => 'equipe.sted',
        ]);
        $this->respostas($daEquipe, 3, 7.4);

        // Polo Codó (LC-110) dividido entre duas mediadoras: no Moodle seriam os grupos COD1 e COD2.
        $codo1 = \App\Models\Subgrupo::create(['turma_id' => 'lc110-01', 'polo' => 'Codó', 'nome' => 'Codó 1', 'mediador_login' => 'marina.costa', 'criado_por' => 'equipe.sted']);
        $codo1->alunos()->createMany(array_map(fn ($m) => ['matricula' => $m], ['2025200101', '2025200102', '2025200103']));
        $codo2 = \App\Models\Subgrupo::create(['turma_id' => 'lc110-01', 'polo' => 'Codó', 'nome' => 'Codó 2', 'mediador_login' => 'rita.campos', 'criado_por' => 'equipe.sted']);
        $codo2->alunos()->createMany(array_map(fn ($m) => ['matricula' => $m], ['2025200104', '2025200105']));

        // Liberação por regra (o SIGAA não tem): o mapa do polo só depois do plano de estudos;
        // o questionário de fixação só para quem tirou 6,0 ou mais na 1ª avaliação.
        \App\Models\Restricao::create(['turma_id' => 'lc110-01', 'alvo_tipo' => 'atividade', 'alvo_id' => 'e5', 'condicao' => 'concluir', 'ref_id' => 'e2', 'criado_por' => 'paulo.ramos']);
        \App\Models\Restricao::create(['turma_id' => 'comp301-01', 'alvo_tipo' => 'atividade', 'alvo_id' => 'a5', 'condicao' => 'nota', 'ref_id' => 'av1', 'nota_minima' => 6.0, 'criado_por' => 'davi.viana']);

        // Frequência da EaD por peso (Nota Técnica 6/2025) em LC-110: 50% síncronas + 50% assíncronas.
        // Como no bloco do Moodle, materiais também contam: o Guia do estudante é uma "Leitura" com "Marcar como feito".
        foreach (['e1-i2' => ['leitura', 10], 'e3' => ['encontro_presencial', 25], 'e4' => ['aula_online', 25], 'e1' => ['forum', 10], 'e2' => ['tarefa', 10], 'e5' => ['trabalho_grupo', 20]] as $atividade => [$tipo, $peso]) {
            \App\Models\PesoFrequencia::create(['turma_id' => 'lc110-01', 'atividade_id' => $atividade, 'tipo' => $tipo, 'peso' => $peso, 'atualizado_por' => 'paulo.ramos']);
        }

        // Progresso de exemplo na LC-110: quem abriu o Guia e quem o marcou como feito.
        foreach (['2025200101' => true, '2025200102' => true, '2025200103' => false, '2025200106' => true] as $m => $feito) {
            \App\Models\ProgressoItem::create(['turma_id' => 'lc110-01', 'item_id' => 'e1-i2', 'matricula' => $m, 'visualizado_em' => now()->subDays(5), 'concluido_em' => $feito ? now()->subDays(5) : null]);
        }

        // Mediação atribuída no AVA (só aluno e professor vêm do SIGAA): por turma e, na EaD, por polo. A Marina
        // atua em dois cursos (Codó em LC-110, Grajaú em LM-120); Codó tem duas mediadoras (subgrupos Codó 1 e 2).
        foreach ([
            ['silvia.andrade', 'Sílvia Andrade', 'CC', 'comp301-01', null],
            ['silvia.andrade', 'Sílvia Andrade', 'CC', 'comp320-01', null],
            ['marina.costa', 'Marina Costa', 'LC-EAD', 'lc110-01', 'Codó'],
            ['rita.campos', 'Rita Campos', 'LC-EAD', 'lc110-01', 'Codó'],
            ['joana.reis', 'Joana Reis', 'LC-EAD', 'lc110-01', 'Grajaú'],
            ['marina.costa', 'Marina Costa', 'LM-EAD', 'lm120-01', 'Grajaú'],
            ['joana.reis', 'Joana Reis', 'LM-EAD', 'lm120-01', 'Pinheiro'],
        ] as [$login, $nome, $curso, $turma, $polo]) {
            EquipeVinculo::create(['login' => $login, 'nome' => $nome, 'cargo' => 'mediador', 'curso_codigo' => $curso, 'turma_id' => $turma, 'polo' => $polo, 'criado_por' => 'equipe.sted']);
        }

        // Cargos que o SIGAA não registra, vinculados no painel.
        EquipeVinculo::create(['login' => 'helena.moura', 'nome' => 'Helena Moura', 'cargo' => 'coordenador_tutoria', 'curso_codigo' => 'LC-EAD', 'criado_por' => 'equipe.sted']);
        EquipeVinculo::create(['login' => 'ines.duarte', 'nome' => 'Inês Duarte', 'cargo' => 'interprete', 'curso_codigo' => 'CC', 'turma_id' => 'comp301-01', 'criado_por' => 'equipe.sted']);

        // Conversa da equipe (fora da vista dos alunos).
        $m = MensagemEquipe::create(['turma_id' => 'comp301-01', 'autor_login' => 'silvia.andrade', 'autor_nome' => 'Sílvia Andrade', 'autor_papel' => 'Mediador pedagógico',
            'texto' => 'Pedro e Carla não entregaram o questionário 1. Posso abrir a reposição para os dois?', 'created_at' => now()->subDays(2)]);
        MensagemEquipe::create(['turma_id' => 'comp301-01', 'resposta_a' => $m->id, 'autor_login' => 'davi.viana', 'autor_nome' => 'Davi Viana', 'autor_papel' => 'Professor regente',
            'texto' => 'Pode, até sexta. Eu lanço a nota depois.', 'created_at' => now()->subDays(2)->addHours(3)]);
        MensagemEquipe::create(['turma_id' => 'lc110-01', 'autor_login' => 'helena.moura', 'autor_nome' => 'Helena Moura', 'autor_papel' => 'Coordenação de tutoria',
            'texto' => 'Lembrete: presença da aula on-line 1 precisa ser registrada até amanhã, por polo.', 'created_at' => now()->subDay()]);
    }

    /** Respostas fictícias em torno de uma média, incluindo professor e mediação da turma COMP-301. */
    private function respostas(CicloAvaliacao $ciclo, int $quantas, float $media): void
    {
        $comentarios = ['Gostaria de receber aviso antes do prazo acabar.', 'O vídeo às vezes não carrega no celular.', 'A fila de dúvidas ajudou muito.', 'Mais encontros síncronos à noite.'];
        $nota = fn () => max(1, min($ciclo->escala, (int) round($media + (mt_rand(-250, 250) / 100))));
        // Mesma chave que Avaliacoes::avaliados() gera para a turma, a pessoa e o bloco.
        $pessoa = fn ($turma, $login, $bloco) => substr(sha1("$turma|$login|$bloco"), 0, 12);
        $ids = fn ($bloco) => collect($ciclo->perguntas)->where('bloco', $bloco)->pluck('id')->all();

        for ($i = 1; $i <= $quantas; $i++) {
            $geral = [];
            foreach ($ciclo->perguntas as $p) {
                if (in_array($p['bloco'], ['docente', 'tutoria'], true)) {
                    continue;
                }
                $geral[$p['id']] = $p['tipo'] === 'escala' ? $nota() : ($i <= count($comentarios) ? $comentarios[$i - 1] : null);
            }

            $pessoas = [];
            if ($ciclo->publico === 'discentes') {
                $turma = 'COMP-301 · Desenvolvimento de Software';
                $pessoas[$pessoa('comp301-01', 'davi.viana', 'docente')] = ['bloco' => 'docente', 'nome' => 'Davi Viana', 'papel' => 'Professor regente', 'turma' => $turma,
                    'respostas' => array_map(fn () => $nota(), array_flip($ids('docente')))];
                $pessoas[$pessoa('comp301-01', 'silvia.andrade', 'tutoria')] = ['bloco' => 'tutoria', 'nome' => 'Sílvia Andrade', 'papel' => 'Mediador pedagógico', 'turma' => $turma,
                    'respostas' => array_map(fn () => $nota(), array_flip($ids('tutoria')))];
            }

            $ciclo->respostas()->create([
                'respondente' => CicloAvaliacao::respondente($ciclo->id, "demo-$i"),
                'papel' => $ciclo->publico === 'discentes' ? 'discente' : 'docente',
                'respostas' => ['geral' => array_filter($geral, fn ($v) => $v !== null), 'pessoas' => $pessoas],
            ]);
        }
    }
}
