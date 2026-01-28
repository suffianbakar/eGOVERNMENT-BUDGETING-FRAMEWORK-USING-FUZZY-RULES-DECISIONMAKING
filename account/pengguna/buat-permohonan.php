<?php
session_start();
include '../../includes/db_connect.php'; 

// check login
if (!isset($_SESSION['is_logged_in']) || $_SESSION['user_role'] !== 'pengguna') {
    header("Location: ../../account/log-masuk.php");
    exit;
}

$user_id = $_SESSION['user_ID'];

// applicant data
$stmt = $conn->prepare("SELECT * FROM applicant WHERE applicant_id = ?");
$stmt->bind_param("s", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();

if (!$row) $row = []; // use to avoid error if no data found

$nama_pemohon   = $row['applicant_name'] ?? '';
$ic_pemohon     = $row['applicant_ICNum'] ?? '';
$umur_pemohon   = $row['applicant_age'] ?? '';
$jantina_pemohon = $row['applicant_gender'] ?? '';
$tel_rumah      = $row['applicant_housePhone'] ?? $row['applicant_house Phone'] ?? ''; 
$tel_bimbit     = $row['applicant_mobilePhone'] ?? $row['applicant_mobile Phone'] ?? '';
$pekerjaan      = $row['applicant_job'] ?? '';
$senarai_pekerjaan = ["Kerajaan", "Swasta", "Bekerja Sendiri", "Tidak Bekerja", "Pesara"];

$status_kahwin_db = $row['applicant_maritalStatus'] ?? $row['applicant_marital Status'] ?? ''; 
$tarikh_kahwin  = $row['applicant_maritalDate'] ?? $row['applicant_marital Date'] ?? '';
$tarikh_cerai   = $row['applicant_divorceDate'] ?? '';
$tarikh_mati_pasangan = $row['applicant_spouseDeathDate'] ?? $row['applicant_spouse Death Date'] ?? '';

$alamat1        = $row['applicant_address1'] ?? $row['applicant address1'] ?? '';
$alamat2        = $row['applicant_address2'] ?? '';
$alamat3        = $row['applicant_address3'] ?? '';
$poskod         = $row['applicant_postcode'] ?? '';
$bandar         = $row['applicant_city'] ?? '';
$negeri         = $row['applicant_state'] ?? '';
$nama_bank      = $row['applicant_bankName'] ?? '';
$senarai_bank = [
    "BANK SIMPANAN NASIONAL", "AFFIN BANK BERHAD / AFFIN ISLAMIC BANK BERHAD", "AGRO BANK BERHAD",
    "AL RAJHI BANKING & INVESTMENT CORPORATION (MALAYSIA) BERHAD", "ALLIANCE BANK MALAYSIA BERHAD / ALLIANCE ISLAMIC BANK BERHAD",
    "AMBANK BERHAD / AM ISLAMIC BANK BERHAD", "BANGKOK BANK BERHAD", "BANK ISLAM MALAYSIA BERHAD",
    "BANK KERJASAMA RAKYAT MALAYSIA BHD", "BANK MUAMALAT MALAYSIA BERHAD", "BANK OF AMERICA MALAYSIA BERHAD",
    "BANK OF CHINA (MALAYSIA) BERHAD", "BNP PARIBAS MALAYSIA BERHAD", "CHINA CONSTRUCTION BANK (MALAYSIA) BERHAD",
    "CIMB BANK BERHAD / CIMB ISLAMIC BANK BERHAD", "CITIBANK BERHAD", "DEUTSCHE BANK (MALAYSIA) BERHAD",
    "HONG LEONG BANK BERHAD / HONG LEONG ISLAMIC BANK BERHAD", "HONGKONG SHANGHAI BANK MALAYSIA BHD",
    "HSBC BANK MALAYSIA BERHAD / HSBC AMANAH MALAYSIA BERHAD", "INDUSTRIAL AND COMMERCIAL BANK OF CHINA (MALAYSIA) BERHAD",
    "J.P. MORGAN CHASE BANK BERHAD", "KUWAIT FINANCE HOUSE (MALAYSIA) BERHAD", "MALAYAN BANKING BERHAD / MAYBANK ISLAMIC BERHAD",
    "MBSB BANK BERHAD", "MIZUHO CORPORATE BANK (MALAYSIA) BERHAD", "MUFG BANK (MALAYSIA) BERHAD",
    "OCBC BANK MALAYSIA BHD / OCBC AL-AMIN BANK BERHAD", "PUBLIC BANK BERHAD / PUBLIC ISLAMIC BANK BERHAD",
    "RHB BANK BERHAD / RHB ISLAMIC BANK BERHAD", "STANDARD CHARTERED BANK MALAYSIA BERHAD / STANDARD CHARTERED SAADIQ BERHAD",
    "SUMITOMO MITSUI BANKING CORPORATION MALAYSIA BERHAD", "UNITED OVERSEAS BANK (MALAYSIA) BERHAD (UOB BANK)",
    "TIADA MAKLUMAT AKAUN BANK"
];
$no_akaun       = $row['applicant_bankAccNum'] ?? '';
$emel           = $row['applicant_emailAddress'] ?? '';
$pendapatan     = $row['applicant_grossIncome'] ?? '';


// spouse data
$stmt_pasangan = $conn->prepare("SELECT * FROM spouse WHERE applicant_ID = ? LIMIT 1");
$stmt_pasangan->bind_param("i", $user_id);
$stmt_pasangan->execute();
$res_pasangan = $stmt_pasangan->get_result();
$row_pasangan = $res_pasangan->fetch_assoc();
if(!$row_pasangan) $row_pasangan = [];

$jenis_IDPasangan = $row_pasangan['spouse_ICType'] ?? '';
$jenis_ID = ["MyKad", "MyPR", "MyKAS", "Sijil Lahir", "No. Passport"];
$nombor_ICPasangan = $row_pasangan['spouse_ICNum'] ?? '';
$nama_pasangan = $row_pasangan['spouse_name'] ?? '';
$jantina_pasangan = $row_pasangan['spouse_gender'] ?? '';
$jenis_jantina = ["Lelaki", "Perempuan"];
$nom_telefonPasangan = $row_pasangan['spouse_mobilePhone'] ?? '';
$pekerjaan_pasangan = $row_pasangan['spouse_job'] ?? '';
$namabank_pasangan = $row_pasangan['spouse_bankName'] ?? '';
$nomborakaunBank_pasangan = $row_pasangan['spouse_bankAccNum'] ?? '';


// dependent data
$stmt_anak = $conn->prepare("SELECT * FROM dependent WHERE applicant_ID = ?");
$stmt_anak->bind_param("i", $user_id);
$stmt_anak->execute();
$res_anak = $stmt_anak->get_result();
$data_anak = [];
while($a = $res_anak->fetch_assoc()){
    $data_anak[] = $a;
}
$json_anak = json_encode($data_anak);


// heir data
$stmt_waris = $conn->prepare("SELECT * FROM heir WHERE applicant_ID = ? LIMIT 1");
$stmt_waris->bind_param("i", $user_id);
$stmt_waris->execute();
$res_waris = $stmt_waris->get_result();
$row_waris = $res_waris->fetch_assoc();
if(!$row_waris) $row_waris = [];

$waris_status   = $row_waris['heir_status'] ?? $row_waris['heir status'] ?? '';
$waris_hubungan = $row_waris['heir_relationship'] ?? '';
$waris_jenis_id = $row_waris['heir_ICType'] ?? '';
$waris_ic       = $row_waris['heir_ICNum'] ?? '';
$waris_nama     = $row_waris['heir_name'] ?? $row_waris['heir name'] ?? '';
$waris_tel      = $row_waris['heir_phoneNum'] ?? '';

//application
$app_id = null; 
$row_permohonan = [];

// to get data that applicant applied previously (if any)
$applied_aids = [];
$stmt_check_all = $conn->prepare("SELECT f.financialaid_code 
                                  FROM application a
                                  JOIN financial_aid f ON a.financialaid_ID = f.financialaid_ID
                                  WHERE a.applicant_ID = ?");
$stmt_check_all->bind_param("i", $user_id);
$stmt_check_all->execute();
$res_check_all = $stmt_check_all->get_result();

while($row_c = $res_check_all->fetch_assoc()) {
    $applied_aids[] = trim($row_c['financialaid_code']);
}

// encode to json
$json_applied_aids = json_encode($applied_aids);


// financial aid types
$aid_schemes = [];
$result_schemes = $conn->query("SELECT * FROM financial_aid WHERE financialAid_active = 1 ORDER BY financialAid_name ASC");
if ($result_schemes && $result_schemes->num_rows > 0) {
    while($row_s = $result_schemes->fetch_assoc()) {
        $aid_schemes[] = $row_s;
    }
}

// supporting document
$dokumen_list = [];
if (!empty($app_id)) {
    $stmt_docs = $conn->prepare("SELECT * FROM supporting_document WHERE application_ID = ?");
    $stmt_docs->bind_param("i", $app_id);
    $stmt_docs->execute();
    $res_docs = $stmt_docs->get_result();

    while ($row_doc = $res_docs->fetch_assoc()) {
        $dokumen_list[] = [
            'id'    => $row_doc['supportingDocument_ID'],
            'type'  => $row_doc['supportingDocument_type'],
            'name'  => $row_doc['supportingDocument_fileName'],
            'path'  => $row_doc['supportingDocument_filePath'], 
            'existing' => true 
        ];
    }
} 
$json_dokumen = json_encode($dokumen_list);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>myBANTUAN - Buat Permohonan</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="../../assets/css/penggunaStyle.css">
</head>
<body>
    <?php include '../../includes/preloader-account.php'; ?>
    <?php include "../../includes/pengguna/sidebar.php"; ?>
    
    <div class="content" id="main-content">
        <?php include "../../includes/pengguna/navbar.php"; ?>
        
        <div class="container-fluid p-5">
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Papan Pemuka</a></li>
                    <li class="breadcrumb-item"><a href="permohonan.php" class="text-decoration-none">Sejarah Permohonan</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Permohonan Baru</li>
                </ol>
            </nav>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="fw-bold">Permohonan Baru</h2>
                </div>

            <div class="container my-4" id="permohonan-page-content">
                <div class="permohonan-progress-bar mb-4">
                    <div class="step" data-step="1"><div class="step-icon"><i class="fas fa-user"></i></div><div class="step-name">Pemohon</div></div>
                    <div class="step" data-step="2"><div class="step-icon"><i class="fas fa-heart"></i></div><div class="step-name">Pasangan</div></div>
                    <div class="step" data-step="3"><div class="step-icon"><i class="fas fa-user-group"></i></div><div class="step-name">Tanggungan</div></div>
                    <div class="step" data-step="4"><div class="step-icon"><i class="fas fa-file"></i></div><div class="step-name">Dokumen</div></div>
                    <div class="step" data-step="5"><div class="step-icon"><i class="fas fa-shield"></i></div><div class="step-name">Waris</div></div>
                    <div class="step" data-step="6"><div class="step-icon"><i class="fas fa-check-circle"></i></div><div class="step-name">Pengesahan</div></div>
                </div>

                <form id="permohonan-form" enctype="multipart/form-data">
                    <input type="hidden" id="application_id" name="application_id" value="<?php echo htmlspecialchars($app_id ?? ''); ?>">
                    
                    <div class="accordion shadow-lg mb-3" id="accordion-step-1">
                        <div class="accordion-item">
                            <h2 class="accordion-header"><button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne"><i class="fas fa-user me-2"></i> Maklumat Pemohon</button></h2>
                            <div id="collapseOne" class="accordion-collapse collapse show">
                                <div class="accordion-body">
                                    <div class="alert alert-info">
                                        <ul class="mb-0">
                                            <ul class="mb-0"><li>
                                                        Sekiranya Pemohon berstatus <strong>Kahwin</strong>, sila muat naik dokumen sijil perkahwinan atau sila kemukakan sijil perkahwinan asal dan salinan ke Pejabat HASiL berhampiran selewat-lewatnya 7 hari selepas permohonan dibuat bagi tujuan pemprosesan permohonan.
                                                    </li>
                                                    <li>
                                                        Sekiranya Pemohon berstatus <strong>Cerai</strong>, sila muat naik dokumen sijil cerai atau sila kemukakan sijil cerai asal dan salinan ke Pejabat HASiL berhampiran selewat-lewatnya 7 hari selepas permohonan dibuat bagi tujuan pemprosesan permohonan.
                                                    </li>
                                                    <li>
                                                        Sekiranya Pemohon berstatus <strong>Kematian Pasangan</strong>, sila muat naik sijil kematian pasangan atau sila kemukakan sijil kematian asal dan salinan ke Pejabat HASiL berhampiran selewat-lewatnya 7 hari selepas permohonan dibuat bagi tujuan pemprosesan permohonan.
                                                    </li></ul>
                                        </ul>
                                    </div>
                                    <div class="row g-4">
                                        <div class="col-12">
                                            <label class="form-label"><span class="text-danger">*</span> Jenis Permohonan</label>
                                            <select id="jenis-permohonan" name="jenis_permohonan" class="form-select" required>
                                                <option value="" selected>Sila Pilih</option>
                                                <?php if (empty($aid_schemes)): ?>
                                                    <option value="" disabled>Tiada bantuan aktif buat masa ini</option>
                                                <?php else: ?>
                                                    <?php foreach ($aid_schemes as $scheme): ?>
                                                        <option value="<?php echo htmlspecialchars(trim($scheme['financialaid_code'])); ?>">
                                                            <?php echo htmlspecialchars($scheme['financialaid_name']); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            </select>
                                            <div id="aid-alert" class="form-text text-danger d-none fw-bold mt-2">
                                                <i class="bi bi-exclamation-triangle-fill"></i> Permohonan untuk bantuan ini telah wujud. Anda tidak boleh memohon lagi.
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <label class="form-label"><span class="text-danger">*</span> No. MyKad</label>
                                            <div class="input-group">
                                                <input type="text" class="form-control bg-light" id="mykad-pemohon" 
                                                name="ic_pemohon" value="<?php echo htmlspecialchars($ic_pemohon); ?>" 
                                                maxlength="12" readonly>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Nama</label>
                                            <input type="text" class="form-control bg-light" id="nama-pemohon" name="nama_pemohon" value="<?php echo htmlspecialchars($nama_pemohon); ?>" readonly>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Umur</label>
                                            <input type="number" class="form-control bg-light" id="umur-pemohon" name="umur_pemohon" value="<?php echo htmlspecialchars($umur_pemohon); ?>" readonly>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Jantina</label>
                                            <input type="text" class="form-control bg-light" id="jantina-display" value="<?php echo htmlspecialchars($jantina_pemohon); ?>" readonly>
                                            <input type="hidden" name="jantina_pemohon" id="jantina-pemohon" value="<?php echo htmlspecialchars($jantina_pemohon); ?>">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">No. Telefon Rumah</label>
                                            <input type="text" class="form-control" id="tel-rumah-pemohon" name="tel_rumah" value="<?php echo htmlspecialchars($tel_rumah); ?>">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label"><span class="text-danger">*</span> No. Telefon Bimbit</label>
                                            <input type="text" class="form-control" id="tel-bimbit-pemohon" name="tel_bimbit" value="<?php echo htmlspecialchars($tel_bimbit); ?>" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label"><span class="text-danger">*</span> Pekerjaan</label>
                                            <select id="pekerjaan-pemohon" name="pekerjaan_pemohon" class="form-select" required>
                                                <?php
                                                    foreach($senarai_pekerjaan as $pekerjaan_option){
                                                        $is_selected = ($pekerjaan == $pekerjaan_option) ? 'selected' : '';
                                                        echo "<option value=\"" . htmlspecialchars($pekerjaan_option) . "\" $is_selected>" . htmlspecialchars($pekerjaan_option) . "</option>";
                                                    }
                                                ?>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label"><span class="text-danger">*</span> Status Perkahwinan</label>
                                            <select id="status-perkahwinan-pemohon" name="status_kahwin" class="form-select" required>
                                                <?php
                                                    $status_perkahwinan_options = ["Kahwin", "Bujang", "Cerai", "Kematian Pasangan"];
                                                    foreach($status_perkahwinan_options as $status_option){
                                                        $is_selected = ($status_kahwin_db == $status_option) ? 'selected' : '';
                                                        echo "<option value=\"" . htmlspecialchars($status_option) . "\" $is_selected>" . htmlspecialchars($status_option) . "</option>";
                                                    }
                                                ?>
                                            </select>
                                        </div>
                                        
                                        <div class="col-md-6 <?php echo ($status_kahwin_db == 'Kahwin') ? '' : 'd-none'; ?>" id="tarikh-kahwin-wrapper">
                                            <label class="form-label"><span class="text-danger">*</span> Tarikh Perkahwinan</label>
                                            <input type="text" class="form-control datepicker" id="tarikh-kahwin" name="tarikh_kahwin" value="<?php echo htmlspecialchars($tarikh_kahwin); ?>">
                                        </div>
                                        <div class="col-md-6 <?php echo ($status_kahwin_db == 'Cerai') ? '' : 'd-none'; ?>" id="tarikh-cerai-wrapper">
                                            <label class="form-label"><span class="text-danger">*</span> Tarikh Cerai</label>
                                            <input type="text" class="form-control datepicker" id="tarikh-cerai" name="tarikh_cerai" value="<?php echo htmlspecialchars($tarikh_cerai); ?>">
                                        </div>
                                        <div class="col-md-6 <?php echo ($status_kahwin_db == 'Kematian Pasangan') ? '' : 'd-none'; ?>" id="tarikh-kematian-wrapper">
                                            <label class="form-label"><span class="text-danger">*</span> Tarikh Kematian Pasangan</label>
                                            <input type="text" class="form-control datepicker" id="tarikh-kematian" name="tarikh_kematian" value="<?php echo htmlspecialchars($tarikh_mati_pasangan); ?>">
                                        </div>

                                        <div class="col-12"><label class="form-label"><span class="text-danger">*</span> Alamat</label>
                                            <input type="text" class="mb-2 form-control" id="pemohon-alamat" name="alamat1" required value="<?php echo htmlspecialchars($alamat1); ?>">
                                            <input type="text" class="mb-2 form-control" id="pemohon-alamat-2" name="alamat2" value="<?php echo htmlspecialchars($alamat2); ?>">
                                            <input type="text" class="form-control" id="pemohon-alamat-3" name="alamat3" value="<?php echo htmlspecialchars($alamat3); ?>">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label"><span class="text-danger">*</span> Poskod</label>
                                            <input type="text" class="form-control" id="poskod-pemohon" name="poskod" value="<?php echo htmlspecialchars($poskod); ?>" required maxlength="5">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Bandar</label>
                                            <input type="text" class="form-control bg-light" id="bandar-pemohon" name="bandar" value="<?php echo htmlspecialchars($bandar); ?>" readonly placeholder="">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Negeri</label>
                                            <input type="text" class="form-control bg-light" id="negeri-pemohon" name="negeri" value="<?php echo htmlspecialchars($negeri); ?>" readonly placeholder="">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label"><span class="text-danger">*</span> Nama Bank</label>
                                            <select id="nama-bank-pemohon" name="bank_pemohon" class="form-select" required>
                                                <?php
                                                    foreach($senarai_bank as $bank_option) {
                                                        $is_selected = (isset($nama_bank) && $nama_bank == $bank_option) ? 'selected' : '';
                                                        echo '<option value="' . htmlspecialchars($bank_option) . '" ' . $is_selected . '>' . htmlspecialchars($bank_option) . '</option>';
                                                    }
                                                ?>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label"><span class="text-danger">*</span> No. Akaun</label>
                                            <input type="text" class="form-control" id="no-akaun-bank-pemohon" name="akaun_pemohon" value="<?php echo htmlspecialchars($no_akaun); ?>" required></div>
                                        <div class="col-md-6">
                                            <label class="form-label"><span class="text-danger">*</span> Emel</label>
                                            <input type="email" class="form-control" id="emel-pemohon" name="emel_pemohon" value="<?php echo htmlspecialchars($emel); ?>" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label"><span class="text-danger">*</span> Pendapatan Kasar (RM)</label>
                                            <input type="number" class="form-control" id="pendapatan-pemohon" name="pendapatan_pemohon" value="<?php echo htmlspecialchars($pendapatan); ?>" required></div>
                                    </div>
                                    <div class="d-flex justify-content-end mt-4">
                                        <button type="button" class="btn btn-primary btn-next">Teruskan <i class="fas fa-arrow-right ms-1"></i></button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="accordion shadow-lg mb-3" id="accordion-step-2">
                        <div class="accordion-item">
                            <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTwo"><i class="fas fa-heart me-2"></i> Maklumat Pasangan</button></h2>
                            <div id="collapseTwo" class="accordion-collapse collapse">
                                <div class="accordion-body">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label">Jenis Pengenalan</label>
                                            <select id="pasangan-jenis-pengenalan" name="jenis_id_pasangan" class="form-select">
                                                <?php
                                                    foreach($jenis_ID as $jenisIDPasangan_option) {
                                                        $is_selected = (isset($jenis_IDPasangan) && $jenis_IDPasangan == $jenisIDPasangan_option) ? 'selected' : '';
                                                        echo '<option value="' . htmlspecialchars($jenisIDPasangan_option) . '" ' . $is_selected . '>' . htmlspecialchars($jenisIDPasangan_option) . '</option>';
                                                    }
                                                ?>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">No. Pengenalan</label>
                                            <input type="text" class="form-control" id="pasangan-no-pengenalan" name="ic_pasangan" value="<?php echo htmlspecialchars($nombor_ICPasangan); ?>" maxlength="12">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Nama</label>
                                            <input type="text" class="form-control" id="pasangan-nama" name="nama_pasangan" value="<?php echo htmlspecialchars($nama_pasangan); ?>">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Jantina</label>
                                            <select id="pasangan-jantina" name="jantina_pasangan" class="form-select">
                                                <?php
                                                    foreach($jenis_jantina as $jenisjantinaPasangan_option) {
                                                        $is_selected = (isset($jantina_pasangan) && $jantina_pasangan == $jenisjantinaPasangan_option) ? 'selected' : '';
                                                        echo '<option value="' . htmlspecialchars($jenisjantinaPasangan_option) . '" ' . $is_selected . '>' . htmlspecialchars($jenisjantinaPasangan_option) . '</option>';
                                                    }
                                                ?>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">No. Telefon</label>
                                            <input type="text" class="form-control" id="pasangan-tel-bimbit" name="tel_pasangan" value="<?php echo htmlspecialchars($nom_telefonPasangan); ?>">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Pekerjaan</label>
                                            <select id="pasangan-pekerjaan" name="pekerjaan_pasangan" class="form-select">
                                                <?php
                                                    foreach($senarai_pekerjaan as $pekerjaanPasangan_option){
                                                        $is_selected = (isset($pekerjaan_pasangan) && $pekerjaan_pasangan == $pekerjaanPasangan_option) ? 'selected' : '';
                                                        echo "<option value=\"" . htmlspecialchars($pekerjaanPasangan_option) . "\" $is_selected>" . htmlspecialchars($pekerjaanPasangan_option) . "</option>";
                                                    }
                                                ?>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Nama Bank</label>
                                            <select id="pasangan-nama-bank" name="bank_pasangan" class="form-select">
                                                <option value="">Sila Pilih</option>
                                                <?php
                                                    foreach($senarai_bank as $bankPasangan_option) {
                                                        $is_selected = (isset($namabank_pasangan) && $namabank_pasangan == $bankPasangan_option) ? 'selected' : '';
                                                        echo '<option value="' . htmlspecialchars($bankPasangan_option) . '" ' . $is_selected . '>' . htmlspecialchars($bankPasangan_option) . '</option>';
                                                    }
                                                ?>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">No. Akaun</label>
                                            <input type="text" class="form-control" id="pasangan-no-akaun" name="akaun_pasangan" value="<?php echo htmlspecialchars($nomborakaunBank_pasangan); ?>">
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-between mt-4">
                                        <button type="button" class="btn btn-secondary btn-prev">Kembali</button>
                                        <button type="button" class="btn btn-primary btn-next">Teruskan <i class="fas fa-arrow-right ms-1"></i></button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="accordion shadow-lg mb-3" id="accordion-step-3">
                        <div class="accordion-item">
                            <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseThree"><i class="fas fa-user-group me-2"></i> Maklumat Tanggungan</button></h2>
                            <div id="collapseThree" class="accordion-collapse collapse">
                                <div class="accordion-body">
                                    <h5>Tambah Maklumat Anak</h5>
                                    <div class="row g-3 mt-3 mb-3 p-3 border rounded bg-light">
                                        <div class="col-md-6">
                                            <label class="form-label">No. Pengenalan</label>
                                            <input type="text" class="form-control" id="anak-no-pengenalan" maxlength="12">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Nama</label>
                                            <input type="text" class="form-control" id="anak-nama">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Umur</label>
                                            <input type="number" class="form-control" id="anak-umur">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Status Anak</label>
                                            <select id="anak-status" class="form-select">
                                                <option value="">Sila Pilih</option>
                                                <option value="Anak Kandung">Anak Kandung</option>
                                                <option value="Anak Angkat">Anak Angkat</option>
                                            </select>
                                        </div>
                                        <div class="col-12 text-end">
                                            <button type="button" class="btn btn-success" id="btn-simpan-anak"><i class="fas fa-plus me-1"></i> Tambah Anak</button>
                                        </div>
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-striped">
                                            <thead class="table-primary"><tr><th>Bil.</th><th>No. Pengenalan</th><th>Nama</th><th>Umur</th><th>Status</th><th>Tindakan</th></tr></thead>
                                            <tbody id="senarai-anak-tbody"><tr><td colspan="6" class="text-center">Tiada maklumat anak.</td></tr></tbody>
                                        </table>
                                    </div>
                                    <div class="d-flex justify-content-between mt-4">
                                        <button type="button" class="btn btn-secondary btn-prev">Kembali</button>
                                        <button type="button" class="btn btn-primary btn-next">Teruskan <i class="fas fa-arrow-right ms-1"></i></button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="accordion shadow-lg mb-3" id="accordion-step-4">
                        <div class="accordion-item">
                            <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseFour"><i class="fas fa-file me-2"></i> Dokumen Sokongan</button></h2>
                            <div id="collapseFour" class="accordion-collapse collapse">
                                <div class="accordion-body">
                                    <div class="alert alert-info">
                                        <ul>
                                            <li>Format: .pdf, .png, .jpg.</li>
                                            <li>Maksimum 3 dokumen.</li>
                                        </ul>
                                    </div>
                                    <div class="row g-3 mt-3 mb-3 p-3 border rounded bg-light">
                                        <div class="col-md-6">
                                            <label class="form-label">Jenis Dokumen</label>
                                            <select id="doc-jenis" class="form-select">
                                                <option value="" selected disabled>Sila Pilih</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Dokumen</label>
                                            <div class="input-group">
                                                <input type="file" class="form-control" id="doc-file">
                                                <button class="btn btn-success" type="button" id="btn-add-dokumen"><i class="fas fa-upload"></i> Muat Naik</button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-striped">
                                            <thead class="table-primary"><tr><th>Bil.</th><th>Jenis Dokumen</th><th>Nama Fail</th><th>Tindakan</th></tr></thead>
                                            <tbody id="senarai-dokumen-tbody"><tr><td colspan="4" class="text-center">Tiada fail dimuatnaik.</td></tr></tbody>
                                        </table>
                                    </div>
                                    <div class="d-flex justify-content-between mt-4">
                                        <button type="button" class="btn btn-secondary btn-prev">Kembali</button>
                                        <button type="button" class="btn btn-primary btn-next">Teruskan <i class="fas fa-arrow-right ms-1"></i></button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="accordion shadow-lg mb-3" id="accordion-step-5">
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseFive">
                                    <i class="fas fa-shield me-2"></i> Waris
                                </button>
                            </h2>
                            <div id="collapseFive" class="accordion-collapse collapse">
                                <div class="accordion-body">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label"><span class="text-danger">*</span> Maklumat Waris</label>
                                            <select class="form-select" id="waris-maklumat" name="status_waris" required>
                                                <option value="Ada Waris" <?php if($waris_status == 'Ada Waris') echo 'selected'; ?>>Ada Waris</option>
                                                <option value="Tiada Waris" <?php if($waris_status == 'Tiada Waris') echo 'selected'; ?>>Tiada Waris</option>
                                                <option value="Sama Seperti Maklumat Pasangan" <?php if($waris_status == 'Sama Seperti Maklumat Pasangan') echo 'selected'; ?>>Sama Seperti Maklumat Pasangan</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label"><span class="text-danger">*</span> Hubungan</label>
                                            <select class="form-select" id="waris-hubungan" name="hubungan_waris" required>
                                                <option value="">Sila Pilih</option>
                                                <option value="Pasangan" <?php if($waris_hubungan == 'Pasangan') echo 'selected'; ?>>Pasangan</option>
                                                <option value="Ibu/bapa" <?php if($waris_hubungan == 'Ibu/bapa') echo 'selected'; ?>>Ibu/bapa</option>
                                                <option value="Anak" <?php if($waris_hubungan == 'Anak') echo 'selected'; ?>>Anak</option>
                                                <option value="Adik beradik" <?php if($waris_hubungan == 'Adik beradik') echo 'selected'; ?>>Adik beradik</option>
                                                <option value="Cucu" <?php if($waris_hubungan == 'Cucu') echo 'selected'; ?>>Cucu</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label"><span class="text-danger">*</span> Jenis Pengenalan</label>
                                            <select class="form-select" id="waris-jenis-id" name="jenis_id_waris" required>
                                                <option value="No. MyKad" <?php if($waris_jenis_id == 'No. MyKad') echo 'selected'; ?>>No. MyKad</option>
                                                <option value="MYPR" <?php if($waris_jenis_id == 'MYPR') echo 'selected'; ?>>MYPR</option>
                                                <option value="MYKAS" <?php if($waris_jenis_id == 'MYKAS') echo 'selected'; ?>>MYKAS</option>
                                                <option value="MyKid" <?php if($waris_jenis_id == 'MyKid') echo 'selected'; ?>>MyKid</option>
                                                <option value="Sijil Lahir" <?php if($waris_jenis_id == 'Sijil Lahir') echo 'selected'; ?>>Sijil Lahir</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label"><span class="text-danger">*</span> No. Pengenalan</label>
                                            <input type="text" class="form-control" id="waris-kp" name="ic_waris" value="<?php echo htmlspecialchars($waris_ic); ?>" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label"><span class="text-danger">*</span> Nama Waris</label>
                                            <input type="text" class="form-control" id="waris-nama" name="nama_waris" value="<?php echo htmlspecialchars($waris_nama); ?>" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label"><span class="text-danger">*</span> No. Telefon Waris</label>
                                            <input type="text" class="form-control" id="waris-tel" name="tel_waris" value="<?php echo htmlspecialchars($waris_tel); ?>" required>
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-between mt-4">
                                        <button type="button" class="btn btn-secondary btn-prev">Kembali</button>
                                        <button type="button" class="btn btn-primary btn-next">Teruskan <i class="fas fa-arrow-right ms-1"></i></button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="accordion shadow-lg mb-3" id="accordion-step-6">
                        <div class="accordion-item">
                            <h2 class="accordion-header"><button class="accordion-button collapsed" type="button"><i class="fas fa-check-circle me-2"></i> Pengesahan</button></h2>
                            <div id="collapseSix" class="accordion-collapse collapse">
                                <div class="accordion-body">
                                    <div class="alert alert-secondary mb-4">
                                        <h5 class="alert-heading mb-3"><i class="fas fa-list-check me-2"></i> Ringkasan Maklumat</h5>
                                        <div class="row mb-2"><div class="col-4 fw-bold">Nama:</div><div class="col-8" id="review-nama">-</div></div>
                                        <div class="row mb-2"><div class="col-4 fw-bold">No. Pengenalan:</div><div class="col-8" id="review-ic">-</div></div>
                                        <div class="row mb-2"><div class="col-4 fw-bold">Tarikh Borang:</div><div class="col-8"><?php echo date("d/m/Y"); ?></div></div>
                                    </div>
                                    
                                    <p>Untuk teruskan proses permohonan, sila isi Captcha.</p>
                                    
                                    <div class="mb-3 row align-items-center">
                                        <div class="col-auto">
                                            <div class="d-flex align-items-center gap-2">
                                                <div id="captcha-display" class="bg-dark text-white p-2 rounded text-center fw-bold user-select-none" 
                                                    style="letter-spacing: 4px; font-family: monospace; font-size: 1.2rem; min-width: 100px;">
                                                    ...
                                                </div>
                                                <button type="button" class="btn btn-outline-secondary btn-sm" id="btn-reload-captcha" title="Tukar Captcha">
                                                    <i class="fas fa-sync-alt"></i>
                                                </button>
                                            </div>
                                        </div>
                                        <div class="col">
                                            <input type="text" class="form-control" id="input-captcha" placeholder="Masukkan captcha" required autocomplete="off">
                                        </div>
                                        <div class="col-auto">
                                            <button type="button" class="btn btn-info text-white" id="btn-sahkan-captcha">SAHKAN CAPTCHA</button>
                                        </div>
                                    </div>

                                    <div class="d-flex justify-content-between mt-4">
                                        <button type="button" class="btn btn-secondary btn-prev">Kembali</button>
                                        <button type="button" class="btn btn-primary" id="btn-trigger-modal" disabled>Teruskan</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="modal fade" id="modalPengesahan" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Pengesahan</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p>Saya <strong id="modal-nama-txt" class="text-uppercase"></strong> yang bernombor Mykad <strong id="modal-ic-txt"></strong></p>
                        
                        <div class="form-check p-3 bg-light border rounded mt-3">
                            <input class="form-check-input" type="checkbox" id="check-pengakuan">
                            <label class="form-check-label text-justify" for="check-pengakuan">
                                Mengakui bahawa maklumat yang diberikan dalam borang ini adalah benar, lengkap dan betul.
                            </label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                        <button type="button" class="btn btn-success btn-lg" id="btn-hantar-permohonan">
                            <i class="fas fa-paper-plane me-2"></i> Simpan Kemaskini
                        </button>
                    </div>
                </div>
            </div>
        </div>
        
        <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
        <script src="../../assets/js/main.js"></script>
        <script src="../../assets/js/pengguna/pengguna.js"></script>

        <script>
                document.addEventListener('DOMContentLoaded', async function() {

                    const statusSelect = document.getElementById('status-perkahwinan-pemohon');
                    const allAccordionWrappers = document.querySelectorAll('#permohonan-form .accordion');
                    const allProgressSteps = document.querySelectorAll('.permohonan-progress-bar .step');
                    const docJenisSelect = document.getElementById('doc-jenis');
                    
                    let anakList = <?php echo $json_anak ?: '[]'; ?>; // parse php json to js array
                    let visibleStepIndexes = [0, 4, 5];
                    let currentVisibleIndex = 0;

                    // take data from php
                    const appliedAidsList = <?php echo $json_applied_aids ?: '[]'; ?>;
                
                    // debugging - can see output appear in Console browser (F12) 
                    console.log("Senarai Bantuan Terdahulu:", appliedAidsList);

                    const selectBantuan = document.getElementById('jenis-permohonan');
                    const alertMsg = document.getElementById('aid-alert');
                    
                    const nextBtn = document.querySelector('.btn-next') || document.getElementById('btn-hantar-permohonan'); 

                    if (selectBantuan) {
                        selectBantuan.addEventListener('change', function() {
                            const selectedCode = this.value;
                            console.log("Anda pilih:", selectedCode); // debugging

                            // check if already applied
                            if (appliedAidsList.includes(selectedCode)) {
                                
                                // show alert to user
                                alert("PERHATIAN: Anda telah memohon bantuan ini sebelum ini.");
                                
                                // show alert message in form
                                if(alertMsg) alertMsg.classList.remove('d-none');

                                // disable next button
                                if(nextBtn) {
                                    nextBtn.disabled = true;
                                    nextBtn.innerHTML = "Permohonan Wujud";
                                }

                            } else {
                                // valid option selected
                                if(alertMsg) alertMsg.classList.add('d-none');
                                
                                // enable next button
                                if(nextBtn) {
                                    nextBtn.disabled = false;
                                    nextBtn.innerHTML = 'Teruskan <i class="fas fa-arrow-right ms-1"></i>'; // Reset text button asal
                                }
                            }
                        });
                    }

                    //postcode auto-fill logic
                    try {
                            const response = await fetch('../../includes/json/postcode.json');
                            const postcodeData = await response.json();

                            $('#poskod-pemohon').on('input', function() {
                                var poskod = $(this).val();
                                
                                // Element fields
                                var bandarInput = $('#bandar-pemohon');
                                var negeriInput = $('#negeri-pemohon');

                                if (poskod.length === 5) {
                                    bandarInput.val("Sedang cari...");
                                    negeriInput.val("Sedang cari...");

                                    setTimeout(function() {
                                        if (postcodeData[poskod]) {
                                            bandarInput.val(postcodeData[poskod].city).prop('readonly', true).addClass('bg-light');
                                            negeriInput.val(postcodeData[poskod].state).prop('readonly', true).addClass('bg-light');
                                        } else {
                                            bandarInput.val("").prop('readonly', false).removeClass('bg-light').attr('placeholder', 'Sila isi bandar');
                                            negeriInput.val("").prop('readonly', false).removeClass('bg-light').attr('placeholder', 'Sila isi negeri');
                                        }
                                    }, 100);
                                } else {
                                    bandarInput.val("").prop('readonly', true).addClass('bg-light').attr('placeholder', 'Auto');
                                    negeriInput.val("").prop('readonly', true).addClass('bg-light').attr('placeholder', 'Auto');
                                }
                            });
                        } catch (error) {
                            console.error("Gagal load postcode.json:", error);
                            $('#bandar-pemohon, #negeri-pemohon').prop('readonly', false).removeClass('bg-light');
                        }

                        // init components
                        flatpickr(".datepicker", { dateFormat: "Y-m-d", altInput: true, altFormat: "d/m/Y", disableMobile: "true" });
                        const allCollapseInstances = Array.from(allAccordionWrappers).map(item => {
                            return bootstrap.Collapse.getOrCreateInstance(item.querySelector('.accordion-collapse'), { toggle: false });
                        });

                        // navigation logic
                        function updateVisibleFlow() {
                            const status = statusSelect.value;
                            if (status === 'Kahwin') visibleStepIndexes = [0, 1, 2, 3, 4, 5];
                            else if (status === 'Cerai' || status === 'Kematian Pasangan') visibleStepIndexes = [0, 2, 3, 4, 5];
                            else visibleStepIndexes = [0, 4, 5]; 
                            
                            renderSteps();
                            updateDocumentOptions(status);
                        }

                        function updateDocumentOptions(status) {
                            docJenisSelect.innerHTML = '<option value="" selected disabled>Sila Pilih</option>';
                            let options = [];
                            if(status === 'Kahwin') options = ['Sijil Kahwin', 'Pengesahan Pasangan', 'Pengesahan Status Pelajar', 'Sijil Lahir Anak'];
                            else if (status === 'Cerai') options = ['Sijil Cerai', 'Pengesahan Status Pelajar', 'Sijil Lahir Anak'];
                            else if (status === 'Kematian Pasangan') options = ['Sijil Kematian Pasangan', 'Pengesahan Status Pelajar', 'Sijil Lahir Anak'];
                            else options = ['Pengesahan Status Pelajar', 'Sijil Lahir Anak']; 

                            options.forEach(opt => {
                                const el = document.createElement('option'); el.value = opt; el.text = opt; docJenisSelect.appendChild(el);
                            });
                        }

                        function renderSteps() {
                            allProgressSteps.forEach((step, index) => {
                                step.classList.toggle('d-none', !visibleStepIndexes.includes(index));
                                step.classList.remove('active');
                            });
                            showVisibleStep(currentVisibleIndex);
                        }

                        function showVisibleStep(index) {
                            if (index < 0 || index >= visibleStepIndexes.length) return;
                            currentVisibleIndex = index;
                            const actualStepIndex = visibleStepIndexes[currentVisibleIndex];

                            if (actualStepIndex === 5) populateReview();

                            allAccordionWrappers.forEach((wrapper, i) => {
                                const collapse = allCollapseInstances[i];
                                if (i === actualStepIndex) {
                                    wrapper.classList.remove('d-none');
                                    collapse.show();
                                } else {
                                    wrapper.classList.add('d-none');
                                    collapse.hide();
                                }
                            });
                            
                            allProgressSteps.forEach((step, i) => {
                                if(visibleStepIndexes.includes(i) && visibleStepIndexes.indexOf(i) <= currentVisibleIndex) {
                                    step.classList.add('active');
                                }
                            });
                            window.scrollTo({ top: 100, behavior: 'smooth' });
                        }

                        function validateCurrentStep() {
                            const actualIndex = visibleStepIndexes[currentVisibleIndex];
                            const container = allAccordionWrappers[actualIndex].querySelector('.accordion-collapse');
                            const inputs = container.querySelectorAll('input[required], select[required]');
                            
                            for (let input of inputs) {
                                if (input.offsetParent !== null && !input.disabled && !input.checkValidity()) {
                                    input.reportValidity();
                                    return false;
                                }
                            }
                            return true;
                        }

                        // button event listeners
                        document.querySelectorAll('.btn-next').forEach(btn => {
                            btn.addEventListener('click', (e) => { e.preventDefault(); if (validateCurrentStep()) showVisibleStep(currentVisibleIndex + 1); });
                        });
                        document.querySelectorAll('.btn-prev').forEach(btn => {
                            btn.addEventListener('click', (e) => { e.preventDefault(); showVisibleStep(currentVisibleIndex - 1); });
                        });

                        statusSelect.addEventListener('change', function() {
                            ['tarikh-kahwin-wrapper', 'tarikh-cerai-wrapper', 'tarikh-kematian-wrapper'].forEach(id => {
                                document.getElementById(id).classList.add('d-none');
                                const inp = document.querySelector(`#${id} input`);
                                if(inp) inp.removeAttribute('required');
                            });

                            if (this.value === 'Kahwin') {
                                document.getElementById('tarikh-kahwin-wrapper').classList.remove('d-none');
                                document.getElementById('tarikh-kahwin').setAttribute('required', 'true');
                            } else if (this.value === 'Cerai') {
                                document.getElementById('tarikh-cerai-wrapper').classList.remove('d-none');
                                document.getElementById('tarikh-cerai').setAttribute('required', 'true');
                            } else if (this.value === 'Kematian Pasangan') {
                                document.getElementById('tarikh-kematian-wrapper').classList.remove('d-none');
                                document.getElementById('tarikh-kematian').setAttribute('required', 'true');
                            }
                            updateVisibleFlow();
                        });

                        function populateReview() {
                                document.getElementById('review-nama').innerText = document.getElementById('nama-pemohon').value || '-';
                                document.getElementById('review-ic').innerText = document.getElementById('mykad-pemohon').value || '-';
                                document.getElementById('modal-nama-txt').innerText = document.getElementById('nama-pemohon').value || '-';
                                document.getElementById('modal-ic-txt').innerText = document.getElementById('mykad-pemohon').value || '-';
                        }

                        // hendle waris auto-fill
                        const warisSelect = document.getElementById('waris-maklumat');
                        warisSelect.addEventListener('change', function() {
                            if (this.value === 'Sama Seperti Maklumat Pasangan') {
                                document.getElementById('waris-nama').value = document.getElementById('pasangan-nama').value;
                                document.getElementById('waris-kp').value = document.getElementById('pasangan-no-pengenalan').value;
                                document.getElementById('waris-tel').value = document.getElementById('pasangan-tel-bimbit').value;
                                document.getElementById('waris-jenis-id').value = document.getElementById('pasangan-jenis-pengenalan').value;
                                document.getElementById('waris-hubungan').value = 'Pasangan'; 
                            } else if (this.value === 'Tiada Waris') {
                                document.getElementById('waris-nama').value = '-';
                                document.getElementById('waris-kp').value = '-';
                                document.getElementById('waris-tel').value = '-';
                            } else {
                                document.getElementById('waris-nama').value = '';
                                document.getElementById('waris-kp').value = '';
                                document.getElementById('waris-tel').value = '';
                            }
                        });

                        // handle dependent logic
                        const btnSimpanAnak = document.getElementById('btn-simpan-anak');
                        const tbodyAnak = document.getElementById('senarai-anak-tbody');

                        // render initial data from db
                        if (anakList.length > 0) renderAnakTable();

                        if(btnSimpanAnak) {
                            btnSimpanAnak.addEventListener('click', function() {
                                const ic = document.getElementById('anak-no-pengenalan').value;
                                const nama = document.getElementById('anak-nama').value;
                                const umur = document.getElementById('anak-umur').value;
                                const status = document.getElementById('anak-status').value;

                                if(!ic || !nama || !umur || !status) { alert("Sila isi semua butiran anak."); return; }

                                const newAnak = { dependent_ICNum: ic, dependent_name: nama, dependent_age: umur, dependent_status: status };
                                anakList.push(newAnak);
                                renderAnakTable();
                                
                                // reset form
                                document.getElementById('anak-no-pengenalan').value = '';
                                document.getElementById('anak-nama').value = '';
                                document.getElementById('anak-umur').value = '';
                            });
                        }

                        function renderAnakTable() {
                            tbodyAnak.innerHTML = '';
                            if (anakList.length === 0) {
                                tbodyAnak.innerHTML = '<tr><td colspan="6" class="text-center">Tiada maklumat anak.</td></tr>';
                                return;
                            }
                            anakList.forEach((anak, index) => {
                                const row = `<tr><td>${index + 1}</td><td>${anak.dependent_ICNum}</td><td>${anak.dependent_name}</td><td>${anak.dependent_age}</td><td>${anak.dependent_status}</td><td><button type="button" class="btn btn-danger btn-sm" onclick="hapusAnak(${index})"><i class="fas fa-trash"></i></button></td></tr>`;
                                tbodyAnak.insertAdjacentHTML('beforeend', row);
                            });
                        }
                        window.hapusAnak = function(index) {
                            if(confirm("Padam anak ini?")) { anakList.splice(index, 1); renderAnakTable(); }
                        };

                        // upload dokument logic
                        let uploadedFiles = []; 
                        let deletedFileIds = [];
                        const dbDokumenList = <?php echo $json_dokumen ?: '[]'; ?>; // taken rom PHP
                        const btnUpload = document.getElementById('btn-add-dokumen');
                        const tbodyDoc = document.getElementById('senarai-dokumen-tbody');

                        // init existing documents from db
                        if (dbDokumenList.length > 0) {
                            dbDokumenList.forEach(doc => {
                                uploadedFiles.push({ id: doc.id, type: doc.type, name: doc.name, existing: true, fileObj: null });
                            });
                            renderDocTable(); 
                        }

                        if(btnUpload) {
                            btnUpload.addEventListener('click', function() {
                                const jenisSelect = document.getElementById('doc-jenis');
                                const fileInput = document.getElementById('doc-file');
                                const jenis = jenisSelect.value;
                                const file = fileInput.files[0];

                                if(!jenis || jenis === "") { alert("Sila pilih Jenis Dokumen."); return; }
                                if(!file) { alert("Sila pilih fail."); return; }
                                if(uploadedFiles.length >= 3) { alert("Maksimum 3 dokumen sahaja."); return; }

                                uploadedFiles.push({ id: null, type: jenis, name: file.name, existing: false, fileObj: file });
                                renderDocTable();
                                
                                jenisSelect.value = ""; fileInput.value = "";
                            });
                        }

                        function renderDocTable() {
                            tbodyDoc.innerHTML = '';
                            // remove previous hidden inputs
                            document.querySelectorAll('.doc-hidden-input').forEach(el => el.remove());

                            if(uploadedFiles.length === 0) {
                                tbodyDoc.innerHTML = '<tr><td colspan="4" class="text-center">Tiada fail dimuatnaik.</td></tr>';
                                return;
                            }

                            uploadedFiles.forEach((item, index) => {
                                let statusBadge = item.existing ? '<span class="badge bg-success">Disimpan</span>' : '<span class="badge bg-warning text-dark">Baru</span>';
                                const row = `<tr><td>${index + 1}</td><td>${item.type}</td><td>${item.name} <br> ${statusBadge}</td><td><button type="button" class="btn btn-sm btn-danger" onclick="removeDoc(${index})"><i class="fas fa-trash"></i></button></td></tr>`;
                                tbodyDoc.insertAdjacentHTML('beforeend', row);
                            });

                            // append deleted file ids as hidden input
                            const container = document.getElementById('accordion-step-4'); 
                            if (container) {
                                const delInput = document.createElement('input');
                                delInput.type = 'hidden'; delInput.name = 'deleted_document_ids'; delInput.value = JSON.stringify(deletedFileIds);
                                delInput.classList.add('doc-hidden-input'); container.appendChild(delInput);
                            }
                        }

                        window.removeDoc = function(index) {
                            if(!confirm("Padam dokumen?")) return;
                            const item = uploadedFiles[index];
                            if (item.existing && item.id) deletedFileIds.push(item.id);
                            uploadedFiles.splice(index, 1);
                            renderDocTable();
                        };

                        // captcha logic
                        // --- CAPTCHA & MODAL LOGIC ---
    function loadCaptcha() {
        $('#captcha-display').text('...'); 
        $.ajax({
            url: '../../generate_captcha.php',
            type: 'GET',
            dataType: 'json',
            success: function(res) {
                if(res.status === 'success') {
                    $('#captcha-display').text(res.code);
                }
            },
            error: function() {
                $('#captcha-display').text('Error');
            }
        });
    }

    loadCaptcha();

    $('#btn-reload-captcha').click(function() {
        loadCaptcha();
        $('#input-captcha').val(''); 
        $('#btn-trigger-modal').prop('disabled', true);
    });

    document.getElementById('btn-sahkan-captcha').addEventListener('click', function() {
        const inputVal = document.getElementById('input-captcha').value;
        const verifyBtn = $(this);

        if(!inputVal) {
            alert("Sila masukkan kod captcha.");
            return;
        }

        verifyBtn.prop('disabled', true).text('Semak...');

        $.ajax({
            url: '../../generate_captcha.php',
            type: 'POST',
            data: { captcha_input: inputVal },
            dataType: 'json',
            success: function(res) {
                if(res.status === 'success') {
                    alert("Captcha Sah! Sila tekan butang Teruskan.");
                    document.getElementById('btn-trigger-modal').removeAttribute('disabled');
                    $('#input-captcha').prop('disabled', true);
                    $('#btn-sahkan-captcha').text('BERJAYA').removeClass('btn-info').addClass('btn-success');
                } else {
                    alert("Captcha Salah. Sila cuba lagi.");
                    loadCaptcha();
                    $('#input-captcha').val('');
                }
            },
            error: function() {
                alert("Ralat sistem semasa menyemak captcha.");
            },
            complete: function() {
                if($('#btn-sahkan-captcha').text() !== 'BERJAYA') {
                    verifyBtn.prop('disabled', false).text('SAHKAN CAPTCHA');
                }
            }
        });
    });

                        document.getElementById('btn-trigger-modal').addEventListener('click', function() {
        populateReview();
        const modal = new bootstrap.Modal(document.getElementById('modalPengesahan'));
        modal.show();
    });

                    // submit application logic
                    const btnHantar = document.getElementById('btn-hantar-permohonan');

                    if(btnHantar){
                        btnHantar.addEventListener('click', function(e) {
                            e.preventDefault();

                            // validation 
                            const checkPengakuan = document.getElementById('check-pengakuan');
                            if (!checkPengakuan.checked) {
                                alert("Sila tandakan kotak pengakuan sebelum menghantar permohonan.");
                                return;
                            }

                            // collect form
                            const form = document.getElementById('permohonan-form');
                            const formData = new FormData(form);

                            formData.append('action', 'submit_application');
                            
                            // insert dependent data
                            formData.append('senarai_anak', JSON.stringify(anakList)); 

                            //  insert uploaded files
                            if (uploadedFiles.length > 0) {
                                uploadedFiles.forEach((item) => {
                                    if (item.fileObj) {
                                        formData.append('dokumen[]', item.fileObj);        
                                        formData.append('jenis_dokumen[]', item.type); 
                                    }
                                });
                            }

                            btnHantar.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sedang Memproses...';
                            btnHantar.disabled = true;

                            // send to server
                            fetch('proses-permohonan.php', {
                                method: 'POST',
                                body: formData
                            })
                            .then(response => response.json())
                            .then(data => {
                                if (data.status === 'success') {
                                    alert("Permohonan Berjaya Disimpan!");
                                    window.location.href = 'butiran-permohonan.php?id=' + data.application_id; 
                                } else {
                                    alert("Gagal menyimpan data: " + data.message);
                                    console.error(data.debug);
                                    btnHantar.innerHTML = '<i class="fas fa-paper-plane me-2"></i> Simpan Kemaskini';
                                    btnHantar.disabled = false;
                                }
                            })
                            .catch(error => {
                                console.error('Fetch Error:', error);
                                alert("Ralat sistem. Sila semak Console (F12).");
                                btnHantar.innerHTML = '<i class="fas fa-paper-plane me-2"></i> Simpan Kemaskini';
                                btnHantar.disabled = false;
                            });
                        });
                    }

                        updateVisibleFlow();
                    });
    </script>
</body>
<?php include "../../includes/pengguna/footer.php"; ?>
</html>