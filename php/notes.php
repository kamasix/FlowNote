<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Fatal error: ' . $error['message'],
            'file' => $error['file'],
            'line' => $error['line']
        ]);
        exit;
    }
});
require_once 'config.php';
require_once 'ai_service.php';
require_once 'profanity_filter.php';
header('Content-Type: application/json');
$response = ['success' => false, 'message' => ''];
function generateUUID() {
    return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
        mt_rand(0, 0xffff), mt_rand(0, 0xffff),
        mt_rand(0, 0xffff),
        mt_rand(0, 0x0fff) | 0x4000,
        mt_rand(0, 0x3fff) | 0x8000,
        mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
    );
}
try {
    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    $publicActions = ['public_get', 'public_list', 'get'];
    if (!in_array($action, $publicActions)) {
        requireLogin();
    }
    switch ($action) {
        case 'create':
            handleCreateNote();
            break;
        case 'list':
            handleListNotes();
            break;
        case 'get':
            handleGetNote();
            break;
        case 'update':
            handleUpdateNote();
            break;
        case 'delete':
            handleDeleteNote();
            break;
        case 'generate':
            handleGenerateContent();
            break;
        case 'share':
            handleShareNote(true);
            break;
        case 'unshare':
            handleShareNote(false);
            break;
        case 'public_get':
            handleGetPublicNote();
            break;
        case 'public_list':
            handleListPublicNotes();
            break;
        case 'shared_list':
            handleListSharedNotes();
            break;
        case 'add_shared':
            handleAddSharedNote();
            break;
        case 'remove_shared':
            handleRemoveSharedNote();
            break;
        default:
            throw new Exception('Invalid action');
    }
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    echo json_encode($response);
}
function handleCreateNote() {
    global $response;
    $user_id = getUserId();
    $title = trim($_POST['title'] ?? '');
    $content = $_POST['content'] ?? '';
    $content_type = $_POST['content_type'] ?? ($_POST['contentType'] ?? 'text');
    if (empty($title) || empty($content)) {
        throw new Exception('Tytuł i treść są wymagane');
    }
    validateTextContent($title, 'Tytuł');
    validateTextContent($content, 'Treść');
    $conn = getDBConnection();
    $file_path = null;
    $share_token = bin2hex(random_bytes(16));
    if ($content_type === 'pdf' && isset($_FILES['file'])) {
        $file = $_FILES['file'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('Błąd podczas uploadowania pliku');
        }
        if ($file['size'] > MAX_FILE_SIZE) {
            throw new Exception('Plik jest za duży (max 10MB)');
        }
        $filename = uniqid() . '_' . basename($file['name']);
        $file_path = 'uploads/' . $filename;
        $full_path = UPLOAD_DIR . $filename;
        if (!move_uploaded_file($file['tmp_name'], $full_path)) {
            throw new Exception('Nie udało się zapisać pliku');
        }
    }
    $is_public = 1; 
    $note_id = generateUUID();
    $stmt = $conn->prepare("INSERT INTO notes (id, user_id, title, original_content, content_type, file_path, is_public, share_token) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sissssis", $note_id, $user_id, $title, $content, $content_type, $file_path, $is_public, $share_token);
    if ($stmt->execute()) {
        $response['success'] = true;
        $response['message'] = 'Notatka utworzona pomyślnie';
        $response['note_id'] = $note_id;
    } else {
        throw new Exception('Błąd podczas tworzenia notatki');
    }
    $stmt->close();
    $conn->close();
    echo json_encode($response);
}
function handleListNotes() {
    global $response;
    $user_id = getUserId();
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT id, title, content_type, created_at, is_public, share_token FROM notes WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $notes = [];
    while ($row = $result->fetch_assoc()) {
        $row['share_url'] = buildShareUrl($row['id'], $row['share_token']);
        $notes[] = $row;
    }
    $response['success'] = true;
    $response['notes'] = $notes;
    $stmt->close();
    $conn->close();
    echo json_encode($response);
}
function handleGetNote() {
    global $response;
    try {
        $user_id = getUserId() ?? 0; 
        $note_id = $_GET['note_id'] ?? '';
        if (empty($note_id)) {
            throw new Exception('Note ID is required');
        }
        $conn = getDBConnection();
        $stmt = $conn->prepare("SELECT n.*, u.username FROM notes n JOIN users u ON n.user_id = u.id WHERE n.id = ? AND (n.user_id = ? OR n.is_public = 1)");
        if (!$stmt) {
            throw new Exception('Database prepare failed: ' . $conn->error);
        }
        $stmt->bind_param("si", $note_id, $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows === 0) {
            throw new Exception('Notatka nie znaleziona');
        }
        $note = $result->fetch_assoc();
        $note['owner_username'] = $note['username'];
        $note['share_url'] = buildShareUrl($note_id, $note['share_token'] ?? null);
        $stmt->close();
        $stmt2 = $conn->prepare("SELECT summary_text FROM summaries WHERE note_id = ?");
        if ($stmt2) {
            $stmt2->bind_param("s", $note_id);
            $stmt2->execute();
            $summary_result = $stmt2->get_result();
            $note['summary'] = $summary_result->num_rows > 0 ? $summary_result->fetch_assoc()['summary_text'] : null;
            $stmt2->close();
        } else {
            $note['summary'] = null;
        }
        $stmt3 = $conn->prepare("SELECT question, answer FROM flashcards WHERE note_id = ?");
        if ($stmt3) {
            $stmt3->bind_param("s", $note_id);
            $stmt3->execute();
            $flashcards_result = $stmt3->get_result();
            $flashcards = [];
            while ($row = $flashcards_result->fetch_assoc()) {
                $flashcards[] = $row;
            }
            $note['flashcards'] = count($flashcards) > 0 ? $flashcards : null;
            $stmt3->close();
        } else {
            $note['flashcards'] = null;
        }
        $stmt4 = $conn->prepare("SELECT id FROM quizzes WHERE note_id = ? ORDER BY created_at DESC LIMIT 1");
        if ($stmt4) {
            $stmt4->bind_param("s", $note_id);
            $stmt4->execute();
            $quiz_result = $stmt4->get_result();
            $note['quiz_id'] = $quiz_result->num_rows > 0 ? $quiz_result->fetch_assoc()['id'] : null;
            $stmt4->close();
        } else {
            $note['quiz_id'] = null;
        }
        $stmt5 = $conn->prepare("SELECT mindmap_data FROM mindmaps WHERE note_id = ?");
        if ($stmt5) {
            $stmt5->bind_param("s", $note_id);
            $stmt5->execute();
            $mindmap_result = $stmt5->get_result();
            $note['mindmap'] = $mindmap_result->num_rows > 0 ? $mindmap_result->fetch_assoc()['mindmap_data'] : null;
            $stmt5->close();
        } else {
            $note['mindmap'] = null;
        }
        $response['success'] = true;
        $response['note'] = $note;
        $conn->close();
        echo json_encode($response);
    } catch (Exception $e) {
        $response['success'] = false;
        $response['message'] = $e->getMessage();
        $response['error_detail'] = $e->getTraceAsString();
        echo json_encode($response);
    }
}
function handleUpdateNote() {
    global $response;
    $user_id = getUserId();
    $note_id = trim($_POST['note_id'] ?? '');
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    if (empty($note_id) || empty($title) || empty($content)) {
        throw new Exception('Brak wymaganych danych');
    }
    $conn = getDBConnection();
    $stmt = $conn->prepare("UPDATE notes SET title = ?, original_content = ?, updated_at = NOW() WHERE id = ? AND user_id = ?");
    $stmt->bind_param("sssi", $title, $content, $note_id, $user_id);
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        $response['success'] = true;
        $response['message'] = 'Notatka zaktualizowana pomyślnie';
    } else {
        throw new Exception('Nie udało się zaktualizować notatki lub nie masz uprawnień');
    }
    $stmt->close();
    $conn->close();
    echo json_encode($response);
}
function handleDeleteNote() {
    global $response;
    try {
        $user_id = getUserId();
        $note_id = trim($_POST['note_id'] ?? '');
        if (empty($note_id)) {
            throw new Exception('Brak ID notatki');
        }
        $conn = getDBConnection();
        $stmt = $conn->prepare("DELETE FROM summaries WHERE note_id = ?");
        $stmt->bind_param("s", $note_id);
        $stmt->execute();
        $stmt->close();
        $stmt = $conn->prepare("DELETE FROM flashcards WHERE note_id = ?");
        $stmt->bind_param("s", $note_id);
        $stmt->execute();
        $stmt->close();
        $stmt = $conn->prepare("DELETE FROM quizzes WHERE note_id = ?");
        $stmt->bind_param("s", $note_id);
        $stmt->execute();
        $stmt->close();
        $stmt = $conn->prepare("DELETE FROM mindmaps WHERE note_id = ?");
        $stmt->bind_param("s", $note_id);
        $stmt->execute();
        $stmt->close();
        $stmt = $conn->prepare("DELETE FROM shared_notes WHERE note_id = ?");
        $stmt->bind_param("s", $note_id);
        $stmt->execute();
        $stmt->close();
        $stmt = $conn->prepare("DELETE FROM notes WHERE id = ? AND user_id = ?");
        $stmt->bind_param("si", $note_id, $user_id);
        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Notatka usunięta pomyślnie';
        } else {
            throw new Exception('Błąd podczas usuwania notatki: ' . $stmt->error);
        }
        $stmt->close();
        $conn->close();
    } catch (Exception $e) {
        $response['success'] = false;
        $response['message'] = $e->getMessage();
        error_log('Delete note error: ' . $e->getMessage());
    }
    echo json_encode($response);
}
function handleGenerateContent() {
    global $response;
    $user_id = getUserId();
    $note_id = $_POST['note_id'] ?? '';
    $type = $_POST['type'] ?? ''; 
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT original_content FROM notes WHERE id = ? AND user_id = ?");
    $stmt->bind_param("si", $note_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 0) {
        throw new Exception('Notatka nie znaleziona');
    }
    $note = $result->fetch_assoc();
    $content = $note['original_content'];
    $ai = new AIService();
    switch ($type) {
        case 'summary':
            $summary = $ai->generateSummary($content);
            $word_count = str_word_count($summary);
            $stmt2 = $conn->prepare("INSERT INTO summaries (note_id, summary_text, word_count) VALUES (?, ?, ?)");
            $stmt2->bind_param("ssi", $note_id, $summary, $word_count);
            $stmt2->execute();
            $response['summary'] = $summary;
            break;
        case 'flashcards':
            $flashcards = $ai->generateFlashcards($content);
            foreach ($flashcards as $card) {
                $stmt2 = $conn->prepare("INSERT INTO flashcards (note_id, question, answer, difficulty) VALUES (?, ?, ?, ?)");
                $difficulty = $card['difficulty'] ?? 'medium';
                $stmt2->bind_param("ssss", $note_id, $card['question'], $card['answer'], $difficulty);
                $stmt2->execute();
            }
            $response['flashcards'] = $flashcards;
            break;
        case 'quiz':
            $questions = $ai->generateQuiz($content);
            $stmt2 = $conn->prepare("INSERT INTO quizzes (note_id, title) VALUES (?, ?)");
            $quiz_title = "Quiz - " . date('Y-m-d H:i');
            $stmt2->bind_param("ss", $note_id, $quiz_title);
            $stmt2->execute();
            $quiz_id = $conn->insert_id;
            foreach ($questions as $q) {
                $stmt3 = $conn->prepare("INSERT INTO quiz_questions (quiz_id, question, option_a, option_b, option_c, option_d, correct_answer, explanation) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt3->bind_param("isssssss", $quiz_id, $q['question'], $q['option_a'], $q['option_b'], $q['option_c'], $q['option_d'], $q['correct_answer'], $q['explanation']);
                $stmt3->execute();
            }
            $response['quiz_id'] = $quiz_id;
            $response['questions'] = $questions;
            break;
        case 'mindmap':
            $mindmap = $ai->generateMindMap($content);
            $mindmap_json = json_encode($mindmap);
            $stmt2 = $conn->prepare("INSERT INTO mindmaps (note_id, map_data) VALUES (?, ?)");
            $stmt2->bind_param("ss", $note_id, $mindmap_json);
            $stmt2->execute();
            $response['mindmap'] = $mindmap;
            break;
        default:
            throw new Exception('Nieprawidłowy typ generowania');
    }
    $response['success'] = true;
    $response['message'] = 'Zawartość wygenerowana pomyślnie';
    $conn->close();
    echo json_encode($response);
}
function handleShareNote($makePublic = true) {
    global $response;
    $user_id = getUserId();
    $note_id = $_POST['note_id'] ?? '';
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT id FROM notes WHERE id = ? AND user_id = ?");
    $stmt->bind_param("si", $note_id, $user_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        throw new Exception('Notatka nie znaleziona lub brak uprawnien');
    }
    $stmt->close();
    if ($makePublic) {
        $share_token = bin2hex(random_bytes(8));
        $shared_at = date('Y-m-d H:i:s');
        $update = $conn->prepare("UPDATE notes SET is_public = 1, share_token = ?, shared_at = ? WHERE id = ? AND user_id = ?");
        $update->bind_param("sssi", $share_token, $shared_at, $note_id, $user_id);
    } else {
        $null = null;
        $update = $conn->prepare("UPDATE notes SET is_public = 0, share_token = ?, shared_at = ? WHERE id = ? AND user_id = ?");
        $update->bind_param("sssi", $null, $null, $note_id, $user_id);
        $share_token = null;
    }
    if ($update->execute()) {
        $response['success'] = true;
        $response['is_public'] = $makePublic;
        $response['share_url'] = $makePublic ? buildShareUrl($note_id, $share_token) : null;
    } else {
        throw new Exception('Nie udalo sie zaktualizowac udostepnienia');
    }
    $update->close();
    $conn->close();
    echo json_encode($response);
}
function handleGetPublicNote() {
    global $response;
    $note_id = $_GET['note_id'] ?? '';
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT n.*, u.username FROM notes n JOIN users u ON n.user_id = u.id WHERE n.id = ? AND n.is_public = 1");
    $stmt->bind_param("s", $note_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 0) {
        throw new Exception('Notatka publiczna nie znaleziona');
    }
    $note = $result->fetch_assoc();
    $note['owner_username'] = $note['username'];
    $note['share_url'] = buildShareUrl($note_id, $note['share_token']);
    $stmt->close();
    $stmt2 = $conn->prepare("SELECT summary_text FROM summaries WHERE note_id = ?");
    if ($stmt2) {
        $stmt2->bind_param("s", $note_id);
        $stmt2->execute();
        $summary_result = $stmt2->get_result();
        $note['summary'] = $summary_result->num_rows > 0 ? $summary_result->fetch_assoc()['summary_text'] : null;
        $stmt2->close();
    } else {
        $note['summary'] = null;
    }
    $stmt3 = $conn->prepare("SELECT question, answer FROM flashcards WHERE note_id = ?");
    if ($stmt3) {
        $stmt3->bind_param("s", $note_id);
        $stmt3->execute();
        $flashcards_result = $stmt3->get_result();
        $flashcards = [];
        while ($row = $flashcards_result->fetch_assoc()) {
            $flashcards[] = $row;
        }
        $note['flashcards'] = count($flashcards) > 0 ? $flashcards : null;
        $stmt3->close();
    } else {
        $note['flashcards'] = null;
    }
    $stmt4 = $conn->prepare("SELECT id FROM quizzes WHERE note_id = ? ORDER BY created_at DESC LIMIT 1");
    if ($stmt4) {
        $stmt4->bind_param("s", $note_id);
        $stmt4->execute();
        $quiz_result = $stmt4->get_result();
        $note['quiz_id'] = $quiz_result->num_rows > 0 ? $quiz_result->fetch_assoc()['id'] : null;
        $stmt4->close();
    } else {
        $note['quiz_id'] = null;
    }
    $stmt5 = $conn->prepare("SELECT mindmap_data FROM mindmaps WHERE note_id = ?");
    if ($stmt5) {
        $stmt5->bind_param("s", $note_id);
        $stmt5->execute();
        $mindmap_result = $stmt5->get_result();
        $note['mindmap'] = $mindmap_result->num_rows > 0 ? $mindmap_result->fetch_assoc()['mindmap_data'] : null;
        $stmt5->close();
    } else {
        $note['mindmap'] = null;
    }
    $response['success'] = true;
    $response['note'] = $note;
    $conn->close();
    echo json_encode($response);
}
function handleListPublicNotes() {
    global $response;
    $limit = intval($_GET['limit'] ?? 12);
    $limit = max(1, min($limit, 50));
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT n.id, n.title, n.content_type, n.created_at, n.shared_at, n.share_token, u.username FROM notes n JOIN users u ON n.user_id = u.id WHERE n.is_public = 1 ORDER BY COALESCE(n.shared_at, n.created_at) DESC LIMIT ?");
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    $notes = [];
    while ($row = $result->fetch_assoc()) {
        $row['share_url'] = buildShareUrl($row['id'], $row['share_token'] ?? null);
        $notes[] = $row;
    }
    $response['success'] = true;
    $response['notes'] = $notes;
    $stmt->close();
    $conn->close();
    echo json_encode($response);
}
function handleListSharedNotes() {
    global $response;
    $user_id = getUserId();
    $conn = getDBConnection();
    $stmt = $conn->prepare("
        SELECT n.id, n.title, n.content_type, n.created_at, n.share_token 
        FROM shared_notes sn
        JOIN notes n ON sn.note_id = n.id
        WHERE sn.user_id = ?
        ORDER BY sn.added_at DESC
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $notes = [];
    while ($row = $result->fetch_assoc()) {
        $notes[] = $row;
    }
    $response['success'] = true;
    $response['notes'] = $notes;
    $stmt->close();
    $conn->close();
    echo json_encode($response);
}
function handleAddSharedNote() {
    global $response;
    $user_id = getUserId();
    $note_id = trim($_POST['note_id'] ?? '');
    if (empty($note_id)) {
        throw new Exception('Nieprawidłowe ID notatki');
    }
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT id FROM notes WHERE id = ? AND is_public = 1");
    $stmt->bind_param("s", $note_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 0) {
        throw new Exception('Notatka nie istnieje lub nie jest publiczna');
    }
    $stmt2 = $conn->prepare("SELECT id FROM shared_notes WHERE user_id = ? AND note_id = ?");
    $stmt2->bind_param("is", $user_id, $note_id);
    $stmt2->execute();
    if ($stmt2->get_result()->num_rows > 0) {
        throw new Exception('Ta notatka została już dodana do Twojej listy');
    }
    $stmt3 = $conn->prepare("INSERT INTO shared_notes (user_id, note_id) VALUES (?, ?)");
    $stmt3->bind_param("is", $user_id, $note_id);
    if ($stmt3->execute()) {
        $response['success'] = true;
        $response['message'] = 'Notatka dodana pomyślnie';
    } else {
        throw new Exception('Nie udało się dodać notatki');
    }
    $conn->close();
    echo json_encode($response);
}
function handleRemoveSharedNote() {
    global $response;
    $user_id = getUserId();
    $note_id = trim($_POST['note_id'] ?? '');
    $conn = getDBConnection();
    $stmt = $conn->prepare("DELETE FROM shared_notes WHERE user_id = ? AND note_id = ?");
    $stmt->bind_param("is", $user_id, $note_id);
    if ($stmt->execute()) {
        $response['success'] = true;
        $response['message'] = 'Notatka usunięta z listy';
    } else {
        throw new Exception('Nie udało się usunąć notatki z listy');
    }
    $conn->close();
    echo json_encode($response);
}
function buildShareUrl($noteId, $token = null) {
    $path = 'note.html?id=' . $noteId;
    if (!empty($token)) {
        $path .= '&share=' . $token;
    }
    return $path;
}
?>
