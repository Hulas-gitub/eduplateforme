
        // Gestion du menu hamburger
        const hamburger = document.getElementById('hamburger');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('overlay');
        
        hamburger.addEventListener('click', () => {
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
        });
        
        overlay.addEventListener('click', () => {
            sidebar.classList.remove('active');
            overlay.classList.remove('active');
            notificationPopup.classList.remove('active');
            rendreDevoirPopup.classList.remove('active');
        });
        
        // Theme Toggle
        const themeToggle = document.getElementById('themeToggle');
        const themeIcon = document.getElementById('themeIcon');
        const body = document.body;
        const currentTheme = localStorage.getItem('theme') || 'light';
        if (currentTheme === 'dark') {
            body.classList.add('dark-mode');
            themeIcon.className = 'fas fa-sun';
        }
        themeToggle.addEventListener('click', () => {
            body.classList.toggle('dark-mode');
            if (body.classList.contains('dark-mode')) {
                themeIcon.className = 'fas fa-sun';
                localStorage.setItem('theme', 'dark');
            } else {
                themeIcon.className = 'fas fa-moon';
                localStorage.setItem('theme', 'light');
            }
        });
        
        // Notification Popup
        const notificationBtn = document.getElementById('notificationBtn');
        const notificationPopup = document.getElementById('notificationPopup');
        notificationBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            notificationPopup.classList.toggle('active');
        });
        document.addEventListener('click', (e) => {
            if (!notificationPopup.contains(e.target) && !notificationBtn.contains(e.target)) {
                notificationPopup.classList.remove('active');
            }
        });
        
        // Gestion des filtres de devoirs
        const filterTabs = document.querySelectorAll('.filter-tab');
        const filterContents = document.querySelectorAll('.filter-content');
        
        filterTabs.forEach(tab => {
            tab.addEventListener('click', () => {
                filterTabs.forEach(t => t.classList.remove('active'));
                filterContents.forEach(c => c.classList.remove('active'));
                tab.classList.add('active');
                const filterId = tab.getAttribute('data-filter');
                document.getElementById(`devoirs-${filterId}`).classList.add('active');
            });
        });
        
        // Fonction de téléchargement simulée
        function downloadFile(filename) {
            alert(`Téléchargement de ${filename} en cours...`);
            // En production, vous ajouteriez ici la logique réelle de téléchargement
        }
        
        // Gestion du popup pour rendre un devoir
        const rendreDevoirPopup = document.getElementById('rendreDevoirPopup');
        const rendreDevoirClose = document.getElementById('rendreDevoirClose');
        const rendreDevoirCancel = document.getElementById('rendreDevoirCancel');
        const rendreDevoirSubmit = document.getElementById('rendreDevoirSubmit');
        const devoirPopupTitle = document.getElementById('devoirPopupTitle');
        const uploadZone = document.getElementById('uploadZone');
        const fileInput = document.getElementById('fileInput');
        const fileList = document.getElementById('fileList');
        
        let selectedFiles = [];
        
        // Ouvrir le popup
        document.querySelectorAll('.action-rendre').forEach(button => {
            button.addEventListener('click', function() {
                const devoirName = this.getAttribute('data-devoir');
                devoirPopupTitle.textContent = devoirName;
                rendreDevoirPopup.classList.add('active');
                overlay.classList.add('active');
            });
        });
        
        // Fermer le popup
        rendreDevoirClose.addEventListener('click', () => {
            rendreDevoirPopup.classList.remove('active');
            overlay.classList.remove('active');
            resetFileUpload();
        });
        
        rendreDevoirCancel.addEventListener('click', () => {
            rendreDevoirPopup.classList.remove('active');
            overlay.classList.remove('active');
            resetFileUpload();
        });
        
        // Gestion du téléversement
        uploadZone.addEventListener('click', () => {
            fileInput.click();
        });
        
        uploadZone.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadZone.classList.add('dragover');
        });
        
        uploadZone.addEventListener('dragleave', () => {
            uploadZone.classList.remove('dragover');
        });
        
        uploadZone.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadZone.classList.remove('dragover');
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                handleFileSelection(files);
            }
        });
        
        fileInput.addEventListener('change', (e) => {
            if (e.target.files.length > 0) {
                handleFileSelection(e.target.files);
            }
        });
        
        function handleFileSelection(files) {
            for (let i = 0; i < files.length; i++) {
                const file = files[i];
                if (file.size > 10 * 1024 * 1024) {
                    alert(`Le fichier "${file.name}" est trop volumineux. Taille maximale : 10MB`);
                    continue;
                }
                const allowedTypes = [
                    'application/pdf',
                    'application/msword',
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'image/jpeg',
                    'image/jpg',
                    'image/png'
                ];
                if (!allowedTypes.includes(file.type)) {
                    alert(`Type de fichier non autorisé pour "${file.name}". Formats acceptés : PDF, DOC, DOCX, JPG, PNG`);
                    continue;
                }
                selectedFiles.push(file);
                updateFileList();
            }
        }
        
        function updateFileList() {
            fileList.innerHTML = '';
            selectedFiles.forEach((file, index) => {
                const fileItem = document.createElement('div');
                fileItem.className = 'file-item';
                const fileInfo = document.createElement('div');
                fileInfo.className = 'file-info';
                const fileIcon = document.createElement('div');
                fileIcon.className = 'file-icon';
                let iconClass = 'fas fa-file-alt';
                if (file.type.includes('pdf')) iconClass = 'fas fa-file-pdf';
                else if (file.type.includes('word') || file.type.includes('document')) iconClass = 'fas fa-file-word';
                else if (file.type.includes('image')) iconClass = 'fas fa-file-image';
                fileIcon.innerHTML = `<i class="${iconClass}"></i>`;
                const fileName = document.createElement('div');
                fileName.className = 'file-name';
                fileName.textContent = file.name;
                const fileRemove = document.createElement('div');
                fileRemove.className = 'file-remove';
                fileRemove.innerHTML = '<i class="fas fa-times"></i>';
                fileRemove.addEventListener('click', () => {
                    selectedFiles.splice(index, 1);
                    updateFileList();
                });
                fileInfo.appendChild(fileIcon);
                fileInfo.appendChild(fileName);
                fileItem.appendChild(fileInfo);
                fileItem.appendChild(fileRemove);
                fileList.appendChild(fileItem);
            });
            if (selectedFiles.length > 0) {
                fileList.style.display = 'block';
            } else {
                fileList.style.display = 'none';
            }
        }
        
        function resetFileUpload() {
            selectedFiles = [];
            fileInput.value = '';
            updateFileList();
            document.getElementById('commentaireDevoir').value = '';
        }
        
        // Soumission
        rendreDevoirSubmit.addEventListener('click', () => {
            if (selectedFiles.length === 0) {
                alert('Veuillez sélectionner au moins un fichier à soumettre.');
                return;
            }
            alert('Devoir soumis avec succès !');
            rendreDevoirPopup.classList.remove('active');
            overlay.classList.remove('active');
            resetFileUpload();
        });
        // Mark notifications as read
        document.querySelector('.mark-read-btn').addEventListener('click', () => {
            document.querySelectorAll('.notification-item.unread').forEach(item => {
                item.classList.remove('unread');
            });
            document.querySelector('.notification-badge').textContent = '0';
        });
    