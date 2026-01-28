<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ensure admin is logged in
if (!isset($_SESSION['staff_ID'])) {
    header("Location: ../../account/log-masuk.php?role=admin");
    exit();
}
include '../../includes/db_connect.php'; 

$staff_ID = $_SESSION['staff_ID'];

// content fetch functions
function get_content_by_type($conn, $content_type) {
    $query = "
        SELECT 
            c.content_ID, 
            c.content_name, 
            c.content_type, 
            c.content_path,
            c.content_details, 
            c.date_Created,
            s.staff_name
        FROM content c
        JOIN staff s ON c.staff_ID = s.staff_ID
        WHERE c.content_type = ? OR c.content_type LIKE ?
        ORDER BY c.date_Created DESC";

    $stmt = mysqli_prepare($conn, $query);
    $search_type = $content_type . '%';
    mysqli_stmt_bind_param($stmt, "ss", $content_type, $search_type);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $data = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $data[] = $row;
    }
    mysqli_stmt_close($stmt);
    return $data;
}

function get_navbar_links($conn, $menu_group) {
    $content_type = 'link_' . $menu_group;
    $data = [];
    $query = "SELECT content_ID, content_name, content_path, date_Created FROM content WHERE content_type = ? ORDER BY content_ID ASC"; 
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "s", $content_type);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    while ($row = mysqli_fetch_assoc($result)) {
        $link_type = 'Pautan'; 
        if (strpos($row['content_path'], 'http') === 0 || strpos($row['content_path'], 'www') === 0) {
            $link_type = 'Pautan Luar';
        } elseif (strpos($row['content_path'], '.pdf') !== false) {
            $link_type = 'PDF';
        }
        $row['link_type'] = $link_type;
        $data[] = $row;
    }
    mysqli_stmt_close($stmt);
    return $data;
}

// take data from database
$content_data = [
    'news' => get_content_by_type($conn, 'news'),
    'warning' => get_content_by_type($conn, 'warning'),
    'info' => get_content_by_type($conn, 'info'),
    'sara' => get_content_by_type($conn, 'sara'),
    'skk' => get_content_by_type($conn, 'skk'),
    'faq' => get_content_by_type($conn, 'faq'),
];

$menu_panduan = get_navbar_links($conn, 'panduan');
$menu_borang = get_navbar_links($conn, 'borang');
$menu_pantas = get_navbar_links($conn, 'pantas');

function get_file_type_badge($content_path) {
    if (empty($content_path)) return '<span class="badge bg-secondary">Teks</span>';
    
    if (filter_var($content_path, FILTER_VALIDATE_URL)) {
        return '<span class="badge bg-info"><i class="bi bi-link-45deg"></i> Pautan</span>';
    }

    $extension = pathinfo($content_path, PATHINFO_EXTENSION);
    if (in_array(strtolower($extension), ['jpg', 'jpeg', 'png', 'gif'])) return '<span class="badge bg-warning"><i class="bi bi-image"></i> Imej</span>';
    if (strtolower($extension) === 'pdf') return '<span class="badge bg-danger"><i class="bi bi-file-pdf"></i> PDF</span>';
    return '<span class="badge bg-primary">Lain-lain</span>';
}

// message status alert
$status_alert = '';
if (isset($_SESSION['success_message'])) {
    $status_alert = '<div class="alert alert-success alert-dismissible fade show" role="alert">' . $_SESSION['success_message'] . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
    unset($_SESSION['success_message']);
} elseif (isset($_SESSION['error_message'])) {
    $status_alert = '<div class="alert alert-danger alert-dismissible fade show" role="alert">' . $_SESSION['error_message'] . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
    unset($_SESSION['error_message']);
}

mysqli_close($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>myBANTUAN - Pengurusan Kandungan</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/adminStyle.css">

    <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css" rel="stylesheet">
    <style>
        .note-modal-backdrop { z-index: 1040 !important; }
        .note-editor .note-toolbar { background: #f8f9fa; }
    </style>
</head>
<body>
    <?php include '../../includes/preloader-account.php'; ?>
    <?php include "../../includes/admin/sidebar.php"; ?> 

    <div class="content" id="main-content">
        <?php include "../../includes/admin/navbar.php"; ?>

        <div class="container-fluid p-5">
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Papan Pemuka</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Pengurusan Kandungan Portal</li>
                </ol>
            </nav>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="fw-bold">Pengurusan Kandungan Portal</h2>
                    <p class="text-muted">Kawal selia pautan navbar, berita, dan kandungan halaman utama.</p>
                </div>
                <button class="btn btn-primary" onclick="openCorrectModal()">
                    <i class="bi bi-plus-circle me-2"></i> Tambah Kandungan Baru
                </button>
            </div>

            <?php echo $status_alert; ?>

            <div class="card shadow-sm border-0">
                <div class="card-header bg-white border-bottom-0">
                    <ul class="nav nav-tabs card-header-tabs" id="contentTabs" role="tablist">
                        <li class="nav-item"><button class="nav-link active fw-bold text-primary" id="navbar-tab" data-bs-toggle="tab" data-bs-target="#navbar" type="button">Pautan Navbar</button></li>
                        <li class="nav-item"><button class="nav-link fw-bold" id="news-tab" data-bs-toggle="tab" data-bs-target="#news" type="button">Maklumat Terkini</button></li>
                        <li class="nav-item"><button class="nav-link fw-bold text-danger" id="warning-tab" data-bs-toggle="tab" data-bs-target="#warning" type="button">Notis Amaran</button></li>
                        <li class="nav-item"><button class="nav-link fw-bold" id="info-tab" data-bs-toggle="tab" data-bs-target="#info" type="button">Infografik</button></li>
                        <li class="nav-item"><button class="nav-link fw-bold text-success" id="sara-tab" data-bs-toggle="tab" data-bs-target="#sara" type="button">SARA (Dokumen)</button></li>
                        <li class="nav-item"><button class="nav-link fw-bold text-info" id="skk-tab" data-bs-toggle="tab" data-bs-target="#skk" type="button">Khairat Kematian</button></li>
                        <li class="nav-item"><button class="nav-link fw-bold text-dark" id="faq-tab" data-bs-toggle="tab" data-bs-target="#faq" type="button">Soalan Lazim (FAQ)</button></li>
                    </ul>
                </div>

                <div class="card-body"> 
                    <div class="tab-content" id="contentTabsContent">
                        
                        <div class="tab-pane fade show active" id="navbar" role="tabpanel">
                            <?php 
                            $nav_menus = [
                                'panduan' => ['title' => 'Menu: Panduan Pengguna', 'data' => $menu_panduan],
                                'borang' => ['title' => 'Menu: Borang Permohonan', 'data' => $menu_borang],
                                'pantas' => ['title' => 'Menu: Pautan Pantas', 'data' => $menu_pantas]
                            ];
                            foreach($nav_menus as $key => $menu): 
                            ?>
                            <div class="d-flex justify-content-between align-items-center mb-2 mt-4">
                                <h4 class="fw-bold m-0"><?php echo $menu['title']; ?></h4>
                                <input type="text" id="search<?php echo $key; ?>" class="form-control w-25 form-control-sm" placeholder="Filter..." onkeyup="filterTable('search<?php echo $key; ?>', 'table<?php echo $key; ?>')">
                            </div>
                            <table class="table table-sm table-bordered table-hover align-middle" id="table<?php echo $key; ?>">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 5%;">No.</th><th>Nama Pautan</th><th>Jenis</th><th>Pautan / Fail</th><th>Tarikh</th><th class="text-end">Tindakan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($menu['data'])): ?>
                                        <tr><td colspan="6" class="text-center text-muted">Tiada pautan.</td></tr> 
                                    <?php else: ?>
                                        <?php foreach ($menu['data'] as $index => $link): 
                                            $badge = ($link['link_type'] === 'PDF') ? 'bg-danger' : 'bg-primary';
                                        ?>
                                        <tr>
                                            <td><?php echo $index + 1; ?></td>
                                            <td><?php echo htmlspecialchars($link['content_name']); ?></td>
                                            <td><span class="badge <?php echo $badge; ?>"><?php echo $link['link_type']; ?></span></td>
                                            <td><small class="text-muted"><?php echo basename($link['content_path']); ?></small></td>
                                            <td><small><?php echo date('d/m/Y', strtotime($link['date_Created'])); ?></small></td>
                                            <td class="text-end">
                                                <button class="btn btn-sm btn-light border" title="Edit" 
                                                    onclick="openEditLinkModal('<?php echo $link['content_ID']; ?>', '<?php echo $key; ?>', '<?php echo htmlspecialchars($link['content_name']); ?>', '<?php echo htmlspecialchars($link['content_path']); ?>', '<?php echo $link['link_type']; ?>')"><i class="bi bi-pencil"></i></button>
                                                <button class="btn btn-sm btn-danger border ms-1" title="Padam" onclick="confirmDelete('<?php echo $link['content_ID']; ?>')"><i class="bi bi-trash"></i></button>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                            <button class="btn btn-sm btn-outline-primary" onclick="openAddLinkModal('<?php echo $key; ?>')"><i class="bi bi-plus"></i> Tambah Pautan</button>
                            <?php endforeach; ?>
                        </div>

                        <?php 
                        $tabs = [
                            'news' => 'Maklumat Terkini', 
                            'warning' => 'Notis Amaran', 
                            'info' => 'Infografik', 
                            'sara' => 'Sumbangan SARA', 
                            'skk' => 'Khairat Kematian', 
                            'faq' => 'Soalan Lazim'
                        ];
                        
                        foreach($tabs as $key => $label): 
                            $rows = $content_data[$key];
                        ?>
                        <div class="tab-pane fade" id="<?php echo $key; ?>" role="tabpanel">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h4 class="fw-bold m-0"><?php echo $label; ?></h4>
                                <input type="text" id="search<?php echo ucfirst($key); ?>" class="form-control w-25" placeholder="Filter..." onkeyup="filterTable('search<?php echo ucfirst($key); ?>', 'table<?php echo ucfirst($key); ?>')">
                            </div>
                            
                            <table class="table table-bordered table-hover align-middle" id="table<?php echo ucfirst($key); ?>">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 5%;">No.</th>
                                        <th>Tajuk / Nama</th>
                                        <th>Jenis Fail</th>
                                        <th>Tarikh</th>
                                        <th class="text-end">Tindakan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($rows)): ?>
                                        <tr><td colspan="5" class="text-center text-muted">Tiada rekod.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($rows as $index => $row): ?>
                                        <tr>
                                            <td><?php echo $index + 1; ?></td>
                                            <td>
                                                <div class="fw-bold"><?php echo htmlspecialchars($row['content_name']); ?></div>
                                                <small class="text-muted">
                                                    <?php echo (filter_var($row['content_path'], FILTER_VALIDATE_URL)) ? $row['content_path'] : basename($row['content_path']); ?>
                                                </small>
                                            </td>
                                            <td><?php echo get_file_type_badge($row['content_path']); ?></td>
                                            <td><small><?php echo date('d/m/Y', strtotime($row['date_Created'])); ?></small></td>
                                            <td class="text-end">
                                                <button class="btn btn-sm btn-light border" title="Edit"
                                                    data-bs-toggle="modal" data-bs-target="#editContentModal"
                                                    data-id="<?php echo $row['content_ID']; ?>"
                                                    data-name="<?php echo htmlspecialchars($row['content_name']); ?>"
                                                    data-type="<?php echo $row['content_type']; ?>"
                                                    data-path="<?php echo htmlspecialchars($row['content_path']); ?>"
                                                    data-details="<?php echo htmlspecialchars($row['content_details']); ?>">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <button class="btn btn-sm btn-danger border ms-1" title="Padam" onclick="confirmDelete('<?php echo $row['content_ID']; ?>')">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endforeach; ?>
                        
                    </div>
                </div>
            </div>
        </div>
        <?php include "../../includes/admin/footer.php"; ?>
    </div>
    
    <div class="modal fade" id="addNewsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Tambah Kandungan Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="proses_kandungan.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="create">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Kategori Halaman</label>
                            <select class="form-select" name="category" id="newsCategory" onchange="toggleFormFields()">
                                <option value="news">Maklumat Terkini (Berita)</option>
                                <option value="warning">Notis Amaran (Alert)</option>
                                <option value="info">Hebahan Infografik (Galeri)</option>
                                <option value="sara">Sumbangan Asas Rahmah (SARA)</option>
                                <option value="skk">Skim Khairat Kematian (SKK)</option>
                                <option value="faq">Soalan Lazim (FAQ)</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Tajuk / Nama Fail</label>
                            <input type="text" name="title" class="form-control" placeholder="Tajuk Umum" required>
                        </div>

                        <div class="mb-3" id="textContentDiv">
                            <label class="form-label">Isi Kandungan (Teks)</label>
                            <textarea class="form-control" name="content_details" id="addContentSummernote" rows="5"></textarea>
                        </div>

                        <div class="mb-3" id="fileUploadDiv">
                            <label class="form-label fw-bold">Muat Naik Fail (Gambar atau PDF)</label>
                            <div class="alert alert-light border small">
                                <i class="bi bi-info-circle"></i> Anda boleh memuat naik Gambar (.jpg, .png) <b>ATAU</b> Dokumen (.pdf). <br>
                                <span class="text-muted">Tekan CTRL untuk pilih banyak fail serentak.</span>
                            </div>
                            <input type="file" name="mixed_files[]" class="form-control" accept="image/*, application/pdf" multiple>
                        </div>

                        <hr>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">Pautan Rujukan (URL)</label>
                            <div class="alert alert-light border small text-muted">
                                Masukkan URL jika ada pautan luar (Contoh: https://google.com)
                            </div>
                            <div id="dynamicLinksContainer">
                                <div class="input-group mb-2">
                                    <span class="input-group-text"><i class="bi bi-link-45deg"></i></span>
                                    <input type="text" name="extra_link_names[]" class="form-control" placeholder="Nama Link (Optional)">
                                    <input type="url" name="extra_link_urls[]" class="form-control" placeholder="https://...">
                                </div>
                            </div>
                            <button type="button" class="btn btn-sm btn-success mt-2" onclick="addLinkRow()"><i class="bi bi-plus-circle"></i> Tambah Link Lagi</button>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="modal fade" id="editLinkModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="editLinkModalTitle">Kemaskini Pautan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="proses_kandungan.php" method="POST" enctype="multipart/form-data"> 
                <div class="modal-body">
                    <input type="hidden" name="action" id="link_action" value="update_link"> 
                    
                    <input type="hidden" name="link_id" id="link_id">
                    <input type="hidden" name="link_old_path" id="link_old_path"> <input type="hidden" name="menu_group" id="menu_group">

                    <div class="mb-3">
                        <label class="form-label">Nama Pautan</label>
                        <input type="text" name="link_name" id="link_name" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Jenis</label>
                        <select class="form-select" name="link_type_display" id="link_type" disabled> 
                            <option value="Pautan">Pautan Dalaman</option>
                            <option value="PDF">Fail PDF</option>
                            <option value="Pautan Luar">Pautan Luar</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">URL Semasa / Fail Semasa</label>
                        <input type="text" name="link_url" id="link_url" class="form-control" placeholder="https:// atau path relatif"> 
                        <div class="form-text text-muted" id="current_file_display"></div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label text-danger">Ganti Fail (Jika Perlu) <small class="text-muted">(Akan override URL/Path di atas)</small></label>
                        <input type="file" name="link_pdf_file" id="link_pdf_file" class="form-control" accept="application/pdf">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

    <div class="modal fade" id="editContentModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Kemaskini Kandungan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="proses_kandungan.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="update_content">
                    <input type="hidden" name="content_id" id="edit_content_id">
                    
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Kategori</label>
                                <input type="text" class="form-control bg-light" name="category" id="editContentCategory" readonly>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Tajuk</label>
                                <input type="text" name="title" id="editContentTitle" class="form-control" required>
                            </div>
                        </div>
                        
                        <div class="mb-3" id="editContentDetailsDiv">
                            <label class="form-label">Isi Kandungan (Teks)</label>
                            <textarea class="form-control" name="content_details" id="editContentSummernote" rows="5"></textarea>
                        </div>

                        <div class="card bg-light border-0 p-3 mb-3">
                            <h6 class="fw-bold text-primary">Pengurusan Fail / Pautan</h6>
                            
                            <div class="mb-2" id="fileDisplayArea">
                                <label class="small text-muted">Fail Semasa:</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-file-earmark"></i></span>
                                    <input type="text" class="form-control bg-white" id="displayFilename" readonly>
                                    <input type="hidden" id="editContentPath" name="existing_path"> 
                                </div>
                            </div>

                            <div class="form-check mb-3" id="deleteFileOption">
                                <input class="form-check-input" type="checkbox" name="delete_file" value="1" id="checkDeleteFile">
                                <label class="form-check-label text-danger" for="checkDeleteFile">
                                    Padam fail ini (Hanya simpan teks)
                                </label>
                            </div>

                            <div class="mb-2" id="replaceFileDiv">
                                <label class="form-label small">Ganti Fail (Pilih Baru):</label>
                                <input type="file" name="new_file" class="form-control">
                            </div>

                            <div class="mb-2 d-none" id="editLinkDiv">
                                <label class="form-label small">Kemaskini URL:</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-link"></i></span>
                                    <input type="text" name="edited_url" id="editUrlInput" class="form-control" placeholder="https://...">
                                </div>
                            </div>
                        </div>

                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan Kemaskini</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.js"></script>
    <script src="../../assets/js/admin/admin.js"></script>

    <script>
            function filterTable(inputId, tableId) {
                var input, filter, table, tr, td, i, txtValue;
                input = document.getElementById(inputId);
                filter = input.value.toUpperCase();
                table = document.getElementById(tableId);
                tr = table.getElementsByTagName("tr");
                for (i = 1; i < tr.length; i++) { 
                    var found = false;
                    var cols = tr[i].getElementsByTagName("td");
                    for(var j=0; j<cols.length; j++){
                        if(cols[j]){
                            txtValue = cols[j].textContent || cols[j].innerText;
                            if (txtValue.toUpperCase().indexOf(filter) > -1) { found = true; break; }
                        }
                    }
                    if (found) tr[i].style.display = ""; else tr[i].style.display = "none";
                }
            }

            function confirmDelete(id) {
                if(confirm("Adakah anda pasti mahu memadam rekod ini secara kekal?")) {
                    window.location.href = 'proses_kandungan.php?action=delete&id=' + id;
                }
            }

            // dynamic links for add link
            function addLinkRow() {
                var id = 'row' + Math.floor(Math.random() * 1000);
                var html = `<div class="input-group mb-2" id="${id}">
                    <span class="input-group-text"><i class="bi bi-link-45deg"></i></span>
                    <input type="text" name="extra_link_names[]" class="form-control" placeholder="Nama Link (Optional)">
                    <input type="url" name="extra_link_urls[]" class="form-control" placeholder="https://..." required>
                    <button type="button" class="btn btn-outline-danger" onclick="document.getElementById('${id}').remove()"><i class="bi bi-trash"></i></button>
                </div>`;
                $('#dynamicLinksContainer').append(html);
            }

            function toggleFormFields() {
                const cat = document.getElementById("newsCategory").value;
                const textDiv = document.getElementById("textContentDiv");
                const fileDiv = document.getElementById("fileUploadDiv");

                textDiv.classList.remove("d-none");
                fileDiv.classList.remove("d-none");

                if (cat === "info") {
                    // textDiv.classList.add("d-none"); 
                }
            }

            document.addEventListener('DOMContentLoaded', function() {
                $('#addContentSummernote').summernote({ height: 200 });
                $('#editContentSummernote').summernote({ height: 200 });

                // MODAL ADD LOGIC
                window.openCorrectModal = function() {
                    const activeTab = document.querySelector('#contentTabs .nav-link.active');
                    if (activeTab && activeTab.id === 'navbar-tab') openAddLinkModal('panduan');
                    else {
                        const catMap = {'news-tab':'news','warning-tab':'warning','info-tab':'info','sara-tab':'sara','skk-tab':'skk','faq-tab':'faq'};
                        const catSelect = document.getElementById('newsCategory');
                        if(catSelect && activeTab && catMap[activeTab.id]) {
                            catSelect.value = catMap[activeTab.id];
                            toggleFormFields();
                        }
                        new bootstrap.Modal(document.getElementById('addNewsModal')).show();
                    }
                }

                window.openAddLinkModal = function(group) {
                    document.getElementById('editLinkModalTitle').innerText = "Tambah Pautan Baru";
                    document.getElementById('link_action').value = "create"; // set action to CREATE
                    document.getElementById('link_id').value = ""; 
                    document.getElementById('menu_group').value = group;
                    document.getElementById('link_name').value = "";
                    document.getElementById('link_url').value = "";
                    document.getElementById('link_old_path').value = ""; // clear old path
                    document.getElementById('current_file_display').innerText = "";
                    document.getElementById('link_pdf_file').value = null; // clear file input
                    new bootstrap.Modal(document.getElementById('editLinkModal')).show();
                }

                window.openEditLinkModal = function(id, group, name, path, type) {
                    document.getElementById('editLinkModalTitle').innerText = "Kemaskini Pautan";
                    document.getElementById('link_action').value = "update_link"; // set action to UPDATE
                    document.getElementById('link_id').value = id;
                    document.getElementById('menu_group').value = group;
                    document.getElementById('link_name').value = name;
                    document.getElementById('link_type').value = type; 
                    document.getElementById('link_old_path').value = path; 
                    document.getElementById('link_pdf_file').value = null; 

                    const isUrl = path.startsWith('http') || path.startsWith('www');

                    if (isUrl) {
                        document.getElementById('link_url').value = path;
                        document.getElementById('current_file_display').innerText = "Pautan sedia ada: " + path;
                    } else if (path) {
                        document.getElementById('link_url').value = '';
                        document.getElementById('current_file_display').innerText = "Fail semasa: " + path.split('/').pop();
                    } else {
                        document.getElementById('link_url').value = '';
                        document.getElementById('current_file_display').innerText = "Tiada pautan/fail semasa.";
                    }
                    
                    new bootstrap.Modal(document.getElementById('editLinkModal')).show();
                }
                        //edit modal logic
                        const editModalEl = document.getElementById('editContentModal');
                        editModalEl.addEventListener('show.bs.modal', function (event) {
                            const btn = event.relatedTarget;
                            const id = btn.getAttribute('data-id');
                            const path = btn.getAttribute('data-path');
                            const type = btn.getAttribute('data-type');
                            
                            document.getElementById('edit_content_id').value = id;
                            document.getElementById('editContentTitle').value = btn.getAttribute('data-name');
                            document.getElementById('editContentCategory').value = type;
                            document.getElementById('editContentPath').value = path;
                            $('#editContentSummernote').summernote('code', btn.getAttribute('data-details'));

                            const isUrl = path && (path.startsWith('http') || path.startsWith('www'));
                            const hasFile = path && path.length > 3 && !isUrl;
                            
                            const fileDisplayArea = document.getElementById('fileDisplayArea');
                            const replaceFileDiv = document.getElementById('replaceFileDiv');
                            const deleteFileOption = document.getElementById('deleteFileOption');
                            const editLinkDiv = document.getElementById('editLinkDiv');
                            const displayFilename = document.getElementById('displayFilename');

                            fileDisplayArea.classList.add('d-none');
                            replaceFileDiv.classList.add('d-none');
                            deleteFileOption.classList.add('d-none');
                            editLinkDiv.classList.add('d-none');

                            if (isUrl) {
                                editLinkDiv.classList.remove('d-none');
                                document.getElementById('editUrlInput').value = path;
                            } else if (hasFile) {
                                fileDisplayArea.classList.remove('d-none');
                                replaceFileDiv.classList.remove('d-none');
                                deleteFileOption.classList.remove('d-none');
                                displayFilename.value = path.split('/').pop();
                            } else {
                                replaceFileDiv.classList.remove('d-none'); 
                                document.getElementById('replaceFileDiv').querySelector('label').innerText = "Muat Naik Fail (Pilihan):";
                            }

                            const editorDiv = document.getElementById('editContentDetailsDiv');
                            editorDiv.style.display = 'block';
                        });
            });
    </script>
</body>
</html>