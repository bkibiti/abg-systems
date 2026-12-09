import { CategoryScale, Chart, Legend, LinearScale, LineController, LineElement, PointElement, Tooltip } from 'chart.js';

Chart.register(LineController, LineElement, PointElement, CategoryScale, LinearScale, Tooltip, Legend);

const rootStyles = getComputedStyle(document.documentElement);
const cssVar = (name, fallback) => rootStyles.getPropertyValue(name).trim() || fallback;

const colors = {
    sales: cssVar('--abg-sales', '#1A6FA0'),
    expenses: cssVar('--abg-expense', '#E0874E'),
    profit: cssVar('--abg-profit', '#0AAC23'),
    negative: cssVar('--abg-negative', '#B42318'),
    grid: '#EFEBE2',
    axisText: cssVar('--abg-muted', '#5C5C5C'),
};

function formatFullAmount(value) {
    const sign = value < 0 ? '-' : '';

    return `${sign}TZS ${Math.round(Math.abs(value)).toLocaleString('en-US')}`;
}

/** 12,340,000 -> "12.3M", 450,000 -> "450K" */
function formatCompactAmount(value) {
    const sign = value < 0 ? '-' : '';
    const absolute = Math.abs(value);

    if (absolute >= 1000000) {
        return `${sign}${Math.round(absolute / 100000) / 10}M`;
    }
    if (absolute >= 1000) {
        return `${sign}${Math.round(absolute / 1000)}K`;
    }

    return `${sign}${Math.round(absolute)}`;
}

/** "#2F6B8A" + 0.08 -> "rgba(47, 107, 138, 0.08)" */
function withAlpha(hex, alpha) {
    const value = hex.replace('#', '');
    const [red, green, blue] = [0, 2, 4].map((start) => parseInt(value.slice(start, start + 2), 16));

    return `rgba(${red}, ${green}, ${blue}, ${alpha})`;
}

const lineStyle = (color) => ({
    borderColor: color,
    borderWidth: 2,
    tension: 0.3,
    pointRadius: 0,
    pointHoverRadius: 6,
    pointBackgroundColor: '#FFFFFF',
    pointBorderColor: color,
    pointBorderWidth: 2,
    pointHoverBackgroundColor: '#FFFFFF',
    pointHoverBorderColor: color,
    fill: false,
});

/**
 * Shades the gap between the Sales (dataset 0) and Expenses (dataset 1) lines: a profit-colour
 * wash for months where sales led, a loss-colour wash where expenses led. Drawn before the
 * datasets so the two lines stay crisp on top.
 */
const marginBandPlugin = {
    id: 'marginBand',
    beforeDatasetsDraw(chart) {
        const { ctx } = chart;
        const salesPoints = chart.getDatasetMeta(0).data;
        const expensePoints = chart.getDatasetMeta(1).data;
        const sales = chart.data.datasets[0].data;
        const expenses = chart.data.datasets[1].data;
        if (!salesPoints || !expensePoints) {
            return;
        }

        for (let i = 0; i < salesPoints.length - 1; i++) {
            const salesStart = salesPoints[i];
            const salesEnd = salesPoints[i + 1];
            const expenseStart = expensePoints[i];
            const expenseEnd = expensePoints[i + 1];
            if (!salesStart || !salesEnd || !expenseStart || !expenseEnd) {
                continue;
            }

            const isProfit = (sales[i] - expenses[i]) + (sales[i + 1] - expenses[i + 1]) >= 0;

            ctx.save();
            ctx.beginPath();
            ctx.moveTo(salesStart.x, salesStart.y);
            ctx.lineTo(salesEnd.x, salesEnd.y);
            ctx.lineTo(expenseEnd.x, expenseEnd.y);
            ctx.lineTo(expenseStart.x, expenseStart.y);
            ctx.closePath();
            ctx.fillStyle = isProfit ? withAlpha(colors.profit, 0.14) : withAlpha(colors.negative, 0.12);
            ctx.fill();
            ctx.restore();
        }
    },
};

/** A ringed dot on the latest month of each line, so "where things stand right now" doesn't need the x-axis. */
const endMarkerPlugin = {
    id: 'endMarker',
    afterDatasetsDraw(chart) {
        const { ctx } = chart;

        [0, 1].forEach((datasetIndex) => {
            const points = chart.getDatasetMeta(datasetIndex).data;
            const last = points[points.length - 1];
            if (!last) {
                return;
            }

            ctx.save();
            ctx.beginPath();
            ctx.arc(last.x, last.y, 6, 0, Math.PI * 2);
            ctx.fillStyle = datasetIndex === 0 ? colors.sales : colors.expenses;
            ctx.fill();
            ctx.lineWidth = 2;
            ctx.strokeStyle = '#FFFFFF';
            ctx.stroke();
            ctx.restore();
        });
    },
};

const canvas = document.getElementById('sales-expenses-chart');
const dataElement = document.getElementById('sales-expenses-data');
const tooltipEl = document.getElementById('sales-expenses-tooltip');

if (canvas && dataElement) {
    const months = JSON.parse(dataElement.textContent);
    const labels = months.map((month) => month.label);
    const sales = months.map((month) => Number(month.total) || 0);
    const expenses = months.map((month) => Number(month.expenses) || 0);
    const net = sales.map((amount, index) => amount - expenses[index]);

    const chart = new Chart(canvas, {
        type: 'line',
        data: {
            labels,
            datasets: [
                { label: 'Sales', data: sales, ...lineStyle(colors.sales) },
                { label: 'Expenses', data: expenses, ...lineStyle(colors.expenses), borderDash: [6, 4] },
            ],
        },
        plugins: [marginBandPlugin, endMarkerPlugin],
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { color: colors.axisText, font: { family: 'Archivo' } },
                },
                y: {
                    beginAtZero: true,
                    grid: { color: colors.grid },
                    ticks: {
                        color: colors.axisText,
                        font: { family: 'Archivo' },
                        callback: (value) => formatCompactAmount(value),
                    },
                },
            },
            plugins: {
                legend: {
                    position: 'top',
                    align: 'start',
                    // A short line sample in the legend, so the dashed Expenses line is recognisable there too
                    labels: {
                        usePointStyle: true,
                        pointStyle: 'line',
                        pointStyleWidth: 28,
                        color: colors.axisText,
                        font: { family: 'Archivo' },
                    },
                },
                // Replaced by the custom tooltip below, which adds the computed Net.
                tooltip: { enabled: false },
            },
            onHover(event, elements) {
                if (!tooltipEl) {
                    return;
                }
                if (!elements.length) {
                    tooltipEl.style.opacity = 0;

                    return;
                }

                const index = elements[0].index;
                const netAmount = net[index];
                const netClass = netAmount >= 0 ? 'sec-tt-net-pos' : 'sec-tt-net-neg';
                const netWord = netAmount >= 0 ? 'Profit' : 'Loss';

                tooltipEl.innerHTML = `
                    <div class="sec-tt-month">${labels[index]}</div>
                    <div class="sec-tt-row"><span class="sec-tt-key"><span class="sec-tt-line" style="border-color:${colors.sales}"></span>Sales</span><span class="sec-tt-val">${formatFullAmount(sales[index])}</span></div>
                    <div class="sec-tt-row"><span class="sec-tt-key"><span class="sec-tt-line sec-tt-dashed" style="border-color:${colors.expenses}"></span>Expenses</span><span class="sec-tt-val">${formatFullAmount(expenses[index])}</span></div>
                    <hr>
                    <div class="sec-tt-row"><span class="sec-tt-key">${netWord}</span><span class="sec-tt-val ${netClass}">${formatFullAmount(netAmount)}</span></div>
                `;

                const point = elements[0].element;
                const chartArea = chart.chartArea;
                let left = point.x + 14;
                if (left + 180 > chartArea.right) {
                    left = point.x - 194;
                }
                tooltipEl.style.left = `${left}px`;
                tooltipEl.style.top = `${point.y - 10}px`;
                tooltipEl.style.opacity = 1;
            },
        },
    });

    canvas.addEventListener('mouseleave', () => {
        if (tooltipEl) {
            tooltipEl.style.opacity = 0;
        }
    });

    const tableBody = document.getElementById('sales-expenses-table-body');
    if (tableBody) {
        labels.forEach((label, index) => {
            const row = document.createElement('tr');
            const netClass = net[index] >= 0 ? 'net-pos' : 'net-neg';
            const monthCell = document.createElement('td');
            monthCell.textContent = label;
            const salesCell = document.createElement('td');
            salesCell.textContent = formatFullAmount(sales[index]);
            const expensesCell = document.createElement('td');
            expensesCell.textContent = formatFullAmount(expenses[index]);
            const netCell = document.createElement('td');
            netCell.className = netClass;
            netCell.textContent = formatFullAmount(net[index]);

            row.append(monthCell, salesCell, expensesCell, netCell);
            tableBody.appendChild(row);
        });
    }

    const tableToggle = document.getElementById('sales-expenses-table-toggle');
    const tableIcon = document.getElementById('sales-expenses-table-icon');
    const table = document.getElementById('sales-expenses-table');
    if (tableToggle && table) {
        tableToggle.addEventListener('click', () => {
            const open = table.classList.toggle('open');
            tableToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            tableIcon.textContent = open ? '▾' : '▸';
            tableToggle.lastChild.textContent = open ? ' Hide table' : ' View as table';
        });
    }
}
