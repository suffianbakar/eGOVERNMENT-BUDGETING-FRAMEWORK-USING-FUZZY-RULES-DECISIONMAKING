<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

require_once __DIR__ . '/../../includes/PHPMailer/Exception.php';
require_once __DIR__ . '/../../includes/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/../../includes/PHPMailer/SMTP.php';

function hantarEmailStaf($penerima_email, $penerima_nama, $jawatan, $id_staf, $password_sementara) {
    $mail = new PHPMailer(true);

    try {
        // server settings
        
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com'; 
        $mail->SMTPAuth   = true;
        $mail->Username   = 'mybantuan.hotline@gmail.com';
        $mail->Password   = 'yocv cfcy aekg xokj'; // app password
        
        // port & encryption
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS; 
        $mail->Port       = 465;

        // ssl options - untuk elak error SSL
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );

        // sender & recipient
        $mail->setFrom('mybantuan.hotline@gmail.com', 'Sistem myBANTUAN, Kementerian Kewangan Malaysia'); 
        $mail->addAddress($penerima_email, $penerima_nama);

        // content
        $path_logo_persekutuan = __DIR__ . '/../../assets/image/logo/logo_persekutuan.gif';
        $path_logo_mybantuan   = __DIR__ . '/../../assets/image/logo/logo_mybantuan.png';

        if(file_exists($path_logo_persekutuan)){
            $mail->addEmbeddedImage($path_logo_persekutuan, 'logo_persekutuan');
        }
        if(file_exists($path_logo_mybantuan)){
            $mail->addEmbeddedImage($path_logo_mybantuan, 'logo_mybantuan');
        }


        $mail->isHTML(true);
        $mail->Subject = 'Info Log Masuk Pegawai myBANTUAN';
        
        $bodyContent = "
            <div style='font-family: Arial, sans-serif; padding: 20px; border: 1px solid #ddd; border-radius: 5px; max-width: 600px; margin: auto;'>
                <div style='text-align: center; margin-bottom: 20px;'>
                    <img src='cid:logo_persekutuan' alt='Jata Negara' style='height:40px; max-width: 60px; margin-right: 15px; vertical-align: middle;'>
                    <img src='cid:logo_mybantuan' alt='myBANTUAN Logo' style='max-width: 120px; height:20px; vertical-align: middle;'>
                </div>
                
                <p>Assalamualaikum dan Salam Sejahtera,</p>
                <p>Tuan/Puan,</p>
                <p>Sukacita kami maklumkan bahawa akaun Tuan/Puan telah berjaya didaftarkan atau dikemaskini dalam sistem pentadbiran myBANTUAN.</p>
                
                <hr style='border: 0; border-top: 1px solid #eee; margin: 20px 0;'>
                
                <p style='margin-bottom: 5px;'>Berikut merupakan maklumat log masuk Tuan/Puan:</p>
                <table style='width: 100%; border-collapse: collapse; margin-bottom: 20px;'>
                    <tr>
                        <td style='padding: 8px; font-weight: bold; width: 150px;'>Nama:</td>
                        <td style='padding: 8px;'>$penerima_nama</td>
                    </tr>
                    <tr>
                        <td style='padding: 8px; font-weight: bold; width: 150px;'>ID Pengguna:</td>
                        <td style='padding: 8px;'>$id_staf</td>
                    </tr>
                    <tr>
                        <td style='padding: 8px; font-weight: bold; width: 150px;'>Jawatan:</td>
                        <td style='padding: 8px;'>$jawatan</td>
                    </tr>
                    <tr>
                        <td style='padding: 8px; font-weight: bold;'>Kata Laluan:</td>
                        <td style='padding: 8px;'><span style='background-color: #f8f9fa; border: 1px solid #ccc; padding: 5px 10px; font-family: monospace; font-size: 1.1em; border-radius: 4px; color: #d63384;'>$password_sementara</span></td>
                    </tr>
                </table>

                <hr style='border: 0; border-top: 1px solid #eee; margin: 20px 0;'>

                <p>
                    <em><strong>PERINGATAN:</strong> Sila tukar kata laluan anda serta-merta selepas log masuk pertama demi keselamatan akaun.</em><br>

                    <p>Sekian, terima kasih.</p>
                    
                    <p><strong>Bahagian Teknologi Maklumat (ITD),</strong><br>
                    <strong>Kementerian Kewangan Malaysia (MOF) </strong></p>
                </p>

                <p style='color: #6c757d; font-size: 12px; text-align: center; margin-top: 30px;'>
                    Emel ini dijana secara automatik oleh Sistem myBANTUAN, Kementerian Kewangan Malaysia.<br>
                    Dibangunkan oleh Bahagian Teknologi Maklumat (ITD), Kementerian Kewangan Malaysia.
                </p>
            </div>
        ";
        
        $mail->Body = $bodyContent;

        $mail->send();        
        return "BERJAYA";      
        
    } catch (Exception $e) { 
        return "GAGAL: " . $mail->ErrorInfo; 
    }
}
?>