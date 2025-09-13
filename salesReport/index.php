<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Отчет по продажам</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Временные стили для модального окна */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1000;
        }

        .modal-content {
            background-color: #fff;
            margin: 15% auto;
            padding: 20px;
            width: 70%;
            max-width: 500px;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.3);
        }

        .modal-close {
            float: right;
            font-size: 24px;
            cursor: pointer;
        }

        .modal ul {
            list-style-type: none;
            padding: 0;
        }

        .modal li {
            margin: 10px 0;
        }

        .report-table td {
            cursor: pointer;
            padding: 8px;
            text-align: right;
        }

        .report-table td:hover {
            background-color: #f5f5f5;
        }
    </style>
</head>
<body>
<div class="report-container">
    <h1>Отчет по продажам</h1>

    <div class="error" id="error-message"></div>

    <form id="report-form" class="report-form">
        <div class="form-group">
            <label>Выберите период для отчета</label>
            <div class="date-inputs">
                <input type="date" id="date-from" name="date_from" required>
                <span>по</span>
                <input type="date" id="date-to" name="date_to" required>
            </div>
        </div>

        <div class="users-container">
            <label>Укажите ответственных для сравнения или выберите всех</label>

            <div class="checkbox-item">
                <input type="checkbox" id="all-department" name="all_department">
                <label for="all-department">весь отдел</label>
            </div>

            <div class="user-selection" id="user-selection">
                <div class="user-select-row">
                    <select name="users[]" class="user-select">
                        <option value="">Выберите пользователя</option>
                    </select>
                    <button type="button" class="remove-user" style="display: none;">×</button>
                </div>
            </div>

            <button type="button" class="add-user-btn" id="add-user-btn">Добавить пользователя</button>
        </div>

        <button type="submit">Сформировать</button>
    </form>

    <div class="report-results" id="report-results">
        <h2>Результаты отчета</h2>
        <div id="report-data"></div>
    </div>

    <!-- Модальное окно -->
    <div id="detailsModal" class="modal">
        <div class="modal-content">
            <span class="modal-close" onclick="closeModal()">&times;</span>
            <h3>Детали</h3>
            <ul id="modal-details"></ul>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('report-form');
        const userSelection = document.getElementById('user-selection');
        const addUserBtn = document.getElementById('add-user-btn');
        const allDepartmentCheckbox = document.getElementById('all-department');
        const reportResults = document.getElementById('report-results');
        const reportContainer = document.getElementById('report-data');
        const submitButton = form.querySelector('button[type="submit"]');
        const errorMessage = document.getElementById('error-message');
        const modal = document.getElementById('detailsModal');
        const modalDetails = document.getElementById('modal-details');

        let users = [];

        // Устанавливаем текущую дату как значение по умолчанию
        const today = new Date();
        const oneWeekAgo = new Date();
        oneWeekAgo.setDate(today.getDate() - 7);

        document.getElementById('date-from').valueAsDate = oneWeekAgo;
        document.getElementById('date-to').valueAsDate = today;

        function showError(message) {
            errorMessage.textContent = message;
            errorMessage.style.display = 'block';
            setTimeout(() => {
                errorMessage.style.display = 'none';
            }, 5000);
        }

        // Загрузка пользователей с сервера
        fetch('https://255d4ea4453f.ngrok-free.app/salesReport/api/users.php')
            .then(response => {
                if (!response.ok) {
                    throw new Error('Ошибка загрузки пользователей');
                }
                return response.json();
            })
            .then(data => {
                users = data;
                updateUserSelects();
            })
            .catch(error => {
                console.error('Ошибка при загрузке пользователей:', error);
                showError('Не удалось загрузить список пользователей');
            });

        allDepartmentCheckbox.addEventListener('change', function() {
            const userSelects = document.querySelectorAll('.user-select');
            const removeButtons = document.querySelectorAll('.remove-user');

            userSelects.forEach(select => {
                select.disabled = this.checked;
                if (this.checked) {
                    select.value = '';
                }
            });

            removeButtons.forEach(button => {
                button.style.display = this.checked ? 'none' : 'block';
            });

            addUserBtn.style.display = this.checked ? 'none' : 'block';
        });

        addUserBtn.addEventListener('click', function() {
            const newRow = document.createElement('div');
            newRow.className = 'user-select-row';

            const select = document.createElement('select');
            select.name = 'users[]';
            select.className = 'user-select';

            const defaultOption = document.createElement('option');
            defaultOption.value = '';
            defaultOption.textContent = 'Выберите пользователя';
            select.appendChild(defaultOption);

            users.forEach(user => {
                const option = document.createElement('option');
                option.value = user.id;
                option.textContent = user.name;
                select.appendChild(option);
            });

            const removeButton = document.createElement('button');
            removeButton.type = 'button';
            removeButton.className = 'remove-user';
            removeButton.textContent = '×';
            removeButton.addEventListener('click', function() {
                newRow.remove();
                updateRemoveButtonsVisibility();
            });

            newRow.appendChild(select);
            newRow.appendChild(removeButton);

            userSelection.appendChild(newRow);
            updateRemoveButtonsVisibility();
        });

        function updateRemoveButtonsVisibility() {
            const rows = document.querySelectorAll('.user-select-row');
            const removeButtons = document.querySelectorAll('.remove-user');

            if (rows.length > 1) {
                removeButtons.forEach(button => {
                    button.style.display = 'block';
                });
            } else {
                removeButtons.forEach(button => {
                    button.style.display = 'none';
                });
            }
        }

        function updateUserSelects() {
            const userSelects = document.querySelectorAll('.user-select');

            userSelects.forEach(select => {
                const currentValue = select.value;

                while (select.options.length > 0) {
                    select.remove(0);
                }

                const defaultOption = document.createElement('option');
                defaultOption.value = '';
                defaultOption.textContent = 'Выберите пользователя';
                select.appendChild(defaultOption);

                users.forEach(user => {
                    const option = document.createElement('option');
                    option.value = user.id;
                    option.textContent = user.name;
                    option.selected = (user.id == currentValue);
                    select.appendChild(option);
                });
            });
        }

        form.addEventListener('submit', function(e) {
            e.preventDefault();

            const dateFrom = document.getElementById('date-from').value;
            const dateTo = document.getElementById('date-to').value;
            const allDepartment = document.getElementById('all-department').checked;

            let userIds = [];
            if (!allDepartment) {
                const userSelects = document.querySelectorAll('.user-select');
                userSelects.forEach(select => {
                    if (select.value) {
                        userIds.push(select.value);
                    }
                });

                if (userIds.length === 0) {
                    showError('Выберите хотя бы одного пользователя или отметьте "весь отдел"');
                    return;
                }
            }

            const requestData = {
                date_from: dateFrom,
                date_to: dateTo,
                all_department: allDepartment,
                user_ids: userIds
            };

            form.querySelectorAll('input, select, button').forEach(element => {
                element.disabled = true;
            });
            submitButton.disabled = true;

            fetch('https://255d4ea4453f.ngrok-free.app/salesReport/api/report.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(requestData)
            })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Ошибка при формировании отчета');
                    }
                    return response.json();
                })
                .then(data => {
                    displayReport(data);
                })
                .catch(error => {
                    console.error('Ошибка при формировании отчета:', error);
                    showError('Не удалось сформировать отчет');
                }).finally(() => {
                form.querySelectorAll('input, select, button').forEach(element => {
                    if (element === allDepartmentCheckbox) {
                        element.disabled = false;
                        return;
                    }
                    if (element.tagName.toLowerCase() === 'select') {
                        element.disabled = allDepartmentCheckbox.checked;
                        return;
                    }
                    if (element === addUserBtn) {
                        element.style.display = allDepartmentCheckbox.checked ? 'none' : 'block';
                        element.disabled = false;
                        return;
                    }
                    element.disabled = false;
                });
                submitButton.disabled = false;
            });
        });

        // Отображение результатов отчета с поддержкой деталей
        function displayReport(responseData) {
            const container = reportContainer;
            container.innerHTML = '';

            if (!responseData || typeof responseData !== 'object' || (Array.isArray(responseData) && responseData.length === 0)) {
                showError('Неверный формат данных от сервера или пустой отчет');
                reportResults.style.display = 'none';
                return;
            }

            if (responseData.data && typeof responseData.data === 'object') {
                responseData = responseData.data;
            }

            const firstUserReport = Object.values(responseData)[0] || {};
            const metrics = Object.keys(firstUserReport);

            const table = document.createElement('table');
            table.className = 'report-table';

            const thead = document.createElement('thead');
            const headerRow = document.createElement('tr');
            const emptyHeader = document.createElement('th');
            headerRow.appendChild(emptyHeader);

            const userIds = Object.keys(responseData);
            userIds.forEach(userId => {
                const userName = users.find(u => u.id == userId)?.name || `Пользователь ${userId}`;
                const th = document.createElement('th');
                th.textContent = userName;
                headerRow.appendChild(th);
            });
            thead.appendChild(headerRow);
            table.appendChild(thead);

            const tbody = document.createElement('tbody');
            metrics.forEach(metric => {
                const row = document.createElement('tr');
                const metricHeader = document.createElement('td');
                metricHeader.textContent = metric;
                metricHeader.style.fontWeight = 'bold';
                metricHeader.style.width = '300px';
                row.appendChild(metricHeader);

                userIds.forEach(userId => {
                    const value = responseData[userId][metric];
                    const td = document.createElement('td');
                    if (typeof value === 'object' && value.count !== undefined && value.details) {
                        td.textContent = value.count.toLocaleString('ru-RU');
                        td.setAttribute('data-details', JSON.stringify(value.details));
                        td.onclick = function() {
                            showModal(this);
                        };
                    } else {
                        td.textContent = typeof value === 'number' ? value.toLocaleString('ru-RU') : value;
                    }
                    row.appendChild(td);
                });
                tbody.appendChild(row);
            });
            table.appendChild(tbody);

            container.appendChild(table);
            reportResults.style.display = 'block';
        }

        // Отображение модального окна
        function showModal(td) {
            const details = JSON.parse(td.getAttribute('data-details') || '[]');
            modalDetails.innerHTML = '';
            if (details.length === 0) {
                modalDetails.innerHTML = '<li>Нет доступных деталей</li>';
            } else {
                details.forEach(item => {
                    const li = document.createElement('li');
                    li.textContent = `ID: ${item.id}, Дата создания: ${item.created_at}`;
                    modalDetails.appendChild(li);
                });
            }
            modal.style.display = 'block';
        }

        // Закрытие модального окна
        window.closeModal = function() {
            modal.style.display = 'none';
        };

        // Закрытие модального окна при клике вне его
        window.addEventListener('click', function(event) {
            if (event.target === modal) {
                modal.style.display = 'none';
            }
        });
    });
</script>
</body>
</html>