document.addEventListener('DOMContentLoaded', function() {
    const toggleBtn = document.getElementById('sidebarToggle');
    const body = document.body;
    const sidebar = document.getElementById('sidebar');

    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', function(e) {
            e.stopPropagation(); 
            body.classList.toggle('toggled');
        });

        document.addEventListener('click', function(e) {
            if (body.classList.contains('toggled')) {
                if (!sidebar.contains(e.target) && !toggleBtn.contains(e.target)) {
                    body.classList.remove('toggled');
                }
            }
        });

        sidebar.addEventListener('click', function(e) {
            e.stopPropagation();
        });
    }

    //fuzzy chart
    const fuzzyCanvas = document.getElementById('fuzzyScoreChart');
    if (fuzzyCanvas) {
        const ctxBar = fuzzyCanvas.getContext('2d');
        new Chart(ctxBar, {
            type: 'bar',
            data: {
                labels: ['Sangat Layak (>0.8)', 'Layak (0.5-0.79)', 'Kurang Layak (<0.5)'],
                datasets: [{
                    label: 'Bilangan Pemohon',
                    data: [45, 80, 30], 
                    backgroundColor: ['#198754', '#ffc107', '#dc3545'],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                scales: { y: { beginAtZero: true } }
            }
        });
    }

    const budgetCanvas = document.getElementById('budgetPieChart');
    if (budgetCanvas) {
        const ctxPie = budgetCanvas.getContext('2d');
        new Chart(ctxPie, {
            type: 'doughnut',
            data: {
                labels: ['Kewangan', 'Pendidikan', 'Bencana'],
                datasets: [{
                    data: [240000, 120000, 290000],
                    backgroundColor: ['#0d6efd', '#0dcaf0', '#6610f2'],
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true
            }
        });
    }

    function togglePass(inputId) {
            const input = document.getElementById(inputId);
            const icon = input.nextElementSibling.querySelector('i');
            
            if (input.type === "password") {
                input.type = "text";
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
            } else {
                input.type = "password";
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            }
        }

    const ctxBudget = document.getElementById('dashboardBudgetChart');
    if (ctxBudget) {
        new Chart(ctxBudget, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                datasets: [{
                    label: 'Penggunaan Bajet (RM)',
                    data: [50000, 75000, 120000, 160000, 200000, 250000], 
                    borderColor: '#0d6efd',
                    backgroundColor: 'rgba(13, 110, 253, 0.1)',
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } }
            }
        });
    }

    const ctxFuzzy = document.getElementById('dashboardFuzzyPie');
    if (ctxFuzzy) {
        new Chart(ctxFuzzy, {
            type: 'doughnut',
            data: {
                labels: ['Sangat Layak (High)', 'Layak (Med)', 'Tidak Layak (Low)'],
                datasets: [{
                    data: [45, 35, 20], 
                    backgroundColor: ['#198754', '#ffc107', '#dc3545'],
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });
    }
});

document.getElementById('reportYear').addEventListener('change', function() {
        var year = this.value;
        document.getElementById('printLink').href = 'laporan-cetak.php?tahun=' + year;
    });

document.getElementById('reportYear').addEventListener('change', function() {
            var year = this.value;
            document.getElementById('printLink').href = 'laporan-cetak.php?tahun=' + year;
        });

        function downloadTableAsCSV(tableId, filename) {
            var csv = [];
            var rows = document.querySelectorAll("#" + tableId + " tr");
            
            for (var i = 0; i < rows.length; i++) {
                var row = [], cols = rows[i].querySelectorAll("td, th");
                
                for (var j = 0; j < cols.length; j++) {
                    var data = cols[j].innerText.replace(/(\r\n|\n|\r)/gm, "") 
                                                .replace(/(\s\s)/gm, " ") 
                                                .replace(/"/g, '""') 
                                                .replace("RM ", "")
                                                .trim();
                    row.push('"' + data + '"');
                }
                csv.push(row.join(","));        
            }

            var csvContent = "data:text/csv;charset=utf-8," + csv.join("\n");
            var encodedUri = encodeURI(csvContent);
            var link = document.createElement("a");
            link.setAttribute("href", encodedUri);
            link.setAttribute("download", filename);
            document.body.appendChild(link); 
            link.click();
            document.body.removeChild(link);
        }

        document.getElementById("exportExcelBtn").addEventListener("click", function() {
            var year = document.getElementById('reportYear').value;
            var filename = 'Laporan_Ringkasan_myBANTUAN_' + year + '.csv';
            downloadTableAsCSV("laporanRingkasanTable", filename);
        });

function confirmLogout() {
    if(confirm("Adakah anda pasti mahu log keluar?")) {
        window.location.href = "logout.php"; 
    }
}
