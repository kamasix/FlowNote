<?php
require_once 'config.php';
class AIService {
    private $provider;
    private $apiKey;
    public function __construct() {
        $this->provider = AI_PROVIDER;
        if ($this->provider === 'huggingface') {
            $this->apiKey = '';
        } elseif ($this->provider === 'openai') {
            $this->apiKey = OPENAI_API_KEY;
        } else {
            $this->apiKey = GEMINI_API_KEY;
        }
    }
    public function generateSummary($text) {
        $prompt = "Stwórz zwięzłe streszczenie następującego tekstu w języku polskim. Powinno być klarowne i zawierać najważniejsze punkty:\n\n" . $text;
        return $this->callAPI($prompt);
    }
    public function generateFlashcards($text, $count = 10) {
        $prompt = "Na podstawie poniższego tekstu wygeneruj dokładnie {$count} fiszek do nauki. Każda fiszka powinna mieć pytanie i odpowiedź. Zwróć wynik w formacie JSON jako tablicę obiektów z polami 'question', 'answer', i 'difficulty' (easy/medium/hard):\n\n" . $text;
        $result = $this->callAPI($prompt);
        return $this->parseFlashcards($result);
    }
    public function generateQuiz($text, $questionCount = 5) {
        $prompt = "Stwórz quiz z {$questionCount} pytaniami wielokrotnego wyboru na podstawie poniższego tekstu. Każde pytanie powinno mieć 4 odpowiedzi (a, b, c, d) i jedną poprawną odpowiedź. Zwróć wynik w formacie JSON jako tablicę obiektów z polami: 'question', 'option_a', 'option_b', 'option_c', 'option_d', 'correct_answer' (a/b/c/d), 'explanation':\n\n" . $text;
        $result = $this->callAPI($prompt);
        return $this->parseQuiz($result);
    }
    public function generateMindMap($text) {
        $prompt = "Na podstawie poniższego tekstu stwórz strukturę mapy myśli. Zwróć wynik w formacie JSON z głównym tematem ('main') i gałęziami ('branches'), gdzie każda gałąź ma 'title' i może mieć pod-gałęzie ('children'):\n\n" . $text;
        $result = $this->callAPI($prompt);
        return $this->parseMindMap($result);
    }
    private function callAPI($prompt) {
        if ($this->provider === 'huggingface') {
            return $this->callHuggingFace($prompt);
        } elseif ($this->provider === 'openai') {
            return $this->callOpenAI($prompt);
        } else {
            return $this->callGemini($prompt);
        }
    }
    private function callHuggingFace($prompt) {
        $url = 'https:
        $data = [
            'inputs' => $prompt,
            'parameters' => [
                'max_new_tokens' => 2000,
                'temperature' => 0.7,
                'top_p' => 0.95,
                'return_full_text' => false
            ]
        ];
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $this->apiKey
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 60); 
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($httpCode !== 200) {
            if ($httpCode === 503) {
                sleep(3);
                return $this->callHuggingFace($prompt);
            }
            throw new Exception('Hugging Face API error: ' . $response);
        }
        $result = json_decode($response, true);
        if (isset($result[0]['generated_text'])) {
            return $result[0]['generated_text'];
        }
        return '';
    }
    private function callOpenAI($prompt) {
        $url = 'https:
        $data = [
            'model' => 'gpt-3.5-turbo',
            'messages' => [
                ['role' => 'user', 'content' => $prompt]
            ],
            'temperature' => 0.7,
            'max_tokens' => 2000
        ];
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $this->apiKey
        ]);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($httpCode !== 200) {
            throw new Exception('OpenAI API error: ' . $response);
        }
        $result = json_decode($response, true);
        return $result['choices'][0]['message']['content'] ?? '';
    }
    private function callGemini($prompt) {
        $url = 'https:
        $data = [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $prompt]
                    ]
                ]
            ]
        ];
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'X-goog-api-key: ' . $this->apiKey
        ]);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($httpCode !== 200) {
            throw new Exception('Gemini API error: ' . $response);
        }
        $result = json_decode($response, true);
        return $result['candidates'][0]['content']['parts'][0]['text'] ?? '';
    }
    private function parseFlashcards($jsonText) {
        $jsonText = preg_replace('/```json\s*(.*?)\s*```/s', '$1', $jsonText);
        $jsonText = preg_replace('/```\s*(.*?)\s*```/s', '$1', $jsonText);
        $flashcards = json_decode(trim($jsonText), true);
        if (!is_array($flashcards)) {
            $flashcards = [];
        }
        return $flashcards;
    }
    private function parseQuiz($jsonText) {
        $jsonText = preg_replace('/```json\s*(.*?)\s*```/s', '$1', $jsonText);
        $jsonText = preg_replace('/```\s*(.*?)\s*```/s', '$1', $jsonText);
        $questions = json_decode(trim($jsonText), true);
        if (!is_array($questions)) {
            $questions = [];
        }
        return $questions;
    }
    private function parseMindMap($jsonText) {
        $jsonText = preg_replace('/```json\s*(.*?)\s*```/s', '$1', $jsonText);
        $jsonText = preg_replace('/```\s*(.*?)\s*```/s', '$1', $jsonText);
        $mindmap = json_decode(trim($jsonText), true);
        if (!is_array($mindmap)) {
            $mindmap = ['main' => 'Mind Map', 'branches' => []];
        }
        return $mindmap;
    }
}
?>
