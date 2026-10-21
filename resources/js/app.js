import 'primeicons/primeicons.css';

import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import PrimeVue from 'primevue/config';
import ToastService from 'primevue/toastservice';
import Tooltip from 'primevue/tooltip';

import TemaUfma from './tema';
import { ptBR } from './locale';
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
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(PrimeVue, {
                theme: { preset: TemaUfma, options: { darkModeSelector: '.app-dark' } },
                locale: ptBR,
            })
            .use(ToastService)
            .directive('tooltip', Tooltip)
            .mount(el);
    },
    progress: { color: '#C8161D' },
});

// TEMPORÁRIO: de-para com o SIGAA (sem marcas na página, não faz nada).
iniciarDestaqueSigaa();
