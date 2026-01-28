<?php
// determine root path
$root_path = __DIR__; 

// ensure root path ends without trailing slash
require_once $root_path . '/includes/preloader.php'; 
require_once $root_path . '/includes/db_connect.php'; 

// define function to adjust URL
if (!function_exists('adjust_url')) {
    function adjust_url($path) {
    if (empty($path)) {
        return '#';
    }

    // if absolute URL
    if (preg_match('/^https?:\/\//', $path)) {
        return $path;
    }

    // if starts with slash, consider as root-based
    if ($path[0] === '/') {
        return $path;
    }

    // think as relative to root
    return '/' . ltrim($path, '/');
}

}

// input sanitization
$search_query = isset($_GET['q']) ? trim($_GET['q']) : '';

// sanitize input before use
$sanitized_query = filter_var($search_query, FILTER_SANITIZE_FULL_SPECIAL_CHARS);

if (empty($sanitized_query)) {
    $page_title = "Sila Masukkan Istilah Carian";
    $search_results = [];
    $total_results = 0;
} else {
    // escape for SQL LIKE query
    $safe_query = "%" . $sanitized_query . "%";
    
    $page_title = "Keputusan Carian untuk: " . htmlspecialchars($sanitized_query, ENT_QUOTES, 'UTF-8');
    $search_results = [];
    
    // search in 'content' table
    $content_query = "SELECT content_ID, content_name, content_details, content_path, date_Created, 'Kandungan' AS source_table
                      FROM content 
                      WHERE content_name LIKE ? OR content_details LIKE ? 
                      ORDER BY date_Created DESC";

    $stmt_content = mysqli_prepare($conn, $content_query);
    if ($stmt_content) {
        mysqli_stmt_bind_param($stmt_content, "ss", $safe_query, $safe_query);
        mysqli_stmt_execute($stmt_content);
        $result_content = mysqli_stmt_get_result($stmt_content);

        if ($result_content) {
            while ($row = mysqli_fetch_assoc($result_content)) {
                // snippet logic
                $snippet_text = strip_tags($row['content_details']);
                $snippet = (strlen($snippet_text) > 150) ? substr($snippet_text, 0, 150) . '...' : $snippet_text;

                // for content path
                if (!empty($row['content_path'])) {
                    $final_link = adjust_url($row['content_path']);
                } else {
                    $final_link = "/info/maklumat-terkini.php?id=" . $row['content_ID'];
                }

                $search_results[] = [
                    'id'      => $row['content_ID'],
                    'title'   => $row['content_name'],
                    'snippet' => $snippet, 
                    'date'    => date('d M Y', strtotime($row['date_Created'])),
                    'link'    => $final_link, 
                    'source'  => $row['source_table']
                ];
            }
            mysqli_stmt_close($stmt_content);
        }
    } else {
        // handle prepare error
        error_log("Content Query Prepare Failed: " . mysqli_error($conn));
    }

    $total_results = count($search_results);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>myBANTUAN - Carian</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="/assets/css/indexStyle.css">
</head>
<body>
    <?php include $root_path . '/includes/navbar-index-info.php'; ?>

    <div class="container" id="features-page">
        <div class="container-fluid py-3 breadcrumb-bg">
            <div class="container">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="/index.php">Laman Utama</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Carian</li>
                    </ol>
                </nav>
            </div>
        </div>

        <div class="container my-5" id="permohonan-page-content">
            <h3 class="fw-bold mb-4 text-primary"><?php echo $page_title; ?></h3>

            <div class="row g-5">
                <div class="col-lg-12">
                    
                    <div class="mb-3">
                         <form class="d-flex" action="carian.php" method="GET">
                            <input class="form-control form-control-lg" type="search" name="q" placeholder="Cari..." 
                                   aria-label="Search" value="<?php echo htmlspecialchars($sanitized_query, ENT_QUOTES, 'UTF-8'); ?>">
                            <button class="btn btn-primary btn-lg" type="submit" style="background-color: #0032A0; border-color: #0032A0;">
                                <i class="fa-solid fa-magnifying-glass me-1"></i>
                            </button>
                        </form>
                    </div>
                    
                    <hr>

                    <div class="content-card card card-search-results p-4 border-0 shadow-sm min-vh-50">
                        
                        <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-2">
                            <h5 class="fw-bold text-dark m-0">Keputusan (<?php echo $total_results; ?>)</h5>
                        </div>

                        <?php if (empty($search_results) && !empty($sanitized_query)): ?>
                            <div class="text-center py-5 text-muted">
                                <i class="fa-solid fa-circle-exclamation fs-1 opacity-50 mb-3 d-block"></i>
                                <p>Maaf, tiada hasil carian ditemui untuk **"<?php echo htmlspecialchars($sanitized_query, ENT_QUOTES, 'UTF-8'); ?>"**.</p>
                                <p>Sila cuba kata kunci yang lain.</p>
                            </div>
                        <?php elseif (empty($search_results) && empty($sanitized_query)): ?>
                            <div class="text-center py-5 text-muted">
                                <i class="fa-solid fa-magnifying-glass fs-1 opacity-50 mb-3 d-block"></i>
                                <p>Masukkan kata kunci di atas untuk memulakan carian.</p>
                            </div>
                        <?php else: ?>
                            
                            <ul class="list-unstyled search-list">
                                <?php foreach($search_results as $result): ?>
                                    <li class="mb-4 pb-3 border-bottom">
                                        <div class="small text-secondary mb-1">
                                            <span class="badge bg-secondary"><?php echo htmlspecialchars($result['source'], ENT_QUOTES, 'UTF-8'); ?></span>
                                            <?php if (!empty($result['date'])): ?>
                                                <i class="fa-regular fa-calendar-days ms-2 me-1"></i> <?php echo htmlspecialchars($result['date'], ENT_QUOTES, 'UTF-8'); ?>
                                            <?php endif; ?>
                                        </div>
                                        <h6 class="fw-bold m-0">
                                            <a href="<?php echo htmlspecialchars($result['link'], ENT_QUOTES, 'UTF-8'); ?>" class="text-decoration-none text-primary">
                                                <?php echo htmlspecialchars($result['title'], ENT_QUOTES, 'UTF-8'); ?>
                                            </a>
                                        </h6>
                                        <p class="text-muted small mt-1 mb-0"><?php echo htmlspecialchars($result['snippet'], ENT_QUOTES, 'UTF-8'); ?></p>
                                    </li>
                                <?php endforeach; ?>
                            </ul>

                        <?php endif; ?>
                        
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include $root_path . '/includes/footer-index-info.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/assets/js/main.js" defer></script> 

</body>
</html>