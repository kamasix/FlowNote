<?php
require_once 'config.php';
require_once 'profanity_filter.php';
header('Content-Type: application/json');
$response = ['success' => false, 'message' => ''];
try {
    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    switch ($action) {
        case 'register':
            handleRegister();
            break;
        case 'login':
            handleLogin();
            break;
        case 'logout':
            handleLogout();
            break;
        case 'check':
            handleCheckAuth();
            break;
        case 'update_profile':
            handleUpdateProfile();
            break;
        default:
            throw new Exception('Invalid action');
    }
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    echo json_encode($response);
}
function handleRegister() {
    global $response;
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    if (empty($username) || empty($email) || empty($password)) {
        throw new Exception('Wszystkie pola są wymagane');
    }
    validateTextContent($username, 'Nazwa użytkownika');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Nieprawidłowy adres email');
    }
    if (strlen($password) < 6) {
        throw new Exception('Hasło musi mieć minimum 6 znaków');
    }
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $stmt->bind_param("ss", $username, $email);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        throw new Exception('Użytkownik o tej nazwie lub emailu już istnieje');
    }
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $username, $email, $hashed_password);
    if ($stmt->execute()) {
        $user_id = $conn->insert_id;
        $_SESSION['user_id'] = $user_id;
        $_SESSION['username'] = $username;
        $response['success'] = true;
        $response['message'] = 'Rejestracja zakończona sukcesem';
        $response['user'] = [
            'id' => $user_id,
            'username' => $username,
            'email' => $email
        ];
    } else {
        throw new Exception('Błąd podczas rejestracji');
    }
    $stmt->close();
    $conn->close();
    echo json_encode($response);
}
function handleLogin() {
    global $response;
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if (empty($username) || empty($password)) {
        throw new Exception('Nazwa użytkownika i hasło są wymagane');
    }
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT id, username, email, password FROM users WHERE username = ? OR email = ?");
    $stmt->bind_param("ss", $username, $username);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 0) {
        throw new Exception('Nieprawidłowa nazwa użytkownika lub hasło');
    }
    $user = $result->fetch_assoc();
    if (!password_verify($password, $user['password'])) {
        throw new Exception('Nieprawidłowa nazwa użytkownika lub hasło');
    }
    $update_stmt = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
    $update_stmt->bind_param("i", $user['id']);
    $update_stmt->execute();
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $response['success'] = true;
    $response['message'] = 'Zalogowano pomyślnie';
    $response['user'] = [
        'id' => $user['id'],
        'username' => $user['username'],
        'email' => $user['email']
    ];
    $stmt->close();
    $conn->close();
    echo json_encode($response);
}
function handleLogout() {
    global $response;
    session_destroy();
    $response['success'] = true;
    $response['message'] = 'Wylogowano pomyślnie';
    echo json_encode($response);
}
function handleCheckAuth() {
    global $response;
    if (isLoggedIn()) {
        $conn = getDBConnection();
        $stmt = $conn->prepare("SELECT id, username, email, full_name, avatar_url, bio, theme_preference FROM users WHERE id = ?");
        $user_id = getUserId();
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            $response['success'] = true;
            $response['loggedIn'] = true;
            $response['user'] = $user;
        }
        $stmt->close();
        $conn->close();
    } else {
        $response['success'] = true;
        $response['loggedIn'] = false;
    }
    echo json_encode($response);
}
function handleUpdateProfile() {
    global $response;
    if (!isLoggedIn()) {
        throw new Exception('Unauthorized');
    }
    $user_id = getUserId();
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $theme = $_POST['theme_preference'] ?? 'system';
    $allowedThemes = ['system', 'light', 'dark'];
    if (!in_array($theme, $allowedThemes)) {
        $theme = 'system';
    }
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $current_password = $_POST['current_password'] ?? '';
    if (empty($username) || empty($email)) {
        throw new Exception('Username i email sa wymagane');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Nieprawidlowy email');
    }
    if (!empty($new_password) && $new_password !== $confirm_password) {
        throw new Exception('Hasla nie sa zgodne');
    }
    $conn = getDBConnection();
    $stmtCurrent = $conn->prepare("SELECT username, email, password, avatar_url FROM users WHERE id = ?");
    $stmtCurrent->bind_param("i", $user_id);
    $stmtCurrent->execute();
    $current = $stmtCurrent->get_result()->fetch_assoc();
    $stmtCurrent->close();
    $stmtCheck = $conn->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id <> ?");
    $stmtCheck->bind_param("ssi", $username, $email, $user_id);
    $stmtCheck->execute();
    if ($stmtCheck->get_result()->num_rows > 0) {
        throw new Exception('Uzytkownik o podanej nazwie lub emailu juz istnieje');
    }
    $stmtCheck->close();
    if (!empty($new_password)) {
        if (empty($current_password) || !password_verify($current_password, $current['password'])) {
            throw new Exception('Podaj poprawne aktualne haslo aby je zmienic');
        }
    }
    $avatar_path = $current['avatar_url'] ?? null;
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['avatar'];
        if ($file['size'] > MAX_FILE_SIZE) {
            throw new Exception('Awatar jest za duzy (limit 10MB)');
        }
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
        $detectedType = mime_content_type($file['tmp_name']);
        if (!in_array($detectedType, $allowedTypes)) {
            throw new Exception('Obslugujemy tylko PNG/JPG/GIF');
        }
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'avatar_' . $user_id . '_' . time() . '.' . $ext;
        $target = AVATAR_DIR . $filename;
        if (!move_uploaded_file($file['tmp_name'], $target)) {
            throw new Exception('Nie udalo sie zapisac awatara');
        }
        $avatar_path = 'uploads/avatars/' . $filename;
    }
    $fields = "username = ?, email = ?, full_name = ?, bio = ?, theme_preference = ?, updated_at = NOW()";
    $params = [$username, $email, $full_name, $bio, $theme];
    $types = "sssss";
    if (!empty($avatar_path)) {
        $fields .= ", avatar_url = ?";
        $types .= "s";
        $params[] = $avatar_path;
    }
    if (!empty($new_password)) {
        $fields .= ", password = ?";
        $types .= "s";
        $params[] = password_hash($new_password, PASSWORD_DEFAULT);
    }
    $params[] = $user_id;
    $types .= "i";
    $sql = "UPDATE users SET {$fields} WHERE id = ?";
    $stmtUpdate = $conn->prepare($sql);
    $stmtUpdate->bind_param($types, ...$params);
    if ($stmtUpdate->execute()) {
        $response['success'] = true;
        $response['message'] = 'Profil zaktualizowany';
        $response['user'] = [
            'id' => $user_id,
            'username' => $username,
            'email' => $email,
            'full_name' => $full_name,
            'bio' => $bio,
            'theme_preference' => $theme,
            'avatar_url' => $avatar_path
        ];
        $_SESSION['username'] = $username;
    } else {
        throw new Exception('Nie udalo sie zapisac zmian profilu');
    }
    $stmtUpdate->close();
    $conn->close();
    echo json_encode($response);
}
?>
