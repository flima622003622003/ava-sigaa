#!/usr/bin/env node
// STED: verifica se o código usa cores fixas em vez dos tokens do design system.
// Procura hexadecimal (#822133), rgb()/hsl(), cores numeradas do Tailwind (bg-red-500, text-gray-700…) e valores
// arbitrários de cor (bg-[#fff]). Falha (código 1) se encontrar algo, para poder rodar no CI.
//
// Também avisa (sem falhar) quando um import de @lucide/vue usa um nome antigo de ícone (ex.: Trash2, hoje Trash):
// o nome antigo ainda funciona, mas pode sumir numa versão futura da Lucide. A lista vem da Lucide instalada.
//
// Uso: node scripts/sted-verificar.mjs [pastas…]       (padrão: src)
// Ignorar uma linha de propósito: adicione o comentário  sted-verificar: ignorar  na mesma linha (explique o motivo).
// Sempre ignorados: node_modules, dist, components/ui (vêm do shadcn-vue), tokens.css e sted-primevue.ts (gerados pelo DS) e linhas que
// definem variáveis CSS (--primary: #822133;), que é onde os tokens moram.
import { readdirSync, readFileSync, statSync } from 'node:fs'
import { join, relative } from 'node:path'

// nomes antigos → nome atual, lidos dos ícones da Lucide instalada (sem a Lucide, o aviso não roda)
const pascal = (kebab) => kebab.replace(/(^|-)([a-z0-9])/g, (_, __, c) => c.toUpperCase())
const nomesAntigos = new Map()
try {
  const pasta = join('node_modules', '@lucide', 'vue', 'dist', 'esm', 'icons')
  for (const f of readdirSync(pasta)) {
    if (!f.endsWith('.mjs')) continue
    const txt = readFileSync(join(pasta, f), 'utf8')
    const nome = txt.match(/name: "([\w-]+)"/)?.[1]
    const aliases = txt.match(/aliases: \[([^\]]*)\]/)?.[1]
    if (!nome || !aliases) continue
    for (const [, a] of aliases.matchAll(/"([\w-]+)"/g)) nomesAntigos.set(pascal(a), pascal(nome))
  }
} catch { /* sem @lucide/vue instalada */ }

const pastas = process.argv.slice(2).length ? process.argv.slice(2) : ['src']
const IGNORAR_PASTAS = new Set(['node_modules', 'dist', '.git'])
const IGNORAR_CAMINHO = [/[\\/]components[\\/]ui[\\/]/, /tokens\.css$/, /sted-primevue\.ts$/, /sted-verificar\.mjs$/]
const EXTENSOES = /\.(vue|ts|tsx|js|jsx|css|scss|html)$/

const PALETA = 'slate|gray|zinc|neutral|stone|red|orange|amber|yellow|lime|green|emerald|teal|cyan|sky|blue|indigo|violet|purple|fuchsia|pink|rose'
const PREFIXOS = 'bg|text|border|border-[trblxy]|ring|ring-offset|outline|fill|stroke|from|via|to|divide|placeholder|accent|caret|decoration|shadow'
const regras = [
  { nome: 'cor hexadecimal', re: /(?<![\w&/[-])#(?:[0-9a-fA-F]{3,4}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})\b/g },
  { nome: 'rgb()/hsl()', re: /\b(?:rgba?|hsla?)\(\s*\d/g },
  { nome: 'cor do Tailwind', re: new RegExp(`(?<![\\w-])(?:${PREFIXOS})-(?:${PALETA})-(?:50|[1-9]00|950)(?:\\/\\d+)?\\b`, 'g') },
  { nome: 'cor arbitrária', re: new RegExp(`(?<![\\w-])(?:${PREFIXOS})-\\[(?:#|rgb|hsl)[^\\]]*\\]`, 'g') },
]

const arquivos = []
const varrer = (p) => {
  let st
  try { st = statSync(p) } catch { return }
  if (st.isDirectory()) {
    for (const f of readdirSync(p)) if (!IGNORAR_PASTAS.has(f)) varrer(join(p, f))
  } else if (EXTENSOES.test(p) && !IGNORAR_CAMINHO.some((r) => r.test(p))) arquivos.push(p)
}
pastas.forEach(varrer)

const achados = []
const avisos = []
for (const arq of arquivos) {
  const conteudo = readFileSync(arq, 'utf8')
  if (nomesAntigos.size) {
    for (const m of conteudo.matchAll(/import\s*\{([^}]*)\}\s*from\s*['"]@lucide\/vue['"]/g)) {
      const linha = conteudo.slice(0, m.index).split('\n').length
      for (const parte of m[1].split(',')) {
        const original = parte.trim().split(/\s+as\s+/)[0]
        const base = original.replace(/^Lucide/, '').replace(/Icon$/, '')
        const atual = nomesAntigos.get(base)
        if (atual) avisos.push({ arq: relative('.', arq), linha, trecho: original, atual })
      }
    }
  }
  const linhas = conteudo.split('\n')
  linhas.forEach((linha, i) => {
    if (linha.includes('sted-verificar: ignorar')) return
    // comentários de linha inteira não contam (documentação costuma citar cores)
    const t = linha.trim()
    if (t.startsWith('//') || t.startsWith('*') || t.startsWith('/*') || t.startsWith('<!--')) return
    // definição de token (--primary: #822133;) é o lugar certo do hexadecimal
    if (/^--[\w-]+\s*:/.test(t)) return
    for (const { nome, re } of regras) {
      for (const m of linha.matchAll(re)) achados.push({ arq: relative('.', arq), linha: i + 1, nome, trecho: m[0] })
    }
  })
}

if (avisos.length) {
  for (const a of avisos) console.log(`${a.arq}:${a.linha}  aviso: ícone com nome antigo ${a.trecho} → use ${a.atual}`)
  console.log(`sted-verificar: ${avisos.length} ícone(s) com nome antigo da Lucide. Ainda funcionam; troque quando puder.\n`)
}

if (!achados.length) {
  console.log(`sted-verificar: ${arquivos.length} arquivo(s), nenhuma cor fixa. Tudo com tokens.`)
  process.exit(0)
}
for (const a of achados) console.log(`${a.arq}:${a.linha}  ${a.nome}: ${a.trecho}`)
console.log(`\nsted-verificar: ${achados.length} cor(es) fixa(s). Use os tokens (bg-primary, text-destructive, border-input…).`)
console.log('Tabela completa no Guia de adoção → "Tokens: como usar no código".')
process.exit(1)
