import Alpine from 'alpinejs';
import { BarController, BarElement, CategoryScale, Chart, LinearScale, Tooltip } from 'chart.js';

Chart.register(BarController, BarElement, CategoryScale, LinearScale, Tooltip);

/** The 3-step listing form (UC-09). The server validates everything again. */
Alpine.data('listingForm', (config) => ({
    step: config.step,
    vehicles: config.vehicles,
    selected: config.selected,
    pick: { make: '', model: '', year: '', engine: '', trim: '', fuel: '' },
    previews: [],
    removed: config.removed,
    photoError: '',
    missing: {},

    order: ['make', 'model', 'year', 'engine', 'trim', 'fuel'],

    // Only combinations that exist in the reference data can be chosen.
    matching(upTo) {
        return this.vehicles.filter((v) => this.order.slice(0, upTo).every((key) => v[key] === this.pick[key]));
    },
    options(key) {
        const index = this.order.indexOf(key);
        const rows = this.matching(index);
        return [...new Map(rows.map((v) => [v[key], key === 'fuel' ? v.fuelLabel : v[key]])).entries()]
            .map(([value, label]) => ({ value, label }));
    },
    choose(key, value) {
        this.pick[key] = value;
        this.order.slice(this.order.indexOf(key) + 1).forEach((later) => (this.pick[later] = ''));
    },
    get chosen() {
        return this.pick.fuel ? this.matching(this.order.length)[0] : undefined;
    },
    addVehicle() {
        if (this.chosen && !this.selected.includes(this.chosen.id)) {
            this.selected.push(this.chosen.id);
        }
    },
    removeVehicle(id) {
        this.selected = this.selected.filter((other) => other !== id);
    },
    describe(id) {
        const v = this.vehicles.find((row) => row.id === id);
        return v ? `${v.make} ${v.model} ${v.year} ${v.engine} ${v.trim} · ${v.fuelLabel}` : id;
    },

    pickPhotos(event) {
        const files = [...event.target.files];
        const kept = config.existing - this.removed.length;
        this.photoError = '';
        if (files.some((f) => !['image/jpeg', 'image/png'].includes(f.type))) this.photoError = config.messages.type;
        else if (files.some((f) => f.size > config.maxBytes)) this.photoError = config.messages.size;
        else if (kept + files.length > config.maxPhotos) this.photoError = config.messages.count;
        if (this.photoError) event.target.value = '';
        this.previews = [...event.target.files].map((f) => ({ name: f.name, url: URL.createObjectURL(f) }));
    },

    next() {
        const fields = [...this.$refs['step' + this.step].querySelectorAll('[data-required]')];
        this.missing = Object.fromEntries(fields.filter((f) => !f.value.trim()).map((f) => [f.name, true]));
        if (Object.keys(this.missing).length) return;
        if (this.step === 2 && config.existing - this.removed.length + this.previews.length < 1) {
            this.photoError = config.messages.count;
            return;
        }
        this.step += 1;
    },
}));

window.Alpine = Alpine;
Alpine.start();

document.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
    const data = JSON.parse(canvas.dataset.chart);
    const rtl = document.documentElement.dir === 'rtl';
    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;

    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: data.labels,
            datasets: [{ label: data.label, data: data.values, backgroundColor: '#1c2026', borderRadius: 6, maxBarThickness: 48 }],
        },
        options: {
            maintainAspectRatio: false,
            animation: false,
            plugins: { tooltip: { rtl, textDirection: rtl ? 'rtl' : 'ltr' } },
            scales: {
                x: { reverse: rtl, grid: { display: false } },
                y: { position: rtl ? 'right' : 'left', beginAtZero: true, ticks: { precision: 0 } },
            },
        },
    });
});
