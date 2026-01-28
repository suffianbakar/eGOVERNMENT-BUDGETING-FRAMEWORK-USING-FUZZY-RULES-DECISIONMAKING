<?php
session_start();
ini_set('display_errors', 0); 
error_reporting(E_ALL);

include 'includes/db_connect.php';

header('Content-Type: application/json');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method.');
    }

    function cleanInput($conn, $data) {
        return mysqli_real_escape_string($conn, trim($data));
    }

    $ic_raw = $_POST['ic_pemohon'] ?? ''; 
    
    if(empty($ic_raw)) {
        throw new Exception('No. MyKad diperlukan.');
    }

    $ic_to_save = cleanInput($conn, $ic_raw); 
    
    $jenis_mohon    = cleanInput($conn, $_POST['jenis_permohonan'] ?? '');
    $nama           = cleanInput($conn, $_POST['nama_pemohon'] ?? '');
    $umur           = cleanInput($conn, $_POST['umur_pemohon'] ?? 0);
    $jantina        = cleanInput($conn, $_POST['jantina_pemohon'] ?? 'L');
    $bank           = cleanInput($conn, $_POST['bank_pemohon'] ?? '');
    $no_akaun       = cleanInput($conn, $_POST['akaun_pemohon'] ?? '');
    $pendapatan     = cleanInput($conn, $_POST['pendapatan_pemohon'] ?? 0);
    $emel           = cleanInput($conn, $_POST['emel_pemohon'] ?? '');
    $pekerjaan      = cleanInput($conn, $_POST['pekerjaan_pemohon'] ?? '');
    $status_kahwin  = cleanInput($conn, $_POST['status_kahwin'] ?? '');
    
    // date
    $tarikh_kahwin            = !empty($_POST['tarikh_kahwin']) ? cleanInput($conn, $_POST['tarikh_kahwin']) : NULL;
    $tarikh_cerai             = !empty($_POST['tarikh_cerai']) ? cleanInput($conn, $_POST['tarikh_cerai']) : NULL;
    $tarikh_kematianPasangan  = !empty($_POST['tarikh_kematian']) ? cleanInput($conn, $_POST['tarikh_kematian']) : NULL;
    
    $alamat1    = cleanInput($conn, $_POST['alamat1'] ?? '');
    $alamat2    = cleanInput($conn, $_POST['alamat2'] ?? '');
    $alamat3    = cleanInput($conn, $_POST['alamat3'] ?? '');
    $poskod     = cleanInput($conn, $_POST['poskod'] ?? '');
    $bandar     = cleanInput($conn, $_POST['bandar'] ?? '');
    $negeri     = cleanInput($conn, $_POST['negeri'] ?? '');
    $tel_bimbit = cleanInput($conn, $_POST['tel_bimbit'] ?? '');
    $tel_rumah  = cleanInput($conn, $_POST['tel_rumah'] ?? '');

    // search and update applicant logic
    $sql_check = "SELECT applicant_ID FROM applicant WHERE applicant_ICNum = '$ic_to_save' LIMIT 1";
    $check_user = mysqli_query($conn, $sql_check);
    
    if (mysqli_num_rows($check_user) > 0) {
        // if exists, get applicant ID
        $row_user = mysqli_fetch_assoc($check_user);
        $appID = $row_user['applicant_ID'];

        // update latest profile
        $sql_update = "UPDATE applicant SET 
            applicant_name          = '$nama',
            applicant_age           = '$umur',
            applicant_gender        = '$jantina',
            applicant_bankName      = '$bank',
            applicant_bankAccNum    = '$no_akaun',
            applicant_grossIncome   = '$pendapatan',
            applicant_emailAddress  = '$emel',
            applicant_address1      = '$alamat1',
            applicant_address2      = '$alamat2',
            applicant_address3      = '$alamat3',
            applicant_postcode      = '$poskod',
            applicant_city          = '$bandar',
            applicant_state         = '$negeri',
            applicant_mobilePhone   = '$tel_bimbit', 
            applicant_housePhone    = '$tel_rumah',
            applicant_job           = '$pekerjaan',
            applicant_maritalStatus = '$status_kahwin',
            applicant_maritalDate     = " . ($tarikh_kahwin ? "'$tarikh_kahwin'" : "NULL") . ",
            applicant_divorceDate      = " . ($tarikh_cerai ? "'$tarikh_cerai'" : "NULL") . ",
            applicant_spouseDeathDate      = " . ($tarikh_kematianPasangan ? "'$tarikh_kematianPasangan'" : "NULL") . ",
            applicant_isActive      = 0
            WHERE applicant_ID      = '$appID'";

        if (!mysqli_query($conn, $sql_update)) {
            throw new Exception('Gagal mengemaskini profil: ' . mysqli_error($conn));
        }

    } else {
        throw new Exception('Ralat: No. MyKad ini tiada dalam sistem. Sila daftar akaun terlebih dahulu.');
    }

    // process of application
    $query_aid = "SELECT financialaid_ID, financialaid_name, financialaid_code FROM financial_aid 
                  WHERE `financialaid_code` = '$jenis_mohon' 
                  OR financialaid_name = '$jenis_mohon' LIMIT 1";

    $res_aid = mysqli_query($conn, $query_aid);
    
    if($res_aid && mysqli_num_rows($res_aid) > 0) {
        $row_aid = mysqli_fetch_assoc($res_aid);
        $aid_ID = $row_aid['financialaid_ID'];
        $aid_Name = $row_aid['financialaid_name'];
        $aid_Code = $row_aid['financialaid_code']; // financial aid code
    } else {
        throw new Exception("Jenis bantuan '$jenis_mohon' tidak dijumpai.");
    }
    
    // check if duplicate application
    $q_check_duplicate = mysqli_query($conn, "SELECT application_status, application_date FROM application 
                                              WHERE applicant_ID = '$appID' AND financialaid_ID = '$aid_ID' LIMIT 1");

    if (mysqli_num_rows($q_check_duplicate) > 0) {
        $existing = mysqli_fetch_assoc($q_check_duplicate);
        $tarikh = date('d-m-Y', strtotime($existing['application_date']));
        throw new Exception("Anda telah memohon '$aid_Name' pada $tarikh. Status terkini: {$existing['application_status']}");
    } else {
        
        // generate application id reference number
        $state_codes = [
            'Johor'=>'JHR', 'Kedah'=>'KDH', 'Kelantan'=>'KTN', 'Melaka'=>'MLK',
            'Negeri Sembilan'=>'NS', 'Pahang'=>'PHG', 'Perak'=>'PRK', 'Perlis'=>'PLS',
            'Pulau Pinang'=>'PNG', 'Sabah'=>'SBH', 'Sarawak'=>'SWK', 'Selangor'=>'SEL',
            'Terengganu'=>'TRG', 'Wilayah Persekutuan Kuala Lumpur'=>'KUL', 
            'Wilayah Persekutuan Labuan'=>'LBN', 'Wilayah Persekutuan Putrajaya'=>'PJY'
        ];
        $state_code = isset($state_codes[$negeri]) ? $state_codes[$negeri] : 'MY';

        $count_query = "SELECT COUNT(*) as total FROM application app
                        JOIN applicant a ON app.applicant_ID = a.applicant_ID
                        WHERE a.applicant_state = '$negeri'";
        $count_res = mysqli_query($conn, $count_query);
        $count_row = mysqli_fetch_assoc($count_res);
        
        $next_seq = $count_row['total'] + 1;
        $seq_str = str_pad($next_seq, 4, '0', STR_PAD_LEFT); // Cth: 0001

        // combine to form application reference number
        $application_ref_no = $aid_Code . '-' . $state_code . '-' . $seq_str;

        // insert new application
        $sql_app = "INSERT INTO application (
                        applicant_ID, financialaid_ID, application_reference, application_status, application_date,
                        fuzzy_resultscore, fuzzy_result, application_amount
                    ) VALUES (
                        '$appID', '$aid_ID', '$application_ref_no', 'Baru', NOW(), 0.00, 'Pending', 0.00
                    )";
        
        if(mysqli_query($conn, $sql_app)) {
            $application_ID = mysqli_insert_id($conn);
            $success_message = "Permohonan '$aid_Name' Berjaya! ID Rujukan: $application_ref_no";
        } else {
            throw new Exception('Gagal simpan permohonan: ' . mysqli_error($conn));
        }
    }

    // update related tables: spouse, heir, dependent
    mysqli_query($conn, "DELETE FROM spouse WHERE applicant_ID = '$appID'");
    if ($status_kahwin === 'Kahwin') {
        $sp_ic      = cleanInput($conn, $_POST['ic_pasangan'] ?? '');
        $sp_nama    = cleanInput($conn, $_POST['nama_pasangan'] ?? '');
        $sp_jantina = cleanInput($conn, $_POST['jantina_pasangan'] ?? '');
        $sp_tel     = cleanInput($conn, $_POST['tel_pasangan'] ?? '');
        $sp_kerja   = cleanInput($conn, $_POST['pekerjaan_pasangan'] ?? '');
        $sp_bank    = cleanInput($conn, $_POST['bank_pasangan'] ?? '');
        $sp_akaun   = cleanInput($conn, $_POST['akaun_pasangan'] ?? '');
        $sp_jenis   = cleanInput($conn, $_POST['jenis_id_pasangan'] ?? 'No. MyKad');

        $sql_spouse = "INSERT INTO spouse (
            applicant_ID, spouse_ICType, spouse_ICNum, spouse_name, spouse_gender, 
            spouse_mobilePhone, spouse_job, spouse_bankName, spouse_bankAccNum
        ) VALUES (
            '$appID', '$sp_jenis', '$sp_ic', '$sp_nama', '$sp_jantina', 
            '$sp_tel', '$sp_kerja', '$sp_bank', '$sp_akaun'
        )";
        mysqli_query($conn, $sql_spouse);
    }

    mysqli_query($conn, "DELETE FROM heir WHERE applicant_ID = '$appID'");
    if (($_POST['status_waris'] ?? '') !== 'Tiada Waris') {
        $hr_ic      = cleanInput($conn, $_POST['ic_waris'] ?? '');
        $hr_nama    = cleanInput($conn, $_POST['nama_waris'] ?? '');
        $hr_tel     = cleanInput($conn, $_POST['tel_waris'] ?? '');
        $hr_hub     = cleanInput($conn, $_POST['hubungan_waris'] ?? '');
        $hr_jenis   = cleanInput($conn, $_POST['jenis_id_waris'] ?? 'No. MyKad');

        $sql_heir = "INSERT INTO heir (
            applicant_ID, heir_status, heir_relationship, heir_ICType, 
            heir_ICNum, heir_name, heir_phoneNum
        ) VALUES (
            '$appID', 'A', '$hr_hub', '$hr_jenis', 
            '$hr_ic', '$hr_nama', '$hr_tel'
        )";
        mysqli_query($conn, $sql_heir);
    }

    mysqli_query($conn, "DELETE FROM dependent WHERE applicant_ID = '$appID'"); 
    
    $json_anak = $_POST['senarai_anak'] ?? '[]';
    if(is_string($json_anak)) $json_anak = stripslashes($json_anak);
    
    $senarai_anak = json_decode($json_anak, true);

    if (is_array($senarai_anak) && !empty($senarai_anak)) {
        foreach ($senarai_anak as $anak) {
            $ch_ic      = cleanInput($conn, $anak['ic'] ?? '');
            $ch_nama    = cleanInput($conn, $anak['nama'] ?? '');
            $ch_umur    = cleanInput($conn, $anak['umur'] ?? 0);
            $ch_status  = cleanInput($conn, $anak['status'] ?? 'Anak Kandung');
            
            if(!empty($ch_nama)) {
                $sql_child = "INSERT INTO dependent (
                    applicant_ID, dependent_ICNum, dependent_name, dependent_age, dependent_status
                ) VALUES (
                    '$appID', '$ch_ic', '$ch_nama', '$ch_umur', '$ch_status'
                )";
                mysqli_query($conn, $sql_child);
            }
        }
    }

    // upload supporting documents logic
    if (isset($application_ID) && isset($_FILES['dokumen']) && isset($_POST['jenis_dokumen'])) {
        $uploadDir = 'uploads/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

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
                    
                    // Rename file unik
                    $targetFile = $uploadDir . $application_ID . '_' . time() . '_' . $i . '_' . $name; 

                    if(move_uploaded_file($files['tmp_name'][$i], $targetFile)){
                        
                        $sql_doc = "INSERT INTO supporting_document (
                            application_ID, supportingDocument_type, supportingDocument_fileName, 
                            supportingDocument_fileType, supportingDocument_filePath, supportingDocument_fileSize
                        ) VALUES (
                            '$application_ID', '$docType', '$name', '$fileType', '$targetFile', '$fileSize'
                        )";
                        
                        if (!mysqli_query($conn, $sql_doc)) {
                            // fallback if error
                             $sql_doc = "INSERT INTO supporting_document (
                                application_ID, `supportingDocument_type`, `supportingDocument_fileName`, 
                                `supportingDocument_fileType`, `supportingDocument_filePath`, `supportingDocument_fileSize`
                            ) VALUES (
                                '$application_ID', '$docType', '$name', '$fileType', '$targetFile', '$fileSize'
                            )";
                            mysqli_query($conn, $sql_doc);
                        }
                    }
                }
            }
        }
    }

    echo json_encode(['status' => 'success', 'message' => $success_message]);

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>