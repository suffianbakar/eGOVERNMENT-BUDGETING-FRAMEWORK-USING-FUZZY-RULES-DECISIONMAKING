<?php
session_start();
include '../../includes/db_connect.php';
    
if (!isset($_SESSION['staff_ID'])) {
    header("Location: ../../account/log-masuk.php?role=agensi");
    exit();
}

// get current staff ID from session
$currentStaffID = $_SESSION['staff_ID'] ?? 1; 

// form submission handling
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['hantar_tiket'])) {
    
    // get form data and sanitize
    $subject = mysqli_real_escape_string($conn, $_POST['ticket_subject']);
    $category = mysqli_real_escape_string($conn, $_POST['ticket_category']);
    $details = mysqli_real_escape_string($conn, $_POST['ticket_details']);
    
    // get current date for ticket reference (format: TKT-YYYYMM-XXXX)
    $prefix = "TKT-" . date("Ym") . "-";
    $rand = rand(1000, 9999);
    $ticketRef = $prefix . $rand;

    // 3attachment file upload handling
    $attachmentName = "";
    if (isset($_FILES['ticket_attachment']) && $_FILES['ticket_attachment']['error'] == 0) {
        $targetDir = "../../assets/uploads/tickets/";
        
        if (!file_exists($targetDir)) {
            mkdir($targetDir, 0777, true);
        }

        $fileName = time() . "_" . basename($_FILES["ticket_attachment"]["name"]);
        $targetFilePath = $targetDir . $fileName;
        $fileType = pathinfo($targetFilePath, PATHINFO_EXTENSION);

        // allow certain file formats
        $allowTypes = array('jpg', 'png', 'jpeg', 'pdf', 'doc', 'docx');
        if (in_array(strtolower($fileType), $allowTypes)) {
            if (move_uploaded_file($_FILES["ticket_attachment"]["tmp_name"], $targetFilePath)) {
                $attachmentName = $fileName;
            }
        }
    }

    // insert into database
    $sqlInsert = "INSERT INTO ticket (
                    applicant_ID, 
                    staff_ID, 
                    ticket_reference, 
                    sender_type, 
                    ticket_category, 
                    ticket_subject, 
                    ticket_details, 
                    ticket_attachment, 
                    ticket_status
                  ) VALUES (
                    0, 
                    '$currentStaffID', 
                    '$ticketRef', 
                    'S', 
                    '$category', 
                    '$subject', 
                    '$details', 
                    '$attachmentName', 
                    'Baru'
                  )";

    if (mysqli_query($conn, $sqlInsert)) {
        echo "<script>alert('Tiket berjaya dibuka! No Rujukan: $ticketRef'); window.location.href='maklum-balas.php';</script>";
    } else {
        echo "<script>alert('Ralat: " . mysqli_error($conn) . "');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>myBANTUAN - Tambah Tiket Baru</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/adminStyle.css">
</head>
<body>
    <?php include '../../includes/preloader-account.php'; ?>
    <?php include "../../includes/admin/sidebar-5.php"; ?>

    <div class="content" id="main-content">
        
        <?php include "../../includes/admin/navbar.php"; ?>

        <div class="container-fluid p-5">
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Papan Pemuka</a></li>
                    <li class="breadcrumb-item"><a href="maklum-balas.php" class="text-decoration-none">Pusat Maklum Balas</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Tambah Tiket</li>
                </ol>
            </nav>

            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white py-3">
                            <h5 class="mb-0 fw-bold text-primary">
                                <i class="bi bi-pencil-square me-2"></i>Buka Tiket Baru
                            </h5>
                        </div>
                        <div class="card-body p-4">
                            
                            <form action="" method="POST" enctype="multipart/form-data">
                                <div class="row mb-3">
                                    <div class="col-md-4">
                                        <label class="form-label fw-bold">Kategori Isu</label>
                                        <select class="form-select" name="ticket_category" required>
                                            <option value="" selected disabled>- Pilih Kategori -</option>
                                            <option value="Aduan Sistem (Bug)">Aduan Sistem (Bug)</option>
                                            <option value="Pertanyaan Dasar (Policy)">Pertanyaan Dasar (Policy)</option>
                                            <option value="Cadangan Penambahbaikan">Cadangan Penambahbaikan</option>
                                            <option value="Masalah Akaun">Masalah Akaun</option>
                                            <option value="Lain-lain">Lain-lain</option>
                                        </select>
                                    </div>
                                    <div class="col-md-8">
                                        <label class="form-label fw-bold">Tajuk Tiket</label>
                                        <input type="text" class="form-control" name="ticket_subject" placeholder="Contoh: Ralat semasa menjana laporan bulanan" required>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-bold">Butiran Lanjut</label>
                                    <textarea class="form-control" name="ticket_details" rows="6" placeholder="Sila nyatakan perincian masalah, langkah-langkah untuk replicate isu, atau pertanyaan anda dengan jelas..." required></textarea>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label fw-bold">Lampiran (Gambar/Dokumen)</label>
                                    <input class="form-control" type="file" name="ticket_attachment" accept=".jpg,.jpeg,.png,.pdf,.doc,.docx">
                                    <div class="form-text">Format dibenarkan: JPG, PNG, PDF, DOCX. Maks: 5MB.</div>
                                </div>

                                <hr>
                                
                                <div class="d-flex justify-content-end gap-2">
                                    <a href="maklum-balas.php" class="btn btn-light border">Batal</a>
                                    <button type="submit" name="hantar_tiket" class="btn btn-primary px-4">
                                        <i class="bi bi-send me-2"></i> Hantar Tiket
                                    </button>
                                </div>

                            </form>
                        </div>
                    </div>
                </div>
            </div>

        </div>
        <?php include "../../includes/admin/footer.php"; ?>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/admin/admin.js"></script>
</body>
</html>