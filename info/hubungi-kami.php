<?php
include '../includes/preloader.php';
include '../includes/db_connect.php'; 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>myBANTUAN - Hubungi Kami</title>
</head>
<body>
    <?php include '../includes/navbar-index-info.php'; ?>

    <div class="container" id="features-page">
        <div class="container-fluid py-3 breadcrumb-bg">
            <div class="container">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="/index.php">Laman Utama</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Hubungi Kami</li>
                    </ol>
                </nav>
            </div>
        </div>

        <div class="container my-5" id="info-page-content">
            <div class="row g-5">

                <div class="col-lg-4 d-flex flex-column">
                    <h2 class="fw-bold mb-4">Hubungi Kami</h2>
                    
                    <div class="list-group side-nav-list" id="faq-side-nav">
                        <a href="#content-str1" class="list-group-item list-group-item-action active" data-target="content-str1" aria-current="true">
                            Hotline BKK
                        </a>
                        <a href="#content-str2" class="list-group-item list-group-item-action" data-target="content-str2">
                            Hotline MOF
                        </a>
                        <a href="#content-str3" class="list-group-item list-group-item-action" data-target="content-str3">
                            e-Mel
                        </a>
                        <a href="#content-str4" class="list-group-item list-group-item-action" data-target="content-str4">
                            Alamat
                        </a>
                    </div>
                </div>

                <div class="col-lg-8" id="faq-content-area">
                    
                    <div id="content-str1" class="content-card card card-info-content h-100 p-4">
                        <h5 class="fw-bold text-primary">Hotline BKK</h5>
                        <hr>
                        <ul class="list-unstyled info-list mt-3">
                            <li class="mb-2"><i class="bi bi-telephone-fill text-primary me-2"></i> 1-800-88-2747</li>
                            <li><i class="bi bi-clock-fill text-primary me-2"></i> Waktu Operasi: 9.00 pagi - 5.00 petang</li>
                        </ul>
                    </div>

                    <div id="content-str2" class="content-card card card-info-content h-100 p-4 d-none">
                        <h5 class="fw-bold text-primary">Hotline MOF</h5>
                        <hr>
                        <ul class="list-unstyled info-list mt-3">
                            <li><i class="bi bi-telephone-fill text-primary me-2"></i> 03-8882 4565 / 03-8882 4566</li>
                        </ul>
                    </div>
                    
                    <div id="content-str3" class="content-card card card-info-content h-100 p-4 d-none">
                        <h5 class="fw-bold text-primary">e-Mel</h5>
                        <hr>
                        <ul class="list-unstyled info-list mt-3">
                            <li><i class="bi bi-envelope-fill text-primary me-2"></i> str@treasury.gov.my</li>
                        </ul>
                    </div>

                    <div id="content-str4" class="content-card card card-info-content h-100 p-4 d-none">
                        <h5 class="fw-bold text-primary">Alamat</h5>
                        <hr>
                        <ul class="list-unstyled info-list mt-3">
                            <li class="d-flex">
                                <i class="bi bi-geo-alt-fill text-primary me-2 mt-1"></i>
                                <div>
                                    Sekretariat STR,<br>
                                    Pejabat Belanjawan Negara Kementerian Kewangan Malaysia (MOF),<br>
                                    Presint 2,<br>
                                    62592 Putrajaya.
                                </div>
                            </li>
                        </ul>
                    </div>
                    
                </div>
            </div>
        </div>
    </div>

    <a id="goToTopBtn" href="#top" class="btn btn-light rounded-circle shadow" style="display: none; position: fixed; bottom: 20px; right: 20px; z-index: 99;">
        <i class="bi bi-arrow-up"></i> 
    </a>

    <?php include '../includes/footer-index-info.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // tab switching logic
            const navLinks = document.querySelectorAll('#faq-side-nav a');
            const contentCards = document.querySelectorAll('.content-card');

            navLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault(); 
                    
                    const targetId = this.getAttribute('data-target');
                    
                    navLinks.forEach(nav => nav.classList.remove('active'));
                    this.classList.add('active'); 
                    
                    contentCards.forEach(card => {
                        card.classList.add('d-none'); //hide all
                        if (card.id === targetId) {
                            card.classList.remove('d-none'); // showing target
                        }
                    });
                });
            });

            // Go to Top Button Logic
            const goToTopBtn = document.getElementById("goToTopBtn");
            window.onscroll = function() {
                if (document.body.scrollTop > 20 || document.documentElement.scrollTop > 20) {
                    goToTopBtn.style.display = "block";
                } else {
                    goToTopBtn.style.display = "none";
                }
            };
        });
    </script>
</body>
</html>