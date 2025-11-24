let currentNote = null;
let currentNoteId = null;
let currentUser = null;
let isOwner = false;
let flashcards = [];
let currentFlashcardIndex = 0;
let quizData = null;
let quizAnswers = {};
const params = new URLSearchParams(window.location.search);
currentNoteId = params.get('id');
document.addEventListener('DOMContentLoaded', () => {
    bootstrap();
    setupThemeToggle();
});
function setupThemeToggle() {
    const toggle = document.getElementById('themeToggle');
    const html = document.documentElement;
    const savedTheme = localStorage.getItem('theme') || 'dark';
    html.setAttribute('data-theme', savedTheme);
    updateThemeIcon(savedTheme);
    toggle?.addEventListener('click', () => {
        const currentTheme = html.getAttribute('data-theme');
        const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
        html.setAttribute('data-theme', newTheme);
        localStorage.setItem('theme', newTheme);
        updateThemeIcon(newTheme);
    });
}
function updateThemeIcon(theme) {
    const toggle = document.getElementById('themeToggle');
    if (toggle) {
        toggle.textContent = theme === 'dark' ? '◑' : '◐';
    }
}
async function bootstrap() {
    if (!currentNoteId) {
        window.location.href = 'dashboard.html';
        return;
    }
    await checkAuth();
    await loadNote();
}
async function checkAuth() {
    try {
        const response = await fetch('php/auth.php?action=check');
        const result = await response.json();
        if (result.success && result.loggedIn) {
            currentUser = result.user;
            const userNameEl = document.getElementById('userName');
            if (userNameEl) userNameEl.textContent = currentUser.username;
        } else {
            const userNameEl = document.getElementById('userName');
            if (userNameEl) userNameEl.textContent = 'Gość';
        }
    } catch (error) {
        console.warn('Auth check failed', error);
    }
}
async function loadNote() {
    console.log('Loading note with ID:', currentNoteId);
    let result = null;
    try {
        const action = currentUser ? 'get' : 'public_get';
        const url = `php/notes.php?action=${action}&note_id=${currentNoteId}`;
        console.log('Fetching URL:', url);
        const response = await fetch(url);
        result = await response.json();
        console.log('Response:', result);
        if (!result.success && action === 'get') {
            const fallback = await fetch(`php/notes.php?action=public_get&note_id=${currentNoteId}`);
            const fallbackResult = await fallback.json();
            console.log('Fallback response:', fallbackResult);
            if (fallbackResult.success) {
                result = fallbackResult;
            }
        }
    } catch (error) {
        console.error('Failed to load note', error);
    }
    if (!result || !result.success) {
        console.error('Note not found or error:', result);
        document.getElementById('noteTitle').textContent = 'Notatka niedostepna';
        document.getElementById('originalContent').innerHTML = '<p class="loading">Notatka nie jest publiczna albo nie istnieje.</p>';
        disableGenerators(true);
        return;
    }
    currentNote = result.note;
    isOwner = currentUser && Number(currentUser.id) === Number(currentNote.user_id);
    displayNote();
}
function displayNote() {
    console.log('displayNote called', currentNote);
    const isPublic = Number(currentNote.is_public) === 1 || currentNote.is_public === true;
    const titleEl = document.getElementById('noteTitle');
    const dateEl = document.getElementById('noteDate');
    if (titleEl) titleEl.textContent = currentNote.title;
    if (dateEl) dateEl.textContent = formatDate(currentNote.created_at);
    setupInlineEditing();
    const ownerEl = document.getElementById('noteOwner');
    if (ownerEl) {
        ownerEl.textContent = currentNote.owner_username ? `Autor: ${currentNote.owner_username}` : '';
    }
    const accessEl = document.getElementById('noteAccess');
    if (accessEl) {
        accessEl.textContent = isPublic ? 'Publiczna' : 'Prywatna';
    }
    document.getElementById('originalContent').innerHTML = `<p>${escapeHtml(currentNote.original_content)}</p>`;
    const shareToggle = document.getElementById('shareToggle');
    const copyLinkBtn = document.getElementById('copyLinkBtn');
    copyLinkBtn.onclick = () => copyShare(currentNote.share_url || `note.html?id=${currentNoteId}`);
    if (shareToggle) {
        if (isOwner) {
            shareToggle.textContent = isPublic ? 'Przestan udostepniac' : 'Udostepnij';
            shareToggle.onclick = () => toggleShare(!isPublic);
        } else {
            shareToggle.style.display = 'none';
            disableGenerators(true);
        }
    }
    if (currentNote.summary) {
        showSummary(currentNote.summary);
    }
    if (currentNote.flashcards) {
        showFlashcards(currentNote.flashcards);
    }
    if (currentNote.quiz_id) {
        loadQuiz(currentNote.quiz_id);
    }
    if (currentNote.mindmap) {
        showMindmap(currentNote.mindmap);
    }
}
function disableGenerators(disable) {
    ['summaryBtn', 'flashcardsBtn', 'quizBtn', 'mindmapBtn'].forEach(id => {
        const btn = document.getElementById(id);
        if (btn) {
            btn.disabled = disable;
            btn.classList.toggle('loading', disable);
        }
    });
}
async function toggleShare(makePublic) {
    const formData = new FormData();
    formData.append('action', makePublic ? 'share' : 'unshare');
    formData.append('note_id', currentNoteId);
    try {
        const response = await fetch('php/notes.php', { method: 'POST', body: formData });
        const result = await response.json();
        if (result.success) {
            currentNote.is_public = makePublic ? 1 : 0;
            currentNote.share_url = result.share_url || currentNote.share_url;
            displayNote();
            if (result.share_url) {
                copyShare(result.share_url);
            }
        } else {
            await showAlert('Błąd', result.message || 'Nie udało się zmienić statusu udostępnienia');
        }
    } catch (error) {
        console.error('Share toggle failed', error);
    }
}
async function copyShare(relUrl) {
    const url = new URL(relUrl, window.location.href).href;
    if (navigator.clipboard) {
        await navigator.clipboard.writeText(url);
        await showAlert('Skopiowano', 'Link: ' + url);
    } else {
        await showAlert('Link', url);
    }
}
async function generateContent(type) {
    if (!isOwner) {
        await showAlert('Brak uprawnień', 'Tylko właściciel notatki może generować treść.');
        return;
    }
    const btn = document.getElementById(`${type}Btn`);
    btn.classList.add('loading');
    btn.disabled = true;
    const formData = new FormData();
    formData.append('action', 'generate');
    formData.append('note_id', currentNoteId);
    formData.append('type', type);
    try {
        const response = await fetch('php/notes.php', {
            method: 'POST',
            body: formData
        });
        const result = await response.json();
        if (result.success) {
            switch (type) {
                case 'summary':
                    showSummary(result.summary);
                    break;
                case 'flashcards':
                    showFlashcards(result.flashcards);
                    break;
                case 'quiz':
                    loadQuiz(result.quiz_id);
                    break;
                case 'mindmap':
                    showMindmap(result.mindmap);
                    break;
            }
        } else {
            await showAlert('Błąd', result.message);
        }
    } catch (error) {
        console.error('Error generating content:', error);
        await showAlert('Błąd', 'Wystąpił błąd podczas generowania. Sprawdź klucz API w php/config.php');
    } finally {
        btn.classList.remove('loading');
        btn.disabled = false;
    }
}
function showSummary(summaryText) {
    const section = document.getElementById('summarySection');
    const content = document.getElementById('summaryContent');
    content.innerHTML = `<p>${escapeHtml(summaryText)}</p>`;
    section.style.display = 'block';
}
function showFlashcards(cards) {
    flashcards = cards || [];
    currentFlashcardIndex = 0;
    const section = document.getElementById('flashcardsSection');
    section.style.display = 'block';
    displayFlashcard();
}
function displayFlashcard() {
    if (flashcards.length === 0) return;
    const card = flashcards[currentFlashcardIndex];
    document.getElementById('flashcardQuestion').textContent = card.question;
    document.getElementById('flashcardAnswer').textContent = card.answer;
    document.getElementById('flashcardCounter').textContent = `${currentFlashcardIndex + 1} / ${flashcards.length}`;
    document.getElementById('flashcardDisplay').classList.remove('flipped');
}
function flipFlashcard() {
    document.getElementById('flashcardDisplay').classList.toggle('flipped');
}
function nextFlashcard() {
    if (currentFlashcardIndex < flashcards.length - 1) {
        currentFlashcardIndex++;
        displayFlashcard();
    }
}
function prevFlashcard() {
    if (currentFlashcardIndex > 0) {
        currentFlashcardIndex--;
        displayFlashcard();
    }
}
async function loadQuiz(quizId) {
    try {
        const response = await fetch(`php/study.php?action=get_quiz&quiz_id=${quizId}`);
        const result = await response.json();
        if (result.success) {
            quizData = result.quiz;
            showQuiz();
        }
    } catch (error) {
        console.error('Error loading quiz:', error);
    }
}
function showQuiz() {
    const section = document.getElementById('quizSection');
    const container = document.getElementById('quizContainer');
    quizAnswers = {};
    let html = '';
    quizData.questions.forEach((q, index) => {
        html += `
            <div class="quiz-question">
                <h3>${index + 1}. ${escapeHtml(q.question)}</h3>
                <div class="quiz-options">
                    <div class="quiz-option" onclick="selectOption(${q.id}, 'a', event)">A) ${escapeHtml(q.option_a)}</div>
                    <div class="quiz-option" onclick="selectOption(${q.id}, 'b', event)">B) ${escapeHtml(q.option_b)}</div>
                    <div class="quiz-option" onclick="selectOption(${q.id}, 'c', event)">C) ${escapeHtml(q.option_c)}</div>
                    <div class="quiz-option" onclick="selectOption(${q.id}, 'd', event)">D) ${escapeHtml(q.option_d)}</div>
                </div>
            </div>
        `;
    });
    html += '<button class="btn" onclick="submitQuiz()">Sprawdz odpowiedzi</button>';
    container.innerHTML = html;
    section.style.display = 'block';
}
function selectOption(questionId, option, event) {
    const question = event.target.closest('.quiz-question');
    question.querySelectorAll('.quiz-option').forEach(opt => opt.classList.remove('selected'));
    event.target.classList.add('selected');
    quizAnswers[questionId] = option;
}
async function submitQuiz() {
    const formData = new FormData();
    formData.append('action', 'submit_quiz');
    formData.append('quiz_id', quizData.id);
    formData.append('answers', JSON.stringify(quizAnswers));
    try {
        const response = await fetch('php/study.php', {
            method: 'POST',
            body: formData
        });
        const result = await response.json();
        if (result.success) {
            showQuizResults(result);
        }
    } catch (error) {
        console.error('Error submitting quiz:', error);
    }
}
function showQuizResults(result) {
    const container = document.getElementById('quizContainer');
    let html = `
        <div class="quiz-result">
            <h3>Wynik quizu</h3>
            <div class="score">${result.score} / ${result.total}</div>
            <p>${result.percentage}%</p>
        </div>
    `;
    result.results.forEach((r, index) => {
        const isCorrect = r.is_correct;
        html += `
            <div class="quiz-question">
                <h3>${index + 1}. Pytanie</h3>
                <p>Twoja odpowiedz: ${r.user_answer ? r.user_answer.toUpperCase() : 'Brak'}</p>
                <p>Prawidlowa odpowiedz: ${r.correct_answer.toUpperCase()}</p>
                <p style="color: ${isCorrect ? 'green' : 'red'}">
                    ${isCorrect ? 'Poprawnie!' : 'Niepoprawnie'}
                </p>
                ${r.explanation ? `<p><strong>Wyjasnienie:</strong> ${escapeHtml(r.explanation)}</p>` : ''}
            </div>
        `;
    });
    container.innerHTML = html;
}
function showMindmap(mindmapData) {
    const section = document.getElementById('mindmapSection');
    const container = document.getElementById('mindmapContainer');
    let html = `<div class="mindmap-node mindmap-main">${escapeHtml(mindmapData.main || 'Mapa mysli')}</div>`;
    if (mindmapData.branches && Array.isArray(mindmapData.branches)) {
        mindmapData.branches.forEach(branch => {
            html += `
                <div class="mindmap-branch">
                    <div class="mindmap-node">
                        <h4>${escapeHtml(branch.title || branch.name || '')}</h4>
                        ${branch.description ? `<p>${escapeHtml(branch.description)}</p>` : ''}
                    </div>
                </div>
            `;
        });
    }
    container.innerHTML = html;
    section.style.display = 'block';
}
function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('pl-PL', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}
function showDialog(title, message, buttons) {
    return new Promise((resolve) => {
        const overlay = document.getElementById('dialogOverlay');
        const dialogTitle = overlay.querySelector('.dialog-title');
        const dialogMessage = overlay.querySelector('.dialog-message');
        const dialogActions = overlay.querySelector('.dialog-actions');
        dialogTitle.textContent = title;
        dialogMessage.textContent = message;
        dialogActions.innerHTML = '';
        buttons.forEach(btn => {
            const button = document.createElement('button');
            button.textContent = btn.text;
            button.className = btn.class || '';
            button.addEventListener('click', () => {
                overlay.classList.remove('active');
                resolve(btn.value);
            });
            dialogActions.appendChild(button);
        });
        overlay.classList.add('active');
    });
}
function showConfirm(title, message) {
    return showDialog(title, message, [
        { text: t('no'), value: false, class: 'ghost-btn' },
        { text: t('yes'), value: true, class: 'primary' }
    ]);
}
function showAlert(title, message) {
    return showDialog(title, message, [
        { text: t('ok'), value: true, class: 'primary' }
    ]);
}
let originalTitle = '';
let originalContent = '';
let editingElement = null;
function setupInlineEditing() {
    if (!isOwner) return;
    const titleEl = document.getElementById('noteTitle');
    const contentEl = document.getElementById('originalContent');
    if (titleEl) {
        titleEl.style.cursor = 'text';
        titleEl.addEventListener('click', () => enableEditing(titleEl, 'title'));
    }
    if (contentEl) {
        contentEl.style.cursor = 'text';
        contentEl.addEventListener('click', () => enableEditing(contentEl, 'content'));
    }
}
function enableEditing(element, type) {
    if (editingElement) return;
    editingElement = element;
    if (type === 'title') {
        originalTitle = currentNote.title;
        element.contentEditable = true;
        element.style.outline = '2px solid var(--accent)';
        element.style.padding = '8px';
        element.style.borderRadius = '4px';
        element.textContent = currentNote.title;
    } else {
        originalContent = currentNote.original_content;
        element.contentEditable = true;
        element.style.outline = '2px solid var(--accent)';
        element.style.padding = '12px';
        element.style.borderRadius = '4px';
        element.innerHTML = `<p>${escapeHtml(currentNote.original_content)}</p>`;
    }
    element.focus();
    element.addEventListener('blur', () => handleEditBlur(element, type), { once: true });
}
async function handleEditBlur(element, type) {
    const newValue = type === 'title' ? element.textContent.trim() : element.innerText.trim();
    const oldValue = type === 'title' ? originalTitle : originalContent;
    element.contentEditable = false;
    element.style.outline = 'none';
    element.style.padding = '0';
    if (newValue === oldValue) {
        editingElement = null;
        return;
    }
    const confirmed = await showConfirm(
        t('edited'),
        t('confirm_changes')
    );
    if (confirmed) {
        await saveInlineEdit(type, newValue, oldValue);
    } else {
        if (type === 'title') {
            element.textContent = oldValue;
        } else {
            element.innerHTML = `<p>${escapeHtml(oldValue)}</p>`;
        }
    }
    editingElement = null;
}
async function saveInlineEdit(type, newValue, oldValue) {
    const formData = new FormData();
    formData.append('action', 'update');
    formData.append('note_id', currentNoteId);
    if (type === 'title') {
        formData.append('title', newValue);
        formData.append('content', currentNote.original_content);
    } else {
        formData.append('title', currentNote.title);
        formData.append('content', newValue);
    }
    try {
        const response = await fetch('php/notes.php', {
            method: 'POST',
            body: formData
        });
        const result = await response.json();
        if (result.success) {
            if (type === 'title') {
                currentNote.title = newValue;
            } else {
                currentNote.original_content = newValue;
            }
            await showAlert('Sukces', 'Notatka została zaktualizowana');
        } else {
            await showAlert('Błąd', result.message);
            if (type === 'title') {
                document.getElementById('noteTitle').textContent = oldValue;
            } else {
                document.getElementById('originalContent').innerHTML = `<p>${escapeHtml(oldValue)}</p>`;
            }
        }
    } catch (error) {
        console.error('Error updating note:', error);
        await showAlert('Błąd', 'Wystąpił błąd podczas zapisywania');
        if (type === 'title') {
            document.getElementById('noteTitle').textContent = oldValue;
        } else {
            document.getElementById('originalContent').innerHTML = `<p>${escapeHtml(oldValue)}</p>`;
        }
    }
}
