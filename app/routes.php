<?php
return [
    ['GET', '/', 'handleHome'],
    ['GET', '/login', 'handleLoginPage'],
    ['POST', '/login', 'handleLogin'],
    ['GET', '/register', 'handleRegisterPage'],
    ['POST', '/register', 'handleRegister'],
    ['GET', '/logout', 'handleLogout'],
    ['GET', '/dashboard', 'handleDashboard'],
    ['GET', '/api/habits', 'handleApiGetHabits'],
    ['POST', '/api/habits', 'handleApiCreateHabit'],
    ['PUT', '/api/habits/{id}', 'handleApiUpdateHabit'],
    ['POST', '/api/habits/{id}/complete', 'handleApiCompleteHabit'],
    
    ['GET', '/api/completions', 'handleApiGetCompletions'],
    ['GET', '/api/stats', 'handleApiGetStats'],
    ['GET', '/api/categories', 'handleApiGetCategories'],
    ['POST', '/api/categories', 'handleApiCreateCategory'],
    ['PUT', '/api/categories/{id}', 'handleApiUpdateCategory'],
    ['DELETE', '/api/habits/{id}', 'handleApiDeleteHabit'],
    ['DELETE', '/api/habits/{id}/complete', 'handleApiUndoCompletion'],
    ['DELETE', '/api/categories/{id}', 'handleApiDeleteCategory'],
];