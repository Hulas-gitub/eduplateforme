document.addEventListener('DOMContentLoaded', function() {
    const prepaPopup = document.getElementById('prepaPopup');
    const prepaClose = document.getElementById('prepaClose');
    const prepaCancel = document.getElementById('prepaCancel');
    const prepaSubmit = document.getElementById('prepaSubmit');
    const matieresContainer = document.getElementById('matieresContainer');
    const successPopup = document.getElementById('successPopup');
    
    let matieresSelectionnees = new Set();
    
    // Fonction pour ouvrir le popup (à appeler depuis votre bouton d'inscription)
    window.ouvrirPopupInscription = function() {
        prepaPopup.style.display = 'flex';
        chargerMatieres();
    };
    
    // Charger les matières depuis la BDD
    function chargerMatieres() {
        fetch('/application/config/charger_matieres.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    afficherMatieres(data.matieres);
                } else {
                    matieresContainer.innerHTML = '<p class="error-message">Erreur lors du chargement des matières</p>';
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                matieresContainer.innerHTML = '<p class="error-message">Erreur de connexion</p>';
            });
    }
    
    // Afficher les matières par catégorie
    function afficherMatieres(matieresByCategorie) {
        matieresContainer.innerHTML = '';
        
        for (const [categorie, matieres] of Object.entries(matieresByCategorie)) {
            if (matieres.length === 0) continue;
            
            const section = document.createElement('div');
            section.className = 'prepa-section';
            
            const titre = document.createElement('h4');
            titre.textContent = `Matières ${categorie}`;
            section.appendChild(titre);
            
            const grid = document.createElement('div');
            grid.className = 'matieres-grid';
            
            matieres.forEach(matiere => {
                const item = document.createElement('div');
                item.className = 'matiere-item';
                item.dataset.matiereId = matiere.id_matiere;
                
                item.innerHTML = `
                    <div class="matiere-checkbox"><i class="fas fa-check"></i></div>
                    <span class="matiere-name" title="${htmlEscape(matiere.description_matiere || '')}">
                        ${htmlEscape(matiere.nom_matiere)}
                    </span>
                `;
                
                item.addEventListener('click', () => toggleMatiere(item, matiere.id_matiere));
                grid.appendChild(item);
            });
            
            section.appendChild(grid);
            matieresContainer.appendChild(section);
        }
    }
    
    // Toggle sélection matière
    function toggleMatiere(element, idMatiere) {
        element.classList.toggle('selected');
        
        if (element.classList.contains('selected')) {
            matieresSelectionnees.add(idMatiere);
        } else {
            matieresSelectionnees.delete(idMatiere);
        }
        
        // Activer/désactiver le bouton submit
        prepaSubmit.disabled = matieresSelectionnees.size === 0;
    }
    
    // Soumettre le formulaire
    prepaSubmit.addEventListener('click', function() {
        if (matieresSelectionnees.size === 0) return;
        
        prepaSubmit.disabled = true;
        prepaSubmit.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Inscription en cours...';
        
        fetch('/application/config/inscription.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                matieres: Array.from(matieresSelectionnees)
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                prepaPopup.style.display = 'none';
                successPopup.style.display = 'flex';
                
                // Redirection après 2 secondes
                setTimeout(() => {
                    window.location.href = './paiement.php';
                }, 2000);
            } else {
                alert(data.message || 'Erreur lors de l\'inscription');
                prepaSubmit.disabled = false;
                prepaSubmit.textContent = 'Valider l\'inscription';
            }
        })
        .catch(error => {
            console.error('Erreur:', error);
            alert('Erreur de connexion. Veuillez réessayer.');
            prepaSubmit.disabled = false;
            prepaSubmit.textContent = 'Valider l\'inscription';
        });
    });
    
    // Fermer le popup
    prepaClose.addEventListener('click', fermerPopup);
    prepaCancel.addEventListener('click', fermerPopup);
    
    function fermerPopup() {
        prepaPopup.style.display = 'none';
        matieresSelectionnees.clear();
        prepaSubmit.disabled = true;
        prepaSubmit.textContent = 'Valider l\'inscription';
        
        // Réinitialiser les sélections
        document.querySelectorAll('.matiere-item.selected').forEach(item => {
            item.classList.remove('selected');
        });
    }
    
    // Fonction helper pour échapper HTML
    function htmlEscape(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }
});