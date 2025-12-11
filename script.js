document.getElementById('studentForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    // Réinitialiser les styles d'erreur
    document.querySelectorAll('.error-highlight').forEach(el => {
        el.classList.remove('error-highlight');
    });

    // Validation des champs
    const form = e.target;
    const requiredFields = form.querySelectorAll('[required]');
    let isValid = true;
    
    requiredFields.forEach(field => {
        if (!field.value.trim()) {
            field.classList.add('error-highlight');
            isValid = false;
        }
    });
    
    if (!isValid) {
        showError('Veuillez remplir tous les champs obligatoires');
        return;
    }
    
    // Vérification du matricule (seulement si vide)
    const matriculeInput = document.getElementById('matricule');
    const matriculeValue = matriculeInput.value.trim();
    if (!matriculeValue) {
        matriculeInput.classList.add('error-highlight');
        showError('Le matricule est requis');
        return;
    }
    
    // Vérification de la photo (seulement le type)
    const photoInput = document.getElementById('photo');
    if (photoInput.files.length === 0) {
        photoInput.classList.add('error-highlight');
        showError('Veuillez sélectionner une photo');
        return;
    }

    const file = photoInput.files[0];
    const validTypes = ['image/jpeg', 'image/png'];
    
    if (!validTypes.includes(file.type)) {
        photoInput.classList.add('error-highlight');
        showError('Format de photo invalide. Seuls les JPEG et PNG sont acceptés');
        return;
    }
    
    // Afficher un indicateur de chargement
    const submitBtn = form.querySelector('button[type="submit"]');
    const originalBtnText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Génération en cours...';
    submitBtn.disabled = true;
    
    // Envoi du formulaire
    const formData = new FormData(form);
    
    fetch('generate.php', {
        method: 'POST',
        body: formData
    })
    .then(handleResponse)
    .then(handleSuccess)
    .catch(handleError)
    .finally(() => {
        submitBtn.innerHTML = originalBtnText;
        submitBtn.disabled = false;
    });
});

// Gestion de la réponse
function handleResponse(response) {
    if (!response.ok) {
        return response.text().then(text => {
            let errorMsg = 'Erreur serveur';
            try {
                const errorData = JSON.parse(text);
                errorMsg = errorData.message || text;
            } catch {
                errorMsg = text || 'Erreur inconnue';
            }
            throw new Error(errorMsg);
        });
    }
    return response.json();
}

// Gestion du succès
function handleSuccess(data) {
    if (data.success) {
        Swal.fire({
            icon: 'success',
            title: 'Succès!',
            html: `Carte générée: <b>${data.data.filename}</b>`,
            confirmButtonColor: '#bc13fe',
            showConfirmButton: true,
            footer: `<a href="${data.data.view_url}" target="_blank">Voir la carte</a>`
        });
        
        // Réinitialisation
        document.getElementById('studentForm').reset();
        document.getElementById('previewContainer').style.display = 'none';
    } else {
        throw new Error(data.message || 'Erreur lors de la génération');
    }
}

function handleError(error) {
    console.error('Erreur complète:', error);
    
    let errorMessage = error.message || 'Erreur de communication avec le serveur';
    let showAsHTML = false;

    // Vérification spécifique pour les erreurs de matricule
    const isMatriculeError = error.message.toLowerCase().includes('matricule') || 
                          (error.data && error.data.code === 403);

    if (isMatriculeError) {
        errorMessage = `
            <div style="text-align:left;color:#ff6b6b;">
                <h4 style="margin-bottom:10px;">⛔ Matricule Rejeté</h4>
                <p>${error.message}</p>
                <p style="margin-top:10px;font-size:0.9em;">
                    <i class="fas fa-info-circle"></i> Seuls les matricules enregistrés peuvent générer des cartes.
                </p>
            </div>`;
        showAsHTML = true;
    }

    const swalConfig = {
        icon: 'error',
        title: 'Erreur',
        confirmButtonColor: '#bc13fe',
        customClass: { popup: 'swal-wide' },
        allowOutsideClick: false
    };

    if (showAsHTML) {
        swalConfig.html = errorMessage;
    } else {
        swalConfig.text = errorMessage;
    }

    if (isMatriculeError) {
        swalConfig.showCancelButton = true;
        swalConfig.cancelButtonText = 'Aide Matricule';
        swalConfig.cancelButtonColor = '#ff7675';
        
        swalConfig.didOpen = () => {
            document.querySelector('.swal2-cancel').addEventListener('click', () => {
                Swal.fire({
                    title: 'Aide Matricule',
                    html: `
                        <div style="text-align: left;">
                            <p><b>Où trouver votre matricule valide ?</b></p>
                            <ul>
                                <li><i class="fas fa-id-card"></i> Votre carte étudiante actuelle</li>
                                <li><i class="fas fa-envelope"></i> Email d'inscription</li>
                                <li><i class="fas fa-calendar-alt"></i> Emploi du temps</li>
                                <li><i class="fas fa-user-tie"></i> Secrétariat de formation</li>
                            </ul>
                            <p style="margin-top:15px;color:#ff6b6b;">
                                <i class="fas fa-exclamation-triangle"></i> Si votre matricule n'est pas reconnu, 
                                contactez immédiatement le service administratif.
                            </p>
                        </div>`,
                    confirmButtonText: 'Compris',
                    confirmButtonColor: '#bc13fe'
                });
            });
        };
    }

    Swal.fire(swalConfig);
}
// Intégration avec le fetch
document.getElementById('studentForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    // Validation et envoi...
    fetch('generate.php', {
        method: 'POST',
        body: new FormData(this)
    })
    .then(handleResponse)
    .then(handleSuccess)
    .catch(handleError);
});


function handleSuccess(data) {
    if (data.success) {
        Swal.fire({
            icon: 'success',
            title: 'Carte générée avec succès!',
            html: `La carte a été créée : <b>${data.filename}</b>`,
            confirmButtonColor: '#bc13fe',
            showConfirmButton: true,
            timer: 5000
        });
        
        // Réinitialiser le formulaire
        document.getElementById('studentForm').reset();
        document.getElementById('previewContainer').style.display = 'none';
        
        // Vérifier si le fichier existe vraiment
        checkFileExists(data.filepath);
    } else {
        showError(data.message || 'Erreur lors de la génération de la carte');
    }
}

function checkFileExists(filepath) {
    fetch(filepath)
        .then(response => {
            if (!response.ok) {
                console.error('Le fichier PDF n\'a pas été créé correctement');
            }
        })
        .catch(error => {
            console.error('Erreur de vérification:', error);
        });
}

function handleSuccess(data) {
    if (data.success) {
        Swal.fire({
            icon: 'success',
            title: 'Carte générée avec succès!',
            html: `La carte a été créée dans <b>${data.filename}</b>`,
            confirmButtonColor: '#bc13fe',
            showConfirmButton: true,
            timer: 5000
        });
        
        document.getElementById('studentForm').reset();
        document.getElementById('previewContainer').style.display = 'none';
    } else {
        showError(data.message || 'Erreur lors de la génération de la carte');
    }
}

function handleError(error) {
    console.error('Erreur complète:', error);
    
    let errorMessage = error.message || 'Erreur de communication avec le serveur';
    let showAsHTML = false;

    if (error.message && (error.message.includes('\n') || error.message.includes('<br>'))) {
        errorMessage = error.message.replace(/\n/g, '<br>');
        showAsHTML = true;
    }

    const swalConfig = {
        icon: 'error',
        title: 'Erreur',
        confirmButtonColor: '#bc13fe',
        customClass: {
            popup: 'swal-wide'
        },
        allowOutsideClick: false
    };

    if (showAsHTML) {
        swalConfig.html = errorMessage;
    } else {
        swalConfig.text = errorMessage;
    }

    if (error.message && error.message.toLowerCase().includes('matricule')) {
        swalConfig.showCancelButton = true;
        swalConfig.cancelButtonText = 'Aide';
        swalConfig.cancelButtonColor = '#ff7675';
        swalConfig.focusConfirm = false;
        swalConfig.didOpen = () => {
            document.querySelector('.swal2-cancel').addEventListener('click', () => {
                Swal.fire({
                    title: 'Aide Matricule',
                    html: `
                        <div style="text-align: left;">
                            <p><b>Où trouver votre matricule ?</b></p>
                            <ul>
                                <li>Sur votre carte d'étudiant</li>
                                <li>Dans vos emails d'inscription</li>
                                <li>Sur votre emploi du temps</li>
                            </ul>
                            <p>Contactez le service administratif si vous ne trouvez pas votre matricule.</p>
                        </div>
                    `,
                    confirmButtonText: 'Compris',
                    confirmButtonColor: '#bc13fe'
                });
            });
        };
    }

    Swal.fire(swalConfig);
}

function showError(message) {
    Swal.fire({
        icon: 'error',
        title: 'Erreur',
        text: message,
        confirmButtonColor: '#bc13fe'
    });
}

// Reset des bordures lors de la saisie
document.querySelectorAll('input, select').forEach(element => {
    element.addEventListener('input', function() {
        this.classList.remove('error-highlight');
    });
});

// Prévisualisation de l'image uploadée
const photoInput = document.getElementById('photo');
const uploadContainer = document.getElementById('uploadContainer');
const previewContainer = document.getElementById('previewContainer');
const previewImage = document.getElementById('previewImage');

photoInput.addEventListener('change', function() {
    if (this.files && this.files[0]) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            previewImage.src = e.target.result;
            previewContainer.style.display = 'block';
            uploadContainer.classList.add('active-upload');
        }
        
        reader.readAsDataURL(this.files[0]);
    } else {
        previewContainer.style.display = 'none';
        uploadContainer.classList.remove('active-upload');
    }
});

// Glisser-déposer
uploadContainer.addEventListener('dragover', (e) => {
    e.preventDefault();
    uploadContainer.classList.add('dragover');
});

['dragleave', 'dragend'].forEach(type => {
    uploadContainer.addEventListener(type, () => {
        uploadContainer.classList.remove('dragover');
    });
});

uploadContainer.addEventListener('drop', (e) => {
    e.preventDefault();
    uploadContainer.classList.remove('dragover');
    
    if (e.dataTransfer.files.length) {
        photoInput.files = e.dataTransfer.files;
        const event = new Event('change');
        photoInput.dispatchEvent(event);
    }
});
