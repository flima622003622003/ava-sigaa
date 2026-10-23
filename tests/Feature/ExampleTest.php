<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /** Sem sessão, tudo leva à tela de entrada. */
    public function test_visitante_vai_para_a_entrada(): void
    {
        $this->get('/')->assertRedirect('/entrar');
        $this->get('/turmas/comp301-01')->assertRedirect('/entrar');
    }
}
