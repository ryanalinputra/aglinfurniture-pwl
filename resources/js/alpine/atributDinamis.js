export default function atributDinamis(kategoriMap = {}, initialKategoriId = '', initialValues = {}) {
    return {
        kategoriMap,
        selectedKategori: initialKategoriId !== null && initialKategoriId !== undefined ? String(initialKategoriId) : '',
        values: {
            1: initialValues[1] ?? '',
            2: initialValues[2] ?? '',
            3: initialValues[3] ?? '',
        },

        get activeLabels() {
            const labels = this.kategoriMap[this.selectedKategori] || this.kategoriMap[Number(this.selectedKategori)];
            return labels || { 1: null, 2: null, 3: null };
        },

        hasLabel(slot) {
            const label = this.activeLabels[slot];
            return typeof label === 'string' && label.trim().length > 0;
        },

        labelFor(slot) {
            return this.activeLabels[slot] || '';
        },

        hasAnyAttribute() {
            return this.hasLabel(1) || this.hasLabel(2) || this.hasLabel(3);
        },

        onKategoriChange() {
            [1, 2, 3].forEach((slot) => {
                if (!this.hasLabel(slot)) {
                    this.values[slot] = '';
                }
            });
        },
    };
}
