// Analytics Dashboard JavaScript

// Global variables
let salesChart = null;
let topProductsChart = null;
let userGrowthChart = null;
let userRoleChart = null;
let currentPeriod = 30;

document.addEventListener('DOMContentLoaded', function() {
    initializeAnalyticsDashboard();
    setupEventListeners();
    loadAllData();
});

function initializeAnalyticsDashboard() {
    // Initialize tooltips
    initializeTooltips();
    
    // Set default date for date inputs
    setDefaultDates();
}

function setupEventListeners() {
    // Date range selector
    document.querySelectorAll('.date-range').forEach(item => {
        item.addEventListener('click', function(e) {
            e.preventDefault();
            const range = this.getAttribute('data-range');
            handleDateRangeSelection(range);
        });
    });
    
    // Chart period selector
    document.querySelectorAll('.chart-period').forEach(item => {
        item.addEventListener('click', function(e) {
            e.preventDefault();
            const period = parseInt(this.getAttribute('data-period'));
            currentPeriod = period;
            loadSalesData(period);
        });
    });
    
    // Custom date range modal
    const customDateModal = document.getElementById('customDateRangeModal');
    if (customDateModal) {
        customDateModal.addEventListener('show.bs.modal', function() {
            const today = new Date().toISOString().split('T')[0];
            document.getElementById('startDate').value = '';
            document.getElementById('endDate').value = today;
        });
    }
    
    // Apply custom date range
    document.getElementById('applyCustomDate')?.addEventListener('click', function() {
        const startDate = document.getElementById('startDate').value;
        const endDate = document.getElementById('endDate').value;
        
        if (!startDate || !endDate) {
            alert('Please select both start and end dates');
            return;
        }
        
        if (new Date(startDate) > new Date(endDate)) {
            alert('Start date cannot be after end date');
            return;
        }
        
        loadCustomDateRange(startDate, endDate);
        bootstrap.Modal.getInstance(document.getElementById('customDateRangeModal')).hide();
    });
}

function loadAllData() {
    // Load revenue stats
    loadRevenueStats();
    
    // Load sales data
    loadSalesData(currentPeriod);
    
    // Load top products
    loadTopProducts();
    
    // Load user growth
    loadUserGrowth();
    
    // Load order statistics
    loadOrderStatistics();
    
    // Load user statistics
    loadUserStatistics();
    
    // Load performance metrics
    loadPerformanceMetrics();
}

function loadRevenueStats() {
    fetch('/admin/analytics/revenue-stats')
        .then(response => response.json())
        .then(data => {
            updateRevenueStats(data);
        })
        .catch(error => {
            console.error('Error loading revenue stats:', error);
            showError('revenue-today', 'Failed to load');
            showError('revenue-week', 'Failed to load');
            showError('revenue-month', 'Failed to load');
            showError('revenue-year', 'Failed to load');
        });
}

function loadSalesData(period = 30) {
    fetch('/admin/analytics/sales-data')
        .then(response => response.json())
        .then(data => {
            renderSalesChart(data, period);
        })
        .catch(error => {
            console.error('Error loading sales data:', error);
            showChartError('salesChart', 'Failed to load sales data');
        });
}

function loadTopProducts() {
    fetch('/admin/analytics/top-products')
        .then(response => response.json())
        .then(data => {
            renderTopProductsChart(data);
        })
        .catch(error => {
            console.error('Error loading top products:', error);
            showChartError('topProductsChart', 'Failed to load top products');
        });
}

function loadUserGrowth() {
    fetch('/admin/analytics/user-growth')
        .then(response => response.json())
        .then(data => {
            renderUserGrowthChart(data);
        })
        .catch(error => {
            console.error('Error loading user growth:', error);
            showChartError('userGrowthChart', 'Failed to load user growth data');
        });
}

function loadOrderStatistics() {
    // This would typically come from an API endpoint
    // For now, we'll simulate with static data
    setTimeout(() => {
        document.getElementById('totalOrders').innerHTML = '1,234';
        document.getElementById('completedOrders').innerHTML = '864';
        document.getElementById('pendingOrders').innerHTML = '247';
        
        // Update progress bars
        document.getElementById('completedProgress').style.width = '70%';
        document.getElementById('pendingProgress').style.width = '20%';
        document.getElementById('cancelledProgress').style.width = '10%';
    }, 1000);
}

function loadUserStatistics() {
    // This would typically come from an API endpoint
    // For now, we'll simulate with static data
    setTimeout(() => {
        document.getElementById('totalUsers').innerHTML = '456';
        document.getElementById('activeUsers').innerHTML = '389';
        document.getElementById('newUsersMonth').innerHTML = '34';
        document.getElementById('staffUsers').innerHTML = '12';
        
        renderUserRoleChart();
    }, 1200);
}

function loadPerformanceMetrics() {
    // This would typically come from an API endpoint
    // For now, we'll simulate with static data
    setTimeout(() => {
        document.getElementById('conversionRate').innerHTML = '4.2%';
        document.getElementById('avgOrderValue').innerHTML = '$24.50';
        document.getElementById('customerRetention').innerHTML = '72%';
        document.getElementById('repeatCustomers').innerHTML = '186';
    }, 1400);
}

function loadCustomDateRange(startDate, endDate) {
    // In a real implementation, you would fetch data for the custom date range
    console.log('Loading data for custom range:', startDate, 'to', endDate);
    
    // Show loading state
    showLoadingState();
    
    // Simulate API call
    setTimeout(() => {
        // Update charts with filtered data
        alert(`Data loaded for ${startDate} to ${endDate}. In a real application, this would filter the charts.`);
        hideLoadingState();
    }, 1000);
}

function updateRevenueStats(data) {
    if (data.today) {
        document.querySelector('.revenue-today').innerHTML = `$${parseFloat(data.today).toFixed(2)}`;
    }
    if (data.this_week) {
        document.querySelector('.revenue-week').innerHTML = `$${parseFloat(data.this_week).toFixed(2)}`;
    }
    if (data.this_month) {
        document.querySelector('.revenue-month').innerHTML = `$${parseFloat(data.this_month).toFixed(2)}`;
    }
    if (data.this_year) {
        document.querySelector('.revenue-year').innerHTML = `$${parseFloat(data.this_year).toFixed(2)}`;
    }
}

function renderSalesChart(data, period = 30) {
    const ctx = document.getElementById('salesChart').getContext('2d');
    
    // Destroy existing chart if it exists
    if (salesChart) {
        salesChart.destroy();
    }
    
    // Sample data - replace with actual API data
    const labels = generateDateLabels(period);
    const salesData = Array.from({length: period}, () => Math.floor(Math.random() * 1000) + 500);
    
    salesChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Sales',
                data: salesData,
                borderColor: '#4e73df',
                backgroundColor: 'rgba(78, 115, 223, 0.05)',
                pointBackgroundColor: '#4e73df',
                pointBorderColor: '#4e73df',
                pointHoverBackgroundColor: '#fff',
                pointHoverBorderColor: '#4e73df',
                pointRadius: 3,
                pointHoverRadius: 5,
                fill: true,
                tension: 0.1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: 'top',
                },
                tooltip: {
                    mode: 'index',
                    intersect: false,
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    titleColor: '#fff',
                    bodyColor: '#fff'
                }
            },
            scales: {
                x: {
                    grid: {
                        display: false
                    }
                },
                y: {
                    beginAtZero: true,
                    grid: {
                        borderDash: [2],
                        drawBorder: false
                    },
                    ticks: {
                        callback: function(value) {
                            return '$' + value;
                        }
                    }
                }
            }
        }
    });
}

function renderTopProductsChart(data) {
    const ctx = document.getElementById('topProductsChart').getContext('2d');
    
    // Destroy existing chart if it exists
    if (topProductsChart) {
        topProductsChart.destroy();
    }
    
    // Sample data - replace with actual API data
    const products = ['Chocolate', 'Vanilla', 'Strawberry', 'Mint', 'Coffee', 'Caramel'];
    const sales = [120, 95, 80, 65, 50, 45];
    const colors = ['#4e73df', '#1cc88a', '#36b9cc', '#f6c23e', '#e74a3b', '#858796'];
    
    topProductsChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: products,
            datasets: [{
                data: sales,
                backgroundColor: colors,
                borderWidth: 1,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: 'right',
                    labels: {
                        boxWidth: 12,
                        padding: 15
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const label = context.label || '';
                            const value = context.raw || 0;
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const percentage = Math.round((value / total) * 100);
                            return `${label}: ${value} sales (${percentage}%)`;
                        }
                    }
                }
            },
            cutout: '70%'
        }
    });
}

function renderUserGrowthChart(data) {
    const ctx = document.getElementById('userGrowthChart').getContext('2d');
    
    // Destroy existing chart if it exists
    if (userGrowthChart) {
        userGrowthChart.destroy();
    }
    
    // Sample data - replace with actual API data
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    const newUsers = [15, 22, 18, 25, 30, 28, 35, 40, 38, 45, 50, 48];
    const totalUsers = [];
    let total = 0;
    newUsers.forEach(count => {
        total += count;
        totalUsers.push(total);
    });
    
    userGrowthChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: months,
            datasets: [
                {
                    label: 'New Users',
                    data: newUsers,
                    backgroundColor: 'rgba(78, 115, 223, 0.5)',
                    borderColor: '#4e73df',
                    borderWidth: 1
                },
                {
                    label: 'Total Users',
                    data: totalUsers,
                    type: 'line',
                    borderColor: '#1cc88a',
                    backgroundColor: 'transparent',
                    borderWidth: 2,
                    tension: 0.1,
                    fill: false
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
                }
            },
            scales: {
                x: {
                    grid: {
                        display: false
                    }
                },
                y: {
                    beginAtZero: true,
                    grid: {
                        borderDash: [2],
                        drawBorder: false
                    }
                }
            }
        }
    });
}

function renderUserRoleChart() {
    const ctx = document.getElementById('userRoleChart').getContext('2d');
    
    // Destroy existing chart if it exists
    if (userRoleChart) {
        userRoleChart.destroy();
    }
    
    userRoleChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Customers', 'Staff', 'Managers', 'Admins'],
            datasets: [{
                data: [389, 12, 3, 2],
                backgroundColor: ['#4e73df', '#1cc88a', '#f6c23e', '#e74a3b']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            cutout: '60%'
        }
    });
}

function handleDateRangeSelection(range) {
    switch(range) {
        case 'today':
            loadTodayData();
            break;
        case 'yesterday':
            loadYesterdayData();
            break;
        case 'week':
            loadWeekData();
            break;
        case 'month':
            loadMonthData();
            break;
        case 'year':
            loadYearData();
            break;
        case 'custom':
            const modal = new bootstrap.Modal(document.getElementById('customDateRangeModal'));
            modal.show();
            break;
    }
}

function generateDateLabels(days) {
    const labels = [];
    const today = new Date();
    
    for (let i = days - 1; i >= 0; i--) {
        const date = new Date(today);
        date.setDate(date.getDate() - i);
        labels.push(date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' }));
    }
    
    return labels;
}

function setDefaultDates() {
    const today = new Date().toISOString().split('T')[0];
    const oneWeekAgo = new Date();
    oneWeekAgo.setDate(oneWeekAgo.getDate() - 7);
    
    document.getElementById('date_from')?.value = oneWeekAgo.toISOString().split('T')[0];
    document.getElementById('date_to')?.value = today;
}

function showError(elementId, message) {
    const element = document.getElementById(elementId);
    if (element) {
        element.innerHTML = `<span class="text-danger">${message}</span>`;
    }
}

function showChartError(canvasId, message) {
    const canvas = document.getElementById(canvasId);
    if (canvas) {
        const ctx = canvas.getContext('2d');
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        ctx.font = '14px Arial';
        ctx.fillStyle = '#6c757d';
        ctx.textAlign = 'center';
        ctx.fillText(message, canvas.width / 2, canvas.height / 2);
    }
}

function showLoadingState() {
    document.querySelectorAll('.spinner-border').forEach(spinner => {
        spinner.style.display = 'inline-block';
    });
}

function hideLoadingState() {
    document.querySelectorAll('.spinner-border').forEach(spinner => {
        spinner.style.display = 'none';
    });
}

function initializeTooltips() {
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
}

// Placeholder functions for date range data loading
function loadTodayData() {
    console.log('Loading today\'s data');
    // Implement actual data loading
}

function loadYesterdayData() {
    console.log('Loading yesterday\'s data');
    // Implement actual data loading
}

function loadWeekData() {
    console.log('Loading week data');
    // Implement actual data loading
}

function loadMonthData() {
    console.log('Loading month data');
    // Implement actual data loading
}

function loadYearData() {
    console.log('Loading year data');
    // Implement actual data loading
}

// Export analytics functions if needed
window.AnalyticsDashboard = {
    refresh: loadAllData,
    setPeriod: function(period) {
        currentPeriod = period;
        loadSalesData(period);
    },
    getCharts: function() {
        return {
            salesChart,
            topProductsChart,
            userGrowthChart,
            userRoleChart
        };
    }
};