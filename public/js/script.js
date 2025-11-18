// Theme Toggle
function initTheme() {
    const currentTheme = localStorage.getItem('theme') || 'dark';
    document.documentElement.setAttribute('data-theme', currentTheme);
    updateThemeButton(currentTheme);
}

function toggleTheme() {
    const currentTheme = document.documentElement.getAttribute('data-theme');
    const newTheme = currentTheme === 'dark' ? 'light' : 'dark';

    document.documentElement.setAttribute('data-theme', newTheme);
    localStorage.setItem('theme', newTheme);
    updateThemeButton(newTheme);
}

function updateThemeButton(theme) {
    const themeBtn = document.getElementById('themeToggle');
    if (themeBtn) {
        themeBtn.textContent = theme === 'dark' ? '☀️ Light' : '🌙 Dark';
    }
}

// Initialize theme on page load
document.addEventListener('DOMContentLoaded', function() {
    initTheme();

    const themeBtn = document.getElementById('themeToggle');
    if (themeBtn) {
        themeBtn.addEventListener('click', toggleTheme);
    }
});

// Form Validation Functions
function validateEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

function validatePassword(password) {
    return password.length >= 6;
}

function validateRequired(value) {
    return value.trim() !== '';
}

function showError(inputId, message) {
    const errorElement = document.getElementById(inputId + '-error');
    if (errorElement) {
        errorElement.textContent = message;
        errorElement.classList.add('show');
    }
}

function hideError(inputId) {
    const errorElement = document.getElementById(inputId + '-error');
    if (errorElement) {
        errorElement.classList.remove('show');
    }
}

function clearAllErrors() {
    const errors = document.querySelectorAll('.error');
    errors.forEach(error => error.classList.remove('show'));
}

// Registration Form Validation
function validateRegistrationForm(event) {
    clearAllErrors();
    let isValid = true;

    const username = document.getElementById('username').value;
    const email = document.getElementById('email').value;
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirm-password').value;

    if (!validateRequired(username)) {
        showError('username', 'Username is required');
        isValid = false;
    } else if (username.length < 3) {
        showError('username', 'Username must be at least 3 characters');
        isValid = false;
    }

    if (!validateRequired(email)) {
        showError('email', 'Email is required');
        isValid = false;
    } else if (!validateEmail(email)) {
        showError('email', 'Please enter a valid email address');
        isValid = false;
    }

    if (!validateRequired(password)) {
        showError('password', 'Password is required');
        isValid = false;
    } else if (!validatePassword(password)) {
        showError('password', 'Password must be at least 6 characters');
        isValid = false;
    }

    if (password !== confirmPassword) {
        showError('confirm-password', 'Passwords do not match');
        isValid = false;
    }

    if (!isValid) {
        event.preventDefault();
    }

    return isValid;
}

// Login Form Validation
function validateLoginForm(event) {
    clearAllErrors();
    let isValid = true;

    const email = document.getElementById('email').value;
    const password = document.getElementById('password').value;

    if (!validateRequired(email)) {
        showError('email', 'Email is required');
        isValid = false;
    } else if (!validateEmail(email)) {
        showError('email', 'Please enter a valid email address');
        isValid = false;
    }

    if (!validateRequired(password)) {
        showError('password', 'Password is required');
        isValid = false;
    }

    if (!isValid) {
        event.preventDefault();
    }

    return isValid;
}

// Cat Profile Form Validation
function validateCatForm(event) {
    clearAllErrors();
    let isValid = true;

    const catName = document.getElementById('cat-name').value;
    const bio = document.getElementById('bio').value;

    if (!validateRequired(catName)) {
        showError('cat-name', 'Cat name is required');
        isValid = false;
    } else if (catName.length < 2) {
        showError('cat-name', 'Cat name must be at least 2 characters');
        isValid = false;
    }

    if (bio.length > 500) {
        showError('bio', 'Bio must be less than 500 characters');
        isValid = false;
    }

    if (!isValid) {
        event.preventDefault();
    }

    return isValid;
}

// Post Form Validation
function validatePostForm(event) {
    clearAllErrors();
    let isValid = true;

    const caption = document.getElementById('caption').value;
    const imageInput = document.getElementById('image');

    if (caption.length > 500) {
        showError('caption', 'Caption must be less than 500 characters');
        isValid = false;
    }

    // Check if creating new post (image is required)
    if (imageInput && imageInput.hasAttribute('required')) {
        if (!imageInput.files || imageInput.files.length === 0) {
            showError('image', 'Please select an image');
            isValid = false;
        } else {
            // Validate file type
            const file = imageInput.files[0];
            const validTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
            if (!validTypes.includes(file.type)) {
                showError('image', 'Please select a valid image file (JPG, PNG, or GIF)');
                isValid = false;
            }
            // Validate file size (max 5MB)
            if (file.size > 5 * 1024 * 1024) {
                showError('image', 'Image size must be less than 5MB');
                isValid = false;
            }
        }
    }

    if (!isValid) {
        event.preventDefault();
    }

    return isValid;
}

// Delete Confirmation
function confirmDelete(itemName) {
    return confirm(`Are you sure you want to delete ${itemName}? This action cannot be undone.`);
}

// Image Preview
function previewImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();

        reader.onload = function(e) {
            const preview = document.getElementById('image-preview');
            if (preview) {
                preview.src = e.target.result;
                preview.style.display = 'block';
            }
        }

        reader.readAsDataURL(input.files[0]);
    }
}

// Character Counter
function updateCharacterCount(textareaId, counterId, maxLength) {
    const textarea = document.getElementById(textareaId);
    const counter = document.getElementById(counterId);

    if (textarea && counter) {
        const remaining = maxLength - textarea.value.length;
        counter.textContent = `${remaining} characters remaining`;

        if (remaining < 0) {
            counter.style.color = 'var(--red)';
        } else if (remaining < 50) {
            counter.style.color = 'var(--yellow)';
        } else {
            counter.style.color = 'var(--subtext0)';
        }
    }
}

// Real-time validation
function setupRealtimeValidation() {
    // Email validation
    const emailInputs = document.querySelectorAll('input[type="email"]');
    emailInputs.forEach(input => {
        input.addEventListener('blur', function() {
            if (this.value && !validateEmail(this.value)) {
                showError(this.id, 'Please enter a valid email address');
            } else {
                hideError(this.id);
            }
        });
    });

    // Password validation
    const passwordInputs = document.querySelectorAll('input[type="password"]');
    passwordInputs.forEach(input => {
        input.addEventListener('blur', function() {
            if (this.value && !validatePassword(this.value)) {
                showError(this.id, 'Password must be at least 6 characters');
            } else {
                hideError(this.id);
            }
        });
    });
}

// Initialize real-time validation on page load
document.addEventListener('DOMContentLoaded', function() {
    setupRealtimeValidation();
});

// Like/Unlike functionality
async function toggleLike(button) {
    const postId = button.dataset.postId;

    try {
        const formData = new FormData();
        formData.append('action', 'like');
        formData.append('post_id', postId);

        const response = await fetch('/pages/post-action.php', {
            method: 'POST',
            body: formData
        });

        const data = await response.json();

        if (data.success) {
            const likeIcon = button.querySelector('.like-icon');
            const likeCount = button.querySelector('.like-count');

            if (data.action === 'liked') {
                button.classList.add('liked');
                likeIcon.textContent = '❤️';
            } else {
                button.classList.remove('liked');
                likeIcon.textContent = '🤍';
            }

            likeCount.textContent = data.like_count;
        }
    } catch (error) {
        console.error('Error toggling like:', error);
    }
}

// Toggle comments visibility
function toggleComments(postId) {
    const commentsSection = document.getElementById(`comments-${postId}`);
    if (commentsSection.style.display === 'none') {
        commentsSection.style.display = 'block';
    } else {
        commentsSection.style.display = 'none';
    }
}

// Submit comment
async function submitComment(event, postId) {
    event.preventDefault();

    const form = event.target;
    const textarea = form.querySelector('textarea');
    const comment = textarea.value.trim();

    if (!comment) {
        return false;
    }

    try {
        const formData = new FormData();
        formData.append('action', 'comment');
        formData.append('post_id', postId);
        formData.append('comment', comment);

        const response = await fetch('/pages/post-action.php', {
            method: 'POST',
            body: formData
        });

        const data = await response.json();

        if (data.success) {
            // Add new comment to the list
            const commentsList = document.getElementById(`comments-list-${postId}`);
            const commentHTML = `
                <div class="comment" id="comment-${data.comment.id}">
                    <strong>@${data.comment.username}</strong>
                    <p>${data.comment.comment}</p>
                    <span class="comment-date">Just now</span>
                    <button class="delete-comment-btn" onclick="deleteComment(${data.comment.id}, ${postId})">Delete</button>
                </div>
            `;
            commentsList.insertAdjacentHTML('beforeend', commentHTML);

            // Clear textarea
            textarea.value = '';

            // Update comment count
            const commentBtn = document.querySelector(`[onclick="toggleComments(${postId})"] span`);
            if (commentBtn) {
                const currentCount = parseInt(commentBtn.textContent);
                commentBtn.textContent = currentCount + 1;
            }
        } else {
            alert(data.message || 'Failed to add comment');
        }
    } catch (error) {
        console.error('Error submitting comment:', error);
        alert('Failed to add comment');
    }

    return false;
}

// Delete comment
async function deleteComment(commentId, postId) {
    if (!confirm('Are you sure you want to delete this comment?')) {
        return;
    }

    try {
        const formData = new FormData();
        formData.append('action', 'delete_comment');
        formData.append('comment_id', commentId);
        formData.append('post_id', postId);

        const response = await fetch('/pages/post-action.php', {
            method: 'POST',
            body: formData
        });

        const data = await response.json();

        if (data.success) {
            // Remove comment from DOM
            const commentElement = document.getElementById(`comment-${commentId}`);
            if (commentElement) {
                commentElement.remove();
            }

            // Update comment count
            const commentBtn = document.querySelector(`[onclick="toggleComments(${postId})"] span`);
            if (commentBtn) {
                const currentCount = parseInt(commentBtn.textContent);
                commentBtn.textContent = Math.max(0, currentCount - 1);
            }
        } else {
            alert(data.message || 'Failed to delete comment');
        }
    } catch (error) {
        console.error('Error deleting comment:', error);
        alert('Failed to delete comment');
    }
}
