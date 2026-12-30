<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fp_json_response(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$raw  = file_get_contents('php://input');
$data = json_decode($raw ?: '', true);
if (!is_array($data)) {
    $data = $_POST;
}

$type    = (string) ($data['enquiry_type'] ?? 'contact');
$name    = trim((string) ($data['name'] ?? ''));
$email   = strtolower(trim((string) ($data['email'] ?? '')));
$phone   = trim((string) ($data['phone'] ?? ''));
$subject = trim((string) ($data['subject'] ?? 'Website Contact Enquiry'));
$message = trim((string) ($data['message'] ?? ''));

if (!in_array($type, ['contact', 'newsletter', 'general'], true)) {
    $type = 'contact';
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fp_json_response(['ok' => false, 'error' => 'Please enter a valid email address.'], 422);
}

if ($type === 'contact' && $message === '') {
    fp_json_response(['ok' => false, 'error' => 'Please enter your message.'], 422);
}

$pdo = fp_get_pdo();
$stmt = $pdo->prepare('INSERT INTO enquiries (enquiry_type, name, email, phone, subject, message, status) VALUES (?, ?, ?, ?, ?, ?, ?)');
$stmt->execute([$type, $name, $email, $phone, $subject, $message, 'new']);

fp_json_response([
    'ok'      => true,
    'message' => $type === 'newsletter'
        ? 'Thank you for subscribing to FORCEPRIDE updates.'
        : 'Thank you! Your message has been received by FORCEPRIDE.',
]);
