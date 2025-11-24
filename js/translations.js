const translations = {
    pl: {
        'dashboard': 'Panel',
        'logout': 'Wyloguj',
        'profile': 'Profil',
        'my_notes': 'Moje notatki',
        'shared_notes': 'Udostępnione mi',
        'public_notes': 'Publiczne notatki',
        'create_note': 'Utwórz notatkę',
        'add_shared': 'Dodaj udostępnioną',
        'search': 'Szukaj...',
        'no_notes': 'Brak notatek',
        'edit': 'Edytuj',
        'delete': 'Usuń',
        'share': 'Udostępnij',
        'stop_sharing': 'Przestań udostępniać',
        'copy_link': 'Kopiuj link',
        'public': 'Publiczna',
        'private': 'Prywatna',
        'note': 'NOTATKA',
        'original_content': 'Oryginalna treść',
        'loading': 'Ładowanie...',
        'note_unavailable': 'Notatka niedostępna',
        'note_not_public': 'Notatka nie jest publiczna albo nie istnieje.',
        'author': 'Autor',
        'ai': 'AI',
        'generate_materials': 'Generuj materiały',
        'summary': 'Streszczenie',
        'flashcards': 'Fiszki',
        'quiz': 'Quiz',
        'mindmap': 'Mapa myśli',
        'flashcard': 'FISZKA',
        'show_answer': 'Pokaż odpowiedź',
        'next': 'Następna',
        'previous': 'Poprzednia',
        'submit_quiz': 'Wyślij odpowiedzi',
        'your_score': 'Twój wynik',
        'correct': 'Poprawne',
        'incorrect': 'Niepoprawne',
        'login': 'Zaloguj się',
        'register': 'Zarejestruj',
        'username': 'Nazwa użytkownika',
        'password': 'Hasło',
        'email': 'Email',
        'already_have_account': 'Masz już konto?',
        'no_account': 'Nie masz konta?',
        'confirm': 'Potwierdź',
        'cancel': 'Anuluj',
        'ok': 'OK',
        'yes': 'Tak',
        'no': 'Nie',
        'delete_note': 'Usuń notatkę',
        'delete_confirm': 'Czy na pewno chcesz usunąć tę notatkę? Tej operacji nie można cofnąć.',
        'remove_shared': 'Usuń z listy',
        'remove_shared_confirm': 'Usunąć tę notatkę z Twojej listy?',
        'edited': 'Edytowano',
        'confirm_changes': 'Czy chcesz potwierdzić zmiany?',
        'copied': 'Skopiowano',
        'link': 'Link',
        'error': 'Błąd',
        'success': 'Sukces',
        'note_updated': 'Notatka została zaktualizowana',
        'title': 'Tytuł',
        'content': 'Treść',
        'content_type': 'Typ treści',
        'text': 'Tekst',
        'pdf': 'PDF',
        'save': 'Zapisz',
        'theme_toggle': 'Zmień motyw',
        'dark_mode': 'Tryb ciemny',
        'light_mode': 'Tryb jasny'
    },
    en: {
        'dashboard': 'Dashboard',
        'logout': 'Logout',
        'profile': 'Profile',
        'my_notes': 'My Notes',
        'shared_notes': 'Shared with me',
        'public_notes': 'Public Notes',
        'create_note': 'Create Note',
        'add_shared': 'Add Shared',
        'search': 'Search...',
        'no_notes': 'No notes',
        'edit': 'Edit',
        'delete': 'Delete',
        'share': 'Share',
        'stop_sharing': 'Stop sharing',
        'copy_link': 'Copy link',
        'public': 'Public',
        'private': 'Private',
        'note': 'NOTE',
        'original_content': 'Original Content',
        'loading': 'Loading...',
        'note_unavailable': 'Note unavailable',
        'note_not_public': 'Note is not public or does not exist.',
        'author': 'Author',
        'ai': 'AI',
        'generate_materials': 'Generate Materials',
        'summary': 'Summary',
        'flashcards': 'Flashcards',
        'quiz': 'Quiz',
        'mindmap': 'Mind Map',
        'flashcard': 'FLASHCARD',
        'show_answer': 'Show Answer',
        'next': 'Next',
        'previous': 'Previous',
        'submit_quiz': 'Submit Answers',
        'your_score': 'Your Score',
        'correct': 'Correct',
        'incorrect': 'Incorrect',
        'login': 'Login',
        'register': 'Register',
        'username': 'Username',
        'password': 'Password',
        'email': 'Email',
        'already_have_account': 'Already have an account?',
        'no_account': 'Don\'t have an account?',
        'confirm': 'Confirm',
        'cancel': 'Cancel',
        'ok': 'OK',
        'yes': 'Yes',
        'no': 'No',
        'delete_note': 'Delete Note',
        'delete_confirm': 'Are you sure you want to delete this note? This action cannot be undone.',
        'remove_shared': 'Remove from list',
        'remove_shared_confirm': 'Remove this note from your list?',
        'edited': 'Edited',
        'confirm_changes': 'Do you want to confirm changes?',
        'copied': 'Copied',
        'link': 'Link',
        'error': 'Error',
        'success': 'Success',
        'note_updated': 'Note has been updated',
        'title': 'Title',
        'content': 'Content',
        'content_type': 'Content Type',
        'text': 'Text',
        'pdf': 'PDF',
        'save': 'Save',
        'theme_toggle': 'Toggle theme',
        'dark_mode': 'Dark mode',
        'light_mode': 'Light mode'
    }
};
function getCurrentLanguage() {
    const browserLang = navigator.language.split('-')[0];
    return translations[browserLang] ? browserLang : 'pl';
}
function setLanguage(lang) {
    if (!translations[lang]) {
        lang = 'pl';
    }
    updatePageLanguage();
}
function t(key) {
    const lang = getCurrentLanguage();
    return translations[lang][key] || key;
}
function updatePageLanguage() {
    const lang = getCurrentLanguage();
    document.documentElement.setAttribute('lang', lang);
    document.querySelectorAll('[data-i18n]').forEach(el => {
        const key = el.getAttribute('data-i18n');
        const translation = translations[lang][key];
        if (translation) {
            if (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA') {
                el.placeholder = translation;
            } else {
                el.textContent = translation;
            }
        }
    });
    document.querySelectorAll('[data-i18n-title]').forEach(el => {
        const key = el.getAttribute('data-i18n-title');
        const translation = translations[lang][key];
        if (translation) {
            el.title = translation;
        }
    });
}
if (typeof document !== 'undefined') {
    document.addEventListener('DOMContentLoaded', () => {
        updatePageLanguage();
    });
}
