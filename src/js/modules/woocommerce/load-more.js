export function initLoadMoreProducts() {

    // 1. EVENT DELEGATION: Ακούμε στο document για να μην "χάνεται" το κουμπί μετά τα φίλτρα
    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('.rv-load-more');
        if (!btn) return;

        e.preventDefault(); // 🔥 Σταματάει το URL jump (#)

        const container = btn.closest('.rv-load-more-wrap');
        const dataEl = container.querySelector('.rv-load-more-data');
        const grid = document.querySelector('.products');

        if (!dataEl || !grid || btn.classList.contains('is-loading')) return;

        let page = parseInt(grid.dataset.page || '1', 10);
        const max = parseInt(dataEl.dataset.max, 10);

        page++;

        btn.classList.add('is-loading');
        btn.setAttribute('aria-busy', 'true');

        const formData = new FormData();
        const query = JSON.parse(dataEl.dataset.query);

        formData.append('action', 'rv_load_more_products');
        formData.append('nonce', rv_globals.nonce);
        formData.append('page', page);
        formData.append('query', JSON.stringify(query));

        try {
            const res = await fetch(rv_globals.ajaxurl, {
                method: 'POST',
                body: formData,
            });

            const html = await res.text();

            if (html.trim()) {
                const prevCount = grid.querySelectorAll('.rv-product-card').length;

                grid.insertAdjacentHTML('beforeend', html);
                grid.dataset.page = page;

                // Ενημέρωση result count (προαιρετικό)
                const resultCountEl = document.getElementById('rv-result-count');
                if (resultCountEl) {
                    const total = parseInt(dataEl.dataset.total, 10);
                    const shown = grid.querySelectorAll('.rv-product-card').length;
                    resultCountEl.textContent = `Showing 1–${shown} of ${total} results`;
                }

                // GSAP Animation
                const cards = grid.querySelectorAll('.rv-product-card');
                const newCards = Array.from(cards).slice(prevCount);

                gsap.fromTo(newCards,
                    { autoAlpha: 0, y: 30 },
                    { autoAlpha: 1, y: 0, duration: 0.6, ease: 'power3.out', stagger: 0.08, clearProps: 'all' }
                );

                if (window.__lenis__) window.__lenis__.resize();
            }

            // Αν φτάσαμε στο τέλος, σβήσε το wrapper
            if (page >= max) {
                container.remove();
            }

        } catch (err) {
            console.error("Load more failed:", err);
        } finally {
            btn.classList.remove('is-loading');
            btn.removeAttribute('aria-busy');
        }
    });

    // 2. YITH HOOK: Όταν ο χρήστης αλλάζει φίλτρο, μηδενίζουμε το pagination στο grid
    // Χρησιμοποιούμε jQuery γιατί το YITH εκπέμπει jQuery events
    if (typeof jQuery !== 'undefined') {
        jQuery(document).on('yith-wcan-ajax-filtered', function() {
            const grid = document.querySelector('.products');
            if (grid) {
                grid.dataset.page = '1';
            }
        });
    }

    // 3. BACK TO LIST: remember scroll + loaded pages when opening a product, restore on return
    const KEY = 'rv_list_state';
    document.addEventListener('click', (e) => {
        if (!e.target.closest('.products .rv-product-card a')) return;
        const grid = document.querySelector('.products');
        sessionStorage.setItem(KEY, JSON.stringify({
            url: location.href,
            y: window.scrollY,
            page: parseInt(grid?.dataset.page || '1', 10),
        }));
    });

    const saved = JSON.parse(sessionStorage.getItem(KEY) || 'null');
    sessionStorage.removeItem(KEY);
    const nav = performance.getEntriesByType('navigation')[0];
    if (saved && saved.url === location.href && nav?.type === 'back_forward') {
        history.scrollRestoration = 'manual';
        const restore = async () => {
            const grid = document.querySelector('.products');
            // shortcut: re-clicks "load more" until the old page count is back, 8 tries max per page
            while (grid && parseInt(grid.dataset.page || '1', 10) < saved.page) {
                const btn = document.querySelector('.rv-load-more');
                if (!btn) break;
                const before = parseInt(grid.dataset.page || '1', 10);
                btn.click();
                for (let i = 0; i < 80 && parseInt(grid.dataset.page || '1', 10) === before; i++) {
                    await new Promise((r) => setTimeout(r, 100));
                }
                if (parseInt(grid.dataset.page || '1', 10) === before) break;
            }
            if (window.__lenis__) window.__lenis__.scrollTo(saved.y, { immediate: true });
            else window.scrollTo(0, saved.y);
        };
        window.addEventListener('load', () => setTimeout(restore, 300));
    }
}