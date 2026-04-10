class FileManager {
    constructor() {
        console.log("FileManager инициализация");
        this.currentPath = '/upload';
        this.init();
    }
    
    init() {
        console.log("Инициализация компонентов");
        this.setupDragAndDrop();
        this.setupFileSelection();
        this.setupNewFolder();
        this.setupRefresh();
        this.loadFiles();
    }
    
    setupDragAndDrop() {
        const dropZone = document.getElementById('dropZone');
        console.log("DropZone найден:", dropZone);
        
        if(dropZone) {
            dropZone.addEventListener('dragover', (e) => {
                e.preventDefault();
                dropZone.classList.add('drag-over');
            });
            
            dropZone.addEventListener('dragleave', () => {
                dropZone.classList.remove('drag-over');
            });
            
            dropZone.addEventListener('drop', async (e) => {
                e.preventDefault();
                dropZone.classList.remove('drag-over');
                const files = e.dataTransfer.files;
                console.log("Drop файлов:", files.length);
                await this.uploadFiles(files);
            });
            
            dropZone.addEventListener('click', () => {
                console.log("Клик по dropZone");
                document.getElementById('fileInput').click();
            });
        } else {
            console.error("DropZone не найден!");
        }
    }
    
    setupFileSelection() {
        const selectBtn = document.getElementById('selectFilesBtn');
        const fileInput = document.getElementById('fileInput');
        
        console.log("SelectBtn найден:", selectBtn);
        console.log("FileInput найден:", fileInput);
        
        if(selectBtn) {
            selectBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                console.log("Клик по кнопке выбора файлов");
                fileInput.click();
            });
        }
        
        if(fileInput) {
            fileInput.addEventListener('change', async (e) => {
                console.log("Файлы выбраны:", e.target.files.length);
                await this.uploadFiles(e.target.files);
                fileInput.value = '';
            });
        }
    }
    
    setupNewFolder() {
        const newFolderBtn = document.getElementById('newFolderBtn');
        const modal = document.getElementById('modal');
        const closeModalBtn = document.getElementById('closeModalBtn');
        const createFolderBtn = document.getElementById('createFolderBtn');
        
        if(newFolderBtn) {
            newFolderBtn.addEventListener('click', () => {
                console.log("Создание новой папки");
                modal.style.display = 'flex';
            });
        }
        
        if(closeModalBtn) {
            closeModalBtn.addEventListener('click', () => {
                modal.style.display = 'none';
            });
        }
        
        if(createFolderBtn) {
            createFolderBtn.addEventListener('click', async () => {
                const folderName = document.getElementById('folderName').value;
                if(folderName) {
                    console.log("Создание папки:", folderName);
                    await this.createFolder(folderName);
                    modal.style.display = 'none';
                    document.getElementById('folderName').value = '';
                    await this.loadFiles();
                }
            });
        }
    }
    
    setupRefresh() {
        const refreshBtn = document.getElementById('refreshBtn');
        if(refreshBtn) {
            refreshBtn.addEventListener('click', async () => {
                console.log("Обновление списка файлов");
                await this.loadFiles();
            });
        }
    }
    
    async uploadFiles(files) {
        console.log("Загрузка файлов:", files.length);
        
        for (let file of files) {
            const formData = new FormData();
            formData.append('file', file);
            formData.append('path', this.currentPath);
            
            try {
                console.log("Загрузка файла:", file.name);
                const response = await fetch('/upload', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                console.log("Результат загрузки:", result);
                
                if (result.success) {
                    this.showNotification('✅ Файл ' + file.name + ' загружен', 'success');
                    await this.loadFiles();
                } else {
                    this.showNotification('❌ Ошибка загрузки ' + file.name, 'error');
                }
            } catch (error) {
                console.error('Upload error:', error);
                this.showNotification('❌ Ошибка загрузки ' + file.name, 'error');
            }
        }
    }
    
    async loadFiles() {
        console.log("Загрузка списка файлов, путь:", this.currentPath);
        const fileList = document.getElementById('fileList');
        if(fileList) {
            fileList.innerHTML = '<div class="loading">Загрузка...</div>';
        }
        
        try {
            const url = `/get-files?path=${encodeURIComponent(this.currentPath)}`;
            console.log("Запрос:", url);
            const response = await fetch(url);
            const files = await response.json();
            console.log("Получено файлов:", files.length);
            this.renderFiles(files);
        } catch (error) {
            console.error('Load files error:', error);
            if(fileList) {
                fileList.innerHTML = '<div class="loading">Ошибка загрузки файлов</div>';
            }
        }
    }
    
    renderFiles(files) {
        const fileList = document.getElementById('fileList');
        if(!fileList) return;
        
        fileList.innerHTML = '';
        
        if(files.length === 0) {
            fileList.innerHTML = '<div class="loading">📂 Папка пуста</div>';
            return;
        }
        
        files.forEach(file => {
            const fileItem = this.createFileItem(file);
            fileList.appendChild(fileItem);
        });
    }
    
    createFileItem(file) {
        const div = document.createElement('div');
        div.className = 'file-item';
        
        const icon = document.createElement('div');
        icon.className = 'file-icon';
        icon.innerHTML = file.is_dir ? '📁' : '📄';
        
        const name = document.createElement('div');
        name.className = 'file-name';
        name.textContent = file.name;
        
        const size = document.createElement('div');
        size.className = 'file-size';
        size.textContent = this.formatFileSize(file.size);
        
        const actions = document.createElement('div');
        actions.className = 'file-actions';
        
        if(!file.is_dir) {
            const deleteBtn = document.createElement('button');
            deleteBtn.textContent = '🗑️';
            deleteBtn.title = 'Удалить';
            deleteBtn.onclick = async (e) => {
                e.stopPropagation();
                await this.deleteFile(file.name);
            };
            actions.appendChild(deleteBtn);
        }
        
        div.appendChild(icon);
        div.appendChild(name);
        div.appendChild(size);
        div.appendChild(actions);
        
        if(file.is_dir) {
            div.style.cursor = 'pointer';
            div.onclick = () => this.navigateTo(file.name);
        }
        
        return div;
    }
    
    async deleteFile(fileName) {
        if(confirm(`Удалить файл "${fileName}"?`)) {
            const filePath = this.currentPath + '/' + fileName;
            console.log("Удаление файла:", filePath);
            
            const formData = new FormData();
            formData.append('file_path', filePath);
            
            const response = await fetch('/delete', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            if(result.success) {
                this.showNotification('✅ Файл удален', 'success');
                await this.loadFiles();
            } else {
                this.showNotification('❌ Ошибка удаления', 'error');
            }
        }
    }
    
    async createFolder(folderName) {
        console.log("Создание папки:", folderName);
        
        const formData = new FormData();
        formData.append('dir_name', folderName);
        formData.append('current_path', this.currentPath);
        
        const response = await fetch('/create-directory', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        if(result.success) {
            this.showNotification('✅ Папка создана', 'success');
            await this.loadFiles();
        } else {
            this.showNotification('❌ Ошибка создания папки', 'error');
        }
    }
    
    navigateTo(folderName) {
        console.log("Навигация в папку:", folderName);
        if(folderName === '..') {
            const parts = this.currentPath.split('/');
            parts.pop();
            this.currentPath = parts.join('/') || '/upload';
        } else {
            this.currentPath = this.currentPath + '/' + folderName;
        }
        this.loadFiles();
    }
    
    formatFileSize(bytes) {
        if(bytes === -1) return '—';
        if(bytes < 1024) return bytes + ' B';
        if(bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / 1048576).toFixed(1) + ' MB';
    }
    
    showNotification(message, type) {
        const notification = document.createElement('div');
        notification.className = `notification ${type}`;
        notification.textContent = message;
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 20px;
            border-radius: 5px;
            color: white;
            z-index: 2000;
            animation: slideIn 0.3s;
            background: ${type === 'success' ? '#4caf50' : '#f44336'};
        `;
        document.body.appendChild(notification);
        setTimeout(() => notification.remove(), 3000);
    }
}

// Добавляем стили для уведомлений
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
`;
document.head.appendChild(style);
