import './charts';
import Alpine from 'alpinejs';

// Browsers may restore pages from the back/forward cache without asking the
// server. Force a fresh request so a post-logout protected page cannot be
// shown again and a stale login form receives the current CSRF token.
window.addEventListener('pageshow', (event) => {
    if (event.persisted) {
        window.location.reload();
    }
});

// Debounced farmer autocomplete used by the intervention forms.
// Queries are 2+ characters, hit the dedicated JSON endpoint, and
// never load the full farmer table into a <select>.
window.farmerSearch = (initialId, initialLabel) => ({
    query: initialLabel || '',
    selectedId: initialId || '',
    selectedLabel: initialLabel || '',
    results: [],
    open: false,
    showNoResults: false,
    _timer: null,

    search() {
        clearTimeout(this._timer);
        const q = this.query.trim();

        if (q.length < 2) {
            this.results = [];
            this.showNoResults = false;
            return;
        }

        this._timer = setTimeout(async () => {
            try {
                const res = await fetch(
                    `/interventions/farmers/search?q=${encodeURIComponent(q)}`
                );
                const data = await res.json();
                this.results = data.results;
                this.showNoResults = this.results.length === 0;
                this.open = true;
            } catch (e) {
                this.results = [];
            }
        }, 250);
    },

    select(f) {
        this.selectedId = f.id;
        this.selectedLabel = f.name;
        this.query = f.name;
        this.results = [];
        this.open = false;
        this.showNoResults = false;
    },

    clear() {
        this.selectedId = '';
        this.selectedLabel = '';
        this.query = '';
        this.results = [];
        this.showNoResults = false;
    },
});

// Farmer Records action toolbar: row selection, column visibility, export and
// bulk actions. Column preferences survive reloads in localStorage.
window.farmerRecordsToolbar = (config) => ({
    selected: [],
    selectAllMatching: false,
    pageIds: Array.isArray(config.pageIds) ? config.pageIds.map(Number) : [],
    matchingTotal: Number(config.matchingTotal || 0),
    columnsOpen: false,
    showArchived: Boolean(config.showArchived),
    canDelete: Boolean(config.canDelete),
    archiveUrl: config.showArchived ? config.restoreUrl : config.archiveUrl,
    deleteUrl: config.deleteUrl,
    allColumns: [
        { key: 'no', label: 'No.' },
        { key: 'first_name', label: 'First Name' },
        { key: 'middle_name', label: 'Middle Name' },
        { key: 'last_name', label: 'Last Name' },
        { key: 'rsbsa_number', label: 'RSBSA No.' },
        { key: 'barangay', label: 'Farmer Address' },
        { key: 'farm_location', label: 'Farm Address' },
        { key: 'birthdate', label: 'Birthdate' },
        { key: 'farm_area', label: 'Farm Area' },
        { key: 'geotag', label: 'Geotag' },
    ],
    visibleColumns: [],

    init() {
        const fallback = this.allColumns.map((column) => column.key);

        try {
            const saved = JSON.parse(localStorage.getItem('farmer-records-columns') || 'null');
            this.visibleColumns = Array.isArray(saved)
                ? saved.filter((key) => fallback.includes(key))
                : fallback;
        } catch (error) {
            this.visibleColumns = fallback;
        }

        if (this.visibleColumns.length === 0) {
            this.visibleColumns = fallback;
        }

        this.syncHeader();
        this.$watch('selected', () => {
            if (this.selectAllMatching) return;
            this.syncHeader();
        });
    },

    get pageAllSelected() {
        return this.pageIds.length > 0
            && this.pageIds.every((id) => this.selected.includes(id));
    },

    get someSelected() {
        if (this.selectAllMatching) return false;
        return this.selected.length > 0 && !this.pageAllSelected;
    },

    get selectedCount() {
        return this.selectAllMatching ? this.matchingTotal : this.selected.length;
    },

    get hasSelection() {
        return this.selectAllMatching ? this.matchingTotal > 0 : this.selected.length > 0;
    },

    get canEdit() {
        return !this.selectAllMatching && this.selected.length === 1;
    },

    get archiveLabel() {
        return config.showArchived ? 'Restore' : 'Archive';
    },

    syncHeader() {
        if (this.$refs.selectAll) {
            this.$refs.selectAll.indeterminate = this.someSelected;
        }
    },

    toggleAll(event) {
        this.selectAllMatching = false;
        this.selected = event.target.checked ? [...this.pageIds] : [];
        this.syncHeader();
    },

    toggleRow(id, checked) {
        if (this.selectAllMatching) {
            this.selectAllMatching = false;
            this.selected = checked ? [id] : [];
            this.syncHeader();
            return;
        }

        const idx = this.selected.indexOf(id);
        if (checked && idx === -1) this.selected.push(id);
        if (!checked && idx !== -1) this.selected.splice(idx, 1);
        this.syncHeader();
    },

    selectAllMatchingRecords() {
        this.selectAllMatching = true;
        this.selected = [];
        if (this.$refs.selectAll) this.$refs.selectAll.indeterminate = false;
    },

    clearSelection() {
        this.selectAllMatching = false;
        this.selected = [];
        this.syncHeader();
    },

    isVisible(key) {
        return this.visibleColumns.includes(key);
    },

    toggleColumn(key) {
        const index = this.visibleColumns.indexOf(key);

        if (index === -1) {
            this.visibleColumns.push(key);
        } else {
            this.visibleColumns.splice(index, 1);
        }

        this.persistColumns();
    },

    showAllColumns() {
        this.visibleColumns = this.allColumns.map((column) => column.key);
        this.persistColumns();
    },

    persistColumns() {
        try {
            localStorage.setItem(
                'farmer-records-columns',
                JSON.stringify(this.visibleColumns)
            );
        } catch (error) {
            // Storage can be unavailable in private browsing; visibility still works.
        }
    },

    editSelected() {
        if (!this.canEdit) {
            return;
        }

        window.location.href = config.editUrl.replace('__ID__', this.selected[0]);
    },

    exportSelected() {
        const params = new URLSearchParams(window.location.search);
        params.delete('page');
        params.delete('ids');
        params.delete('ids[]');
        params.delete('select_all_matching');

        if (this.selectAllMatching) {
            params.set('select_all_matching', '1');
        } else {
            this.selected.forEach((id) => params.append('ids[]', id));
        }

        const query = params.toString();
        window.location.href = config.exportUrl + (query ? '?' + query : '');
    },

    prepareBulkForm(form) {
        if (!form) return;
        form.querySelectorAll('input[data-bulk-generated="1"]').forEach((el) => el.remove());

        if (this.selectAllMatching) {
            const flag = document.createElement('input');
            flag.type = 'hidden';
            flag.name = 'select_all_matching';
            flag.value = '1';
            flag.dataset.bulkGenerated = '1';
            form.appendChild(flag);

            ['search', 'barangay_id', 'sex', 'duplicate', 'archived'].forEach((key) => {
                const value = new URLSearchParams(window.location.search).get(key);
                if (value !== null && value !== '') {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = key;
                    input.value = value;
                    input.dataset.bulkGenerated = '1';
                    form.appendChild(input);
                }
            });
            return;
        }

        this.selected.forEach((id) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'ids[]';
            input.value = String(id);
            input.dataset.bulkGenerated = '1';
            form.appendChild(input);
        });
    },

    confirmArchive() {
        if (!this.hasSelection) return;
        this.prepareBulkForm(this.$refs.archiveForm);

        const restoring = config.showArchived;
        const count = this.selectedCount;

        this.$dispatch('open-delete-modal', {
            form: this.$refs.archiveForm,
            title: restoring ? `Restore ${count} Farmer(s)?` : `Archive ${count} Farmer(s)?`,
            message: restoring
                ? `${count} selected farmer record(s) will return to the active registry.`
                : `${count} selected farmer record(s) will be hidden from the active registry. Their data is kept and can be restored later.`,
            confirmLabel: restoring ? 'Restore Records' : 'Archive Records',
            confirmButtonClass: restoring
                ? 'bg-emerald-600 hover:bg-emerald-700 focus:ring-emerald-500'
                : 'bg-amber-600 hover:bg-amber-700 focus:ring-amber-500',
            iconClass: restoring
                ? 'bg-emerald-100 text-emerald-600'
                : 'bg-amber-100 text-amber-600',
        });
    },

    confirmDelete() {
        if (!this.hasSelection || !config.canDelete) return;
        this.prepareBulkForm(this.$refs.deleteForm);

        const count = this.selectedCount;

        this.$dispatch('open-delete-modal', {
            form: this.$refs.deleteForm,
            title: `Move ${count} Farmer(s) to Trash?`,
            message: `${count} selected farmer record(s) will be moved to the Trash and permanently deleted after 30 days. Complaints, interventions, and historical records are preserved by existing safeguards.`,
            confirmLabel: 'Move to Trash',
        });
    },
});

window.Alpine = Alpine;
Alpine.start();