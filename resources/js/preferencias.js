import { reactive, watch } from 'vue';

// Preferências de acessibilidade, guardadas só neste navegador (nada vai ao servidor).
// O script em app.blade.php aplica as mesmas classes antes do primeiro desenho, para a tela não piscar.
export const TAMANHOS = [
    { valor: 100, rotulo: 'Padrão' },
    { valor: 115, rotulo: 'Maior' },
    { valor: 130, rotulo: 'Muito maior' },
];
const PADRAO = { contraste: false, fonte: 100, espaco: false, links: false };

const lido = (() => {
    try {
        return JSON.parse(localStorage.getItem('ava-preferencias') || '{}');
    } catch {
        return {};
    }
})();

export const pref = reactive({ escuro: document.documentElement.classList.contains('app-dark'), ...PADRAO, ...lido });
// Quem usava o antigo A−/A+ cai no tamanho mais próximo.
pref.fonte = TAMANHOS.reduce((m, t) => (Math.abs(t.valor - pref.fonte) < Math.abs(m - pref.fonte) ? t.valor : m), 100);

watch(pref, (p) => {
    const html = document.documentElement;
    html.classList.toggle('app-dark', p.escuro);
    html.classList.toggle('alto-contraste', p.contraste);
    html.classList.toggle('mais-espaco', p.espaco);
    html.classList.toggle('links-sublinhados', p.links);
    html.style.fontSize = p.fonte === 100 ? '' : `${p.fonte}%`;
    try {
        localStorage.setItem('ava-preferencias', JSON.stringify(p));
    } catch {}
}, { immediate: true });

// "Voltar ao padrão" não mexe no tema: claro ou escuro tem botão próprio.
export const restaurar = () => Object.assign(pref, PADRAO);
