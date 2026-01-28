<?php
session_start();
include '../../includes/db_connect.php';

// check if staff is logged in
if (!isset($_SESSION['staff_ID'])) {
    header("Location: ../../account/log-masuk.php?role=agensi");
    exit();
}

// appeal applications query
$query = "SELECT 
            ap.applicationAppeal_ID,
            ap.applicationAppeal_date,
            ap.applicationAppeal_status,
            ap.applicationAppeal_reason, 
            ap.applicationAppeal_references,
            a.application_reference as original_ref,
            a.application_ID,
            p.applicant_name,
            p.applicant_ICNum,
            f.financialaid_name
          FROM application_appeal ap
          JOIN application a ON ap.application_ID = a.application_ID
          LEFT JOIN applicant p ON a.applicant_ID = p.applicant_ID
          JOIN financial_aid f ON a.financialaid_ID = f.financialaid_ID
          ORDER BY 
            CASE 
                WHEN ap.applicationAppeal_status = 'Baru' THEN 1
                WHEN ap.applicationAppeal_status = 'Dalam Proses' THEN 2
                ELSE 3
            END ASC, 
            ap.applicationAppeal_date DESC";

$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>myBANTUAN - Pengurusan Rayuan</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/agensiStyle.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
</head>
<body>
    <?php include '../../includes/preloader-account.php'; ?>
    <?php include "../../includes/agensi/sidebar.php"; ?>

    <div class="content" id="main-content">
        <?php include "../../includes/agensi/navbar.php"; ?>

        <div class="container-fluid p-5">
            
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item" ><a href="index.php" class="text-decoration-none">Papan Pemuka</a></li>
                    <li class="breadcrumb-item active">Pengurusan Rayuan</li>
                </ol>
            </nav>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="fw-bold">Pengurusan Rayuan</h2>
                    <p class="text-muted">Uruskan permohonan rayuan daripada pemohon yang tidak berjaya.</p>
                </div>
            </div>

            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm text-white bg-primary bg-gradient h-100">
                        <div class="card-body d-flex align-items-center">
                            <i class="bi bi-inbox-fill fs-1 me-3 opacity-50"></i>
                            <div>
                                <h6 class="text-uppercase mb-1 small opacity-75">Rayuan Baru</h6>
                                <?php 
                                    $sql_baru = "SELECT COUNT(*) as cnt FROM application_appeal WHERE applicationAppeal_status='Baru'";
                                    $res_baru = mysqli_query($conn, $sql_baru);
                                    $count_baru = ($res_baru) ? mysqli_fetch_assoc($res_baru)['cnt'] : 0;
                                ?>
                                <h3 class="fw-bold mb-0"><?php echo $count_baru; ?></h3>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm text-white bg-warning bg-gradient h-100">
                        <div class="card-body d-flex align-items-center">
                            <i class="bi bi-hourglass-split fs-1 me-3 opacity-50"></i>
                            <div>
                                <h6 class="text-uppercase mb-1 small opacity-75">Dalam Proses</h6>
                                <?php 
                                    $sql_proses = "SELECT COUNT(*) as cnt FROM application_appeal WHERE applicationAppeal_status='Dalam Proses'";
                                    $res_proses = mysqli_query($conn, $sql_proses);
                                    $count_proses = ($res_proses) ? mysqli_fetch_assoc($res_proses)['cnt'] : 0;
                                ?>
                                <h3 class="fw-bold mb-0"><?php echo $count_proses; ?></h3>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="tableRayuan" class="table table-hover align-middle w-100">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 5%;">No.</th>
                                    <th>ID Rujukan</th>
                                    <th>Maklumat Pemohon</th>
                                    <th>Program Bantuan</th>
                                    <th>Tarikh Rayuan</th>
                                    <th>Status</th>
                                    <th class="text-end">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($result && mysqli_num_rows($result) > 0): ?>
                                    <?php 
                                    $no = 1;
                                    while ($row = mysqli_fetch_assoc($result)): 
                                        $date = date("d/m/Y", strtotime($row['applicationAppeal_date']));
                                        
                                        $status = $row['applicationAppeal_status'];
                                        $badge = "bg-secondary";
                                        if ($status == 'Baru') $badge = "bg-primary";
                                        elseif ($status == 'Dalam Proses') $badge = "bg-warning text-dark";
                                        elseif ($status == 'Lulus') $badge = "bg-success";
                                        elseif ($status == 'Ditolak') $badge = "bg-danger";

                                        $displayID = !empty($row['applicationAppeal_references']) ? $row['applicationAppeal_references'] : $row['original_ref'];
                                        
                                        $reasonText = isset($row['applicationAppeal_reason']) ? $row['applicationAppeal_reason'] : '-';
                                    ?>
                                    <tr>
                                        <td><?php echo $no++; ?>.</td>
                                        <td>
                                            <span class="fw-bold text-primary">#<?php echo htmlspecialchars($displayID); ?></span>
                                        </td>
                                        <td>
                                            <div class="fw-bold text-dark"><?php echo htmlspecialchars($row['applicant_name']); ?></div>
                                            <div class="small text-muted"><?php echo htmlspecialchars($row['applicant_ICNum']); ?></div>
                                        </td>
                                        <td>
                                            <span class="d-block fw-semibold"><?php echo htmlspecialchars($row['financialaid_name']); ?></span>
                                            <div class="small text-muted text-truncate" style="max-width: 200px;">
                                                Alasan: <?php echo htmlspecialchars($reasonText); ?>
                                            </div>
                                        </td>
                                        <td><?php echo $date; ?></td>
                                        <td>
                                            <span class="badge rounded-pill <?php echo $badge; ?> px-3 py-2">
                                                <?php echo htmlspecialchars($status); ?>
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <a href="proses-rayuan.php?id=<?php echo $row['applicationAppeal_ID']; ?>" class="btn btn-sm btn-outline-primary">
                                                <i class="bi bi-pencil-square me-1"></i> Proses
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
        <?php include "../../includes/agensi/footer.php"; ?>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="../../assets/js/agensi/agensi.js"></script>
    
    <script>
        $(document).ready(function() {
            $('#tableRayuan').DataTable({
                "language": {
                    "search": "Cari:",
                    "lengthMenu": "Papar _MENU_ rekod",
                    "info": "Paparan _START_ hingga _END_ dari _TOTAL_ rekod",
                    "paginate": {
                        "first": "Pertama",
                        "last": "Terakhir",
                        "next": "Seterusnya",
                        "previous": "Sebelumnya"
                    },
                    "emptyTable": "Tiada permohonan rayuan ditemui."
                },
                "order": [], 
                "columnDefs": [ { "orderable": false, "targets": [6] } ] 
            });
        });
    </script>
</body>
</html>