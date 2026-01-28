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


document.addEventListener('DOMContentLoaded', function() {
    const rejectModal = document.getElementById('rejectModal');
    if (rejectModal) {
        rejectModal.addEventListener('show.bs.modal', event => {
            const button = event.relatedTarget;
            
            const recipientId = button.getAttribute('data-id');
            const reason = button.getAttribute('data-reason');

            const modalAppId = rejectModal.querySelector('#modalAppId');
            const modalReasonText = rejectModal.querySelector('#modalReasonText');

            modalAppId.textContent = recipientId;
            modalReasonText.textContent = reason;
        });
    }
});

    function previewImage(input) {
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function (e) {
                var imgElement = document.getElementById('profileImagePreview');
                var initialDiv = document.getElementById('fbInitial');
                
                imgElement.src = e.target.result;
                imgElement.classList.remove('d-none');
                imgElement.style.display = 'block';
                
                if (initialDiv) {
                    initialDiv.classList.add('d-none');
                    initialDiv.classList.remove('d-flex');
                }
            }
            reader.readAsDataURL(input.files[0]);
        }
    }

    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', (e) => {
            const btn = form.querySelector('button[type="submit"]');
            if (btn) {
                const originalText = btn.innerHTML;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Memproses...';
                btn.style.opacity = '0.8';
                btn.style.pointerEvents = 'none'; 
            }
        });
    });


function confirmLogout() {
    if(confirm("Adakah anda pasti mahu log keluar?")) {
        window.location.href = "logout.php"; 
    }
}
