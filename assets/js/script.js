// SKSU Online Voting System - JavaScript Functions

// Auto-dismiss alerts after 5 seconds
document.addEventListener('DOMContentLoaded', function () {
    const alerts = document.querySelectorAll('.alert:not([data-persist="true"])');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.3s';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        }, 5000);
    });

    // Initialize any radio button selections
    document.querySelectorAll('input[type="radio"]:checked').forEach(radio => {
        const card = radio.closest('.candidate-card');
        if (card) {
            card.classList.add('selected');
        }
    });
});

// Close alert manually
function closeAlert(element) {
    element.parentElement.style.opacity = '0';
    setTimeout(() => element.parentElement.remove(), 300);
}

// Confirm delete action
function confirmDelete(message = 'Are you sure you want to delete this item?') {
    return confirm(message);
}

// Form validation
function validateForm(formId) {
    const form = document.getElementById(formId);
    const inputs = form.querySelectorAll('[required]');
    let isValid = true;

    inputs.forEach(input => {
        if (!input.value.trim()) {
            input.style.borderColor = 'red';
            isValid = false;
        } else {
            input.style.borderColor = '#ced4da';
        }
    });

    return isValid;
}

// Format datetime for input fields
function formatDateTimeForInput(datetime) {
    const date = new Date(datetime);
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    const hours = String(date.getHours()).padStart(2, '0');
    const minutes = String(date.getMinutes()).padStart(2, '0');
    return `${year}-${month}-${day}T${hours}:${minutes}`;
}

// Vote selection (for voting interface)
function selectCandidate(positionId, candidateId) {
    // Unselect all candidates in this position
    const cards = document.querySelectorAll(`[data-position="${positionId}"]`);
    cards.forEach(card => card.classList.remove('selected'));

    // Select the chosen candidate
    const selectedCard = document.querySelector(`[data-position="${positionId}"][data-candidate="${candidateId}"]`);
    if (selectedCard) {
        selectedCard.classList.add('selected');
    }
}

// Print results
function printResults() {
    window.print();
}

// Export to CSV (basic implementation)
function exportToCSV(tableId, filename = 'export.csv') {
    const table = document.getElementById(tableId);
    let csv = [];

    // Get headers
    const headers = [];
    table.querySelectorAll('thead th').forEach(th => {
        headers.push(th.textContent.trim());
    });
    csv.push(headers.join(','));

    // Get rows
    table.querySelectorAll('tbody tr').forEach(tr => {
        const row = [];
        tr.querySelectorAll('td').forEach(td => {
            row.push('"' + td.textContent.trim().replace(/"/g, '""') + '"');
        });
        csv.push(row.join(','));
    });

    // Download
    const csvContent = csv.join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    a.click();
    window.URL.revokeObjectURL(url);
}

// Search table
function searchTable(inputId, tableId) {
    const input = document.getElementById(inputId);
    const filter = input.value.toUpperCase();
    const table = document.getElementById(tableId);
    const rows = table.getElementsByTagName('tr');

    for (let i = 1; i < rows.length; i++) {
        const row = rows[i];
        const cells = row.getElementsByTagName('td');
        let found = false;

        for (let j = 0; j < cells.length; j++) {
            const cell = cells[j];
            if (cell) {
                const textValue = cell.textContent || cell.innerText;
                if (textValue.toUpperCase().indexOf(filter) > -1) {
                    found = true;
                    break;
                }
            }
        }

        row.style.display = found ? '' : 'none';
    }
}

// Toggle password visibility
function togglePassword(inputId) {
    const input = document.getElementById(inputId);
    const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
    input.setAttribute('type', type);
}

// Update election status based on dates
function updateElectionStatus() {
    const now = new Date();
    const statusElements = document.querySelectorAll('[data-start][data-end]');

    statusElements.forEach(element => {
        const start = new Date(element.dataset.start);
        const end = new Date(element.dataset.end);

        let status, badgeClass;
        if (now < start) {
            status = 'Upcoming';
            badgeClass = 'bg-info';
        } else if (now >= start && now <= end) {
            status = 'Active';
            badgeClass = 'bg-success';
        } else {
            status = 'Closed';
            badgeClass = 'bg-secondary';
        }

        element.innerHTML = `<span class="badge ${badgeClass}">${status}</span>`;
    });
}

// Auto-update status every minute
setInterval(updateElectionStatus, 60000);

