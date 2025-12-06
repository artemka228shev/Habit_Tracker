const API_BASE = '/api/';

const api = axios.create({
    baseURL: API_BASE,
    timeout: 10000,
    headers: {
        'Content-Type': 'application/json',
        'Cache-Control': 'no-cache, no-store, must-revalidate',
        'Pragma': 'no-cache',
        'Expires': '0'
    }
});

api.interceptors.request.use(config => {
    const cacheBuster = '_=' + Date.now();
    const separator = config.url.includes('?') ? '&' : '?';
    config.url += separator + cacheBuster;
    return config;
});

api.interceptors.response.use(
    response => response.data, 
    error => {
        console.error(`API Error (${error.config?.url}):`, error);
        
        let errorMessage = 'Произошла ошибка';
        
        if (error.response) {
            errorMessage = error.response.data?.error || `Ошибка сервера: ${error.response.status}`;
        } else if (error.request) {
            errorMessage = 'Сервер не отвечает. Проверьте подключение к интернету';
        } else {
            errorMessage = 'Ошибка при отправке запроса';
        }
        
        showNotification(errorMessage, 'error');
        
        throw error;
    }
);

async function getRequest(url, params = {}) {
    return await api.get(url, { params });
}

async function postRequest(url, data = {}) {
    return await api.post(url, data);
}

async function putRequest(url, data = {}) {
    return await api.put(url, data);
}

async function deleteRequest(url) {
    return await api.delete(url);
}

const elements = {
    habitForm: document.getElementById('habitForm'),
    habitInput: document.getElementById('habitInput'),
    habitCategory: document.getElementById('habitCategory'),
    habitsList: document.getElementById('habitsList'),
    filterButtons: document.querySelectorAll('.filter-btn'),
    calendarGrid: document.getElementById('calendarGrid'),
    currentMonthEl: document.getElementById('currentMonth'),
    prevMonthBtn: document.getElementById('prevMonth'),
    nextMonthBtn: document.getElementById('nextMonth')
};

const state = {
    habits: [],
    currentFilter: 'all',
    currentDate: new Date(),
    habitCompletions: {},
    categories: [],
    autoRefreshInterval: null
};

document.addEventListener('DOMContentLoaded', async () => {
    await init();
});

async function init() {
    try {
        await loadCategories();
        await loadHabits();
        await loadCompletions();
        await loadStats();
        renderAll();
        setupEventListeners();
        console.log('Приложение успешно инициализировано с Axios');
    } catch (error) {
        console.error('Ошибка инициализации:', error);
        showNotification('Ошибка загрузки приложения', 'error');
    }
}

async function renderAll() {
    renderHabits();
    renderCalendar();
}

async function loadHabits() {
    try {
        const data = await getRequest('habits');
        state.habits = data.success ? data.data : [];
        console.log('Привычки загружены:', state.habits.length);
    } catch (error) {
        state.habits = [];
        console.error('Ошибка загрузки привычек:', error);
        throw error;
    }
}

async function loadCompletions() {
    try {
        const data = await getRequest('completions');
        if (data.success) {
            state.habitCompletions = data.data || {};
        }
        console.log('Выполнения загружены');
    } catch (error) {
        state.habitCompletions = {};
        console.error('Ошибка загрузки выполнений:', error);
        throw error;
    }
}

async function loadCategories() {
    try {
        const data = await getRequest('categories');
        if (data.success) {
            state.categories = data.data;
            updateCategorySelects();
            updateCategoryFilters();
        } else {
            state.categories = [];
        }
        console.log('Категории загружены:', state.categories.length);
    } catch (error) {
        state.categories = [];
        console.error('Ошибка загрузки категорий:', error);
        throw error;
    }
}

async function loadStats() {
    try {
        const data = await getRequest('stats');
        if (data.success) {
            updateStatsDisplay(data.data);
        }
        console.log('Статистика загружена');
    } catch (error) {
        console.error('Ошибка загрузки статистики:', error);
    }
}

function updateStatsDisplay(stats) {
    const totalHabitsEl = document.getElementById('totalHabits');
    const completedTodayEl = document.getElementById('completedToday');
    const totalCompletionsEl = document.getElementById('totalCompletions');
    const currentStreakEl = document.getElementById('currentStreak');
    const longestStreakEl = document.getElementById('longestStreak');
    
    if (totalHabitsEl) totalHabitsEl.textContent = stats.totalHabits;
    if (completedTodayEl) completedTodayEl.textContent = stats.completedToday;
    if (totalCompletionsEl) totalCompletionsEl.textContent = stats.totalCompletions;
    if (currentStreakEl) currentStreakEl.textContent = stats.currentStreak;
    if (longestStreakEl) longestStreakEl.textContent = stats.longestStreak;
    if (stats.weekChart) {
        renderWeekChart(stats.weekChart);
    }
    if (stats.habitsProgress) {
        renderHabitsProgressChart(stats.habitsProgress);
    }
}

function setupEventListeners() {
    elements.habitForm.addEventListener('submit', handleAddHabit);
    elements.habitsList.addEventListener('click', handleHabitActions);
    elements.prevMonthBtn.innerHTML = '<i class="fas fa-chevron-left"></i>';
    elements.nextMonthBtn.innerHTML = '<i class="fas fa-chevron-right"></i>';
    elements.prevMonthBtn.addEventListener('click', () => changeMonth(-1));
    elements.nextMonthBtn.addEventListener('click', () => changeMonth(1));
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('filter-btn')) {
            handleFilter(e);
        }
    });
}

async function handleAddHabit(e) {
    e.preventDefault();
    const name = elements.habitInput.value.trim();
    const category = elements.habitCategory.value;
    
    if (name.length < 2) {
        showNotification('Введите название привычки (минимум 2 символа)', 'error');
        return;
    }
    
    try {
        const result = await postRequest('habits', { name, category });
        
        if (result.success) {
            const newHabit = {
                id: result.data.id,
                name,
                category,
                created_at: new Date().toISOString(),
                total_completions: 0
            };
            
            state.habits.unshift(newHabit);
            state.habitCompletions[newHabit.id] = [];
            elements.habitInput.value = '';
            
            renderAll();
            await loadStats();
            
            showNotification('Привычка добавлена!');
        } else {
            showNotification('Ошибка: ' + (result.error || 'Неизвестная ошибка'), 'error');
        }
    } catch (error) {
        console.error('Ошибка добавления привычки:', error);
    }
}

async function handleHabitActions(e) {
    const button = e.target.closest('button');
    if (!button) return;
    
    const { id: habitId, action } = button.dataset;
    if (!habitId || !action) return;
    
    const actions = {
        complete: () => completeHabit(habitId),
        delete: () => deleteHabit(habitId),
        undo: () => undoCompletion(habitId),
        edit: () => editHabit(habitId)
    };
    
    if (actions[action]) {
        await actions[action]();
    }
}

async function completeHabit(habitId) {
    try {
        const result = await postRequest(`habits/${habitId}/complete`);
        
        if (result.success) {
            const today = getTodayDate();
            if (!state.habitCompletions[habitId]) {
                state.habitCompletions[habitId] = [];
            }
            if (!state.habitCompletions[habitId].includes(today)) {
                state.habitCompletions[habitId].push(today);
                state.habitCompletions[habitId].sort();
            }
            
            updateHabitCompletions(habitId);
            renderAll();
            await loadStats();
            
            showNotification('Привычка выполнена!');
        } else {
            showNotification('Ошибка: ' + (result.error || 'Неизвестная ошибка'), 'error');
        }
    } catch (error) {
        console.error('Ошибка выполнения привычки:', error);
    }
}

async function undoCompletion(habitId) {
    try {
        const result = await deleteRequest(`habits/${habitId}/complete`);
        
        if (result.success) {
            await loadCompletions();
            await loadStats();
            renderAll();
            
            showNotification('↶ Выполнение отменено');
        } else {
            showNotification('Ошибка: ' + (result.error || 'Неизвестная ошибка'), 'error');
        }
    } catch (error) {
        console.error('Ошибка отмены выполнения:', error);
    }
}

async function deleteHabit(habitId) {
    if (!confirm('Удалить эту привычку?')) return;
    
    try {
        const result = await deleteRequest(`habits/${habitId}`);
        
        if (result.success) {
            state.habits = state.habits.filter(h => h.id != habitId);
            delete state.habitCompletions[habitId];
            
            renderAll();
            await loadStats();
            
            showNotification('Привычка удалена');
        }
    } catch (error) {
        console.error('Ошибка удаления привычки:', error);
    }
}

async function editHabit(habitId) {
    const habit = state.habits.find(h => h.id == habitId);
    if (!habit) {
        showNotification('Привычка не найдена', 'error');
        return;
    }
    
    const modal = createModal(
        'Редактировать привычку',
        `
        <form id="editHabitForm" style="max-width: 400px;">
            <div class="form-group">
                <label>Название привычки:</label>
                <input type="text" id="editHabitName" value="${escapeHtml(habit.name)}" required style="width: 100%; padding: 8px; box-sizing: border-box;">
            </div>
            <div class="form-group">
                <label>Категория:</label>
                <select id="editHabitCategory" style="width: 100%; padding: 8px; box-sizing: border-box;">
                    ${state.categories.map(category => 
                        `<option value="${category.name}" ${category.name === habit.category ? 'selected' : ''} style="color: ${category.color}">${category.name}</option>`
                    ).join('')}
                </select>
            </div>
            <div class="form-actions" style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 15px;">
                <button type="button" onclick="this.closest('.modal').remove()" style="padding: 8px 16px;">Отмена</button>
                <button type="submit" style="padding: 8px 16px;">Сохранить</button>
            </div>
        </form>
        `
    );
    
    modal.querySelector('#editHabitForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const newName = document.getElementById('editHabitName').value.trim();
        const newCategory = document.getElementById('editHabitCategory').value;
        
        if (newName.length < 2) {
            showNotification('Название должно содержать минимум 2 символа', 'error');
            return;
        }
        
        try {
            const result = await putRequest('habits/' + habitId, { 
                name: newName, 
                category: newCategory 
            });
            
            if (result.success) {
                habit.name = newName;
                habit.category = newCategory;
                modal.remove();
                
                renderAll();
                await loadStats();
                
                showNotification('Привычка обновлена');
            } else {
                showNotification('Ошибка: ' + (result.error || 'Неизвестная ошибка'), 'error');
            }
        } catch (error) {
            console.error('Ошибка обновления привычки:', error);
        }
    });
}

function handleCategoryChange(e) {
    if (e.target.value === 'CREATE_NEW') {
        createNewCategory();
        e.target.value = '';
    }
}

function createNewCategory() {
    const name = prompt('Введите название новой категории:');
    if (!name || name.trim().length < 2) {
        if (name) showNotification('Название должно содержать минимум 2 символа', 'error');
        return;
    }
    
    const icon = '<i class="fas fa-folder"></i> Категория';
    const color = '#' + Math.floor(Math.random()*16777215).toString(16).padStart(6, '0');
    addCategory(name.trim(), icon, color);
}

async function addCategory(name, icon, color) {
    try {
        const result = await postRequest('categories', { name, color, icon });
        
        if (result.success) {
            await loadCategories();
            showNotification('Категория добавлена!');
        } else {
            showNotification('Ошибка: ' + (result.error || 'Неизвестная ошибка'), 'error');
        }
    } catch (error) {
        console.error('Ошибка добавления категории:', error);
    }
}

function updateHabitCompletions(habitId) {
    const habit = state.habits.find(h => h.id == habitId);
    if (habit) {
        habit.total_completions = (state.habitCompletions[habitId]?.length || 0);
    }
}

function handleFilter(e) {
    const allFilterButtons = document.querySelectorAll('.filter-btn');
    allFilterButtons.forEach(btn => btn.classList.remove('active'));
    e.target.classList.add('active');
    state.currentFilter = e.target.dataset.filter;
    renderHabits();
}

function renderHabits() {
    elements.habitsList.innerHTML = '';
    
    const filteredHabits = state.habits.filter(habit => {
        if (state.currentFilter === 'all') return true;
        if (state.currentFilter === 'today') return !isHabitCompletedToday(habit.id);
        return habit.category === state.currentFilter;
    });
    
    if (filteredHabits.length === 0) {
        elements.habitsList.innerHTML = '<div class="empty-state">Нет привычек для отображения</div>';
        return;
    }
    
    elements.habitsList.innerHTML = filteredHabits.map(habit => {
        const isTodayCompleted = isHabitCompletedToday(habit.id);
        const completionRate = calculateCompletionRate(habit);
        const streak = calculateCurrentStreak(habit.id);
        const totalCompletions = getHabitCompletionsCount(habit.id);
        
        return `
            <div class="habit-card ${habit.category}">
                <div class="habit-card-content">
                    <div class="habit-header">
                        <span class="habit-category-badge">${getCategoryName(habit.category)}</span>
                        <span class="streak-badge"><i class="fas fa-fire"></i> ${streak} дн.</span>
                    </div>
                    <h3 class="habit-name">${escapeHtml(habit.name)}</h3>
                    <div class="habit-stats">
                        <div>Выполнено: <span class="count">${totalCompletions}</span> дней</div>
                        <div>Эффективность: <span class="count">${completionRate}%</span></div>
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: ${completionRate}%"></div>
                    </div>
                </div>
                <div class="habit-actions">
                    ${isTodayCompleted 
                        ? `<button class="action-btn undo-btn" data-id="${habit.id}" data-action="undo"><i class="fas fa-undo"></i> Отменить</button>`
                        : `<button class="action-btn complete-btn" data-id="${habit.id}" data-action="complete"><i class="fas fa-check"></i> Выполнить сегодня</button>`
                    }
                    <button class="action-btn edit-btn" data-id="${habit.id}" data-action="edit" title="Редактировать"><i class="fas fa-edit"></i> Ред.</button>
                    <button class="action-btn delete-btn" data-id="${habit.id}" data-action="delete" title="Удалить"><i class="fas fa-trash"></i> Удал.</button>
                </div>
            </div>
        `;
    }).join('');
}

function renderCalendar() {
    const year = state.currentDate.getFullYear();
    const month = state.currentDate.getMonth();
    
    elements.currentMonthEl.textContent = state.currentDate.toLocaleDateString('ru-RU', { 
        month: 'long', 
        year: 'numeric' 
    });
    
    const firstDay = new Date(year, month, 1);
    const lastDay = new Date(year, month + 1, 0);
    const daysInMonth = lastDay.getDate();
    const firstDayOfWeek = (firstDay.getDay() + 6) % 7;
    
    let calendarHTML = '';
    
    for (let i = 0; i < firstDayOfWeek; i++) {
        calendarHTML += '<div class="calendar-day empty"></div>';
    }
    
    for (let day = 1; day <= daysInMonth; day++) {
        const dateStr = `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
        const completedCount = getCompletedHabitsForDate(dateStr);
        const isToday = dateStr === getTodayDate();
        const completionRate = state.habits.length > 0 ? (completedCount / state.habits.length) * 100 : 0;
        
        let statusClass = '';
        if (completionRate === 100) statusClass = 'perfect';
        else if (completionRate >= 50) statusClass = 'good';
        else if (completionRate > 0) statusClass = 'partial';
        
        const activityClass = completedCount >= state.habits.length * 0.8 && state.habits.length > 0 ? 'high-activity' : '';
        
        calendarHTML += `
            <div class="calendar-day ${isToday ? 'today' : ''} ${activityClass}" 
                 title="${dateStr}: ${completedCount} из ${state.habits.length} привычек выполнено">
                <span class="date">${day}</span>
                <div class="day-status ${statusClass}">
                    ${completedCount > 0 ? completedCount : ''}
                </div>
            </div>
        `;
    }
    
    elements.calendarGrid.innerHTML = calendarHTML;
}

function changeMonth(direction) {
    state.currentDate.setMonth(state.currentDate.getMonth() + direction);
    renderCalendar();
}

function updateCategorySelects() {
    if (!elements.habitCategory) return;
    
    elements.habitCategory.innerHTML = state.categories.map(category => 
        `<option value="${category.name}" style="color: ${category.color}">${category.name}</option>`
    ).join('') + `
        <option value="CREATE_NEW" style="color: #03dac6; font-weight: bold;">
            + Создать новую категорию
        </option>
    `;
    
    elements.habitCategory.addEventListener('change', handleCategoryChange);
}

function updateCategoryFilters() {
    const filterControls = document.querySelector('.filter-controls');
    if (!filterControls) return;
    
    const existingCategoryFilters = filterControls.querySelectorAll('.filter-btn[data-category]');
    existingCategoryFilters.forEach(btn => btn.remove());
    
    const existingManagementBtn = filterControls.querySelector('.category-management-btn');
    if (existingManagementBtn) {
        existingManagementBtn.remove();
    }
    
    const managementBtn = document.createElement('button');
    managementBtn.className = 'filter-btn category-management-btn';
    managementBtn.innerHTML = '<i class="fas fa-cog"></i>';
    managementBtn.title = 'Управление категориями';
    managementBtn.addEventListener('click', showCategoryManagement);
    filterControls.appendChild(managementBtn);
    
    state.categories.forEach(category => {
        const btn = document.createElement('button');
        btn.className = 'filter-btn';
        btn.dataset.filter = category.name;
        btn.dataset.category = 'true';
        btn.textContent = category.name;
        btn.style.borderColor = category.color;
        filterControls.insertBefore(btn, managementBtn);
    });
}

function getHabitCompletionsCount(habitId) {
    return (state.habitCompletions[habitId]?.length || 0);
}

function isHabitCompletedToday(habitId) {
    const today = getTodayDate();
    const completions = state.habitCompletions[habitId] || [];
    return completions.includes(today);
}

function getCompletedHabitsForDate(date) {
    return state.habits.reduce((count, habit) => 
        count + (state.habitCompletions[habit.id]?.includes(date) ? 1 : 0), 0
    );
}

function calculateCompletionRate(habit) {
    const totalCompletions = getHabitCompletionsCount(habit.id);
    if (!habit.created_at || totalCompletions === 0) {
        return 0;
    }
    
    const createdDate = new Date(habit.created_at);
    const today = new Date();
    const daysSinceCreation = Math.max(1, Math.ceil((today - createdDate) / (1000 * 60 * 60 * 24)));
    
    return Math.min(100, Math.round((totalCompletions / daysSinceCreation) * 100));
}

function calculateCurrentStreak(habitId) {
    const completions = state.habitCompletions[habitId];
    if (!completions || completions.length === 0) return 0;
    
    const dates = [...completions].sort().reverse();
    let streak = 0;
    const today = new Date();
    let checkingDate = new Date(today);
    
    for (let i = 0; i < dates.length; i++) {
        const habitDate = new Date(dates[i]);
        const expectedDate = new Date(checkingDate);
        
        if (habitDate.toISOString().split('T')[0] === expectedDate.toISOString().split('T')[0]) {
            streak++;
            checkingDate.setDate(checkingDate.getDate() - 1);
        } else {
            break;
        }
    }
    
    return streak;
}

function getCategoryName(category) {
    const categoryObj = state.categories.find(cat => cat.name === category);
    return categoryObj ? categoryObj.name : category;
}

function getTodayDate() {
    const now = new Date();
    const year = now.getFullYear();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

function escapeHtml(unsafe) {
    return unsafe
        .replace(/&/g, "&")
        .replace(/</g, "<")
        .replace(/>/g, ">")
        .replace(/"/g, "\"")
        .replace(/'/g, "'");
}

function createModal(title, content) {
    const modal = document.createElement('div');
    modal.className = 'modal show';
    modal.innerHTML = `
        <div class="modal-content">
            <div class="modal-header">
                <h3>${title}</h3>
                <button class="close-btn" onclick="this.closest('.modal').remove()">×</button>
            </div>
            <div class="modal-body">${content}</div>
        </div>
    `;
    document.body.appendChild(modal);
    return modal;
}

function showNotification(message, type = 'success') {
    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    notification.textContent = message;
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: ${type === 'error' ? '#cf6679' : '#03dac6'};
        color: #121212;
        padding: 15px 25px;
        border-radius: 10px;
        z-index: 1000;
        font-weight: bold;
        animation: slideIn 0.3s ease;
    `;
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}

function showCategoryManagement() {
    const modal = createModal(
        'Управление категориями',
        `
        <div class="categories-list">
            ${state.categories.map(category => `
                <div class="category-item" data-id="${category.id}">
                    <div class="category-info">
                        <span class="category-name" style="color: ${category.color}">${category.name}</span>
                        <span class="category-stats">${getHabitsCountByCategory(category.name)} привычек</span>
                    </div>
                    <div class="category-actions">
                        <button class="action-btn edit-category-btn" data-id="${category.id}" title="Редактировать"><i class="fas fa-edit"></i></button>
                        <button class="action-btn delete-category-btn" data-id="${category.id}" title="Удалить"><i class="fas fa-trash"></i></button>
                    </div>
                </div>
            `).join('')}
        </div>
        <div class="modal-actions">
            <button class="add-category-btn"><i class="fas fa-plus"></i> Добавить категорию</button>
        </div>
        `
    );
    
    modal.querySelector('.add-category-btn').addEventListener('click', () => {
        modal.remove();
        createNewCategory();
    });
    
    modal.querySelectorAll('.edit-category-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const categoryId = btn.dataset.id;
            modal.remove();
            editCategory(categoryId);
        });
    });
    
    modal.querySelectorAll('.delete-category-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const categoryId = btn.dataset.id;
            const category = state.categories.find(c => c.id == categoryId);
            if (category && confirm(`Удалить категорию "${category.name}"?`)) {
                deleteCategory(categoryId);
                modal.remove();
            }
        });
    });
}

function getHabitsCountByCategory(categoryName) {
    return state.habits.filter(habit => habit.category === categoryName).length;
}

async function editCategory(categoryId) {
    const category = state.categories.find(c => c.id == categoryId);
    if (!category) {
        showNotification('Категория не найдена', 'error');
        return;
    }
    
    const modal = createModal(
        'Редактировать категорию',
        `
        <form id="editCategoryForm" style="max-width: 400px;">
            <div class="form-group">
                <label>Название категории:</label>
                <input type="text" id="editCategoryName" value="${category.name}" required style="width: 100%; padding: 8px; box-sizing: border-box;">
            </div>
            <div class="form-group">
                <label>Цвет:</label>
                <input type="color" id="editCategoryColor" value="${category.color}" style="width: 100%; height: 40px; padding: 5px; box-sizing: border-box;">
            </div>
            <div class="form-actions" style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 15px;">
                <button type="button" onclick="this.closest('.modal').remove()" style="padding: 8px 16px;">Отмена</button>
                <button type="submit" style="padding: 8px 16px;">Сохранить</button>
            </div>
        </form>
        `
    );
    
    modal.querySelector('#editCategoryForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const newName = document.getElementById('editCategoryName').value.trim();
        const newColor = document.getElementById('editCategoryColor').value;
        
        if (newName.length < 2) {
            showNotification('Название должно содержать минимум 2 символа', 'error');
            return;
        }
        
        try {
            const result = await putRequest('categories/' + categoryId, { 
                name: newName, 
                color: newColor, 
                icon: '📌' 
            });
            
            if (result.success) {
                await loadCategories();
                state.habits.forEach(habit => {
                    if (habit.category === category.name) {
                        habit.category = newName;
                    }
                });
                
                modal.remove();
                renderHabits();
                showNotification('Категория обновлена');
            } else {
                showNotification('Ошибка: ' + (result.error || 'Неизвестная ошибка'), 'error');
            }
        } catch (error) {
            console.error('Ошибка обновления категории:', error);
        }
    });
}

async function deleteCategory(categoryId) {
    const category = state.categories.find(c => c.id == categoryId);
    if (!category) {
        showNotification('Категория не найдена', 'error');
        return;
    }
    
    try {
        const result = await deleteRequest('categories/' + categoryId);
        
        if (result.success) {
            await loadCategories();
            renderHabits();
            showNotification('Категория удалена');
        } else {
            showNotification('Ошибка: ' + (result.error || 'Неизвестная ошибка'), 'error');
        }
    } catch (error) {
        console.error('Ошибка удаления категории:', error);
    }
}

function renderWeekChart(weekData) {
    const weekChartEl = document.getElementById('weekChart');
    if (!weekChartEl) return;
    
    const dayNames = ['Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Вс'];
    const dayKeys = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
    const maxValue = Math.max(...Object.values(weekData));
    const maxHeight = 150; 
    
    let chartHTML = '<div class="week-chart-bars">';
    dayKeys.forEach((day, index) => {
        const value = weekData[day] || 0;
        const height = maxValue > 0 ? (value / maxValue) * maxHeight : 0;
        
        chartHTML += `
            <div class="chart-bar-container">
                <div class="chart-bar" style="height: ${height}px; background: var(--primary);"></div>
                <div class="chart-value">${value}</div>
                <div class="chart-label">${dayNames[index]}</div>
            </div>
        `;
    });
    chartHTML += '</div>';
    
    weekChartEl.innerHTML = chartHTML;
    
    if (!document.querySelector('#chart-styles')) {
        const chartStyle = document.createElement('style');
        chartStyle.id = 'chart-styles';
        chartStyle.textContent = `
            .week-chart-bars {
                display: flex;
                align-items: end;
                justify-content: center;
                height: 200px;
                padding: 10px;
                gap: 4px;
                width: 100%;
            }
            .chart-bar-container {
                display: flex;
                flex-direction: column;
                align-items: center;
                flex: 1;
                max-width: 200px;
                min-width: 60px;
            }
            .chart-bar {
                width: 100%;
                height: 30px;
                border-radius: 4px 4px 0 0;
                background: var(--primary);
                margin-bottom: 5px;
            }
            .chart-value {
                color: var(--text-primary);
                font-size: 0.8rem;
                font-weight: bold;
                margin-bottom: 3px;
            }
            .chart-label {
                color: var(--text-secondary);
                font-size: 0.75rem;
                text-align: center;
            }
        `;
        document.head.appendChild(chartStyle);
    }
}

function renderHabitsProgressChart(habitsProgress) {
    const habitsProgressEl = document.getElementById('habitsProgress');
    if (!habitsProgressEl) return;
    
    if (!habitsProgress || habitsProgress.length === 0) {
        habitsProgressEl.innerHTML = '<div class="no-data">Нет данных для отображения</div>';
        return;
    }
    
    let chartHTML = '<div class="habits-progress-list">';
    habitsProgress.forEach(habit => {
        const completionRate = habit.completionRate || 0;
        const currentStreak = habit.currentStreak || 0;
        
        chartHTML += `
            <div class="habit-progress-item">
                <div class="habit-progress-header">
                    <span class="habit-progress-name">${escapeHtml(habit.name)}</span>
                    <span class="habit-progress-rate">${completionRate}%</span>
                </div>
                <div class="habit-progress-bar">
                    <div class="habit-progress-fill" style="width: ${completionRate}%; background: var(--secondary);"></div>
                </div>
                <div class="habit-progress-stats">
                    <span class="streak-info"><i class="fas fa-fire"></i> Серия: ${currentStreak} дн.</span>
                    <span class="completions-info">${habit.totalCompletions} выполнений</span>
                </div>
            </div>
        `;
    });
    chartHTML += '</div>';
    
    habitsProgressEl.innerHTML = chartHTML;
    
    if (!document.querySelector('#progress-styles')) {
        const progressStyle = document.createElement('style');
        progressStyle.id = 'progress-styles';
        progressStyle.textContent = `
            .habits-progress-list {
                max-height: 280px;
                overflow-y: auto;
                padding: 15px;
                display: flex;
                flex-wrap: wrap;
                gap: 10px;
                align-items: stretch;
            }
            .habit-progress-item {
                padding: 15px;
                background: rgba(255, 255, 255, 0.05);
                border-radius: 8px;
                border: 1px solid rgba(255, 255, 255, 0.1);
                flex: 1 1 200px;
                min-width: 180px;
                max-width: none;
                box-sizing: border-box;
            }
            .habit-progress-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                margin-bottom: 8px;
            }
            .habit-progress-name {
                color: var(--text-primary);
                font-weight: 600;
                font-size: 1rem;
                flex: 1;
                margin-right: 10px;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }
            .habit-progress-rate {
                color: var(--secondary);
                font-weight: bold;
                font-size: 0.95rem;
            }
            .habit-progress-bar {
                height: 12px;
                background: rgba(255, 255, 255, 0.1);
                border-radius: 6px;
                overflow: hidden;
                margin-bottom: 8px;
            }
            .habit-progress-fill {
                height: 100%;
                border-radius: 6px;
                background: var(--secondary);
            }
            .habit-progress-stats {
                display: flex;
                justify-content: space-between;
                font-size: 0.85rem;
                color: var(--text-secondary);
            }
            .streak-info {
                color: var(--accent);
                font-weight: 500;
            }
            .completions-info {
                color: var(--text-secondary);
            }
            .no-data {
                text-align: center;
                color: var(--text-secondary);
                font-style: italic;
                padding: 40px 20px;
                font-size: 0.9rem;
            }
            @media (max-width: 600px) {
                .habits-progress-list {
                    flex-direction: column;
                }
                .habit-progress-item {
                    flex: none;
                    width: 100%;
                }
            }
            @media (max-width: 400px) {
                .habits-progress-list {
                    padding: 10px;
                    gap: 8px;
                }
                .habit-progress-item {
                    padding: 12px;
                    min-width: 140px;
                }
            }
        `;
        document.head.appendChild(progressStyle);
    }
}

if (!document.querySelector('#app-styles')) {
    const styleSheet = document.createElement('style');
    styleSheet.id = 'app-styles';
    styleSheet.textContent = `
        .empty-state {
            text-align: center;
            color: #a0a0a0;
            font-style: italic;
            padding: 60px 20px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 20px;
            border: 2px dashed rgba(255, 255, 255, 0.1);
            grid-column: 1 / -1;
        }
    `;
    document.head.appendChild(styleSheet);
}

console.log('main.js загружен с улучшенной обработкой AJAX через Axios');