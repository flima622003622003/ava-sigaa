# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

Todos os perfis têm o mesmo peso; nenhum é prioridade sobre os outros. Quando houver conflito, a decisão é tomada caso a caso, considerando quem faz a tarefa em questão.

- **Discentes** de cursos presenciais da UFMA com parte da carga horária a distância e de cursos a distância do Sistema UAB. Na UAB, cada aluno está vinculado a um polo e frequenta encontros presenciais nele.
- **Professor responsável pela disciplina** (regente no presencial, "Professor" na UAB): monta a disciplina na Turma Virtual do SIGAA, lança notas, responde o fórum e acompanha a turma no AVA.
- **Mediação pedagógica** (antigo tutor a distância), por turma no presencial ou por polo na UAB: responde dúvidas no fórum, lança notas, acompanha alunos e registra presença. Na UAB, tudo isso só para os alunos do seu polo.
- **Tutor administrativo** (apoio no polo): retirado por enquanto (decisão de 21/10/2026).
- **Acompanhamento**: coordenações de curso, de tutoria e de polo, pedagogia, supervisão EaD, secretaria e pesquisa. Só acompanham, sem lançar notas.
- **Intérprete de Libras e monitoria**, vinculados a turmas.
- **Equipe da STED**, que administra o AVA: configuração por curso, equipe, apoio ao estudante e avaliação periódica.

## Product Purpose

Substituir o Moodle nos cursos presenciais da UFMA com carga a distância e, com a mesma base, nos cursos EaD/UAB. Hoje há uma instância Moodle por contexto, e manter cada uma é difícil. O AVA mostra o que já está no SIGAA de forma simples e atende ao indicador 1.17 (AVA) do Instrumento de Avaliação de Cursos do INEP (IACG) no conceito 5, além dos indicadores 1.12, 1.14, 1.15, 1.16, 1.19 e 2.15.

Sucesso significa:
- alunos e equipe usam o AVA em vez do Moodle;
- toda a configuração continua no SIGAA;
- o curso tem evidência documentada para o INEP, com avaliação periódica e ações de melhoria registradas.

## Positioning

O AVA é uma camada sobre o SIGAA, não um segundo sistema acadêmico.
- Turma, alunos, aulas, materiais, atividades e notas são cadastrados no SIGAA. O professor monta a disciplina na Turma Virtual.
- O AVA lê esses dados e grava no SIGAA só o que o usuário faz nele: resposta no fórum, nota de avaliação e de atividade (fórum e tarefa), presença e % de frequência da EaD. O aluno faz tudo no AVA (material, fórum, tarefa e questionário) e nunca precisa abrir o SIGAA. A nota do questionário é calculada pelo SIGAA e o AVA só mostra.
- O mesmo frontend atende presencial e EaD. O que muda é configurado por curso no painel: tipo de oferta, nomes dos papéis, polos e critérios de acompanhamento.
- **Elimina as integrações que o Moodle exige hoje:** o envio de notas do Moodle para o SIGAA e a importação de turmas, grupos e alunos do SIGAA para o Moodle. Turmas, grupos (polos) e alunos já são montados no SIGAA, e o AVA lê direto de lá. A nota digitada no AVA é só uma entrada gravada direto no SIGAA. Depois, o professor consolida as notas no próprio SIGAA.

## Operating Context

- **Login:** institucional pelo LDAP, com o mesmo usuário e senha do SIGAA. Ainda não está ligado; hoje há perfis de demonstração.
- **Acesso a dados:** um único gateway (`SigaaGateway`). Hoje o driver é mock, porque a API ou as views do SIGAA dependem da TI (ver `docs/proposta_ux_ui_AVA_SIGAA.html#perguntas-ti`).
- **Papéis por função:**
  - professor e mediação vêm do SIGAA;
  - coordenações, pedagogia, supervisão, secretaria, intérprete e monitoria são vinculados no painel do AVA, uma exceção aceita pela STED.
- **Rotina da disciplina**, igual ao modelo que já existe nos Moodles da UFMA:
  - unidades com período e carga horária;
  - aulas on-line síncronas, com gravação e lista de presença;
  - encontros presenciais;
  - fórum de dúvidas;
  - reposição e avaliação final.
- **Avaliação periódica:** a cada período, os alunos avaliam o AVA, o professor e a mediação de cada disciplina, numa escala de 1 a 10, com o modelo do formulário da UAB. A equipe avalia o AVA, a interação e a formação. Os resultados geram ações de melhoria registradas.

## Capabilities and Constraints

- **Stack:** Laravel 13 (PHP 8.4), Inertia, Vue 3, design system STED 0.1.0 (shadcn-vue, Reka UI, ícones Lucide, fonte Rawline), Tailwind 4, Vite.
- **Banco próprio do AVA:** guarda só a configuração e o que o SIGAA não tem:
  - configuração por curso;
  - links de apoio;
  - ciclos e respostas anônimas de avaliação;
  - ações de melhoria;
  - vínculos de equipe;
  - conversa da equipe por turma;
  - regras de liberação por conclusão ou nota (o SIGAA só tem data no questionário);
  - subgrupos de um polo grande divididos entre mediadores (SLZ1, SLZ2);
  - avisos às pessoas (sininho e e-mail).

  Nunca guarda conteúdo de disciplina.
- **Progresso:** vem só de dados do SIGAA (entregas, frequência, notas). Não existe "vídeo assistido" nem "marcar como feito".
- **Privacidade:** grupos separados, como no Moodle. Quem atua em um polo (ou num subgrupo dele) recebe só os seus alunos, e o aluno vê só os colegas do mesmo grupo (subgrupo ou polo). Tudo aplicado no servidor. Na avaliação, o resultado de uma pessoa só aparece com pelo menos 3 respostas.
- **Norma de referência:** Decreto nº 12.456/2025, que define a carga a distância no presencial, os papéis de professor regente e mediador pedagógico e a avaliação presencial.
- **Em aberto, dependendo da TI:**
  - API ou views do SIGAA;
  - escrita de presença no diário;
  - mediação e tutor administrativo por polo no módulo EaD;
  - reposição e final no SIGAA;
  - fórum restrito à equipe;
  - grupo LDAP de administração.

## Brand Commitments

- Nome do produto: **Ambiente Virtual da UFMA** (AVA UFMA). Só muda por decisão da STED.
- Marca: assinatura **UFMA/STED** (Superintendência de Tecnologias na Educação), a mesma do painel Tutoria UAB, com versões clara e escura em `public/brand` e `public/img`.
- Cor institucional: o vinho da STED (`primary` do design system STED).
- Idioma: português do Brasil, com os termos da UFMA e do Decreto (discente, professor regente, mediador pedagógico, polo, Turma Virtual).

## Evidence on Hand

- Instrumento de avaliação do INEP e a transcrição da orientação da coordenação (mirar o conceito 5): `../indicadores/`.
- Proposta de UX/UI: `docs/proposta_ux_ui_AVA_SIGAA.html`.
- Análise dos papéis e das disciplinas nos Moodles da UAB e do presencial: `../analise_papeis_moodle_V2.md`.
- Perguntas em aberto para a TI: `docs/proposta_ux_ui_AVA_SIGAA.html#perguntas-ti`.
- Todos os dados das telas são fictícios. Não há usuários reais, depoimentos, métricas de uso nem resultados de avaliação reais, e nada disso pode ser inventado.

## Product Principles

1. **O SIGAA é a fonte.** Configuração e conteúdo ficam no SIGAA. Qualquer exceção ao "tudo no SIGAA" é decisão explícita da STED e fica documentada.
2. **Um AVA, vários contextos.** O mesmo produto atende presencial e EaD. As diferenças são configuração, não telas separadas.
3. **Cada tela responde a um indicador do INEP.** Recursos existem para evidenciar acompanhamento, cooperação, acessibilidade e melhoria contínua, não para enfeitar.
4. **Mostrar o que fazer agora.** Prazos, pendências e situação aparecem antes dos detalhes, para todos os perfis.
5. **Privacidade e anonimato por padrão.** Cada pessoa vê só o que o seu papel e o seu escopo permitem.

## Accessibility & Inclusion

- **Padrão obrigatório:** eMAG (Modelo de Acessibilidade em Governo Eletrônico) e WCAG 2.2 nível AA.
- **Recursos que já existem e devem ser mantidos:** VLibras, alto contraste, tema escuro, ajuste do tamanho do texto, transcrição dos vídeos, intérprete de Libras vinculado à turma e uso completo pelo celular.
- **Acessibilidade metodológica, instrumental e comunicacional:** é exigência do indicador 1.17 do IACG e não pode regredir.
