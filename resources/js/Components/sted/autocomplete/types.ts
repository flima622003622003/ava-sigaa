// STED: opção de Autocomplete e MultiSelect
export interface Opcao {
  valor: string
  rotulo: string
  /** segunda linha, menor (ex.: sigla, lotação, CPF parcial) */
  descricao?: string
  desabilitado?: boolean
}
