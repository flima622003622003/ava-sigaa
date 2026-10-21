---
target: Turma da equipe (Docente/Turma.vue)
total_score: 25
max_score: 40
na_heuristics: 
p0_count: 0
p1_count: 4
target_identity: "file:C:\\Users\\UFMA\\Desktop\\STED\\AVA_SIGAA\\app\\resources\\js\\Pages\\Docente\\Turma.vue"
target_fingerprint: "sha256:945eec65b33a3dc295a3367f374de99f1dc031be9fda5d937c1afbd1731ed573"
target_path: "C:\\Users\\UFMA\\Desktop\\STED\\AVA_SIGAA\\app\\resources\\js\\Pages\\Docente\\Turma.vue"
timestamp: 2026-10-20T22-44-27Z
slug: resources-js-pages-docente-turma-vue
closed: true
---
Method: dual-agent (A: revisão de design · B: detector + navegador)

# Crítica: Turma da equipe (`resources/js/Pages/Docente/Turma.vue`)

## Design Health Score

| # | Heurística | Nota | Problema principal |
|---|---|---|---|
| 1 | Visibilidade do status | 3 | Contadores e aviso de sucesso bons. O selo "Equipe 2" conta todas as mensagens, não as novas. O cartão "Notas lançadas" muda sem aviso quando se troca o seletor de avaliação. |
| 2 | Correspondência com o mundo real | 3 | Termos da UFMA bem usados. "Risco" nunca é definido. Papéis ficam no masculino para mulheres ("Renata Alves (tutor administrativo)"). "1 atrasada(s)". |
| 3 | Controle e liberdade | 3 | Cancelar e Esc fecham os diálogos, e "Alterar" corrige uma nota. Não há confirmação nem desfazer depois de gravar no SIGAA. |
| 4 | Consistência e padrões | 2 | 12 botões vermelhos cheios "Lançar" quebram a Regra do Vermelho Raro. A lista de notas vem por nome e a de presença por risco. O rótulo do seletor fica ao lado do campo, e não acima. |
| 5 | Prevenção de erros | 2 | Nota limitada de 0 a 10 é bom. A presença já vem com todos marcados como presentes, o título não tem data, e não há resumo do que vai ser gravado. |
| 6 | Reconhecer em vez de lembrar | 3 | O diálogo de nota não repete a composição ("Prova 7,0 + Tarefa 3,0") nem a situação do aluno. |
| 7 | Flexibilidade e eficiência | 1 | Nota lançada um aluno por vez, em diálogo, com ida ao servidor de 2 a 9 s. Não há edição na lista, "salvar e próximo", "marcar todos" nem busca. |
| 8 | Estética e minimalismo | 3 | Limpo no geral. O cabeçalho junta até 7 fatos numa só linha, e a aba Notas vira um paredão vermelho. |
| 9 | Diagnóstico e recuperação de erros | 2 | Só o erro da nota aparece junto do campo. Erros de resposta na conversa da equipe nunca são mostrados. |
| 10 | Ajuda e documentação | 3 | Boas explicações no contexto. A nota de rodapé omite o critério "média abaixo de 7,0", que o cartão cita. |
| **Total** | | **25/40** | **Aceitável** |

## Especificidade do design

**Minha avaliação:** o conteúdo é do produto, a composição é genérica. O produto aparece no texto: "Lançar no SIGAA", "vai para o diário de frequência", meta de resposta, recorte por polo, "Só o professor lança notas". O esqueleto (4 cartões de indicador, abas e tabela PrimeVue) é o painel padrão de qualquer sistema. As assinaturas do DESIGN.md, como a caixa de data da lista de prazos, não aparecem na lista de encontros da turma.

**Detector:** limpo nos 4 arquivos (saída 0). Há 1 aviso: o tamanho de fonte 1,1rem do ícone das abas inferiores em `AppLayout.vue:189`. É falso positivo, porque se trata de ícone, não de texto.

**No navegador:** o overlay do detector rodou em 3 abas para 2 perfis.
- **Achados reais:**
  - linhas longas demais: subtítulo do cabeçalho com cerca de 149 caracteres, rodapé com cerca de 174, texto da equipe com cerca de 167 (o recomendado é até 80);
  - Inter em 100% do texto, escolha deliberada registrada no DESIGN.md.
- **Falsos positivos:** `dark-glow` e `layout-transition` vêm do CSS do próprio PrimeVue, não do projeto, e o espaçamento apertado da barra de abas é artefato do componente.

**Verificação automática de acessibilidade (axe):**
- **Tema claro:** 1 violação no desktop e nenhuma no celular.
  - Os botões "A−/A+" têm nome acessível ("Diminuir/Aumentar texto") que não contém o texto visível (`AppLayout.vue:95-96`).
- **Tema escuro:** **o contraste reprova AA**.
  - Avatares com texto branco sobre o vermelho `#f17074` ficam em 2,87:1 (`AppLayout.vue:99`, `Pessoa.vue:24`).
  - "N atrasada(s)" em vermelho 600 sobre fundo escuro fica em 3,66:1 (`Turma.vue:134`; o mesmo padrão aparece nas linhas 91 e 187).

As duas avaliações, feitas sem ver uma à outra, concordam: a revisão de design achou as falhas de acessibilidade do diálogo de nota, e a verificação automática achou as de contraste no modo escuro. As duas batem de frente com a exigência de eMAG + WCAG 2.2 AA do PRODUCT.md.

## Impressão geral

É a tela mais forte do AVA em conteúdo e a mais fraca em operação. Responde bem a "quem precisa de atenção e por quê", comunica com honestidade o escopo de cada papel, e o tema escuro se sustenta sem retoque. Mas a tarefa principal do regente, lançar notas, exige um diálogo por aluno. Esse diálogo está quebrado para quem usa teclado, e no celular a tarefa some depois de muita rolagem. A maior oportunidade: **transformar o lançamento de notas e de presença em trabalho na própria lista, com uma única confirmação antes de gravar no SIGAA.**

## O que funciona

1. **Acompanhamento ordenado por risco, com honestidade.** Etiquetas com texto ("Risco", "Atenção", "Em dia"), números tabulares, "3 faltas restantes" e a explicação de onde cada número vem no SIGAA.
2. **Escopo por papel claro:**
   - "5 alunos do polo Codó" e "você atua como…";
   - o filtro de polo só para quem vê a turma toda;
   - "Só o professor lança notas";
   - "Corrigir presença" escondido da coordenação.

   Cada pessoa entende o que pode fazer sem precisar perguntar.
3. **Tokens funcionando.** O tema escuro e a largura de 390px não geram rolagem lateral, e a tela se mantém sem ajustes específicos.

## Problemas prioritários

**[P1] O diálogo de nota quebra o uso por teclado e leitor de tela**
- **O quê:** ao abrir o diálogo, o foco fica no botão "Lançar" que está atrás dele, e o Tab continua andando pelos botões do fundo. O `autofocus` do InputNumber não chega ao `<input>` e anula o foco padrão do Dialog. Além disso, há 12 botões com o mesmo nome acessível, "Lançar", sem o nome do aluno. E os botões "A−/A+" têm nome que não bate com o texto visível.
- **Por que importa:** viola WCAG 2.4.3 e 2.4.6, exigidos pelo eMAG. A tarefa principal do regente fica praticamente inacessível.
- **Correção:**
  - tirar o `autofocus` e focar `#nota` no evento `@show` do Dialog, depois testar o ciclo de Tab dentro dele;
  - colocar `aria-label="Lançar nota de {aluno}"` em cada botão;
  - incluir o "A" no nome acessível dos botões de tamanho do texto.
- **Comando:** `/impeccable harden`

**[P1] Contraste reprova AA no tema escuro**
- **O quê:** os avatares (branco sobre `#f17074`) ficam em 2,87:1, e "atrasada(s)" em vermelho 600 sobre o painel escuro fica em 3,66:1.
- **Por que importa:** o tema escuro é um dos recursos de acessibilidade que o PRODUCT.md diz que não podem regredir.
- **Correção:**
  - avatar com texto escuro sobre o Vermelho UFMA Noturno, ou vermelho 600 com branco nos dois temas;
  - números críticos com um token `--ava-perigo`, que passa para o vermelho 400 no escuro, no lugar do `--p-red-600` fixo em `Turma.vue` (linhas 91, 134 e 187).
- **Comando:** `/impeccable harden`

**[P1] Lançar notas: paredão vermelho e um aluno por vez**
- **O quê:** 12 ou mais botões vermelhos cheios "Lançar", cada um abrindo um diálogo e uma ida ao servidor.
- **Por que importa:** quebra a Regra do Vermelho Raro. Uma turma UAB com 40 alunos significa 40 diálogos de 2 a 9 s cada.
- **Correção:** coluna de nota editável na própria lista, comentário que se abre quando necessário, e um único botão principal "Lançar N notas no SIGAA", com resumo antes de gravar. No mínimo: "Lançar" como botão contornado ou de texto, e "Salvar e próximo" no diálogo.
- **Comando:** `/impeccable distill`, depois `/impeccable harden`

**[P1] No celular, a tarefa fica enterrada e a coluna principal some**
- **O quê:** a 390px:
  - o cabeçalho ocupa de 4 a 6 linhas e os 4 cartões empilham, então as abas só começam por volta de 820px de altura;
  - a aba "Aulas on-line e presença" aparece cortada ("Au ›");
  - "Situação" e "Média parcial" ficam fora da tela.
- **Por que importa:** quebra a Regra do Agora Primeiro e a exigência de "uso completo pelo celular". A tutora administrativa no polo é a mais prejudicada.
- **Correção:**
  - cartões numa grade compacta 2×2;
  - lista da equipe movida para a aba Equipe;
  - rótulos curtos nas abas ("Presença");
  - no celular, cada linha vira um cartão: nome e etiqueta de Situação na primeira linha, números na segunda.
- **Comando:** `/impeccable adapt`

**[P2] O diálogo de presença não escala nem confirma; há botões dentro de links**
- **O quê:**
  - lista em ordem de risco, sem busca, sem "marcar todos" e sem data no título;
  - o contador não é anunciado para leitores de tela (`aria-live`);
  - "Editar conteúdo no SIGAA", "Responder" e "Gravação" são `<a><Button>`, o que exige dois Tabs cada e é HTML inválido.
- **Por que importa:** a presença vai para o diário oficial e é evidência para o INEP. Turmas UAB reais têm de 30 a 50 alunos.
- **Correção:**
  - ordem alfabética, data e modalidade no cabeçalho, busca, ações em massa, contador com `aria-live="polite"` e resumo de quem faltou antes de "Registrar no SIGAA";
  - cada link-botão vira um único elemento.
- **Comando:** `/impeccable clarify` e `/impeccable harden`

## Alertas por persona

- **Alex (usuário avançado):**
  - não há lançamento em lote nem atalhos;
  - a aba Notas não mostra média nem situação, então é preciso voltar ao Acompanhamento para decidir;
  - a presença não tem "marcar todos";
  - os cartões de resumo trocam de aba mas não rolam até ela.
- **Sam (teclado e leitor de tela):**
  - o foco fica fora do diálogo de nota;
  - os links-botão exigem dois Tabs;
  - 12 botões com o nome "Lançar";
  - a dúvida atrasada é sinalizada só em vermelho ("há 3 dias");
  - o contador de presença não é anunciado;
  - contraste abaixo de AA no tema escuro;
  - pontos positivos: `aria-sort` nas colunas e o link "Pular para o conteúdo".
- **Renata (tutora administrativa da UAB, no celular, no polo):**
  - precisa rolar cerca de 1.200px até chegar à presença, e a aba aparece cortada;
  - o cartão "Notas lançadas 0 de 5" ocupa espaço de um papel que não lança nota;
  - vê "Responder" em Dúvidas, fora do papel dela;
  - o cabeçalho lista a equipe de Grajaú e a chama de "tutor administrativo".
- **Helena (coordenação, só leitura):** recebe linguagem de ação ("Presença por registrar") sobre algo que não pode fazer.

## Observações menores

- "1 atrasada(s)": falta tratar o plural.
- O cartão "Dúvidas sem resposta" fica desalinhado na vertical em relação aos outros três.
- Os níveis "Risco" e "Atenção" não são explicados, e há casos que parecem contraditórios:
  - Everton, com 0% de frequência, aparece em "Atenção", enquanto Pedro, com 67%, aparece em "Risco";
  - Rafael (92%, média 6,5) aparece em "Atenção" sem motivo indicado.
- `semPresenca` usa a presença da turma inteira, não a do polo. A confirmar com um teste Codó/Grajaú.
- A coluna "Comentário ao aluno" quase sempre está vazia e é a mais larga.
- Linhas passam de 140 caracteres no cabeçalho e nos rodapés; o limite deveria ficar em torno de 75.

## Perguntas para considerar

1. Se o regente lança 40 notas por avaliação, por que a tela pede 40 diálogos em vez de uma coluna editável e um único "Lançar no SIGAA"?
2. Os 4 cartões repetem as 5 abas. E se o topo mostrasse só as pendências do meu papel?
3. Presença com "todos presentes" como padrão é conveniência ou risco de evidência falsa para o INEP?
