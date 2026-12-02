// Chart.js bootstrap + shared presentation defaults.
// Only visual defaults live here — no data transformation, no fetching.
import { Chart, registerables } from 'chart.js';
Chart.register(...registerables);

const FONT = "'Poppins', 'Figtree', ui-sans-serif, system-ui, sans-serif";
const TICK = '#6B7280';
const GRID = '#E5E7EB';

// Dashboard theme tokens (mirrors tailwind.config.js).
Chart.defaults.font.family = FONT;
Chart.defaults.font.size = 11;
Chart.defaults.color = TICK;
Chart.defaults.borderColor = GRID;

Chart.defaults.plugins.legend.labels.usePointStyle = true;
Chart.defaults.plugins.legend.labels.boxWidth = 8;
Chart.defaults.plugins.legend.labels.boxHeight = 8;
Chart.defaults.plugins.legend.labels.padding = 14;

Chart.defaults.plugins.tooltip.backgroundColor = '#111827';
Chart.defaults.plugins.tooltip.titleColor = '#F9FAFB';
Chart.defaults.plugins.tooltip.bodyColor = '#E5E7EB';
Chart.defaults.plugins.tooltip.padding = 10;
Chart.defaults.plugins.tooltip.cornerRadius = 8;
Chart.defaults.plugins.tooltip.displayColors = true;
Chart.defaults.plugins.tooltip.boxPadding = 4;

Chart.defaults.maintainAspectRatio = false;
Chart.defaults.responsive = true;
Chart.defaults.animation.duration = 550;
Chart.defaults.elements.bar.borderSkipped = false;
Chart.defaults.elements.point.hitRadius = 12;

// Make Chart available globally for Blade views
window.Chart = Chart;
if (typeof window !== 'undefined') {
    window.dispatchEvent(new CustomEvent('chartjs-ready', { detail: Chart }));
}
