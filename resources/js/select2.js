export function registerSelect2() {
    window.Alpine.data('select2', (config) => ({
        options: config.options ?? [],
        value: String(config.value ?? ''),
        placeholder: config.placeholder || 'Pilih opsi',
        searchPlaceholder: config.searchPlaceholder || 'Cari…',
        emptyText: config.emptyText || 'Data tidak ditemukan',
        allowClear: Boolean(config.allowClear),
        open: false,
        query: '',
        highlighted: 0,

        get selectedOption() {
            return this.options.find((opt) => String(opt.value) === String(this.value)) || null;
        },

        get displayLabel() {
            return this.selectedOption ? this.selectedOption.label : this.placeholder;
        },

        get filteredOptions() {
            const q = this.query.trim().toLowerCase();
            if (!q) return this.options;
            return this.options.filter((opt) => {
                const label = String(opt.label || '').toLowerCase();
                const sub = String(opt.sub || '').toLowerCase();
                return label.includes(q) || sub.includes(q);
            });
        },

        toggle() {
            if (this.open) {
                this.close();
            } else {
                this.openDropdown();
            }
        },

        openDropdown() {
            this.open = true;
            this.query = '';
            const idx = this.filteredOptions.findIndex((opt) => String(opt.value) === String(this.value));
            this.highlighted = idx >= 0 ? idx : 0;
            this.$nextTick(() => {
                this.$refs.searchInput?.focus();
            });
        },

        close() {
            this.open = false;
            this.query = '';
        },

        select(option) {
            this.value = String(option.value);
            this.close();
            this.$dispatch('select2-change', { value: this.value, option });
        },

        clear() {
            this.value = '';
            this.close();
            this.$dispatch('select2-change', { value: '', option: null });
        },

        moveHighlight(delta) {
            const list = this.filteredOptions;
            if (list.length === 0) return;
            this.highlighted = (this.highlighted + delta + list.length) % list.length;
        },

        selectHighlighted() {
            const list = this.filteredOptions;
            if (list[this.highlighted]) {
                this.select(list[this.highlighted]);
            }
        },
    }));
}
