---
target: Turma da equipe (Docente/Turma.vue)
total_score: 28
max_score: 40
na_heuristics: 
p0_count: 0
p1_count: 3
target_identity: "file:C:\\Users\\UFMA\\Desktop\\STED\\AVA_SIGAA\\app\\resources\\js\\Pages\\Docente\\Turma.vue"
target_fingerprint: "sha256:4e3009cc14a529e7429a72b51d2400dfb41869782b7220ca2b5f7446223798b9"
target_path: "C:\\Users\\UFMA\\Desktop\\STED\\AVA_SIGAA\\app\\resources\\js\\Pages\\Docente\\Turma.vue"
timestamp: 2026-10-21T12-34-24Z
slug: resources-js-pages-docente-turma-vue
---
Method: dual-agent (A: revisão de design · B: detector + navegador)

# Crítica nº 2: Turma da equipe (Docente/Turma.vue)

## Design Health Score
| # | Heurística | Nota | Problema principal |
|---|---|---|---|
| 1 | Visibilidade do estado do sistema | 3 | Uma pendência troca de aba sem levar o foco nem anunciar a mudança. Depois do envio, só resta um toast de 4 s; nenhuma linha mostra que a nota foi registrada. |
| 2 | Correspondência com o mundo real | 3 | A "Média parcial" é calculada pelo AVA, o que contradiz a regra de só lançar a nota. "Tutor administrativo" é usado para a Renata. |
| 3 | Controle e liberdade do usuário | 3 | A troca de avaliação com rascunho aberto usa o `confirm` nativo do navegador. |
| 4 | Consistência e padrões | 3 | O `confirm` nativo destoa dos outros diálogos. A pendência de dúvida aparece para quem não pode responder. |
| 5 | Prevenção de erros | 2 | Uma nota "11" vira 10,0 sem aviso. O diálogo de envio abre com o foco em "Confirmar e enviar". |
| 6 | Reconhecer em vez de lembrar | 3 | A nota anterior aparece só no diálogo de confirmação, não na linha do aluno. |
| 7 | Flexibilidade e eficiência | 3 | Não dá para colar as notas de uma planilha nem enviar com Ctrl+Enter. |
| 8 | Estética e minimalismo | 3 | Pendências zeradas ocupam espaço e a faixa da Helena tem uma célula vazia. |
| 9 | Diagnóstico e recuperação de erros | 2 | A nota fora de 0 a 10 é ajustada automaticamente, sem mensagem de erro. |
| 10 | Ajuda e documentação | 3 | Bons textos de ajuda no próprio contexto. |
| **Total** | | **28/40** | **Bom** |

## Especificidade do design
A tela agora é específica do produto: pendências por papel, lançamento de notas na lista, presença por exceção, caixa de data e recorte por polo. Ainda são genéricas a tabela de Alunos e a coluna de nome da tabela de Notas.

**Detector:** 2 avisos.
- Real: a caixa de data usa 0,65rem.
- Falso positivo: o tamanho do ícone das abas.

**Overlay do detector:** os achados foram fracos ou falsos positivos.

**axe:** zero violações em 8 combinações, exceto o texto pequeno das pendências em hover, com contraste de 4,34:1.
- Não há elementos interativos aninhados.
- A largura de 390 px não gera rolagem lateral.
- Achado só do axe: o Message com `role="alert"` é anunciado de forma assertiva toda vez que a página carrega.

## Problemas prioritários

**[P1] Nota fora da faixa vira 10,0 sem aviso, e o foco abre no botão que grava**
- **Por quê:** a nota vai para o diário oficial, e o fluxo inteiro é feito com Enter.
- **Correção:**
  - marcar o campo como inválido e bloquear o envio;
  - colocar o foco inicial em "Voltar";
  - informar "N alunos continuam sem nota";
  - marcar a linha com "Registrada no SIGAA agora".
- **Comando:** `/impeccable harden`

**[P1] A barra fixa encobre o campo em foco (WCAG 2.2, critério 2.4.11)**
- **Onde:** Felipe e Gabriela no desktop, do 6º ao 9º aluno no celular. As abas também ficam sob o cabeçalho no celular.
- **Correção:** usar `scroll-padding` ou centralizar o campo em `proximo()`.
- **Comando:** `/impeccable adapt`

**[P1] O AVA calcula a média e classifica o Risco por ela**
- **Por quê:** a média pode divergir da que o professor consolida no SIGAA.
- **Correção:**
  - mostrar a média só se ela vier pronta do SIGAA;
  - fora disso, mostrar as notas registradas;
  - basear o Risco em frequência, entregas atrasadas e notas abaixo de 5 já registradas.
- **Comando:** `/impeccable clarify`

**[P2] Pendências que contrariam a regra do papel**
- **O quê:**
  - a dúvida aparece em vermelho para quem não pode agir;
  - pendências zeradas ocupam espaço;
  - a faixa da Helena tem uma célula vazia;
  - o texto em hover fica com contraste de 4,34:1.
- **Correção:**
  - informação neutra, sem vermelho, para quem não pode responder;
  - juntar as pendências zeradas numa linha "Em dia";
  - número de colunas igual ao número de pendências;
  - mais contraste no texto em hover.
- **Comando:** `/impeccable distill`

**[P2] Celular corta a aba com contagem; aviso estático interrompe o leitor de tela**
- **O quê:**
  - "Dúvidas 2" aparece cortada;
  - o Message com `role="alert"` é anunciado a cada carregamento;
  - a caixa de data usa 0,65rem.
- **Correção:**
  - abas com ícone ou rótulo curto;
  - aviso informativo sem `role="alert"`;
  - caixa de data em 0,7rem.
- **Comando:** `/impeccable adapt`

## Alertas por persona
- **Alex (usuário avançado):** não consegue colar as notas de uma planilha nem enviar com Ctrl+Enter; o `confirm` nativo interrompe a troca de avaliação.
- **Sam (leitor de tela e teclado):**
  - o foco fica encoberto pela barra fixa;
  - a pendência troca de aba sem anunciar;
  - a nota ajustada para 10 não é anunciada;
  - o diálogo de envio abre no botão que grava;
  - o aviso estático é lido como alerta.
- **Tutora no polo (celular):**
  - vê a pendência de dúvida em vermelho sem poder agir;
  - "Notas" é a 2ª aba, sem utilidade para ela;
  - não vê "Gravando no SIGAA…" enquanto a presença é salva;
  - se o servidor recusar a presença, o erro não tem onde aparecer.

## Observações menores
- "Reposição (reposição)" e "Avaliação final (final)" repetem o tipo.
- O nome do papel não acompanha o gênero da pessoa.
- `semPresenca` e as dúvidas não são recortadas pelo polo; vale conferir no servidor.
- O cartão de aluno no celular perde a matrícula e as aulas on-line.

## Perguntas
1. Por que a tela calcula média se o AVA só envia as notas?
2. Para a coordenação, as abas precisam aparecer logo de início?
3. Um toast de 4 s basta como comprovante de que a nota foi lançada?
