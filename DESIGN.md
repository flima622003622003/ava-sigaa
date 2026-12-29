---
name: Ambiente Virtual da UFMA
description: AVA da UFMA sobre o SIGAA, para cursos presenciais com carga a distância e EaD/UAB. Usa o design system STED 0.1.0.
colors:
  vinho-sted: "#822133"
  vinho-suave: "#f3e8ea"
  fundo: "#ffffff"
  painel: "#ffffff"
  borda: "#adadad"
  borda-campo: "#8d9297"
  realce: "#f6f6f6"
  tinta: "#2e2e2a"
  tinta-secundaria: "#555555"
  sucesso: "#168821"
  aviso: "#ffcd07"
  aviso-forte: "#b38c00"
  perigo: "#c62828"
  info: "#155bcb"
typography:
  headline:
    fontFamily: "Rawline, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.5rem"
    fontWeight: 600
    lineHeight: 1.33
    letterSpacing: "-0.025em"
  numero:
    fontFamily: "Rawline, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.5rem"
    fontWeight: 600
    lineHeight: 1.33
    fontFeature: "tnum"
  title:
    fontFamily: "Rawline, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1rem"
    fontWeight: 600
    lineHeight: 1.5
  body:
    fontFamily: "Rawline, ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.875rem"
    fontWeight: 400
    lineHeight: 1.5
  label:
    fontFamily: "Rawline, ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.75rem"
    fontWeight: 400
    lineHeight: 1.33
rounded:
  sm: "6px"
  md: "8px"
  lg: "10px"
  xl: "14px"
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
    backgroundColor: "{colors.vinho-sted}"
    textColor: "{colors.painel}"
    rounded: "{rounded.md}"
    height: "36px"
  button-outlined:
    backgroundColor: "{colors.painel}"
    textColor: "{colors.tinta}"
    rounded: "{rounded.md}"
    height: "36px"
  painel:
    backgroundColor: "{colors.painel}"
    rounded: "{rounded.xl}"
    padding: "20px"
  input:
    backgroundColor: "{colors.painel}"
    textColor: "{colors.tinta}"
    rounded: "{rounded.md}"
    height: "36px"
  nav-item:
    textColor: "{colors.tinta}"
    rounded: "{rounded.md}"
    height: "32px"
  nav-item-ativo:
    backgroundColor: "{colors.vinho-suave}"
    textColor: "{colors.vinho-sted}"
---

# Design System: Ambiente Virtual da UFMA

## Overview

**Creative North Star: "A Secretaria Bem Organizada"**

O AVA funciona como um bom atendimento público. Quem chega encontra o que precisa no lugar esperado: o prazo da semana, a situação na disciplina, a dúvida que espera resposta. Ninguém precisa decifrar a interface. O clima é claro, sereno e institucional:
- muito papel claro, painéis brancos com borda fina e hierarquia evidente;
- o vinho da STED aparece onde há uma ação a tomar ou um lugar onde você está, nunca como decoração.

A densidade é moderada. As telas do aluno respiram; as telas da equipe (turma, relatório, painel) mostram mais dados por vez, mas com a mesma gramática: painéis, listas com divisórias finas, números tabulares e etiquetas de situação. Tudo é feito com os componentes do design system STED (shadcn-vue e Reka UI) e Tailwind 4, sobre os tokens do DS. Por isso o tema escuro e o alto contraste trocam só os tokens, nunca o desenho da tela.

A marca é a logo oficial da STED (`StedLogo`, do DS). Ela aparece na barra do topo, na gaveta do celular e na tela de entrada. O DS não tem versão para fundo escuro; no tema escuro fica a marca clara que o AVA já usava (componente `Marca`).

**Key Characteristics:**
- Quase plano: borda fina e a sombra leve do Card; sombra forte só no que flutua.
- Um único acento: o Vinho STED, reservado para ação principal, item ativo e foco.
- Rawline em todo o sistema; números sempre tabulares.
- Etiquetas de situação (Em dia, Atenção, Risco, Pendente, Enviado) como linguagem de cor funcional.
- Três modos de leitura com o mesmo desenho: claro, escuro e alto contraste.
- Preferências no topo, à direita, como no painel da Tutoria UAB: botão "Tema" (claro/escuro) e o menu "Acessibilidade" (símbolo de acesso universal), com tamanho do texto (Padrão, Maior, Muito maior), mais espaço entre linhas e letras, links sempre sublinhados, alto contraste e "Voltar ao padrão". Fica salvo só no navegador. No celular, os mesmos controles vão só com ícone na barra superior.

## Colors

As cores são os tokens do design system STED (`resources/css/sted-tokens.css`, cópia do DS). Só mudam no repositório do DS.

### Primary
- **Vinho STED** (`primary`): botão principal de cada área, link, anel de foco e barra de progresso.
- **Vinho Suave** (`accent`): item de menu ativo, opção selecionada e destaques, sempre com o texto em Vinho STED (`accent-foreground`).

### Neutral
- **Fundo e Painel** (`background`, `card`): brancos. O que separa os painéis é a borda, com a sombra leve do Card.
- **Borda** (`border`) e **Borda de campo** (`input`, mais escura, 3:1 sobre o branco).
- **Realce** (`muted`): hover de linhas e fundo dos blocos de apoio (por exemplo, "O que já mudou por causa das avaliações").
- **Tinta / Tinta Secundária** (`foreground`, `muted-foreground`): títulos e conteúdo; descrições e metadados.

### Cores de situação
Verde (`success`), amarelo (`warning`), vermelho (`destructive`) e azul (`info`), em etiquetas cheias (Badge). O secundário é a etiqueta de contorno.
- Amarelo nunca é cor de texto: o texto fica em Tinta e o ícone ou a barra usa `warning-strong`.
- Vinho não significa erro. Erro, atraso e risco usam `destructive`.
- O avatar usa o par fundo + texto do papel da pessoa (`papelCor`, em `formato.js`).

### Tema escuro (valores do AVA)
O DS 0.1.0 só define o tema claro; o escuro está previsto para a v0.2. O AVA já o oferecia como recurso de acessibilidade, então o bloco `.dark` de `sted-tokens.css`, marcado `LOCAL`, tem valores provisórios conferidos em AA. Quando o DS publicar os seus, trocar. O alto contraste usa os mesmos tokens, com texto secundário e bordas na cor do texto.

### Named Rules
**A Regra do Vinho Raro.** Cada área tem no máximo um botão cheio em Vinho STED. As demais ações ficam contornadas ou só em texto. Se uma tela tem dois botões vinho disputando, um deles está errado.

**A Regra do Token, Não da Cor.** Telas não usam cores literais, só as classes dos tokens (`bg-card`, `text-muted-foreground`, `border-border`). Confira com `npm run ds:verificar`.

## Typography

**Body Font:** Rawline (com ui-sans-serif e system-ui), pesos 300 a 700, servida pelo próprio AVA (`resources/fonts/rawline`).

**Character:** uma única família, neutra e muito legível em tela pequena. A hierarquia vem de peso e tamanho, não de troca de fonte. É a voz de um formulário bem feito, não de uma revista.

### Hierarchy
- **Headline**: título da página (nome da disciplina, "Olá, Bianca", "Administração do AVA"), com tracking levemente fechado e quebra balanceada.
- **Número**: indicadores de resumo (alunos em atenção, notas lançadas, frequência). O AVA não calcula média. Sempre tabular, para alinhar colunas.
- **Title**: título de painel e de seção ("Para esta semana", "Conversa da equipe").
- **Body**: texto corrido, itens de lista e conteúdo das tabelas. Parágrafos longos ficam limitados a cerca de 65 caracteres por linha.
- **Label**: metadados, ajudas de campo, legendas e cabeçalhos de tabela. Também é o tamanho das etiquetas.
- **Rótulo de Seção**: os separadores do menu lateral ("Administração", "Disciplinas"), no tamanho Label e na Tinta Secundária, sem caixa alta.

### Named Rules
**A Regra do Número Alinhado.** Toda nota, frequência, contagem, data e matrícula usa algarismos tabulares. Códigos de disciplina (COMP-301, LC-110) usam o estilo de código: tabular, levemente espaçado, peso médio e na Tinta Secundária.

## Layout

- **Desktop (a partir de 768px):** barra do topo de largura total (56px) e, abaixo dela, o menu lateral de 16rem, que recolhe para só ícones (botão ao lado da logo ou Ctrl+B; a escolha fica salva). Para a equipe, na Sala de Aula ele começa escondido; para o aluno, fica visível com as disciplinas. O conteúdo é limitado a 72rem e centrado. Telas de disciplina e de início usam duas colunas: conteúdo principal flexível e uma coluna lateral de 20rem.
- **Celular:** barra superior com a logo, avisos, tema, acessibilidade e sair, mais uma barra inferior fixa (Início, Disciplinas ou Turmas, e os atalhos do papel); Disciplinas, Turmas ou Menu abre o menu em uma gaveta lateral. Margem lateral de 16px. Listas quebram em várias linhas em vez de rolar para o lado; tabelas largas rolam dentro do próprio painel.
- **Ritmo:**
  - 24px entre blocos principais;
  - 20px de padding interno nos painéis (16px nos cartões de resumo);
  - 12px entre itens de lista, separados por divisória de 1px;
  - 4 a 8px dentro de grupos pequenos (etiquetas, ícone e texto).
- **Grades de resumo:** 3 ou 4 cartões lado a lado no desktop, empilhados no celular.

### Named Rules
**A Regra do Agora Primeiro.** O topo de cada tela responde "o que eu faço agora": prazos da semana, alunos que precisam de atenção, dúvidas sem resposta, avaliação pendente. Detalhes e histórico ficam abaixo ou em abas.

## Elevation & Depth

A profundidade vem da borda de 1px e da sombra leve do Card do DS (`shadow-sm`). Sombras maiores ficam para o que flutua sobre a tela: diálogos, menus suspensos, gaveta, dicas, avisos (toast) e a barra fixa de envio.

### Named Rules
**A Regra da Sombra do DS.** Nenhuma tela cria sombra própria. Para destacar um painel, use borda, fundo Realce ou o Vinho Suave.

## Shapes

Os cantos são suavemente arredondados e consistentes por função:
- **Painéis e cartões:** 14px (`rounded-xl`).
- **Botões, campos, itens de menu e caixas de data:** 8px (`rounded-md`).
- **Avisos em bloco e abas:** 10px (`rounded-lg`).
- **Etiquetas, avatares e indicadores:** totalmente redondos.

A borda é sempre de 1px. Ela fica tracejada quando a opção é neutra ou opcional, como "Não se aplica" na escala de avaliação.

## Components

### Buttons
Discretos e firmes.
- **Primary:** fundo Vinho STED, texto branco. É um só por área.
- **Outline:** borda neutra e texto em Tinta, para ações secundárias, navegação e utilitários ("Corrigir presença", "Editar conteúdo no SIGAA").
- **Só com ícone:** sempre com `aria-label`, que também aparece como dica.
- **Ghost:** só texto, para ações leves dentro de listas ("Responder", "Editar", "Cancelar").
- **Hover / Focus:** o hover escurece o tom. O foco mostra um anel de 2px em Vinho STED com 2px de afastamento, em todos os elementos interativos.
- **Link com cara de botão:** sempre o componente `BotaoLink`, que gera um único `<a>` (navegação pelo Inertia ou `externo` para nova aba, com "(abre em nova aba)" no nome acessível). Nunca `<a><Button>` aninhados.
- **Nome acessível:** botões repetidos numa lista levam o item no nome ("Lançar nota de Ana Lima", "Responder dúvida de Lucas Pereira"). Quando há texto visível, o nome acessível começa por ele.

### Etiquetas de situação
- **Style:** Badge do DS: redonda, fundo cheio na cor semântica; a neutra é de contorno.
- **Uso:** situação da atividade, nível do aluno, status de ciclo e de ação, papel na turma. Uma etiqueta descreve estado e nunca é clicável.

### Painéis
- **Corner Style:** 14px.
- **Background:** Painel.
- **Shadow Strategy:** a sombra leve do Card (ver Elevation & Depth).
- **Border:** 1px Borda; vira cor de texto no alto contraste.
- **Internal Padding:** 20px; 16px nos cartões de resumo. Cartões clicáveis ganham borda Vinho STED no hover.

### Inputs / Fields
- **Style:** campos do DS, com 36px de altura, borda de campo de 1px (3:1 pela WCAG 1.4.11) e cantos de 8px. O rótulo fica sempre visível acima, em peso médio.
- **Focus:** a borda passa para o Vinho STED e o anel de foco global aparece.
- **Error:** borda de perigo e a mensagem logo abaixo do campo, em texto pequeno e em português.

### Navigation
- **Barra do topo:** à esquerda, o botão que recolhe o menu, a logo STED, o nome "Ambiente Virtual" e em que curso a pessoa está ("Ciência da Computação · Presencial", ou o curso da turma aberta com o código), com o polo numa etiqueta; quem atua em vários cursos vê o primeiro e "e mais N cursos", com a lista na dica. À direita, avisos, Tema, Acessibilidade e Sair.
- **Sininho (avisos):** no topo, antes de Tema. Contador vermelho com os não lidos; o painel lista dúvida respondida, nova dúvida, nota lançada e prazo chegando, com o não lido em Vinho Suave. Abrir um aviso marca como lido e leva ao lugar dele.
- **Disciplinas no menu lateral:** em cascata, por curso (botão que abre e fecha, com o tipo de oferta embaixo) e, dentro dele, por período; o curso da página atual começa aberto. Cada disciplina mostra o código e, embaixo, o nome inteiro.
- **Menu lateral:** o Sidebar do DS. O item ativo usa fundo Vinho Suave e texto Vinho STED em peso médio. Recolhido, mostra só os ícones, com o nome na dica.
- **Abas:** abas do DS (fundo Realce, a ativa em branco) e contagens em etiqueta ("Dúvidas 1"). A ordem segue o percurso do curso: a disciplina do aluno tem só três opções, em links com endereço próprio (Aulas · Notas e frequência · Sobre a disciplina); turma da equipe = Alunos · Dúvidas · Presença · Notas · Conversa da equipe. Abaixo de 768px, a lista de abas da equipe dá lugar a um seletor "Seção", para nenhuma aba ficar cortada; as três opções do aluno cabem e continuam à vista.
- **Meu painel e Sala de Aula (aluno):** a troca de ambiente (`Ambientes`) fica no topo, sempre no mesmo lugar; no celular, na largura toda, acima do conteúdo, e também na barra de baixo (Início e Sala de Aula). Meu painel = tudo do aluno (Início, Agenda, Notas), sem lista de disciplinas no menu. Sala de Aula = uma disciplina, com as outras no menu; no celular, o nome da disciplina com a seta abre a lista (`SeletorDisciplina`). A disciplina abre na aula em que o aluno parou. A equipe não tem essa troca.
- **Equipe da turma:** na tela da equipe, sempre no topo da página; para o aluno, em Sobre a disciplina (avatar, nome, papel e polo), nunca repetida em aba ou ao lado de listas. A aba Participantes lista só os alunos, com busca, filtro de grupo e páginas de 10 com a navegação no topo ("Página X de Y"). O título diz de que grupo é a lista ("Alunos do polo Codó", "Equipe 2", "Todos os alunos"). Grupos vêm do SIGAA: o polo (recorta o que cada um vê) e os grupos de atividade (etiqueta ao lado do nome e "em grupo: …" na atividade). Grupos de atividade são opção do curso: ligados por padrão na EaD; no presencial, o curso decide. Turma sem grupos diz "todos os alunos trabalham juntos".
- **Celular:** barra inferior com ícone e rótulo; o item ativo fica em Vinho STED.

### Lista de prazos (assinatura)
Cada item tem:
- uma caixa de data de 44px com borda, dia da semana em caixa alta e o dia em número;
- o título com o ícone do tipo de atividade;
- uma linha de metadados com disciplina, horário e quanto vale;
- etiquetas de modalidade e situação alinhadas à direita.

A caixa de data mostra dia da semana, dia e mês ("SEG / 26 / OUT"), para a virada de mês ficar visível. Ela é só visual: a linha de metadados leva a data por extenso para leitor de tela ("segunda-feira, 26 de outubro").

Quando a atividade está atrasada, a caixa de data fica com borda e texto vermelhos. É o padrão de "Para esta semana" e da Agenda, e leva sempre à própria atividade.

### Aulas e atividades (assinatura)
Uma lista só para toda a disciplina (`RoteiroUnidades`): cada unidade é um botão que abre e fecha no lugar, sem trocar de página, com situação e entregas em texto; dentro dela, as aulas e as atividades na ordem do SIGAA. A unidade atual começa aberta e o item atual fica em Vinho Suave. Nada dessa lista se repete em outra aba ou em outro bloco da tela do aluno. O nome da aula, a unidade e a posição ("2 de 8") ficam acima do conteúdo, com Anterior e Próxima. No celular, "Aulas e atividades", "A unidade" e "Dúvidas" são abas abaixo da aula.

### Modalidade da turma
Toda tela de turma ou disciplina mostra como ela é oferecida, numa etiqueta neutra de contorno: "Presencial · 25% a distância" (percentual da própria turma, pelas horas do SIGAA) ou "100% a distância (UAB)".

### Lançamento em lista (assinatura)
O registro em massa é feito na própria lista, não em diálogo por item. Notas são digitadas na tabela, com Enter passando para o próximo aluno. O AVA só envia a nota: publicação, consolidação e média são do SIGAA, e a tela não promete nada sobre isso. Nota fora de 0 a 10 não é ajustada: fica marcada no campo e trava o envio. O campo focado rola para o meio da tela, nunca para baixo da barra fixa. A presença é marcada por caixas de seleção, com busca e "marcar todos".

Uma barra fixa mostra quantos itens foram alterados, com "Descartar" e um único botão principal ("Enviar N notas ao SIGAA"). Antes de gravar, um diálogo de confirmação lista o que vai mudar: nota anterior → nova, ou quem faltou, e quantos continuam sem nota. O foco abre em "Voltar", para dois Enter seguidos não gravarem. Depois do envio fica um comprovante com a hora, e as linhas enviadas são marcadas "registrada agora". Esse é o único botão vinho cheio da área.

### Pendências por papel (assinatura)
O topo da tela de turma é uma faixa dividida por linhas de 1px (2 colunas no celular, até 4 no desktop). Ela mostra só as pendências do papel de quem vê, cada uma com número, frase e detalhe, e leva à aba correspondente (com o foco no painel aberto). Não são cartões de indicador: quem não pode agir sobre algo não recebe aquela pendência como alerta; para quem só acompanha, a fila de dúvidas aparece em tom neutro ("aguardando a mediação"), nunca em vermelho. O que está zerado não ocupa célula: vai para uma linha "Em dia", e o número de colunas acompanha o número de pendências. Risco e Atenção vêm de faltas, atrasos e notas já registradas abaixo do limite, uma a uma.

### Liberação por regra
Na turma da equipe, a aba Liberação lista unidades e atividades com a regra em etiqueta de contorno com cadeado ("Concluir \"Questionário 1\"", "Tirar nota 6,0 ou mais na 1ª avaliação"); só o professor define. Para o aluno, o que está travado aparece com a etiqueta "Bloqueada" e o motivo ("Libera quando você concluir…"), sem botão de entrega; a unidade travada mostra o aviso no lugar do conteúdo. O texto diz que no SIGAA a atividade continua acessível.

### Frequência da EaD por peso
Na turma EaD, a aba Frequência lista as atividades por unidade com o tipo da Nota Técnica 6/2025 e o peso (%); escolher o tipo sugere o peso padrão. Um resumo mostra síncronas, assíncronas (meta 50% cada) e o total, em verde quando fecha 100% e em aviso quando falta ou passa. Abaixo, o % de cada aluno pelas atividades e o que já foi registrado no SIGAA, com "Registrar no SIGAA" (confirmação com foco em "Voltar"). Para o aluno, a aba Notas e frequência mostra o % e a lista do que contou (concluída ou a fazer, com o peso).

### Escala de avaliação (assinatura)
Opções em grade, com rádios nativos escondidos e caixas de 44px de altura e 8px de cantos. A opção selecionada fica em Vinho Suave, com borda vinho e texto em peso semibold. "Não se aplica" tem borda tracejada. Na escala de 10, as opções aparecem em uma linha de 10 no desktop e em 2 linhas de 5 no celular.

## Do's and Don'ts

### Do:
- **Do** usar os componentes de `resources/js/Components/ui` e `sted` (cópia do DS) e os adaptadores de `Components/ds`; cor, só por token.
- **Do** manter um único botão primário vinho por área e usar contornado ou texto para o resto.
- **Do** separar itens de lista com divisória de 1px em vez de cartões empilhados.
- **Do** usar a cor semântica só para o que pede atenção: "Em andamento" é informação (azul), não aviso; a barra de frequência é verde com folga, aviso perto do mínimo e perigo abaixo dele. A nota recebida mantém verde (acima da média de aprovação) ou aviso (abaixo), por decisão do produto.
- **Do** usar algarismos tabulares em notas, frequências, datas, matrículas e contagens.
- **Do** testar cada tela nos três modos (claro, escuro, alto contraste), no celular a 390px e no desktop.
- **Do** manter o anel de foco de 2px em Vinho STED visível em tudo que é interativo.
- **Do** usar a logo pelo componente `Marca`.

### Don't:
- **Don't** criar sombra própria em painéis, cartões ou tabelas; vale a do Card.
- **Don't** usar o Vinho STED como decoração, fundo de seção ou cor de texto corrido.
- **Don't** trocar a Rawline nem introduzir uma segunda fonte.
- **Don't** editar `Components/ui` e `Components/sted` por conta própria: a mudança é feita no DS e copiada. O que for só do AVA leva o comentário `LOCAL`.
- **Don't** depender só da cor para comunicar situação; toda etiqueta tem texto ("Risco", "Atrasada").
- **Don't** criar telas separadas para presencial e EaD; as diferenças vêm de rótulos e configuração.
