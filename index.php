<?php
include 'includes/preloader.php';
include 'includes/db_connect.php'; 

// logic for data fetching
function get_homepage_content($conn, $type, $limit = 2) {
    $data = [];
    $limit = (int) $limit; 

    $query = "SELECT content_ID, content_name, date_Created, content_path FROM content WHERE content_type = ? ORDER BY date_Created DESC LIMIT ?";
        
    $stmt = mysqli_prepare($conn, $query);

    // bind parameters
    mysqli_stmt_bind_param($stmt, "si", $type, $limit);

    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $data[] = $row;
        }
    }
    mysqli_stmt_close($stmt);
    return $data;
}

$news_items = get_homepage_content($conn, 'news', 2);

$warning_items = get_homepage_content($conn, 'warning', 2);

$infographic_items = get_homepage_content($conn, 'info', 5);


function format_date_dmy($timestamp) {
    if (empty($timestamp)) return '';
    return date('d F Y', strtotime($timestamp));
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>myBANTUAN</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.min.js"></script>

    <link rel="stylesheet" href="/assets/css/indexStyle.css">
</head>
<body>
    
    <?php include 'includes/navbar-index.php'; ?>


    <div class="banner-container d-flex align-items-center justify-content-center shadow">
        <div class="custom-card p-4" id="kad-utama">
            <div class="mb-3">
            Sistem myBANTUAN merupakan sistem penyeragaman bantuan Kerajaan dibawah Kementerian Kewangan Malaysia
             kepada golongan berpendapatan rendah serta 
            sederhana yang benar-benar berkelayakan dan memerlukan bagi mendepani cabaran kos sara hidup.
            </div>
            
            <div class="d-grid mb-3">
                <a href="account/log-masuk.php" class="btn btn-primary rounded-pill fw-bold" 
                        type="button" > LOG MASUK
                </a>
            </div>

            <div class="divider my-3">
                <span>ATAU PERMOHONAN BAHARU</span>
            </div>

            <div class="d-grid">
                <button class="btn btn-secondary rounded-pill fw-bold" type="button" 
                            data-bs-toggle="modal" 
                data-bs-target="#modal1">PERMOHONAN BAHARU</button>
            </div>

            <div class="modal fade" id="modal1" tabindex="-1" aria-labelledby="loginModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered"> <div class="modal-content">
                    
                    <div class="modal-header bg-primary text-white"> <h5 class="modal-title fw-bold" id="loginModalLabel">Pengesahan Permohonan Baharu</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    
                    <div class="modal-body">
                        <p>Adakah anda ingin meneruskan <strong>PERMOHONAN BAHARU</strong> sekarang?</p>
                    </div>
                    
                    <div class="modal-footer d-flex ">
                        <a href="permohonan.php" type="button" class="btn btn-primary rounded-pill">Ya, teruskan.</a>
                        <button type="button" class="btn btn-outline-secondary rounded-pill" data-bs-dismiss="modal">Batal</button>
                    </div>
                    
                    </div>
                </div>
            </div>
        </div>
        </div>

        </div>

    <div class="container" id="features">
        <div class="row g-4 d-flex align-items-stretch">
            
            <div class="col-lg-4 col-md-6 d-flex">
                <div class="d-flex flex-column w-100">
                    <h4 class="mb-3 info-heading bordered-heading info-line">Maklumat Terkini</h4>
                    
                    <div class="card-main-info info-line flex-grow-1 d-flex flex-column justify-content-between"> 
                        <div>
                            <ul class="list-unstyled text-start w-100 mb-4">
                                <?php if (!empty($news_items)): ?>
                                    <?php foreach ($news_items as $item): ?>
                                        <li class="mb-4">
                                            <a href="info/maklumat-terkini.php?id=<?php echo $item['content_ID']; ?>" class="text-decoration-none d-block">
                                                <h6 class="text-primary fw-bold mb-0"><?php echo htmlspecialchars($item['content_name']); ?></h6>
                                                <p class="mb-0 text-muted small"><?php echo format_date_dmy($item['date_Created']); ?></p>
                                            </a>
                                        </li>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <li class="mb-4 text-center text-muted">Tiada maklumat terkini.</li>
                                <?php endif; ?>
                            </ul>
                        </div>
                        <div class="mt-auto text-center pt-3 border-top">
                            <a href="info/maklumat-terkini.php" class="btn btn-link px-0 text-decoration-none fw-bold">Lihat Maklumat Selanjutnya <i class="bi bi-arrow-right"></i></a>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-4 col-md-6 d-flex">
                <div class="d-flex flex-column w-100">
                    <h4 class="mb-3 info-heading bordered-heading warning-line">Notis Amaran</h4>
                    
                    <div class="card-main-info warning-line flex-grow-1 d-flex flex-column justify-content-between">
                        <div>
                            <ul class="list-unstyled text-start w-100 mb-4">
                                <?php if (!empty($warning_items)): ?>
                                    <?php foreach ($warning_items as $item): ?>
                                        <li class="mb-4">
                                            <a href="info/notis-amaran.php?id=<?php echo $item['content_ID']; ?>" class="text-decoration-none d-block">
                                                <h6 class="text-danger fw-bold mb-0"><?php echo htmlspecialchars($item['content_name']); ?></h6>
                                                <p class="mb-0 text-muted small">Diterbitkan: <?php echo format_date_dmy($item['date_Created']); ?></p>
                                            </a>
                                        </li>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <li class="mb-4 text-center text-muted">Tiada notis amaran aktif.</li>
                                <?php endif; ?>
                            </ul>
                        </div>
                        <div class="mt-auto text-center pt-3 border-top">
                            <a href="info/notis-amaran.php" class="btn btn-link px-0 text-decoration-none fw-bold text-danger">Lihat Notis Selanjutnya <i class="bi bi-arrow-right"></i></a>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-4 col-md-12 d-flex flex-column">
                
                <div class="card-stack flex-grow-1">
                    <a href="info/skim-khairat-kematian.php" class="card-custom mb-3"> 
                        <div class="icon-wrapper">
                            <img src="assets/image/icon/people-fill.svg" alt="skk" style="height:50px; margin-bottom:10px;">
                        </div>
                        <h6 class="fw-bold mb-0">Skim Khairat Kematian</h6>
                    </a>
                    
                    <a href="info/sumbangan-asas-rahmah.php" class="card-custom">
                        <div class="icon-wrapper">
                            <img src="assets/image/logo/logo-sara.svg" alt="sara" style="height:50px; margin-bottom:10px;">
                        </div>
                        <h6 class="fw-bold mb-0">Sumbangan Asas Rahmah (SARA)</h6>
                    </a>
                </div>
            </div>
            
        </div>
    </div>

    <div class="container" id="infografik">
        <div class="row text-center">
            <div class="col-12">
                <h4 class="mb-3 info-heading bordered-heading info-line">Hebahan Infografik</h4>
            </div>
        </div>

        <div id="infografikCarousel" class="carousel slide" data-bs-ride="carousel">
            
            <a href="info/hebahan-infografik.php" aria-label="Lihat semua Infografik">
                
                <div class="carousel-indicators">
                    <?php if (!empty($infographic_items)): ?>
                        <?php foreach($infographic_items as $index => $item): ?>
                            <button type="button" data-bs-target="#infografikCarousel" data-bs-slide-to="<?php echo $index; ?>" class="<?php echo ($index === 0) ? 'active' : ''; ?>" aria-current="<?php echo ($index === 0) ? 'true' : 'false'; ?>" aria-label="Slide <?php echo $index + 1; ?>"></button>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="carousel-inner">
                    <?php if (!empty($infographic_items)): ?>
                        <?php foreach($infographic_items as $index => $item): ?>
                            <div class="carousel-item <?php echo ($index === 0) ? 'active' : ''; ?>">
                                <?php 
                                    $img_path = !empty($item['content_path']) ? $item['content_path'] : 'https://via.placeholder.com/1200x400?text=Tiada+Imej+Infografik';
                                ?>
                                <img src="<?php echo htmlspecialchars($img_path); ?>" class="d-block w-100 carousel-img-custom" alt="<?php echo htmlspecialchars($item['content_name']); ?>">
                                <div class="carousel-caption d-none d-md-block bg-dark bg-opacity-50 rounded">
                                    <h5><?php echo htmlspecialchars($item['content_name']); ?></h5>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="carousel-item active">
                            <img src="https://via.placeholder.com/1200x400?text=Tiada+Infografik+Terkini" class="d-block w-100 carousel-img-custom" alt="Tiada Data">
                        </div>
                    <?php endif; ?>
                </div>
                
            </a> 
            
            <button class="carousel-control-prev" type="button" data-bs-target="#infografikCarousel" data-bs-slide="prev">
                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Previous</span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#infografikCarousel" data-bs-slide="next">
                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Next</span>
            </button>
        </div>
    </div>


    <a id="goToTopBtn" href="#top" class="btn btn-light rounded-circle shadow">
        <i class="bi bi-arrow-up"></i> 
    </a>

    <?php include 'includes/footer-index.php'; ?>

    <?php 
        if (isset($conn)) {
            mysqli_close($conn); 
        }
    ?>
</body>
<script src="js/main.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</html>