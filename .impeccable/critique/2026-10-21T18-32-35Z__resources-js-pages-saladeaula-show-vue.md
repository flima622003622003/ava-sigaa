---
target: Sala de aula (SalaDeAula/Show.vue)
total_score: 24
max_score: 40
na_heuristics: 
p0_count: 1
p1_count: 2
target_identity: "file:C:\\Users\\UFMA\\Desktop\\STED\\AVA_SIGAA\\app\\resources\\js\\Pages\\SalaDeAula\\Show.vue"
target_fingerprint: "sha256:72384b59452f15590412ac9b76ae87e929172ac455ce2f996220c82f1aa0303c"
target_path: "C:\\Users\\UFMA\\Desktop\\STED\\AVA_SIGAA\\app\\resources\\js\\Pages\\SalaDeAula\\Show.vue"
timestamp: 2026-10-21T18-32-35Z
slug: resources-js-pages-saladeaula-show-vue
---
Method: dual-agent (A: revisão de design · B: detector + navegador), em sequência

# Crítica: sala de aula (SalaDeAula/Show.vue)

## Design Health Score
| # | Heurística | Nota | Problema principal |
|---|---|---|---|
| 1 | Visibilidade do estado | 3 | "2 de 3 entregas" e "você está aqui" funcionam bem. A mediadora não vê que há dúvida esperando por ela. |
| 2 | Correspondência com o mundo real | 2 | "Participar" no fórum avaliativo leva ao fórum de dúvidas. |
| 3 | Controle e liberdade | 3 | Falta "próximo item" depois do vídeo. |
| 4 | Consistência e padrões | 2 | Há 4 botões vermelhos cheios. No roteiro, a atividade é uma `div` morta com a mesma aparência dos links. |
| 5 | Prevenção de erros | 2 | A equipe vê a tela do aluno: "Atrasada", "Enviar no SIGAA" e "a mediação é avisada". |
| 6 | Reconhecer em vez de lembrar | 3 | O roteiro mostra tudo, mas no celular fica no fim da página. |
| 7 | Flexibilidade e eficiência | 2 | Não há navegação item a item. |
| 8 | Estética e minimalismo | 3 | Plano limpo. A etiqueta "Assíncrona" se repete em toda linha. |
| 9 | Recuperação de erros | 2 | Vídeo que não é do YouTube cai num falso play com texto de desenvolvedor. |
| 10 | Ajuda e documentação | 2 | "Síncrona mediada" aparece sem explicação. Não há Libras na sala. |
| **Total** | | **24/40** | **Aceitável** |

## Especificidade do design
Meio a meio: o esqueleto é de LMS genérico (player, texto, atividades, fórum e roteiro).
- **O que é do produto:** "Responder no SIGAA" com aviso de nova aba, a modalidade em cada atividade, a etiqueta da turma e o papel de quem responde no fórum.
- **O que falta:** a caixa de data e o "agora primeiro".

**Detector:** 0 achados.

**Overlay:** 2 achados reais.
- A coluna principal passa da dobra (163–211%), o que é estrutural numa sala de aula.
- A resposta do fórum não tem `max-w-prose` e chega a cerca de 87 caracteres por linha (`Forum.vue:51`).

Os demais achados são falsos positivos ou de biblioteca: transição do PrimeVue e Inter documentada.

**axe:** 0 violações em 8 combinações.

## Problemas prioritários
**[P0] A equipe vê a tela do aluno.**
- **O quê:** o `papel` chega à página, mas não é usado. A Marina vê "0 de 3 entregas", "Atrasada", "Enviar no SIGAA" e "a mediação é avisada". Não há fila de dúvidas, nem destaque para "sem resposta", nem recorte por polo.
- **Correção:** com papel de equipe, esconder progresso e CTAs de entrega; mostrar "N dúvidas sem resposta (polo X)", a etiqueta "Aguardando resposta" e "Responder" como botão primário.
- **Comando:** `/impeccable shape`, depois `harden`.

**[P1] O vídeo real não está coberto.**
- **O quê:** o player só reconhece YouTube. Arquivo do SIGAA, Vimeo, RNP ou Drive caem num falso play. O botão diz "Abrir no YouTube" para qualquer link, e o fundo usa a cor literal `#16181d`.
- **Correção:**
  - `<video controls>` com legendas para arquivo;
  - iframe para links conhecidos;
  - estado honesto "abre no site de origem";
  - botão "Abrir em nova janela";
  - fundo com token.
- **Comando:** `/impeccable harden`

**[P1] Quatro vermelhos cheios e "Participar" ambíguo.**
- **O quê:** "Participar" no fórum avaliativo leva a `#duvidas`.
- **Correção:**
  - um só primário, na pendência mais urgente; os demais contornados;
  - o fórum avaliativo abre o próprio fórum;
  - caixa de data da lista de prazos.
- **Comando:** `/impeccable quieter`, depois `clarify`.

**[P2] O roteiro no celular e no teclado.**
- **O quê:** o roteiro fica depois do fórum. As atividades não recebem foco.
- **Correção:**
  - faixa "Item 2 de 8 · Próximo: …" logo abaixo do player;
  - roteiro recolhível;
  - atividades como links;
  - separar "Estudar" de "Entregar".
- **Comando:** `/impeccable adapt`

**[P2] Estados e hierarquia da unidade.**
- **O quê:**
  - unidade não aberta sem aviso;
  - h1 depois do player;
  - descrição da unidade sob o título do item;
  - transcrição fixa no template;
  - sem menção a intérprete ou Libras.
- **Correção:**
  - cabeçalho da unidade;
  - aviso "abre em";
  - transcrição vinda do item;
  - link do intérprete.
- **Comando:** `/impeccable clarify`

## Alertas por persona
- **Jordan (primeira vez):** o play que não toca; "Participar" leva ao fórum errado; jargão de modalidade; itens que parecem clicáveis e não são.
- **Sam (teclado e leitor de tela):** a ordem de Tab pula itens; o h1 vem depois do iframe; o roteiro só aparece depois do fórum.
- **Casey (celular):** a navegação de unidade fica no topo; não há "próximo item"; o roteiro fica no fim.
- **Aluna UAB no polo, com 3G:** o iframe carrega sempre; a transcrição não aparece como alternativa leve.
- **Mediadora:** P0 (tela de aluno, sem fila de dúvidas).

## Observações menores
- No escuro, o fundo do player se funde com o painel.
- "Abrir material" aponta para a turma inteira.
- "2 perguntas · 1 sem resposta" deveria ter cor de aviso para a equipe.
- A etiqueta do roteiro repete a barra de progresso.

## Perguntas
1. A sala serve para assistir ou para resolver o que falta?
2. Para quem responde dúvidas, a tela não deveria abrir no fórum?
3. Para quem usa 3G, a transcrição com tempo não deveria ser o formato principal?
