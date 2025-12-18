<?php
// sendemail.php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// 1. Load Dependencies
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';
require_once 'db_connect.php'; 

// --- CONFIGURATION ---
$wa_apikey = '5428761'; 
$owner_phone = '60175001878'; 
$uploadDir = 'uploads/'; 
// --- END CONFIGURATION ---

// Ensure upload directory exists
if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    try {
        // =================================================================
        // PART 1: GATHER DATA
        // =================================================================
        $organizer = $_POST['organizer'] ?? '-';
        $contact   = $_POST['contactPerson'] ?? '-';
        $phone     = $_POST['phone'] ?? '-';
        $email     = $_POST['email'] ?? '-';
        $date_time = $_POST['dateTime'] ?? date('Y-m-d H:i:s');
        $remark    = $_POST['remark'] ?? '';

        // Ticket Counts
        $c_m_1 = (int)($_POST['child_my_1to5'] ?? 0);
        $c_m_5 = (int)($_POST['child_my_above5'] ?? 0);
        $c_f_1 = (int)($_POST['child_foreign_1to5'] ?? 0);
        $c_f_5 = (int)($_POST['child_foreign_above5'] ?? 0);
        $a_m   = (int)($_POST['adult_my'] ?? 0);
        $a_f   = (int)($_POST['adult_foreign'] ?? 0);
        $o_m   = (int)($_POST['oku_my'] ?? 0);
        $o_f   = (int)($_POST['oku_foreign'] ?? 0);
        
        $guide_count = (int)($_POST['guide_count'] ?? 0);
        $subtotal    = (float)($_POST['total_amount'] ?? 0.00);

        // Determine Status Strings (Yes/No)
        $tourGuideStatus = ($guide_count > 0) ? "Yes ($guide_count)" : "No";
        $okuStatus = ($o_m > 0 || $o_f > 0) ? "Yes" : "No";

        // =================================================================
        // PART 2: HANDLE FILE UPLOADS
        // =================================================================
        $guide_file_path = null;
        if (!empty($_FILES['guide_file']['name'])) {
            $fileName = time() . '_guide_' . basename($_FILES['guide_file']['name']);
            $targetPath = $uploadDir . $fileName;
            if (move_uploaded_file($_FILES['guide_file']['tmp_name'], $targetPath)) {
                $guide_file_path = $targetPath;
            }
        }

        $oku_file_path = null;
        if (!empty($_FILES['oku_file']['name'])) {
            $fileName = time() . '_oku_' . basename($_FILES['oku_file']['name']);
            $targetPath = $uploadDir . $fileName;
            if (move_uploaded_file($_FILES['oku_file']['tmp_name'], $targetPath)) {
                $oku_file_path = $targetPath;
            }
        }

        // =================================================================
        // PART 3: SAVE TO DATABASE
        // =================================================================
        $sql = "INSERT INTO bookings (
            organizer, contact_person, phone, email, date_time, 
            child_my_1to5, child_my_above5, child_foreign_1to5, child_foreign_above5,
            adult_my, adult_foreign, oku_my, oku_foreign,
            guide_count, guide_file_path, oku_file_path,
            remark, subtotal_amount, final_price, status
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending')";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $organizer, $contact, $phone, $email, $date_time,
            $c_m_1, $c_m_5, $c_f_1, $c_f_5,
            $a_m, $a_f, $o_m, $o_f,
            $guide_count, $guide_file_path, $oku_file_path,
            $remark, $subtotal, $subtotal
        ]);
        
        $booking_id = $pdo->lastInsertId();

        // =================================================================
        // PART 4: BUILD DYNAMIC CONTENT (Hide 0 values)
        // =================================================================
        
        // Define all possible ticket types and their counts/labels
        $items = [
            ['label' => 'Adult (MY)',        'value' => $a_m],
            ['label' => 'Child 1-5y (MY)',   'value' => $c_m_1],
            ['label' => 'Child >5y (MY)',    'value' => $c_m_5],
            ['label' => 'OKU (MY)',          'value' => $o_m],
            ['label' => 'Adult (Foreign)',   'value' => $a_f],
            ['label' => 'Child 1-5y (For)',  'value' => $c_f_1],
            ['label' => 'Child >5y (For)',   'value' => $c_f_5],
            ['label' => 'OKU (Foreign)',     'value' => $o_f]
        ];

        // --- A. Build Email Rows ---
        $emailRows = "";
        foreach ($items as $item) {
            if ($item['value'] > 0) {
                $emailRows .= "<tr><td><strong>{$item['label']}</strong></td><td>{$item['value']}</td></tr>";
            }
        }

        // --- B. Build WhatsApp Lines ---
        $waLines = "";
        // Helper to add section headers if needed, or just list non-zero items
        $hasMy = ($a_m + $c_m_1 + $c_m_5 + $o_m) > 0;
        $hasFor = ($a_f + $c_f_1 + $c_f_5 + $o_f) > 0;

        if ($hasMy) {
            $waLines .= "*--- MyKad Holder ---*\n";
            if ($a_m > 0)   $waLines .= "Adult: $a_m\n";
            if ($c_m_1 > 0) $waLines .= "Child 1-5y: $c_m_1\n";
            if ($c_m_5 > 0) $waLines .= "Child >5y: $c_m_5\n";
            if ($o_m > 0)   $waLines .= "OKU: $o_m\n";
        }

        if ($hasFor) {
            $waLines .= "*--- Non-MyKad Holder ---*\n";
            if ($a_f > 0)   $waLines .= "Adult: $a_f\n";
            if ($c_f_1 > 0) $waLines .= "Child 1-5y: $c_f_1\n";
            if ($c_f_5 > 0) $waLines .= "Child >5y: $c_f_5\n";
            if ($o_f > 0)   $waLines .= "OKU: $o_f\n";
        }

        // =================================================================
        // PART 5: SEND EMAIL
        // =================================================================
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'holkson.work@gmail.com'; 
        $mail->Password   = 'zexk kfid mtnf qxgg'; 
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = 465;

        $mail->setFrom('holkson.work@gmail.com', 'Funtasy House Booking');
        $mail->addAddress('holkson.work@gmail.com'); 
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $mail->addAddress($email);
        }

        $mail->Subject = "New Booking Received (#$booking_id)";

        // HTML Body
        $body = "
        <h2 style='font-family:Arial, sans-serif;'>New Booking Received (#$booking_id)</h2>
        <table border='1' cellpadding='8' cellspacing='0' style='border-collapse:collapse; width:100%; font-family: Arial, sans-serif; font-size: 14px; border-color: #cccccc;'>
            <tr style='background-color:#f0f0f0;'>
                <th style='text-align:left; width: 40%;'>Field</th>
                <th style='text-align:left;'>Value</th>
            </tr>
            <tr><td><strong>Organizer</strong></td><td>" . htmlspecialchars($organizer) . "</td></tr>
            <tr><td><strong>Contact Person</strong></td><td>" . htmlspecialchars($contact) . "</td></tr>
            <tr><td><strong>Phone</strong></td><td>" . htmlspecialchars($phone) . "</td></tr>
            <tr><td><strong>Email</strong></td><td><a href='mailto:" . htmlspecialchars($email) . "'>" . htmlspecialchars($email) . "</a></td></tr>
            <tr><td><strong>Date/Time</strong></td><td>" . htmlspecialchars($date_time) . "</td></tr>
            
            " . $emailRows . "
            
            <tr><td><strong>Tour Guide?</strong></td><td>$tourGuideStatus</td></tr>
            <tr><td><strong>Any OKU?</strong></td><td>$okuStatus</td></tr>
            <tr><td><strong>Remarks</strong></td><td>" . nl2br(htmlspecialchars($remark)) . "</td></tr>
            
            <tr style='background-color:#e8f5e9;'>
                <td><strong>TOTAL AMOUNT</strong></td>
                <td><strong>RM " . number_format($subtotal, 2) . "</strong></td>
            </tr>
        </table>
        <p style='font-family:Arial, sans-serif; font-size:12px; color:#666;'>Arlene Terrace Booking System</p>";

        // Attach Files
        if($guide_file_path && file_exists($guide_file_path)) {
            $mail->addAttachment($guide_file_path, 'TourGuide_License');
        }
        if($oku_file_path && file_exists($oku_file_path)) {
            $mail->addAttachment($oku_file_path, 'OKU_Card_Proof');
        }

        $mail->Body = $body;
        $mail->isHTML(true);
        $mail->send();

        // =================================================================
        // PART 6: SEND WHATSAPP
        // =================================================================
        $wa_message = "*New Booking #$booking_id*\n";
        $wa_message .= "------------------\n";
        $wa_message .= "*Name*: $organizer\n";
        $wa_message .= "*Contact*: $contact ($phone)\n";
        $wa_message .= "*Date*: $date_time\n";
        $wa_message .= "------------------\n";
        $wa_message .= $waLines; // Only non-zero lines
        $wa_message .= "------------------\n";
        if ($guide_count > 0) $wa_message .= "*Tour Guide*: Yes ($guide_count pax)\n";
        if ($remark) $wa_message .= "*Remark*: $remark\n";
        $wa_message .= "*TOTAL*: RM" . number_format($subtotal, 2);

        sendWhatsappCurl($owner_phone, $wa_message, $wa_apikey);

        echo "success";

    } catch (Exception $e) {
        echo "Mailer Error: " . $mail->ErrorInfo;
    } catch (PDOException $e) {
        echo "DB Error: " . $e->getMessage();
    }
}

// Helper Function
function sendWhatsappCurl($phone, $message, $apikey) {
    $encodedMessage = urlencode($message);
    $url = "https://api.callmebot.com/whatsapp.php?phone=$phone&text=$encodedMessage&apikey=$apikey";
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); 
    $result = curl_exec($ch);
    curl_close($ch);
    return $result;
}
?>