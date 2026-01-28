<?php
// mock data for report generation
$tahun_laporan = "2025";
$nama_agensi = "KEMENTERIAN KEWANGAN MALAYSIA";
$nama_sistem = "myBANTUAN - Sistem Pengagihan Bantuan Sehenti";
$tarikh_cetak = date("d M Y, h:i A");
$dicetak_oleh = "En. Khairul Azreen"; // get from $_SESSION
$jawatan = "Pegawai N14"; // get from $_SESSION
$agency = "Lembaga Hasil Dalam Negeri, KL"; // get from $_SESSION
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>myBANTUAN - Laporan Permohonan bagi Tahun <?php echo $tahun_laporan; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Arial', sans-serif;
            background-color: #f4f4f4;
            display: flex;
            justify-content: center;
            padding: 20px;
        }
        .a4-container {
            width: 210mm;
            min-height: 297mm;
            background-color: #fff;
            padding: 25mm;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            position: relative;
        }
        .report-header {
            text-align: center;
            border-bottom: 3px double #000;
            padding-bottom: 15px;
            margin-bottom: 30px;
        }
        .report-header img {
            width: 90px;
            margin-bottom: 15px;
        }
        .report-header h5 {
            font-weight: 600;
            margin: 0;
            text-transform: uppercase;
        }
        .report-header p {
            margin: 0;
            font-size: 0.9rem;
        }
        .report-title {
            text-align: center;
            font-weight: 700;
            font-size: 1.3rem;
            margin-bottom: 25px;
            text-transform: uppercase;
        }
        .meta-info {
            font-size: 0.9rem;
            margin-bottom: 20px;
        }
        .meta-info table {
            width: 100%;
        }
        .summary-box {
            border: 1px solid #dee2e6;
            padding: 15px;
            margin-bottom: 20px;
        }
        .summary-box h6 {
            font-weight: 600;
            color: #0d6efd;
        }
        .summary-box p {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 0;
        }
        .footer-note {
            font-size: 0.75rem;
            text-align: center;
            margin-top: 50px;
            font-style: italic;
            color: #6c757d;
        }
        .print-button {
            position: absolute;
            top: 20px;
            right: 20px;
        }

        /* Print-specific styles */
        @media print {
            body {
                background-color: #fff;
                padding: 0;
            }
            .a4-container {
                box-shadow: none;
                width: 100%;
                min-height: auto;
                padding: 10mm; 
            }
            .no-print {
                display: none;
            }

        }
        @page {
            size: A4 portrait;
            margin: 0;
        }
    </style>
</head>
<body>
    <div class="a4-container">
        <button onclick="window.print()" class="btn btn-primary no-print">
            <i class="bi bi-printer"></i> Cetak Laporan Ini
        </button>

        <div class="report-header">
            <img src="../../assets/image/logo/logo_persekutuan.gif" alt="Jata Negara">
            <h5 class="mb-1"><?php echo $nama_agensi; ?></h5>
            <p><?php echo $nama_sistem; ?></p>
        </div>

        <h3 class="report-title">Laporan Prestasi Permohonan Bantuan dan Kelulusan Mengikut Kaedah Fuzzy (<?php echo $tahun_laporan; ?>)</h3>

        <div class="meta-info">
            <table class="table table-sm table-borderless">
                <tr>
                    <td style="width: 120px;"><strong>Tahun Laporan:</strong></td>
                    <td><?php echo $tahun_laporan; ?></td>
                    <td style="width: 120px;"><strong>Tarikh Cetak:</strong></td>
                    <td style="width: 200px;"><?php echo $tarikh_cetak; ?></td>
                </tr>
                <tr>
                    <td><strong>Dicetak Oleh:</strong></td>
                    <td><?php echo $dicetak_oleh; ?></td>
                    <td><strong>Jawatan:</strong></td>
                    <td><?php echo $jawatan; ?></td>
                    <td><strong>Agensi:</strong></td>
                    <td><?php echo $agency; ?></td>
                </tr>
                <tr>
                    <td><strong>Status:</strong></td>
                    <td>RASMI</td>
                </tr>
            </table>
        </div>

        <div class="row mb-4">
            <div class="col-4">
                <div class="summary-box">
                    <h6>Jumlah Bajet</h6>
                    <p>RM 1,000,000</p>
                </div>
            </div>
            <div class="col-4">
                <div class="summary-box">
                    <h6 class="text-success">Bajet Diluluskan</h6>
                    <p class="text-success">RM 650,000</p>
                </div>
            </div>
            <div class="col-4">
                <div class="summary-box">
                    <h6 class="text-warning">Baki Bajet</h6>
                    <p class="text-warning">RM 350,000</p>
                </div>
            </div>
        </div>

        <h5 class="mb-3 fw-bold">Ringkasan Agihan Mengikut Kategori Bantuan</h5>
        <div class="table-responsive">
            <table class="table table-striped table-bordered">
                <thead class="table-light">
                    <tr>
                        <th>Jenis Bantuan</th>
                        <th class="text-center">Jumlah Permohonan</th>
                        <th class="text-center">Lulus (Skor Fuzzy Tinggi)</th>
                        <th class="text-center">Ditolak (Skor Fuzzy Rendah)</th>
                        <th class="text-end">Jumlah Bajet Diluluskan (RM)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>STR 2025</td>
                        <td class="text-center">150</td>
                        <td class="text-center text-success fw-bold">80</td>
                        <td class="text-center text-danger">70</td>
                        <td class="text-end">240,000.00</td>
                    </tr>
                    <tr>
                        <td>STR 2026</td>
                        <td class="text-center">90</td>
                        <td class="text-center text-success fw-bold">45</td>
                        <td class="text-center text-danger">45</td>
                        <td class="text-end">120,000.00</td>
                    </tr>
                </tbody>
                <tfoot class="table-light fw-bold">
                    <tr>
                        <td>JUMLAH KESELURUHAN</td>
                        <td class="text-center">280</td>
                        <td class="text-center">160</td>
                        <td class="text-center">120</td>
                        <td class="text-end">650,000.00</td>
                    </tr>
                </tfoot>
            </table>
        </div>
        
        <p class="footer-note">*** Ini adalah cetakan komputer. Tandatangan tidak diperlukan. ***</p>

    </div>
</body>
</html>