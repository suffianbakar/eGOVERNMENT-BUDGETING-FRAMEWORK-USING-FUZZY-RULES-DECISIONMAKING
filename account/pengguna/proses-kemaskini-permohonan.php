<?php
session_start();
// close error display - not affect on JSON response
ini_set('display_errors', 0); 
error_reporting(E_ALL);

header('Content-Type: application/json');

include '../../includes/db_connect.php'; 

try {
    // ensure login status
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method.');
    }

    if (!isset($_SESSION['is_logged_in'])) {
        throw new Exception('Sesi tamat. Sila log masuk semula.');
    }

    $app_id = $_POST['application_id'] ?? '';
    
    // validation application id
    if (empty($app_id)) {
        throw new Exception('Ralat: ID Permohonan tidak dijumpai. Sila refresh page.');
    }

    // sanitization function
    function cleanInput($conn, $data) {
        if (is_array($data)) return $data;
        return mysqli_real_escape_string($conn, trim($data));
    }

    // handle date input
    function cleanDate($conn, $date) {
        $d = cleanInput($conn, $date);
        return (empty($d) || $d == '0000-00-00') ? NULL : $d;
    }

    // get applicant_ID from application
    $stmt_check = $conn->prepare("SELECT applicant_ID FROM application WHERE application_ID = ? LIMIT 1");
    $stmt_check->bind_param("i", $app_id);
    $stmt_check->execute();
    $res_check = $stmt_check->get_result();
    
    if ($res_check->num_rows === 0) {
        throw new Exception('Permohonan tidak wujud dalam pangkalan data.');
    }
    
    $row_app = $res_check->fetch_assoc();
    $applicant_ID = $row_app['applicant_ID'];

    // update applicant details
    $nama           = cleanInput($conn, $_POST['nama_pemohon'] ?? '');
    $umur           = cleanInput($conn, $_POST['umur_pemohon'] ?? 0);
    $jantina        = cleanInput($conn, $_POST['jantina_pemohon'] ?? 'L');
    $ic_raw         = cleanInput($conn, $_POST['ic_pemohon'] ?? '');
    $bank           = cleanInput($conn, $_POST['bank_pemohon'] ?? '');
    $no_akaun       = cleanInput($conn, $_POST['akaun_pemohon'] ?? '');
    $pendapatan     = cleanInput($conn, $_POST['pendapatan_pemohon'] ?? 0);
    $emel           = cleanInput($conn, $_POST['emel_pemohon'] ?? '');
    $pekerjaan      = cleanInput($conn, $_POST['pekerjaan_pemohon'] ?? '');
    $status_kahwin  = cleanInput($conn, $_POST['status_kahwin'] ?? '');
    $tel_bimbit     = cleanInput($conn, $_POST['tel_bimbit'] ?? '');
    $tel_rumah      = cleanInput($conn, $_POST['tel_rumah'] ?? '');
    
    // dates
    $tarikh_kahwin  = cleanDate($conn, $_POST['tarikh_kahwin'] ?? '');
    $tarikh_cerai   = cleanDate($conn, $_POST['tarikh_cerai'] ?? '');
    $tarikh_kematian= cleanDate($conn, $_POST['tarikh_kematian'] ?? '');
    
    // address
    $alamat1        = cleanInput($conn, $_POST['alamat1'] ?? '');
    $alamat2        = cleanInput($conn, $_POST['alamat2'] ?? '');
    $alamat3        = cleanInput($conn, $_POST['alamat3'] ?? '');
    $poskod         = cleanInput($conn, $_POST['poskod'] ?? '');
    $bandar         = cleanInput($conn, $_POST['bandar'] ?? '');
    $negeri         = cleanInput($conn, $_POST['negeri'] ?? '');

    // update applicant details
    $tk_val = $tarikh_kahwin ? "'$tarikh_kahwin'" : "NULL";
    $tc_val = $tarikh_cerai ? "'$tarikh_cerai'" : "NULL";
    $tm_val = $tarikh_kematian ? "'$tarikh_kematian'" : "NULL";

    $sql_applicant = "UPDATE applicant SET 
        applicant_name          = '$nama',
        applicant_age           = '$umur',
        applicant_gender        = '$jantina',
        applicant_bankName      = '$bank',
        applicant_bankAccNum    = '$no_akaun',
        applicant_grossIncome   = '$pendapatan',
        applicant_emailAddress  = '$emel',
        applicant_job           = '$pekerjaan',
        applicant_maritalStatus = '$status_kahwin',
        applicant_maritalDate   = $tk_val,
        applicant_divorceDate   = $tc_val,
        applicant_spouseDeathDate = $tm_val,
        applicant_address1      = '$alamat1',
        applicant_address2      = '$alamat2',
        applicant_address3      = '$alamat3',
        applicant_postcode      = '$poskod',
        applicant_city          = '$bandar',
        applicant_state         = '$negeri',
        applicant_mobilePhone   = '$tel_bimbit',
        applicant_housePhone    = '$tel_rumah'
        WHERE applicant_ID      = '$applicant_ID'";

    if (!mysqli_query($conn, $sql_applicant)) {
        throw new Exception('Gagal kemaskini pemohon: ' . mysqli_error($conn));
    }

    // update application details
    $jenis_mohon = cleanInput($conn, $_POST['jenis_permohonan'] ?? '');
    
    // logic to find financialAid_ID from financial_aid table
    $aid_ID_clause = "";
    if (!empty($jenis_mohon)) {
        $q_aid = mysqli_query($conn, "SELECT financialAid_ID FROM financial_aid WHERE financialAid_code = '$jenis_mohon' LIMIT 1");
        if ($row_aid = mysqli_fetch_assoc($q_aid)) {
            $new_aid_id = $row_aid['financialAid_ID'];
            $aid_ID_clause = ", financialAid_ID = '$new_aid_id'";
        }
    }

    $sql_app = "UPDATE application SET 
                application_date = NOW(), 
                application_status = 'Baru' 
                $aid_ID_clause
                WHERE application_ID = '$app_id'";
    
    if (!mysqli_query($conn, $sql_app)) {
        throw new Exception('Gagal kemaskini status permohonan.');
    }

    // update spouse details
    mysqli_query($conn, "DELETE FROM spouse WHERE applicant_ID = '$applicant_ID'");
    
    if ($status_kahwin === 'Kahwin') {
        $sp_ic      = cleanInput($conn, $_POST['ic_pasangan'] ?? '');
        $sp_nama    = cleanInput($conn, $_POST['nama_pasangan'] ?? '');
        $sp_jantina = cleanInput($conn, $_POST['jantina_pasangan'] ?? '');
        $sp_tel     = cleanInput($conn, $_POST['tel_pasangan'] ?? '');
        $sp_kerja   = cleanInput($conn, $_POST['pekerjaan_pasangan'] ?? '');
        $sp_bank    = cleanInput($conn, $_POST['bank_pasangan'] ?? '');
        $sp_akaun   = cleanInput($conn, $_POST['akaun_pasangan'] ?? '');
        $sp_jenis   = cleanInput($conn, $_POST['jenis_id_pasangan'] ?? 'No. MyKad');

        if(!empty($sp_ic)) {
            $sql_spouse = "INSERT INTO spouse (
                applicant_ID, spouse_ICType, spouse_ICNum, spouse_name, spouse_gender, 
                spouse_mobilePhone, spouse_job, spouse_bankName, spouse_bankAccNum
            ) VALUES (
                '$applicant_ID', '$sp_jenis', '$sp_ic', '$sp_nama', '$sp_jantina', 
                '$sp_tel', '$sp_kerja', '$sp_bank', '$sp_akaun'
            )";
            mysqli_query($conn, $sql_spouse);
        }
    }

    // update heir details
    mysqli_query($conn, "DELETE FROM heir WHERE applicant_ID = '$applicant_ID'");
    
    $status_waris = cleanInput($conn, $_POST['status_waris'] ?? '');
    
    if ($status_waris !== 'Tiada Waris') {
        $hr_ic      = cleanInput($conn, $_POST['ic_waris'] ?? '');
        $hr_nama    = cleanInput($conn, $_POST['nama_waris'] ?? '');
        $hr_tel     = cleanInput($conn, $_POST['tel_waris'] ?? '');
        $hr_hub     = cleanInput($conn, $_POST['hubungan_waris'] ?? '');
        $hr_jenis   = cleanInput($conn, $_POST['jenis_id_waris'] ?? 'No. MyKad');

        if(!empty($hr_ic)) {
            $sql_heir = "INSERT INTO heir (
                applicant_ID, heir_status, heir_relationship, heir_ICType, 
                heir_ICNum, heir_name, heir_phoneNum
            ) VALUES (
                '$applicant_ID', 'A', '$hr_hub', '$hr_jenis', 
                '$hr_ic', '$hr_nama', '$hr_tel'
            )";
            mysqli_query($conn, $sql_heir);
        }
    }

    // update dependent (children) details
    mysqli_query($conn, "DELETE FROM dependent WHERE applicant_ID = '$applicant_ID'");
    
    // dependent data using JSON
    $json_anak = $_POST['senarai_anak'] ?? '[]';
    
    // remove slashes 
    if(is_string($json_anak)) $json_anak = stripslashes($json_anak); 
    
    $senarai_anak = json_decode($json_anak, true);

    if (is_array($senarai_anak) && !empty($senarai_anak)) {
        foreach ($senarai_anak as $anak) {
            // mapping field dependent data
            $ch_ic      = cleanInput($conn, $anak['dependent_ICNum'] ?? '');
            $ch_nama    = cleanInput($conn, $anak['dependent_name'] ?? '');
            $ch_umur    = cleanInput($conn, $anak['dependent_age'] ?? 0);
            $ch_status  = cleanInput($conn, $anak['dependent_status'] ?? 'Anak Kandung');
            
            if(!empty($ch_nama)) {
                $sql_child = "INSERT INTO dependent (
                    applicant_ID, dependent_ICNum, dependent_name, dependent_age, dependent_status
                ) VALUES (
                    '$applicant_ID', '$ch_ic', '$ch_nama', '$ch_umur', '$ch_status'
                )";
                mysqli_query($conn, $sql_child);
            }
        }
    }

    // document management
    // delete documents
    if (isset($_POST['deleted_document_ids'])) {
        $raw_ids = $_POST['deleted_document_ids'];
        if(is_string($raw_ids)) $raw_ids = stripslashes($raw_ids);
        $idsToDelete = json_decode($raw_ids, true);

        if (is_array($idsToDelete) && !empty($idsToDelete)) {
            foreach ($idsToDelete as $docId) {
                $docId = cleanInput($conn, $docId);
                
                // get file path from db
                $q_file = mysqli_query($conn, "SELECT supportingDocument_filePath FROM supporting_document WHERE supportingDocument_ID = '$docId' AND application_ID = '$app_id'");
                if ($row_file = mysqli_fetch_assoc($q_file)) {
                    $path = $row_file['supportingDocument_filePath'];
                    
                    // remove file if exist
                    if (file_exists($path)) { unlink($path); } 
                    
                    // remove record from db
                    mysqli_query($conn, "DELETE FROM supporting_document WHERE supportingDocument_ID = '$docId'");
                }
            }
        }
    }

    // update new document
    if (isset($_FILES['dokumen']) && isset($_POST['jenis_dokumen'])) {
        $uploadDir = '../../uploads/'; 
        
        // create folder if not exist
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $files = $_FILES['dokumen'];
        $types = $_POST['jenis_dokumen']; 
        
        if(is_array($files['name'])){
            $count = count($files['name']);
            for ($i = 0; $i < $count; $i++) {
                if ($files['error'][$i] === UPLOAD_ERR_OK) {
                    $name     = cleanInput($conn, basename($files['name'][$i]));
                    $fileType = cleanInput($conn, $files['type'][$i]);
                    $fileSize = $files['size'][$i];
                    $docType  = cleanInput($conn, $types[$i] ?? 'Lain-lain');
                    
                    $targetFile = $uploadDir . $app_id . '_' . time() . '_' . $i . '_' . $name; 

                    // save to db and move file
                    if(move_uploaded_file($files['tmp_name'][$i], $targetFile)){
                        $sql_doc = "INSERT INTO supporting_document (
                            application_ID, supportingDocument_type, supportingDocument_fileName, 
                            supportingDocument_fileType, supportingDocument_filePath, supportingDocument_fileSize
                        ) VALUES (
                            '$app_id', '$docType', '$name', '$fileType', '$targetFile', '$fileSize'
                        )";
                        mysqli_query($conn, $sql_doc);
                    }
                }
            }
        }
    }

    // success response
    echo json_encode([
        'status' => 'success', 
        'message' => 'Permohonan berjaya dikemaskini!',
        'application_id' => $app_id
    ]);

} catch (Exception $e) {
    // error response
    echo json_encode([
        'status' => 'error', 
        'message' => $e->getMessage()
    ]);
}
?>