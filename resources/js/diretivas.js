// Password do PrimeVue sem o painel de força (feedback desligado): o campo não abre nada, então os atributos de popup saem.
const tirarPopup = (el) => ['aria-expanded', 'aria-haspopup'].forEach((a) => el.querySelector('input')?.removeAttribute(a));
export const vSemPopup = { mounted: tirarPopup, updated: tirarPopup };
