// ============================================
// ملف JavaScript الكامل والمصحح
// ============================================

// ============================================
// 1. VARIABLES GLOBALES
// ============================================
let currentPage = 1;
let entriesPerPage = 10;
let totalPages = 1;
let allData = [];
let currentEditId = null;
let currentDeleteId = null;

// ============================================
// 2. INITIALISATION
// ============================================
document.addEventListener('DOMContentLoaded', function() {
    console.log('Page chargée, initialisation...');
    
    collectTableData();
    updateTableInfo();
    updatePagination();
    displayCurrentPage();
    initEventListeners();
});

// ============================================
// 3. FONCTIONS DE COLLECTE DES DONNÉES
// ============================================
function collectTableData() {
    const rows = document.querySelectorAll('.program-row');
    allData = [];
    
    rows.forEach((row, index) => {
        const id = row.querySelector('.id-badge')?.textContent || '#000';
        const title = row.querySelector('.title-cell strong')?.textContent || '';
        const desc = row.querySelector('.short-desc')?.textContent || '';
        const totalP = row.querySelectorAll('.stat-number')[0]?.textContent || '0';
        const totalC = row.querySelectorAll('.stat-number')[1]?.textContent || '0';
        const date = row.querySelector('.date-badge')?.innerHTML || '';
        
        allData.push({
            id: id,
            title: title,
            desc: desc,
            totalP: totalP,
            totalC: totalC,
            date: date,
            element: row,
            index: index
        });
    });
    
    totalPages = Math.ceil(allData.length / entriesPerPage);
}

// ============================================
// 4. FONCTIONS DE RECHERCHE
// ============================================
function filterTable() {
    const searchInput = document.getElementById('searchInput');
    if (!searchInput) return;
    
    const filter = searchInput.value.toLowerCase();
    const rows = document.querySelectorAll('.program-row');
    
    rows.forEach(row => {
        const title = row.querySelector('.title-cell strong')?.textContent.toLowerCase() || '';
        const desc = row.querySelector('.short-desc')?.textContent.toLowerCase() || '';
        
        row.style.display = (title.includes(filter) || desc.includes(filter)) ? '' : 'none';
    });
    
    updateVisibleCount();
}

function updateVisibleCount() {
    const visibleRows = document.querySelectorAll('.program-row[style="display: none;"]').length;
    const totalRows = allData.length;
    const visibleCount = totalRows - visibleRows;
    
    const infoElement = document.getElementById('tableInfo');
    if (infoElement) {
        infoElement.textContent = `Affichage de ${visibleCount} sur ${totalRows} programmes`;
    }
}

// ============================================
// 5. FONCTIONS DE PAGINATION
// ============================================
function changeEntries(value) {
    entriesPerPage = (value === 'all') ? allData.length : parseInt(value);
    currentPage = 1;
    totalPages = Math.ceil(allData.length / entriesPerPage);
    
    updatePagination();
    displayCurrentPage();
    updateTableInfo();
}

function changePage(direction) {
    if (direction === 'prev' && currentPage > 1) {
        currentPage--;
    } else if (direction === 'next' && currentPage < totalPages) {
        currentPage++;
    }
    
    updatePagination();
    displayCurrentPage();
    updateTableInfo();
}

function goToPage(page) {
    if (page >= 1 && page <= totalPages) {
        currentPage = page;
        updatePagination();
        displayCurrentPage();
        updateTableInfo();
    }
}

function displayCurrentPage() {
    const start = (currentPage - 1) * entriesPerPage;
    const end = Math.min(start + entriesPerPage, allData.length);
    
    allData.forEach(item => {
        if (item.element) item.element.style.display = 'none';
    });
    
    for (let i = start; i < end; i++) {
        if (allData[i]?.element) {
            allData[i].element.style.display = '';
        }
    }
}

function updatePagination() {
    const prevBtn = document.getElementById('prevPage');
    const nextBtn = document.getElementById('nextPage');
    const pageNumbers = document.getElementById('pageNumbers');
    
    if (!pageNumbers) return;
    
    if (prevBtn) prevBtn.disabled = (currentPage === 1);
    if (nextBtn) nextBtn.disabled = (currentPage === totalPages || totalPages === 0);
    
    pageNumbers.innerHTML = '';
    
    if (totalPages <= 5) {
        for (let i = 1; i <= totalPages; i++) addPageButton(i);
    } else {
        if (currentPage <= 3) {
            for (let i = 1; i <= 4; i++) addPageButton(i);
            pageNumbers.innerHTML += '<span class="page-dots">...</span>';
            addPageButton(totalPages);
        } else if (currentPage >= totalPages - 2) {
            addPageButton(1);
            pageNumbers.innerHTML += '<span class="page-dots">...</span>';
            for (let i = totalPages - 3; i <= totalPages; i++) addPageButton(i);
        } else {
            addPageButton(1);
            pageNumbers.innerHTML += '<span class="page-dots">...</span>';
            for (let i = currentPage - 1; i <= currentPage + 1; i++) addPageButton(i);
            pageNumbers.innerHTML += '<span class="page-dots">...</span>';
            addPageButton(totalPages);
        }
    }
}

function addPageButton(pageNum) {
    const pageNumbers = document.getElementById('pageNumbers');
    const btn = document.createElement('button');
    btn.className = `page-num ${pageNum === currentPage ? 'active' : ''}`;
    btn.textContent = pageNum;
    btn.onclick = () => goToPage(pageNum);
    pageNumbers.appendChild(btn);
}

function updateTableInfo() {
    const infoElement = document.getElementById('tableInfo');
    if (infoElement && allData.length > 0) {
        const start = (currentPage - 1) * entriesPerPage + 1;
        const end = Math.min(currentPage * entriesPerPage, allData.length);
        infoElement.textContent = `Affichage de ${start} à ${end} sur ${allData.length} programmes`;
    }
}

// ============================================
// 6. FONCTION PRINCIPALE D'AJOUT (AVEC IMAGES)
// ============================================
function saveAddProgram(event) {
    event.preventDefault();
    
    // Récupérer les valeurs textuelles
    const title = document.getElementById('addTitle')?.value.trim();
    const shortDesc = document.getElementById('addShortDesc')?.value.trim();
    const longDesc = document.getElementById('addLongDesc')?.value.trim();
    const totalP = document.getElementById('addTotalP')?.value;
    const totalC = document.getElementById('addTotalC')?.value;
    const textP = document.getElementById('addTextP')?.value.trim();
    const textC = document.getElementById('addTextC')?.value.trim();
    const status = document.getElementById('addStatus')?.value || 1;
    
    // Récupérer les fichiers images
    const image1 = document.getElementById('image1')?.files[0];
    const image2 = document.getElementById('image2')?.files[0];
    const image3 = document.getElementById('image3')?.files[0];
    
    // Validation
    if (!title) return showError('Le titre est requis');
    if (title.length > 50) return showError('Le titre ne doit pas dépasser 50 caractères');
    if (!shortDesc) return showError('La description courte est requise');
    if (!longDesc) return showError('La description longue est requise');
    if (totalP <= 0) return showError('Le total P. doit être supérieur à 0');
    if (totalC <= 0) return showError('Le total C. doit être supérieur à 0');
    if (!textP) return showError('Le texte pour Total P. est requis');
    if (!textC) return showError('Le texte pour Total C. est requis');
    
    // Désactiver le bouton
    const submitBtn = document.getElementById('submitBtn');
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Ajout en cours...';
    }
    
    // Créer FormData
    const formData = new FormData();
    formData.append('title', title);
    formData.append('shortDesc', shortDesc);
    formData.append('longDesc', longDesc);
    formData.append('totalP', totalP);
    formData.append('totalC', totalC);
    formData.append('textP', textP);
    formData.append('textC', textC);
    formData.append('status', status);
    
    if (image1) formData.append('image1', image1);
    if (image2) formData.append('image2', image2);
    if (image3) formData.append('image3', image3);
    
    // Envoyer la requête
    fetch('add_program.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) throw new Error(`HTTP ${response.status}`);
        return response.json();
    })
    .then(result => {
        if (result.success) {
            result.data.is_active = status; // inject status
            closeAddModal();
            showNotification(result.message, 'success');
            addNewRowToTable(result.data);
            document.getElementById('addForm')?.reset();
            resetImagePreviews();
        } else {
            if (result.errors) {
                displayErrors(result.errors);
            } else {
                showError(result.message || 'Une erreur est survenue');
            }
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
        showError('Erreur de connexion au serveur');
    })
    .finally(() => {
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = 'Ajouter';
        }
    });
}

// ============================================
// 7. FONCTIONS POUR LES IMAGES
// ============================================
function previewImage(input, previewId) {
    const preview = document.getElementById(previewId);
    if (!preview || !input) return;
    
    const uploadBox = input.closest('.image-upload-box');
    
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.style.backgroundImage = `url('${e.target.result}')`;
            if (uploadBox) uploadBox.classList.add('has-image');
        };
        reader.readAsDataURL(input.files[0]);
    } else {
        preview.style.backgroundImage = '';
        if (uploadBox) uploadBox.classList.remove('has-image');
    }
}

function resetImagePreviews() {
    for (let i = 1; i <= 3; i++) {
        const preview = document.getElementById(`preview${i}`);
        const input = document.getElementById(`image${i}`);
        const uploadBox = input?.closest('.image-upload-box');
        
        if (preview) preview.style.backgroundImage = '';
        if (uploadBox) uploadBox.classList.remove('has-image');
        if (input) input.value = '';
    }
}

// ============================================
// 8. FONCTIONS DES MODALS
// ============================================
function viewProgram(id) {
    const row = findRowById(id);
    if (!row) return;
    
    const title = row.querySelector('.title-cell strong')?.textContent || '';
    const desc = row.querySelector('.short-desc')?.textContent || '';
    const totalP = row.querySelectorAll('.stat-number')[0]?.textContent || '0';
    const totalC = row.querySelectorAll('.stat-number')[1]?.textContent || '0';
    const textP = row.querySelectorAll('.stat-label')[0]?.textContent || '';
    const textC = row.querySelectorAll('.stat-label')[1]?.textContent || '';
    const statusHtml = row.querySelector('.status-cell')?.innerHTML || '';
    
    let imagesHtml = '';
    const miniImages = row.querySelectorAll('.mini-image:not(.no-image)');
    if (miniImages.length > 0) {
        imagesHtml = '<div class="view-images-container" style="display:flex; gap:15px; margin-bottom:20px; justify-content:center; flex-wrap:wrap;">';
        miniImages.forEach(img => {
            const bg = img.style.backgroundImage;
            if (bg && bg !== 'none') {
                imagesHtml += `<div style="width:120px; height:120px; border-radius:15px; background-image:${bg}; background-size:cover; background-position:center; box-shadow:0 5px 15px rgba(0,0,0,0.1); border:3px solid var(--bg-surface);"></div>`;
            }
        });
        imagesHtml += '</div>';
    } else {
        imagesHtml = '<div class="view-images-container" style="text-align:center; margin-bottom:20px; color:var(--text-tertiary);"><i class="fas fa-image" style="font-size:3rem; opacity:0.2; margin-bottom:10px; display:block;"></i>Aucune image disponible</div>';
    }
    
    const modalBody = document.getElementById('viewModalBody');
    if (modalBody) {
        modalBody.innerHTML = `
            <div class="view-details">
                ${imagesHtml}
                <div class="view-section" style="text-align:center; margin-bottom:20px;">
                    ${statusHtml}
                </div>
                <div class="view-section">
                    <h4><i class="fas fa-info-circle"></i> Informations</h4>
                    <p><strong>ID:</strong> ${id}</p>
                    <p><strong>Titre:</strong> ${title}</p>
                    <p><strong>Description:</strong> ${desc}</p>
                </div>
                <div class="view-section">
                    <h4><i class="fas fa-chart-bar"></i> Statistiques</h4>
                    <div class="view-stats">
                        <div class="view-stat-item">
                            <span class="view-stat-value">${totalP}</span>
                            <span class="view-stat-label">${textP}</span>
                        </div>
                        <div class="view-stat-item">
                            <span class="view-stat-value">${totalC}</span>
                            <span class="view-stat-label">${textC}</span>
                        </div>
                    </div>
                </div>
            </div>
        `;
    }
    
    openModal('viewModal');
}

function editProgram(id) {
    currentEditId = id;
    const row = findRowById(id);
    if (!row) return;
    
    const title = row.querySelector('.title-cell strong')?.textContent || '';
    const desc = row.querySelector('.short-desc')?.textContent || '';
    const totalP = row.querySelectorAll('.stat-number')[0]?.textContent.replace(/[^0-9]/g, '') || '0';
    const totalC = row.querySelectorAll('.stat-number')[1]?.textContent.replace(/[^0-9]/g, '') || '0';
    const textP = row.querySelectorAll('.stat-label')[0]?.textContent || '';
    const textC = row.querySelectorAll('.stat-label')[1]?.textContent || '';
    
    const statusBadge = row.querySelector('.status-badge');
    const isActive = statusBadge && statusBadge.classList.contains('active') ? '1' : '0';
    if(document.getElementById('editStatus')) document.getElementById('editStatus').value = isActive;
    
    const miniImages = row.querySelectorAll('.mini-image:not(.no-image)');
    for(let i=1; i<=3; i++) {
        const preview = document.getElementById('previewE'+i);
        const input = document.getElementById('editImage'+i);
        const box = input?.closest('.image-upload-box');
        
        let bgImg = '';
        if (miniImages[i-1] && miniImages[i-1].style.backgroundImage && miniImages[i-1].style.backgroundImage !== 'none') {
            bgImg = miniImages[i-1].style.backgroundImage;
        }
        
        if(preview) {
            preview.style.backgroundImage = bgImg;
        }
        if(input) {
            input.value = '';
        }
        if (box) {
            if (bgImg && bgImg !== 'none') {
                box.classList.add('has-image');
            } else {
                box.classList.remove('has-image');
            }
        }
    }
    
    document.getElementById('editId').value = id;
    document.getElementById('editTitle').value = title;
    document.getElementById('editShortDesc').value = desc;
    document.getElementById('editLongDesc').value = desc;
    document.getElementById('editTotalP').value = totalP;
    document.getElementById('editTotalC').value = totalC;
    document.getElementById('editTextP').value = textP;
    document.getElementById('editTextC').value = textC;
    
    openModal('editModal');
}

function deleteProgram(id) {
    currentDeleteId = id;
    document.getElementById('deleteId').value = id;
    openModal('deleteModal');
}

function openAddModal() {
    document.getElementById('addForm')?.reset();
    resetImagePreviews();
    openModal('addModal');
}

function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
    }
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('active');
        document.body.style.overflow = '';
    }
}

function closeViewModal() { closeModal('viewModal'); }
function closeEditModal() { closeModal('editModal'); }
function closeDeleteModal() { closeModal('deleteModal'); }
function closeAddModal() { 
    closeModal('addModal');
    document.getElementById('addForm')?.reset();
    document.getElementById('addFormError').style.display = 'none';
    resetImagePreviews();
}

// ============================================
// 9. FONCTIONS DE SAUVEGARDE
// ============================================
function saveEdit(event) {
    event.preventDefault();
    
    const id = document.getElementById('editId').value;
    const title = document.getElementById('editTitle').value;
    const shortDesc = document.getElementById('editShortDesc').value;
    const totalP = document.getElementById('editTotalP').value;
    const totalC = document.getElementById('editTotalC').value;
    const textP = document.getElementById('editTextP').value;
    const textC = document.getElementById('editTextC').value;
    const status = document.getElementById('editStatus')?.value || 1;
    const img1 = document.getElementById('editImage1')?.files[0];
    const img2 = document.getElementById('editImage2')?.files[0];
    const img3 = document.getElementById('editImage3')?.files[0];
    
    const submitBtn = event.target.querySelector('button[type="submit"]');
    if(submitBtn) { submitBtn.disabled = true; submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>...'; }

    const formData = new FormData();
    formData.append('id', id);
    formData.append('title', title);
    formData.append('shortDesc', shortDesc);
    formData.append('longDesc', shortDesc);
    formData.append('totalP', totalP);
    formData.append('totalC', totalC);
    formData.append('textP', textP);
    formData.append('textC', textC);
    formData.append('status', status);
    if (img1) formData.append('image1', img1);
    if (img2) formData.append('image2', img2);
    if (img3) formData.append('image3', img3);

    fetch('update_program.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(res => {
        if (res.success) {
            const row = findRowById(id);
            if (row) {
                row.querySelector('.title-cell strong').textContent = title;
                row.querySelector('.short-desc').textContent = shortDesc;
                row.querySelectorAll('.stat-number')[0].textContent = totalP;
                row.querySelectorAll('.stat-number')[1].textContent = totalC;
                row.querySelectorAll('.stat-label')[0].textContent = textP;
                row.querySelectorAll('.stat-label')[1].textContent = textC;
                
                const badge = row.querySelector('.status-badge');
                if(badge) {
                    badge.className = 'status-badge ' + (status == '1' ? 'active' : 'inactive');
                    badge.innerHTML = '<i class="fas ' + (status == '1' ? 'fa-check-circle' : 'fa-times-circle') + '"></i> ' +
                                      '<span>' + (status == '1' ? 'Actif' : 'Inactif') + '</span>';
                }
            }
            closeEditModal();
            showNotification('Programme modifié avec succès!', 'success');
        } else {
            alert(res.message || 'Erreur lors de la mise à jour');
        }
    })
    .catch(err => { console.error(err); alert('Erreur serveur'); })
    .finally(() => { if(submitBtn) { submitBtn.disabled = false; submitBtn.innerHTML = 'Enregistrer'; } });
}

function confirmDelete() {
    const submitBtn = document.querySelector('.modal-content.modal-delete .modal-btn.delete');
    if(submitBtn) { submitBtn.disabled = true; submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>...'; }
    
    const formData = new FormData();
    formData.append('id', currentDeleteId);
    
    fetch('delete_program.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            const row = findRowById(currentDeleteId);
            if (row) {
                row.remove();
                collectTableData();
                updatePagination();
                displayCurrentPage();
                updateTableInfo();
            }
            closeDeleteModal();
            showNotification('Programme supprimé avec succès!', 'success');
        } else {
            alert(res.message || 'Erreur');
        }
    })
    .catch(err => { console.error(err); alert('Erreur serveur'); })
    .finally(() => { if(submitBtn) { submitBtn.disabled = false; submitBtn.innerHTML = 'Supprimer'; } });
}

// ============================================
// 10. FONCTIONS UTILITAIRES
// ============================================
function findRowById(id) {
    const cleanId = id.toString().replace('#', '');
    const rows = document.querySelectorAll('.program-row');
    
    for (let row of rows) {
        const rowId = row.querySelector('.id-badge')?.textContent.replace('#', '');
        if (rowId === cleanId || rowId === id) return row;
    }
    return null;
}

function addNewRowToTable(data) {
    const tbody = document.getElementById('tableBody');
    if (!tbody) return;
    
    const newRow = document.createElement('tr');
    newRow.className = 'program-row';
    
    const images = `
        <div class="image-stack">
            <div class="mini-image" style="background-image: url('https://via.placeholder.com/30/2a9d8f/ffffff?text=N')"></div>
            <div class="mini-image" style="background-image: url('https://via.placeholder.com/30/1a5f7a/ffffff?text=E')"></div>
            <div class="mini-image" style="background-image: url('https://via.placeholder.com/30/e9c46a/ffffff?text=W')"></div>
        </div>
    `;
    
    const today = new Date();
    const dateStr = today.toLocaleDateString('fr-FR');
    
    newRow.innerHTML = `
        <td class="id-cell"><span class="id-badge">${data.id}</span></td>
        <td class="images-cell">
            <div class="image-stack">
                <div class="mini-image" style="background-image: url('https://via.placeholder.com/30/2a9d8f/ffffff?text=1')"></div>
                ${data.has_image2 ? `<div class="mini-image" style="background-image: url('https://via.placeholder.com/30/1a5f7a/ffffff?text=2')"></div>` : ''}
                ${data.has_image3 ? `<div class="mini-image" style="background-image: url('https://via.placeholder.com/30/e9c46a/ffffff?text=3')"></div>` : ''}
            </div>
        </td>
        <td class="title-cell"><strong>${data.title}</strong></td>
        <td class="desc-cell"><div class="short-desc">${data.short_desc}</div></td>
        <td class="stats-cell"><div class="stat-badge"><span class="stat-number">${data.total_p}</span><span class="stat-label">${data.text_p}</span></div></td>
        <td class="stats-cell"><div class="stat-badge"><span class="stat-number">${data.total_c}</span><span class="stat-label">${data.text_c}</span></div></td>
        <td class="status-cell">
            <div class="status-badge ${data.is_active == 1 ? 'active' : 'inactive'}">
                <i class="fas ${data.is_active == 1 ? 'fa-check-circle' : 'fa-times-circle'}"></i>
                <span>${data.is_active == 1 ? 'Actif' : 'Inactif'}</span>
            </div>
        </td>
        <td class="date-cell"><div class="date-badge"><i class="far fa-calendar-alt"></i> ${dateStr}</div></td>
        <td class="actions-cell">
            <div class="action-buttons">
                <button class="action-btn view-btn" onclick="viewProgram('${data.id}')" title="Voir"><i class="fas fa-eye"></i></button>
                <button class="action-btn edit-btn" onclick="editProgram('${data.id}')" title="Modifier"><i class="fas fa-edit"></i></button>
                <button class="action-btn delete-btn" onclick="deleteProgram('${data.id}')" title="Supprimer"><i class="fas fa-trash-alt"></i></button>
            </div>
        </td>
    `;
    
    tbody.insertBefore(newRow, tbody.firstChild);
    collectTableData();
    updatePagination();
    displayCurrentPage();
    updateTableInfo();
}

function showError(message) {
    const errorDiv = document.getElementById('addFormError');
    const errorMessages = document.getElementById('errorMessages');
    
    if (errorDiv && errorMessages) {
        errorMessages.innerHTML = '<p>' + message + '</p>';
        errorDiv.style.display = 'flex';
        
        setTimeout(() => {
            errorDiv.style.display = 'none';
        }, 5000);
    }
}

function displayErrors(errors) {
    const errorDiv = document.getElementById('addFormError');
    const errorMessages = document.getElementById('errorMessages');
    
    if (errorDiv && errorMessages) {
        let html = '<ul>';
        errors.forEach(error => html += '<li>' + error + '</li>');
        html += '</ul>';
        
        errorMessages.innerHTML = html;
        errorDiv.style.display = 'flex';
    }
}

function showNotification(message, type = 'success') {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    
    const icon = type === 'success' ? 'fa-check-circle' : 
                 type === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle';
    
    notification.innerHTML = `<i class="fas ${icon}"></i><span>${message}</span>`;
    
    notification.style.cssText = `
        position: fixed; top: 20px; right: 20px; padding: 15px 25px;
        background: ${type === 'success' ? 'linear-gradient(135deg, #2a9d8f, #1a5f7a)' : 
                     type === 'error' ? 'linear-gradient(135deg, #ef4444, #dc2626)' : 
                     'linear-gradient(135deg, #3b82f6, #2563eb)'};
        color: white; border-radius: 50px; box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        display: flex; align-items: center; gap: 10px; z-index: 10001;
        animation: slideIn 0.3s ease; font-weight: 500;
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}

function refreshTable() {
    showNotification('Tableau actualisé!', 'success');
}

function exportTable() {
    let csv = "ID,Titre,Description,Total P.,Total C.,Date\n";
    
    allData.forEach(item => {
        const id = item.id.replace('#', '');
        csv += `${id},"${item.title}","${item.desc}","${item.totalP}","${item.totalC}","${item.date.replace(/<[^>]*>/g, '').trim()}"\n`;
    });
    
    const blob = new Blob(['\uFEFF' + csv], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = 'programmes.csv';
    link.click();
    URL.revokeObjectURL(link.href);
    
    showNotification('Export réussi!', 'success');
}

function printTable() {
    window.print();
}

function initEventListeners() {
    const searchInput = document.getElementById('searchInput');
    if (searchInput) searchInput.addEventListener('keyup', filterTable);
    
    document.querySelectorAll('.modal').forEach(modal => {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.classList.remove('active');
                document.body.style.overflow = '';
            }
        });
    });
    
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal.active').forEach(modal => {
                modal.classList.remove('active');
            });
            document.body.style.overflow = '';
        }
    });
}

// ============================================
// 11. STYLES POUR NOTIFICATIONS
// ============================================
(function addStyles() {
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideIn { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
        @keyframes slideOut { from { transform: translateX(0); opacity: 1; } to { transform: translateX(100%); opacity: 0; } }
        .page-dots { display: inline-flex; align-items: center; padding: 0 5px; color: var(--text-tertiary); font-weight: 600; }
    `;
    document.head.appendChild(style);
})();