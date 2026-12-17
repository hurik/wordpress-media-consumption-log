/*
 Media Consumption Log, Copyright (C) 2014-2026 Andreas Giemza <andreas@giemza.net>
 GPLv2 or later, see license.txt
 */

// Back to top button (MclHtml::back_to_top), visible after scrolling down a bit
(() => {
    const init = () => {
        const button = document.querySelector('.mcl_css_back_to_top');

        if (!button) {
            return;
        }

        const update = () => button.classList.toggle('mcl_css_visible', window.scrollY > 200);

        window.addEventListener('scroll', update, {passive: true});
        button.addEventListener('click', () => window.scrollTo(0, 0));
        update();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
