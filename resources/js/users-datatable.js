export function registerUsersDataTable() {
    window.Alpine.data('usersDataTable', (config) => ({
        endpoint: config.endpoint,
        csrf: config.csrf,
        search: config.initialSearch || '',
        role: config.initialRole || '',
        status: config.initialStatus || '',
        length: 10,
        page: 1,
        sortBy: 'id',
        sortDir: 'desc',
        draw: 0,
        loading: true,
        error: '',
        notice: '',
        noticeType: 'success',
        rows: [],
        recordsTotal: config.summary?.total ?? 0,
        recordsFiltered: config.summary?.total ?? 0,
        summary: config.summary ?? { total: 0, admins: 0, officers: 0, customers: 0 },
        togglingId: null,
        searchTimer: null,
        controller: null,

        init() {
            this.fetchData();
        },

        get totalPages() {
            return Math.max(1, Math.ceil(this.recordsFiltered / this.length));
        },

        get rangeStart() {
            if (this.recordsFiltered === 0) return 0;
            return (this.page - 1) * this.length + 1;
        },

        get rangeEnd() {
            return Math.min(this.page * this.length, this.recordsFiltered);
        },

        get pageNumbers() {
            const total = this.totalPages;
            const current = this.page;
            const pages = [];
            const start = Math.max(1, current - 2);
            const end = Math.min(total, start + 4);
            for (let i = Math.max(1, end - 4); i <= end; i++) {
                pages.push(i);
            }
            return pages;
        },

        get hasActiveFilters() {
            return this.search.trim() !== '' || this.role !== '' || this.status !== '';
        },

        onSearchInput() {
            window.clearTimeout(this.searchTimer);
            this.searchTimer = window.setTimeout(() => {
                this.page = 1;
                this.fetchData();
            }, 280);
        },

        applyFilter() {
            this.page = 1;
            this.fetchData();
        },

        filterByRole(roleValue) {
            this.role = roleValue;
            this.page = 1;
            this.fetchData();
        },

        resetFilters() {
            this.search = '';
            this.role = '';
            this.status = '';
            this.page = 1;
            this.fetchData();
        },

        changeLength() {
            this.page = 1;
            this.fetchData();
        },

        sort(column) {
            if (this.sortBy === column) {
                this.sortDir = this.sortDir === 'asc' ? 'desc' : 'asc';
            } else {
                this.sortBy = column;
                this.sortDir = column === 'created_at' || column === 'id' ? 'desc' : 'asc';
            }
            this.page = 1;
            this.fetchData();
        },

        goToPage(target) {
            const next = Math.min(Math.max(1, target), this.totalPages);
            if (next === this.page) return;
            this.page = next;
            this.fetchData();
        },

        async fetchData() {
            if (this.controller) {
                this.controller.abort();
            }
            this.controller = new AbortController();
            this.loading = true;
            this.error = '';

            const currentDraw = ++this.draw;
            const params = new URLSearchParams({
                draw: String(currentDraw),
                start: String((this.page - 1) * this.length),
                length: String(this.length),
                sort_by: this.sortBy,
                sort_dir: this.sortDir,
            });

            if (this.search.trim() !== '') params.set('search', this.search.trim());
            if (this.role !== '') params.set('role', this.role);
            if (this.status !== '') params.set('status', this.status);

            try {
                const response = await fetch(`${this.endpoint}?${params.toString()}`, {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    signal: this.controller.signal,
                });

                if (response.status === 401 || response.status === 419) {
                    window.location.href = '/masuk';
                    return;
                }
                if (!response.ok) {
                    throw new Error('Gagal memuat data pengguna dari server.');
                }

                const payload = await response.json();
                if (payload.draw !== currentDraw) return;

                this.rows = payload.data ?? [];
                this.recordsTotal = payload.recordsTotal ?? 0;
                this.recordsFiltered = payload.recordsFiltered ?? 0;
                if (payload.summary) {
                    this.summary = payload.summary;
                }
            } catch (err) {
                if (err.name !== 'AbortError') {
                    this.error = 'Gagal memuat data pengguna. Coba muat ulang.';
                }
            } finally {
                if (this.draw === currentDraw) {
                    this.loading = false;
                }
            }
        },

        async toggleStatus(row) {
            if (row.is_self || this.togglingId !== null) return;
            this.togglingId = row.id;
            this.notice = '';

            try {
                const response = await fetch(row.toggle_url, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': this.csrf,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                const payload = await response.json();
                this.noticeType = response.ok ? 'success' : 'notice';
                this.notice = payload.message || (response.ok ? 'Status akun diperbarui.' : 'Gagal memperbarui status.');
                if (response.ok) {
                    await this.fetchData();
                }
            } catch {
                this.noticeType = 'notice';
                this.notice = 'Koneksi terputus saat mengubah status akun.';
            } finally {
                this.togglingId = null;
            }
        },
    }));
}
