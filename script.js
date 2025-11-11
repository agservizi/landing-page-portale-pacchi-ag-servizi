// ============================================
// GLOBAL STATE
// ============================================
let currentStep = 1;
const totalSteps = 3;

// ============================================
// DOM ELEMENTS
// ============================================
const openFormBtn = document.getElementById('openFormBtn');
const closeModalBtn = document.getElementById('closeModalBtn');
const modalOverlay = document.getElementById('modalOverlay');
const reportModal = document.getElementById('reportModal');
const reportForm = document.getElementById('reportForm');
const prevBtn = document.getElementById('prevBtn');
const nextBtn = document.getElementById('nextBtn');
const submitBtn = document.getElementById('submitBtn');
const progressFill = document.getElementById('progressFill');
const successMessage = document.getElementById('successMessage');
const newReportBtn = document.getElementById('newReportBtn');

// ============================================
// MODAL FUNCTIONS
// ============================================
function openModal() {
    reportModal.classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeModal() {
    reportModal.classList.remove('active');
    document.body.style.overflow = '';
    resetForm();
}

function resetForm() {
    reportForm.reset();
    currentStep = 1;
    updateStep();
    reportForm.style.display = 'block';
    successMessage.style.display = 'none';
}

// ============================================
// STEP NAVIGATION
// ============================================
function updateStep() {
    // Update form steps
    const steps = document.querySelectorAll('.form-step');
    steps.forEach((step, index) => {
        if (index + 1 === currentStep) {
            step.classList.add('active');
        } else {
            step.classList.remove('active');
        }
    });

    // Update progress steps
    const progressSteps = document.querySelectorAll('.progress-step');
    progressSteps.forEach((step, index) => {
        if (index + 1 <= currentStep) {
            step.classList.add('active');
        } else {
            step.classList.remove('active');
        }
    });

    // Update progress bar
    const progress = (currentStep / totalSteps) * 100;
    progressFill.style.width = `${progress}%`;

    // Update buttons visibility
    if (currentStep === 1) {
        prevBtn.style.display = 'none';
        nextBtn.style.display = 'inline-flex';
        submitBtn.style.display = 'none';
    } else if (currentStep === totalSteps) {
        prevBtn.style.display = 'inline-flex';
        nextBtn.style.display = 'none';
        submitBtn.style.display = 'inline-flex';
    } else {
        prevBtn.style.display = 'inline-flex';
        nextBtn.style.display = 'inline-flex';
        submitBtn.style.display = 'none';
    }
}

function validateCurrentStep() {
    const currentStepElement = document.querySelector(`.form-step[data-step="${currentStep}"]`);
    const requiredInputs = currentStepElement.querySelectorAll('[required]');
    
    for (let input of requiredInputs) {
        if (input.type === 'radio') {
            const radioGroup = currentStepElement.querySelectorAll(`[name="${input.name}"]`);
            const isChecked = Array.from(radioGroup).some(radio => radio.checked);
            if (!isChecked) {
                showError('Seleziona un corriere');
                return false;
            }
        } else if (!input.value.trim()) {
            input.focus();
            showError('Compila tutti i campi obbligatori');
            return false;
        }
    }
    
    return true;
}

function nextStep() {
    if (validateCurrentStep() && currentStep < totalSteps) {
        currentStep++;
        updateStep();
    }
}

function prevStep() {
    if (currentStep > 1) {
        currentStep--;
        updateStep();
    }
}

// ============================================
// FORM SUBMISSION
// ============================================
async function handleSubmit(e) {
    e.preventDefault();
    
    if (!validateCurrentStep()) {
        return;
    }

    // Show loading state
    submitBtn.disabled = true;
    submitBtn.innerHTML = `
        <svg class="spinner" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="12" cy="12" r="10" opacity="0.25"/>
            <path d="M12 2a10 10 0 0 1 10 10" opacity="0.75"/>
        </svg>
        Invio in corso...
    `;

    // Collect form data
    const formData = new FormData(reportForm);
    
    try {
        // Simulate API call (replace with actual endpoint)
        const response = await fetch('submit.php', {
            method: 'POST',
            body: formData
        });

        if (response.ok) {
            // Show success message
            reportForm.style.display = 'none';
            successMessage.style.display = 'block';
            
            // Send notification (optional)
            if ('Notification' in window && Notification.permission === 'granted') {
                new Notification('Segnalazione inviata!', {
                    body: 'La tua segnalazione è stata ricevuta correttamente.',
                    icon: '/favicon.ico'
                });
            }
        } else {
            throw new Error('Errore durante l\'invio');
        }
    } catch (error) {
        console.error('Error:', error);
        showError('Si è verificato un errore. Riprova più tardi.');
    } finally {
        submitBtn.disabled = false;
        submitBtn.innerHTML = `
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M20 6L9 17l-5-5"/>
            </svg>
            Invia Segnalazione
        `;
    }
}

// ============================================
// NOTIFICATIONS
// ============================================
function showError(message) {
    // Create toast notification
    const toast = document.createElement('div');
    toast.className = 'toast toast-error';
    toast.innerHTML = `
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="12" cy="12" r="10"/>
            <line x1="12" y1="8" x2="12" y2="12"/>
            <line x1="12" y1="16" x2="12.01" y2="16"/>
        </svg>
        <span>${message}</span>
    `;
    
    document.body.appendChild(toast);
    
    // Add styles if not already present
    if (!document.querySelector('#toast-styles')) {
        const style = document.createElement('style');
        style.id = 'toast-styles';
        style.textContent = `
            .toast {
                position: fixed;
                bottom: 2rem;
                right: 2rem;
                padding: 1rem 1.5rem;
                background: rgba(239, 68, 68, 0.95);
                color: white;
                border-radius: 0.75rem;
                display: flex;
                align-items: center;
                gap: 0.75rem;
                box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
                backdrop-filter: blur(10px);
                animation: slideInRight 0.3s ease;
                z-index: 10000;
                max-width: 400px;
            }
            
            .toast svg {
                width: 20px;
                height: 20px;
                flex-shrink: 0;
            }
            
            @keyframes slideInRight {
                from {
                    transform: translateX(100%);
                    opacity: 0;
                }
                to {
                    transform: translateX(0);
                    opacity: 1;
                }
            }
            
            @keyframes slideOutRight {
                from {
                    transform: translateX(0);
                    opacity: 1;
                }
                to {
                    transform: translateX(100%);
                    opacity: 0;
                }
            }
            
            .spinner {
                animation: spin 1s linear infinite;
                width: 18px;
                height: 18px;
            }
            
            @keyframes spin {
                from {
                    transform: rotate(0deg);
                }
                to {
                    transform: rotate(360deg);
                }
            }
        `;
        document.head.appendChild(style);
    }
    
    // Auto remove after 3 seconds
    setTimeout(() => {
        toast.style.animation = 'slideOutRight 0.3s ease';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// ============================================
// STATS COUNTER ANIMATION
// ============================================
function animateCounter(element) {
    const target = parseInt(element.getAttribute('data-target'));
    const duration = 2000; // 2 seconds
    const increment = target / (duration / 16); // 60fps
    let current = 0;
    
    const timer = setInterval(() => {
        current += increment;
        if (current >= target) {
            element.textContent = target;
            clearInterval(timer);
        } else {
            element.textContent = Math.floor(current);
        }
    }, 16);
}

// ============================================
// INTERSECTION OBSERVER FOR ANIMATIONS
// ============================================
const observerOptions = {
    threshold: 0.3,
    rootMargin: '0px'
};

const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            // Animate stats counters
            if (entry.target.classList.contains('stat-number')) {
                animateCounter(entry.target);
                observer.unobserve(entry.target);
            }
            
            // Add animation classes
            entry.target.classList.add('animated');
        }
    });
}, observerOptions);

// ============================================
// FORM INPUT ENHANCEMENTS
// ============================================
function enhanceFormInputs() {
    // Add floating label effect
    const inputs = document.querySelectorAll('.form-input, .form-textarea');
    
    inputs.forEach(input => {
        input.addEventListener('focus', () => {
            input.parentElement.classList.add('focused');
        });
        
        input.addEventListener('blur', () => {
            if (!input.value) {
                input.parentElement.classList.remove('focused');
            }
        });
        
        // Real-time validation feedback
        input.addEventListener('input', () => {
            if (input.validity.valid) {
                input.style.borderColor = 'var(--success)';
            } else if (input.value) {
                input.style.borderColor = 'var(--danger)';
            } else {
                input.style.borderColor = 'rgba(255, 255, 255, 0.1)';
            }
        });
    });
}

// ============================================
// CARRIER BADGE INTERACTIONS
// ============================================
function enhanceCarrierBadges() {
    const badges = document.querySelectorAll('.carrier-badge');
    
    badges.forEach((badge, index) => {
        badge.style.animationDelay = `${index * 0.1}s`;
        badge.classList.add('fade-in');
    });
}

// ============================================
// KEYBOARD SHORTCUTS
// ============================================
function setupKeyboardShortcuts() {
    document.addEventListener('keydown', (e) => {
        // Close modal with Escape
        if (e.key === 'Escape' && reportModal.classList.contains('active')) {
            closeModal();
        }
        
        // Next step with Enter (if not on textarea)
        if (e.key === 'Enter' && reportModal.classList.contains('active')) {
            if (document.activeElement.tagName !== 'TEXTAREA') {
                e.preventDefault();
                if (currentStep < totalSteps) {
                    nextStep();
                }
            }
        }
    });
}

// ============================================
// FORM AUTO-SAVE (Optional)
// ============================================
function setupAutoSave() {
    const formInputs = reportForm.querySelectorAll('input, textarea');
    
    formInputs.forEach(input => {
        // Load saved data
        const savedValue = localStorage.getItem(`form_${input.name}`);
        if (savedValue && input.type !== 'radio') {
            input.value = savedValue;
        } else if (savedValue && input.type === 'radio' && input.value === savedValue) {
            input.checked = true;
        }
        
        // Save on input
        input.addEventListener('input', () => {
            if (input.type === 'radio') {
                if (input.checked) {
                    localStorage.setItem(`form_${input.name}`, input.value);
                }
            } else {
                localStorage.setItem(`form_${input.name}`, input.value);
            }
        });
    });
}

function clearAutoSave() {
    const formInputs = reportForm.querySelectorAll('input, textarea');
    formInputs.forEach(input => {
        localStorage.removeItem(`form_${input.name}`);
    });
}

// ============================================
// NOTIFICATION PERMISSION
// ============================================
function requestNotificationPermission() {
    if ('Notification' in window && Notification.permission === 'default') {
        Notification.requestPermission();
    }
}

// ============================================
// EVENT LISTENERS
// ============================================
function setupEventListeners() {
    // Modal controls
    openFormBtn.addEventListener('click', openModal);
    closeModalBtn.addEventListener('click', closeModal);
    modalOverlay.addEventListener('click', closeModal);
    
    // Form navigation
    nextBtn.addEventListener('click', nextStep);
    prevBtn.addEventListener('click', prevStep);
    reportForm.addEventListener('submit', handleSubmit);
    
    // New report button
    newReportBtn.addEventListener('click', () => {
        resetForm();
        clearAutoSave();
    });
    
    // Prevent modal close when clicking inside
    document.querySelector('.modal-container').addEventListener('click', (e) => {
        e.stopPropagation();
    });
}

// ============================================
// PAGE LOAD ANIMATIONS
// ============================================
function initAnimations() {
    // Observe stat numbers
    document.querySelectorAll('.stat-number').forEach(stat => {
        observer.observe(stat);
    });
    
    // Observe info cards
    document.querySelectorAll('.info-card').forEach(card => {
        observer.observe(card);
    });
}

// ============================================
// PARALLAX EFFECT
// ============================================
function setupParallax() {
    let lastScrollY = window.scrollY;
    
    window.addEventListener('scroll', () => {
        const scrollY = window.scrollY;
        const orbs = document.querySelectorAll('.gradient-orb');
        
        orbs.forEach((orb, index) => {
            const speed = 0.5 + (index * 0.2);
            const yPos = scrollY * speed;
            orb.style.transform = `translate(0, ${yPos}px)`;
        });
        
        lastScrollY = scrollY;
    }, { passive: true });
}

// ============================================
// SMOOTH SCROLL
// ============================================
function setupSmoothScroll() {
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
}

// ============================================
// FORM FIELD FORMATTING
// ============================================
function setupFieldFormatting() {
    // Phone number formatting
    const phoneInput = document.getElementById('phone');
    if (phoneInput) {
        phoneInput.addEventListener('input', (e) => {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 0) {
                if (!value.startsWith('39')) {
                    value = '39' + value;
                }
                e.target.value = '+' + value;
            }
        });
    }
    
    // Tracking code formatting (uppercase)
    const trackingInput = document.getElementById('trackingCode');
    if (trackingInput) {
        trackingInput.addEventListener('input', (e) => {
            e.target.value = e.target.value.toUpperCase();
        });
    }
}

// ============================================
// PERFORMANCE MONITORING
// ============================================
function monitorPerformance() {
    if ('PerformanceObserver' in window) {
        const observer = new PerformanceObserver((list) => {
            for (const entry of list.getEntries()) {
                console.log('Performance:', entry.name, entry.duration);
            }
        });
        
        observer.observe({ entryTypes: ['measure', 'navigation'] });
    }
}

// ============================================
// INITIALIZATION
// ============================================
document.addEventListener('DOMContentLoaded', () => {
    console.log('🚀 Pickup CoreSuite - Report System Initialized');
    
    // Setup all features
    setupEventListeners();
    initAnimations();
    enhanceFormInputs();
    enhanceCarrierBadges();
    setupKeyboardShortcuts();
    setupAutoSave();
    setupParallax();
    setupSmoothScroll();
    setupFieldFormatting();
    requestNotificationPermission();
    
    // Update initial step
    updateStep();
    
    // Log performance in development
    if (location.hostname === 'localhost' || location.hostname === '127.0.0.1') {
        monitorPerformance();
    }
});

// ============================================
// SERVICE WORKER (Optional - for PWA)
// ============================================
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        // Uncomment to enable service worker
        // navigator.serviceWorker.register('/sw.js')
        //     .then(reg => console.log('Service Worker registered'))
        //     .catch(err => console.error('Service Worker registration failed'));
    });
}

// ============================================
// EXPORT FOR TESTING (Optional)
// ============================================
if (typeof module !== 'undefined' && module.exports) {
    module.exports = {
        validateCurrentStep,
        nextStep,
        prevStep,
        handleSubmit
    };
}