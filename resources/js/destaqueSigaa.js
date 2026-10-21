// TEMPORÁRIO (de-para com o SIGAA): pinta de vermelho e negrito o texto que veio do SIGAA.
// O servidor cerca esse texto com dois caracteres invisíveis (App\Sigaa\Destaque, AVA_DESTACAR_SIGAA=true).
// Usa a CSS Custom Highlight API: não mexe no DOM, então o Vue continua dono de cada nó de texto.
const INICIO = '⁡';
const FIM = '⁢';

export function iniciarDestaqueSigaa() {
    if (!('highlights' in CSS) || typeof Highlight === 'undefined') return;

    const destaque = new Highlight();
    CSS.highlights.set('sigaa', destaque);

    const varrer = () => {
        destaque.clear();
        const andador = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT, {
            acceptNode: (n) => (n.nodeValue.includes(INICIO) ? NodeFilter.FILTER_ACCEPT : NodeFilter.FILTER_SKIP),
        });
        for (let no = andador.nextNode(); no; no = andador.nextNode()) {
            const texto = no.nodeValue;
            let i = texto.indexOf(INICIO);
            while (i !== -1) {
                const f = texto.indexOf(FIM, i + 1);
                // Marca cortada (ex.: só a primeira palavra do título): destaca até o fim do nó.
                const fim = f === -1 ? texto.length : f;
                const r = new Range();
                r.setStart(no, i + 1);
                r.setEnd(no, fim);
                destaque.add(r);
                i = f === -1 ? -1 : texto.indexOf(INICIO, f + 1);
            }
        }
    };

    let pendente = false;
    const agendar = () => {
        if (pendente) return;
        pendente = true;
        requestAnimationFrame(() => {
            pendente = false;
            varrer();
        });
    };
    new MutationObserver(agendar).observe(document.body, { subtree: true, childList: true, characterData: true });
    agendar();
}
