<?php
header('Content-Type: application/json');
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'mojabaza');
$response = array('success' => false, 'message' => '');
try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Nieprawidłowa metoda żądania');
    }
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $message = isset($_POST['message']) ? trim($_POST['message']) : '';
    if (empty($name) || empty($email) || empty($message)) {
        throw new Exception('Wszystkie pola są wymagane');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Nieprawidłowy adres email');
    }
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        throw new Exception('Błąd połączenia z bazą danych');
    }
    $conn->set_charset('utf8mb4');
    $stmt = $conn->prepare("INSERT INTO kontakt (name, email, message, created_at) VALUES (?, ?, ?, NOW())");
    $stmt->bind_param("sss", $name, $email, $message);
    if ($stmt->execute()) {
        $response['success'] = true;
        $response['message'] = 'Wiadomość została wysłana pomyślnie';
    } else {
        throw new Exception('Błąd podczas zapisywania wiadomości');
    }
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    $response['success'] = false;
    $response['message'] = $e->getMessage();
}
echo json_encode($response);
?>
