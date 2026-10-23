<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Papéis do AVA além de aluno e professor (que vêm do SIGAA), com as permissões de cada um
 * (Administração › Papéis e permissões). Já vêm cadastrados os 15 papéis do Moodle UAB (homolog11), com as
 * permissões tiradas da exportação de cada papel (pasta papeisavamoodleUAB). A chave é a que os vínculos da
 * equipe usam (equipe_vinculos.cargo).
 */
return new class extends Migration
{
    private const TODAS_DOCENCIA = ['participantes', 'acompanhamento', 'forum_responder', 'forum_iniciar', 'notas_ver', 'notas_lancar', 'envios_ver', 'presenca_registrar', 'mensagens', 'conversa_equipe'];

    public function up(): void
    {
        Schema::create('papeis', function (Blueprint $table) {
            $table->id();
            $table->string('chave', 40)->unique();
            $table->string('nome', 80);
            $table->string('descricao', 300)->nullable();
            $table->string('origem_moodle', 60)->nullable(); // shortname do papel no Moodle UAB
            $table->string('escopo', 10)->default('curso'); // curso | polo | turma
            $table->boolean('aparece_para_aluno')->default(false); // intérprete e monitoria aparecem na turma do aluno
            $table->json('permissoes');
            $table->boolean('ativo')->default(true);
            $table->unsignedSmallInteger('ordem')->default(0);
            $table->string('atualizado_por')->nullable();
            $table->timestamps();
        });

        $d = self::TODAS_DOCENCIA;
        $sem = fn (array $tirar, array $base = self::TODAS_DOCENCIA) => array_values(array_diff($base, $tirar));
        $papeis = [
            ['mediador', 'Mediador pedagógico', 'Antigo tutor a distância. Acompanha os alunos do seu polo, responde dúvidas, lança notas e presença.', 'mediadorpedagogico', 'turma', false, $sem(['forum_iniciar'])],
            ['tutor_administrativo', 'Tutor administrativo', 'Antigo tutor presencial. Apoio no polo: presença, fórum e mensagens, sem notas.', 'tutoradministrativo', 'polo', false, $sem(['notas_ver', 'notas_lancar', 'envios_ver'])],
            ['coordenador_curso', 'Coordenação de curso', 'Acessa as disciplinas do curso e acompanha todos os polos.', 'coordenadoradecurso', 'curso', false, [...$d, 'todos_polos']],
            ['coordenador_tutoria', 'Coordenação de tutoria', 'Acompanha a mediação de todos os polos; responde, mas não abre tópicos no fórum.', 'coordenadordetutoria', 'curso', false, [...$sem(['forum_iniciar']), 'todos_polos']],
            ['coordenador_polo', 'Coordenação de polo', 'Acompanha os alunos e a equipe do seu polo.', 'coordenadordepolo', 'polo', false, $d],
            ['pedagogo', 'Pedagogia', 'Mesmas permissões do professor, sem editar o conteúdo.', 'pedagoga', 'curso', false, [...$d, 'todos_polos']],
            ['supervisor_ead', 'Supervisão EaD', 'Acompanha as disciplinas e pode mostrar ou ocultar unidades (liberação).', 'supervisoread', 'curso', false, [...$d, 'todos_polos', 'liberacao']],
            ['supervisor_tcc', 'Supervisão de TCC', 'Mesmas atribuições da coordenação de curso, com a atividade de TCC.', 'supervisortcc', 'curso', false, [...$d, 'todos_polos']],
            ['supervisor_estagio', 'Supervisão de estágio', 'Acompanha e avalia as atividades de estágio, sem registrar presença.', 'supervisordeestagio', 'turma', false, $sem(['presenca_registrar'])],
            ['secretaria', 'Secretaria do curso', 'Acompanha notas, envios e relatórios de todos os polos, sem lançar notas nem presença.', 'secretariao', 'curso', false, [...$sem(['notas_lancar', 'presenca_registrar']), 'todos_polos']],
            ['interprete', 'Intérprete de Libras', 'Ajuda os alunos nas atividades que pedem interpretação. Aparece na turma do aluno.', 'interpreter', 'turma', true, ['participantes', 'acompanhamento', 'forum_responder', 'forum_iniciar', 'mensagens', 'conversa_equipe']],
            ['monitor', 'Monitoria', 'Aluno com bom desempenho que apoia a disciplina. Aparece na turma do aluno.', 'monitor', 'turma', true, ['participantes', 'acompanhamento', 'forum_responder', 'notas_ver', 'envios_ver']],
            ['estagiario', 'Estagiário', 'Apoio à docência, com as permissões do professor não editor.', 'estagiario', 'turma', false, [...$d, 'todos_polos']],
            ['assistente_docencia', 'Assistente à docência', 'Apoio à docência, com as permissões do professor não editor.', 'assistenteadocencia', 'turma', false, $d],
            ['pesquisador', 'Pesquisa', 'Somente leitura das respostas das pesquisas, sem acesso às notas.', 'pesquisador', 'curso', false, ['participantes']],
        ];
        foreach ($papeis as $n => [$chave, $nome, $descricao, $origem, $escopo, $aluno, $permissoes]) {
            DB::table('papeis')->insert([
                'chave' => $chave, 'nome' => $nome, 'descricao' => $descricao, 'origem_moodle' => $origem, 'escopo' => $escopo,
                'aparece_para_aluno' => $aluno, 'permissoes' => json_encode(array_values(array_unique($permissoes))), 'ativo' => true,
                'ordem' => $n, 'atualizado_por' => 'importação Moodle UAB', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('papeis');
    }
};
