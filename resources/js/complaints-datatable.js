export function registerComplaintsDataTable() {
    window.Alpine.data('complaintsDataTable', (config) => ({
        endpoint: config.endpoint,
        search: config.initialSearch || '',
        status: config.initialStatus || '',
        district: config.initialDistrict || '',
        tab: config.initialTab || 'aktif',
        length: 10,
        page: 1,
        sortBy: config.defaultSortBy || 'created_at',
        sortDir: 'desc',
        draw: 1,
        loading: false,
        error: '',
        rows: config.initialPayload?.data ?? [],
        recordsTotal: config.initialPayload?.recordsTotal ?? 0,
        recordsFiltered: config.initialPayload?.recordsFiltered ?? 0,
        summary: config.initialPayload?.summary ?? {},
        searchTimer: null,
        controller: null,
        progressOpen: false,
        progressLoading: false,
        progressError: '',
        progressData: null,
        progressController: null,

        async openProgress(row) {
            if (!row?.progress_url) return;
            if (this.progressController) {
                this.progressController.abort();
            }
            this.progressController = new AbortController();
            this.progressOpen = true;
            this.progressLoading = true;
            this.progressError = '';
            this.progressData = {
                reference: row.reference,
                disturbance_type: row.disturbance_type,
                district_name: row.district_name,
                status: row.status,
                status_label: row.status_label,
                stage_label: row.stage_label,
                progress_percent: 0,
                show_url: row.show_url,
                milestones: [],
                events: [],
            };

            try {
                const response = await fetch(row.progress_url, {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    signal: this.progressController.signal,
                });

                if (response.status === 401 || response.status === 419) {
                    window.location.href = '/masuk';
                    return;
                }
                if (!response.ok) {
                    throw new Error('Gagal memuat timeline progress.');
                }

                this.progressData = await response.json();
            } catch (err) {
                if (err.name !== 'AbortError') {
                    this.progressError = 'Gagal memuat riwayat progress. Silakan coba lagi.';
                }
            } finally {
                this.progressLoading = false;
            }
        },

        closeProgress() {
            this.progressOpen = false;
            if (this.progressController) {
                this.progressController.abort();
            }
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
            return this.search.trim() !== '' || this.status !== '' || this.district !== '';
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

        filterByStatus(statusValue) {
            this.status = statusValue;
            this.page = 1;
            this.fetchData();
        },

        switchTab(nextTab) {
            if (this.tab === nextTab) return;
            this.tab = nextTab;
            this.page = 1;
            this.fetchData();
        },

        resetFilters() {
            this.search = '';
            this.status = '';
            this.district = '';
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
                this.sortDir = column === 'created_at' || column === 'assigned_at' ? 'desc' : 'asc';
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
            if (this.status !== '') params.set('status', this.status);
            if (this.district !== '') params.set('district', this.district);
            if (config.useTabs) params.set('tab', this.tab);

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
                    throw new Error('Gagal memuat data dari server.');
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
                    this.error = 'Gagal memuat data. Coba muat ulang.';
                }
            } finally {
                if (this.draw === currentDraw) {
                    this.loading = false;
                }
            }
        },
    }));
}
