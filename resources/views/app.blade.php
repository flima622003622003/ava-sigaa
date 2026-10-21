<!DOCTYPE html>
<html lang="pt-BR">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title inertia>{{ config('app.name') }}</title>
        <script>
            // Preferências de acessibilidade antes do primeiro desenho, para não piscar.
            try {
                const p = JSON.parse(localStorage.getItem('ava-preferencias') || '{}');
                const html = document.documentElement;
                if (p.escuro ?? matchMedia('(prefers-color-scheme: dark)').matches) html.classList.add('app-dark');
                if (p.contraste) html.classList.add('alto-contraste');
                if (p.espaco) html.classList.add('mais-espaco');
                if (p.links) html.classList.add('links-sublinhados');
                if (p.fonte && p.fonte !== 100) html.style.fontSize = p.fonte + '%';
            } catch (e) {}
        </script>
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @inertiaHead
    </head>
    <body>
        @inertia

        {{-- VLibras: tradução automática para Libras (Governo Federal) --}}
        <div vw class="enabled">
            <div vw-access-button class="active"></div>
            <div vw-plugin-wrapper><div class="vw-plugin-top-wrapper"></div></div>
        </div>
        <script src="https://vlibras.gov.br/app/vlibras-plugin.js" defer onload="new window.VLibras.Widget('https://vlibras.gov.br/app')"></script>
    </body>
</html>
