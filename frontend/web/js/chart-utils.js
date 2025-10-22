const lineChartPlugins = {
	legend: {
		position: 'top',
		labels: {
			boxWidth: 12,
			padding: 15,
			font: {
				family: "'Inter', 'Segoe UI', sans-serif",
				size: 13
			},
			usePointStyle: true
		}
	},
	tooltip: {
		callbacks: {
			title: function(context) {
				const label = context[0].label;
				const formatted = str => str.split('-').map((v, i) => i === 0 ? v : v.padStart(2, '0')).reverse().join('.');
				return formatted(label) // your own formatter
			},
		},
		backgroundColor: 'rgba(17, 24, 39, 0.8)',
		titleFont: {
			family: "'Inter'",
			size: 14
		},
		bodyFont: {
			family: "'Inter'",
			size: 13
		},
		padding: 10,
		cornerRadius: 6,
	}
}
const lineChartScales = {
	x: {
		grid: {
			display: false
		},
		ticks: {
			callback(value) {
				const label = this.getLabelForValue(value);
				const parts = label.split('-');

				// remove first two digits of the year
				parts[0] = parts[0].slice(2);

				const formatted = parts.map((v, i) => i === 0 ? v : v.padStart(2, '0')).reverse().join('.');

				return formatted;
			},
			font: {
				family: "'Inter'",
				size: 12
			},
			maxRotation: 0
		}
	},
	y: {
		beginAtZero: true,
		grid: {
			color: 'rgba(200, 200, 200, 0.15)',
			drawBorder: false
		},
		ticks: {
			font: {
				family: "'Inter'",
				size: 12
			},
			precision: 0
		}
	}
}
