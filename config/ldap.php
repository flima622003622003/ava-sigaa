<?php

/*
| LDAP institucional (AUTH_DRIVER=ldap). Os valores vêm da TI da UFMA; nada aqui tem valor real.
| Use ldaps:// ou STARTTLS: a senha não pode trafegar aberta.
*/
return [
    'url' => env('LDAP_URL', 'ldaps://ldap.exemplo.ufma.br:636'),
    'starttls' => (bool) env('LDAP_STARTTLS', false),
    'timeout' => (int) env('LDAP_TIMEOUT', 5),

    // Bind direto: preencha só este (ex.: uid={login},ou=people,dc=ufma,dc=br).
    'user_dn' => env('LDAP_USER_DN'),

    // Busca e bind: conta de serviço só de leitura.
    'bind_dn' => env('LDAP_BIND_DN'),
    'bind_password' => env('LDAP_BIND_PASSWORD'),
    'base_dn' => env('LDAP_BASE_DN'),
    'filter' => env('LDAP_FILTER', '(uid={login})'),
];
