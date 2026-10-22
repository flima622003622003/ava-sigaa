---
name: Ambiente Virtual da UFMA
description: AVA da UFMA sobre o SIGAA, para cursos presenciais com carga a distância e EaD/UAB.
colors:
  vermelho-ufma: "#c8161d"
  vermelho-ufma-hover: "#a81219"
  vermelho-ufma-ativo: "#8b1419"
  vermelho-ufma-suave: "#fef2f2"
  vermelho-ufma-texto: "#a81219"
  vermelho-ufma-noturno: "#f17074"
  papel-de-oficio: "#f8fafc"
  painel: "#ffffff"
  borda-ardosia: "#e2e8f0"
  realce-ardosia: "#f1f5f9"
  tinta: "#0f172a"
  tinta-secundaria: "#475569"
  tinta-terciaria: "#64748b"
  noite-fundo: "#09090b"
  noite-painel: "#18181b"
  noite-borda: "#3f3f46"
typography:
  headline:
    fontFamily: "Inter, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.5rem"
    fontWeight: 600
    lineHeight: 1.33
    letterSpacing: "-0.025em"
  numero:
    fontFamily: "Inter, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.5rem"
    fontWeight: 700
    lineHeight: 1.33
    fontFeature: "tnum"
  title:
    fontFamily: "Inter, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1rem"
    fontWeight: 600
    lineHeight: 1.5
  body:
    fontFamily: "Inter, ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.875rem"
    fontWeight: 400
    lineHeight: 1.5
  label:
    fontFamily: "Inter, ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.75rem"
    fontWeight: 400
    lineHeight: 1.33
  rotulo-secao:
    fontFamily: "Inter, ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.7rem"
    fontWeight: 600
    letterSpacing: "0.05em"
rounded:
  sm: "4px"
  md: "6px"
  lg: "8px"
  xl: "12px"
  full: "9999px"
spacing:
  xs: "4px"
  sm: "8px"
  md: "16px"
  lg: "20px"
  xl: "24px"
  2xl: "32px"
components:
  button-primary:
    backgroundColor: "{colors.vermelho-ufma}"
    textColor: "{colors.painel}"
    rounded: "{rounded.md}"
    padding: "8px 12px"
  button-primary-hover:
    backgroundColor: "{colors.vermelho-ufma-hover}"
  button-primary-active:
    backgroundColor: "{colors.vermelho-ufma-ativo}"
  button-outlined:
    backgroundColor: "{colors.painel}"
    textColor: "{colors.vermelho-ufma}"
    rounded: "{rounded.md}"
    padding: "8px 12px"
  button-secondary:
    backgroundColor: "{colors.painel}"
    textColor: "{colors.tinta-secundaria}"
    rounded: "{rounded.md}"
    padding: "8px 12px"
  painel:
    backgroundColor: "{colors.painel}"
    rounded: "{rounded.xl}"
    padding: "20px"
  input:
    backgroundColor: "{colors.painel}"
    textColor: "{colors.tinta}"
    rounded: "{rounded.md}"
    padding: "8px 12px"
  nav-item:
    textColor: "{colors.tinta-secundaria}"
    rounded: "{rounded.lg}"
    padding: "8px 12px"
    height: "40px"
  nav-item-ativo:
    backgroundColor: "{colors.vermelho-ufma-suave}"
    textColor: "{colors.vermelho-ufma-texto}"
---

# Design System: Ambiente Virtual da UFMA

## Overview

**Creative North Star: "A Secretaria Bem Organizada"**

O AVA funciona como um bom atendimento público. Quem chega encontra o que precisa no lugar esperado: o prazo da semana, a situação na disciplina, a dúvida que espera resposta. Ninguém precisa decifrar a interface. O clima é claro, sereno e institucional:
- muito papel claro, painéis brancos com borda fina e hierarquia evidente;
- o vermelho da UFMA aparece onde há uma ação a tomar ou um lugar onde você está, nunca como decoração.

A densidade é moderada. As telas do aluno respiram; as telas da equipe (turma, relatório, painel) mostram mais dados por vez, mas com a mesma gramática: painéis, listas com divisórias finas, números tabulares e etiquetas de situação. Tudo é feito com PrimeVue 4 (preset Aura) e Tailwind 4 sobre tokens próprios (`--ava-*`). Por isso o tema escuro e o alto contraste trocam só os tokens, nunca o desenho da tela.

A marca é a assinatura UFMA/STED, com o selo e "sted". Ela aparece no topo do menu lateral e na tela de entrada, em versão clara ou escura conforme o tema.

**Key Characteristics:**
- Plano, com profundidade feita por borda e tom, não por sombra.
- Um único acento: o Vermelho UFMA, reservado para ação principal, item ativo e foco.
- Inter em todo o sistema; números sempre tabulares.
- Etiquetas de situação (Em dia, Atenção, Risco, Pendente, Enviado) como linguagem de cor funcional.
- Três modos de leitura com o mesmo desenho: claro, escuro e alto contraste.
- Preferências no topo, à direita, como no painel da Tutoria UAB: botão "Tema" (claro/escuro) e o menu "Acessibilidade" (símbolo de acesso universal), com tamanho do texto (Padrão, Maior, Muito maior), mais espaço entre linhas e letras, links sempre sublinhados, alto contraste e "Voltar ao padrão". Fica salvo só no navegador. No celular, os mesmos controles vão só com ícone na barra superior.

## Colors

O sistema tem um único acento institucional sobre neutros frios: ardósia no claro, zinco no escuro.

### Primary
- **Vermelho UFMA**: a cor da instituição. Aparece no botão principal de cada área, na aba e no item de menu ativos, no anel de foco e na barra de progresso. No tema escuro, quem cumpre esse papel é o **Vermelho UFMA Noturno**, que mantém o contraste sobre fundo escuro.
- **Vermelho UFMA Hover / Ativo**: tons mais fundos do mesmo vermelho para hover e clique.
- **Vermelho UFMA Suave**: fundo rosado muito claro do item de menu ativo, da opção selecionada e dos destaques. É sempre acompanhado do **Vermelho UFMA Texto**.

### Neutral
- **Papel de Ofício**: fundo de toda a aplicação no tema claro. Separa os painéis brancos sem precisar de sombra.
- **Painel**: superfície branca de cartões, listas, tabelas, menu lateral e barras.
- **Borda Ardósia**: borda de 1px dos painéis e divisória entre itens de lista.
- **Realce Ardósia**: hover de linhas e itens de menu, e fundo dos blocos de apoio (por exemplo, "O que mudou com a sua avaliação").
- **Tinta / Tinta Secundária / Tinta Terciária**: três níveis de texto. Títulos e conteúdo usam a Tinta; descrições, a Secundária; metadados como datas, códigos e contagens, a Terciária.
- **Noite Fundo / Noite Painel / Noite Borda**: os mesmos papéis no tema escuro, na escala zinco.

### Cores de situação
Vêm da semântica do PrimeVue: verde para sucesso, laranja para aviso, vermelho para perigo, cinza para secundário, azul para informação. São usadas só em etiquetas e números de situação: Em dia, Atenção, Risco, Pendente, Atrasada, Enviado, Agendado.

Texto e números críticos fora das etiquetas (alunos em risco, entregas atrasadas, dúvida fora do prazo) usam os tokens `--ava-perigo`, `--ava-aviso` e `--ava-sucesso`. Eles valem vermelho 700, laranja 700 e verde 700 no claro (o vermelho 600 ficava em 4,41:1 sobre o Vermelho UFMA Suave), e os tons 400 no escuro, para passar AA nos dois temas.

Avatares com iniciais brancas usam `--ava-marca-forte` (o Vermelho UFMA 600 nos dois temas), nunca o vermelho noturno, que não dá contraste com branco.

### Named Rules
**A Regra do Vermelho Raro.** Cada área tem no máximo um botão cheio em Vermelho UFMA. As demais ações ficam contornadas ou só em texto. Se uma tela tem dois botões vermelhos disputando, um deles está errado.

**A Regra do Token, Não da Cor.** Telas não usam cores literais. Usam `--ava-*` ou as variáveis do PrimeVue (`--p-*`), para que tema escuro e alto contraste funcionem sem tocar na tela.

## Typography

**Body Font:** Inter (com ui-sans-serif e system-ui), pesos 400, 500, 600 e 700, servida pelo Bunny Fonts.

**Character:** uma única família, neutra e muito legível em tela pequena. A hierarquia vem de peso e tamanho, não de troca de fonte. É a voz de um formulário bem feito, não de uma revista.

### Hierarchy
- **Headline**: título da página (nome da disciplina, "Olá, Bianca", "Administração do AVA"), com tracking levemente fechado e quebra balanceada.
- **Número**: indicadores de resumo (alunos em atenção, notas lançadas, frequência). O AVA não calcula média. Sempre tabular, para alinhar colunas.
- **Title**: título de painel e de seção ("Para esta semana", "Conversa da equipe").
- **Body**: texto corrido, itens de lista e conteúdo das tabelas. Parágrafos longos ficam limitados a cerca de 65 caracteres por linha.
- **Label**: metadados, ajudas de campo, legendas e cabeçalhos de tabela. Também é o tamanho das etiquetas.
- **Rótulo de Seção**: os separadores do menu lateral ("ADMINISTRAÇÃO", "DISCIPLINAS 2026.2"), em caixa alta, espaçados e na Tinta Terciária.

### Named Rules
**A Regra do Número Alinhado.** Toda nota, frequência, contagem, data e matrícula usa algarismos tabulares. Códigos de disciplina (COMP-301, LC-110) usam o estilo de código: tabular, levemente espaçado, peso médio e na Tinta Terciária.

## Layout

- **Desktop (a partir de 1024px):** menu lateral fixo de 16rem com a marca, as seções e os controles de acessibilidade, mais o conteúdo limitado a 72rem e centrado. Telas de disciplina e de início usam duas colunas: conteúdo principal flexível e uma coluna lateral de 20rem para avisos, apoio e roteiro.
- **Celular:** barra superior com a marca e os controles de contraste, tema e sair, mais uma barra inferior fixa de duas abas (Início e Disciplinas, Turmas ou Menu), que abre a lista em uma gaveta inferior. Margem lateral de 16px. Listas e tabelas quebram em várias linhas em vez de rolar para o lado; tabelas largas rolam dentro do próprio painel.
- **Ritmo:**
  - 24px entre blocos principais;
  - 20px de padding interno nos painéis (16px nos cartões de resumo);
  - 12px entre itens de lista, separados por divisória de 1px;
  - 4 a 8px dentro de grupos pequenos (etiquetas, ícone e texto).
- **Grades de resumo:** 3 ou 4 cartões lado a lado no desktop, empilhados no celular.

### Named Rules
**A Regra do Agora Primeiro.** O topo de cada tela responde "o que eu faço agora": prazos da semana, alunos que precisam de atenção, dúvidas sem resposta, avaliação pendente. Detalhes e histórico ficam abaixo ou em abas.

## Elevation & Depth

O sistema é plano. A profundidade vem de camadas de tom (Papel de Ofício no fundo, Painel branco por cima) e de bordas finas de 1px. Painéis, cartões e tabelas não têm sombra. A sombra é reservada ao que flutua sobre a tela, seguindo o padrão do PrimeVue: diálogos, menus suspensos, gaveta do celular, tooltips e avisos (toast).

### Named Rules
**A Regra do Plano com Bordas.** Se não flutua, não tem sombra. Para destacar um painel, use borda, fundo Realce Ardósia ou o Vermelho UFMA Suave, nunca sombra.

## Shapes

Os cantos são suavemente arredondados e consistentes por função:
- **Painéis e cartões:** 12px.
- **Botões, campos e etiquetas:** 6px.
- **Itens de menu, opções de escala e caixas de data:** 8px.
- **Avatares e indicadores:** totalmente redondos.

A borda é sempre de 1px. Ela fica tracejada quando a opção é neutra ou opcional, como "Não se aplica" na escala de avaliação.

## Components

### Buttons
Discretos e firmes.
- **Primary:** fundo Vermelho UFMA, texto branco, cantos de 6px, tamanho pequeno nas listas e médio nos formulários. É um só por área.
- **Outlined:** borda e texto vermelhos sobre o Painel, para ações secundárias que ainda pedem atenção ("Corrigir presença", "Alterar").
- **Secondary outlined:** borda neutra e Tinta Secundária, para navegação e utilitários ("Editar conteúdo no SIGAA", "Imprimir ou salvar PDF").
- **Text:** só texto, para ações leves dentro de listas ("Responder", "Editar", "Cancelar").
- **Hover / Focus:** o hover escurece o tom. O foco mostra um anel de 2px em Vermelho UFMA com 2px de afastamento, em todos os elementos interativos.
- **Link com cara de botão:** sempre o componente `BotaoLink`, que gera um único `<a>` (navegação pelo Inertia ou `externo` para nova aba, com "(abre em nova aba)" no nome acessível). Nunca `<a><Button>` aninhados.
- **Nome acessível:** botões repetidos numa lista levam o item no nome ("Lançar nota de Ana Lima", "Responder dúvida de Lucas Pereira"). Quando há texto visível, o nome acessível começa por ele.

### Etiquetas de situação
- **Style:** pequenas, com cantos de 6px, fundo pálido e texto escuro da mesma cor semântica (sucesso, aviso, perigo, informação, secundário).
- **Uso:** situação da atividade, nível do aluno, status de ciclo e de ação, papel na turma. Uma etiqueta descreve estado e nunca é clicável.

### Painéis
- **Corner Style:** 12px.
- **Background:** Painel sobre Papel de Ofício.
- **Shadow Strategy:** nenhuma (ver Elevation & Depth).
- **Border:** 1px Borda Ardósia; vira cor de texto no alto contraste.
- **Internal Padding:** 20px; 16px nos cartões de resumo. Cartões clicáveis ganham borda Vermelho UFMA no hover.

### Inputs / Fields
- **Style:** campos do PrimeVue Aura, com fundo Painel, borda neutra de 1px (`#7c8799` no claro, `#71717a` no escuro, 3:1 sobre o painel e o fundo pela WCAG 1.4.11; definida em `formField` no `tema.js`), cantos de 6px e padding de 8 por 12px. O rótulo fica sempre visível acima, em peso médio.
- **Focus:** a borda passa para o Vermelho UFMA e o anel de foco global aparece.
- **Error:** borda de perigo e a mensagem logo abaixo do campo, em texto pequeno e em português.

### Navigation
- **Barra do topo (desktop):** à esquerda, em que curso a pessoa está ("Ciência da Computação · Presencial", ou o curso da turma aberta com o código) e o polo numa etiqueta; quem atua em vários cursos vê o primeiro e "e mais N cursos", com a lista no tooltip. À direita, Tema, Acessibilidade e Sair.
- **Sininho (avisos):** no topo, antes de Tema. Contador vermelho com os não lidos; o painel lista dúvida respondida, nova dúvida, nota lançada e prazo chegando, com o não lido em Vermelho UFMA Suave. Abrir um aviso marca como lido e leva ao lugar dele.
- **Disciplinas no menu lateral:** com mais de uma disciplina, ficam agrupadas por curso (botão que abre e fecha, com o tipo de oferta embaixo) e, dentro dele, por período; o curso da página atual começa aberto. Com uma disciplina só, a lista é simples. O nome cortado aparece inteiro no tooltip.
- **Menu lateral:** itens com 40px de altura, cantos de 8px, Tinta Secundária e peso médio; hover em Realce Ardósia. O item ativo usa fundo Vermelho UFMA Suave e texto Vermelho UFMA Texto em peso semibold. Seções são separadas pelo Rótulo de Seção, e disciplinas aparecem com o código tabular antes do nome truncado.
- **Abas:** abas do PrimeVue, com sublinhado vermelho na ativa e contagens em etiqueta ("Dúvidas 1"). A ordem segue o percurso do curso: disciplina = Visão geral · Plano de curso · Participantes · Aulas · Atividades · Notas e frequência; turma da equipe = Alunos · Dúvidas · Presença · Notas · Conversa da equipe. Abaixo de 768px, a lista de abas dá lugar a um seletor "Seção", para nenhuma aba ficar cortada.
- **Equipe da turma:** sempre no topo da página (avatar, nome, papel e polo), nunca repetida em aba ou ao lado de listas. A aba Participantes lista só os alunos, com busca, filtro de grupo e páginas de 10 com a navegação no topo ("Página X de Y"). O título diz de que grupo é a lista ("Alunos do polo Codó", "Equipe 2", "Todos os alunos"). Grupos vêm do SIGAA: o polo (recorta o que cada um vê) e os grupos de atividade (etiqueta ao lado do nome e "em grupo: …" na atividade). Grupos de atividade são opção do curso: ligados por padrão na EaD; no presencial, o curso decide. Turma sem grupos diz "todos os alunos trabalham juntos".
- **Celular:** barra inferior com duas abas de ícone e rótulo; o item ativo fica em Vermelho UFMA Texto.

### Lista de prazos (assinatura)
Cada item tem:
- uma caixa de data de 44px com borda, dia da semana em caixa alta e o dia em número;
- o título com o ícone do tipo de atividade;
- uma linha de metadados com disciplina, horário e quanto vale;
- etiquetas de modalidade e situação alinhadas à direita.

A caixa de data mostra dia da semana, dia e mês ("SEG / 26 / OUT"), para a virada de mês ficar visível. Ela é só visual: a linha de metadados leva a data por extenso para leitor de tela ("segunda-feira, 26 de outubro").

Quando a atividade está atrasada, a caixa de data fica com borda e texto vermelhos. É o padrão de "Para esta semana", do "Próximo passo" da disciplina e da aba Atividades.

### Próximo passo (assinatura)
A Visão geral da disciplina abre pelo que fazer agora, não por números: até 3 prazos da disciplina (atrasados primeiro, depois o que vence ou acontece nos próximos 7 dias), no padrão da lista de prazos, com o "Continuar Unidade N" ao lado do título. É o único botão vermelho cheio da área; os botões das unidades são contornados ("Abrir", "Revisar"). A situação registrada no SIGAA (avaliações com nota, frequência, entregas) vem logo abaixo, em uma linha de texto, sem cartão de número grande.

### Modalidade da turma
Toda tela de turma ou disciplina mostra como ela é oferecida, numa etiqueta neutra de contorno: "Presencial · 25% a distância" (percentual da própria turma, pelas horas do SIGAA) ou "100% a distância (UAB)".

### Lançamento em lista (assinatura)
O registro em massa é feito na própria lista, não em diálogo por item. Notas são digitadas na tabela, com Enter passando para o próximo aluno. O AVA só envia a nota: publicação, consolidação e média são do SIGAA, e a tela não promete nada sobre isso. Nota fora de 0 a 10 não é ajustada: fica marcada no campo e trava o envio. O campo focado rola para o meio da tela, nunca para baixo da barra fixa. A presença é marcada por caixas de seleção, com busca e "marcar todos".

Uma barra fixa mostra quantos itens foram alterados, com "Descartar" e um único botão principal ("Enviar N notas ao SIGAA"). Antes de gravar, um diálogo de confirmação lista o que vai mudar: nota anterior → nova, ou quem faltou, e quantos continuam sem nota. O foco abre em "Voltar", para dois Enter seguidos não gravarem. Depois do envio fica um comprovante com a hora, e as linhas enviadas são marcadas "registrada agora". Esse é o único botão vermelho cheio da área.

### Pendências por papel (assinatura)
O topo da tela de turma é uma faixa dividida por linhas de 1px (2 colunas no celular, até 4 no desktop). Ela mostra só as pendências do papel de quem vê, cada uma com número, frase e detalhe, e leva à aba correspondente (com o foco no painel aberto). Não são cartões de indicador: quem não pode agir sobre algo não recebe aquela pendência como alerta; para quem só acompanha, a fila de dúvidas aparece em tom neutro ("aguardando a mediação"), nunca em vermelho. O que está zerado não ocupa célula: vai para uma linha "Em dia", e o número de colunas acompanha o número de pendências. Risco e Atenção vêm de faltas, atrasos e notas já registradas abaixo do limite, uma a uma.

### Liberação por regra
Na turma da equipe, a aba Liberação lista unidades e atividades com a regra em etiqueta de contorno com cadeado ("Concluir \"Questionário 1\"", "Tirar nota 6,0 ou mais na 1ª avaliação"); só o professor define. Para o aluno, o que está travado aparece com a etiqueta "Bloqueada" e o motivo ("Libera quando você concluir…"), sem botão de entrega; a unidade travada mostra o aviso no lugar do conteúdo. O texto diz que no SIGAA a atividade continua acessível.

### Frequência da EaD por peso
Na turma EaD, a aba Frequência lista as atividades por unidade com o tipo da Nota Técnica 6/2025 e o peso (%); escolher o tipo sugere o peso padrão. Um resumo mostra síncronas, assíncronas (meta 50% cada) e o total, em verde quando fecha 100% e em aviso quando falta ou passa. Abaixo, o % de cada aluno pelas atividades e o que já foi registrado no SIGAA, com "Registrar no SIGAA" (confirmação com foco em "Voltar"). Para o aluno, a aba Notas e frequência mostra o % e a lista do que contou (concluída ou a fazer, com o peso).

### Escala de avaliação (assinatura)
Opções em grade, com rádios nativos escondidos e caixas de 44px de altura e 8px de cantos. A opção selecionada fica em Vermelho UFMA Suave, com borda vermelha e texto em peso semibold. "Não se aplica" tem borda tracejada. Na escala de 10, as opções aparecem em uma linha de 10 no desktop e em 2 linhas de 5 no celular.

## Do's and Don'ts

### Do:
- **Do** usar os tokens `--ava-*` (fundo, painel, borda, texto, texto-2, texto-3, suave, marca, marca-suave, marca-texto) e as variáveis `--p-*` do PrimeVue em vez de cores literais.
- **Do** manter um único botão primário vermelho por área e usar contornado ou texto para o resto.
- **Do** separar itens de lista com divisória de 1px em vez de cartões empilhados.
- **Do** usar a cor semântica só para o que pede atenção: "Em andamento" é informação (azul), não aviso; a barra de frequência é verde com folga, aviso perto do mínimo e perigo abaixo dele. A nota recebida mantém verde (acima da média de aprovação) ou aviso (abaixo), por decisão do produto.
- **Do** usar algarismos tabulares em notas, frequências, datas, matrículas e contagens.
- **Do** testar cada tela nos três modos (claro, escuro, alto contraste), no celular a 390px e no desktop.
- **Do** manter o anel de foco de 2px em Vermelho UFMA visível em tudo que é interativo.
- **Do** usar a marca UFMA/STED em `public/img/marca-sted*.png`, na versão clara ou escura conforme o tema.

### Don't:
- **Don't** pôr sombra em painéis, cartões ou tabelas; sombra só no que flutua.
- **Don't** usar o Vermelho UFMA como decoração, fundo de seção ou cor de texto corrido.
- **Don't** trocar a família Inter nem introduzir uma segunda fonte.
- **Don't** usar o PrimeVue 5 (licença comercial); o sistema é PrimeVue 4 com o preset Aura.
- **Don't** depender só da cor para comunicar situação; toda etiqueta tem texto ("Risco", "Atrasada").
- **Don't** criar telas separadas para presencial e EaD; as diferenças vêm de rótulos e configuração.
