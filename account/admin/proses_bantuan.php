<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ensure only logged-in admin/staff can access
if (!isset($_SESSION['staff_ID'])) {
    header("Location: ../../account/log-masuk.php?role=admin");
    exit();
}
include '../../includes/db_connect.php'; 

$staff_ID = $_SESSION['staff_ID'] ?? null; 

if (empty($staff_ID)) {
    $_SESSION['error_message'] = "Ralat Sesi: ID Staf tidak ditemui.";
    header("Location: ../../account/log-masuk.php");
    exit;
}

// auto-generate fuzzy rules function
function generateAndInsertRules($conn, $aid_id) {
    // 1. delete existing rules for this aid_id
    $del_query = "DELETE FROM fuzzy_rules WHERE financialaid_ID = ?";
    $stmt_del = mysqli_prepare($conn, $del_query);
    mysqli_stmt_bind_param($stmt_del, "i", $aid_id);
    mysqli_stmt_execute($stmt_del);

    // 2. rules array (rules definition)
    $rules = [
        // GROUP 1: low income (eligible majority)
        ['Low', 'High', 'Low', 'Layak'],
        ['Low', 'High', 'Medium', 'Layak'],
        ['Low', 'High', 'High', 'Layak'],
        ['Low', 'Medium', 'Low', 'Layak'],
        ['Low', 'Medium', 'Medium', 'Layak'],
        ['Low', 'Medium', 'High', 'Layak'],
        ['Low', 'Low', 'Low', 'Layak'],
        ['Low', 'Low', 'Medium', 'Layak'],
        ['Low', 'Low', 'High', 'Pertimbangan'],

        // GROUP 2: medium income (mixed eligibility)
        ['Medium', 'High', 'Low', 'Layak'],
        ['Medium', 'High', 'Medium', 'Layak'],
        ['Medium', 'High', 'High', 'Pertimbangan'],
        ['Medium', 'Medium', 'Low', 'Layak'],
        ['Medium', 'Medium', 'Medium', 'Pertimbangan'],
        ['Medium', 'Medium', 'High', 'Tidak Layak'],
        ['Medium', 'Low', 'Low', 'Pertimbangan'],
        ['Medium', 'Low', 'Medium', 'Tidak Layak'],
        ['Medium', 'Low', 'High', 'Tidak Layak'],

        // GROUP 3: high income (mostly not eligible)
        ['High', 'High', 'Low', 'Pertimbangan'],
        ['High', 'High', 'Medium', 'Tidak Layak'],
        ['High', 'High', 'High', 'Tidak Layak'],
        ['High', 'Medium', 'Low', 'Tidak Layak'],
        ['High', 'Medium', 'Medium', 'Tidak Layak'],
        ['High', 'Medium', 'High', 'Tidak Layak'],
        ['High', 'Low', 'Low', 'Tidak Layak'],
        ['High', 'Low', 'Medium', 'Tidak Layak'],
        ['High', 'Low', 'High', 'Tidak Layak']
    ];

    // 3. insert new rules
    $insert_sql = "INSERT INTO fuzzy_rules (financialaid_ID, income_level, dependent_level, employment_level, fuzzyrules_result) VALUES (?, ?, ?, ?, ?)";
    $stmt_ins = mysqli_prepare($conn, $insert_sql);

    foreach ($rules as $r) {
        // bind: ID(i), Inc(s), Dep(s), Emp(s), Res(s)
        mysqli_stmt_bind_param($stmt_ins, "issss", $aid_id, $r[0], $r[1], $r[2], $r[3]);
        mysqli_stmt_execute($stmt_ins);
    }
}

// main logic
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = $_POST['action'] ?? '';
    
    // redirect logic after action
    $redirect_to = $_POST['redirect_to'] ?? 'list'; 
    $redirect_url = "pengurusan-bantuan.php"; 

    // create new financial aid
    if ($action === 'create') {
        $aid_name = trim($_POST['aid_name'] ?? '');
        $aid_code = trim($_POST['aid_code'] ?? '');
        $aid_budget = filter_var($_POST['aid_budget'] ?? 0, FILTER_VALIDATE_FLOAT);
        $aid_category = trim($_POST['aid_category'] ?? '');
        $aid_startapply = $_POST['aid_startapply'] ?? null; 
        $aid_enddate = $_POST['aid_enddate'] ?? null; 
        $financialaid_active = 1;

        if (!empty($aid_name) && !empty($aid_code) && $aid_budget > 0) {
            
            $query = "INSERT INTO financial_aid (financialaid_name, financialaid_code, financialaid_budget, financialaid_category, financialaid_active, staff_ID, financialaid_startapply, financialaid_enddate) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $query);

            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "ssdsiiss", $aid_name, $aid_code, $aid_budget, $aid_category, $financialaid_active, $staff_ID, $aid_startapply, $aid_enddate);
                
                if (mysqli_stmt_execute($stmt)) {
                    // get financial aid id of newly created aid
                    $new_aid_id = mysqli_insert_id($conn);
                    
                    // generate default fuzzy rules for this new aid (auto-generate)
                    generateAndInsertRules($conn, $new_aid_id);

                    $_SESSION['success_message'] = "Skim bantuan berjaya dicipta.";
                } else {
                    $_SESSION['error_message'] = "Gagal mencipta: " . mysqli_error($conn);
                }
                mysqli_stmt_close($stmt);
            }
        } else {
            $_SESSION['error_message'] = "Sila isi semua medan wajib.";
        }

    // update existing financial aid 
    } elseif ($action === 'update') {
        
        $aid_id = intval($_POST['aid_id']);
        $aid_name = trim($_POST['aid_name'] ?? '');
        $aid_budget = filter_var($_POST['aid_budget'] ?? 0, FILTER_VALIDATE_FLOAT);
        $aid_category = trim($_POST['aid_category'] ?? '');
        $aid_startapply = $_POST['aid_startapply'] ?? null; 
        $aid_enddate = $_POST['aid_enddate'] ?? null; 

        if ($aid_id > 0) {
            $query = "UPDATE financial_aid SET financialaid_name=?, financialaid_budget=?, financialaid_category=?, financialaid_startapply=?, financialaid_enddate=? WHERE financialaid_ID=?";
            $stmt = mysqli_prepare($conn, $query);
            
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "sdsssi", $aid_name, $aid_budget, $aid_category, $aid_startapply, $aid_enddate, $aid_id);
                if (mysqli_stmt_execute($stmt)) {
                    $_SESSION['success_message'] = "Info bantuan berjaya dikemaskini.";
                } else {
                    $_SESSION['error_message'] = "Ralat kemaskini: " . mysqli_error($conn);
                }
                mysqli_stmt_close($stmt);
            }
        }
        
        if ($redirect_to === 'detail' && $aid_id > 0) {
            $redirect_url = "maklumat-pengurusan-bantuan.php?aid_id=$aid_id";
        }

    // save fuzzy configuration 
    } elseif ($action === 'save_fuzzy') {
        
        $aid_id = intval($_POST['aid_id']);

        // 1. take weights data from form
        $w_inc_raw = floatval($_POST['weight_income'] ?? 0);
        $w_dep_raw = floatval($_POST['weight_dependent'] ?? 0);
        $w_emp_raw = floatval($_POST['weight_employment'] ?? 0);

        // 2. normalize weights
        $total_weight = $w_inc_raw + $w_dep_raw + $w_emp_raw;
        
        if ($total_weight > 0) {
            $w_inc = $w_inc_raw / $total_weight;
            $w_dep = $w_dep_raw / $total_weight;
            $w_emp = $w_emp_raw / $total_weight;
        } else {
            // default equal weights if total is zero
            $w_inc = 0.33; 
            $w_dep = 0.33; 
            $w_emp = 0.34; 
        }

        // 3. take fuzzy parameters from form (income & dependents)
        $inc_l_max = floatval($_POST['income_low_max'] ?? 0);
        $inc_l_min = floatval($_POST['income_low_min'] ?? 0);
        $inc_m_max = floatval($_POST['income_mid_max'] ?? 0);
        $inc_h_min = floatval($_POST['income_high_min'] ?? 0);

        $dep_l = intval($_POST['dependent_low_limit'] ?? 0);
        $dep_m = intval($_POST['dependent_mid_limit'] ?? 0);
        $dep_h = intval($_POST['dependent_high_limit'] ?? 0);

        if ($aid_id > 0) {
            // save config to db
            $query = "INSERT INTO fuzzy_config 
                      (financialaid_ID, weight_income, weight_dependent, weight_employment, 
                       income_low_max, income_low_min, income_mid_max, income_high_min,
                       dependent_low_limit, dependent_mid_limit, dependent_high_limit)
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                      ON DUPLICATE KEY UPDATE
                      weight_income = VALUES(weight_income),
                      weight_dependent = VALUES(weight_dependent),
                      weight_employment = VALUES(weight_employment),
                      income_low_max = VALUES(income_low_max),
                      income_low_min = VALUES(income_low_min),
                      income_mid_max = VALUES(income_mid_max),
                      income_high_min = VALUES(income_high_min),
                      dependent_low_limit = VALUES(dependent_low_limit),
                      dependent_mid_limit = VALUES(dependent_mid_limit),
                      dependent_high_limit = VALUES(dependent_high_limit)";
            
            $stmt = mysqli_prepare($conn, $query);
            if ($stmt) {
                // bind: id (i), weights (3d), income (4d), dependents (3i)
                mysqli_stmt_bind_param($stmt, "idddddddiii", 
                    $aid_id, 
                    $w_inc, $w_dep, $w_emp, // Nilai yg telah dinormalkan
                    $inc_l_max, $inc_l_min, $inc_m_max, $inc_h_min,
                    $dep_l, $dep_m, $dep_h
                );

                if (mysqli_stmt_execute($stmt)) {
                    // regenerate fuzzy rules after saving config
                    generateAndInsertRules($conn, $aid_id);

                    $_SESSION['success_message'] = "Konfigurasi Fuzzy berjaya disimpan & Peraturan (Rules) telah dijana secara automatik.";
                } else {
                    $_SESSION['error_message'] = "Gagal simpan fuzzy config: " . mysqli_error($conn);
                }
                mysqli_stmt_close($stmt);
            } else {
                $_SESSION['error_message'] = "Ralat Query: " . mysqli_error($conn);
            }
        }

        if ($redirect_to === 'detail' && $aid_id > 0) {
            $redirect_url = "maklumat-pengurusan-bantuan.php?aid_id=$aid_id";
        }

    } else {
        $_SESSION['error_message'] = "Tindakan tidak sah.";
    }
    
    header("Location: " . $redirect_url);
    exit();

} else {
    $_SESSION['error_message'] = "Akses tidak sah.";
    header("Location: pengurusan-bantuan.php");
    exit();
}
?>