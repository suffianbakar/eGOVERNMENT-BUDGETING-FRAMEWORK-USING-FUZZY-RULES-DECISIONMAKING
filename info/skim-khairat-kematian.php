<?php
include '../includes/preloader.php';
include '../includes/db_connect.php'; 

// get data from database
$contents = [];
$query = "SELECT content_ID, content_name, content_path, content_details, date_Created 
          FROM content 
          WHERE content_type = 'skk' 
          ORDER BY date_Created DESC";

$result = mysqli_query($conn, $query);

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $contents[] = [
            'id' => $row['content_ID'], 
            'title' => $row['content_name'], 
            'file_path' => $row['content_path'] ?? '',
            'content' => $row['content_details'] ?? '', // get real content
            'date' => $row['date_Created']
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

// Helper for check file extension
function get_extension($path) {
    return strtolower(pathinfo($path, PATHINFO_EXTENSION));
}
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyBantuan - Skim Khairat Kematian</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/indexStyle.css"> </head>
<body>
    <?php include '../includes/navbar-index-info.php'; ?>

    <div class="container" id="features-page">
        <div class="container-fluid py-3 breadcrumb-bg mb-4">
            <div class="container">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="/index.php">Laman Utama</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Skim Khairat Kematian</li>
                    </ol>
                </nav>
            </div>
        </div>

        <div class="container my-5" id="info-page-content">
            <div class="row g-5">

                <div class="col-lg-4 d-flex flex-column">
                    <h3 class="fw-bold mb-4 text-primary">Skim Khairat Kematian</h3> 
                    
                    <div class="list-group side-nav-list shadow-sm">
                        <?php if (empty($contents)): ?>
                            <div class="list-group-item text-muted">Tiada maklumat SKK buat masa ini.</div>
                        <?php else: ?>
                            <?php foreach($contents as $row): ?>
                                <?php 
                                $isActive = ($row['id'] == $active_id) ? 'active' : ''; 
                                $ext = get_extension($row['file_path']);
                                $icon = 'bi-file-text';
                                if($ext == 'pdf') $icon = 'bi-file-pdf text-danger';
                                elseif(in_array($ext, ['jpg','jpeg','png'])) $icon = 'bi-image text-success';
                                elseif(filter_var($row['file_path'], FILTER_VALIDATE_URL)) $icon = 'bi-link-45deg text-info';
                                ?>
                                <a href="?id=<?php echo $row['id']; ?>" class="list-group-item list-group-item-action <?php echo $isActive; ?> d-flex align-items-center">
                                    <i class="bi <?php echo $icon; ?> fs-5 me-3"></i>
                                    <div>
                                        <div class="fw-bold"><?php echo htmlspecialchars($row['title']); ?></div>
                                        <small class="<?php echo $isActive ? 'text-light' : 'text-muted'; ?>">
                                            <?php echo date('d M Y', strtotime($row['date'])); ?>
                                        </small>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="col-lg-8">
                    <?php if ($active_data): ?>
                        <div class="card shadow-sm border-0 h-100 p-4 rounded-3">
                            <h2 class="fw-bold text-dark mb-2"><?php echo htmlspecialchars($active_data['title']); ?></h2>
                            <div class="text-muted small mb-3">
                                <i class="bi bi-calendar3"></i> Dikemaskini: <?php echo date('d F Y', strtotime($active_data['date'])); ?>
                            </div>
                            <hr>

                            <div class="content-body text-secondary mb-4" style="line-height: 1.8;">
                                <?php echo $active_data['content']; ?>
                            </div>

                            <?php 
                                $db_path = $active_data['file_path'];
                                $real_path = "../" . $db_path; 
                                $ext = get_extension($db_path);
                                $is_url = filter_var($db_path, FILTER_VALIDATE_URL);
                            ?>

                            <?php if (!empty($db_path)): ?>
                                <div class="bg-light p-3 rounded border">
                                    <h6 class="fw-bold text-dark mb-3"><i class="bi bi-paperclip"></i> Lampiran & Pautan</h6>

                                    <?php if ($is_url): ?>
                                        <div class="alert alert-primary d-flex align-items-center">
                                            <i class="bi bi-globe fs-3 me-3"></i>
                                            <div>
                                                <strong>Pautan Luar:</strong><br>
                                                <a href="<?php echo $db_path; ?>" target="_blank" class="text-decoration-none text-break"><?php echo $db_path; ?></a>
                                            </div>
                                        </div>

                                    <?php elseif ($ext == 'pdf'): ?>
                                        <div class="ratio ratio-16x9 border bg-white mb-2">
                                            <iframe src="<?php echo $real_path; ?>" title="PDF Preview"></iframe>
                                        </div>
                                        <a href="<?php echo $real_path; ?>" class="btn btn-danger w-100" download>
                                            <i class="bi bi-file-pdf"></i> Muat Turun PDF
                                        </a>

                                    <?php elseif (in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])): ?>
                                        <img src="<?php echo $real_path; ?>" class="img-fluid rounded shadow-sm border mb-2" alt="Lampiran">
                                        <a href="<?php echo $real_path; ?>" class="btn btn-success w-100" download>
                                            <i class="bi bi-download"></i> Muat Turun Gambar
                                        </a>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                        </div>
                    <?php else: ?>
                        <div class="alert alert-light border text-center p-5">
                            <i class="bi bi-folder2-open fs-1 text-muted"></i>
                            <p class="text-muted mt-3">Sila pilih dokumen dari senarai di sebelah kiri.</p>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>

    <a id="goToTopBtn" href="#top" class="btn btn-primary rounded-circle shadow" style="display:none; position:fixed; bottom:20px; right:20px; z-index:99;">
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