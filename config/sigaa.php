<?php

return [

    /*
    | Fonte dos dados acadêmicos. Toda a configuração de turmas, aulas,
    | materiais e atividades é feita no SIGAA; o AVA só lê esses dados e
    | grava o que o usuário faz nele (resposta no fórum, lançamento de nota).
    |
    | mock: dados de exemplo, enquanto a TI não define API ou views.
    */
    'driver' => env('SIGAA_DRIVER', 'mock'),

    'base_url' => env('SIGAA_BASE_URL'),

    'token' => env('SIGAA_TOKEN'),

    // Login: "demo" (escolha de perfil, só para desenvolvimento) ou "ldap".
    'auth_driver' => env('AUTH_DRIVER', 'demo'),

    // Critérios do painel do docente para marcar um aluno como "precisa de atenção".
    'atencao' => [
        'frequencia_minima' => 80,
        'entregas_atrasadas' => 2,
    ],

];
