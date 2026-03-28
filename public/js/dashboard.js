// Dashboard JavaScript with DataTables initialization

document.addEventListener('DOMContentLoaded', function() {
    // Initialize DataTables on all tables with class 'data-table'
    $('.data-table').DataTable({
        pageLength: 25,
        responsive: true,
        language: {
            search: "Search:",
            lengthMenu: "Show _MENU_ entries",
            info: "Showing _START_ to _END_ of _TOTAL_ entries",
            paginate: {
                first: "First",
                last: "Last",
                next: "Next",
                previous: "Previous"
            }
        },
        order: [[0, 'desc']] // Sort by first column descending by default
    });

    // Initialize DataTables with custom options for specific tables
    $('.data-table-orders').DataTable({
        pageLength: 10,
        responsive: true,
        order: [[0, 'desc']]
    });

    $('.data-table-users').DataTable({
        pageLength: 10,
        responsive: true,
        order: [[3, 'desc']] // Sort by date column
    });

    $('.data-table-products').DataTable({
        pageLength: 10,
        responsive: true,
        order: [[0, 'asc']] // Sort by name
    });

    // Initialize Select2 for select elements
    $('.select2').select2({
        theme: 'bootstrap-5',
        width: '100%'
    });

    // Update time for staff navbar
    function updateTime() {
        const now = new Date();
        const timeString = now.toLocaleTimeString('en-US', { 
            hour: '2-digit', 
            minute: '2-digit',
            hour12: true 
        });
        const timeElement = document.getElementById('current-time');
        if (timeElement) {
            timeElement.textContent = timeString;
        }
    }

    // Update time every minute
    setInterval(updateTime, 60000);
    updateTime();

    // Toggle sidebar on mobile
    const sidebarToggle = document.querySelector('[data-bs-target="#sidebarMenu"]');
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function() {
            document.body.classList.toggle('sidebar-toggled');
        });
    }

    // Auto-dismiss alerts after 5 seconds
    setTimeout(function() {
        $('.alert').alert('close');
    }, 5000);

    // Initialize tooltips
    $('[data-bs-toggle="tooltip"]').tooltip();

    // Initialize popovers
    $('[data-bs-toggle="popover"]').popover();

    // Toggle password visibility
    $('.toggle-password').click(function() {
        const input = $(this).closest('.input-group').find('input');
        const type = input.attr('type') === 'password' ? 'text' : 'password';
        input.attr('type', type);
        $(this).find('i').toggleClass('fa-eye fa-eye-slash');
    });
});