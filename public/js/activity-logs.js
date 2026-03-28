// Activity Logs JavaScript

document.addEventListener('DOMContentLoaded', function() {
    initializeActivityLogsTable();
    setupEventListeners();
    setupDateValidation();
    setupExportButtons();
    setupClearOldLogs();
    initializeTooltips();
    autoDismissAlerts();
});

function initializeActivityLogsTable() {
    // Initialize DataTable
    const table = $('#activityLogsTable').DataTable({
        pageLength: 50,
        lengthMenu: [[25, 50, 100, 200, -1], [25, 50, 100, 200, "All"]],
        order: [[0, 'desc']], // Sort by time descending
        responsive: true,
        dom: '<"row"<"col-sm-12 col-md-6"B><"col-sm-12 col-md-6"f>>tip',
        buttons: [
            {
                extend: 'copy',
                text: '<i class="fas fa-copy me-1"></i> Copy',
                className: 'btn btn-sm btn-outline-secondary'
            },
            {
                extend: 'csv',
                text: '<i class="fas fa-file-csv me-1"></i> CSV',
                className: 'btn btn-sm btn-outline-secondary'
            },
            {
                extend: 'excel',
                text: '<i class="fas fa-file-excel me-1"></i> Excel',
                className: 'btn btn-sm btn-outline-secondary'
            },
            {
                extend: 'pdf',
                text: '<i class="fas fa-file-pdf me-1"></i> PDF',
                className: 'btn btn-sm btn-outline-secondary'
            }
        ],
        language: {
            search: "Search logs:",
            lengthMenu: "Show _MENU_ entries",
            info: "Showing _START_ to _END_ of _TOTAL_ logs",
            paginate: {
                first: "First",
                last: "Last",
                next: "Next",
                previous: "Previous"
            }
        },
        columnDefs: [
            { orderable: false, targets: [6] }, // Disable sorting on Actions column
            { searchable: false, targets: [6] } // Disable searching on Actions column
        ]
    });
    
    window.activityLogsTable = table; // Make table accessible globally
}

function setupEventListeners() {
    // Add any additional event listeners here
}

function setupDateValidation() {
    const dateFrom = document.getElementById('date_from');
    const dateTo = document.getElementById('date_to');
    
    if (dateFrom && dateTo) {
        dateFrom.addEventListener('change', function() {
            dateTo.min = this.value;
        });
        
        dateTo.addEventListener('change', function() {
            dateFrom.max = this.value;
        });
        
        // Set initial constraints
        if (dateFrom.value) {
            dateTo.min = dateFrom.value;
        }
        if (dateTo.value) {
            dateFrom.max = dateTo.value;
        }
    }
}

function setupExportButtons() {
    // CSV Export
    document.querySelector('.export-csv')?.addEventListener('click', function(e) {
        e.preventDefault();
        if (window.activityLogsTable) {
            window.activityLogsTable.button('.buttons-csv').trigger();
        }
    });
    
    // Excel Export
    document.querySelector('.export-excel')?.addEventListener('click', function(e) {
        e.preventDefault();
        if (window.activityLogsTable) {
            window.activityLogsTable.button('.buttons-excel').trigger();
        }
    });
    
    // PDF Export
    document.querySelector('.export-pdf')?.addEventListener('click', function(e) {
        e.preventDefault();
        if (window.activityLogsTable) {
            window.activityLogsTable.button('.buttons-pdf').trigger();
        }
    });
}

function setupClearOldLogs() {
    const clearForm = document.querySelector('.clear-old-logs-form');
    if (clearForm) {
        clearForm.addEventListener('submit', function(e) {
            if (!confirm('Are you sure you want to clear logs older than 90 days? This action cannot be undone.')) {
                e.preventDefault();
            }
        });
    }
}

function initializeTooltips() {
    // Initialize Bootstrap tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
}

function autoDismissAlerts() {
    // Auto-dismiss alerts after 5 seconds
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alert) {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        });
    }, 5000);
}

// Real-time update function (optional - can be enabled if needed)
function startRealTimeUpdates() {
    // Enable this if you want real-time updates
    // setInterval(refreshActivityLogs, 30000); // Refresh every 30 seconds
}

function refreshActivityLogs() {
    // This would make an AJAX call to refresh the table data
    // Example implementation:
    /*
    fetch(window.location.href)
        .then(response => response.text())
        .then(html => {
            // Parse the response and update the table
            // You would need to implement specific logic here
        })
        .catch(error => console.error('Error refreshing activity logs:', error));
    */
}

// Export functions if needed elsewhere
window.ActivityLogs = {
    refreshTable: refreshActivityLogs,
    getTable: function() {
        return window.activityLogsTable;
    }
};