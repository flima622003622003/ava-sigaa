<?php

namespace App\Sigaa\Mock;

use Illuminate\Support\Carbon;

/**
 * Dados fictícios. Nomes, turmas e notas não correspondem a pessoas reais.
 */
class DadosExemplo
{
    public static function montar(Carbon $hoje): array
    {
        $d = fn (int $dias, string $hora = '23:59') => $hoje->copy()->addDays($dias)->setTimeFromTimeString($hora)->toIso8601String();
        $dia = fn (int $dias) => $hoje->copy()->addDays($dias)->toDateString();

        $joao = '2024001234';

        $alunos = [
            $joao => 'João Silva',
            '2024001101' => 'Ana Lima',
            '2024001102' => 'Bruno Carvalho',
            '2024001103' => 'Carla Nunes',
            '2024001104' => 'Diego Ferreira',
            '2024001105' => 'Elisa Moraes',
            '2024001106' => 'Felipe Rocha',
            '2024001107' => 'Gabriela Teixeira',
            '2024001108' => 'Lucas Pereira',
            '2024001109' => 'Mariana Duarte',
            '2024001110' => 'Pedro Almeida',
            '2024001111' => 'Rafael Monteiro',
        ];

        // Chaves numéricas viram int no PHP; a matrícula é sempre string.
        $turmaComp301 = array_map('strval', array_keys($alunos));

        // Curso a distância (UAB): cada aluno está vinculado a um polo.
        $bianca = '2025200101';
        $alunosEad = [
            $bianca => ['Bianca Sousa', 'Codó'],
            '2025200102' => ['Caio Araújo', 'Codó'],
            '2025200103' => ['Débora Lins', 'Codó'],
            '2025200104' => ['Everton Matos', 'Codó'],
            '2025200105' => ['Fabiana Reis', 'Codó'],
            '2025200106' => ['Hugo Batista', 'Grajaú'],
            '2025200107' => ['Isadora Melo', 'Grajaú'],
            '2025200108' => ['Jonas Furtado', 'Grajaú'],
            '2025200109' => ['Karen Pinheiro', 'Grajaú'],
        ];
        $turmaEad = array_map('strval', array_keys($alunosEad));

        // Segundo curso UAB, com outros polos: a mesma equipe atua nos dois cursos (professor em ambos,
        // mediadora em Codó num curso e em Grajaú no outro).
        $alunosLm = [
            '2025300101' => ['Lara Gomes', 'Grajaú'],
            '2025300102' => ['Mateus Sá', 'Grajaú'],
            '2025300103' => ['Nina Prates', 'Grajaú'],
            '2025300104' => ['Otávio Brito', 'Pinheiro'],
            '2025300105' => ['Paula Dias', 'Pinheiro'],
            '2025300106' => ['Quésia Lopes', 'Pinheiro'],
        ];
        $turmaLm = array_map('strval', array_keys($alunosLm));

        $cursos = [
            'CC' => ['codigo' => 'CC', 'nome' => 'Ciência da Computação', 'modalidade' => 'presencial'],
            'LC-EAD' => ['codigo' => 'LC-EAD', 'nome' => 'Licenciatura em Computação (UAB)', 'modalidade' => 'ead'],
            'LM-EAD' => ['codigo' => 'LM-EAD', 'nome' => 'Licenciatura em Matemática (UAB)', 'modalidade' => 'ead'],
        ];

        $docente = fn ($login, $nome, $papel, $polo = null) => array_filter([
            'login' => $login,
            'nome' => $nome,
            'papel' => $papel,
            'polo' => $polo,
            'iniciais' => collect(explode(' ', $nome))->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode(''),
        ]);

        $turma = fn (array $t) => $t + [
            'periodo' => '2026.2',
            'curso' => $cursos['CC'],
            'polos' => [],
            'turma' => '01',
            'media_aprovacao' => 7.0,
            'frequencia_minima' => 75,
            'ementa' => null,
            'objetivos' => [],
            'bibliografia' => ['basica' => [], 'complementar' => []],
            'url_sigaa' => 'https://sigaa.ufma.br/sigaa/ava/index.jsf',
        ];

        $turmas = [
            'comp301-01' => $turma([
                'id' => 'comp301-01',
                'codigo' => 'COMP-301',
                'nome' => 'Desenvolvimento de Software',
                'ch_total' => 60, 'ch_presencial' => 45, 'ch_distancia' => 15,
                'horario' => 'Seg e Qua, 14h às 15h40',
                'docentes' => [
                    $docente('davi.viana', 'Davi Viana', 'regente'),
                    // Presencial: mediadora da turma, sem polo. A Marina fica só nos exemplos da EaD.
                    $docente('silvia.andrade', 'Sílvia Andrade', 'mediador'),
                ],
                'matriculados' => $turmaComp301,
                'ementa' => 'Conceitos de Engenharia de Software. Processo de desenvolvimento de software. Levantamento, especificação e análise de requisitos. Métodos de desenvolvimento. Verificação, validação e manutenção de software. Planejamento e gestão de projetos.',
                'objetivos' => [
                    'Entender conceitos básicos sobre engenharia de software',
                    'Promover a reflexão sobre as etapas básicas do processo de desenvolvimento',
                    'Aproximar os estudantes da realidade prática do desenvolvimento de software',
                ],
                'bibliografia' => [
                    'basica' => [
                        ['referencia' => 'PRESSMAN, R. S. Engenharia de Software. São Paulo: Makron Books, 1995.', 'virtual' => true],
                        ['referencia' => 'SOMMERVILLE, I. Engenharia de Software. 6. ed. São Paulo: Prentice-Hall, 2003.', 'virtual' => true],
                        ['referencia' => 'PFLEEGER, S. L. Engenharia de Software: teoria e prática. 2. ed. Prentice Hall, 2004.', 'virtual' => false],
                    ],
                    'complementar' => [
                        ['referencia' => 'CARVALHO, A. R. Introdução à Engenharia de Software. Campinas: Editora da Unicamp, 2001.', 'virtual' => false],
                        ['referencia' => 'FOWLER, M. UML Essencial. 3. ed. Porto Alegre: Bookman, 2005.', 'virtual' => true],
                        ['referencia' => 'BECK, K. Programação Extrema Explicada. Porto Alegre: Bookman, 2004.', 'virtual' => false],
                    ],
                ],
            ]),
            'comp305-01' => $turma([
                'id' => 'comp305-01', 'codigo' => 'COMP-305', 'nome' => 'Banco de Dados',
                'ch_total' => 60, 'ch_presencial' => 60, 'ch_distancia' => 0, 'horario' => 'Ter e Qui, 8h às 9h40',
                'docentes' => [$docente('carlos.mendes', 'Carlos Mendes', 'regente')],
                'matriculados' => [$joao, '2024001101', '2024001103'],
            ]),
            'mat204-01' => $turma([
                'id' => 'mat204-01', 'codigo' => 'MAT-204', 'nome' => 'Probabilidade e Estatística',
                'ch_total' => 60, 'ch_presencial' => 48, 'ch_distancia' => 12, 'horario' => 'Seg e Qua, 10h às 11h40',
                'docentes' => [$docente('ana.ribeiro', 'Ana Ribeiro', 'regente')],
                'matriculados' => [$joao, '2024001104'],
            ]),
            'comp310-01' => $turma([
                'id' => 'comp310-01', 'codigo' => 'COMP-310', 'nome' => 'Redes de Computadores',
                'ch_total' => 60, 'ch_presencial' => 60, 'ch_distancia' => 0, 'horario' => 'Sex, 14h às 17h30',
                'docentes' => [$docente('rui.barros', 'Rui Barros', 'regente')],
                'matriculados' => [$joao],
            ]),
            'comp320-01' => $turma([
                'id' => 'comp320-01', 'codigo' => 'COMP-320', 'nome' => 'Interação Humano-Computador',
                'ch_total' => 60, 'ch_presencial' => 42, 'ch_distancia' => 18, 'horario' => 'Ter, 14h às 17h30',
                'docentes' => [$docente('lia.prado', 'Lia Prado', 'regente'), $docente('silvia.andrade', 'Sílvia Andrade', 'mediador')],
                'matriculados' => [$joao, '2024001105'],
            ]),
            'lc110-01' => $turma([
                'id' => 'lc110-01', 'codigo' => 'LC-110', 'nome' => 'Fundamentos da Educação a Distância',
                'curso' => $cursos['LC-EAD'], 'polos' => ['Codó', 'Grajaú'],
                'ch_total' => 60, 'ch_presencial' => 12, 'ch_distancia' => 48, 'horario' => 'Encontros no polo aos sábados, 8h às 12h',
                'docentes' => [
                    $docente('paulo.ramos', 'Paulo Ramos', 'regente'),
                    // Na UAB, a mediação é por polo (no Moodle, um grupo por polo). Tutor administrativo: retirado por enquanto.
                    $docente('marina.costa', 'Marina Costa', 'mediador', 'Codó'),
                    // Polo grande com duas mediadoras: os subgrupos (Codó 1, Codó 2) ficam no AVA.
                    $docente('rita.campos', 'Rita Campos', 'mediador', 'Codó'),
                    $docente('joana.reis', 'Joana Reis', 'mediador', 'Grajaú'),
                ],
                'matriculados' => $turmaEad,
                'ementa' => 'Histórico e fundamentos da educação a distância. Ambientes virtuais de aprendizagem. Papéis de professor, tutor e estudante. Estratégias de estudo autônomo.',
                'objetivos' => ['Compreender a organização da EaD no Sistema UAB', 'Desenvolver estratégias de estudo autônomo no AVA'],
                'bibliografia' => [
                    'basica' => [['referencia' => 'MOORE, M.; KEARSLEY, G. Educação a distância: uma visão integrada. São Paulo: Cengage, 2007.', 'virtual' => true]],
                    'complementar' => [['referencia' => 'BELLONI, M. L. Educação a distância. 5. ed. Campinas: Autores Associados, 2008.', 'virtual' => false]],
                ],
            ]),
            'lm120-01' => $turma([
                'id' => 'lm120-01', 'codigo' => 'LM-120', 'nome' => 'Tecnologias Digitais no Ensino de Matemática',
                'curso' => $cursos['LM-EAD'], 'polos' => ['Grajaú', 'Pinheiro'],
                'ch_total' => 60, 'ch_presencial' => 12, 'ch_distancia' => 48, 'horario' => 'Encontros no polo aos sábados, 14h às 18h',
                'docentes' => [
                    // O mesmo professor de LC-110, em outro curso.
                    $docente('paulo.ramos', 'Paulo Ramos', 'regente'),
                    // A mesma mediadora de LC-110 (lá no polo Codó), aqui no polo Grajaú.
                    $docente('marina.costa', 'Marina Costa', 'mediador', 'Grajaú'),
                    $docente('joana.reis', 'Joana Reis', 'mediador', 'Pinheiro'),
                ],
                'matriculados' => $turmaLm,
                'ementa' => 'Softwares de geometria dinâmica, planilhas e calculadoras no ensino de Matemática. Planejamento de aulas com tecnologias digitais.',
                'objetivos' => ['Usar geometria dinâmica para explorar propriedades', 'Planejar uma aula de Matemática com tecnologia digital'],
                'bibliografia' => [
                    'basica' => [['referencia' => 'BORBA, M. C.; PENTEADO, M. G. Informática e Educação Matemática. 6. ed. Belo Horizonte: Autêntica, 2019.', 'virtual' => true]],
                    'complementar' => [],
                ],
            ]),
        ];

        // Sem link real nos dados de exemplo: a tela mostra onde o vídeo do SIGAA vai aparecer.
        $video = null;

        $topicos = [
            'comp301-01' => [
                [
                    'id' => 'u1', 'ordem' => 1, 'titulo' => 'Unidade 1: Conceitos básicos e processos',
                    'inicio' => $dia(-14), 'fim' => $dia(-8),
                    'descricao' => 'O que é engenharia de software, por que ela existe e quais problemas tenta resolver.',
                    'objetivos' => ['Definir engenharia de software', 'Reconhecer os custos de um software mal especificado'],
                    'itens' => [
                        ['id' => 'u1-i1', 'tipo' => 'video', 'titulo' => 'Apresentação do professor', 'duracao' => '4 min', 'url' => $video],
                        ['id' => 'u1-i2', 'tipo' => 'video', 'titulo' => 'Conceitos de engenharia de software', 'duracao' => '23 min', 'url' => $video, 'transcricao' => true],
                        ['id' => 'u1-i3', 'tipo' => 'atividade', 'atividade_id' => 'a1'],
                        ['id' => 'u1-i4', 'tipo' => 'atividade', 'atividade_id' => 'a2'],
                        ['id' => 'u1-i5', 'tipo' => 'atividade', 'atividade_id' => 'a3'],
                    ],
                ],
                [
                    'id' => 'u2', 'ordem' => 2, 'titulo' => 'Unidade 2: Requisitos e projeto de software',
                    'inicio' => $dia(-2), 'fim' => $dia(5),
                    'descricao' => 'Modelos de processo e as atividades presentes em qualquer ciclo de desenvolvimento. Para esta unidade, leia antes o capítulo 2 de Sommerville.',
                    'objetivos' => ['Comparar os modelos cascata, incremental e iterativo', 'Reconhecer as atividades básicas de um processo de software', 'Escrever requisitos verificáveis'],
                    'itens' => [
                        ['id' => 'u2-i1', 'tipo' => 'material', 'titulo' => 'Apresentação da unidade', 'formato' => 'Leitura'],
                        ['id' => 'u2-i2', 'tipo' => 'video', 'titulo' => 'Requisitos: conceitos', 'duracao' => '23 min', 'url' => $video, 'transcricao' => true],
                        ['id' => 'u2-i3', 'tipo' => 'video', 'titulo' => 'Processo de desenvolvimento de software', 'duracao' => '18 min', 'url' => $video, 'transcricao' => true, 'arquivo' => 'Slides (PDF, 2,1 MB)'],
                        ['id' => 'u2-i4', 'tipo' => 'atividade', 'atividade_id' => 'a4'],
                        ['id' => 'u2-i5', 'tipo' => 'material', 'titulo' => 'Leitura: cap. 2 (Sommerville)', 'formato' => 'Biblioteca virtual'],
                        ['id' => 'u2-i6', 'tipo' => 'atividade', 'atividade_id' => 'a6'],
                        ['id' => 'u2-i7', 'tipo' => 'atividade', 'atividade_id' => 'a5'],
                        ['id' => 'u2-i8', 'tipo' => 'atividade', 'atividade_id' => 'a7'],
                    ],
                ],
                [
                    'id' => 'u3', 'ordem' => 3, 'titulo' => 'Unidade 3: Verificação e validação',
                    'inicio' => $dia(7), 'fim' => $dia(13),
                    'descricao' => 'Testes, inspeções e como saber se o software faz o que deveria.',
                    'objetivos' => ['Diferenciar verificação de validação', 'Planejar testes de unidade e de aceitação'],
                    'itens' => [
                        ['id' => 'u3-i1', 'tipo' => 'video', 'titulo' => 'Verificação e validação', 'duracao' => '20 min', 'url' => $video],
                        ['id' => 'u3-i2', 'tipo' => 'atividade', 'atividade_id' => 'a8'],
                    ],
                ],
            ],
            'mat204-01' => [
                [
                    'id' => 'u1', 'ordem' => 1, 'titulo' => 'Unidade 1: Variáveis aleatórias discretas',
                    'inicio' => $dia(-10), 'fim' => $dia(6),
                    'descricao' => 'Distribuições binomial, geométrica e de Poisson.',
                    'objetivos' => ['Calcular probabilidades com distribuições discretas'],
                    'itens' => [
                        ['id' => 'm1-i1', 'tipo' => 'video', 'titulo' => 'Distribuição binomial', 'duracao' => '16 min', 'url' => $video],
                        ['id' => 'm1-i2', 'tipo' => 'atividade', 'atividade_id' => 'a10'],
                        ['id' => 'm1-i3', 'tipo' => 'atividade', 'atividade_id' => 'a9'],
                    ],
                ],
            ],
            'comp305-01' => [
                [
                    'id' => 'u1', 'ordem' => 1, 'titulo' => 'Unidade 1: Modelagem conceitual',
                    'inicio' => $dia(-7), 'fim' => $dia(4),
                    'descricao' => 'Modelo entidade-relacionamento.',
                    'objetivos' => ['Construir um modelo ER a partir de requisitos'],
                    'itens' => [
                        ['id' => 'b1-i1', 'tipo' => 'material', 'titulo' => 'Notas de aula: modelo ER', 'formato' => 'PDF'],
                        ['id' => 'b1-i2', 'tipo' => 'atividade', 'atividade_id' => 'a11'],
                    ],
                ],
            ],
            'comp310-01' => [
                ['id' => 'u1', 'ordem' => 1, 'titulo' => 'Unidade 1: Camadas e protocolos', 'inicio' => $dia(-14), 'fim' => $dia(7),
                    'descricao' => 'Modelo de camadas, TCP/IP.', 'objetivos' => [], 'itens' => [['id' => 'r1-i1', 'tipo' => 'atividade', 'atividade_id' => 'a12']]],
            ],
            'lc110-01' => [
                [
                    'id' => 'u1', 'ordem' => 1, 'titulo' => 'Unidade 1: O que é estudar a distância',
                    'inicio' => $dia(-6), 'fim' => $dia(8),
                    'descricao' => 'Como funciona o curso no Sistema UAB: o AVA, o polo, o tutor a distância e o tutor presencial.',
                    'objetivos' => ['Organizar uma rotina de estudo semanal', 'Saber a quem recorrer em cada tipo de dúvida'],
                    'itens' => [
                        ['id' => 'e1-i1', 'tipo' => 'video', 'titulo' => 'Boas-vindas do professor formador', 'duracao' => '6 min', 'url' => $video, 'transcricao' => true],
                        ['id' => 'e1-i2', 'tipo' => 'material', 'titulo' => 'Guia do estudante UAB', 'formato' => 'PDF acessível'],
                        ['id' => 'e1-i3', 'tipo' => 'atividade', 'atividade_id' => 'e1'],
                        ['id' => 'e1-i4', 'tipo' => 'atividade', 'atividade_id' => 'e2'],
                        ['id' => 'e1-i7', 'tipo' => 'atividade', 'atividade_id' => 'e5'],
                        ['id' => 'e1-i5', 'tipo' => 'atividade', 'atividade_id' => 'e4'],
                        ['id' => 'e1-i6', 'tipo' => 'atividade', 'atividade_id' => 'e3'],
                    ],
                ],
            ],
            'lm120-01' => [
                [
                    'id' => 'u1', 'ordem' => 1, 'titulo' => 'Unidade 1: Geometria dinâmica',
                    'inicio' => $dia(-4), 'fim' => $dia(10),
                    'descricao' => 'Construções no GeoGebra e o que elas mostram que o papel não mostra.',
                    'objetivos' => ['Fazer construções robustas no GeoGebra'],
                    'itens' => [
                        ['id' => 'm1-i1', 'tipo' => 'video', 'titulo' => 'Primeiros passos no GeoGebra', 'duracao' => '12 min', 'url' => $video, 'transcricao' => true],
                        ['id' => 'm1-i2', 'tipo' => 'atividade', 'atividade_id' => 'm1'],
                        ['id' => 'm1-i3', 'tipo' => 'atividade', 'atividade_id' => 'm2'],
                    ],
                ],
            ],
            'comp320-01' => [
                ['id' => 'u1', 'ordem' => 1, 'titulo' => 'Unidade 1: Usabilidade', 'inicio' => $dia(-14), 'fim' => $dia(7),
                    'descricao' => 'Heurísticas de Nielsen.', 'objetivos' => [], 'itens' => [['id' => 'h1-i1', 'tipo' => 'atividade', 'atividade_id' => 'a13']]],
            ],
        ];

        // Quem entregou o quê. Pedro e Carla estão atrasados de propósito.
        $todosMenos = fn (array $exceto) => array_fill_keys(array_diff($turmaComp301, $exceto), null);
        $entregues = function (array $quem, string $quando) {
            return array_map(fn () => $quando, $quem);
        };

        // Aulas on-line e encontros têm lista de presença (matrícula => presente) e, depois, a gravação.
        $atividade = fn (array $a) => $a + ['abre' => null, 'avaliacao' => null, 'entregas' => [], 'descricao' => null, 'link' => null, 'gravacao' => null, 'presencas' => []];
        $presencas = fn (array $todos, array $faltaram) => array_map(fn ($m) => ! in_array($m, $faltaram, true), array_combine($todos, $todos));

        $atividades = [
            $atividade(['id' => 'a1', 'turma_id' => 'comp301-01', 'topico_id' => 'u1', 'tipo' => 'forum', 'modalidade' => 'assincrona',
                'titulo' => 'Fórum 1: modelos de processo', 'prazo' => $d(-9), 'avaliacao' => 'Participação na 1ª avaliação',
                'entregas' => $entregues($todosMenos(['2024001110']), $d(-10, '20:15'))]),
            $atividade(['id' => 'a2', 'turma_id' => 'comp301-01', 'topico_id' => 'u1', 'tipo' => 'questionario', 'modalidade' => 'assincrona',
                'titulo' => 'Questionário 1: avaliação', 'prazo' => $d(-8), 'avaliacao' => 'Vale 4,0 na 1ª avaliação',
                'entregas' => $entregues($todosMenos(['2024001110', '2024001103']), $d(-9, '21:40'))]),
            $atividade(['id' => 'a4', 'turma_id' => 'comp301-01', 'topico_id' => 'u2', 'tipo' => 'forum', 'modalidade' => 'assincrona',
                'titulo' => 'Fórum: qual modelo de processo sua equipe usaria?', 'prazo' => $d(3), 'avaliacao' => 'Conta para a 2ª avaliação',
                'entregas' => $entregues([$joao => 1, '2024001101' => 1, '2024001108' => 1, '2024001109' => 1], $d(-1, '19:02'))]),
            $atividade(['id' => 'a6', 'turma_id' => 'comp301-01', 'topico_id' => 'u2', 'tipo' => 'tarefa', 'modalidade' => 'assincrona',
                'titulo' => 'Tarefa: documento de requisitos', 'prazo' => $d(4), 'avaliacao' => 'Vale 3,0 na 2ª avaliação',
                'descricao' => 'Envie em PDF o documento de requisitos do projeto da sua equipe.',
                // Atividade em grupo: uma entrega da equipe vale para todos os membros (Equipe 1 já entregou).
                'entregas' => $entregues([$joao => 1, '2024001101' => 1, '2024001105' => 1, '2024001108' => 1], $d(-1, '10:30'))]),
            $atividade(['id' => 'a5', 'turma_id' => 'comp301-01', 'topico_id' => 'u2', 'tipo' => 'questionario', 'modalidade' => 'assincrona',
                'titulo' => 'Questionário de fixação', 'prazo' => $d(5), 'avaliacao' => null,
                'descricao' => 'Não vale nota. Correção automática com comentário.']),
            $atividade(['id' => 'a3', 'turma_id' => 'comp301-01', 'topico_id' => 'u1', 'tipo' => 'encontro', 'modalidade' => 'sincrona',
                'titulo' => 'Aula on-line 1: processos de software', 'prazo' => $d(-10, '19:30'),
                'descricao' => '19h30 às 21h30, com o professor.', 'gravacao' => 'https://sigaa.ufma.br',
                'presencas' => $presencas($turmaComp301, ['2024001110', '2024001103'])]),
            $atividade(['id' => 'a7', 'turma_id' => 'comp301-01', 'topico_id' => 'u2', 'tipo' => 'encontro', 'modalidade' => 'sincrona_mediada',
                'titulo' => 'Encontro síncrono: dúvidas da Unidade 2', 'prazo' => $d(1, '19:00'), 'avaliacao' => null,
                'descricao' => '19h às 20h30, com a mediadora. O link é liberado 15 minutos antes.', 'link' => 'https://conferenciaweb.rnp.br']),
            $atividade(['id' => 'a8', 'turma_id' => 'comp301-01', 'topico_id' => 'u3', 'tipo' => 'questionario', 'modalidade' => 'assincrona',
                'titulo' => 'Questionário 2', 'abre' => $d(7, '00:00'), 'prazo' => $d(12), 'avaliacao' => 'Vale 4,0 na 2ª avaliação']),

            $atividade(['id' => 'a10', 'turma_id' => 'mat204-01', 'topico_id' => 'u1', 'tipo' => 'tarefa', 'modalidade' => 'assincrona',
                'titulo' => 'Lista 2: probabilidade condicional', 'prazo' => $d(-5), 'avaliacao' => 'Vale 2,0 na 1ª avaliação',
                'entregas' => [$joao => $d(-6, '22:10')]]),
            $atividade(['id' => 'a9', 'turma_id' => 'mat204-01', 'topico_id' => 'u1', 'tipo' => 'tarefa', 'modalidade' => 'assincrona',
                'titulo' => 'Lista 3: distribuições discretas', 'prazo' => $d(6), 'avaliacao' => 'Vale 2,0 na 1ª avaliação']),
            $atividade(['id' => 'a11', 'turma_id' => 'comp305-01', 'topico_id' => 'u1', 'tipo' => 'tarefa', 'modalidade' => 'assincrona',
                'titulo' => 'Modelo ER da biblioteca', 'prazo' => $d(2), 'avaliacao' => 'Vale 2,0 na 1ª avaliação']),
            $atividade(['id' => 'a12', 'turma_id' => 'comp310-01', 'topico_id' => 'u1', 'tipo' => 'questionario', 'modalidade' => 'assincrona',
                'titulo' => 'Questionário: camadas', 'prazo' => $d(-3), 'entregas' => [$joao => $d(-4, '18:00')]]),
            $atividade(['id' => 'a13', 'turma_id' => 'comp320-01', 'topico_id' => 'u1', 'tipo' => 'forum', 'modalidade' => 'assincrona',
                'titulo' => 'Fórum: avalie um site da UFMA', 'prazo' => $d(-2), 'entregas' => [$joao => $d(-3, '16:45')]]),

            $atividade(['id' => 'e1', 'turma_id' => 'lc110-01', 'topico_id' => 'u1', 'tipo' => 'forum', 'modalidade' => 'assincrona',
                'titulo' => 'Fórum de apresentação', 'prazo' => $d(-1), 'avaliacao' => 'Participação (1,0)',
                'entregas' => array_fill_keys([$bianca, '2025200102', '2025200103', '2025200106', '2025200107'], $d(-3, '21:00'))]),
            $atividade(['id' => 'e2', 'turma_id' => 'lc110-01', 'topico_id' => 'u1', 'tipo' => 'tarefa', 'modalidade' => 'assincrona',
                'titulo' => 'Tarefa: meu plano de estudos', 'prazo' => $d(5), 'avaliacao' => 'Vale 3,0 na 1ª avaliação',
                'descricao' => 'Monte sua rotina semanal de estudo e envie em PDF.']),
            $atividade(['id' => 'm1', 'turma_id' => 'lm120-01', 'topico_id' => 'u1', 'tipo' => 'forum', 'modalidade' => 'assincrona',
                'titulo' => 'Fórum: uma construção que surpreendeu você', 'prazo' => $d(6), 'avaliacao' => 'Participação (1,0)',
                'entregas' => array_fill_keys(['2025300101', '2025300104'], $d(-1, '20:00'))]),
            $atividade(['id' => 'm2', 'turma_id' => 'lm120-01', 'topico_id' => 'u1', 'tipo' => 'tarefa', 'modalidade' => 'assincrona',
                'titulo' => 'Tarefa: triângulo que não se desmancha', 'prazo' => $d(9), 'avaliacao' => 'Vale 3,0 na 1ª avaliação',
                'descricao' => 'Construa um triângulo equilátero que continue equilátero ao arrastar os vértices e envie o arquivo .ggb.']),
            $atividade(['id' => 'e5', 'turma_id' => 'lc110-01', 'topico_id' => 'u1', 'tipo' => 'tarefa', 'modalidade' => 'assincrona',
                'titulo' => 'Tarefa em grupo: mapa do polo', 'prazo' => $d(9), 'avaliacao' => 'Vale 2,0 na 1ª avaliação',
                'descricao' => 'Com seu grupo, mapeie os recursos do polo (laboratório, biblioteca, internet) e envie um PDF por grupo.']),
            $atividade(['id' => 'e3', 'turma_id' => 'lc110-01', 'topico_id' => 'u1', 'tipo' => 'encontro', 'modalidade' => 'presencial',
                'titulo' => 'Encontro presencial no polo', 'prazo' => $d(4, '08:00'),
                'descricao' => 'No laboratório do polo, com o tutor administrativo. Traga o plano de estudos.']),
            $atividade(['id' => 'e4', 'turma_id' => 'lc110-01', 'topico_id' => 'u1', 'tipo' => 'encontro', 'modalidade' => 'sincrona',
                'titulo' => 'Aula on-line 1: boas-vindas', 'prazo' => $d(-4, '19:30'),
                'descricao' => '19h30 às 21h30, com o professor e a mediação.', 'gravacao' => 'https://sigaa.ufma.br',
                'presencas' => $presencas($turmaEad, ['2025200104', '2025200108', '2025200109'])]),
        ];

        $notasComp301 = [
            $joao => ['nota' => 9.5, 'comentario' => 'Boa análise dos modelos. Faltou justificar a escolha do incremental.'],
            '2024001101' => ['nota' => 8.0, 'comentario' => null],
            '2024001102' => ['nota' => 7.5, 'comentario' => null],
            '2024001103' => ['nota' => 6.0, 'comentario' => 'Refaça o questionário de fixação antes da 2ª avaliação.'],
            '2024001104' => ['nota' => 8.5, 'comentario' => null],
            '2024001105' => ['nota' => 9.0, 'comentario' => null],
            '2024001106' => ['nota' => 7.0, 'comentario' => null],
            '2024001107' => ['nota' => 8.0, 'comentario' => null],
            '2024001108' => ['nota' => 7.5, 'comentario' => null],
            '2024001109' => ['nota' => 9.0, 'comentario' => null],
            '2024001110' => ['nota' => 4.5, 'comentario' => 'Não enviou o questionário 1.'],
            '2024001111' => ['nota' => 6.5, 'comentario' => null],
        ];

        // tipo: regular | reposicao (substitui a menor nota regular, se for maior) | final.
        $avaliacoes = [
            'comp301-01' => [
                ['id' => 'av1', 'nome' => '1ª avaliação', 'composicao' => 'Atividade presencial (6,0) + Questionário 1 (4,0)', 'data' => $dia(-8), 'presencial' => true, 'discursiva' => false, 'notas' => $notasComp301],
                ['id' => 'av2', 'nome' => '2ª avaliação', 'composicao' => 'Prova escrita presencial, discursiva (7,0) + Tarefa de requisitos (3,0)', 'data' => $dia(10), 'presencial' => true, 'discursiva' => true, 'notas' => []],
                ['id' => 'av3', 'nome' => '3ª avaliação', 'composicao' => 'Projeto em grupo (10,0)', 'data' => $dia(40), 'presencial' => false, 'discursiva' => false, 'notas' => []],
                ['id' => 'rep', 'tipo' => 'reposicao', 'nome' => 'Reposição', 'composicao' => 'Prova escrita (10,0), substitui a menor nota', 'data' => $dia(45), 'presencial' => true, 'discursiva' => true, 'notas' => []],
                ['id' => 'fin', 'tipo' => 'final', 'nome' => 'Avaliação final', 'composicao' => 'Prova escrita (10,0), para quem não atingiu a média', 'data' => $dia(50), 'presencial' => true, 'discursiva' => true, 'notas' => []],
            ],
            'mat204-01' => [
                ['id' => 'av1', 'nome' => '1ª avaliação', 'composicao' => 'Prova escrita (8,0) + Listas (2,0)', 'data' => $dia(9), 'presencial' => true, 'discursiva' => true, 'notas' => []],
                ['id' => 'av2', 'nome' => '2ª avaliação', 'composicao' => 'Prova escrita (10,0)', 'data' => $dia(35), 'presencial' => true, 'discursiva' => true, 'notas' => []],
            ],
            'comp305-01' => [['id' => 'av1', 'nome' => '1ª avaliação', 'composicao' => 'Prova (8,0) + Modelo ER (2,0)', 'data' => $dia(12), 'presencial' => true, 'discursiva' => true, 'notas' => []]],
            'comp310-01' => [['id' => 'av1', 'nome' => '1ª avaliação', 'composicao' => 'Prova (10,0)', 'data' => $dia(14), 'presencial' => true, 'discursiva' => true, 'notas' => []]],
            'lc110-01' => [
                ['id' => 'av1', 'nome' => '1ª avaliação', 'composicao' => 'Prova presencial no polo, discursiva (7,0) + Plano de estudos (3,0)', 'data' => $dia(18), 'presencial' => true, 'discursiva' => true, 'notas' => []],
                ['id' => 'rep', 'tipo' => 'reposicao', 'nome' => 'Reposição', 'composicao' => 'Prova presencial no polo (10,0), substitui a menor nota', 'data' => $dia(30), 'presencial' => true, 'discursiva' => true, 'notas' => []],
                ['id' => 'fin', 'tipo' => 'final', 'nome' => 'Avaliação final', 'composicao' => 'Prova presencial no polo (10,0)', 'data' => $dia(35), 'presencial' => true, 'discursiva' => true, 'notas' => []],
            ],
            'lm120-01' => [
                ['id' => 'av1', 'nome' => '1ª avaliação', 'composicao' => 'Prova presencial no polo (7,0) + Tarefa no GeoGebra (3,0)', 'data' => $dia(20), 'presencial' => true, 'discursiva' => true, 'notas' => []],
            ],
            'comp320-01' => [['id' => 'av1', 'nome' => '1ª avaliação', 'composicao' => 'Avaliação heurística em dupla (10,0)', 'data' => $dia(8), 'presencial' => false, 'discursiva' => true, 'notas' => []]],
        ];

        // Aulas já registradas no diário (datas) e índices das faltas por aluno.
        $aulas = fn (int $n) => collect(range($n, 1))->map(fn ($i) => $dia(-3 * $i))->values()->all();

        $frequencia = [
            'comp301-01' => ['aulas_previstas' => 30, 'aulas' => $aulas(12), 'faltas' => [
                $joao => [4], '2024001110' => [1, 3, 6, 8], '2024001103' => [2, 9, 10], '2024001111' => [5],
            ]],
            'mat204-01' => ['aulas_previstas' => 20, 'aulas' => $aulas(17), 'faltas' => [$joao => [2, 7, 11, 15]]],
            'comp305-01' => ['aulas_previstas' => 30, 'aulas' => $aulas(12), 'faltas' => []],
            'comp310-01' => ['aulas_previstas' => 15, 'aulas' => $aulas(6), 'faltas' => [$joao => [3]]],
            'comp320-01' => ['aulas_previstas' => 15, 'aulas' => $aulas(6), 'faltas' => []],
            // Na EaD o diário registra os encontros presenciais no polo.
            'lc110-01' => ['aulas_previstas' => 12, 'aulas' => [$dia(-3)], 'faltas' => ['2025200104' => [0], '2025200108' => [0]]],
            'lm120-01' => ['aulas_previstas' => 12, 'aulas' => [$dia(-3)], 'faltas' => ['2025300106' => [0]]],
        ];

        $avisos = [
            ['id' => 'n1', 'turma_id' => 'comp301-01', 'titulo' => 'Material da Unidade 2 disponível', 'texto' => 'Os vídeos e a leitura da Unidade 2 já estão no ar.', 'autor' => 'Davi Viana', 'publicado_em' => $d(0, '08:10')],
            ['id' => 'n2', 'turma_id' => 'mat204-01', 'titulo' => 'Prova 1 remarcada', 'texto' => 'A prova 1 passa para a semana que vem, no mesmo horário.', 'autor' => 'Ana Ribeiro', 'publicado_em' => $d(-1, '17:30')],
            ['id' => 'n3', 'turma_id' => 'comp301-01', 'titulo' => 'Encontro síncrono amanhã', 'texto' => 'Tragam as dúvidas sobre modelos de processo.', 'autor' => 'Sílvia Andrade', 'publicado_em' => $d(0, '07:45')],
            ['id' => 'n5', 'turma_id' => 'lc110-01', 'titulo' => 'Bem-vindos ao curso', 'texto' => 'O primeiro encontro no polo é neste sábado.', 'autor' => 'Paulo Ramos', 'publicado_em' => $d(-2, '09:00')],
            ['id' => 'n6', 'turma_id' => 'lm120-01', 'titulo' => 'Instalem o GeoGebra', 'texto' => 'Os computadores dos polos já têm o GeoGebra; em casa, use a versão on-line.', 'autor' => 'Paulo Ramos', 'publicado_em' => $d(-1, '10:00')],
            ['id' => 'n4', 'turma_id' => 'comp320-01', 'titulo' => 'Duplas da avaliação heurística', 'texto' => 'A lista de duplas está no plano de curso.', 'autor' => 'Lia Prado', 'publicado_em' => $d(-4, '11:00')],
        ];

        $forum = [
            ['id' => 'f1', 'turma_id' => 'comp301-01', 'topico_id' => 'u2', 'resposta_a' => null, 'autor' => 'Lucas Pereira', 'papel' => 'discente',
                'texto' => 'No modelo incremental, cada incremento precisa ser entregue ao cliente?', 'publicado_em' => $d(-1, '14:20')],
            ['id' => 'f2', 'turma_id' => 'comp301-01', 'topico_id' => 'u2', 'resposta_a' => 'f1', 'autor' => 'Sílvia Andrade', 'papel' => 'mediador',
                'texto' => 'Não precisa. O incremento pode ser só interno, para validação da equipe. O vídeo fala disso em 12:30.', 'publicado_em' => $d(-1, '16:05')],
            ['id' => 'f3', 'turma_id' => 'comp301-01', 'topico_id' => 'u2', 'resposta_a' => null, 'autor' => 'Rafael Monteiro', 'papel' => 'discente',
                'texto' => 'Posso entregar a tarefa de requisitos em .docx em vez de PDF?', 'publicado_em' => $hoje->copy()->subHours(4)->toIso8601String()],
            ['id' => 'f4', 'turma_id' => 'comp301-01', 'topico_id' => 'u1', 'resposta_a' => null, 'autor' => 'Ana Lima', 'papel' => 'discente',
                'texto' => 'O questionário 1 considera o capítulo 3 também?', 'publicado_em' => $d(-3, '09:12')],
            ['id' => 'f5', 'turma_id' => 'lc110-01', 'topico_id' => 'u1', 'resposta_a' => null, 'autor' => 'Hugo Batista', 'papel' => 'discente',
                'texto' => 'Quem não puder ir ao encontro do polo no sábado perde a frequência?', 'publicado_em' => $d(-2, '20:40')],
            ['id' => 'f6', 'turma_id' => 'lc110-01', 'topico_id' => 'u1', 'resposta_a' => 'f5', 'autor' => 'Joana Reis', 'papel' => 'mediador',
                'texto' => 'Conta como falta, mas há reposição. Combine com o tutor presencial do seu polo.', 'publicado_em' => $d(-1, '08:15')],
            ['id' => 'f7', 'turma_id' => 'lc110-01', 'topico_id' => 'u1', 'resposta_a' => null, 'autor' => 'Débora Lins', 'papel' => 'discente',
                'texto' => 'O plano de estudos pode ser feito à mão e fotografado?', 'publicado_em' => $d(-2, '11:30')],
        ];

        $usuarios = [
            'joao.silva' => ['login' => 'joao.silva', 'nome' => 'João Silva', 'perfil' => 'discente', 'matricula' => $joao, 'curso' => $cursos['CC'], 'polo' => null],
            'bianca.sousa' => ['login' => 'bianca.sousa', 'nome' => 'Bianca Sousa', 'perfil' => 'discente', 'matricula' => $bianca, 'curso' => $cursos['LC-EAD'], 'polo' => 'Codó'],
            'davi.viana' => ['login' => 'davi.viana', 'nome' => 'Davi Viana', 'perfil' => 'docente', 'matricula' => null, 'curso' => null, 'polo' => null],
            'silvia.andrade' => ['login' => 'silvia.andrade', 'nome' => 'Sílvia Andrade', 'perfil' => 'docente', 'matricula' => null, 'curso' => null, 'polo' => null],
            'rita.campos' => ['login' => 'rita.campos', 'nome' => 'Rita Campos', 'perfil' => 'docente', 'matricula' => null, 'curso' => null, 'polo' => null],
            'marina.costa' => ['login' => 'marina.costa', 'nome' => 'Marina Costa', 'perfil' => 'docente', 'matricula' => null, 'curso' => null, 'polo' => null],
            'joana.reis' => ['login' => 'joana.reis', 'nome' => 'Joana Reis', 'perfil' => 'docente', 'matricula' => null, 'curso' => null, 'polo' => null],
            // Pessoas sem vínculo de turma no SIGAA: entram pelo cadastro de equipe do AVA.
            'helena.moura' => ['login' => 'helena.moura', 'nome' => 'Helena Moura', 'perfil' => 'tecnico', 'matricula' => null, 'curso' => null, 'polo' => null],
            'ines.duarte' => ['login' => 'ines.duarte', 'nome' => 'Inês Duarte', 'perfil' => 'tecnico', 'matricula' => null, 'curso' => null, 'polo' => null],
            'paulo.ramos' => ['login' => 'paulo.ramos', 'nome' => 'Paulo Ramos', 'perfil' => 'docente', 'matricula' => null, 'curso' => null, 'polo' => null],
            'equipe.sted' => ['login' => 'equipe.sted', 'nome' => 'Equipe STED', 'perfil' => 'tecnico', 'matricula' => null, 'curso' => null, 'polo' => null],
        ];

        // Grupos de atividade montados no SIGAA pelo professor (além do polo, que é o grupo da turma na EaD).
        // Trocar alguém de grupo é feito no SIGAA; o AVA só lê.
        $grupos = [
            'comp301-01' => [
                ['id' => 'g1', 'agrupamento' => 'Equipes do projeto', 'nome' => 'Equipe 1', 'atividades' => ['a6'], 'membros' => [$joao, '2024001101', '2024001105', '2024001108']],
                ['id' => 'g2', 'agrupamento' => 'Equipes do projeto', 'nome' => 'Equipe 2', 'atividades' => ['a6'], 'membros' => ['2024001102', '2024001103', '2024001106', '2024001109']],
                ['id' => 'g3', 'agrupamento' => 'Equipes do projeto', 'nome' => 'Equipe 3', 'atividades' => ['a6'], 'membros' => ['2024001104', '2024001107', '2024001110', '2024001111']],
            ],
            // Na EaD, os grupos de trabalho ficam dentro de cada polo.
            'lc110-01' => [
                ['id' => 'ga', 'agrupamento' => 'Grupos de trabalho', 'nome' => 'Grupo A', 'atividades' => ['e5'], 'membros' => [$bianca, '2025200102', '2025200103']],
                ['id' => 'gb', 'agrupamento' => 'Grupos de trabalho', 'nome' => 'Grupo B', 'atividades' => ['e5'], 'membros' => ['2025200104', '2025200105']],
                ['id' => 'gc', 'agrupamento' => 'Grupos de trabalho', 'nome' => 'Grupo C', 'atividades' => ['e5'], 'membros' => ['2025200106', '2025200107']],
                ['id' => 'gd', 'agrupamento' => 'Grupos de trabalho', 'nome' => 'Grupo D', 'atividades' => ['e5'], 'membros' => ['2025200108', '2025200109']],
            ],
        ];

        return [
            'usuarios' => $usuarios,
            'grupos' => $grupos,
            'alunos' => collect($alunos)->map(fn ($nome, $m) => ['matricula' => (string) $m, 'nome' => $nome, 'polo' => null])
                ->union(collect($alunosEad)->map(fn ($a, $m) => ['matricula' => (string) $m, 'nome' => $a[0], 'polo' => $a[1]]))
                ->union(collect($alunosLm)->map(fn ($a, $m) => ['matricula' => (string) $m, 'nome' => $a[0], 'polo' => $a[1]]))
                ->all(),
            'cursos' => $cursos,
            'turmas' => $turmas,
            'topicos' => $topicos,
            'atividades' => $atividades,
            'avaliacoes' => $avaliacoes,
            'frequencia' => $frequencia,
            'avisos' => $avisos,
            'forum' => $forum,
        ];
    }
}
