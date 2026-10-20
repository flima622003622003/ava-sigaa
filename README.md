# AVA UFMA (integrado ao SIGAA)

Frontend de Ambiente Virtual de Aprendizagem que lê os dados da Turma Virtual do SIGAA
e grava nele o que o usuário faz no AVA (resposta no fórum, lançamento de notas).
Toda a configuração de turmas, alunos, aulas e atividades continua no SIGAA.

Stack: Laravel 13 (PHP 8.4) + Inertia + Vue 3 + PrimeVue 4 + Tailwind 4.

## Rodar localmente

```powershell
docker compose up -d          # PHP 8.4 em http://localhost:8090
npm install
npm run dev                   # ou: npm run build
```

Abra http://localhost:8090 e escolha um perfil de demonstração (aluno, professor regente ou mediadora).

## Onde está o quê

- `app/Sigaa/Contracts/SigaaGateway.php`: tudo o que o AVA lê e grava no SIGAA.
- `app/Sigaa/Mock/`: dados de exemplo (`SIGAA_DRIVER=mock`). A implementação real entra aqui quando a TI definir API ou views.
- `app/Services/Acompanhamento.php`: progresso, frequência e situação calculados só com dados do SIGAA.
- `resources/js/Pages/`: telas (Início, Disciplina, Sala de Aula, Docente).

Para apagar o que foi gravado na demonstração (fórum, notas): `docker compose exec app php artisan cache:clear`.
