<?php

/*
| Configuração do próprio AVA (não do SIGAA). Os valores abaixo são o
| padrão de cada tipo de oferta; o painel de administração grava ajustes
| por curso na tabela cursos_config.
*/
return [

    // TEMPORÁRIO: de-para com o SIGAA. Texto vindo do SIGAA aparece em vermelho e negrito (App\Sigaa\Destaque).
    'destacar_sigaa' => (bool) env('AVA_DESTACAR_SIGAA', false),

    // Logins com acesso ao painel. Com o LDAP, trocar por um grupo institucional.
    // Frequência da EaD pela conclusão das atividades (Nota Técnica 6/2025): 100% = 50% síncronas + 50% assíncronas.
    // Ao escolher o tipo, o peso padrão é sugerido; o professor pode mudar.
    'nota_tecnica_frequencia' => [
        'meta_sincronas' => 50,
        'meta_assincronas' => 50,
        'tipos' => [
            'encontro_presencial' => ['rotulo' => 'Síncrona Presencial', 'grupo' => 'sincrona', 'peso' => 25],
            'aula_online' => ['rotulo' => 'Síncrona Online (Aulas Online)', 'grupo' => 'sincrona', 'peso' => 25],
            'pesquisa' => ['rotulo' => 'Assíncrona — Pesquisa', 'grupo' => 'assincrona', 'peso' => 25],
            'estudo_caso' => ['rotulo' => 'Assíncrona — Estudo de Caso', 'grupo' => 'assincrona', 'peso' => 15],
            'trabalho_grupo' => ['rotulo' => 'Assíncrona — Trabalho em Grupo', 'grupo' => 'assincrona', 'peso' => 15],
            'autoavaliacao' => ['rotulo' => 'Assíncrona — Autoavaliação/Pares', 'grupo' => 'assincrona', 'peso' => 10],
            'videoaula' => ['rotulo' => 'Assíncrona — Videoaula', 'grupo' => 'assincrona', 'peso' => 10],
            'portfolio' => ['rotulo' => 'Assíncrona — Diário/Portfólio', 'grupo' => 'assincrona', 'peso' => 10],
            'quiz' => ['rotulo' => 'Assíncrona — Questionário/Quiz', 'grupo' => 'assincrona', 'peso' => 10],
            'tarefa' => ['rotulo' => 'Assíncrona — Tarefa geral', 'grupo' => 'assincrona', 'peso' => 10],
            'leitura' => ['rotulo' => 'Assíncrona — Leitura', 'grupo' => 'assincrona', 'peso' => 10],
            'video' => ['rotulo' => 'Assíncrona — Visualização de Vídeo', 'grupo' => 'assincrona', 'peso' => 10],
            'avaliacao' => ['rotulo' => 'Assíncrona — Avaliação da Disciplina', 'grupo' => 'assincrona', 'peso' => 5],
            'gamificada' => ['rotulo' => 'Assíncrona — Gamificada', 'grupo' => 'assincrona', 'peso' => 5],
            'forum' => ['rotulo' => 'Assíncrona — Discussão em Fórum', 'grupo' => 'assincrona', 'peso' => 5],
        ],
    ],

    // Avisos também por e-mail quando o SIGAA/LDAP informa o endereço (sininho sempre).
    'avisos_por_email' => (bool) env('AVA_AVISOS_EMAIL', true),

    'administradores' => array_filter(explode(',', env('AVA_ADMINS', 'equipe.sted'))),

    /*
    | Papéis por função. Os três primeiros vêm do SIGAA (docente da turma e
    | tutoria do módulo EaD) e têm o nome configurado por curso. Os demais
    | são cargos vinculados no painel do AVA (exceção ao "tudo no SIGAA").
    */
    'ofertas' => [
        'presencial' => [
            'rotulo' => 'Presencial com carga a distância',
            'percentual_ead' => 30,
            'polos' => false,
            'grupos_atividade' => false, // no presencial, cada curso decide no painel
            'rotulos' => [
                'regente' => 'Professor regente',
                'mediador' => 'Mediador pedagógico',
            ],
            'atencao_frequencia' => 80,
            'atencao_atrasadas' => 2,
            'prazo_resposta_horas' => 48,
        ],
        // Nomes que o AVA UAB já usa no Moodle (mediador pedagógico = antigo tutor, por polo).
        'ead' => [
            'rotulo' => 'A distância (UAB)',
            'percentual_ead' => null,
            'polos' => true,
            'grupos_atividade' => true,
            'rotulos' => [
                'regente' => 'Professor',
                'mediador' => 'Mediador pedagógico',
                // Tutor administrativo (apoio no polo): retirado por enquanto (21/10/2026).
            ],
            'atencao_frequencia' => 75,
            'atencao_atrasadas' => 2,
            'prazo_resposta_horas' => 24,
        ],
    ],

    /*
    | Cargos que o SIGAA não registra, vinculados no painel.
    | funcao: acompanhamento (só leitura, vê as turmas do curso), interprete
    | ou monitoria (participam da turma, sem lançar notas).
    | escopo: curso (todas as turmas do curso), polo ou turma.
    */
    'cargos' => [
        'coordenador_curso' => ['rotulo' => 'Coordenação de curso', 'funcao' => 'acompanhamento', 'escopo' => 'curso'],
        'coordenador_tutoria' => ['rotulo' => 'Coordenação de tutoria', 'funcao' => 'acompanhamento', 'escopo' => 'curso'],
        'coordenador_polo' => ['rotulo' => 'Coordenação de polo', 'funcao' => 'acompanhamento', 'escopo' => 'polo'],
        'pedagogo' => ['rotulo' => 'Pedagogia', 'funcao' => 'acompanhamento', 'escopo' => 'curso'],
        'supervisor_ead' => ['rotulo' => 'Supervisão EaD', 'funcao' => 'acompanhamento', 'escopo' => 'curso'],
        'secretaria' => ['rotulo' => 'Secretaria do curso', 'funcao' => 'acompanhamento', 'escopo' => 'curso'],
        'pesquisador' => ['rotulo' => 'Pesquisa', 'funcao' => 'acompanhamento', 'escopo' => 'curso'],
        'interprete' => ['rotulo' => 'Intérprete de Libras', 'funcao' => 'interprete', 'escopo' => 'turma'],
        'monitor' => ['rotulo' => 'Monitoria', 'funcao' => 'monitoria', 'escopo' => 'turma'],
    ],

    /*
    | Modelos de questionário da avaliação periódica (IACG 1.14, 1.15, 1.17, 1.19, 2.15).
    | Escala de 1 a "escala" (1 = péssimo/discordo); 0 = não se aplica.
    | Os blocos "docente" e "tutoria" se repetem para cada professor e cada
    | mediador das turmas de quem responde.
    */
    'questionarios' => [
        // Perguntas do formulário que a UAB já aplica no Moodle (professor e tutor), mais o bloco do AVA.
        'discentes' => [
            'escala' => 10,
            'perguntas' => [
                ['id' => 'ava1', 'bloco' => 'ava', 'tipo' => 'escala', 'indicador' => '1.17', 'texto' => 'Encontro com facilidade os materiais, as atividades e os prazos das disciplinas.'],
                ['id' => 'ava2', 'bloco' => 'ava', 'tipo' => 'escala', 'indicador' => '1.16', 'texto' => 'Consigo usar o AVA bem no celular e no computador, em qualquer horário.'],
                ['id' => 'ava3', 'bloco' => 'ava', 'tipo' => 'escala', 'indicador' => '1.17', 'texto' => 'Os recursos de acessibilidade (Libras, contraste, tamanho do texto, transcrições) atendem às minhas necessidades.'],
                ['id' => 'ava4', 'bloco' => 'ava', 'tipo' => 'escala', 'indicador' => '1.17', 'texto' => 'Os fóruns e encontros me ajudam a refletir sobre o conteúdo e a trocar com colegas e professores.'],
                ['id' => 'doc1', 'bloco' => 'docente', 'tipo' => 'escala', 'indicador' => '1.17', 'texto' => 'Estímulo à interação, à troca de conhecimentos e de experiências nas aulas on-line e nos chats.'],
                ['id' => 'doc2', 'bloco' => 'docente', 'tipo' => 'escala', 'indicador' => '1.19', 'texto' => 'Organização e distribuição equilibrada dos conteúdos ao longo da disciplina.'],
                ['id' => 'doc3', 'bloco' => 'docente', 'tipo' => 'escala', 'indicador' => '1.19', 'texto' => 'Domínio dos conteúdos e exposição didática nas aulas e nos chats.'],
                ['id' => 'doc4', 'bloco' => 'docente', 'tipo' => 'escala', 'indicador' => '1.16', 'texto' => 'Planejamento e uso diversificado de tecnologias para apoiar o ensino e a aprendizagem.'],
                ['id' => 'doc5', 'bloco' => 'docente', 'tipo' => 'escala', 'indicador' => '1.19', 'texto' => 'Regularidade, pontualidade nas aulas e cumprimento da carga horária.'],
                ['id' => 'doc6', 'bloco' => 'docente', 'tipo' => 'escala', 'indicador' => '1.19', 'texto' => 'Estímulo ao raciocínio e ao senso crítico dos estudantes.'],
                ['id' => 'doc7', 'bloco' => 'docente', 'tipo' => 'escala', 'indicador' => '1.19', 'texto' => 'Planejamento, apresentação e cumprimento dos objetivos da disciplina.'],
                ['id' => 'tut1', 'bloco' => 'tutoria', 'tipo' => 'escala', 'indicador' => '1.14', 'texto' => 'Estratégias alternativas para apoiar os estudantes de acordo com as dificuldades.'],
                ['id' => 'tut2', 'bloco' => 'tutoria', 'tipo' => 'escala', 'indicador' => '1.14', 'texto' => 'Estímulo ao raciocínio e ao senso crítico dos estudantes.'],
                ['id' => 'tut3', 'bloco' => 'tutoria', 'tipo' => 'escala', 'indicador' => '1.14', 'texto' => 'Responde às dúvidas com clareza e no prazo combinado.'],
                ['id' => 'tut4', 'bloco' => 'tutoria', 'tipo' => 'escala', 'indicador' => '1.14', 'texto' => 'Incentivo à participação e à interação nos encontros, aulas e chats.'],
                ['id' => 'tut5', 'bloco' => 'tutoria', 'tipo' => 'escala', 'indicador' => '1.19', 'texto' => 'Coerência nas correções e notas lançadas no prazo.'],
                ['id' => 'tut6', 'bloco' => 'tutoria', 'tipo' => 'escala', 'indicador' => '1.19', 'texto' => 'Retorno sobre os critérios de avaliação das atividades.'],
                ['id' => 'tut7', 'bloco' => 'tutoria', 'tipo' => 'escala', 'indicador' => '1.14', 'texto' => 'Comparecimento regular e pontual aos encontros.'],
                ['id' => 'tut8', 'bloco' => 'tutoria', 'tipo' => 'escala', 'indicador' => '1.14', 'texto' => 'O trabalho junto ao aluno, de modo geral.'],
                ['id' => 'abe1', 'bloco' => 'aberta', 'tipo' => 'texto', 'indicador' => '1.17', 'texto' => 'Você gostaria de fazer alguma observação?'],
            ],
        ],
        'equipe' => [
            'escala' => 10,
            'perguntas' => [
                ['id' => 'ava1', 'bloco' => 'ava', 'tipo' => 'escala', 'indicador' => '1.19', 'texto' => 'O AVA me dá as informações de que preciso para acompanhar os alunos.'],
                ['id' => 'ava2', 'bloco' => 'ava', 'tipo' => 'escala', 'indicador' => '1.17', 'texto' => 'Os recursos do AVA permitem cooperar com os alunos e com a equipe da disciplina.'],
                ['id' => 'int1', 'bloco' => 'interacao', 'tipo' => 'escala', 'indicador' => '2.15', 'texto' => 'A comunicação entre professores, mediação, tutoria e coordenação do curso funciona bem.'],
                ['id' => 'int2', 'bloco' => 'interacao', 'tipo' => 'escala', 'indicador' => '2.15', 'texto' => 'Sei a quem encaminhar as questões do curso e recebo retorno.'],
                ['id' => 'cap1', 'bloco' => 'capacitacao', 'tipo' => 'escala', 'indicador' => '1.15', 'texto' => 'Me sinto preparado(a) para usar os recursos do AVA na mediação com os alunos.'],
                ['id' => 'cap2', 'bloco' => 'capacitacao', 'tipo' => 'texto', 'indicador' => '1.15', 'texto' => 'Que formação ou apoio ajudaria no seu trabalho?'],
                ['id' => 'abe1', 'bloco' => 'aberta', 'tipo' => 'texto', 'indicador' => '1.17', 'texto' => 'O que mudaria no AVA?'],
            ],
        ],
    ],

    'blocos' => [
        'ava' => 'O ambiente virtual',
        'docente' => 'Professor',
        'tutoria' => 'Mediação pedagógica',
        'interacao' => 'Interação da equipe',
        'capacitacao' => 'Formação',
        'aberta' => 'Comentários',
    ],

    // Indicadores do IACG que o painel ajuda a evidenciar.
    'indicadores' => [
        '1.12' => 'Apoio ao discente',
        '1.14' => 'Atividades de tutoria',
        '1.15' => 'Conhecimentos, habilidades e atitudes da tutoria',
        '1.16' => 'TIC no processo ensino-aprendizagem',
        '1.17' => 'Ambiente Virtual de Aprendizagem',
        '1.19' => 'Acompanhamento e avaliação da aprendizagem',
        '2.15' => 'Interação entre tutores, docentes e coordenação',
    ],

];
