# AVA UFMA (integrado ao SIGAA)

Frontend de Ambiente Virtual de Aprendizagem que lê os dados da Turma Virtual do SIGAA
e grava nele o que o usuário faz no AVA (resposta no fórum, lançamento de notas).
Toda a configuração de turmas, alunos, aulas e atividades continua no SIGAA.

O mesmo AVA atende cursos presenciais com carga a distância e cursos a distância (UAB).
O tipo de oferta de cada curso, os nomes dos papéis e os critérios de acompanhamento
são ajustados no painel de administração.

Stack: Laravel 13 (PHP 8.4) + Inertia + Vue 3 + PrimeVue 4 + Tailwind 4.

## Rodar localmente

```powershell
docker compose up -d          # PHP 8.4 em http://localhost:8090
docker compose exec app php artisan migrate --seed   # só na primeira vez
npm install
npm run dev                   # ou: npm run build
```

Abra http://localhost:8090 e escolha um perfil de demonstração:

| Grupo | Perfil | O que mostra |
|---|---|---|
| Presencial | João Silva | aluno; vê a intérprete de Libras vinculada a COMP-301 |
| Presencial | Davi Viana | professor regente (lança notas, registra presença) |
| Presencial e UAB | Marina Costa | mediadora pedagógica: turma inteira no presencial, só o polo Codó na UAB |
| UAB | Bianca Sousa | aluna do polo Codó; vê só a mediação e o apoio do seu polo |
| UAB | Renata Alves | tutora administrativa do polo Codó; registra presença dos alunos do polo |
| UAB | Helena Moura | coordenação de tutoria, vinculada pelo painel (só acompanha) |
| Administração | Equipe STED | painel de administração |

Papéis por função: discente, professor responsável, mediação (turma ou polo), apoio no polo, acompanhamento
(coordenações, pedagogia, supervisão, secretaria), intérprete e monitoria. Professor, mediação e apoio vêm do
SIGAA; os demais cargos são vinculados em Administração › Equipe dos cursos.

## Onde está o quê

- `app/Sigaa/Contracts/SigaaGateway.php`: tudo o que o AVA lê e grava no SIGAA.
- `app/Sigaa/Mock/`: dados de exemplo (`SIGAA_DRIVER=mock`). A implementação real entra aqui quando a TI definir API ou views.
- `app/Services/Acompanhamento.php`: progresso, frequência e situação calculados só com dados do SIGAA.
- `app/Services/Ofertas.php`: configuração efetiva de cada curso (padrão do tipo em `config/ava.php` + ajustes do painel).
- `app/Services/Avaliacoes.php`: avaliação periódica do AVA, da tutoria e da equipe (IACG 1.14, 1.15, 1.17, 2.15).
- `resources/js/Pages/`: telas (Início, Disciplina, Sala de Aula, Docente, Admin, Avaliação).

## Banco do AVA

O banco próprio guarda só o que não existe no SIGAA: configuração por curso, links de apoio ao estudante,
ciclos de avaliação, respostas anônimas, ações de melhoria, cargos vinculados no AVA e a conversa da equipe
de cada turma. Nenhum conteúdo de disciplina.

Quem administra: logins em `AVA_ADMINS` no `.env` (padrão `equipe.sted`). Com o LDAP, trocar por um grupo institucional.

Para apagar o que foi gravado na demonstração (fórum, notas): `docker compose exec app php artisan cache:clear`.
Para recriar os dados de exemplo do painel: `docker compose exec app php artisan migrate:fresh --seed`.
