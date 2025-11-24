let currentUser = null;
let authCheckDone = false;
const createNoteModal = document.getElementById('createNoteModal');
const addSharedModal = document.getElementById('addSharedModal');
const profileModal = document.getElementById('profileModal');
const profileBtn = document.getElementById('profileBtn');
const userDropdown = document.getElementById('userDropdown');
const userBtn = document.getElementById('userBtn');
function showDialog(title, message, buttons) {
    return new Promise((resolve) => {
        const overlay = document.getElementById('dialogOverlay');
        const titleEl = document.getElementById('dialogTitle');
        const messageEl = document.getElementById('dialogMessage');
        const actionsEl = document.getElementById('dialogActions');
        titleEl.textContent = title;
        messageEl.textContent = message;
        actionsEl.innerHTML = '';
        buttons.forEach(btn => {
            const button = document.createElement('button');
            button.className = btn.class || 'btn primary';
            button.textContent = btn.text;
            button.onclick = () => {
                overlay.classList.remove('active');
                resolve(btn.value);
            };
            actionsEl.appendChild(button);
        });
        overlay.classList.add('active');
        overlay.onclick = (e) => {
            if (e.target === overlay) {
                overlay.classList.remove('active');
                resolve(false);
            }
        };
    });
}
function showConfirm(title, message) {
    return showDialog(title, message, [
        { text: t('cancel'), class: 'ghost-btn', value: false },
        { text: t('confirm'), class: 'btn primary', value: true }
    ]);
}
function showAlert(title, message) {
    return showDialog(title, message, [
        { text: t('ok'), class: 'btn primary', value: true }
    ]);
}
document.addEventListener('DOMContentLoaded', () => {
    if (authCheckDone) return;
    authCheckDone = true;
    setupThemeToggle();
    wireForms();
    checkAuth();
    setupDropdown();
});
function setupDropdown() {
    if (userBtn) {
        userBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            userDropdown.classList.toggle('active');
        });
    }
    document.addEventListener('click', (e) => {
        if (!userDropdown.contains(e.target)) {
            userDropdown.classList.remove('active');
        }
    });
}
function wireForms() {
    document.getElementById('createNoteForm').addEventListener('submit', handleCreateNote);
    const addSharedForm = document.getElementById('addSharedForm');
    if (addSharedForm) {
        addSharedForm.addEventListener('submit', handleAddShared);
    }
    document.getElementById('logoutBtn').addEventListener('click', handleLogout);
    if (profileBtn) {
        profileBtn.addEventListener('click', () => {
            userDropdown.classList.remove('active');
            toggleProfileModal(true);
        });
    }
    document.getElementById('profileForm').addEventListener('submit', handleProfileSave);
}
function setupThemeToggle() {
    const toggle = document.getElementById('themeToggle');
    const html = document.documentElement;
    const savedTheme = localStorage.getItem('theme') || 'dark';
    html.setAttribute('data-theme', savedTheme);
    updateThemeIcon(savedTheme);
    if (toggle) {
        toggle.addEventListener('click', () => {
            const currentTheme = html.getAttribute('data-theme');
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            html.setAttribute('data-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            updateThemeIcon(newTheme);
        });
    }
}
function updateThemeIcon(theme) {
    const toggle = document.getElementById('themeToggle');
    if (toggle) {
        toggle.textContent = theme === 'dark' ? '◑' : '◐';
    }
}
async function checkAuth() {
    try {
        const response = await fetch('php/auth.php?action=check');
        const result = await response.json();
        if (!result.success || !result.loggedIn) {
            window.location.href = 'login.html';
            return;
        }
        currentUser = result.user;
        const userName = document.getElementById('userName');
        if (userName) userName.textContent = currentUser.username;
        fillProfileForm(currentUser);
        loadNotes();
        loadSharedNotes();
    } catch (error) {
        console.error('Auth check failed:', error);
        window.location.href = 'login.html';
    }
}
async function loadNotes() {
    try {
        const response = await fetch('php/notes.php?action=list');
        const result = await response.json();
        if (result.success) {
            displayNotes(result.notes);
        }
    } catch (error) {
        console.error('Failed to load notes:', error);
    }
}
async function loadSharedNotes() {
    try {
        const response = await fetch('php/notes.php?action=shared_list');
        const result = await response.json();
        if (result.success) {
            displaySharedNotes(result.notes);
        }
    } catch (error) {
        console.error('Failed to load shared notes:', error);
    }
}
function displayNotes(notes) {
    const notesGrid = document.getElementById('notesGrid');
    const emptyState = document.getElementById('emptyState');
    if (!notes || notes.length === 0) {
        notesGrid.innerHTML = '';
        emptyState.style.display = 'block';
        return;
    }
    emptyState.style.display = 'none';
    notesGrid.innerHTML = notes.map(note => `
        <div class="note-card" onclick="openNote('${note.id}')">
            <div class="note-head">
                <h3>${escapeHtml(note.title)}</h3>
                <div class="note-meta">${formatDate(note.created_at)}</div>
            </div>
            <div class="note-actions" onclick="event.stopPropagation()">
                <button class="btn primary" onclick="openNote('${note.id}')">Otwórz</button>
                <button class="ghost-btn" onclick="copyNoteLink('${note.id}')">Kopiuj link</button>
                <button class="ghost-btn danger" onclick="deleteNote('${note.id}')">Usuń</button>
            </div>
        </div>
    `).join('');
}
function displaySharedNotes(notes) {
    const sharedGrid = document.getElementById('sharedGrid');
    const sharedEmpty = document.getElementById('sharedEmpty');
    if (!notes || notes.length === 0) {
        sharedGrid.innerHTML = '';
        sharedEmpty.style.display = 'block';
        return;
    }
    sharedEmpty.style.display = 'none';
    sharedGrid.innerHTML = notes.map(note => `
        <div class="note-card" onclick="openNote('${note.id}')">
            <div class="note-head">
                <h3>${escapeHtml(note.title)}</h3>
                <div class="note-meta">${formatDate(note.created_at)}</div>
            </div>
            <div class="note-actions" onclick="event.stopPropagation()">
                <button class="btn primary" onclick="openNote('${note.id}')">Otwórz</button>
                <button class="ghost-btn" onclick="copyNoteLink('${note.id}')">Kopiuj link</button>
                <button class="ghost-btn danger" onclick="removeSharedNote('${note.id}')">Usuń z listy</button>
            </div>
        </div>
    `).join('');
}
function showCreateNote() {
    createNoteModal.classList.add('show');
}
function closeCreateNote() {
    createNoteModal.classList.remove('show');
    document.getElementById('createNoteForm').reset();
}
function showAddSharedNote() {
    if (addSharedModal) {
        addSharedModal.classList.add('show');
    }
}
function closeAddShared() {
    if (addSharedModal) {
        addSharedModal.classList.remove('show');
        document.getElementById('addSharedForm').reset();
    }
}
async function handleAddShared(e) {
    e.preventDefault();
    let noteId = document.getElementById('sharedNoteId').value.trim();
    if (noteId.includes('note.html?id=')) {
        const match = noteId.match(/[?&]id=([^&]+)/);
        if (match) {
            noteId = match[1];
        }
    } else if (noteId.includes('?id=')) {
        const match = noteId.match(/[?&]id=([^&]+)/);
        if (match) {
            noteId = match[1];
        }
    }
    const formData = new FormData();
    formData.append('action', 'add_shared');
    formData.append('note_id', noteId);
    try {
        const response = await fetch('php/notes.php', {
            method: 'POST',
            body: formData
        });
        const result = await response.json();
        if (result.success) {
            closeAddShared();
            loadSharedNotes();
            await showAlert('Sukces', 'Dodano notatkę do Twojej listy!');
        } else {
            await showAlert('Błąd', result.message);
        }
    } catch (error) {
        console.error('Error adding shared note:', error);
        await showAlert('Błąd', 'Wystąpił błąd podczas dodawania notatki');
    }
}
async function handleCreateNote(e) {
    e.preventDefault();
    const formData = new FormData(e.target);
    formData.append('action', 'create');
    try {
        const response = await fetch('php/notes.php', {
            method: 'POST',
            body: formData
        });
        const result = await response.json();
        if (result.success) {
            closeCreateNote();
            window.location.href = `note.html?id=${result.note_id}`;
        } else {
            await showAlert('Błąd', result.message);
        }
    } catch (error) {
        console.error('Error creating note:', error);
        await showAlert('Błąd', 'Wystąpił błąd podczas tworzenia notatki');
    }
}
function openNote(noteId) {
    window.location.href = `note.html?id=${noteId}`;
}
async function deleteNote(noteId) {
    const confirmed = await showConfirm(t('delete_note'), t('delete_confirm'));
    if (!confirmed) return;
    const formData = new FormData();
    formData.append('action', 'delete');
    formData.append('note_id', noteId);
    try {
        const response = await fetch('php/notes.php', {
            method: 'POST',
            body: formData
        });
        const result = await response.json();
        if (result.success) {
            loadNotes();
        } else {
            await showAlert('Błąd', result.message);
        }
    } catch (error) {
        console.error('Error deleting note:', error);
        await showAlert('Błąd', 'Wystąpił błąd podczas usuwania notatki');
    }
}
async function removeSharedNote(noteId) {
    const confirmed = await showConfirm(t('remove_shared'), t('remove_shared_confirm'));
    if (!confirmed) return;
    const formData = new FormData();
    formData.append('action', 'remove_shared');
    formData.append('note_id', noteId);
    try {
        const response = await fetch('php/notes.php', {
            method: 'POST',
            body: formData
        });
        const result = await response.json();
        if (result.success) {
            loadSharedNotes();
        } else {
            await showAlert('Błąd', result.message);
        }
    } catch (error) {
        console.error('Error removing shared note:', error);
    }
}
async function copyNoteLink(noteId) {
    const url = `${window.location.origin}${window.location.pathname.replace('dashboard.html', '')}note.html?id=${noteId}`;
    if (navigator.clipboard) {
        await navigator.clipboard.writeText(url);
        await showAlert('Skopiowano', 'Link do notatki został skopiowany do schowka!');
    } else {
        await showAlert('Link', url);
    }
}
async function handleLogout() {
    try {
        const formData = new FormData();
        formData.append('action', 'logout');
        await fetch('php/auth.php', {
            method: 'POST',
            body: formData
        });
        window.location.href = 'login.html';
    } catch (error) {
        console.error('Logout failed:', error);
    }
}
function toggleProfileModal(show) {
    if (show) {
        profileModal.classList.add('show');
    } else {
        profileModal.classList.remove('show');
    }
}
function fillProfileForm(user) {
    document.getElementById('profileUsername').value = user.username || '';
    document.getElementById('profileEmail').value = user.email || '';
}
async function handleProfileSave(e) {
    e.preventDefault();
    const messageEl = document.getElementById('profileMessage');
    messageEl.textContent = 'Zapisywanie...';
    const formData = new FormData(e.target);
    formData.append('action', 'update_profile');
    try {
        const response = await fetch('php/auth.php', {
            method: 'POST',
            body: formData
        });
        const result = await response.json();
        if (result.success) {
            messageEl.textContent = 'Zapisane!';
            messageEl.style.color = 'var(--success)';
            currentUser = result.user;
            const userName = document.getElementById('userName');
            if (userName) userName.textContent = currentUser.username;
            setTimeout(() => {
                toggleProfileModal(false);
                messageEl.textContent = '';
            }, 1000);
        } else {
            messageEl.textContent = result.message || 'Nie udało się zapisać.';
            messageEl.style.color = 'var(--danger)';
        }
    } catch (error) {
        console.error('Profile save failed', error);
        messageEl.textContent = 'Błąd zapisu profilu';
        messageEl.style.color = 'var(--danger)';
    }
}
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text || '';
    return div.innerHTML;
}
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('pl-PL', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
}
