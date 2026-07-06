/**
 * Admin Dashboard Chart initialization.
 */
jQuery(document).ready(function($) {
    'use strict';

    // Verify chart container exists and Chart.js is loaded.
    const ctx = document.getElementById('pvtsChart');
    if (!ctx || typeof Chart === 'undefined') {
        return;
    }

    // Verify localized data.
    if (typeof pvts_chart_data === 'undefined' || !pvts_chart_data.labels || !pvts_chart_data.views || !pvts_chart_data.unique_views) {
        return;
    }

    // Create a beautiful background gradient.
    const chartContext = ctx.getContext('2d');
    
    // Total Views Gradient (Indigo)
    const gradientTotal = chartContext.createLinearGradient(0, 0, 0, ctx.height || 300);
    gradientTotal.addColorStop(0, 'rgba(99, 102, 241, 0.25)'); // Indigo gradient start
    gradientTotal.addColorStop(1, 'rgba(99, 102, 241, 0)');    // Transparent end

    // Unique Views Gradient (Emerald Green)
    const gradientUnique = chartContext.createLinearGradient(0, 0, 0, ctx.height || 300);
    gradientUnique.addColorStop(0, 'rgba(16, 185, 129, 0.25)'); // Emerald gradient start
    gradientUnique.addColorStop(1, 'rgba(16, 185, 129, 0)');    // Transparent end

    // Custom Font options matching premium dashboards
    const fontConfig = {
        family: '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif',
        size: 11,
        weight: '500'
    };

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: pvts_chart_data.labels,
            datasets: [
                {
                    label: 'Total Views',
                    data: pvts_chart_data.views,
                    borderColor: '#6366f1', // Vibrant Indigo
                    borderWidth: 3,
                    backgroundColor: gradientTotal,
                    fill: true,
                    tension: 0.35, // Smooth curves
                    pointBackgroundColor: '#6366f1',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 1.5,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    pointHoverBackgroundColor: '#4f46e5',
                    pointHoverBorderColor: '#ffffff',
                    pointHoverBorderWidth: 2,
                },
                {
                    label: 'Unique Views',
                    data: pvts_chart_data.unique_views,
                    borderColor: '#10b981', // Emerald Green
                    borderWidth: 3,
                    backgroundColor: gradientUnique,
                    fill: true,
                    tension: 0.35, // Smooth curves
                    pointBackgroundColor: '#10b981',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 1.5,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    pointHoverBackgroundColor: '#059669',
                    pointHoverBorderColor: '#ffffff',
                    pointHoverBorderWidth: 2,
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: 'top',
                    labels: {
                        boxWidth: 12,
                        font: fontConfig,
                        color: '#64748b'
                    }
                },
                tooltip: {
                    backgroundColor: '#1e1b4b', // Deep indigo tooltip background
                    titleColor: '#ffffff',
                    bodyColor: '#e0e7ff',
                    titleFont: {
                        family: fontConfig.family,
                        size: 12,
                        weight: '600'
                    },
                    bodyFont: {
                        family: fontConfig.family,
                        size: 13,
                        weight: 'bold'
                    },
                    padding: 10,
                    cornerRadius: 8,
                    displayColors: true,
                    callbacks: {
                        label: function(context) {
                            return '👁️  ' + context.dataset.label + ': ' + context.parsed.y.toLocaleString();
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: {
                        display: false // Clean, no vertical lines
                    },
                    ticks: {
                        font: fontConfig,
                        color: '#64748b' // Cool gray ticks
                    }
                },
                y: {
                    beginAtZero: true,
                    grid: {
                        color: '#e2e8f0', // Soft gray horizontal lines
                        drawBorder: false
                    },
                    ticks: {
                        font: fontConfig,
                        color: '#64748b',
                        precision: 0, // Force integers for view counts
                        callback: function(value) {
                            if (value >= 1000) {
                                return (value / 1000) + 'k';
                            }
                            return value;
                        }
                    }
                }
            }
        }
    });
});
