<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// check if user is logged in
if (!isset($_SESSION['staff_ID'])) {
    header("Location: ../../account/log-masuk.php?role=admin");
    exit();
}

include '../../includes/db_connect.php';

// ensure only logged in staff can access
if (!isset($_SESSION['staff_ID'])) {
    header("Location: ../../login.php");
    exit();
}

$current_staff_id = $_SESSION['staff_ID'];

if (isset($_POST['save_changes'])) {
    
    //sanitize input
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    // Jika phone kosong, set NULL supaya database tak error
    $phone = !empty($_POST['phone']) ? htmlspecialchars($_POST['phone']) : NULL;
    $is_2fa = isset($_POST['2fa_status']) ? 1 : 0;

    // start transaction
    $conn->begin_transaction();

    try {
        // update staff info
        $stmt = $conn->prepare("UPDATE staff SET staff_email = ?, staff_phoneNum = ?, is_2fa_enabled = ? WHERE staff_ID = ?");
        
        if (!$stmt) {
            throw new Exception("SQL Error (Update Info): " . $conn->error);
        }

        $stmt->bind_param("ssii", $email, $phone, $is_2fa, $current_staff_id);
        
        if (!$stmt->execute()) {
            throw new Exception("Gagal execute update: " . $stmt->error);
        }
        $stmt->close();


        // update password if provided
        if (!empty($_POST['current_password']) && !empty($_POST['new_password'])) {
            $current_pass = $_POST['current_password'];
            $new_pass = $_POST['new_password'];
            $confirm_pass = $_POST['confirm_password'];

            // get current password from database
            $stmt_pass = $conn->prepare("SELECT staff_password FROM staff WHERE staff_ID = ?");
            $stmt_pass->bind_param("i", $current_staff_id);
            $stmt_pass->execute();
            $result_pass = $stmt_pass->get_result();
            $user_data = $result_pass->fetch_assoc();

            // check current password
            if ($user_data && $current_pass == $user_data['staff_password']) {
                
                if ($new_pass === $confirm_pass) {
                    $update_pass = $conn->prepare("UPDATE staff SET staff_password = ? WHERE staff_ID = ?");
                    $update_pass->bind_param("si", $new_pass, $current_staff_id);
                    if(!$update_pass->execute()){
                        throw new Exception("Gagal tukar password: " . $conn->error);
                    }
                } else {
                    throw new Exception("Kata laluan baru tidak sepadan.");
                }

            } else {
                throw new Exception("Kata laluan semasa salah.");
            }
        }


        // update profile picture if provided
        if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
            $fileName = $_FILES['profile_pic']['name'];
            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $allowedfileExtensions = array('jpg', 'gif', 'png', 'jpeg');

            if (in_array($fileExtension, $allowedfileExtensions)) {
                $newFileName = 'profile_' . $current_staff_id . '_' . time() . '.' . $fileExtension;
                $uploadFileDir = '../../assets/image/users/';
                
                // create directory if not exists
                if (!file_exists($uploadFileDir)) { mkdir($uploadFileDir, 0777, true); }

                if(move_uploaded_file($_FILES['profile_pic']['tmp_name'], $uploadFileDir . $newFileName)) {
                    $update_pic = $conn->prepare("UPDATE staff SET `staff_profilePicture` = ? WHERE staff_ID = ?");
                    
                    if(!$update_pic) { throw new Exception("SQL Error (Gambar): " . $conn->error); }
                    
                    $update_pic->bind_param("si", $newFileName, $current_staff_id);
                    $update_pic->execute();
                }
            }
        }


        // upload signature if provided
        if (isset($_FILES['signature_file']) && $_FILES['signature_file']['error'] === UPLOAD_ERR_OK) {
            $fileName = $_FILES['signature_file']['name'];
            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

            if ($fileExtension === 'png') {
                $newSignName = 'sign_' . $current_staff_id . '_' . time() . '.png';
                $uploadFileDir = '../../assets/image/signatures/';
                
                if (!file_exists($uploadFileDir)) { mkdir($uploadFileDir, 0777, true); }

                if(move_uploaded_file($_FILES['signature_file']['tmp_name'], $uploadFileDir . $newSignName)) {
                    $update_sign = $conn->prepare("UPDATE staff SET staff_signature = ? WHERE staff_ID = ?");
                    
                    if(!$update_sign) { throw new Exception("SQL Error (Sign): " . $conn->error); }

                    $update_sign->bind_param("si", $newSignName, $current_staff_id);
                    $update_sign->execute();
                }
            } else {
                throw new Exception("Hanya fail format PNG dibenarkan untuk tandatangan.");
            }
        }

        // commit transaction
        $conn->commit();
        echo "<script>alert('Profil berjaya dikemaskini!'); window.location.href='profil.php';</script>";

    } catch (Exception $e) {
        $conn->rollback();
        // show error message
        echo "<script>alert('RALAT: " . addslashes($e->getMessage()) . "'); window.history.back();</script>";
    }

} else {
    header("Location: tetapan-profil.php");
    exit();
}
?>