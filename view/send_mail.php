<?php
require __DIR__ . '/../vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header('Content-Type: application/json');

$name    = trim($_POST['name'] ?? '');
$email   = trim($_POST['email'] ?? '');
$subject = trim($_POST['subject'] ?? '');
$message = trim($_POST['message'] ?? '');

if (!$name || !$email || !$subject || !$message) {
    echo json_encode(['status'=>'error','message'=>'Vui lòng điền đầy đủ thông tin.']);
    exit;
}

$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = 'yamyshop2323@gmail.com';
    $mail->Password   = 'kcgw aozk glrh rixd';
    $mail->SMTPSecure = 'tls';
    $mail->Port       = 587;

    $mail->setFrom('yamyshop2323@gmail.com', 'Website Contact');
    $mail->addAddress('recipient_email@gmail.com');

    $mail->isHTML(true);
    $mail->Subject = $subject;
    $mail->Body    = "<h3>Thông tin liên hệ từ website</h3>
                      <p><b>Tên:</b> $name</p>
                      <p><b>Email:</b> $email</p>
                      <p><b>Nội dung:</b> $message</p>";
    $mail->AltBody = "Tên: $name\nEmail: $email\nNội dung: $message";

    $mail->send();
    echo json_encode(['status'=>'success','message'=>'Gửi mail thành công, cảm ơn bạn đã liên hệ cho shop.']);
} catch (Exception $e) {
    echo json_encode(['status'=>'error','message'=>"Gửi mail thất bại: {$mail->ErrorInfo}"]);
}
