<?php
include '../includes/preloader.php';
include '../includes/db_connect.php'; 

// get year from query parameter or default to current year
$current_year = date('Y');
$selected_year = isset($_GET['tahun']) ? filter_var($_GET['tahun'], FILTER_VALIDATE_INT) : $current_year;

if (!$selected_year) {
    $selected_year = $current_year; // fallback if input is invalid
}

// get data from database
$infographics = [];
$query = "SELECT content_ID, content_name, content_path, date_Created 
          FROM content 
          WHERE content_type = 'info' AND YEAR(date_Created) = ? 
          ORDER BY date_Created DESC";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "s", $selected_year);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $db_path = $row['content_path'];
        $display_path = !empty($db_path) ? "../" . $db_path : 'https://via.placeholder.com/600x800?text=Tiada+Imej';

        $infographics[] = [
            'id' => $row['content_ID'], 
            'title' => $row['content_name'], 
            'image_path' => $display_path, 
            'date' => date('d M Y', strtotime($row['date_Created']))
        ];
    }
    mysqli_stmt_close($stmt);
}

// determine page title
if ($selected_year != $current_year) {
    $page_title = "Arkib Infografik " . $selected_year;
} else {
    $page_title = "Semua Infografik Terkini " . $current_year;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>myBANTUAN - Hebahan Infografik</title>
</head>
<body>
    <?php include '../includes/navbar-index-info.php'; ?>

    <div class="container" id="features-page">
        <div class="container-fluid py-3 breadcrumb-bg">
            <div class="container">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="/index.php">Laman Utama</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Hebahan Infografik</li>
                    </ol>
                </nav>
            </div>
        </div>

        <div class="container my-5" id="info-page-content">
            <div class="row g-5">

                <div class="col-lg-3 d-flex flex-column">
                    <h3 class="fw-bold mb-4 text-primary">Hebahan Infografik</h3>
                    
                    <div class="list-group side-nav-list shadow-sm">
                        <a href="?tahun=<?php echo $current_year; ?>" 
                           class="list-group-item list-group-item-action <?php echo ($selected_year == $current_year) ? 'active fw-bold' : ''; ?>">
                            <i class="bi bi-images me-2"></i> Infografik Terkini (<?php echo $current_year; ?>)
                        </a>

                        <a href="?tahun=<?php echo $current_year - 1; ?>" 
                           class="list-group-item list-group-item-action <?php echo ($selected_year == $current_year - 1) ? 'active fw-bold' : 'text-muted'; ?>">
                            <i class="bi bi-archive me-2"></i> Arkib (<?php echo $current_year - 1; ?>)
                        </a>
                        
                        </div>
                </div>

                <div class="col-lg-9">
                    <div class="content-card card card-info-content p-4 border-0 shadow-sm min-vh-50">
                        
                        <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-2">
                            <h5 class="fw-bold text-dark m-0"><?php echo $page_title; ?></h5>
                            <span class="badge bg-light text-dark border"><?php echo count($infographics); ?> Imej</span>
                        </div>

                        <?php if (empty($infographics)): ?>
                            <div class="text-center py-5 text-muted">
                                <i class="bi bi-images fs-1 opacity-50 mb-3 d-block"></i>
                                <p>Tiada infografik dijumpai untuk tahun ini.</p>
                            </div>
                        <?php else: ?>
                            
                            <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 g-4">
                                <?php foreach($infographics as $img): ?>
                                    <div class="col">
                                        <div class="card h-100 border-0 bg-transparent">
                                            <a href="#" data-bs-toggle="modal" data-bs-target="#infographicModal" 
                                               data-img-src="<?php echo htmlspecialchars($img['image_path']); ?>" 
                                               data-img-alt="<?php echo htmlspecialchars($img['title']); ?>">
                                                <img src="<?php echo htmlspecialchars($img['image_path']); ?>" 
                                                     class="img-fluid rounded shadow-sm gallery-thumb bg-white" 
                                                     alt="<?php echo htmlspecialchars($img['title']); ?>" loading="lazy">
                                            </a>
                                            
                                            <div class="mt-2">
                                                <div class="img-caption text-dark" title="<?php echo htmlspecialchars($img['title']); ?>">
                                                    <?php echo htmlspecialchars($img['title']); ?>
                                                </div>
                                                <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">
                                                    <i class="bi bi-calendar3 me-1"></i> <?php echo $img['date']; ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                        <?php endif; ?>
                        
                    </div>
                </div>

            </div>
        </div>
    </div>

    <a id="goToTopBtn" href="#top" class="btn btn-primary rounded-circle shadow" style="display:none; position:fixed; bottom:20px; right:20px; z-index:99;">
        <i class="bi bi-arrow-up"></i> 
    </a>

    <?php include '../includes/footer-index-info.php'; ?>

    <div class="modal fade" id="infographicModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content bg-transparent border-0 shadow-none">
                <div class="modal-header border-0 p-0 mb-2">
                    <h5 class="modal-title text-white fw-bold text-shadow me-auto fs-5" id="modalImageTitle"></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center p-0 d-flex justify-content-center">
                    <img src="" id="fullInfographicImage" class="img-fluid rounded shadow-lg" alt="Infografik Penuh">
                </div>
            </div>
        </div>
    </div>

    <script src="js/main.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // modal logic
            const infoModal = document.getElementById('infographicModal');
            if (infoModal) {
                infoModal.addEventListener('show.bs.modal', event => {
                    const button = event.relatedTarget;
                    const imgSrc = button.getAttribute('data-img-src');
                    const imgAlt = button.getAttribute('data-img-alt');
                    
                    const modalTitle = infoModal.querySelector('.modal-title');
                    const modalImg = infoModal.querySelector('#fullInfographicImage');
                    
                    modalTitle.textContent = imgAlt;
                    modalImg.src = imgSrc;
                    modalImg.alt = imgAlt;
                });
            }

            window.onscroll = function() {
                if (document.body.scrollTop > 20 || document.documentElement.scrollTop > 20) {
                    document.getElementById("goToTopBtn").style.display = "block";
                } else {
                    document.getElementById("goToTopBtn").style.display = "none";
                }
            };
        });
    </script>

</body>
</html>