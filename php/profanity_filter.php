<?php
function containsProfanity($text) {
    $profanityList = [
        'kurwa', 'kurwy', 'kurwo', 'kurwie', 'kurwą',
        'chuj', 'chuja', 'chuju', 'chujem',
        'pierdol', 'pierdolić', 'pierdolę', 'pierdoli',
        'jebać', 'jebany', 'jebana', 'jebane',
        'suka', 'suki', 'suko', 'suką',
        'dziw', 'dziwka', 'dziwko',
        'pedał', 'pedal', 'pedała',
        'cipa', 'cipy', 'cipę', 'cipą',
        'pizda', 'pizdy', 'pizdę', 'pizdą',
        'gówno', 'gowno', 'gówna',
        'dupa', 'dupy', 'dupę', 'dupą',
        'fuck', 'shit', 'bitch', 'ass', 'asshole',
        'dick', 'cock', 'pussy', 'damn',
    ];
    $textLower = mb_strtolower($text, 'UTF-8');
    foreach ($profanityList as $word) {
        if (strpos($textLower, $word) !== false) {
            return true;
        }
    }
    return false;
}
function validateTextContent($text, $fieldName = 'Tekst') {
    if (containsProfanity($text)) {
        throw new Exception("$fieldName zawiera niedozwolone słowa. Proszę używać odpowiedniego języka.");
    }
    return true;
}
?>
