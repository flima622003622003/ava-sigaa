---
target: Disciplina do aluno (Disciplina/Show.vue)
total_score: 25
max_score: 40
na_heuristics: 
p0_count: 0
p1_count: 3
target_identity: "file:C:\\Users\\UFMA\\Desktop\\STED\\AVA_SIGAA\\app\\resources\\js\\Pages\\Disciplina\\Show.vue"
target_fingerprint: "sha256:dd76ec620a5f3a7c26db6bf926f26f63aea91d4a787d41e7ecdb1e2dfefaabfa"
target_path: "C:\\Users\\UFMA\\Desktop\\STED\\AVA_SIGAA\\app\\resources\\js\\Pages\\Disciplina\\Show.vue"
timestamp: 2026-10-21T16-34-12Z
slug: resources-js-pages-disciplina-show-vue
---
Method: dual-agent (A: revisão de design · B: detector + navegador), em sequência

# Crítica: disciplina do aluno (Disciplina/Show.vue)

## Design Health Score
| # | Heurística | Nota | Problema principal |
|---|---|---|---|
| 1 | Visibilidade do estado | 3 | Não há um "próximo passo": o próximo prazo fica só nos metadados da unidade. |
| 2 | Correspondência com o mundo real | 3 | A data aparece em negrito na coluna Nota. "status calculado pelas entregas" é jargão. |
| 3 | Controle e liberdade | 3 | O `replaceState` faz o "voltar" sair da página em vez de voltar à aba anterior. |
| 4 | Consistência e padrões | 3 | "Em andamento" aparece em laranja de aviso, e a barra de frequência fica vermelha mesmo com 100%. |
| 5 | Prevenção de erros | 3 | A frase "Pode faltar N aulas" previne bem. |
| 6 | Reconhecer em vez de lembrar | 2 | A caixa de data não mostra o mês. A composição da nota não tem link para a atividade. |
| 7 | Flexibilidade e eficiência | 2 | Atividades sem a separação "a fazer / feitas". Continuar, Aulas e Atividades levam ao mesmo lugar. |
| 8 | Estética e minimalismo | 2 | No celular, o cabeçalho ocupa cerca de 400 px. As notas de rodapé falam com a equipe, não com o aluno. |
| 9 | Recuperação de erros | 2 | "Ementa não cadastrada" não diz o que fazer. Unidade fechada não mostra prévia. |
| 10 | Ajuda e documentação | 2 | "Síncrona mediada", "Assíncrona" e "discursiva" aparecem sem explicação. |
| **Total** | | **25/40** | **Aceitável** |

## Especificidade do design
O conteúdo é autoral, mas a composição é genérica.
- **O que é do produto:** os textos sobre a origem no SIGAA, "Pode faltar 6 aulas", "Vale 3,0 na 2ª avaliação", a equipe no topo e a caixa de data.
- **O que é genérico:** a faixa de 3 números, a lista e a coluna lateral. A faixa de números está justamente no lugar que deveria ser o "Agora Primeiro".

**Detector:** 3 avisos.
- Real: a etiqueta "Reposição"/"Final" usa 0,65rem (10,4 px). O overlay confirma.
- Parcial: as iniciais do avatar pequeno.
- Falso positivo: o ícone das abas do celular.

**Overlay:** os achados válidos são o texto de 10,4 px nas etiquetas e a nota de rodapé dos Participantes, com 174 caracteres em 12 px. Os demais foram falsos positivos ou fracos: Inter documentada, transições do PrimeVue e faixa de abas.

**axe:** 0 violações nas 5 vistas, nos temas claro e escuro.

## Problemas prioritários
**[P1] A linha da unidade quebra no celular.**
- **O quê:** o título fica com 58 px de largura e ocupa 7 linhas. O "Continuar" fica abaixo da dobra e atrás da barra inferior.
- **Correção:** abaixo de `sm`, título e metadados numa linha inteira; etiqueta e botão na linha de baixo.
- **Comando:** `/impeccable adapt`

**[P1] A Visão geral não mostra o que fazer agora.**
- **O quê:** três contadores retrospectivos no topo. O próximo prazo e o encontro de amanhã aparecem só nas abas ou nos Avisos, no fim da página.
- **Correção:** bloco "Próximo passo", com até 3 prazos da disciplina e o "Continuar". Os contadores viram uma linha compacta.
- **Comando:** `/impeccable layout`

**[P1] A data some para o leitor de tela e o mês não aparece.**
- **O quê:** a caixa de data do `PrazoItem` tem `aria-hidden`, e os metadados dizem só "até 23h59". A lista salta de 26 para 02 sem mostrar a virada do mês.
- **Correção:** data completa em `sr-only` e o mês na caixa (ou separador de mês).
- **Comando:** `/impeccable harden`

**[P2] Data na coluna Nota, etiqueta que julga a nota e tabela no celular.**
- **O quê:**
  - "31/10" aparece em negrito no lugar da nota;
  - a nota fica verde ou laranja conforme a média de aprovação, o que é o AVA julgando;
  - a tabela de 4 colunas quebra palavra por palavra no celular.
- **Correção:**
  - nota "–" com "prova em 31/10" em texto discreto;
  - etiqueta de nota neutra;
  - lista empilhada abaixo de `md`.
- **Comando:** `/impeccable clarify`

**[P2] A cor pune o progresso normal.**
- **O quê:** "Em andamento" aparece em laranja de aviso, e a barra de frequência fica vermelha mesmo com 100%.
- **Correção:**
  - "Em andamento" em azul de informação ou neutro;
  - barra verde acima do mínimo e de aviso perto do limite;
  - vermelho só para pendência e atraso.
- **Comando:** `/impeccable colorize`

## Alertas por persona
- **Jordan (primeira vez):**
  - não entende a diferença entre Continuar, Aulas e Atividades;
  - não sabe o que significam "Síncrona mediada" e "Assíncrona";
  - a unidade fechada não mostra o que vem.
- **Sam (teclado e leitor de tela):**
  - a data fica oculta no prazo;
  - o link "Gravação" se repete sem contexto e abre em nova aba sem avisar;
  - o resumo não tem título;
  - o diário tem rolagem dentro da rolagem;
  - são cerca de 15 tabulações até o "Continuar".
- **Casey (celular):**
  - o "Continuar" fica abaixo da dobra;
  - o seletor de seção e o "Tirar dúvida" ficam longe do polegar;
  - os alvos de 16 a 20 px (já no audit).
- **Aluna UAB no polo:**
  - o encontro no polo "neste sábado" só aparece no fim, nos Avisos;
  - a gravação não diz duração;
  - não há transcrição ao lado da gravação.

## Observações menores
- "1 de 1 aulas" e "atrasada(s)" ignoram o `plural`.
- Participantes: "usados em Tarefa em grupo: mapa do polo" tem dois-pontos em sequência.
- "28/10 a 03/11 · abre em 28/10" repete a data.
- A trilha de navegação repete o h1 inteiro.
- As Atividades não marcam "hoje" nem separam "feitas".

## Perguntas
1. Se o aluno só pudesse ver uma coisa ao abrir a disciplina, seria "1 de 3 avaliações com nota" ou o próximo prazo?
2. Aulas, Atividades e Unidades: são três vistas ou uma linha do tempo com filtro?
3. A etiqueta verde ou laranja na nota não é o AVA dizendo a situação que o produto deixou para o SIGAA?
