// Main JavaScript file for Bubble Tea Forum

document.addEventListener('DOMContentLoaded', function() {
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
    
    // Initialize popovers
    var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });
    
    // Active navigation links
    const currentPage = window.location.search.split('page=')[1]?.split('&')[0] || 'home';
    document.querySelectorAll('.nav-link').forEach(link => {
        if (link.getAttribute('href').includes(`page=${currentPage}`)) {
            link.classList.add('active');
        }
    });
    
    // Image preview for file inputs
    const imageInputs = document.querySelectorAll('input[type="file"][accept*="image"]');
    imageInputs.forEach(input => {
        input.addEventListener('change', function() {
            const previewContainer = this.nextElementSibling;
            if (previewContainer && previewContainer.classList.contains('image-preview')) {
                previewContainer.innerHTML = '';
                
                for (let i = 0; i < this.files.length; i++) {
                    const file = this.files[i];
                    if (file.type.startsWith('image/')) {
                        const reader = new FileReader();
                        const preview = document.createElement('img');
                        preview.classList.add('preview-image', 'img-thumbnail', 'me-2', 'mb-2');
                        preview.style.maxHeight = '150px';
                        
                        reader.onload = function(e) {
                            preview.src = e.target.result;
                        };
                        
                        reader.readAsDataURL(file);
                        previewContainer.appendChild(preview);
                    }
                }
            }
        });
    });
    
    // Star rating inputs
    const ratingInputs = document.querySelectorAll('.rating-input');
    ratingInputs.forEach(input => {
        const stars = input.querySelectorAll('.rating-star');
        stars.forEach((star, index) => {
            star.addEventListener('click', () => {
                const rating = index + 1;
                input.querySelector('input[type="hidden"]').value = rating;
                
                stars.forEach((s, i) => {
                    s.classList.toggle('text-warning', i < rating);
                    s.classList.toggle('text-muted', i >= rating);
                });
            });
            
            star.addEventListener('mouseover', () => {
                const rating = index + 1;
                stars.forEach((s, i) => {
                    s.classList.toggle('text-warning', i < rating);
                    s.classList.toggle('text-muted', i >= rating);
                });
            });
            
            star.addEventListener('mouseout', () => {
                const currentRating = parseInt(input.querySelector('input[type="hidden"]').value) || 0;
                stars.forEach((s, i) => {
                    s.classList.toggle('text-warning', i < currentRating);
                    s.classList.toggle('text-muted', i >= currentRating);
                });
            });
        });
    });
    
    // Comment form character counter
    const commentForms = document.querySelectorAll('.comment-form');
    commentForms.forEach(form => {
        const textarea = form.querySelector('textarea');
        const counter = form.querySelector('.character-counter');
        
        if (textarea && counter) {
            textarea.addEventListener('input', () => {
                const remaining = 1000 - textarea.value.length;
                counter.textContent = `${remaining} ký tự còn lại`;
                counter.classList.toggle('text-danger', remaining < 0);
                form.querySelector('button[type="submit"]').disabled = remaining < 0;
            });
        }
    });
    
    // Confirm delete actions
    document.querySelectorAll('[data-confirm]').forEach(element => {
        element.addEventListener('click', function(e) {
            if (!confirm(this.dataset.confirm)) {
                e.preventDefault();
            }
        });
    });
    
    // Show toast notifications
    const showToast = (message, type = 'success') => {
        const toast = document.createElement('div');
        toast.classList.add('toast', 'show');
        toast.setAttribute('role', 'alert');
        toast.setAttribute('aria-live', 'assertive');
        toast.setAttribute('aria-atomic', 'true');
        
        toast.innerHTML = `
            <div class="toast-header">
                <strong class="me-auto">${type === 'success' ? 'Thành công' : 'Lỗi'}</strong>
                <button type="button" class="btn-close" data-bs-dismiss="toast"></button>
            </div>
            <div class="toast-body">${message}</div>
        `;
        
        document.body.appendChild(toast);
        
        setTimeout(() => {
            toast.remove();
        }, 3000);
    };
    
    // Handle form submissions with AJAX
    document.querySelectorAll('form[data-ajax]').forEach(form => {
        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const submitButton = form.querySelector('button[type="submit"]');
            const originalText = submitButton.innerHTML;
            submitButton.disabled = true;
            submitButton.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Đang xử lý...';
            
            try {
                const formData = new FormData(form);
                const response = await fetch(form.action, {
                    method: form.method,
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showToast(data.message);
                    if (data.redirect) {
                        window.location.href = data.redirect;
                    }
                } else {
                    showToast(data.message, 'error');
                }
            } catch (error) {
                showToast('Có lỗi xảy ra, vui lòng thử lại.', 'error');
            } finally {
                submitButton.disabled = false;
                submitButton.innerHTML = originalText;
            }
        });
    });
}); 