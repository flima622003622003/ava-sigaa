// STED: filtro de opções sem diferenciar acento e maiúscula ("sao luis" encontra "São Luís")
import { computed, toValue, type MaybeRefOrGetter } from 'vue'
import type { Opcao } from './types'

export const normalizar = (s: string) => s.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase().trim()

export function useFiltroOpcoes(
  opcoes: MaybeRefOrGetter<Opcao[]>,
  termo: MaybeRefOrGetter<string>,
  noServidor: MaybeRefOrGetter<boolean>,
) {
  return computed(() => {
    const lista = toValue(opcoes)
    const q = normalizar(toValue(termo))
    if (toValue(noServidor) || !q) return lista
    return lista.filter((o) => normalizar(`${o.rotulo} ${o.descricao ?? ''}`).includes(q))
  })
}
