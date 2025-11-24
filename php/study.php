<?php
require_once 'config.php';
header('Content-Type: application/json');
requireLogin();
$response = ['success' => false, 'message' => ''];
try {
    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    switch ($action) {
        case 'get_flashcards':
            handleGetFlashcards();
            break;
        case 'get_quiz':
            handleGetQuiz();
            break;
        case 'submit_quiz':
            handleSubmitQuiz();
            break;
        case 'get_mindmap':
            handleGetMindmap();
            break;
        default:
            throw new Exception('Invalid action');
    }
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    echo json_encode($response);
}
function handleGetFlashcards() {
    global $response;
    $user_id = getUserId();
    $note_id = $_GET['note_id'] ?? 0;
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT id FROM notes WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $note_id, $user_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        throw new Exception('Notatka nie znaleziona');
    }
    $stmt2 = $conn->prepare("SELECT * FROM flashcards WHERE note_id = ? ORDER BY difficulty, RAND()");
    $stmt2->bind_param("i", $note_id);
    $stmt2->execute();
    $result = $stmt2->get_result();
    $flashcards = [];
    while ($row = $result->fetch_assoc()) {
        $flashcards[] = $row;
    }
    $response['success'] = true;
    $response['flashcards'] = $flashcards;
    $conn->close();
    echo json_encode($response);
}
function handleGetQuiz() {
    global $response;
    $user_id = getUserId();
    $quiz_id = $_GET['quiz_id'] ?? 0;
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT q.* FROM quizzes q JOIN notes n ON q.note_id = n.id WHERE q.id = ? AND n.user_id = ?");
    $stmt->bind_param("ii", $quiz_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 0) {
        throw new Exception('Quiz nie znaleziony');
    }
    $quiz = $result->fetch_assoc();
    $stmt2 = $conn->prepare("SELECT id, question, option_a, option_b, option_c, option_d FROM quiz_questions WHERE quiz_id = ?");
    $stmt2->bind_param("i", $quiz_id);
    $stmt2->execute();
    $questions_result = $stmt2->get_result();
    $questions = [];
    while ($row = $questions_result->fetch_assoc()) {
        $questions[] = $row;
    }
    $quiz['questions'] = $questions;
    $response['success'] = true;
    $response['quiz'] = $quiz;
    $conn->close();
    echo json_encode($response);
}
function handleSubmitQuiz() {
    global $response;
    $user_id = getUserId();
    $quiz_id = $_POST['quiz_id'] ?? 0;
    $answers = json_decode($_POST['answers'] ?? '{}', true);
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT id, correct_answer, explanation FROM quiz_questions WHERE quiz_id = ?");
    $stmt->bind_param("i", $quiz_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $score = 0;
    $total = 0;
    $results = [];
    while ($row = $result->fetch_assoc()) {
        $question_id = $row['id'];
        $correct = $row['correct_answer'];
        $user_answer = $answers[$question_id] ?? null;
        $is_correct = ($user_answer === $correct);
        if ($is_correct) {
            $score++;
        }
        $results[] = [
            'question_id' => $question_id,
            'user_answer' => $user_answer,
            'correct_answer' => $correct,
            'is_correct' => $is_correct,
            'explanation' => $row['explanation']
        ];
        $total++;
    }
    $stmt2 = $conn->prepare("INSERT INTO quiz_results (quiz_id, user_id, score, total_questions) VALUES (?, ?, ?, ?)");
    $stmt2->bind_param("iiii", $quiz_id, $user_id, $score, $total);
    $stmt2->execute();
    $response['success'] = true;
    $response['score'] = $score;
    $response['total'] = $total;
    $response['percentage'] = $total > 0 ? round(($score / $total) * 100, 2) : 0;
    $response['results'] = $results;
    $conn->close();
    echo json_encode($response);
}
function handleGetMindmap() {
    global $response;
    $user_id = getUserId();
    $note_id = $_GET['note_id'] ?? 0;
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT id FROM notes WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $note_id, $user_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        throw new Exception('Notatka nie znaleziona');
    }
    $stmt2 = $conn->prepare("SELECT map_data FROM mindmaps WHERE note_id = ? ORDER BY created_at DESC LIMIT 1");
    $stmt2->bind_param("i", $note_id);
    $stmt2->execute();
    $result = $stmt2->get_result();
    if ($result->num_rows === 0) {
        throw new Exception('Mapa myśli nie znaleziona');
    }
    $mindmap_data = $result->fetch_assoc()['map_data'];
    $response['success'] = true;
    $response['mindmap'] = json_decode($mindmap_data, true);
    $conn->close();
    echo json_encode($response);
}
?>
