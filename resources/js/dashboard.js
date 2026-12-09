import { BarController, BarElement, CategoryScale, Chart, LinearScale, LineController, LineElement, PointElement, Tooltip } from 'chart.js';

Chart.register(BarController, BarElement, LineController, LineElement, PointElement, CategoryScale, LinearScale, Tooltip);

const rootStyles = getComputedStyle(document.documentElement);
const cssVar = (name, fallback) => rootStyles.getPropertyValue(name).trim() || fallback;

const colors = {
    sales: cssVar('--abg-sales', '#1A6FA0'),
    expenses: cssVar('--abg-expense', '#E0874E'),
    profit: cssVar('--abg-profit', '#0AAC23'),
    negative: cssVar('--abg-negative', '#B42318'),
    gold: cssVar('--abg-gold', '#C9A13F'),
    trend: cssVar('--abg-black', '#0B0B0B'),
    profitText: '#1D6B62',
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

/** Writes each month's net profit (green) or loss (red) under its month label. */
const netLabelsPlugin = {
    id: 'netLabels',
    afterDraw(chart) {
        const net = chart.options.plugins.netLabels?.values || [];
        const xScale = chart.scales.x;
        const { ctx } = chart;

        ctx.save();
        ctx.font = `700 ${chart.width < 400 ? 10 : 11}px Archivo, sans-serif`;
        ctx.textAlign = 'center';
        ctx.textBaseline = 'top';
        net.forEach((value, index) => {
            ctx.fillStyle = value >= 0 ? colors.profitText : colors.negative;
            ctx.fillText(`${value >= 0 ? '+' : ''}${formatCompactAmount(value)}`, xScale.getPixelForValue(index), xScale.bottom + 2);
        });
        ctx.restore();
    },
};

const canvas = document.getElementById('sales-expenses-chart');
const dataElement = document.getElementById('sales-expenses-data');
const tooltipEl = document.getElementById('sales-expenses-tooltip');

if (canvas && dataElement) {
    // Phones: 12 months of paired bars don't fit, so show the last 6 months only.
    const isPhone = window.matchMedia('(max-width: 575.98px)').matches;
    const allMonths = JSON.parse(dataElement.textContent);
    const months = isPhone ? allMonths.slice(-6) : allMonths;
    const rangeLabel = document.getElementById('sales-expenses-range');
    if (isPhone && rangeLabel) {
        rangeLabel.textContent = 'Last 6 months';
    }
    const labels = months.map((month) => month.label);
    const sales = months.map((month) => Number(month.total) || 0);
    const expenses = months.map((month) => Number(month.expenses) || 0);
    const net = sales.map((amount, index) => amount - expenses[index]);
    // 3-month average of sales, from the controller; null for the current (unfinished) month.
    const trend = months.map((month) => (month.trend === null || month.trend === undefined ? null : Number(month.trend)));
    const lastIndex = labels.length - 1;

    const chart = new Chart(canvas, {
        data: {
            labels,
            datasets: [
                {
                    type: 'line',
                    label: 'Sales trend',
                    data: trend,
                    borderColor: colors.trend,
                    borderWidth: 2.5,
                    tension: 0.3,
                    pointRadius: 3.5,
                    pointHoverRadius: 5,
                    pointBackgroundColor: '#FFFFFF',
                    pointBorderColor: colors.trend,
                    pointBorderWidth: 2,
                    spanGaps: false,
                    order: 0,
                },
                {
                    type: 'bar',
                    label: 'Sales',
                    data: sales,
                    // The current month is gold so "this month so far" stands out.
                    backgroundColor: sales.map((_, index) => (index === lastIndex ? colors.gold : colors.sales)),
                    borderRadius: 4,
                    maxBarThickness: 22,
                    categoryPercentage: 0.7,
                    order: 1,
                },
                {
                    type: 'bar',
                    label: 'Expenses',
                    data: expenses,
                    backgroundColor: colors.expenses,
                    borderRadius: 4,
                    maxBarThickness: 22,
                    categoryPercentage: 0.7,
                    order: 1,
                },
            ],
        },
        plugins: [netLabelsPlugin],
        options: {
            responsive: true,
            maintainAspectRatio: false,
            layout: { padding: { bottom: 18 } },
            interaction: { mode: 'index', intersect: false },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { color: colors.axisText, font: { family: 'Archivo', weight: '700' }, autoSkip: false, maxRotation: 0 },
                },
                y: {
                    beginAtZero: true,
                    grid: { color: colors.grid },
                    ticks: {
                        color: colors.axisText,
                        font: { family: 'Archivo' },
                        callback: (value) => formatCompactAmount(value),
                        maxTicksLimit: isPhone ? 5 : 8,
                    },
                },
            },
            plugins: {
                legend: { display: false },
                netLabels: { values: net },
                // Replaced by the custom tooltip below, which adds the computed Net and the trend.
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
                    <div class="sec-tt-row"><span class="sec-tt-key"><span class="sec-tt-line" style="border-color:${colors.expenses}"></span>Expenses</span><span class="sec-tt-val">${formatFullAmount(expenses[index])}</span></div>
                    <hr>
                    <div class="sec-tt-row"><span class="sec-tt-key">${netWord}</span><span class="sec-tt-val ${netClass}">${formatFullAmount(netAmount)}</span></div>
                    ${trend[index] === null ? '' : `<div class="sec-tt-row"><span class="sec-tt-key">Sales trend</span><span class="sec-tt-val">${formatFullAmount(trend[index])}</span></div>`}
                `;

                const x = chart.scales.x.getPixelForValue(index);
                const chartArea = chart.chartArea;
                let left = x + 24;
                if (left + 200 > chartArea.right) {
                    left = x - 224;
                }
                left = Math.max(chartArea.left, left);
                tooltipEl.style.left = `${left}px`;
                tooltipEl.style.top = `${chartArea.top + 8}px`;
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
            const trendCell = document.createElement('td');
            trendCell.textContent = trend[index] === null ? '—' : formatFullAmount(trend[index]);

            row.append(monthCell, salesCell, expensesCell, netCell, trendCell);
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
