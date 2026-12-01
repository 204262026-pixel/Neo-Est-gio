document.querySelectorAll('.menu-toggle').forEach((botao) => {
    const menu = document.getElementById(botao.getAttribute('aria-controls'));

    if (!menu) {
        return;
    }

    botao.addEventListener('click', () => {
        const aberto = menu.classList.toggle('menu-aberto');
        botao.setAttribute('aria-expanded', String(aberto));
    });

    menu.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => {
            menu.classList.remove('menu-aberto');
            botao.setAttribute('aria-expanded', 'false');
        });
    });

    const elementosRevelados = document.querySelectorAll('[data-reveal]');

    if (elementosRevelados.length > 0) {
        document.documentElement.classList.add('reveal-ready');

        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) {
            elementosRevelados.forEach((elemento) => elemento.classList.add('is-visible'));
        } else {
            const observador = new IntersectionObserver((entradas, instancia) => {
                entradas.forEach((entrada) => {
                    if (entrada.isIntersecting) {
                        entrada.target.classList.add('is-visible');
                        instancia.unobserve(entrada.target);
                    }
                });
            }, { threshold: 0.12, rootMargin: '0px 0px -32px 0px' });

            elementosRevelados.forEach((elemento) => observador.observe(elemento));
        }
    }
});
