# FlowNote 📝

Nowoczesna aplikacja do robienia notatek z AI-powered generowaniem materiałów do nauki. Zbudowana w czystym PHP, JavaScript i MySQL.

![FlowNote](https://img.shields.io/badge/version-1.0.0-blue.svg)
![PHP](https://img.shields.io/badge/PHP-8.0-777BB4?logo=php)
![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?logo=mysql&logoColor=white)
![License](https://img.shields.io/badge/license-Unlicense-green.svg)

## ✨ Funkcje

### 📚 Zarządzanie Notatkami
- **Tworzenie i Edycja** - Notatki tekstowe z edycją inline
- **UUID-based IDs** - Bezpieczne, unikalne identyfikatory
- **Udostępnianie** - Publiczne/prywatne notatki z linkami
- **Edycja w czasie rzeczywistym** - Kliknij aby edytować tytuł i treść

### 🤖 AI-Powered Nauka
Zasilane przez Google Gemini 2.0 Flash API:
- **Inteligentne Streszczenia** - Auto-generowane zwięzłe podsumowania
- **Fiszki** - Tworzenie fiszek do nauki z notatek
- **Quizy** - Generowanie interaktywnych quizów z punktacją
- **Mapy Myśli** - Wizualizacja koncepcji i połączeń

### 🎨 Doświadczenie Użytkownika
- **Ciemny/Jasny Motyw** - UI inspirowane Unreal Engine z przełącznikiem motywu
- **Wsparcie Wielu Języków** - Auto-detekcja języka przeglądarki (Polski/Angielski)
- **Responsywny Design** - Działa na desktop i mobile
- **Własne Dialogi** - Piękny system modalny zamiast browser alerts

### 🔒 Bezpieczeństwo
- **Autoryzacja Użytkowników** - Bezpieczny system login/register
- **Zarządzanie Sesją** - Autoryzacja oparta na sesjach PHP
- **Filtr Wulgaryzmów** - Walidacja treści
- **Prepared Statements** - Ochrona przed SQL injection

## 🚀 Szybki Start

### Wymagania
- XAMPP (PHP 8.0+, MySQL 8.0+, Apache)
- Klucz Google Gemini API ([Zdobądź tutaj](https://makersuite.google.com/app/apikey))

### Instalacja

1. **Sklonuj repozytorium**
   ```bash
   git clone https://github.com/twojnazwa/flownote.git
   cd flownote
   ```

2. **Przenieś do katalogu XAMPP**
   ```bash
   cp -r . C:/xampp/htdocs/flownote
   ```

3. **Utwórz bazę danych**
   ```bash
   mysql -u root
   CREATE DATABASE flownote;
   USE flownote;
   SOURCE database/database.sql;
   ```

4. **Skonfiguruj Klucz API**
   
   Edytuj `php/config.php`:
   ```php
   define('GEMINI_API_KEY', 'twoj-klucz-api');
   define('AI_PROVIDER', 'gemini');
   ```

5. **Uruchom XAMPP**
   - Uruchom Apache i MySQL
   - Przejdź do `http://localhost/flownote`

## 📁 Struktura Projektu

```
flownote/
├── css/
│   ├── auth.css          # Style logowania/rejestracji
│   ├── dashboard.css     # UI dashboardu
│   ├── note.css          # Style strony notatki
│   └── style.css         # Style globalne
├── database/
│   └── database.sql      # Schema bazy danych
├── js/
│   ├── auth.js           # Logika autoryzacji
│   ├── dashboard.js      # Funkcjonalność dashboardu
│   ├── note.js           # Przeglądanie/edycja notatek
│   ├── script.js         # Narzędzia globalne
│   ├── theme.js          # Przełączanie motywów
│   └── translations.js   # Wsparcie i18n
├── php/
│   ├── ai_service.php    # Integracja AI (Gemini)
│   ├── auth.php          # Autoryzacja użytkowników
│   ├── config.php        # Baza danych i konfiguracja
│   ├── contact.php       # Formularz kontaktowy
│   ├── notes.php         # Operacje CRUD
│   ├── profanity_filter.php  # Walidacja treści
│   └── study.php         # Materiały do nauki
├── dashboard.html        # Główny dashboard
├── index.html            # Strona główna
├── login.html            # Login/Rejestracja
└── note.html             # Przeglądarka/edytor notatek
```

## 🗄️ Schema Bazy Danych

### Główne Tabele
- **users** - Konta użytkowników (id, username, email, password)
- **notes** - Przechowywanie notatek (UUID id, user_id, title, content, is_public)
- **summaries** - Streszczenia generowane przez AI
- **flashcards** - Fiszki do nauki
- **quizzes** - Pytania i odpowiedzi quizów
- **mindmaps** - Dane map myśli
- **shared_notes** - Relacje udostępnionych notatek
- **activity_log** - Śledzenie aktywności użytkowników

## 🎨 Motywy

### Ciemny Motyw (Domyślny)
- Tło: `#0a0a0a`
- Karta: `#1a1a1a`
- Akcent: `#0e7afe` (niebieski Unreal Engine)

### Jasny Motyw
- Tło: `#f5f5f5`
- Karta: `#ffffff`
- Akcent: `#0e7afe`

## 🌍 Internacjonalizacja

Automatyczna detekcja języka na podstawie ustawień przeglądarki:
- **Polski (pl)** - Domyślny
- **Angielski (en)** - Auto-wykrywany

Dodaj nowe języki w `js/translations.js`:
```javascript
const translations = {
    pl: { ... },
    en: { ... },
};
```

## 🔧 Integracja API

### Google Gemini 2.0 Flash
```php
define('GEMINI_API_KEY', 'twoj-klucz');
define('AI_PROVIDER', 'gemini');
```

### Wspierane Dostawcy AI
- Google Gemini 2.0 Flash (zalecane, dostępny darmowy tier)
- OpenAI GPT (wymaga płatnego klucza API)
- Hugging Face (alternatywna darmowa opcja)

## 📝 Przykłady Użycia

### Tworzenie Notatki
1. Kliknij "Utwórz notatkę" na dashboardzie
2. Wprowadź tytuł i treść
3. Notatka jest auto-zapisywana z UUID
4. Udostępnij przez wygenerowany link

### Generowanie Materiałów AI
1. Otwórz dowolną notatkę
2. Kliknij przyciski generowania AI:
   - **Streszczenie** - Szybki przegląd
   - **Fiszki** - Karty do nauki
   - **Quiz** - Test wiedzy
   - **Mapa Myśli** - Wizualny diagram

### Edycja Inline
1. Kliknij na tytuł lub treść notatki
2. Edytuj bezpośrednio (tylko właściciel)
3. Kliknij poza aby zapisać
4. Potwierdź zmiany w dialogu

## 🔐 Funkcje Bezpieczeństwa

- **Hashowanie Haseł** - `password_hash()` z bcrypt
- **Ochrona przed SQL Injection** - Prepared statements
- **Zapobieganie XSS** - Escapowanie HTML
- **Ochrona CSRF** - Walidacja sesji
- **Filtrowanie Treści** - Detekcja wulgaryzmów

## 🐛 Rozwiązywanie Problemów

### Notatki się nie ładują
- Sprawdź połączenie MySQL w `php/config.php`
- Zweryfikuj czy schema bazy jest aktualna
- Sprawdź logi błędów Apache

### Generowanie AI nie działa
- Zweryfikuj klucz API w `php/config.php`
- Sprawdź połączenie z internetem
- Sprawdź limity API

### Motyw się nie zapisuje
- Wyczyść localStorage przeglądarki
- Sprawdź konsolę JavaScript pod kątem błędów

## 📄 Licencja

Ten projekt jest udostępniony jako **Unlicense** - kod jest własnością publiczną i możesz robić z nim co chcesz bez żadnych ograniczeń.

```
This is free and unencumbered software released into the public domain.

Anyone is free to copy, modify, publish, use, compile, sell, or
distribute this software, either in source code form or as a compiled
binary, for any purpose, commercial or non-commercial, and by any means.
```

## 🙏 Podziękowania

- **Google Gemini** - Funkcje AI
- **Unreal Engine** - Inspiracja UI/UX
- **Inter Font** - Typografia
- **XAMPP** - Środowisko deweloperskie

---

Stworzone z ❤️ dla uczniów i osób uczących się
