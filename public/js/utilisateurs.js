import { showFlashMessage } from './flashMessageHelper.js';

async function supprimerUtilisateur(event) {
    event.preventDefault();

    const button = event.currentTarget;
    const userId = button.dataset.userId;
    const URL = button.dataset.url || Routing.generate('delete_utilisateur', { id: userId });

    try {
        const request = await fetch(URL, {
            method: 'DELETE',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': button.dataset.csrf || ''
            }
        });
        if (request.status === 204) {
            window.location.assign(Routing.generate('myavatar'));
            return;
        }

        let response;
        try {
            response = await request.json();
        } catch (_) {
            showFlashMessage('error', 'Réponse serveur invalide');
            return;
        }

        if (response.success === true) {

            if (response.redirect) {
                window.location.assign(response.redirect);
                return;
            }
            const user = button.closest('.user-card-simple');
            if (user) user.remove();
            showFlashMessage('success', response.message || 'Utilisateur supprimé avec succès');
        } else if (response.success === false) {
            showFlashMessage('error', response.message || 'Une erreur est survenue');
        } else {
            showFlashMessage('error', 'Une erreur est survenue');
        }
    } catch (e) {
        showFlashMessage('error', 'Impossible de contacter le serveur');
    }
}

const suppBoutons = document.getElementsByClassName('btn-delete-user');
Array.from(suppBoutons).forEach(function (button) {
    button.addEventListener('click', supprimerUtilisateur);
});

(function () {
    const btn = document.getElementById('edit-profile-btn');
    if (!btn) return;

    const modal = document.getElementById('edit-profile-modal');
    const form  = document.getElementById('edit-profile-form');
    const inputName  = document.getElementById('edit-name');
    const inputEmail = document.getElementById('edit-email');
    const btnCancel  = document.getElementById('edit-cancel');

    let emailCheckTimeout = null;
    let emailValid = false;
    let initialEmail = '';
    let emailAbortController = null;

    // Créer le message de validation pour l'email
    const emailValidationMsg = document.createElement('div');
    emailValidationMsg.className = 'validation-message-profile';
    emailValidationMsg.style.cssText = 'font-size: 0.875rem; margin-top: 0.25rem; padding: 0.375rem 0.5rem; border-radius: 4px; display: none;';
    inputEmail.parentElement.appendChild(emailValidationMsg);

    // Fonction pour vérifier l'email
    async function checkEmail(email) {
        // Annuler la requête précédente si elle existe
        if (emailAbortController) {
            emailAbortController.abort();
        }
        emailAbortController = new AbortController();

        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        const userId = btn.dataset.userId;

        if (!emailRegex.test(email)) {
            emailValidationMsg.style.cssText = 'font-size: 0.875rem; margin-top: 0.25rem; padding: 0.375rem 0.5rem; border-radius: 4px; color: #dc2626; background-color: #fee2e2;';
            emailValidationMsg.style.display = 'block';
            emailValidationMsg.textContent = 'Format d\'email invalide';
            inputEmail.style.borderColor = '#dc2626';
            emailValid = false;
            return;
        }

        // Si l'email est le même que l'email initial, il est valide
        if (email.toLowerCase() === initialEmail.toLowerCase()) {
            emailValidationMsg.style.display = 'none';
            inputEmail.style.borderColor = '';
            emailValid = true;
            return;
        }

        emailValidationMsg.style.cssText = 'font-size: 0.875rem; margin-top: 0.25rem; padding: 0.375rem 0.5rem; border-radius: 4px; color: #2563eb; background-color: #dbeafe;';
        emailValidationMsg.style.display = 'block';
        emailValidationMsg.textContent = 'Vérification en cours...';

        try {
            const response = await fetch(Routing.generate('api_check_email'), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ email: email, userId: userId }),
                signal: emailAbortController.signal
            });

            const data = await response.json();

            if (data.available) {
                emailValidationMsg.style.cssText = 'font-size: 0.875rem; margin-top: 0.25rem; padding: 0.375rem 0.5rem; border-radius: 4px; color: #059669; background-color: #d1fae5;';
                emailValidationMsg.style.display = 'block';
                emailValidationMsg.textContent = '✓ ' + data.message;
                inputEmail.style.borderColor = '#059669';
                emailValid = true;
            } else {
                emailValidationMsg.style.cssText = 'font-size: 0.875rem; margin-top: 0.25rem; padding: 0.375rem 0.5rem; border-radius: 4px; color: #dc2626; background-color: #fee2e2;';
                emailValidationMsg.style.display = 'block';
                emailValidationMsg.textContent = '✗ ' + data.message;
                inputEmail.style.borderColor = '#dc2626';
                emailValid = false;
            }
        } catch (error) {
            if (error.name === 'AbortError') {
                // Requête annulée, on ignore
                return;
            }
            console.error('Erreur lors de la vérification de l\'email:', error);
            emailValidationMsg.style.cssText = 'font-size: 0.875rem; margin-top: 0.25rem; padding: 0.375rem 0.5rem; border-radius: 4px; color: #dc2626; background-color: #fee2e2;';
            emailValidationMsg.style.display = 'block';
            emailValidationMsg.textContent = 'Erreur de vérification';
            emailValid = false;
        }
    }

    // Écouter les changements sur l'email
    inputEmail.addEventListener('input', function() {
        const email = this.value.trim();

        if (emailCheckTimeout) {
            clearTimeout(emailCheckTimeout);
        }

        if (email === '') {
            emailValidationMsg.style.display = 'none';
            inputEmail.style.borderColor = '';
            emailValid = false;
            return;
        }

        emailCheckTimeout = setTimeout(() => {
            checkEmail(email);
        }, 300);
    });

    function openModal() {
        inputName.value  = btn.dataset.name || '';
        inputEmail.value = btn.dataset.email || '';
        initialEmail = btn.dataset.email || '';
        emailValid = true; // L'email initial est valide
        emailValidationMsg.style.display = 'none';
        inputEmail.style.borderColor = '';
        modal.style.display = 'block';
        document.body.style.overflow = 'hidden'; // Empêcher le scroll du body
    }

    function closeModal() {
        modal.style.display = 'none';
        emailValidationMsg.style.display = 'none';
        inputEmail.style.borderColor = '';
        document.body.style.overflow = ''; // Réactiver le scroll du body
    }

    btn.addEventListener('click', openModal);
    btnCancel.addEventListener('click', closeModal);

    // Bouton de fermeture (X)
    const btnClose = document.getElementById('edit-close');
    if (btnClose) {
        btnClose.addEventListener('click', closeModal);
    }

    // Clic sur l'overlay pour fermer
    const overlay = modal.querySelector('.profile-modal-overlay');
    if (overlay) {
        overlay.addEventListener('click', closeModal);
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();

        const url  = btn.dataset.url;
        const csrf = btn.dataset.csrf;

        const payload = {
            name:  inputName.value.trim(),
            email: inputEmail.value.trim()
        };

        if (!payload.name) {
            showFlashMessage('error', 'Le nom est obligatoire');
            return;
        }
        if (!payload.email) {
            showFlashMessage('error', 'e‑mail obligatoire');
            return;
        }

        if (!emailValid) {
            showFlashMessage('error', 'L\'email n\'est pas valide ou est déjà utilisé');
            return;
        }

        try {
            const resp = await fetch(url, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrf
                },
                body: JSON.stringify(payload)
            });

            let data;
            try {
                data = await resp.json();
            } catch {
                showFlashMessage('error', 'Réponse serveur invalide');
                return;
            }

            if (resp.ok && data.success) {
                btn.dataset.name  = data.data?.name  ?? payload.name;
                btn.dataset.email = data.data?.email ?? payload.email;

                const nameSpans = document.querySelectorAll('[data-user-field="name"]');
                nameSpans.forEach(s => s.textContent = btn.dataset.name);

                const emailSpans = document.querySelectorAll('[data-user-field="email"]');
                emailSpans.forEach(s => s.textContent = btn.dataset.email);

                showFlashMessage('success', data.message || 'Profil mis à jour');
                closeModal();
                window.location.reload();
            } else {
                showFlashMessage('error', data.message || 'Impossible de mettre à jour le profil');
            }
        } catch (err) {
            showFlashMessage('error', 'Erreur réseau');
        }
    });
})();
