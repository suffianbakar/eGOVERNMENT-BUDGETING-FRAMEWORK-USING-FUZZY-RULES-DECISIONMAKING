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
});

function confirmLogout() {
    Swal.fire({
        title: 'Log Keluar?',
        text: "Anda pasti mahu log keluar daripada sistem?",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545', 
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Ya, Log Keluar',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = '../../auth/logout.php';
        }
    });
}

    function runSimulation() {
            document.getElementById('simPlaceholder').style.display = 'none';
            document.getElementById('simResult').style.display = 'block';
        }

    document.addEventListener("DOMContentLoaded", function () {
        const ctxState = document.getElementById('stateDistributionChart');
        if (ctxState) {
            new Chart(ctxState, {
                type: 'bar',
                data: {
                    labels: ['Kelantan', 'Selangor', 'Johor', 'Kedah', 'Sabah', 'Perak', 'Pahang'],
                    datasets: [{
                        label: 'Jumlah Permohonan',
                        data: [120000, 115000, 98000, 85000, 70000, 65000, 50000],
                        backgroundColor: '#0d6efd',
                        borderRadius: 5
                    }]
                },
                options: {
                    responsive: true,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true } }
                }
            });
        }
    });

    function downloadTableAsCSV(tableId, filename) {
        var csv = [];
        var rows = document.querySelectorAll("#" + tableId + " tr");
        
        for (var i = 0; i < rows.length; i++) {
            var row = [], cols = rows[i].querySelectorAll("td, th");
            
            for (var j = 0; j < cols.length; j++) {
                var data = cols[j].innerText
                    .replace(/(\r\n|\n|\r)/gm, "")  
                    .replace(/(\s\s)/gm, " ")       
                    .replace("RM ", "")          
                    .trim();
                
                data = data.replace(/"/g, '""');
                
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

    document.getElementById('exportBtn').addEventListener('click', function() {
        var year = document.querySelector('select.w-auto').value || '2025'; 
        var filename = 'Data_Induk_Nasional_' + year + '.csv';
        
        downloadTableAsCSV('masterTable', filename);
    });

    function confirmDeleteAll() {
        Swal.fire({
            title: 'Anda Pasti?',
            text: "Semua notifikasi akan dipadamkan secara kekal!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Padam Semua',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                // document.getElementById('notifList').innerHTML = '<div class="p-4 text-center text-muted">Tiada notifikasi.</div>';
                
                Swal.fire(
                    'Dipadamkan!',
                    'Semua notifikasi telah berjaya dipadam.',
                    'success'
                )
            }
        })
    }

    function markAllRead() {
        const toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true
        });

        toast.fire({
            icon: 'success',
            title: 'Semua notifikasi telah ditanda sebagai dibaca'
        });
        
        document.querySelectorAll('.notif-unread').forEach(el => {
            el.classList.remove('notif-unread');
        });
    }

    function approveRequest(agency, count) {
        Swal.fire({
            title: 'Luluskan Permohonan?',
            html: `Anda akan meluluskan penambahan kuota <b>${count} penerima</b> untuk <b>${agency}</b>. <br><br>Tindakan ini akan menolak baki bajet pusat.`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#198754',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Luluskan',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire(
                    'Berjaya Diluluskan!',
                    'Notifikasi rasmi telah dihantar kepada agensi tersebut.',
                    'success'
                )
            }
        })
    }

    function viewDetails(agency, amount) {
        document.getElementById('modalAgencyName').innerText = agency;
        document.getElementById('modalAmount').innerText = amount;

        var myModal = new bootstrap.Modal(document.getElementById('agencyDetailModal'));
        myModal.show();
    }

    function approveFromModal() {
        var el = document.getElementById('agencyDetailModal');
        var modal = bootstrap.Modal.getInstance(el);
        modal.hide();

        setTimeout(() => {
            approveRequest(document.getElementById('modalAgencyName').innerText, '500');
        }, 500);
    }

    function downloadTableAsCSV(tableId, filename) {
            var csv = [];
            var rows = document.querySelectorAll("#" + tableId + " tr");
            
            for (var i = 0; i < rows.length; i++) {
                var row = [], cols = rows[i].querySelectorAll("td, th");
                for (var j = 0; j < cols.length; j++) {
                    var data = cols[j].innerText.replace(/(\r\n|\n|\r)/gm, "").replace(/(\s\s)/gm, " ").trim();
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

        document.getElementById("exportBtn").addEventListener("click", function() {
            downloadTableAsCSV("auditTable", "Log_Aktiviti_Sistem.csv");
        });

        function toggleFormFields() {
            var cat = document.getElementById("newsCategory").value;
            var textDiv = document.getElementById("textContentDiv");
            var imgDiv = document.getElementById("imageUploadDiv");
            var pdfDiv = document.getElementById("pdfUploadDiv");

            textDiv.classList.remove("d-none");
            imgDiv.classList.add("d-none");
            pdfDiv.classList.add("d-none");

            if (cat === "info") {
                textDiv.classList.add("d-none");
                imgDiv.classList.remove("d-none");
            } else if (cat === "sara" || cat === "skk" || cat === "faq") {
                pdfDiv.classList.remove("d-none");
            }
        }

        const newsModal = new bootstrap.Modal(document.getElementById('addNewsModal'));
        const linkModal = new bootstrap.Modal(document.getElementById('editLinkModal'));

        function openCorrectModal() {
            const activeTabId = document.querySelector('.nav-tabs .nav-link.active').id;
            
            if (activeTabId === 'navbar-tab') {
                openAddLinkModal('panduan');
            } else {
                openAddModal();
            }
        }
        
        function openAddModal() {
            const activeTab = document.querySelector('.nav-link.active').id;
            const catSelect = document.getElementById('newsCategory');
            
            if(activeTab === 'news-tab') catSelect.value = 'news';
            else if(activeTab === 'warning-tab') catSelect.value = 'warning';
            else if(activeTab === 'info-tab') catSelect.value = 'info';
            else if(activeTab === 'sara-tab') catSelect.value = 'sara';
            else if(activeTab === 'skk-tab') catSelect.value = 'skk';
            else if(activeTab === 'faq-tab') catSelect.value = 'faq';

            toggleFormFields();
            newsModal.show();
        }

        function openAddLinkModal(menuGroup) {
            document.getElementById('editLinkModalTitle').innerText = "Tambah Pautan Baru";
            document.getElementById('link_id').value = ""; 
            document.getElementById('menu_group').value = menuGroup;
            document.getElementById('link_name').value = "";
            document.getElementById('link_url').value = "";
            document.getElementById('link_type').selectedIndex = 0;
            
            linkModal.show();
        }

        function openEditLinkModal(id, menu, button) {
            const row = button.closest('tr');
            const linkName = row.cells[0].innerText;
            const linkTypeBadge = row.cells[1].innerText;
            const linkUrl = row.cells[2].innerText;

            document.getElementById('editLinkModalTitle').innerText = "Kemaskini Pautan";
            document.getElementById('link_id').value = id;
            document.getElementById('menu_group').value = menu;
            document.getElementById('link_name').value = linkName;
            document.getElementById('link_url').value = linkUrl;

            const typeSelect = document.getElementById('link_type');
            if(linkTypeBadge === 'PDF') typeSelect.value = 'PDF';
            else if(linkTypeBadge === 'Pautan Luar') typeSelect.value = 'Pautan Luar';
            else typeSelect.value = 'Pautan';
            
            linkModal.show();
        }

function confirmLogout() {
    if(confirm("Adakah anda pasti mahu log keluar?")) {
        window.location.href = "logout.php"; 
    }
}