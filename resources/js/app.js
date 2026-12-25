import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';

import { StedConfig } from '@/Components/sted/config';
import AppLayout from './Layouts/AppLayout.vue';
import { iniciarDestaqueSigaa } from './destaqueSigaa';

createInertiaApp({
    title: (titulo) => (titulo ? `${titulo} · AVA UFMA` : 'AVA UFMA'),
    resolve: async (nome) => {
        const paginas = import.meta.glob('./Pages/**/*.vue');
        const pagina = await paginas[`./Pages/${nome}.vue`]();
        // Todas as telas usam o layout com menu, menos o login.
        pagina.default.layout ??= nome.startsWith('Auth/') ? undefined : AppLayout;
        return pagina;
    },
    setup({ el, App, props, plugin }) {
        // StedConfig: idioma pt-BR, textos de leitor de tela em português e tempo das dicas.
        createApp({ render: () => h(StedConfig, null, { default: () => h(App, props) }) })
            .use(plugin)
            .mount(el);
    },
    progress: { color: 'var(--primary)' },
});

// TEMPORÁRIO: de-para com o SIGAA (sem marcas na página, não faz nada).
iniciarDestaqueSigaa();
