<?php
session_start();
include '../../includes/db_connect.php';

// check if user is logged in as agensi
if (!isset($_SESSION['staff_ID'])) {
    header("Location: ../../auth/log-masuk.php?role=agensi");
    exit();
}

// set header to download as Excel file - remind browser that this is excel file
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=Senarai_Permohonan_" . date('Y-m-d_His') . ".xls");
header("Pragma: no-cache");
header("Expires: 0");

// initialize variables and filters by take parameter from url
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_score = isset($_GET['score_range']) ? $_GET['score_range'] : '';
$filter_type  = isset($_GET['aid_type']) ? $_GET['aid_type'] : '';

// build query with filters
$sql = "SELECT a.*, 
               ap.applicant_name, ap.applicant_ICNum, ap.applicant_mobilePhone, 
               fa.financialaid_name, fa.financialaid_budget 
        FROM application a 
        JOIN applicant ap ON a.applicant_ID = ap.applicant_ID 
        JOIN financial_aid fa ON a.financialaid_ID = fa.financialaid_ID 
        WHERE 1=1";

$params = [];
$types = "";

// search filter
if (!empty($search_query)) {
    $sql .= " AND (ap.applicant_name LIKE ? OR ap.applicant_ICNum LIKE ?)";
    $search_param = "%{$search_query}%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ss";
}

// score range filter
if (!empty($filter_score)) {
    if ($filter_score == 'high') {
        $sql .= " AND a.fuzzy_resultscore >= 0.8";
    } elseif ($filter_score == 'mid') {
        $sql .= " AND a.fuzzy_resultscore >= 0.5 AND a.fuzzy_resultscore < 0.8";
    } elseif ($filter_score == 'low') {
        $sql .= " AND a.fuzzy_resultscore < 0.5";
    }
}

// aid type filter
if (!empty($filter_type)) {
    $sql .= " AND fa.financialaid_name = ?";
    $params[] = $filter_type;
    $types .= "s";
}

$sql .= " ORDER BY a.application_ID DESC"; 

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

?>
<table border="1">
    <thead>
        <tr style="background-color: #f2f2f2;">
            <th>ID Permohonan</th>
            <th>Nama Pemohon</th>
            <th>No. MyKad</th>
            <th>No. Telefon</th>
            <th>Jenis Bantuan</th>
            <th>Bajet Bantuan (RM)</th>
            <th>Skor Fuzzy</th>
            <th>Status Kelayakan (Fuzzy)</th>
            <th>Status Permohonan</th>
            <th>Tarikh Permohonan</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): ?>
                <?php 
                    $fuzzyScore = isset($row['fuzzy_resultscore']) ? floatval($row['fuzzy_resultscore']) : 0;
                    $statusFuzzy = '';
                    if ($fuzzyScore >= 0.8) $statusFuzzy = 'Sangat Layak (High)';
                    elseif ($fuzzyScore >= 0.5) $statusFuzzy = 'Layak (Mid)';
                    else $statusFuzzy = 'Kurang Layak (Low)';
                ?>
                <tr>
                    <td><?php echo $row['application_ID']; ?></td>
                    <td><?php echo strtoupper($row['applicant_name']); ?></td>
                    <td><?php echo $row['applicant_ICNum']; ?></td>
                    <td><?php echo $row['applicant_mobilePhone']; ?></td>
                    <td><?php echo $row['financialaid_name']; ?></td>
                    <td><?php echo number_format($row['financialaid_budget'], 2); ?></td>
                    <td><?php echo number_format($fuzzyScore, 2); ?></td>
                    <td><?php echo $statusFuzzy; ?></td>
                    <td><?php echo $row['application_status']; ?></td>
                    <td><?php echo date('d-m-Y H:i', strtotime($row['application_date'])); ?></td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="10" style="text-align:center;">Tiada rekod dijumpai.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>