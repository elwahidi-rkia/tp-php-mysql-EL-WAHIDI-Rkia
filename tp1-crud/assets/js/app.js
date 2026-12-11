document.addEventListener('DOMContentLoaded', () => {
    const createModal = document.getElementById('createModal');
    const detailModal = document.getElementById('detailModal');
    const editModal   = document.getElementById('editModal');
    const deleteModal = document.getElementById('deleteModal');

    const openModal  = (modal) => modal?.classList.add('is-open');
    const closeModal = (modal) => modal?.classList.remove('is-open');

    document.getElementById('openCreateModalBtn')?.addEventListener('click', () => {
        openModal(createModal);
    });

    document.querySelectorAll('[data-close-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
            closeModal(document.getElementById(btn.getAttribute('data-close-modal')));
        });
    });

    [createModal, detailModal, editModal, deleteModal].forEach((modal) => {
        modal?.addEventListener('click', (event) => {
            if (event.target === modal) {
                closeModal(modal);
            }
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            [createModal, detailModal, editModal, deleteModal].forEach(closeModal);
        }
    });

    // Rafraîchissement du CAPTCHA TP 02 lorsque le Bouclier est activé
    const refreshShieldBtn = document.getElementById('refreshShieldCaptcha');
    const shieldImg = document.getElementById('shieldCaptchaImg');
    refreshShieldBtn?.addEventListener('click', async () => {
        try {
            const res = await fetch('../tp2-captcha/captcha.php?action=refresh&mode=alnum', { cache: 'no-store' });
            const data = await res.json();
            if (data.ok && shieldImg) {
                shieldImg.src = `../tp2-captcha/${data.imageUrl}`;
            }
        } catch {
            if (shieldImg) {
                shieldImg.src = `../tp2-captcha/captcha.php?t=${Date.now()}`;
            }
        }
    });

    // Fiche Détaillée
    document.querySelectorAll('.js-detail-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const raw = btn.getAttribute('data-record');
            if (!raw) return;
            const r = JSON.parse(raw);

            document.getElementById('detailRef').textContent       = r.reference || '—';
            document.getElementById('detailTitle').textContent     = r.designation || '—';
            document.getElementById('detailFabricant').textContent = r.fabricant || '—';
            document.getElementById('detailCategorie').textContent = r.categorie || '—';
            document.getElementById('detailService').textContent   = r.service || '—';
            document.getElementById('detailStatut').textContent    = r.statut || '—';
            document.getElementById('detailDate').textContent      = r.date_acquisition || '—';
            document.getElementById('detailValeur').textContent    = `${Number(r.valeur || 0).toFixed(2).replace('.', ',')} €`;
            document.getElementById('detailCreated').textContent   = r.created_at || '—';
            document.getElementById('detailUpdated').textContent   = r.updated_at || '—';
            document.getElementById('detailNotes').textContent     = r.notes && r.notes.trim() !== ''
                ? r.notes
                : 'Aucune note technique enregistrée.';

            openModal(detailModal);
        });
    });

    // Modale Édition pré-remplie
    document.querySelectorAll('.js-edit-btn').forEach((btn) => {
        btn.addEventListener('click', (event) => {
            event.preventDefault();
            const raw = btn.getAttribute('data-record');
            if (!raw) return;
            const r = JSON.parse(raw);

            document.getElementById('edit-id').value          = r.id ?? '';
            document.getElementById('edit-designation').value = r.designation ?? '';
            document.getElementById('edit-fabricant').value   = r.fabricant ?? '';
            document.getElementById('edit-categorie').value   = r.categorie ?? 'Poste de travail';
            document.getElementById('edit-service').value     = r.service ?? 'Ingénierie';
            document.getElementById('edit-statut').value      = r.statut ?? 'En service';
            document.getElementById('edit-date').value        = r.date_acquisition ?? '';
            document.getElementById('edit-valeur').value      = r.valeur ?? '0.00';
            document.getElementById('edit-ref').value         = r.reference ?? '';
            document.getElementById('edit-notes').value       = r.notes ?? '';

            openModal(editModal);
        });
    });

    // Modale Confirmation Suppression
    document.querySelectorAll('.js-delete-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const id   = btn.getAttribute('data-id') || '';
            const name = btn.getAttribute('data-name') || '';
            const ref  = btn.getAttribute('data-ref') || '';

            document.getElementById('delete-id').value = id;
            document.getElementById('deleteTargetName').textContent = `« ${name} » (${ref})`;

            openModal(deleteModal);
        });
    });
});
