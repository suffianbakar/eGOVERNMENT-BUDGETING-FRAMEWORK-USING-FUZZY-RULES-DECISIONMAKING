<?php
include '../includes/preloader.php';
include '../includes/db_connect.php'; 

// get data from database
$contents = [];
$query = "SELECT content_ID, content_name, content_path, content_details, date_Created 
          FROM content 
          WHERE content_type = 'warning' 
          ORDER BY date_Created DESC";

$result = mysqli_query($conn, $query);

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $contents[] = [
            'id' => $row['content_ID'], 
            'title' => $row['content_name'], 
            'date' => date('d M Y', strtotime($row['date_Created'])), 
            'file_path' => $row['content_path'] ?? '', 
            'content' => $row['content_details'] ?? ''
        ];
    }
}

// determine active id
$active_id = isset($_GET['id']) ? $_GET['id'] : (count($contents) > 0 ? $contents[0]['id'] : 0);
$active_data = null;
foreach($contents as $c) {
    if ($c['id'] == $active_id) {
        $active_data = $c;
        break;
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>myBANTUAN - Notis Amaran</title>
    
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/indexStyle.css">
</head>
<body>
    <?php include '../includes/navbar-index-info.php'; ?>

    <div class="container" id="features-page">
        <div class="container-fluid py-3 breadcrumb-bg">
            <div class="container">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="/index.php">Laman Utama</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Notis Amaran</li>
                    </ol>
                </nav>
            </div>
        </div>

        <div class="container my-5" id="info-page-content">
            <div class="row g-5">

                <div class="col-lg-4 d-flex flex-column">
                    <h2 class="fw-bold mb-4 text-danger">Notis Amaran</h2> 
                    
                    <div class="list-group side-nav-list shadow-sm">
                        <?php if (empty($contents)): ?>
                            <div class="list-group-item text-muted">Tiada notis amaran terkini.</div>
                        <?php else: ?>
                            <?php foreach($contents as $row): ?>
                                <?php 
                                $isActive = ($row['id'] == $active_id) ? 'active border-danger fw-bold' : ''; 
                                ?>
                                <a href="?id=<?php echo $row['id']; ?>" class="list-group-item list-group-item-action <?php echo $isActive; ?>">
                                    <div class="d-flex w-100 justify-content-between align-items-center">
                                        <span class="<?php echo ($row['id'] == $active_id) ? 'text-danger' : ''; ?>">
                                            <i class="bi bi-exclamation-triangle-fill me-2"></i> 
                                            <?php echo htmlspecialchars($row['title']); ?>
                                        </span>
                                    </div>
                                    <small class="text-muted d-block mt-1 ps-4" style="font-size: 0.75rem;">
                                        <?php echo $row['date']; ?>
                                    </small>
                                </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="col-lg-8">
                    <?php if ($active_data): ?>
                        <div class="content-card card card-info-content h-100 p-4 border-danger border-top-0 border-end-0 border-bottom-0 border-start-4 shadow-sm">
                            
                            <h4 class="fw-bold text-danger text-uppercase mb-2">
                                <i class="bi bi-megaphone-fill me-2"></i>
                                <?php echo htmlspecialchars($active_data['title']); ?>
                            </h4>
                            <div class="text-muted small mb-3">
                                Diterbitkan pada: <?php echo $active_data['date']; ?>
                            </div>
                            <hr>

                            <div class="mt-3 text-dark content-body" style="line-height: 1.8;">
                                <?php 
                                    echo !empty($active_data['content']) ? $active_data['content'] : "<em>Sila rujuk dokumen lampiran untuk maklumat lanjut.</em>"; 
                                ?>
                            </div>

                            <?php 
                                $file_path_db = $active_data['file_path'];
                                $display_path = !empty($file_path_db) ? "../" . $file_path_db : '';
                                
                                $is_image = !empty($display_path) && preg_match('/\.(jpg|jpeg|png|gif)$/i', $display_path);
                                $is_pdf = !empty($display_path) && preg_match('/\.pdf$/i', $display_path);
                            ?>

                            <?php if ($is_image): ?>
                                <div class="mt-4 text-center">
                                    <img src="<?php echo htmlspecialchars($display_path); ?>" class="img-fluid rounded shadow border" alt="Gambar Lampiran">
                                </div>
                            <?php endif; ?>

                            <?php if ($is_pdf): ?>
                                <div class="alert alert-danger mt-4 d-flex align-items-center">
                                    <i class="bi bi-file-earmark-pdf-fill fs-2 me-3"></i>
                                    <div>
                                        <strong>Dokumen Rasmi:</strong><br>
                                        <a href="<?php echo htmlspecialchars($display_path); ?>" class="text-danger fw-bold text-decoration-none" target="_blank">
                                            Lihat / Muat Turun PDF <i class="bi bi-box-arrow-up-right small ms-1"></i>
                                        </a>
                                    </div>
                                </div>
                                <div class="ratio ratio-16x9 border mt-2">
                                    <iframe src="<?php echo htmlspecialchars($display_path); ?>"></iframe>
                                </div>
                            <?php endif; ?>

                        </div>
                    <?php else: ?>
                        <div class="alert alert-light text-center border p-5">
                            <i class="bi bi-shield-check fs-1 text-success mb-3"></i>
                            <h5>Tiada Notis Dipilih</h5>
                            <p class="text-muted">Sila pilih tajuk notis dari senarai di sebelah kiri.</p>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>

    <a id="goToTopBtn" href="#top" class="btn btn-light rounded-circle shadow">
        <i class="bi bi-arrow-up"></i> 
    </a>

    <?php include '../includes/footer-index-info.php'; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        window.onscroll = function() {
            if (document.body.scrollTop > 20 || document.documentElement.scrollTop > 20) {
                document.getElementById("goToTopBtn").style.display = "block";
            } else {
                document.getElementById("goToTopBtn").style.display = "none";
            }
        };
    </script>
</body>
</html>