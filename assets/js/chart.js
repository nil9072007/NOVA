// Chart.js initialization for NOVA Share Market
document.addEventListener('DOMContentLoaded', function() {
    initializeCharts();
});

function initializeCharts() {
    // Portfolio Performance Chart
    const portfolioCtx = document.getElementById('portfolioChart');
    if (portfolioCtx) {
        new Chart(portfolioCtx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                datasets: [{
                    label: 'Portfolio Value (BDT)',
                    data: [2500, 3200, 2800, 3500, 4200, 3800, 4500, 5200, 4800, 5500, 6200, 5800],
                    borderColor: '#00e5ff',
                    backgroundColor: 'rgba(0, 229, 255, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        labels: {
                            color: '#e0f7fa'
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: false,
                        grid: {
                            color: 'rgba(0, 229, 255, 0.1)'
                        },
                        ticks: {
                            color: '#e0f7fa',
                            callback: function(value) {
                                return '৳' + value.toLocaleString();
                            }
                        }
                    },
                    x: {
                        grid: {
                            color: 'rgba(0, 229, 255, 0.1)'
                        },
                        ticks: {
                            color: '#e0f7fa'
                        }
                    }
                }
            }
        });
    }

    // Market Performance Chart
    const marketCtx = document.getElementById('marketChart');
    if (marketCtx) {
        new Chart(marketCtx, {
            type: 'line',
            data: {
                labels: ['9:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00'],
                datasets: [{
                    label: 'NOVA Price (BDT)',
                    data: [95.50, 96.20, 97.80, 98.50, 99.20, 100.50, 101.20, 102.00],
                    borderColor: '#00e676',
                    backgroundColor: 'rgba(0, 230, 118, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        labels: {
                            color: '#e0f7fa'
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return `Price: ৳${context.parsed.y.toFixed(2)}`;
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: false,
                        grid: {
                            color: 'rgba(0, 229, 255, 0.1)'
                        },
                        ticks: {
                            color: '#e0f7fa',
                            callback: function(value) {
                                return '৳' + value.toFixed(2);
                            }
                        }
                    },
                    x: {
                        grid: {
                            color: 'rgba(0, 229, 255, 0.1)'
                        },
                        ticks: {
                            color: '#e0f7fa'
                        }
                    }
                }
            }
        });
    }

    // Admin Dashboard Charts
    const userGrowthCtx = document.getElementById('userGrowthChart');
    if (userGrowthCtx) {
        new Chart(userGrowthCtx, {
            type: 'bar',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                datasets: [{
                    label: 'New Users',
                    data: [45, 62, 78, 95, 112, 134, 156, 178, 195, 210, 228, 250],
                    backgroundColor: 'rgba(0, 229, 255, 0.6)',
                    borderColor: '#00e5ff',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        labels: {
                            color: '#e0f7fa'
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0, 229, 255, 0.1)'
                        },
                        ticks: {
                            color: '#e0f7fa'
                        }
                    },
                    x: {
                        grid: {
                            color: 'rgba(0, 229, 255, 0.1)'
                        },
                        ticks: {
                            color: '#e0f7fa'
                        }
                    }
                }
            }
        });
    }

    const revenueCtx = document.getElementById('revenueChart');
    if (revenueCtx) {
        new Chart(revenueCtx, {
            type: 'line',
            data: {
                labels: ['Q1', 'Q2', 'Q3', 'Q4'],
                datasets: [{
                    label: 'Market Cap (M BDT)',
                    data: [85.2, 92.5, 105.8, 120.3],
                    borderColor: '#ff9100',
                    backgroundColor: 'rgba(255, 145, 0, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        labels: {
                            color: '#e0f7fa'
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: false,
                        grid: {
                            color: 'rgba(0, 229, 255, 0.1)'
                        },
                        ticks: {
                            color: '#e0f7fa',
                            callback: function(value) {
                                return '৳' + value + 'M';
                            }
                        }
                    },
                    x: {
                        grid: {
                            color: 'rgba(0, 229, 255, 0.1)'
                        },
                        ticks: {
                            color: '#e0f7fa'
                        }
                    }
                }
            }
        });
    }
}

// Real-time price simulation
function simulatePriceChange() {
    const priceElements = document.querySelectorAll('.current-price, .price-value');
    priceElements.forEach(element => {
        const currentPrice = parseFloat(element.textContent.replace(/[^0-9.]/g, ''));
        const randomChange = (Math.random() - 0.5) * 2; // -1 to +1
        const newPrice = Math.max(50, currentPrice + randomChange); // Prevent going below 50
        element.textContent = '৳' + newPrice.toFixed(2);
        
        // Visual feedback
        if (randomChange > 0) {
            element.classList.add('text-success');
            setTimeout(() => element.classList.remove('text-success'), 1000);
        } else if (randomChange < 0) {
            element.classList.add('text-danger');
            setTimeout(() => element.classList.remove('text-danger'), 1000);
        }
    });
}

// Update prices every 30 seconds
setInterval(simulatePriceChange, 30000);

// Export chart functions
window.NOVACharts = {
    initializeCharts,
    simulatePriceChange
};