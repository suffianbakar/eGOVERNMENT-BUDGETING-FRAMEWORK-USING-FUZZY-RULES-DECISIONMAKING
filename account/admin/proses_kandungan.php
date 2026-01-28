<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// check if admin is logged in
if (!isset($_SESSION['staff_ID'])) {
    header("Location: ../../account/log-masuk.php?role=admin");
    exit();
}

include '../../includes/db_connect.php'; 

$staff_ID = $_SESSION['staff_ID'];
$redirect_url = 'pengurusan-kandungan-portal.php';

// alert and redirect helper function
function alertAndRedirect($message, $url) {
    $clean_msg = addslashes($message);

    $clean_msg = str_replace(array("\r", "\n"), '', $clean_msg);
    
    echo "<!DOCTYPE html>
    <html>
    <head>
        <script>
            alert('$clean_msg');
            window.location.href = '$url';
        </script>
    </head>
    <body></body>
    </html>";
    exit(); // stop further execution
}

// determine target folder based on category
function get_target_folder($category) {
    switch ($category) {
        case 'faq':     return 'faq/';
        case 'sara':    return 'sara/';
        case 'skk':     return 'skk/';
        case 'info':    return 'infografik/';
        case 'warning': return 'notis/';
        case 'news':    return 'berita/';
        default:        return 'umum/';
    }
}

// delete content action
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $content_id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
    if ($content_id) {
        // 1. find old content path
        $q_stmt = mysqli_prepare($conn, "SELECT content_path FROM content WHERE content_ID = ?");
        mysqli_stmt_bind_param($q_stmt, "i", $content_id);
        mysqli_stmt_execute($q_stmt);
        $result = mysqli_stmt_get_result($q_stmt);
        $row = mysqli_fetch_assoc($result);
        mysqli_stmt_close($q_stmt);

        // 2. delete from db
        $query = "DELETE FROM content WHERE content_ID = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "i", $content_id);
        
        if (mysqli_stmt_execute($stmt)) {
            // 3. delete physical file if exists and is a file path
            if ($row && !empty($row['content_path'])) {
                if (!filter_var($row['content_path'], FILTER_VALIDATE_URL) && !preg_match("/^(http|https):\/\//i", $row['content_path'])) {
                    $full_path = "../../" . $row['content_path'];
                    if (file_exists($full_path)) unlink($full_path);
                }
            }
            alertAndRedirect("Rekod berjaya dipadam.", $redirect_url);
        } else {
            alertAndRedirect("Gagal memadam rekod. Ralat: " . mysqli_error($conn), $redirect_url);
        }
        mysqli_stmt_close($stmt);
    } else {
        alertAndRedirect("ID tidak sah.", $redirect_url);
    }
}

// create or update content action
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $action = $_POST['action'] ?? '';

    // update content action
    if ($action === 'update_content') {
        $id = $_POST['content_id'];
        $title = $_POST['title'];
        $details = $_POST['content_details'];
        $category = $_POST['category']; 

        $old_path = $_POST['existing_path'] ?? '';
        $new_path = $old_path; // default to old path

        // if user deletes existing file
        if (isset($_POST['delete_file']) && $_POST['delete_file'] == '1') {
            if (!empty($old_path) && !filter_var($old_path, FILTER_VALIDATE_URL) && !preg_match("/^(http|https):\/\//i", $old_path)) {
                $full_old = "../../" . $old_path;
                if (file_exists($full_old)) unlink($full_old);
            }
            $new_path = "";
        }

        // if user edits to a URL
        if (isset($_POST['edited_url']) && !empty($_POST['edited_url'])) {
            if (!empty($old_path) && !filter_var($old_path, FILTER_VALIDATE_URL) && !preg_match("/^(http|https):\/\//i", $old_path)) {
                $full_old = "../../" . $old_path;
                if (file_exists($full_old)) unlink($full_old);
            }
            $new_path = $_POST['edited_url'];
        }

        // if user uploads a new file
        if (isset($_FILES['new_file']) && $_FILES['new_file']['error'] == 0) {
            // delete old file first (only if it was a file)
            if (!empty($old_path) && !filter_var($old_path, FILTER_VALIDATE_URL) && !preg_match("/^(http|https):\/\//i", $old_path)) {
                $full_old = "../../" . $old_path;
                if (file_exists($full_old)) unlink($full_old);
            }
            
            $folder_name = get_target_folder($category);
            $target_dir = "../../assets/uploads/" . $folder_name;
            if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);

            // clean and unique file name
            $raw_name = basename($_FILES['new_file']['name']);
            $fname = time() . "_" . preg_replace("/[^a-zA-Z0-9._-]/", "", $raw_name);
            
            if (move_uploaded_file($_FILES['new_file']['tmp_name'], $target_dir . $fname)) {
                $new_path = "assets/uploads/" . $folder_name . $fname;
            } else {
                 alertAndRedirect("Gagal memuat naik fail baru.", $redirect_url);
            }
        }

        $sql = "UPDATE content SET content_name=?, content_details=?, content_path=? WHERE content_ID=?";
        $stmt = mysqli_prepare($conn, $sql);
        // bind parameters
        mysqli_stmt_bind_param($stmt, "sssi", $title, $details, $new_path, $id); 
        
        if (mysqli_stmt_execute($stmt)) {
            alertAndRedirect("Kandungan berjaya dikemaskini.", $redirect_url);
        } else {
            alertAndRedirect("Ralat DB: " . mysqli_error($conn) . " (Query: " . $sql . ")", $redirect_url);
        }
        mysqli_stmt_close($stmt);
        exit(); 
    }

    // update navbar link action
    elseif ($action === 'update_link') {
        $link_id = $_POST['link_id'];
        $name = $_POST['link_name'];
        $link_url = $_POST['link_url']; 
        $old_path = $_POST['link_old_path'] ?? ''; 
        $new_path = $link_url;

        // 1. handle file upload for navbar link
        if (isset($_FILES['link_pdf_file']) && $_FILES['link_pdf_file']['error'] == 0) {
            // delete old file first (only if it was a file)
            if (!empty($old_path) && !preg_match("/^(http|https):\/\//i", $old_path)) {
                $full_old = "../../" . $old_path;
                if (file_exists($full_old)) unlink($full_old);
            }

            $target = "../../assets/uploads/pautan/";
            if (!file_exists($target)) mkdir($target, 0777, true);
            $fname = time() . "_" . basename($_FILES['link_pdf_file']['name']);
            
            if (move_uploaded_file($_FILES['link_pdf_file']['tmp_name'], $target . $fname)) {
                $new_path = "assets/uploads/pautan/" . $fname;
            } else {
                alertAndRedirect("Gagal memuat naik fail baru untuk pautan.", $redirect_url);
            }
        } elseif (!empty($old_path) && empty($link_url)) {
            // if no new URL and no file upload, keep old file path
            $new_path = $old_path;
        }

        $stmt = $conn->prepare("UPDATE content SET content_name=?, content_path=? WHERE content_ID=?");
        $stmt->bind_param("ssi", $name, $new_path, $link_id);
        
        if ($stmt->execute()) alertAndRedirect("Pautan Navbar berjaya dikemaskini.", $redirect_url);
        else alertAndRedirect("Gagal kemaskini pautan. Ralat: " . $stmt->error, $redirect_url);
        
        mysqli_stmt_close($stmt);
        exit(); 

    }

    // create content action
    elseif ($action === 'create') {
        if (isset($_POST['menu_group'])) {
            $cat = 'link_' . $_POST['menu_group']; 
            $name = $_POST['link_name'];
            $path = $_POST['link_url'];
            
            // upload pdf file if provided
            if (isset($_FILES['link_pdf_file']) && $_FILES['link_pdf_file']['error'] == 0) {
                $target = "../../assets/uploads/pautan/";
                if (!file_exists($target)) mkdir($target, 0777, true);
                $fname = time() . "_" . basename($_FILES['link_pdf_file']['name']);
                if (move_uploaded_file($_FILES['link_pdf_file']['tmp_name'], $target . $fname)) {
                    $path = "assets/uploads/pautan/" . $fname;
                }
            }

            $stmt = $conn->prepare("INSERT INTO content (staff_ID, content_name, content_type, content_path, date_Created) VALUES (?, ?, ?, ?, NOW())");
            $stmt->bind_param("isss", $staff_ID, $name, $cat, $path);
            
            if ($stmt->execute()) alertAndRedirect("Pautan berjaya ditambah.", $redirect_url);
            else alertAndRedirect("Gagal tambah pautan. Ralat: " . $stmt->error, $redirect_url);
            
            exit(); 
        }

        // handle normal content creation
        $category = $_POST['category']; 
        $title_base = $_POST['title'];
        $details = $_POST['content_details']; 
        
        $folder_name = get_target_folder($category);
        $target_dir = "../../assets/uploads/" . $folder_name;
        if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);

        $count_success = 0;

        // 1. process uploaded files (Multiple Files)
        if (isset($_FILES['mixed_files'])) {
            $total = count($_FILES['mixed_files']['name']);
            for ($i = 0; $i < $total; $i++) {
                if ($_FILES['mixed_files']['error'][$i] == 0) {
                    $raw_name = basename($_FILES['mixed_files']['name'][$i]);
                    $fname = time() . "_" . $i . "_" . preg_replace("/[^a-zA-Z0-9._-]/", "", $raw_name); 
                    
                    if (move_uploaded_file($_FILES['mixed_files']['tmp_name'][$i], $target_dir . $fname)) {
                        $db_path = "assets/uploads/" . $folder_name . $fname;
                        
                        $stmt = $conn->prepare("INSERT INTO content (staff_ID, content_name, content_type, content_path, content_details, date_Created) VALUES (?, ?, ?, ?, ?, NOW())");

                        $stmt->bind_param("issss", $staff_ID, $title_base, $category, $db_path, $details); 
                        if ($stmt->execute()) {
                            $count_success++;
                        }
                        mysqli_stmt_close($stmt);
                    }
                }
            }
        }

        // 2. process links (Multiple Links)
        if (isset($_POST['extra_link_urls'])) {
            $link_names = $_POST['extra_link_names'];
            $link_urls = $_POST['extra_link_urls'];

            foreach ($link_urls as $idx => $url) {
                if (!empty($url)) {
                    $l_name = !empty($link_names[$idx]) ? $link_names[$idx] : $title_base . " (Pautan)";
                    
                    $stmt = $conn->prepare("INSERT INTO content (staff_ID, content_name, content_type, content_path, content_details, date_Created) VALUES (?, ?, ?, ?, ?, NOW())");
                    //bind parameters
                    $stmt->bind_param("issss", $staff_ID, $l_name, $category, $url, $details); 
                    if ($stmt->execute()) {
                        $count_success++;
                    }
                    mysqli_stmt_close($stmt);
                }
            }
        }

        // 3. if no files/links, save text content only
        if ($count_success == 0 && !empty(strip_tags($details)) || $count_success == 0 && !empty($title_base)) {
            $empty_path = ""; 
            $stmt = $conn->prepare("INSERT INTO content (staff_ID, content_name, content_type, content_path, content_details, date_Created) VALUES (?, ?, ?, ?, ?, NOW())");
            $stmt->bind_param("issss", $staff_ID, $title_base, $category, $empty_path, $details);
            
            if ($stmt->execute()) {
                alertAndRedirect("Kandungan teks berjaya disimpan.", $redirect_url);
            } else {
                alertAndRedirect("Ralat: " . $stmt->error, $redirect_url);
            }
            mysqli_stmt_close($stmt);
        } elseif ($count_success > 0) {
            // if file exists, link exists
            alertAndRedirect("Berjaya! $count_success item (fail/link) telah ditambah.", $redirect_url);
        } else {
             alertAndRedirect("Tiada kandungan yang sah untuk disimpan (Tajuk dan Kandungan Teks kosong).", $redirect_url);
        }
    }
}

mysqli_close($conn);

?>