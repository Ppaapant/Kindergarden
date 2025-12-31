<?php
// Перевіряємо чи передано ID через GET, якщо так - одразу перенаправляємо на script_edit_step2.php
if (isset($_GET['id']) && !empty($_GET['id']) && is_numeric($_GET['id'])) {
    // Якщо ID передано через GET, одразу відправляємо на обробку
    header('Location: script_edit_step2.php?id=' . intval($_GET['id']));
    exit();
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Редагування даних дитини</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/form_edit_child.css">
    <style>
        .search-container {
            position: relative;
            margin-bottom: 30px;
        }
        
        .search-input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s ease;
        }
        
        .search-input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .search-results {
            margin-top: 20px;
            max-height: 500px;
            overflow-y: auto;
        }
        
        .result-item {
            background: white;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
            transition: all 0.3s;
            cursor: pointer;
        }
        
        .result-item:hover {
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transform: translateY(-2px);
            border-color: #667eea;
        }
        
        .result-item-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .result-name {
            font-size: 18px;
            font-weight: 600;
            color: #212529;
        }
        
        .result-id {
            font-size: 14px;
            color: #6c757d;
            background: #f8f9fa;
            padding: 4px 8px;
            border-radius: 4px;
        }
        
        .result-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
            font-size: 14px;
            color: #495057;
        }
        
        .result-detail {
            display: flex;
            flex-direction: column;
        }
        
        .result-detail-label {
            font-weight: 600;
            color: #6c757d;
            margin-bottom: 4px;
        }
        
        .no-results {
            text-align: center;
            padding: 40px;
            color: #6c757d;
        }
        
        .loading {
            text-align: center;
            padding: 20px;
            color: #667eea;
        }
        
        .search-hint {
            font-size: 12px;
            color: #6c757d;
            margin-top: 5px;
        }
        
        .edit-badge {
            background: #28a745;
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
            margin-left: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h3><i class="fas fa-edit"></i> Редагування даних дитини</h3>
        <div class="search-container">
            <input type="text" 
                   id="searchInput" 
                   class="search-input" 
                   placeholder="Введіть прізвище або ім'я дитини для пошуку..."
                   autocomplete="off">
            <div class="search-hint">Результати пошуку з'являться автоматично під час введення. Натисніть на дитину для редагування.</div>
            </div>
        
        <div id="searchResults" class="search-results"></div>
        
        <a href="dashboard_director.php" class="btn-back">На головну</a>
    </div>
    
    <script>
        const searchInput = document.getElementById('searchInput');
        const searchResults = document.getElementById('searchResults');
        let searchTimeout;
        
        searchInput.addEventListener('input', function() {
            const query = this.value.trim();
            
            // Очищаємо попередній таймер
            clearTimeout(searchTimeout);
            
            // Очищаємо результати якщо поле порожнє
            if (query.length === 0) {
                searchResults.innerHTML = '';
                return;
            }
            
            // Показуємо індикатор завантаження
            if (query.length >= 2) {
                searchResults.innerHTML = '<div class="loading"><i class="fas fa-spinner fa-spin"></i> Пошук...</div>';
                
                // Затримка перед пошуком (debounce)
                searchTimeout = setTimeout(() => {
                    performSearch(query);
                }, 300);
            }
        });
        
        function performSearch(query) {
            fetch(`search_child_api.php?q=${encodeURIComponent(query)}`)
                .then(response => response.json())
                .then(data => {
                    displayResults(data, query);
                })
                .catch(error => {
                    console.error('Помилка пошуку:', error);
                    searchResults.innerHTML = '<div class="no-results">Помилка під час пошуку</div>';
                });
        }
        
        function displayResults(children, query) {
            if (children.length === 0) {
                searchResults.innerHTML = `
                    <div class="no-results">
                        <div style="font-size: 48px; margin-bottom: 10px;"><i class="fas fa-search"></i></div>
                        <div>Нічого не знайдено за запитом "<strong>${escapeHtml(query)}</strong>"</div>
                        <div style="font-size: 12px; margin-top: 10px; color: #adb5bd;">Спробуйте інший запит</div>
                    </div>
                `;
                return;
            }
            
            let html = `<div style="margin-bottom: 15px; color: #6c757d; font-size: 14px;">
                           Знайдено: <strong>${children.length}</strong> ${children.length === 1 ? 'дитину' : 'дітей'}
                       </div>`;
            
            children.forEach(child => {
                html += `
                    <div class="result-item" onclick="editChild(${child.id})">
                        <div class="result-item-header">
                            <div class="result-name">
                                ${escapeHtml(child.prizvyshche)} ${escapeHtml(child.imya)}
                                <span class="edit-badge"><i class="fas fa-edit"></i> Редагувати</span>
                            </div>
                            <div class="result-id">ID: ${child.id}</div>
                        </div>
                        <div class="result-details">
                            <div class="result-detail">
                                <span class="result-detail-label">Група:</span>
                                <span>${escapeHtml(child.grupa)}</span>
                            </div>
                            <div class="result-detail">
                                <span class="result-detail-label">Батьки:</span>
                                <span>${escapeHtml(child.batky)}</span>
                            </div>
                            <div class="result-detail">
                                <span class="result-detail-label">Телефон:</span>
                                <span>${escapeHtml(child.telefon)}</span>
                            </div>
                            <div class="result-detail">
                                <span class="result-detail-label">Дата вступу:</span>
                                <span>${escapeHtml(child.data_vstupu)}</span>
                            </div>
                        </div>
                    </div>
                `;
            });
            
            searchResults.innerHTML = html;
        }
        
        function editChild(id) {
            // Перехід до редагування дитини
            window.location.href = `script_edit_step2.php?id=${id}`;
        }
        
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
    </script>
</body>
</html>
