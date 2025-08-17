// Global variables
let currentSecretId = null;
let isEditMode = false;
let currentPage = 1;
let totalPages = 1;
let currentSearch = '';
let currentSort = 'updated_desc';

// Current logs pagination
let currentLogsPage = 1;
let totalLogsPages = 1;

// Initialize the application
document.addEventListener('DOMContentLoaded', function() {
    initializeApp();
});

function initializeApp() {
    setupEventListeners();
    setupHamburgerMenu();
    showView('query'); // Default to query view
    loadSecrets();
}

// Setup hamburger menu functionality
function setupHamburgerMenu() {
    const hamburgerIcon = document.getElementById('hamburgerIcon');
    const menuContent = document.getElementById('menuContent');
    const menuOverlay = document.getElementById('menuOverlay');
    const menuItems = document.querySelectorAll('.menu-item');

    // Toggle menu
    hamburgerIcon.addEventListener('click', function() {
        const isActive = menuContent.classList.contains('active');
        
        if (isActive) {
            closeMenu();
        } else {
            openMenu();
        }
    });

    // Close menu when clicking overlay
    menuOverlay.addEventListener('click', closeMenu);

    // Handle menu item clicks
    menuItems.forEach(item => {
        item.addEventListener('click', function(e) {
            e.preventDefault();
            const viewName = this.getAttribute('data-view');
            
            // Update active menu item
            menuItems.forEach(mi => mi.classList.remove('active'));
            this.classList.add('active');
            
            // Show corresponding view
            showView(viewName);
            closeMenu();
        });
    });

    function openMenu() {
        hamburgerIcon.classList.add('active');
        menuContent.classList.add('active');
        menuOverlay.classList.add('active');
    }

    function closeMenu() {
        hamburgerIcon.classList.remove('active');
        menuContent.classList.remove('active');
        menuOverlay.classList.remove('active');
    }
}

// Show specific view
function showView(viewName) {
    // Hide all views
    document.querySelectorAll('.view').forEach(view => {
        view.classList.remove('active');
    });

    // Show selected view
    const targetView = document.getElementById(viewName + 'View');
    if (targetView) {
        targetView.classList.add('active');
    }

    // Load data based on view
    switch(viewName) {
        case 'query':
            loadSecrets();
            break;
        case 'add':
            resetForm();
            break;
        case 'logs':
            loadLogs();
            break;
    }
}

// Setup event listeners
function setupEventListeners() {
    // Form submission
    const secretForm = document.getElementById('secretForm');
    if (secretForm) {
        secretForm.addEventListener('submit', handleFormSubmit);
    }

    // Add secret item button
    const addSecretItemBtn = document.getElementById('addSecretItem');
    if (addSecretItemBtn) {
        addSecretItemBtn.addEventListener('click', addSecretItem);
    }

    // Search functionality
    const searchBtn = document.getElementById('searchBtn');
    const searchInput = document.getElementById('searchInput');
    if (searchBtn && searchInput) {
        searchBtn.addEventListener('click', performSearch);
        searchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                performSearch();
            }
        });
    }

    // Sort functionality
    const sortSelect = document.getElementById('sortSelect');
    if (sortSelect) {
        sortSelect.addEventListener('change', function() {
            currentSort = this.value;
            currentPage = 1;
            loadSecrets();
        });
    }

    // Pagination
    const prevPageBtn = document.getElementById('prevPage');
    const nextPageBtn = document.getElementById('nextPage');
    if (prevPageBtn && nextPageBtn) {
        prevPageBtn.addEventListener('click', () => {
            if (currentPage > 1) {
                currentPage--;
                loadSecrets();
            }
        });

        nextPageBtn.addEventListener('click', () => {
            if (currentPage < totalPages) {
                currentPage++;
                loadSecrets();
            }
        });
    }

    // Logs pagination
    const prevLogsPageBtn = document.getElementById('prevLogsPage');
    const nextLogsPageBtn = document.getElementById('nextLogsPage');
    if (prevLogsPageBtn && nextLogsPageBtn) {
        prevLogsPageBtn.addEventListener('click', () => {
            if (currentLogsPage > 1) {
                currentLogsPage--;
                loadLogs();
            }
        });

        nextLogsPageBtn.addEventListener('click', () => {
            if (currentLogsPage < totalLogsPages) {
                currentLogsPage++;
                loadLogs();
            }
        });
    }

    // Logs filter
    const filterLogsBtn = document.getElementById('filterLogsBtn');
    if (filterLogsBtn) {
        filterLogsBtn.addEventListener('click', function() {
            currentLogsPage = 1;
            loadLogs();
        });
    }

    // Modal functionality
    setupModalEventListeners();
}

// Setup modal event listeners
function setupModalEventListeners() {
    // Secret modal
    const secretModal = document.getElementById('secretModal');
    const renameModal = document.getElementById('renameModal');
    
    // Close buttons
    document.querySelectorAll('.close, .modal-close').forEach(btn => {
        btn.addEventListener('click', function() {
            closeModal(secretModal);
            closeModal(renameModal);
        });
    });

    // Edit button
    const editBtn = document.getElementById('editSecretBtn');
    if (editBtn) {
        editBtn.addEventListener('click', function() {
            if (currentSecretId) {
                editSecret(currentSecretId);
                closeModal(secretModal);
            }
        });
    }

    // Rename button
    const renameBtn = document.getElementById('renameSecretBtn');
    if (renameBtn) {
        renameBtn.addEventListener('click', function() {
            if (currentSecretId) {
                showRenameModal();
            }
        });
    }

    // Delete button
    const deleteBtn = document.getElementById('deleteSecretBtn');
    if (deleteBtn) {
        deleteBtn.addEventListener('click', function() {
            if (currentSecretId && confirm('確定要刪除這個 Secret 嗎？此操作無法復原。')) {
                deleteSecret(currentSecretId);
                closeModal(secretModal);
            }
        });
    }

    // Confirm rename button
    const confirmRenameBtn = document.getElementById('confirmRenameBtn');
    if (confirmRenameBtn) {
        confirmRenameBtn.addEventListener('click', handleRename);
    }

    // Rename form submission
    const renameForm = document.getElementById('renameForm');
    if (renameForm) {
        renameForm.addEventListener('submit', function(e) {
            e.preventDefault();
            handleRename();
        });
    }

    // Cancel edit button
    const cancelEditBtn = document.getElementById('cancelEdit');
    if (cancelEditBtn) {
        cancelEditBtn.addEventListener('click', function() {
            resetForm();
            showView('query');
        });
    }

    // Close modal when clicking outside
    window.addEventListener('click', function(e) {
        if (e.target === secretModal) {
            closeModal(secretModal);
        }
        if (e.target === renameModal) {
            closeModal(renameModal);
        }
    });
}

// Add new secret item row
function addSecretItem() {
    const secretItems = document.getElementById('secretItems');
    const newItem = document.createElement('div');
    newItem.className = 'secret-item';
    newItem.innerHTML = `
        <div class="item-row">
            <input type="text" class="item-key" placeholder="Key (例如: api_token)" required>
            <input type="text" class="item-value" placeholder="Value" required>
            <label class="checkbox-label">
                <input type="checkbox" class="item-password-protected">
                <span class="checkmark"></span>
                密碼保護
            </label>
            <button type="button" class="btn-remove" onclick="removeSecretItem(this)">移除</button>
        </div>
    `;
    secretItems.appendChild(newItem);
}

// Remove secret item row
function removeSecretItem(button) {
    const secretItems = document.getElementById('secretItems');
    if (secretItems.children.length > 1) {
        button.closest('.secret-item').remove();
    } else {
        showToast('至少需要保留一個 Secret 項目', 'error');
    }
}

// Handle form submission
async function handleFormSubmit(e) {
    e.preventDefault();
    
    const secretName = document.getElementById('secretName').value.trim();
    const secretDescription = document.getElementById('secretDescription').value.trim();
    
    if (!secretName) {
        showToast('請輸入 Secret 名稱', 'error');
        return;
    }

    // Check for duplicate names (only for new secrets or when name changed)
    if (!isEditMode || (isEditMode && secretName !== getCurrentSecretName())) {
        const isDuplicate = await checkDuplicateName(secretName);
        if (isDuplicate) {
            showError('nameError', 'Secret 名稱已存在，請使用其他名稱');
            return;
        }
    }

    // Collect secret items
    const items = [];
    const itemRows = document.querySelectorAll('.secret-item .item-row');
    
    for (const row of itemRows) {
        const key = row.querySelector('.item-key').value.trim();
        const value = row.querySelector('.item-value').value.trim();
        const isPasswordProtected = row.querySelector('.item-password-protected').checked;
        
        if (!key || !value) {
            showToast('請填寫所有 Secret 項目的 Key 和 Value', 'error');
            return;
        }
        
        items.push({
            key: key,
            value: value,
            is_password_protected: isPasswordProtected
        });
    }

    if (items.length === 0) {
        showToast('至少需要一個 Secret 項目', 'error');
        return;
    }

    const secretData = {
        name: secretName,
        description: secretDescription,
        items: items
    };

    showLoading(true);

    try {
        let response;
        if (isEditMode && currentSecretId) {
            response = await fetch(`api/secrets.php?id=${currentSecretId}`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(secretData)
            });
        } else {
            response = await fetch('api/secrets.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(secretData)
            });
        }

        const result = await response.json();

        if (result.success) {
            showToast(isEditMode ? 'Secret 更新成功！' : 'Secret 建立成功！', 'success');
            resetForm();
            showView('query');
            loadSecrets();
        } else {
            showToast(result.message || '操作失敗', 'error');
        }
    } catch (error) {
        console.error('Error:', error);
        showToast('網路錯誤，請稍後再試', 'error');
    } finally {
        showLoading(false);
    }
}

// Check for duplicate secret names
async function checkDuplicateName(name) {
    try {
        const response = await fetch(`api/secrets.php?check_name=${encodeURIComponent(name)}`);
        const result = await response.json();
        return result.exists;
    } catch (error) {
        console.error('Error checking duplicate name:', error);
        return false;
    }
}

// Get current secret name (for edit mode)
function getCurrentSecretName() {
    if (isEditMode && currentSecretId) {
        return document.getElementById('secretName').value.trim();
    }
    return '';
}

// Show error message
function showError(elementId, message) {
    const errorElement = document.getElementById(elementId);
    if (errorElement) {
        errorElement.textContent = message;
        errorElement.style.display = 'block';
    }
}

// Hide error message
function hideError(elementId) {
    const errorElement = document.getElementById(elementId);
    if (errorElement) {
        errorElement.style.display = 'none';
    }
}

// Reset form
function resetForm() {
    const form = document.getElementById('secretForm');
    if (form) {
        form.reset();
    }
    
    // Reset to single secret item
    const secretItems = document.getElementById('secretItems');
    if (secretItems) {
        secretItems.innerHTML = `
            <div class="secret-item">
                <div class="item-row">
                    <input type="text" class="item-key" placeholder="Key (例如: api_token)" required>
                    <input type="text" class="item-value" placeholder="Value" required>
                    <label class="checkbox-label">
                        <input type="checkbox" class="item-password-protected">
                        <span class="checkmark"></span>
                        密碼保護
                    </label>
                    <button type="button" class="btn-remove" onclick="removeSecretItem(this)">移除</button>
                </div>
            </div>
        `;
    }
    
    // Reset edit mode
    isEditMode = false;
    currentSecretId = null;
    
    const cancelBtn = document.getElementById('cancelEdit');
    if (cancelBtn) {
        cancelBtn.style.display = 'none';
    }
    
    // Hide error messages
    hideError('nameError');
    hideError('renameError');
}

// Perform search
function performSearch() {
    currentSearch = document.getElementById('searchInput').value.trim();
    currentPage = 1;
    loadSecrets();
}

// Load secrets with pagination and search
async function loadSecrets() {
    showLoading(true);
    
    try {
        const params = new URLSearchParams({
            page: currentPage,
            limit: 10,
            search: currentSearch,
            sort: currentSort
        });
        
        const response = await fetch(`api/secrets.php?${params}`);
        const result = await response.json();
        
        if (result.success) {
            displaySecrets(result.data);
            updatePagination(result.pagination);
        } else {
            showToast(result.message || '載入失敗', 'error');
        }
    } catch (error) {
        console.error('Error loading secrets:', error);
        showToast('載入 Secrets 時發生錯誤', 'error');
    } finally {
        showLoading(false);
    }
}

// Display secrets in the list
function displaySecrets(secrets) {
    const secretsList = document.getElementById('secretsList');
    
    if (!secrets || secrets.length === 0) {
        secretsList.innerHTML = `
            <div class="empty-state">
                <h3>尚未建立任何 Secret</h3>
                <p>點擊左上角選單中的「新增 Secret」開始建立您的第一個 Secret</p>
            </div>
        `;
        return;
    }
    
    secretsList.innerHTML = secrets.map(secret => `
        <div class="secret-card" onclick="viewSecret(${secret.id})">
            <div class="secret-card-header">
                <h3>${escapeHtml(secret.name)}</h3>
                <span class="secret-items-count">${secret.items_count} 項目</span>
            </div>
            <p>${escapeHtml(secret.description || '無描述')}</p>
            <div class="secret-meta">
                <span>建立時間: ${formatDateTime(secret.created_at)}</span>
                <span>最後更新: ${formatDateTime(secret.updated_at)}</span>
            </div>
        </div>
    `).join('');
}

// Update pagination controls
function updatePagination(pagination) {
    currentPage = pagination.current_page;
    totalPages = pagination.total_pages;
    
    const pageInfo = document.getElementById('pageInfo');
    const prevBtn = document.getElementById('prevPage');
    const nextBtn = document.getElementById('nextPage');
    const paginationDiv = document.getElementById('pagination');
    
    if (pageInfo) {
        pageInfo.textContent = `第 ${currentPage} 頁，共 ${totalPages} 頁`;
    }
    
    if (prevBtn) {
        prevBtn.disabled = currentPage <= 1;
    }
    
    if (nextBtn) {
        nextBtn.disabled = currentPage >= totalPages;
    }
    
    if (paginationDiv) {
        paginationDiv.style.display = totalPages > 1 ? 'flex' : 'none';
    }
}

// View secret details
async function viewSecret(secretId) {
    showLoading(true);
    
    try {
        const response = await fetch(`api/secrets.php?id=${secretId}`);
        const result = await response.json();
        
        if (result.success) {
            currentSecretId = secretId;
            displaySecretModal(result.data);
            
            // Log the view action
            await logAction('read', 'secret', secretId, result.data.name, `查看 Secret: ${result.data.name}`);
        } else {
            showToast(result.message || '載入失敗', 'error');
        }
    } catch (error) {
        console.error('Error loading secret:', error);
        showToast('載入 Secret 詳細資訊時發生錯誤', 'error');
    } finally {
        showLoading(false);
    }
}

// Display secret in modal
function displaySecretModal(secret) {
    const modalTitle = document.getElementById('modalTitle');
    const modalContent = document.getElementById('modalContent');
    
    if (modalTitle) {
        modalTitle.textContent = secret.name;
    }
    
    if (modalContent) {
        modalContent.innerHTML = `
            <div class="secret-detail">
                <h4>描述</h4>
                <p>${escapeHtml(secret.description || '無描述')}</p>
            </div>
            <div class="secret-detail">
                <h4>Secret 項目</h4>
                <div class="secret-items-list">
                    ${secret.items.map((item, index) => `
                        <div class="secret-item-display">
                            <div class="item-header">
                                <div class="item-key-container">
                                    <span class="item-key">${escapeHtml(item.key)}</span>
                                    ${item.is_password_protected ? '<span class="item-protected">密碼保護</span>' : ''}
                                </div>
                            </div>
                            <div class="item-value-container">
                                <div class="item-value">${escapeHtml(item.display_value)}</div>
                                <button class="copy-btn" data-copy-value="${escapeHtml(item.actual_value)}" data-item-index="${index}" title="複製到剪貼簿">📋</button>
                            </div>
                        </div>
                    `).join('')}
                </div>
            </div>
            <div class="secret-detail">
                <h4>時間資訊</h4>
                <p><strong>建立時間:</strong> ${formatDateTime(secret.created_at)}</p>
                <p><strong>最後更新:</strong> ${formatDateTime(secret.updated_at)}</p>
            </div>
        `;
        
        // Add event listeners for copy buttons
        const copyButtons = modalContent.querySelectorAll('.copy-btn');
        copyButtons.forEach(button => {
            button.addEventListener('click', function() {
                const copyValue = this.getAttribute('data-copy-value');
                copyToClipboard(copyValue, this);
            });
        });
    }
    
    showModal(document.getElementById('secretModal'));
}

// Edit secret
async function editSecret(secretId) {
    showLoading(true);
    
    try {
        const response = await fetch(`api/secrets.php?id=${secretId}`);
        const result = await response.json();
        
        if (result.success) {
            const secret = result.data;
            
            // Switch to add view
            showView('add');
            
            // Fill form with secret data
            document.getElementById('secretName').value = secret.name;
            document.getElementById('secretDescription').value = secret.description || '';
            
            // Clear existing items
            const secretItems = document.getElementById('secretItems');
            secretItems.innerHTML = '';
            
            // Add secret items
            secret.items.forEach(item => {
                const itemDiv = document.createElement('div');
                itemDiv.className = 'secret-item';
                itemDiv.innerHTML = `
                    <div class="item-row">
                        <input type="text" class="item-key" placeholder="Key (例如: api_token)" required value="${escapeHtml(item.key)}">
                        <input type="text" class="item-value" placeholder="Value" required value="${escapeHtml(item.actual_value)}">
                        <label class="checkbox-label">
                            <input type="checkbox" class="item-password-protected" ${item.is_password_protected ? 'checked' : ''}>
                            <span class="checkmark"></span>
                            密碼保護
                        </label>
                        <button type="button" class="btn-remove" onclick="removeSecretItem(this)">移除</button>
                    </div>
                `;
                secretItems.appendChild(itemDiv);
            });
            
            // Set edit mode
            isEditMode = true;
            currentSecretId = secretId;
            
            const cancelBtn = document.getElementById('cancelEdit');
            if (cancelBtn) {
                cancelBtn.style.display = 'inline-block';
            }
            
        } else {
            showToast(result.message || '載入失敗', 'error');
        }
    } catch (error) {
        console.error('Error loading secret for edit:', error);
        showToast('載入 Secret 進行編輯時發生錯誤', 'error');
    } finally {
        showLoading(false);
    }
}

// Show rename modal
function showRenameModal() {
    const currentName = document.getElementById('modalTitle').textContent;
    document.getElementById('newSecretName').value = currentName;
    hideError('renameError');
    showModal(document.getElementById('renameModal'));
}

// Handle rename
async function handleRename() {
    const newName = document.getElementById('newSecretName').value.trim();
    
    if (!newName) {
        showError('renameError', '請輸入新的名稱');
        return;
    }
    
    if (!currentSecretId) {
        showToast('無法取得 Secret ID', 'error');
        return;
    }
    
    // Check for duplicate names
    const isDuplicate = await checkDuplicateName(newName);
    if (isDuplicate) {
        showError('renameError', 'Secret 名稱已存在，請使用其他名稱');
        return;
    }
    
    showLoading(true);
    
    try {
        const response = await fetch(`api/secrets.php?id=${currentSecretId}`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'rename',
                name: newName
            })
        });
        
        const result = await response.json();
        
        if (result.success) {
            showToast('Secret 重新命名成功！', 'success');
            closeModal(document.getElementById('renameModal'));
            closeModal(document.getElementById('secretModal'));
            loadSecrets();
            
            // Log the rename action
            await logAction('rename', 'secret', currentSecretId, newName, `重新命名 Secret 為: ${newName}`);
        } else {
            showError('renameError', result.message || '重新命名失敗');
        }
    } catch (error) {
        console.error('Error renaming secret:', error);
        showError('renameError', '網路錯誤，請稍後再試');
    } finally {
        showLoading(false);
    }
}

// Delete secret
async function deleteSecret(secretId) {
    showLoading(true);
    
    try {
        const response = await fetch(`api/secrets.php?id=${secretId}`, {
            method: 'DELETE'
        });
        
        const result = await response.json();
        
        if (result.success) {
            showToast('Secret 刪除成功！', 'success');
            loadSecrets();
            
            // Log the delete action
            await logAction('delete', 'secret', secretId, result.deleted_name || 'Unknown', `刪除 Secret: ${result.deleted_name || 'Unknown'}`);
        } else {
            showToast(result.message || '刪除失敗', 'error');
        }
    } catch (error) {
        console.error('Error deleting secret:', error);
        showToast('刪除 Secret 時發生錯誤', 'error');
    } finally {
        showLoading(false);
    }
}

// Load logs
async function loadLogs() {
    showLoading(true);
    
    try {
        const dateFrom = document.getElementById('logDateFrom').value;
        const dateTo = document.getElementById('logDateTo').value;
        const actionFilter = document.getElementById('logActionFilter').value;
        
        const params = new URLSearchParams({
            page: currentLogsPage,
            limit: 20
        });
        
        if (dateFrom) params.append('date_from', dateFrom);
        if (dateTo) params.append('date_to', dateTo);
        if (actionFilter) params.append('action', actionFilter);
        
        const response = await fetch(`api/logs.php?${params}`);
        const result = await response.json();
        
        if (result.success) {
            displayLogs(result.data);
            updateLogsPagination(result.pagination);
        } else {
            showToast(result.message || '載入記錄失敗', 'error');
        }
    } catch (error) {
        console.error('Error loading logs:', error);
        showToast('載入操作記錄時發生錯誤', 'error');
    } finally {
        showLoading(false);
    }
}

// Display logs
function displayLogs(logs) {
    const logsList = document.getElementById('logsList');
    
    if (!logs || logs.length === 0) {
        logsList.innerHTML = `
            <div class="empty-state">
                <h3>暫無操作記錄</h3>
                <p>當您開始使用系統時，操作記錄將會顯示在這裡</p>
            </div>
        `;
        return;
    }
    
    logsList.innerHTML = logs.map(log => `
        <div class="log-entry">
            <div class="log-header">
                <span class="log-action ${log.action}">${getActionText(log.action)}</span>
                <span class="log-time">${formatDateTime(log.created_at)}</span>
            </div>
            <div class="log-details">
                <span class="log-target">${escapeHtml(log.target_name)}</span>
                ${log.details ? `<br><small>${escapeHtml(log.details)}</small>` : ''}
            </div>
        </div>
    `).join('');
}

// Update logs pagination
function updateLogsPagination(pagination) {
    currentLogsPage = pagination.current_page;
    totalLogsPages = pagination.total_pages;
    
    const pageInfo = document.getElementById('logsPageInfo');
    const prevBtn = document.getElementById('prevLogsPage');
    const nextBtn = document.getElementById('nextLogsPage');
    const paginationDiv = document.getElementById('logsPagination');
    
    if (pageInfo) {
        pageInfo.textContent = `第 ${currentLogsPage} 頁，共 ${totalLogsPages} 頁`;
    }
    
    if (prevBtn) {
        prevBtn.disabled = currentLogsPage <= 1;
    }
    
    if (nextBtn) {
        nextBtn.disabled = currentLogsPage >= totalLogsPages;
    }
    
    if (paginationDiv) {
        paginationDiv.style.display = totalLogsPages > 1 ? 'flex' : 'none';
    }
}

// Get action text in Chinese
function getActionText(action) {
    const actionTexts = {
        'create': '新增',
        'read': '查看',
        'update': '更新',
        'delete': '刪除',
        'rename': '重新命名'
    };
    return actionTexts[action] || action;
}

// Log action
async function logAction(action, targetType, targetId, targetName, details) {
    try {
        await fetch('api/logs.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: action,
                target_type: targetType,
                target_id: targetId,
                target_name: targetName,
                details: details
            })
        });
    } catch (error) {
        console.error('Error logging action:', error);
    }
}

// Copy to clipboard
async function copyToClipboard(text, button) {
    try {
        await navigator.clipboard.writeText(text);
        
        const originalText = button.innerHTML;
        button.innerHTML = '✓';
        button.style.background = '#38a169';
        
        setTimeout(() => {
            button.innerHTML = originalText;
            button.style.background = '#667eea';
        }, 1000);
        
        showToast('已複製到剪貼簿', 'success');
    } catch (error) {
        console.error('Failed to copy:', error);
        showToast('複製失敗', 'error');
    }
}

// Modal functions
function showModal(modal) {
    if (modal) {
        modal.style.display = 'block';
    }
}

function closeModal(modal) {
    if (modal) {
        modal.style.display = 'none';
    }
}

// Loading indicator
function showLoading(show) {
    const loading = document.getElementById('loading');
    if (loading) {
        loading.style.display = show ? 'flex' : 'none';
    }
}

// Toast notifications
function showToast(message, type = 'info') {
    const toast = document.getElementById('toast');
    if (toast) {
        toast.textContent = message;
        toast.className = `toast ${type} show`;
        
        setTimeout(() => {
            toast.classList.remove('show');
        }, 3000);
    }
}

// Utility functions
function escapeHtml(text) {
    if (typeof text !== 'string') {
        return '';
    }
    
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function formatDateTime(dateString) {
    if (!dateString) return '';
    
    const date = new Date(dateString);
    const now = new Date();
    const diffMs = now - date;
    const diffDays = Math.floor(diffMs / (1000 * 60 * 60 * 24));
    
    if (diffDays === 0) {
        return '今天 ' + date.toLocaleTimeString('zh-TW', { 
            hour: '2-digit', 
            minute: '2-digit' 
        });
    } else if (diffDays === 1) {
        return '昨天 ' + date.toLocaleTimeString('zh-TW', { 
            hour: '2-digit', 
            minute: '2-digit' 
        });
    } else if (diffDays < 7) {
        return `${diffDays} 天前`;
    } else {
        return date.toLocaleDateString('zh-TW', {
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit'
        });
    }
}
