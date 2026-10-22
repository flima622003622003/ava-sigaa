import { definePreset } from '@primeuix/themes';
import Aura from '@primeuix/themes/aura';

// Aura com o vermelho da UFMA como cor primária (600 = cor da marca).
export default definePreset(Aura, {
    semantic: {
        primary: {
            50: '#fef2f2',
            100: '#fde3e3',
            200: '#fccbcc',
            300: '#f8a5a7',
            400: '#f17074',
            500: '#e5424a',
            600: '#c8161d',
            700: '#a81219',
            800: '#8b1419',
            900: '#74161a',
            950: '#3f0709',
        },
        colorScheme: {
            light: {
                primary: {
                    color: '{primary.600}',
                    contrastColor: '#ffffff',
                    hoverColor: '{primary.700}',
                    activeColor: '{primary.800}',
                },
                highlight: {
                    background: '{primary.50}',
                    focusBackground: '{primary.100}',
                    color: '{primary.700}',
                    focusColor: '{primary.800}',
                },
                // Borda dos campos com 3:1 sobre o painel e o fundo (WCAG 1.4.11): a do Aura ficava em 1,48:1.
                formField: {
                    borderColor: '#7c8799',
                    hoverBorderColor: '{surface.600}',
                },
            },
            dark: {
                primary: {
                    color: '{primary.400}',
                    contrastColor: '{surface.950}',
                    hoverColor: '{primary.300}',
                    activeColor: '{primary.200}',
                },
                highlight: {
                    background: 'color-mix(in srgb, {primary.400}, transparent 84%)',
                    focusBackground: 'color-mix(in srgb, {primary.400}, transparent 76%)',
                    color: '{primary.200}',
                    focusColor: '{primary.100}',
                },
                formField: {
                    borderColor: '#71717a',
                    hoverBorderColor: '{surface.400}',
                },
            },
        },
    },
});
