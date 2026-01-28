<?php
session_start();

// check if user is logged in as pengguna
if (!isset($_SESSION['is_logged_in']) || $_SESSION['user_role'] !== 'pengguna') {
    header("Location: ../../account/log-masuk.php");
    exit;
}

include '../../includes/db_connect.php';

// get application ID from URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("Ralat: ID Permohonan tidak sah.");
}

$app_id = mysqli_real_escape_string($conn, $_GET['id']);
$user_id = $_SESSION['user_ID'];

// fetch application details
$query = "SELECT 
            a.*, 
            app.*, 
            fa.financialaid_name, fa.financialaid_code
          FROM application a
          JOIN applicant app ON a.applicant_ID = app.applicant_ID
          JOIN financial_aid fa ON a.financialaid_ID = fa.financialaid_ID
          WHERE a.application_ID = ? AND a.applicant_ID = ?";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "ii", $app_id, $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);

if (!$data) {
    die("Ralat: Permohonan tidak dijumpai atau anda tiada akses.");
}

// fetch additional related data
$spouse = null; 
$query_spouse = "SELECT * FROM spouse WHERE applicant_ID = ?";
$stmt_spouse = mysqli_prepare($conn, $query_spouse);

if ($stmt_spouse) {
    mysqli_stmt_bind_param($stmt_spouse, "i", $user_id);
    mysqli_stmt_execute($stmt_spouse);
    $result_spouse = mysqli_stmt_get_result($stmt_spouse);
    $spouse = mysqli_fetch_assoc($result_spouse); 
    mysqli_stmt_close($stmt_spouse);
}

$dependents = []; 
$query_dependent = "SELECT * FROM dependent WHERE applicant_ID = ?";
$stmt_dep = mysqli_prepare($conn, $query_dependent);

if ($stmt_dep) {
    mysqli_stmt_bind_param($stmt_dep, "i", $user_id);
    mysqli_stmt_execute($stmt_dep);
    $result_dep = mysqli_stmt_get_result($stmt_dep);

    while($row = mysqli_fetch_assoc($result_dep)) {
        $dependents[] = $row;
    }
    mysqli_stmt_close($stmt_dep);
}

$heir = null;
$query_heir = "SELECT * FROM heir WHERE applicant_ID = ?";
$stmt_heir = mysqli_prepare($conn, $query_heir);
if ($stmt_heir) {
    mysqli_stmt_bind_param($stmt_heir, "i", $user_id);
    mysqli_stmt_execute($stmt_heir);
    $result_heir = mysqli_stmt_get_result($stmt_heir);
    $heir = mysqli_fetch_assoc($result_heir);
    mysqli_stmt_close($stmt_heir);
}

$docs = [];
$doc_query = "SELECT * FROM supporting_document WHERE application_ID = ?";
$stmt_doc = mysqli_prepare($conn, $doc_query);
mysqli_stmt_bind_param($stmt_doc, "i", $app_id);
mysqli_stmt_execute($stmt_doc);
$res_docs = mysqli_stmt_get_result($stmt_doc);

while ($d = mysqli_fetch_assoc($res_docs)) {
    $docs[] = $d;
}

// format date and status
$tarikh_mohon = date("d/m/Y h:i A", strtotime($data['application_date']));
$status = ucfirst($data['application_status']);
$status_color = ($status == 'Lulus') ? 'green' : (($status == 'Ditolak') ? 'red' : 'orange');

?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <title>Cetak Permohonan #<?php echo $data['application_reference']; ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../../assets/css/cetakan.css">
</head>
<body>

    <div class="no-print" style="text-align: right; margin-bottom: 20px;">
        <button onclick="window.print()" style="padding: 10px 20px; cursor: pointer;">Cetak Halaman</button>
        <button onclick="window.close()" style="padding: 10px 20px; cursor: pointer;">Tutup</button>
    </div>

    <div class="container">
        
        <div class="header">
            <img src="../../assets/image/logo/logo_persekutuan.gif" alt="Jata Negara">
            <h2>KEMENTERIAN KEWANGAN MALAYSIA</h2>
            <p>Surat Pengesahan Status Permohonan Bantuan - Sistem myBANTUAN</p>
        </div>

        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px;">
    
            <div id = "applicationDetails">
                <p><strong>Permohonan:</strong> <?php echo $data['financialaid_code']; ?> - <?php echo $data['financialaid_name']?></p>
                <p><strong>No. Rujukan:</strong> <?php echo $data['application_reference']; ?></p>
                <p><strong>Tarikh Mohon:</strong> <?php echo $tarikh_mohon; ?></p>
            </div>

            <div id = "applicationStatus">
                <p><strong>Status Permohonan:</strong></p>
                <strong style="font-size: 25px;
                color: <?php echo $status_color; ?>; "><?php echo strtoupper($status); ?></strong>
            </div>

        </div>

        <div class="section-title">A. MAKLUMAT PEMOHON</div>
        <table>
            <tr>
                <td class="label">Nama Penuh</td>
                <td><?php echo strtoupper($data['applicant_name']); ?></td>
            </tr>
            <tr>
                <td class="label">No. Kad Pengenalan</td>
                <td><?php echo $data['applicant_ICNum']; ?></td>
            </tr>
            <tr>
                <td class="label">No. Telefon</td>
                <td><?php echo $data['applicant_mobilePhone']; ?></td>
            </tr>
            <tr>
                <td class="label">Alamat Emel</td>
                <td><?php echo $data['applicant_emailAddress']; ?></td>
            </tr>
            <tr>
                <td class="label">Pekerjaan</td>
                <td><?php echo strtoupper($data['applicant_job']); ?></td>
            </tr>
            <tr>
                <td class="label">Pendapatan Isi Rumah</td>
                <td>RM <?php echo number_format($data['applicant_grossIncome'], 2); ?></td>
            </tr>
            <tr>
                <td class="label">Alamat</td>
                <td>
                    <?php 
                        echo strtoupper($data['applicant_address1']) . "<br>";
                        if(!empty($data['applicant_address2'])) echo strtoupper($data['applicant_address2']) . "<br>";
                        echo $data['applicant_postcode'] . " " . strtoupper($data['applicant_city']) . ", " . strtoupper($data['applicant_state']);
                    ?>
                </td>
            </tr>
            
        </table>

        <div class="section-title">B. BUTIRAN BANTUAN</div>
        <table>
            <tr>
                <td class="label">Jenis Bantuan</td>
                <td><?php echo strtoupper($data['financialaid_name']); ?></td>
            </tr>
            <tr>
                <td class="label">Kod Bantuan</td>
                <td><?php echo $data['financialaid_code']; ?></td>
            </tr>
            <?php if($status == 'Lulus'): ?>
            <tr>
                <td class="label">Jumlah Diluluskan</td>
                <td><strong>RM <?php echo number_format($data['application_amount'], 2); ?></strong></td>
            </tr>
            <?php endif; ?>
            <tr>
                <td class="label">Nama Bank Pemohon</td>
                <td><?php echo strtoupper($data['applicant_bankName']); ?></td>
            </tr>
            <tr>
                <td class="label">Nombor Akaun Bank Pemohon</td>
                <td><?php echo $data['applicant_bankAccNum']; ?></td>
            </tr>
        </table>

        <div class="section-title">C. MAKLUMAT PASANGAN</div>
        <?php if ($spouse): ?>
            <table>
                <tr>
                    <td class="label">Nama Penuh</td>
                    <td><?php echo strtoupper(htmlspecialchars($spouse['spouse_name'])); ?></td>
                </tr>
                <tr>
                    <td class="label">No. Pengenalan</td>
                    <td><?php echo htmlspecialchars($spouse['spouse_ICNum']); ?> (<?php echo htmlspecialchars($spouse['spouse_ICType']); ?>)</td>
                </tr>
                <tr>
                    <td class="label">Pekerjaan</td>
                    <td><?php echo strtoupper(htmlspecialchars($spouse['spouse_job'] ?? '-')); ?></td>
                </tr>
                <tr>
                    <td class="label">No. Telefon</td>
                    <td><?php echo htmlspecialchars($spouse['spouse_mobilePhone'] ?? '-'); ?></td>
                </tr>
            </table>
        <?php else: ?>
            <p style="font-style: italic; color: #888; margin-bottom: 20px;">Tiada maklumat pasangan direkodkan.</p>
        <?php endif; ?>
        
        <div class="section-title">D. MAKLUMAT TANGGUNGAN</div>
        <?php if (count($dependents) > 0): ?>
            <table style="font-size: 11pt;">
                <thead>
                    <tr style="background-color: #f0f0f0;">
                        <th style="width: 5%;">Bil</th>
                        <th style="width: 40%;">Nama Tanggungan</th>
                        <th style="width: 25%;">No. Pengenalan</th>
                        <th style="width: 15%;">Umur</th>
                        <th style="width: 15%;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = 1; foreach ($dependents as $dep): ?>
                    <tr>
                        <td style="text-align: center;"><?php echo $i++; ?></td>
                        <td><?php echo strtoupper(htmlspecialchars($dep['dependent_name'])); ?></td>
                        <td><?php echo htmlspecialchars($dep['dependent_ICNum']); ?></td>
                        <td style="text-align: center;"><?php echo htmlspecialchars($dep['dependent_age'] ?? '-'); ?></td>
                        <td><?php echo strtoupper(htmlspecialchars($dep['dependent_status'] ?? '-')); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p style="font-style: italic; color: #888; margin-bottom: 20px;">Tiada tanggungan direkodkan.</p>
        <?php endif; ?>

        <div class="section-title">E. MAKLUMAT WARIS</div>
        <?php if ($heir): ?>
            <table>
                <tr>
                    <td class="label">Nama Waris</td>
                    <td><?php echo strtoupper(htmlspecialchars($heir['heir_name'] ?? '-')); ?></td>
                </tr>
                <tr>
                    <td class="label">Hubungan</td>
                    <td><?php echo strtoupper(htmlspecialchars($heir['heir_relationship'] ?? '-')); ?></td>
                </tr>
                <tr>
                    <td class="label">No. Kad Pengenalan</td>
                    <td><?php echo htmlspecialchars($heir['heir_ICNum'] ?? '-'); ?> (<?php echo htmlspecialchars($heir['heir_ICType'] ?? '-'); ?>)</td>
                </tr>
                <tr>
                    <td class="label">No. Telefon</td>
                    <td><?php echo htmlspecialchars($heir['heir_phoneNum'] ?? '-'); ?></td>
                </tr>
            </table>
        <?php else: ?>
            <p style="font-style: italic; color: #888; margin-bottom: 20px;">Tiada maklumat waris direkodkan.</p>
        <?php endif; ?>

        <div class="section-title">F. DOKUMEN SOKONGAN</div>
        <?php if (count($docs) > 0): ?>
            <p style="font-size: 10pt; color: #666; margin-bottom: 10px;">Senarai dokumen yang telah dimuat naik bersama permohonan ini:</p>
            <ul class="doc-list">
                <?php foreach ($docs as $doc): ?>
                    <li>
                        <span>
                            <i class="bi bi-file-earmark-text doc-icon"></i>
                            <?php echo htmlspecialchars($doc['supportingDocument_type']); ?>
                        </span>
                        <span style="font-size: 9pt; color: #888;">
                            [<?php echo strtoupper(pathinfo($doc['supportingDocument_filePath'], PATHINFO_EXTENSION)); ?>]
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p style="font-style: italic; color: #888;">Tiada dokumen sokongan dimuat naik.</p>
        <?php endif; ?>

        <div id="footer">
            <p>Dokumen ini dijana secara automatik oleh sistem myBANTUAN.<br>Cetakan pada: <?php echo date("d/m/Y h:i A"); ?></p>
        </div>

    </div>

    <script>
        // window.print();
    </script>
</body>
</html>