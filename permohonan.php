<?php
include 'includes/db_connect.php'; 

$q_aid_schemes = mysqli_query($conn, "SELECT financialaid_name, `financialaid_code` 
                                      FROM financial_aid 
                                      WHERE financialaid_active = 1 
                                      ORDER BY financialaid_name ASC");

$aid_schemes = [];
if ($q_aid_schemes) {
    while ($row = mysqli_fetch_assoc($q_aid_schemes)) {
        $aid_schemes[] = $row;
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>myBANTUAN - Permohonan</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/permohonanStyle.css">
    <link rel="stylesheet" href="assets/css/indexStyle.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" type="text/css" href="https://npmcdn.com/flatpickr/dist/themes/material_blue.css"> 
</head>
<body>
    <?php include 'includes/navbar-index.php'; ?>

    <div class="container" id="features-page">
        <div class="container-fluid py-3 breadcrumb-bg">
            <div class="container">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="/index.php">Laman Utama</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Permohonan</li>
                    </ol>
                </nav>
            </div>
        </div>

        <div class="container my-5" id="permohonan-page-content">
            <div class="permohonan-progress-bar mb-4">
                <div class="step" data-step="1"><div class="step-icon"><i class="fas fa-user"></i></div><div class="step-name">Pemohon</div></div>
                <div class="step" data-step="2"><div class="step-icon"><i class="fas fa-heart"></i></div><div class="step-name">Pasangan</div></div>
                <div class="step" data-step="3"><div class="step-icon"><i class="fas fa-user-group"></i></div><div class="step-name">Tanggungan</div></div>
                <div class="step" data-step="4"><div class="step-icon"><i class="fas fa-file"></i></div><div class="step-name">Dokumen</div></div>
                <div class="step" data-step="5"><div class="step-icon"><i class="fas fa-shield"></i></div><div class="step-name">Waris</div></div>
                <div class="step" data-step="6"><div class="step-icon"><i class="fas fa-check-circle"></i></div><div class="step-name">Pengesahan</div></div>
            </div>

            <form id="permohonan-form" enctype="multipart/form-data">
                
                <!-- STEP 1: applicant -->
                <div class="accordion shadow-lg mb-3" id="accordion-step-1">
                    <div class="accordion-item">
                        <h2 class="accordion-header"><button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne"><i class="fas fa-user me-2"></i> Maklumat Pemohon</button></h2>
                        <div id="collapseOne" class="accordion-collapse collapse show">
                            <div class="accordion-body">
                                <div class="alert alert-info">
                                    <ul class="mb-0"><li>
                                                        Sekiranya Pemohon berstatus <strong>Kahwin</strong>, sila muat naik dokumen sijil perkahwinan atau sila kemukakan sijil perkahwinan asal dan salinan ke Pejabat HASiL berhampiran selewat-lewatnya 7 hari selepas permohonan dibuat bagi tujuan pemprosesan permohonan.
                                                    </li>
                                                    <li>
                                                        Sekiranya Pemohon berstatus <strong>Cerai</strong>, sila muat naik dokumen sijil cerai atau sila kemukakan sijil cerai asal dan salinan ke Pejabat HASiL berhampiran selewat-lewatnya 7 hari selepas permohonan dibuat bagi tujuan pemprosesan permohonan.
                                                    </li>
                                                    <li>
                                                        Sekiranya Pemohon berstatus <strong>Kematian Pasangan</strong>, sila muat naik sijil kematian pasangan atau sila kemukakan sijil kematian asal dan salinan ke Pejabat HASiL berhampiran selewat-lewatnya 7 hari selepas permohonan dibuat bagi tujuan pemprosesan permohonan.
                                                    </li></ul>
                                </div>
                                <div class="row g-4">
                                    <div class="col-12">
                                        <label class="form-label"><span class="text-danger">*</span> Jenis Permohonan</label>
                                        <select id="jenis-permohonan" name="jenis_permohonan" class="form-select" required>
                                            <option value="" selected disabled>Sila Pilih</option>
                                            <?php if (empty($aid_schemes)): ?>
                                                <option value="" disabled>Tiada bantuan aktif buat masa ini</option>
                                            <?php else: ?>
                                                <?php foreach ($aid_schemes as $scheme): ?>
                                                    <option value="<?php echo htmlspecialchars($scheme['financialaid_code']); ?>">
                                                        <?php echo htmlspecialchars($scheme['financialaid_name']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label class="form-label"><span class="text-danger">*</span> No. MyKad</label>
                                        <div class="input-group">
                                            <input type="text" class="form-control" id="mykad-pemohon" name="ic_pemohon" 
                                                placeholder="Contoh: 801010101010" maxlength="12" required>
                                            <button class="btn btn-primary" type="button" id="btn-semak">
                                                <i class="fas fa-search me-1"></i> Semak
                                            </button>
                                        </div>
                                        <div id="ic-error-msg" class="form-text text-danger d-none fw-bold mt-2"></div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Nama</label>
                                        <input type="text" class="form-control bg-light" id="nama-pemohon" name="nama_pemohon" readonly>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Umur</label>
                                        <input type="number" class="form-control bg-light" id="umur-pemohon" name="umur_pemohon" readonly>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Jantina</label>
                                        <input type="text" class="form-control bg-light" id="jantina-display" readonly>
                                        <input type="hidden" id="jantina-pemohon" name="jantina_pemohon">
                                    </div>
                                    <div class="col-md-6"><label class="form-label">No. Telefon Rumah</label><input type="text" class="form-control" id="tel-rumah-pemohon" name="tel_rumah"></div>
                                    <div class="col-md-6"><label class="form-label"><span class="text-danger">*</span> No. Telefon Bimbit</label><input type="text" class="form-control" id="tel-bimbit-pemohon" name="tel_bimbit" required></div>
                                    <div class="col-md-6">
                                        <label class="form-label"><span class="text-danger">*</span> Pekerjaan</label>
                                        <select id="pekerjaan-pemohon" name="pekerjaan_pemohon" class="form-select" required>
                                            <option value="" selected disabled>Sila Pilih</option>
                                            <option value="Kerajaan">Kerajaan</option>
                                            <option value="Swasta">Swasta</option>
                                            <option value="Bekerja Sendiri">Bekerja Sendiri</option>
                                            <option value="Tidak Bekerja">Tidak Bekerja</option>
                                            <option value="Pesara">Pesara</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label"><span class="text-danger">*</span> Status Perkahwinan</label>
                                        <select id="status-perkahwinan-pemohon" name="status_kahwin" class="form-select" required>
                                            <option value="" selected disabled>Sila Pilih</option>
                                            <option value="Kahwin">Kahwin</option>
                                            <option value="Bujang">Bujang</option>
                                            <option value="Cerai">Cerai</option>
                                            <option value="Kematian Pasangan">Kematian Pasangan</option>
                                        </select>
                                    </div>
                                    
                                    <div class="col-md-6 d-none" id="tarikh-kahwin-wrapper">
                                        <label class="form-label"><span class="text-danger">*</span> Tarikh Perkahwinan</label>
                                        <input type="text" class="form-control datepicker" id="tarikh-kahwin" name="tarikh_kahwin">
                                    </div>
                                    <div class="col-md-6 d-none" id="tarikh-cerai-wrapper">
                                        <label class="form-label"><span class="text-danger">*</span> Tarikh Cerai</label>
                                        <input type="text" class="form-control datepicker" id="tarikh-cerai" name="tarikh_cerai">
                                    </div>
                                    <div class="col-md-6 d-none" id="tarikh-kematian-wrapper">
                                        <label class="form-label"><span class="text-danger">*</span> Tarikh Kematian Pasangan</label>
                                        <input type="text" class="form-control datepicker" id="tarikh-kematian" name="tarikh_kematian">
                                    </div>

                                    <div class="col-12"><label class="form-label"><span class="text-danger">*</span> Alamat</label>
                                        <input type="text" class="mb-2 form-control" id="pemohon-alamat" name="alamat1" required placeholder="Baris 1">
                                        <input type="text" class="mb-2 form-control" id="pemohon-alamat-2" name="alamat2" placeholder="Baris 2">
                                        <input type="text" class="form-control" id="pemohon-alamat-3" name="alamat3" placeholder="Baris 3">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label"><span class="text-danger">*</span> Poskod</label>
                                        <input type="text" class="form-control" id="poskod-pemohon" name="poskod" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Bandar</label>
                                        <input type="text" class="form-control bg-light" id="bandar-pemohon" name="bandar" readonly>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Negeri</label>
                                        <input type="text" class="form-control bg-light" id="negeri-pemohon" name="negeri" readonly>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label"><span class="text-danger">*</span> Nama Bank</label>
                                        <select id="nama-bank-pemohon" name="bank_pemohon" class="form-select" required>
                                            <option value="" selected disabled>Sila Pilih</option>
                                            <option value="BANK SIMPANAN NASIONAL">BANK SIMPANAN NASIONAL</option>
                                            <option value="AFFIN BANK BERHAD / AFFIN ISLAMIC BANK BERHAD">AFFIN BANK BERHAD / AFFIN ISLAMIC BANK BERHAD</option>
                                            <option value="AGRO BANK BERHAD">AGRO BANK BERHAD</option>
                                            <option value="AL RAJHI BANKING & INVESTMENT CORPORATION (MALAYSIA) BERHAD">AL RAJHI BANKING & INVESTMENT CORPORATION (MALAYSIA) BERHAD</option>
                                            <option value="ALLIANCE BANK MALAYSIA BERHAD / ALLIANCE ISLAMIC BANK BERHAD">ALLIANCE BANK MALAYSIA BERHAD / ALLIANCE ISLAMIC BANK BERHAD</option>
                                            <option value="AMBANK BERHAD / AM ISLAMIC BANK BERHAD">AMBANK BERHAD / AM ISLAMIC BANK BERHAD</option>
                                            <option value="BANGKOK BANK BERHAD">BANGKOK BANK BERHAD</option>
                                            <option value="BANK ISLAM MALAYSIA BERHAD">BANK ISLAM MALAYSIA BERHAD</option>
                                            <option value="BANK KERJASAMA RAKYAT MALAYSIA BHD">BANK KERJASAMA RAKYAT MALAYSIA BHD</option>
                                            <option value="BANK MUAMALAT MALAYSIA BERHAD">BANK MUAMALAT MALAYSIA BERHAD</option>
                                            <option value="BANK OF AMERICA MALAYSIA BERHAD">BANK OF AMERICA MALAYSIA BERHAD</option>
                                            <option value="BANK OF CHINA (MALAYSIA) BERHAD">BANK OF CHINA (MALAYSIA) BERHAD</option>
                                            <option value="BNP PARIBAS MALAYSIA BERHAD">BNP PARIBAS MALAYSIA BERHAD</option>
                                            <option value="CHINA CONSTRUCTION BANK (MALAYSIA) BERHAD">CHINA CONSTRUCTION BANK (MALAYSIA) BERHAD</option>
                                            <option value="CIMB BANK BERHAD / CIMB ISLAMIC BANK BERHAD">CIMB BANK BERHAD / CIMB ISLAMIC BANK BERHAD</option>
                                            <option value="CITIBANK BERHAD">CITIBANK BERHAD</option>
                                            <option value="DEUTSCHE BANK (MALAYSIA) BERHAD">DEUTSCHE BANK (MALAYSIA) BERHAD</option>
                                            <option value="HONG LEONG BANK BERHAD / HONG LEONG ISLAMIC BANK BERHAD">HONG LEONG BANK BERHAD / HONG LEONG ISLAMIC BANK BERHAD</option>
                                            <option value="HONGKONG SHANGHAI BANK MALAYSIA BHD">HONGKONG SHANGHAI BANK MALAYSIA BHD</option>
                                            <option value="HSBC BANK MALAYSIA BERHAD / HSBC AMANAH MALAYSIA BERHAD">HSBC BANK MALAYSIA BERHAD / HSBC AMANAH MALAYSIA BERHAD</option>
                                            <option value="INDUSTRIAL AND COMMERCIAL BANK OF CHINA (MALAYSIA) BERHAD">INDUSTRIAL AND COMMERCIAL BANK OF CHINA (MALAYSIA) BERHAD</option>
                                            <option value="J.P. MORGAN CHASE BANK BERHAD">J.P. MORGAN CHASE BANK BERHAD</option>
                                            <option value="KUWAIT FINANCE HOUSE (MALAYSIA) BERHAD">KUWAIT FINANCE HOUSE (MALAYSIA) BERHAD</option>
                                            <option value="MALAYAN BANKING BERHAD / MAYBANK ISLAMIC BERHAD">MALAYAN BANKING BERHAD / MAYBANK ISLAMIC BERHAD</option>
                                            <option value="MBSB BANK BERHAD">MBSB BANK BERHAD</option>
                                            <option value="MIZUHO CORPORATE BANK (MALAYSIA) BERHAD">MIZUHO CORPORATE BANK (MALAYSIA) BERHAD</option>
                                            <option value="MUFG BANK (MALAYSIA) BERHAD">MUFG BANK (MALAYSIA) BERHAD</option>
                                            <option value="OCBC BANK MALAYSIA BHD / OCBC AL-AMIN BANK BERHAD">OCBC BANK MALAYSIA BHD / OCBC AL-AMIN BANK BERHAD</option>
                                            <option value="PUBLIC BANK BERHAD / PUBLIC ISLAMIC BANK BERHAD">PUBLIC BANK BERHAD / PUBLIC ISLAMIC BANK BERHAD</option>
                                            <option value="RHB BANK BERHAD / RHB ISLAMIC BANK BERHAD">RHB BANK BERHAD / RHB ISLAMIC BANK BERHAD</option>
                                            <option value="STANDARD CHARTERED BANK MALAYSIA BERHAD / STANDARD CHARTERED SAADIQ BERHAD">STANDARD CHARTERED BANK MALAYSIA BERHAD / STANDARD CHARTERED SAADIQ BERHAD</option>
                                            <option value="SUMITOMO MITSUI BANKING CORPORATION MALAYSIA BERHAD">SUMITOMO MITSUI BANKING CORPORATION MALAYSIA BERHAD</option>
                                            <option value="UNITED OVERSEAS BANK (MALAYSIA) BERHAD (UOB BANK)">UNITED OVERSEAS BANK (MALAYSIA) BERHAD (UOB BANK)</option>
                                            <option value="TIADA MAKLUMAT AKAUN BANK">TIADA MAKLUMAT AKAUN BANK</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6"><label class="form-label"><span class="text-danger">*</span> No. Akaun</label><input type="text" class="form-control" id="no-akaun-bank-pemohon" name="akaun_pemohon" required></div>
                                    <div class="col-md-6"><label class="form-label"><span class="text-danger">*</span> Emel</label><input type="email" class="form-control" id="emel-pemohon" name="emel_pemohon" required></div>
                                    <div class="col-md-6"><label class="form-label"><span class="text-danger">*</span> Pendapatan Kasar (RM)</label><input type="number" class="form-control" id="pendapatan-pemohon" name="pendapatan_pemohon" required></div>
                                </div>
                                <div class="d-flex justify-content-end mt-4"><button type="button" class="btn btn-primary btn-next">Teruskan <i class="fas fa-arrow-right ms-1"></i></button></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- STEP 2: spouse -->
                <div class="accordion shadow-lg mb-3" id="accordion-step-2">
                    <div class="accordion-item">
                        <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTwo"><i class="fas fa-heart me-2"></i> Maklumat Pasangan</button></h2>
                        <div id="collapseTwo" class="accordion-collapse collapse">
                            <div class="accordion-body">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Jenis Pengenalan</label>
                                        <select id="pasangan-jenis-pengenalan" name="jenis_id_pasangan" class="form-select">
                                            <option value="" selected disabled>Sila Pilih</option>
                                            <option value="No. MyKad">No. MyKad</option>
                                            <option value="MyPR">MyPR</option>
                                            <option value="MyKAS">MyKAS</option>
                                            <option value="Sijil Lahir">Sijil Lahir</option>
                                            <option value="No. Pasport">No. Pasport</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">No. Pengenalan</label>
                                        <input type="text" class="form-control" id="pasangan-no-pengenalan" name="ic_pasangan" maxlength="12" 
    onkeypress="return (event.charCode !=8 && event.charCode ==0 || (event.charCode >= 48 && event.charCode <= 57))">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Nama</label>
                                        <input type="text" class="form-control" id="pasangan-nama" name="nama_pasangan">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Jantina</label>
                                        <select id="pasangan-jantina" name="jantina_pasangan" class="form-select">
                                            <option value="" disabled>Sila Pilih</option>
                                            <option value="L">Lelaki</option>
                                            <option value="P">Perempuan</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6"><label class="form-label">No. Telefon</label><input type="text" class="form-control" id="pasangan-tel-bimbit" name="tel_pasangan"></div>
                                    <div class="col-md-6">
                                        <label class="form-label">Pekerjaan</label>
                                        <select id="pasangan-pekerjaan" name="pekerjaan_pasangan" class="form-select">
                                            <option value="" selected disabled>Sila Pilih</option>
                                            <option value="Kerajaan">Kerajaan</option>
                                            <option value="Swasta">Swasta</option>
                                            <option value="Bekerja Sendiri">Bekerja Sendiri</option>
                                            <option value="Tidak Bekerja">Tidak Bekerja</option>
                                            <option value="Pesara">Pesara</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Nama Bank</label>
                                        <select id="pasangan-nama-bank" name="bank_pasangan" class="form-select" required>
                                            <option value="" selected disabled>Sila Pilih</option>
                                            <option value="BANK SIMPANAN NASIONAL">BANK SIMPANAN NASIONAL</option>
                                            <option value="AFFIN BANK BERHAD / AFFIN ISLAMIC BANK BERHAD">AFFIN BANK BERHAD / AFFIN ISLAMIC BANK BERHAD</option>
                                            <option value="AGRO BANK BERHAD">AGRO BANK BERHAD</option>
                                            <option value="AL RAJHI BANKING & INVESTMENT CORPORATION (MALAYSIA) BERHAD">AL RAJHI BANKING & INVESTMENT CORPORATION (MALAYSIA) BERHAD</option>
                                            <option value="ALLIANCE BANK MALAYSIA BERHAD / ALLIANCE ISLAMIC BANK BERHAD">ALLIANCE BANK MALAYSIA BERHAD / ALLIANCE ISLAMIC BANK BERHAD</option>
                                            <option value="AMBANK BERHAD / AM ISLAMIC BANK BERHAD">AMBANK BERHAD / AM ISLAMIC BANK BERHAD</option>
                                            <option value="BANGKOK BANK BERHAD">BANGKOK BANK BERHAD</option>
                                            <option value="BANK ISLAM MALAYSIA BERHAD">BANK ISLAM MALAYSIA BERHAD</option>
                                            <option value="BANK KERJASAMA RAKYAT MALAYSIA BHD">BANK KERJASAMA RAKYAT MALAYSIA BHD</option>
                                            <option value="BANK MUAMALAT MALAYSIA BERHAD">BANK MUAMALAT MALAYSIA BERHAD</option>
                                            <option value="BANK OF AMERICA MALAYSIA BERHAD">BANK OF AMERICA MALAYSIA BERHAD</option>
                                            <option value="BANK OF CHINA (MALAYSIA) BERHAD">BANK OF CHINA (MALAYSIA) BERHAD</option>
                                            <option value="BNP PARIBAS MALAYSIA BERHAD">BNP PARIBAS MALAYSIA BERHAD</option>
                                            <option value="CHINA CONSTRUCTION BANK (MALAYSIA) BERHAD">CHINA CONSTRUCTION BANK (MALAYSIA) BERHAD</option>
                                            <option value="CIMB BANK BERHAD / CIMB ISLAMIC BANK BERHAD">CIMB BANK BERHAD / CIMB ISLAMIC BANK BERHAD</option>
                                            <option value="CITIBANK BERHAD">CITIBANK BERHAD</option>
                                            <option value="DEUTSCHE BANK (MALAYSIA) BERHAD">DEUTSCHE BANK (MALAYSIA) BERHAD</option>
                                            <option value="HONG LEONG BANK BERHAD / HONG LEONG ISLAMIC BANK BERHAD">HONG LEONG BANK BERHAD / HONG LEONG ISLAMIC BANK BERHAD</option>
                                            <option value="HONGKONG SHANGHAI BANK MALAYSIA BHD">HONGKONG SHANGHAI BANK MALAYSIA BHD</option>
                                            <option value="HSBC BANK MALAYSIA BERHAD / HSBC AMANAH MALAYSIA BERHAD">HSBC BANK MALAYSIA BERHAD / HSBC AMANAH MALAYSIA BERHAD</option>
                                            <option value="INDUSTRIAL AND COMMERCIAL BANK OF CHINA (MALAYSIA) BERHAD">INDUSTRIAL AND COMMERCIAL BANK OF CHINA (MALAYSIA) BERHAD</option>
                                            <option value="J.P. MORGAN CHASE BANK BERHAD">J.P. MORGAN CHASE BANK BERHAD</option>
                                            <option value="KUWAIT FINANCE HOUSE (MALAYSIA) BERHAD">KUWAIT FINANCE HOUSE (MALAYSIA) BERHAD</option>
                                            <option value="MALAYAN BANKING BERHAD / MAYBANK ISLAMIC BERHAD">MALAYAN BANKING BERHAD / MAYBANK ISLAMIC BERHAD</option>
                                            <option value="MBSB BANK BERHAD">MBSB BANK BERHAD</option>
                                            <option value="MIZUHO CORPORATE BANK (MALAYSIA) BERHAD">MIZUHO CORPORATE BANK (MALAYSIA) BERHAD</option>
                                            <option value="MUFG BANK (MALAYSIA) BERHAD">MUFG BANK (MALAYSIA) BERHAD</option>
                                            <option value="OCBC BANK MALAYSIA BHD / OCBC AL-AMIN BANK BERHAD">OCBC BANK MALAYSIA BHD / OCBC AL-AMIN BANK BERHAD</option>
                                            <option value="PUBLIC BANK BERHAD / PUBLIC ISLAMIC BANK BERHAD">PUBLIC BANK BERHAD / PUBLIC ISLAMIC BANK BERHAD</option>
                                            <option value="RHB BANK BERHAD / RHB ISLAMIC BANK BERHAD">RHB BANK BERHAD / RHB ISLAMIC BANK BERHAD</option>
                                            <option value="STANDARD CHARTERED BANK MALAYSIA BERHAD / STANDARD CHARTERED SAADIQ BERHAD">STANDARD CHARTERED BANK MALAYSIA BERHAD / STANDARD CHARTERED SAADIQ BERHAD</option>
                                            <option value="SUMITOMO MITSUI BANKING CORPORATION MALAYSIA BERHAD">SUMITOMO MITSUI BANKING CORPORATION MALAYSIA BERHAD</option>
                                            <option value="UNITED OVERSEAS BANK (MALAYSIA) BERHAD (UOB BANK)">UNITED OVERSEAS BANK (MALAYSIA) BERHAD (UOB BANK)</option>
                                            <option value="TIADA MAKLUMAT AKAUN BANK">TIADA MAKLUMAT AKAUN BANK</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6"><label class="form-label">No. Akaun</label><input type="text" class="form-control" id="pasangan-no-akaun" name="akaun_pasangan"></div>
                                </div>
                                <div class="d-flex justify-content-between mt-4">
                                    <button type="button" class="btn btn-secondary btn-prev">Kembali</button>
                                    <button type="button" class="btn btn-primary btn-next">Teruskan <i class="fas fa-arrow-right ms-1"></i></button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- STEP 3: dependent -->
                <div class="accordion shadow-lg mb-3" id="accordion-step-3">
                    <div class="accordion-item">
                        <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseThree"><i class="fas fa-user-group me-2"></i> Maklumat Tanggungan</button></h2>
                        <div id="collapseThree" class="accordion-collapse collapse">
                            <div class="accordion-body">
                                <h5>Tambah Maklumat Anak</h5>
                                <div class="row g-3 mb-3 p-3 border rounded bg-light">
                                    <div class="col-md-6"><label class="form-label">No. Pengenalan</label>
                                    <input type="text" class="form-control" id="anak-no-pengenalan" maxlength="12" 
                                        onkeypress="return (event.charCode !=8 && event.charCode ==0 || (event.charCode >= 48 && event.charCode <= 57))">
                                </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Nama</label>
                                        <input type="text" class="form-control" id="anak-nama">
                                    </div>
                                    <div class="col-md-6"><label class="form-label">Umur</label><input type="number" class="form-control" id="anak-umur"></div>
                                    <div class="col-md-6">
                                        <label class="form-label">Status Anak</label>
                                        <select id="anak-status" class="form-select">
                                            <option value="" selected>Sila Pilih</option>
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

                <!-- STEP 4: supporting document -->
                <div class="accordion shadow-lg mb-3" id="accordion-step-4">
                    <div class="accordion-item">
                        <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseFour"><i class="fas fa-file me-2"></i> Dokumen Sokongan</button></h2>
                        <div id="collapseFour" class="accordion-collapse collapse">
                            <div class="accordion-body">
                                <div class="alert alert-info"><ul><li>Format: .pdf, .png, .jpg.</li><li>Maksimum 3 dokumen.</li></ul></div>
                                <div class="row g-3 mb-3 p-3 border rounded bg-light">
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

                <!-- STEP 5: heir -->
                <div class="accordion shadow-lg mb-3" id="accordion-step-5">
                    <div class="accordion-item">
                        <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseFive"><i class="fas fa-shield me-2"></i> Waris</button></h2>
                        <div id="collapseFive" class="accordion-collapse collapse">
                            <div class="accordion-body">
                                <div class="row g-3">
                                    <div class="col-md-6"><label class="form-label"><span class="text-danger">*</span> Maklumat Waris</label>
                                        <select class="form-select" id="waris-maklumat" name="status_waris" required>4
                                            <option value="" selected>Sila Pilih</option>
                                            <option value="Ada Waris">Ada Waris</option>
                                            <option value="Tiada Waris">Tiada Waris</option>
                                            <option value="Sama Seperti Maklumat Pasangan" id="waris-pasangan-option">Sama Seperti Maklumat Pasangan</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6"><label class="form-label"><span class="text-danger">*</span> Hubungan</label>
                                        <select class="form-select" id="waris-hubungan" name="hubungan_waris" required>
                                            <option value="" selected>Sila Pilih</option>
                                            <option value="Pasangan">Pasangan</option>
                                            <option value="Ibu/bapa">Ibu/bapa</option>
                                            <option value="Anak">Anak</option>
                                            <option value="Adik beradik">Adik beradik</option>
                                            <option value="Cucu">Cucu</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6"><label class="form-label"><span class="text-danger">*</span> Jenis Pengenalan</label>
                                        <select class="form-select" id="waris-jenis-id" name="jenis_id_waris" required>
                                            <option value="">Sila Pilih</option>
                                            <option value="No. MyKad">No. MyKad</option>
                                            <option value="MYPR">MYPR</option>
                                            <option value="MYKAS">MYKAS</option>
                                            <option value="MyKid">MyKid</option>
                                            <option value="Sijil Lahir">Sijil Lahir</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label"><span class="text-danger">*</span> No. Pengenalan</label>
                                        <input type="text" class="form-control" id="waris-kp" name="ic_waris" required maxlength="12" 
            onkeypress="return (event.charCode !=8 && event.charCode ==0 || (event.charCode >= 48 && event.charCode <= 57))">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label"><span class="text-danger">*</span> Nama Waris</label>
                                        <input type="text" class="form-control" id="waris-nama" name="nama_waris" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label"><span class="text-danger">*</span> No. Telefon Waris</label>
                                        <input type="text" class="form-control" id="waris-tel" name="tel_waris" required>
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

                <!-- STEP 6: verification -->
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
                                                Loading...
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

    <!-- modal for verification -->
    <div class="modal fade" id="modalPengesahan" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Pengesahan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Saya <strong id="modal-nama-txt" class="text-uppercase"></strong></p>
                    <p>yang bernombor Mykad <strong id="modal-ic-txt"></strong></p>
                    
                    <div class="form-check p-3 bg-light border rounded mt-3">
                        <input class="form-check-input" type="checkbox" id="check-pengakuan">
                        <label class="form-check-label text-justify" for="check-pengakuan" style="font-size: 0.95rem; line-height: 1.6;">
                            Mengakui bahawa maklumat yang diberikan dalam borang ini adalah benar, lengkap dan betul. Sekiranya saya didapati memberikan maklumat tidak benar atau palsu, saya boleh disabitkan kesalahan di bawah seksyen 193 Kanun Keseksaan (Akta 574) dan boleh dikenakan denda atau hukuman penjara selama tempoh yang boleh sampai tiga (3) tahun serta Kerajaan berhak menarik balik bantuan yang telah diluluskan.
                            <br><br>
                            Saya dengan ini memberi kebenaran dan bersetuju bahawa maklumat dan pendapatan saya seisi rumah disemak dengan agensi-agensi yang dilantik oleh Kementerian Kewangan Malaysia bagi menentukan kelayakan Sumbangan Tunai Rahmah (STR). Semua maklumat berkenaan akan sepenuhnya menjadi hak milik Kerajaan serta boleh digunakan untuk urusan atau program rasmi Kerajaan.
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    <button type="button" class="btn btn-success btn-lg" id="btn-hantar-permohonan">
                        <i class="fas fa-paper-plane me-2"></i> Hantar Permohonan
                    </button>
                </div>
            </div>
        </div>
    </div>

    <a id="goToTopBtn" href="#top" class="btn btn-light rounded-circle shadow">
        <i class="bi bi-arrow-up"></i> 
    </a>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="js/main.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', async function() {

            const statusSelect = document.getElementById('status-perkahwinan-pemohon');
            const allAccordionWrappers = document.querySelectorAll('#permohonan-form .accordion');
            const allProgressSteps = document.querySelectorAll('.permohonan-progress-bar .step');
            const docJenisSelect = document.getElementById('doc-jenis');
            const jenisPermohonanSelect = document.getElementById('jenis-permohonan'); 
            const appliedAidsList = <?php echo isset($json_applied_aids) ? $json_applied_aids : '[]'; ?>;
            
            let uploadedFiles = [];
            let anakList = [];
            let visibleStepIndexes = [0, 4, 5];
            let currentVisibleIndex = 0;

            // flatpickr datepicker
            flatpickr(".datepicker", { dateFormat: "Y-m-d", altInput: true, altFormat: "d/m/Y", disableMobile: "true" });

            // bootstrap collapse instances
            const allCollapseInstances = Array.from(allAccordionWrappers).map(item => {
                const collapseEl = item.querySelector('.accordion-collapse');
                return bootstrap.Collapse.getOrCreateInstance(collapseEl, { toggle: false });
            });

            // check if duplicate application
            if (jenisPermohonanSelect) {
                jenisPermohonanSelect.addEventListener('change', function() {
                    const selectedCode = this.value;
                    
                    const isDuplicate = appliedAidsList.some(code => code.trim() === selectedCode.trim());

                    if (isDuplicate) {
                        alert("PERHATIAN: Anda telah memohon bantuan ini sebelum ini.\n\nSila semak 'Sejarah Permohonan' untuk status terkini.");
                        this.value = "";
                    }
                });
            }

            // navigation flow function
            function updateVisibleFlow() {
                const status = statusSelect.value;
                if (status === 'Kahwin') visibleStepIndexes = [0, 1, 2, 3, 4, 5];
                else if (status === 'Cerai' || status === 'Kematian Pasangan') visibleStepIndexes = [0, 2, 3, 4, 5];
                else visibleStepIndexes = [0, 4, 5]; // Bujang
                
                renderSteps();
                updateDocumentOptions(status);
                updateWarisOptions(status);
            }

            function updateDocumentOptions(status) {
                docJenisSelect.innerHTML = '<option value="" selected disabled>Sila Pilih</option>';
                let options = [];

                if(status === 'Kahwin') {
                    options = ['Sijil Kahwin', 'Pengesahan Pasangan', 'Pengesahan Status Pelajar', 'Sijil Lahir Anak'];
                } else if (status === 'Cerai') {
                    options = ['Sijil Cerai', 'Pengesahan Status Pelajar', 'Sijil Lahir Anak'];
                } else if (status === 'Kematian Pasangan') {
                    options = ['Sijil Kematian Pasangan', 'Pengesahan Status Pelajar', 'Sijil Lahir Anak'];
                } else {
                    options = ['Pengesahan Status Pelajar', 'Sijil Lahir Anak']; 
                }

                options.forEach(opt => {
                    const el = document.createElement('option');
                    el.value = opt;
                    el.text = opt;
                    docJenisSelect.appendChild(el);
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

                // if entering Confirmation Step, populate data
                if (actualStepIndex === 5) {
                    populateReview();
                }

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
                    if(visibleStepIndexes.includes(i)) {
                            if(visibleStepIndexes.indexOf(i) <= currentVisibleIndex) step.classList.add('active');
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

            // event listeners for navigation buttons
            document.querySelectorAll('.btn-next').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    if (validateCurrentStep()) {
                        showVisibleStep(currentVisibleIndex + 1);
                    }
                });
            });

            document.querySelectorAll('.btn-prev').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    showVisibleStep(currentVisibleIndex - 1);
                });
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

            // postcode autofill
            try {
                const response = await fetch('../includes/json/postcode.json'); 
                const postcodeData = await response.json();

                $('#poskod-pemohon').on('keyup', function() {
                    var poskod = $(this).val();
                    if (poskod.length === 5) {
                        $('#bandar-pemohon').val("Sedang cari..."); $('#negeri-pemohon').val("Sedang cari...");
                        setTimeout(function() {
                            if (postcodeData[poskod]) {
                                $('#bandar-pemohon').val(postcodeData[poskod].city);
                                $('#negeri-pemohon').val(postcodeData[poskod].state);
                            } else {
                                $('#bandar-pemohon').val(""); 
                                $('#negeri-pemohon').val("");
                            }
                        }, 100);
                    }
                    else {
                        $('#bandar-pemohon').val(""); 
                        $('#negeri-pemohon').val("");
                    }
                });
            } catch (error) {
                console.error("Gagal load postcode:", error);
            }

            // heir and spouse autofill
            function updateWarisOptions(status) {
                const warisPasanganOption = document.getElementById('waris-pasangan-option');
                if (warisPasanganOption) 
                    if (status === 'Bujang') {
                        warisPasanganOption.style.display = 'none';
                        
                        const warisSelect = document.getElementById('waris-maklumat');
                        if (warisSelect.value === 'Sama Seperti Maklumat Pasangan') {
                            warisSelect.value = 'Ada Waris'; 
                        }
                    } else {
                        warisPasanganOption.style.display = 'block'; 
                    }
                }

            const warisSelect = document.getElementById('waris-maklumat');
            warisSelect.addEventListener('change', function() {
                if (this.value === 'Sama Seperti Maklumat Pasangan') {
                    
                    const namaPasangan = document.getElementById('pasangan-nama').value;
                    const icPasangan = document.getElementById('pasangan-no-pengenalan').value;
                    const telPasangan = document.getElementById('pasangan-tel-bimbit').value;
                    const jenisIdPasangan = document.getElementById('pasangan-jenis-pengenalan').value;

                    if (!namaPasangan || !icPasangan) {
                        alert("Sila isi butiran di bahagian 'Maklumat Pasangan' terlebih dahulu.");
                        this.value = 'Ada Waris'; // reset selection
                        return;
                    }

                    document.getElementById('waris-nama').value = namaPasangan;
                    document.getElementById('waris-kp').value = icPasangan;
                    document.getElementById('waris-tel').value = telPasangan;
                    document.getElementById('waris-jenis-id').value = jenisIdPasangan;
                    document.getElementById('waris-hubungan').value = 'Pasangan'; 

                } else if (this.value === 'Tiada Waris' || this.value === 'Ada Waris') {
                    document.getElementById('waris-nama').value = '';
                    document.getElementById('waris-kp').value = '';
                    document.getElementById('waris-tel').value = '';
                    document.getElementById('waris-jenis-id').selectedIndex = 0;
                    document.getElementById('waris-hubungan').selectedIndex = 0;
                }
            });

            // check ic number
            $('#btn-semak').click(function(e) {
                e.preventDefault();
                
                var icInput = $('#mykad-pemohon');
                var errorMsg = $('#ic-error-msg');
                var cleanIC = icInput.val().replace(/[^0-9]/g, ''); 

                icInput.removeClass('is-invalid is-valid');
                errorMsg.addClass('d-none').text('');

                if (cleanIC.length !== 12) { 
                    alert("Sila pastikan nombor MyKad mempunyai 12 digit."); 
                    icInput.addClass('is-invalid');
                    return; 
                }

                var btn = $(this);
                var originalText = btn.html();
                btn.html('<i class="fas fa-spinner fa-spin"></i> Checking...').prop('disabled', true);

                function clearDataFields() {
                    $('#nama-pemohon').val('');
                    $('#umur-pemohon').val('');
                    $('#jantina-display').val('');
                    $('#jantina-pemohon').val('');
                }

                $.ajax({
                    url: 'check_ic.php', 
                    type: 'POST', 
                    data: { ic_number: cleanIC }, 
                    dataType: 'json',
                    success: function(res) {
                        clearDataFields(); 

                        if(res.status === 'found') {
                            $('#nama-pemohon').val(res.data.nama);
                            $('#umur-pemohon').val(res.data.umur);
                            $('#jantina-display').val(res.data.jantina);
                            $('#jantina-pemohon').val(res.data.jantina);
                            
                            if (res.isActive === 1) {
                                icInput.addClass('is-invalid');
                                errorMsg.text('Akaun ini sudah aktif. Sila Log Masuk.').removeClass('d-none');
                                alert("MAAF: Akaun anda telah aktif. Sila Log Masuk untuk meneruskan.");
                                
                                window.location.replace('../../account/log-masuk.php'); 
                                
                            } else {
                                icInput.addClass('is-valid').prop('readonly', true);
                                alert("Rekod wujud. Sila teruskan mengisi borang permohonan."); 
                            }

                        } else if (res.status === 'not_found') {
                            icInput.addClass('is-invalid');
                            errorMsg.text(res.message).removeClass('d-none');
                            alert(res.message); 
                            
                        } else {
                            alert("Ralat Sistem: " + res.message);
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error("AJAX Error:", xhr.responseText);
                        alert("Terdapat ralat sistem. Sila cuba sebentar lagi.");
                    },
                    complete: function() { 
                        btn.html(originalText).prop('disabled', false); 
                    }
                });
            });

            // add dependent child
            const btnSimpanAnak = document.getElementById('btn-simpan-anak');
            const tbodyAnak = document.getElementById('senarai-anak-tbody');
            if(btnSimpanAnak) {
                btnSimpanAnak.addEventListener('click', function() {
                    const ic = document.getElementById('anak-no-pengenalan').value;
                    const nama = document.getElementById('anak-nama').value;
                    const umur = document.getElementById('anak-umur').value;
                    const status = document.getElementById('anak-status').value;
                    const cleanIc = ic.replace(/[^0-9]/g, '');

                    if(!cleanIc || !nama || !umur || !status) { 
                        alert("Sila isi semua butiran anak."); 
                        return; 
                    }

                    if (cleanIc.length !== 12) {
                        alert("Format No. K/P Anak salah! Sila pastikan 12 digit nombor.");
                        document.getElementById('anak-no-pengenalan').focus();
                        return;
                    }

                    anakList.push({ ic: cleanIc, nama: nama, umur: umur, status: status });
                    renderAnakTable();
                    
                    document.getElementById('anak-no-pengenalan').value = '';
                    document.getElementById('anak-nama').value = '';
                    document.getElementById('anak-umur').value = '';
                });
            }

            function renderAnakTable() {
                tbodyAnak.innerHTML = '';
                if(anakList.length === 0) {
                    tbodyAnak.innerHTML = '<tr><td colspan="6" class="text-center">Tiada maklumat anak.</td></tr>'; return;
                }
                anakList.forEach((anak, index) => {
                    tbodyAnak.innerHTML += `<tr><td>${index + 1}</td><td>${anak.ic}</td><td>${anak.nama}</td><td>${anak.umur}</td><td>${anak.status}</td><td><button type="button" class="btn btn-sm btn-danger" onclick="removeAnak(${index})"><i class="fas fa-trash"></i></button></td></tr>`;
                });
            }
            window.removeAnak = function(index) { anakList.splice(index, 1); renderAnakTable(); }

            // upload documents
            const btnUpload = document.getElementById('btn-add-dokumen');
            const tbodyDoc = document.getElementById('senarai-dokumen-tbody');
            if(btnUpload) {
                btnUpload.addEventListener('click', function() {
                    const jenisSelect = document.getElementById('doc-jenis');
                    const fileInput = document.getElementById('doc-file');
                    const jenis = jenisSelect.value;
                    const file = fileInput.files[0];

                    if(!jenis || jenis === "") { alert("Sila pilih Jenis Dokumen."); return; }
                    if(!file) { alert("Sila pilih fail."); return; }

                    uploadedFiles.push({ type: jenis, file: file });
                    renderDocTable();
                    jenisSelect.value = ""; fileInput.value = "";
                });
            }

            function renderDocTable() {
                tbodyDoc.innerHTML = '';
                if(uploadedFiles.length === 0) {
                    tbodyDoc.innerHTML = '<tr><td colspan="4" class="text-center">Tiada fail dimuatnaik.</td></tr>'; return;
                }
                uploadedFiles.forEach((item, index) => {
                    tbodyDoc.innerHTML += `<tr><td>${index + 1}</td><td>${item.type}</td><td>${item.file.name}</td><td><button type="button" class="btn btn-sm btn-danger" onclick="removeDoc(${index})"><i class="fas fa-trash"></i></button></td></tr>`;
                });
            }
            window.removeDoc = function(index) { uploadedFiles.splice(index, 1); renderDocTable(); }

            // captcha handling
            function loadCaptcha() {
                $('#captcha-display').text('...'); 
                $.ajax({
                    url: 'generate_captcha.php',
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
                    url: 'generate_captcha.php',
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

            // submit application
            const btnHantar = document.getElementById('btn-hantar-permohonan');

            if(btnHantar){
                btnHantar.addEventListener('click', function(e) {
                    e.preventDefault();

                    const checkPengakuan = document.getElementById('check-pengakuan');
                    if (!checkPengakuan.checked) {
                        alert("Sila tandakan kotak pengakuan sebelum menghantar permohonan.");
                        return;
                    }

                    const form = document.getElementById('permohonan-form');
                    const formData = new FormData(form);

                    formData.append('action', 'submit_application');
                    
                    formData.append('senarai_anak', JSON.stringify(anakList)); 

                    if (uploadedFiles.length > 0) {
                        uploadedFiles.forEach((item) => {
                            formData.append('dokumen[]', item.file);       
                            formData.append('jenis_dokumen[]', item.type); 
                        });
                    }

                    btnHantar.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sedang Memproses...';
                    btnHantar.disabled = true;

                    fetch('proses-permohonan.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.status === 'success') {
                            alert("Permohonan Berjaya Disimpan! Sila buat pendaftaran akaun di bahagian log masuk.");
                            window.location.href = 'account/log-masuk.php'; 
                        } else {
                            alert("Gagal menyimpan data: " + data.message);
                            console.error(data.debug);
                            btnHantar.innerHTML = '<i class="fas fa-paper-plane me-2"></i> Hantar Permohonan';
                            btnHantar.disabled = false;
                        }
                    })
                    .catch(error => {
                        console.error('Fetch Error:', error);
                        alert("Ralat sistem (Network/Syntax Error). Sila semak Console.");
                        btnHantar.innerHTML = '<i class="fas fa-paper-plane me-2"></i> Hantar Permohonan';
                        btnHantar.disabled = false;
                    });
                });
            }

            updateVisibleFlow();
        });
</script>
</body>
<?php include 'includes/footer-index.php'; ?>
</html>