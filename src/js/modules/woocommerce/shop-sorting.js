document.addEventListener('alpine:init', () => {
    Alpine.data('shopSorting', () => ({
        open: false,
        selectEl: null,
        currentLabel: 'Νεότερα πρώτα',

        options: [
            { value: 'menu_order', label: 'Ανά προεπιλογή' },
            { value: 'date', label: 'Νεότερα πρώτα' },
            { value: 'popularity', label: 'Δημοφιλή' },
        ],

        init() {
            this.selectEl = document.querySelector('.woocommerce-ordering select');

            if (!this.selectEl) return;

            const current = this.selectEl.value;
            const found = this.options.find(o => o.value === current);
            if (found) this.currentLabel = found.label;
        },

        select(option) {
            this.currentLabel = option.label;
            this.open = false;

            if (!this.selectEl) return;

            this.selectEl.value = option.value;
            this.selectEl.dispatchEvent(new Event('change', { bubbles: true }));
        }
    }));
});
