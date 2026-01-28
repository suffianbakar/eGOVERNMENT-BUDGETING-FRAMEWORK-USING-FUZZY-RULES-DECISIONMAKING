<?php
$tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');
$tarikh_cetak = date("d/m/Y h:i A");

// retrieve data dari parameter GET
$jumlah_pemohon = number_format((int)($_GET['total'] ?? 0)); 
$jumlah_lulus = number_format((int)($_GET['approved'] ?? 0));
$dana_disalurkan_raw = (float)($_GET['disbursed'] ?? 0);
$kadar_lulus = (float)($_GET['rate'] ?? 0);
$negeri_tertinggi = $_GET['highest_state'] ?? 'Tiada Data';

// helpers function for format RM
function format_rm_print($amount) {
    if ($amount >= 1000000) return 'RM ' . number_format($amount / 1000000, 2) . ' Juta';
    if ($amount >= 1000) return 'RM ' . number_format($amount / 1000, 2) . ' Ribu';
    return 'RM ' . number_format((float)$amount, 2, '.', ',');
}
$dana_disalurkan = format_rm_print($dana_disalurkan_raw);

// data processing for state-wise report
$state_data_json = $_GET['state_data'] ?? '{}';
$state_data = json_decode($state_data_json, true);

// mocking state data if not provided
if (empty($state_data) || !is_array($state_data)) {
    $state_data = [
        'Johor' => 98000, 'Kedah' => 85000, 'Kelantan' => 120000, 'Melaka' => 35000, 
        'Negeri Sembilan' => 40000, 'Pahang' => 50000, 'Perak' => 60000, 'Perlis' => 15000, 
        'Pulau Pinang' => 55000, 'Sabah' => 70000, 'Sarawak' => 65000, 'Selangor' => 115000, 
        'Terengganu' => 45000, 'W.P. Kuala Lumpur' => 180000 
    ];
}

$state_data_table = [];
$total_pemohon_negeri = 0;
$total_dana_negeri = 0;
$total_lulus_negeri = 0;
$bil = 1;

// data simulation for state-wise calculations
foreach ($state_data as $state_name => $count_raw) {
    $count = (int)$count_raw;
    $lulus = round($count * ($kadar_lulus / 100)); // expected approved based on national rate
    $dana = $lulus * 400; // expected disbursed amount (RM 400 per approved)
    
    $state_data_table[] = [
        'bil' => $bil++,
        'negeri' => $state_name,
        'pemohon' => number_format($count),
        'lulus' => number_format($lulus),
        'dana' => number_format($dana, 0, '.', ',')
    ];
    $total_pemohon_negeri += $count;
    $total_lulus_negeri += $lulus;
    $total_dana_negeri += $dana;
}

// fuzzy logic configuration
$fz_config = [
    'low_max' => 5250,
    'mid_min' => 5250,
    'high_min' => 12000,
    'mid_peak' => (5250 + 12000) / 2
];

// JS calculations for national average
$lulus_raw = (int)str_replace(['.', ','], '', ($_GET['approved'] ?? 0));
$dana_raw_calc = (float)$dana_disalurkan_raw;
$national_avg_calc = ($lulus_raw > 0) ? round($dana_raw_calc / $lulus_raw) : 0;
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <title>myBANTUAN - Laporan Permohonan Bantuan Eksekutif <?php echo $tahun; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="../../assets/css/cetakan.css">
</head>
<body>
    <div class="a4-page">
        <button onclick="window.print()" class="btn btn-primary no-print" style="position: absolute; top: 20px; right: 20px;">Cetak</button>

        <div class="header">
            <img src="../../assets/image/logo/logo_persekutuan.gif" alt="Jata Negara">
            <h4 class="mt-3">KEMENTERIAN KEWANGAN MALAYSIA</h4>
            <h6>LAPORAN EKSEKUTIF BANTUAN NASIONAL TAHUN <?php echo $tahun; ?></h6>
        </div>

        <p><strong>Tarikh Laporan:</strong> <?php echo $tarikh_cetak; ?></p>
        <p><strong>Perkara:</strong> Ringkasan Prestasi Agihan Dana dan Kelulusan Mengikut Negeri</p>

        <h5 class="report-section">1.0 RINGKASAN EKSEKUTIF</h5>
        <div class="executive-summary">
            <p>
                Laporan ini merangkumi prestasi agihan bantuan myBANTUAN sehingga tarikh cetakan. Bagi tahun kewangan <?php echo $tahun; ?>, Sistem myBANTUAN telah memproses sejumlah 
                <strong><?php echo $jumlah_pemohon; ?></strong> permohonan bantuan di seluruh negara. Daripada jumlah ini, seramai 
                <strong><?php echo $jumlah_lulus; ?></strong> pemohon telah diluluskan, mencapai **Kadar Kelulusan sebanyak <?php echo $kadar_lulus; ?>%**. 
                Sehingga kini, jumlah dana yang telah disalurkan kepada penerima yang layak adalah sebanyak **<?php echo $dana_disalurkan; ?>**.
            </p>
        </div>

        <h5 class="report-section">2.0 ANALISIS TERPERINCI MENGIKUT NEGERI</h5>
        <p class="small text-muted mb-3">Jadual di bawah menunjukkan pecahan permohonan, kelulusan dan anggaran dana disalurkan bagi setiap negeri. Kelulusan berbeza-beza mengikut purata pendapatan dan tanggungan negeri.</p>
        <table>
            <thead>
                <tr>
                    <th>Bil</th>
                    <th>Negeri</th>
                    <th class="text-end">Bilangan Pemohon</th>
                    <th class="text-end">Anggaran Lulus (<?php echo $kadar_lulus; ?>%)</th>
                    <th class="text-end">Anggaran Jumlah Dana (RM)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($state_data_table as $row): ?>
                    <tr>
                        <td><?php echo $row['bil']; ?></td>
                        <td><?php echo $row['negeri']; ?></td>
                        <td class="text-end"><?php echo $row['pemohon']; ?></td>
                        <td class="text-end"><?php echo $row['lulus']; ?></td>
                        <td class="text-end"><?php echo $row['dana']; ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr style="background-color: #e9ecef; font-weight: bold;">
                    <td colspan="2" class="text-end">JUMLAH BESAR</td>
                    <td class="text-end"><?php echo number_format($total_pemohon_negeri); ?></td>
                    <td class="text-end"><?php echo number_format($total_lulus_negeri); ?></td>
                    <td class="text-end">RM <?php echo number_format($total_dana_negeri, 0, '.', ','); ?></td>
                </tr>
            </tfoot>
        </table>
        
        <h5 class="report-section">3.0 GRAF KEGABURAN (FUZZY LOGIC MEMBERSHIP)</h5>
        <p class="small text-muted mb-3">Graf ini menunjukkan bagaimana kriteria Pendapatan dibahagikan kepada Set Fuzzy (Low, Medium, High). Purata Nilai Bantuan Nasional adalah **RM <?php echo number_format($national_avg_calc, 0); ?>**, dan titik kemuncak set Medium adalah **RM <?php echo number_format($fz_config['mid_peak'], 0); ?>**.</p>
        
        <div class="chart-container">
            <canvas id="reportFuzzyChart"></canvas>
        </div>

        <br>
        <div id="footer">
            Laporan ini dijana secara automatik oleh Sistem myBANTUAN menggunakan parameter Fuzzy AHP.
            <br>Cetakan pada: <?php echo date("d/m/Y h:i A"); ?>
            <br>Tandatangan tidak diperlukan.
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const ctxReportFuzzy = document.getElementById('reportFuzzyChart').getContext('2d');
        
        // Data dari PHP
        const fz_low_max = <?php echo $fz_config['low_max']; ?>;
        const fz_mid_min = <?php echo $fz_config['mid_min']; ?>;
        const fz_high_min = <?php echo $fz_config['high_min']; ?>;
        const fz_mid_peak = <?php echo $fz_config['mid_peak']; ?>;
        const fz_graph_max = 20000;
        const national_avg = <?php echo $national_avg_calc; ?>;
        
        new Chart(ctxReportFuzzy, {
            type: 'scatter',
            data: {
                datasets: [
                    // low fuzzy set
                    {
                        label: 'Low Income (Rendah)',
                        data: [{x: 0, y: 1}, {x: fz_low_max, y: 0}],
                        borderColor: 'rgba(0, 150, 0, 1)',
                        backgroundColor: 'rgba(0, 150, 0, 0.2)', 
                        showLine: true, fill: 'start', pointRadius: 0
                    },
                    // medium fuzzy set
                    {
                        label: 'Medium Income (Sederhana)',
                        data: [{x: fz_mid_min, y: 0}, {x: fz_mid_peak, y: 1}, {x: fz_high_min, y: 0}],
                        borderColor: 'rgba(255, 140, 0, 1)',
                        backgroundColor: 'rgba(255, 140, 0, 0.2)', 
                        showLine: true, fill: true, pointRadius: 0
                    },
                    // high fuzzy set
                    {
                        label: 'High Income (Tinggi)',
                        data: [{x: fz_high_min, y: 0}, {x: fz_graph_max, y: 1}],
                        borderColor: 'rgba(255, 0, 0, 1)',
                        backgroundColor: 'rgba(255, 0, 0, 0.2)', 
                        showLine: true, fill: 'start', pointRadius: 0
                    },
                    // marker for national average
                    {
                        label: 'Purata Bantuan Nasional',
                        data: [{x: national_avg, y: 0.1}, {x: national_avg, y: 0.9}],
                        borderColor: 'blue',
                        borderWidth: 2,
                        borderDash: [6, 6],
                        showLine: true,
                        pointRadius: 0
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: {
                        type: 'linear',
                        title: { display: true, text: 'Pendapatan (RM)', font: { size: 12 } },
                        min: 0,
                        max: fz_graph_max
                    },
                    y: {
                        title: { display: true, text: 'Darjah Keahlian (µ)', font: { size: 12 } },
                        min: 0,
                        max: 1.05
                    }
                },
                plugins: {
                    legend: { display: true, position: 'bottom' },
                    tooltip: { enabled: false }
                }
            }
        });

        // printing trigger
        window.print();
    });
    </script>
</body>
</html>