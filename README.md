# AVA UFMA (integrado ao SIGAA)

Ambiente Virtual de Aprendizagem da UFMA/STED que mostra os dados da Turma Virtual do SIGAA e grava nele só o que
o usuário faz no AVA (postagem no fórum, nota, presença e frequência da EaD). Substitui o Moodle nos cursos
presenciais com carga a distância e, com a mesma base, nos cursos a distância (UAB).

- **Toda a configuração fica no SIGAA**: turmas, alunos, aulas, materiais e atividades. O AVA não cria conteúdo.
- **Nota é só entrada para o SIGAA**: o AVA não calcula média.

| Dado (presencial e EaD) | No AVA |
|---|---|
| Turmas, matrículas, professores, polos e grupos | só mostra |
| Aulas, materiais, atividades, prazos e plano de curso | só mostra |
| Nota do questionário (correção automática do SIGAA) | só mostra |
| Nota de fórum e de tarefa; nota da avaliação | a equipe digita, o AVA grava no SIGAA |
| Presença em aula on-line e encontro; % de frequência da EaD | a equipe confirma, o AVA grava no SIGAA |
| Postagem em fórum e dúvida | a pessoa escreve, o AVA grava no SIGAA |
| Entrega de tarefa e resposta do questionário | o aluno faz no AVA, que grava no SIGAA (sem cópia no AVA) |
| Média e situação final | consolidadas pelo professor no SIGAA |

- **O que não existe no SIGAA fica no banco do AVA**: papéis da equipe (mediação, coordenações, apoio), subgrupos
  de polo, frequência EaD ("Marcar como feito"), avisos, avaliação periódica e configuração de LDAP e e-mail.
- Referência de qualidade: instrumento de avaliação de cursos do INEP (IACG), mirando o conceito 5.

Stack: Laravel 13 (PHP 8.4) + Inertia + Vue 3 + design system STED + Tailwind 4, banco SQLite.

Proposta de UX/UI (V5): https://flima622003622003.github.io/ava-sigaa/proposta_ux_ui_AVA_SIGAA_V5.html

## Ver funcionando no navegador (sem instalar nada)

[Abrir a demonstração no GitHub Codespaces](https://codespaces.new/flima622003622003/ava-sigaa?quickstart=1)

1. Entre com a sua conta do GitHub e clique em **Create codespace**. A primeira vez leva alguns minutos.
2. O AVA abre em outra aba. Se não abrir, vá na aba **Ports** e clique no endereço da porta 8000.
3. Escolha um perfil de demonstração (tabela abaixo). Os dados são fictícios e cada pessoa tem a sua própria cópia.

O ambiente usa a cota gratuita do Codespaces de quem abre; apague-o depois em github.com/codespaces.

## Rodar localmente

Precisa de Docker e de Node 20.19+ (ou 22.12+). O PHP roda no container; o build do front-end, na máquina.

```bash
cp .env.example .env
docker compose build
docker compose run --rm app composer install
docker compose run --rm app sh -c "touch database/database.sqlite && php artisan key:generate && php artisan migrate --seed"
docker compose up -d          # http://localhost:8091
npm install
npm run build                 # ou npm run dev, para recarregar ao editar
```

Sobem três serviços: `app` (o site, só em 127.0.0.1:8091), `fila` (envio dos e-mails de aviso) e `agenda`
(lembretes de prazo às 7h).

Abra http://localhost:8091 e escolha um perfil de demonstração (dados fictícios; o login de demonstração nunca
aparece com `APP_ENV=production`):

| Grupo | Perfil | O que mostra |
|---|---|---|
| Presencial | João Silva | aluno de Ciência da Computação |
| Presencial | Davi Viana | professor regente de COMP-301 (lança notas, registra presença) |
| Presencial | Sílvia Andrade | mediadora pedagógica de COMP-301 e COMP-320 |
| UAB | Bianca Sousa | aluna do polo Codó: vê só os colegas do grupo e a mediação do polo |
| UAB | Marina Costa | mediadora em dois cursos: polo Codó (LC-110) e polo Grajaú (LM-120) |
| UAB | Paulo Ramos | professor em dois cursos UAB (LC-110 e LM-120) |
| UAB | Rita Campos | mediadora do subgrupo Codó 2 (polo dividido no AVA) |
| UAB | Helena Moura | coordenação de tutoria, vinculada no AVA (acompanha) |
| Administração | Equipe STED | painel de administração |

Para ver o que vem do SIGAA em vermelho e negrito (modo de-para), use `AVA_DESTACAR_SIGAA=true` no `.env`.

## Testes

```bash
docker compose exec app php artisan test
```

Cobrem autorização (cada papel só vê e faz o que pode), papéis e permissões, "ver como", frequência EaD e a
configuração de LDAP e e-mail.

## Papéis e permissões

Só **aluno** e **professor** vêm do SIGAA. Os outros papéis (os 15 do Moodle UAB: mediação pedagógica, tutoria
administrativa, coordenações, apoio etc.) são atribuídos em **Administração › Equipe dos cursos**, por curso, polo
ou turma. O que cada papel pode fazer (ver notas, lançar, responder no fórum, ver todos os polos...) é marcado em
**Administração › Papéis e permissões**.

Quem administra: os logins em `AVA_ADMINS` no `.env` (padrão `equipe.sted`). Com o LDAP, trocar por um grupo
institucional.

**Ver como** (Administração › Ver como): para dar suporte, a administração procura qualquer pessoa (por nome, curso,
papel ou polo) e vê o AVA como ela. Nada é gravado nesse modo.

## Onde está o quê

- `app/Sigaa/Contracts/SigaaGateway.php`: tudo o que o AVA lê e grava no SIGAA.
- `app/Sigaa/Mock/`: dados de exemplo (`SIGAA_DRIVER=mock`). A implementação real (API ou views do SIGAA) entra
  ao lado, com as mesmas assinaturas, quando a TI definir o acesso.
- `app/Services/`: regras do AVA. `Turmas` (quem vê qual turma e com que papel), `Permissoes`, `Escopo` (recorte por
  polo e grupo), `Frequencia` (frequência EaD, mesma lógica do bloco do Moodle), `Conclusao`, `Pendencias`,
  `Avisos`, `Ofertas` (configuração por curso), `Avaliacoes` (avaliação periódica, IACG).
- `app/Http/Controllers/Admin/`: painel de administração (equipe, papéis, subgrupos, LDAP, e-mail de saída...).
- `resources/js/Pages/`: telas (Início, Disciplina, Sala de Aula, Docente, Participantes, Admin, Avaliação).
- `resources/js/Components/`: `ui/` e `sted/` são cópia do design system STED 0.1.0; `ds/` são os adaptadores do AVA.
  Os tokens ficam em `resources/css/sted-tokens.css`. `npm run ds:verificar` acusa cor fixa.
- `PRODUCT.md` e `DESIGN.md`: público, princípios e sistema visual (cores, tipografia, componentes).

## Configuração (`.env`)

| Variável | Para quê |
|---|---|
| `SIGAA_DRIVER` | `mock` (exemplo) por enquanto; `api` ou `database` quando a integração existir |
| `AUTH_DRIVER` | `demo` (escolha de perfil) ou `ldap`. O LDAP também pode ser configurado e testado pelo painel |
| `AVA_ADMINS` | logins com acesso à administração |
| `AVA_AVISOS_EMAIL` | avisos também por e-mail (usa o serviço `fila`). O servidor SMTP pode ser definido no painel |
| `AVA_DESTACAR_SIGAA` | temporário: destaca o texto que vem do SIGAA |

Senhas e chaves só no `.env` (fora do git) ou no painel, onde ficam criptografadas.

## Dados de demonstração

- Apagar o que foi gravado na demonstração (fórum, notas): `docker compose exec app php artisan cache:clear`.
- Recriar os dados de exemplo do painel: `docker compose exec app php artisan migrate:fresh --seed`.
