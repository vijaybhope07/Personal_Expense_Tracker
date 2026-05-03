// ===== Dark Mode =====
const html = document.documentElement;
const savedTheme = localStorage.getItem('theme') || 'light';
html.setAttribute('data-theme', savedTheme);

function toggleDark() {
    const current = html.getAttribute('data-theme');
    const next = current === 'dark' ? 'light' : 'dark';
    html.setAttribute('data-theme', next);
    localStorage.setItem('theme', next);
    updateDarkIcon();
}

function updateDarkIcon() {
    const btn = document.getElementById('darkToggle');
    if (!btn) return;
    const isDark = html.getAttribute('data-theme') === 'dark';
    btn.innerHTML = isDark
        ? '<i class="fas fa-sun"></i> Light'
        : '<i class="fas fa-moon"></i> Dark';
}

document.addEventListener('DOMContentLoaded', () => {
    updateDarkIcon();

    // Sidebar toggle (mobile)
    const toggleBtn = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');

    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', () => {
            sidebar.classList.toggle('open');
            overlay.classList.toggle('show');
        });
    }

    if (overlay) {
        overlay.addEventListener('click', () => {
            sidebar.classList.remove('open');
            overlay.classList.remove('show');
        });
    }

    // Auto-dismiss alerts
    document.querySelectorAll('.alert').forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            alert.style.transition = 'opacity 0.5s';
            setTimeout(() => alert.remove(), 500);
        }, 4000);
    });
});

// ===== CSV Export =====
function exportCSV() {
    const table = document.getElementById('expenseTable');
    if (!table) return;
    let csv = [];
    const rows = table.querySelectorAll('tr');
    rows.forEach(row => {
        const cols = row.querySelectorAll('th, td');
        const rowData = [];
        cols.forEach((col, i) => {
            if (i < cols.length - 1) { // skip actions column
                rowData.push('"' + col.innerText.replace(/"/g, '""') + '"');
            }
        });
        csv.push(rowData.join(','));
    });
    const blob = new Blob([csv.join('\n')], { type: 'text/csv' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'expenses_' + new Date().toISOString().slice(0,10) + '.csv';
    a.click();
    URL.revokeObjectURL(url);
}

// ===== Live Search Filter =====
function filterTable() {
    const search = document.getElementById('searchInput')?.value.toLowerCase() || '';
    const category = document.getElementById('filterCategory')?.value.toLowerCase() || '';
    const month = document.getElementById('filterMonth')?.value || '';
    const dateVal = document.getElementById('filterDate')?.value || '';

    const rows = document.querySelectorAll('#expenseTable tbody tr');
    rows.forEach(row => {
        const cells = row.querySelectorAll('td');
        if (!cells.length) return;
        const date = cells[0]?.innerText || '';
        const cat = cells[1]?.innerText.toLowerCase() || '';
        const desc = cells[3]?.innerText.toLowerCase() || '';

        const matchSearch = !search || cat.includes(search) || desc.includes(search) || date.includes(search);
        const matchCat = !category || cat.includes(category);
        const matchMonth = !month || date.startsWith(month.slice(0,7));
        const matchDate = !dateVal || date === dateVal;

        row.style.display = (matchSearch && matchCat && matchMonth && matchDate) ? '' : 'none';
    });
}

// ===== Confirm Delete =====
function confirmDelete(id) {
    if (confirm('Delete this expense? This cannot be undone.')) {
        window.location.href = 'delete_expense.php?id=' + id;
    }
}
