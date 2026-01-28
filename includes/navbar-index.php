<?php
// helper function to adjust URLs based on current script location
if (!function_exists('adjust_url')) {
    function adjust_url($path) {
        if (strpos($path, 'http') === 0 || strpos($path, 'www') === 0 || $path === '#') {
            return $path;
        }
        $in_subfolder = strpos($_SERVER['PHP_SELF'], '/info/') !== false;
        if ($in_subfolder) {
            return '../' . ltrim($path, '/');
        }
        return $path;
    }
}

// fetch navigation links from database
if (!function_exists('get_nav_links')) {
    function get_nav_links($conn, $menu_group) {
        $content_type = 'link_' . $menu_group;
        $links = [];
        $query = "SELECT content_name, content_path FROM content WHERE content_type = ? ORDER BY content_ID ASC";
        
        if ($conn && $stmt = mysqli_prepare($conn, $query)) {
            mysqli_stmt_bind_param($stmt, "s", $content_type);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            while ($row = mysqli_fetch_assoc($result)) {
                $links[] = $row;
            }
            mysqli_stmt_close($stmt);
        }
        return $links;
    }
}

$nav_panduan = isset($conn) ? get_nav_links($conn, 'panduan') : [];
$nav_borang  = isset($conn) ? get_nav_links($conn, 'borang') : [];
$nav_pantas  = isset($conn) ? get_nav_links($conn, 'pantas') : [];
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
<nav class="navbar fixed-top" id="mainNav"> 
    <div class="container-fluid">
        
        <a id ="logo" class="navbar-brand me-auto me-lg-0" href="<?php echo adjust_url('index.php'); ?>">
            <img src="<?php echo adjust_url('assets/image/logo/logo_persekutuan.gif'); ?>" alt="eBANTUAN" style="height:40px;">
            <img src="<?php echo adjust_url('assets/image/logo/logo_mybantuan.png'); ?>" alt="eBANTUAN" style="height:20px;">
        </a>

        <div id="navlinks" class="d-none d-lg-flex mx-auto">
            <ul class="navbar-nav flex-row">
                
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">Panduan Pengguna</a>
                    <ul class="dropdown-menu">
                        <?php if (empty($nav_panduan)): ?>
                            <li><a class="dropdown-item text-muted disabled" href="#">Tiada pautan.</a></li>
                        <?php else: ?>
                            <?php foreach($nav_panduan as $link): ?>
                                <li><a class="dropdown-item" href="<?php echo htmlspecialchars(adjust_url($link['content_path'])); ?>"><?php echo htmlspecialchars($link['content_name']); ?></a></li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </ul>
                </li>
                
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">Borang Permohonan</a>
                    <ul class="dropdown-menu">
                        <?php if (empty($nav_borang)): ?>
                            <li><a class="dropdown-item text-muted disabled" href="#">Tiada pautan.</a></li>
                        <?php else: ?>
                            <?php foreach($nav_borang as $link): ?>
                                <li><a class="dropdown-item" href="<?php echo htmlspecialchars(adjust_url($link['content_path'])); ?>"><?php echo htmlspecialchars($link['content_name']); ?></a></li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </ul>
                </li>
                
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">Pautan Pantas</a>
                    <ul class="dropdown-menu">
                        <?php if (empty($nav_pantas)): ?>
                            <li><a class="dropdown-item text-muted disabled" href="#">Tiada pautan.</a></li>
                        <?php else: ?>
                            <?php foreach($nav_pantas as $link): ?>
                                <li><a class="dropdown-item" href="<?php echo htmlspecialchars(adjust_url($link['content_path'])); ?>"><?php echo htmlspecialchars($link['content_name']); ?></a></li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </ul>
                </li>

            </ul>
            
        </div>

       <div class="d-flex align-items-center">
            
            <button class="btn search-icon-btn d-none d-lg-flex" type="button" id="searchToggle" aria-label="Toggle Search">
                <i class="fa fa-search"></i>
            </button>
        </div>

        <div id="searchContainer" class="search-overlay">
            <div class="container-fluid h-100 d-flex align-items-center justify-content-center">
                <form class="search-form w-100" action="<?php echo adjust_url('carian.php'); ?>" method="GET">
                    <div class="input-group">
                        <input class="form-control" type="search" name="q" placeholder="Cari di sini..." aria-label="Search">
                        <button class="btn btn-primary search-submit-btn" type="submit">Cari</button>
                    </div>
                </form>
            </div>
        </div>
        

        <div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasNavbar" aria-labelledby="offcanvasNavbarLabel">
            <div class="offcanvas-header" style="background-color: #0032A0;">
                <h5 class="offcanvas-title text-white" id="offcanvasNavbarLabel">myBANTUAN</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
            </div>
            
            <div class="offcanvas-body p-0">
                
                <div class="p-3 bg-light border-bottom">
                    <form class="d-flex" action="<?php echo adjust_url('info/carian.php'); ?>" method="GET">
                        <input class="form-control me-2" type="search" name="q" placeholder="Carian..." aria-label="Search">
                        <button class="btn btn-primary" type="submit" style="background-color: #0032A0; border-color: #0032A0;">Cari</button>
                    </form>
                </div>

                <div class="accordion accordion-flush" id="offcanvasMenuAccordion">
                    
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapsePanduan" aria-expanded="false" aria-controls="collapsePanduan">
                                Panduan Pengguna
                            </button>
                        </h2>
                        <div id="collapsePanduan" class="accordion-collapse collapse" data-bs-parent="#offcanvasMenuAccordion">
                            <div class="accordion-body p-0">
                                <ul class="list-unstyled offcanvas-sub-menu mb-0">
                                    <?php foreach($nav_panduan as $link): ?>
                                        <li class="border-bottom"><a class="d-block p-3 text-decoration-none text-dark" href="<?php echo htmlspecialchars(adjust_url($link['content_path'])); ?>"><?php echo htmlspecialchars($link['content_name']); ?></a></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                    
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseBorang" aria-expanded="false" aria-controls="collapseBorang">
                                Borang Permohonan
                            </button>
                        </h2>
                        <div id="collapseBorang" class="accordion-collapse collapse" data-bs-parent="#offcanvasMenuAccordion">
                            <div class="accordion-body p-0">
                                <ul class="list-unstyled offcanvas-sub-menu mb-0">
                                    <?php foreach($nav_borang as $link): ?>
                                        <li class="border-bottom"><a class="d-block p-3 text-decoration-none text-dark" href="<?php echo htmlspecialchars(adjust_url($link['content_path'])); ?>"><?php echo htmlspecialchars($link['content_name']); ?></a></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapsePautan" aria-expanded="false" aria-controls="collapsePautan">
                                Pautan Pantas
                            </button>
                        </h2>
                        <div id="collapsePautan" class="accordion-collapse collapse" data-bs-parent="#offcanvasMenuAccordion">
                            <div class="accordion-body p-0">
                                <ul class="list-unstyled offcanvas-sub-menu mb-0">
                                    <?php foreach($nav_pantas as $link): ?>
                                        <li class="border-bottom"><a class="d-block p-3 text-decoration-none text-dark" href="<?php echo htmlspecialchars(adjust_url($link['content_path'])); ?>"><?php echo htmlspecialchars($link['content_name']); ?></a></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                    
                </div> 
            </div>
        </div>
    </div>
</nav>
<script src="../assets/js/main.js"></script>