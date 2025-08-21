/**
 * Main JavaScript Functions for Digital Cards
 * Enhanced interactivity and smooth animations
 */

// Initialize everything when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    initializeApp();
});

/**
 * Initialize the application
 */
function initializeApp() {
    // Initialize smooth scrolling
    initSmoothScrolling();
    
    // Initialize image lazy loading
    initLazyLoading();
    
    // Initialize animations
    initAnimations();
    
    // Initialize touch gestures
    initTouchGestures();
    
    // Initialize service worker for PWA
    initServiceWorker();
    
    // Initialize analytics tracking
    initAnalytics();
}

/**
 * Smooth scrolling for internal links
 */
function initSmoothScrolling() {
    const links = document.querySelectorAll('a[href^="#"]');
    links.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const targetId = this.getAttribute('href').substring(1);
            const target = document.getElementById(targetId);
            
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
}

/**
 * Lazy loading for images
 */
function initLazyLoading() {
    if ('IntersectionObserver' in window) {
        const imageObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    img.src = img.dataset.src;
                    img.classList.remove('lazy');
                    img.classList.add('fadeIn');
                    imageObserver.unobserve(img);
                }
            });
        });

        const lazyImages = document.querySelectorAll('img[data-src]');
        lazyImages.forEach(img => imageObserver.observe(img));
    }
}

/**
 * Initialize scroll animations
 */
function initAnimations() {
    if ('IntersectionObserver' in window) {
        const animationObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('fadeInUpBig');
                }
            });
        }, {
            threshold: 0.1
        });

        const animateElements = document.querySelectorAll('.card, .content-item, .image-wrapper');
        animateElements.forEach(el => animationObserver.observe(el));
    }
}

/**
 * Touch gestures for mobile
 */
function initTouchGestures() {
    let touchStartX = 0;
    let touchEndX = 0;
    
    document.addEventListener('touchstart', function(e) {
        touchStartX = e.changedTouches[0].screenX;
    });
    
    document.addEventListener('touchend', function(e) {
        touchEndX = e.changedTouches.screenX;
        handleSwipe();
    });
    
    function handleSwipe() {
        const swipeThreshold = 50;
        const swipeDistance = touchEndX - touchStartX;
        
        if (Math.abs(swipeDistance) > swipeThreshold) {
            if (swipeDistance > 0) {
                // Swipe right - could implement navigation
                console.log('Swipe right detected');
            } else {
                // Swipe left - could implement navigation  
                console.log('Swipe left detected');
            }
        }
    }
}

/**
 * Image modal functionality
 */
function openModal(src, caption) {
    const modal = document.getElementById('imageModal');
    const modalImg = document.getElementById('modalImage');
    const captionElement = document.getElementById('caption');
    
    if (modal && modalImg && captionElement) {
        modal.style.display = 'block';
        modalImg.src = src;
        captionElement.textContent = caption || '';
        modal.classList.add('fadeIn');
        
        // Prevent body scroll
        document.body.style.overflow = 'hidden';
    }
}

function closeModal() {
    const modal = document.getElementById('imageModal');
    if (modal) {
        modal.style.display = 'none';
        modal.classList.remove('fadeIn');
        
        // Restore body scroll
        document.body.style.overflow = 'auto';
    }
}

/**
 * Share modal functionality
 */
function shareProfile() {
    const modal = document.getElementById('shareModal');
    if (modal) {
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
}

function closeShareModal() {
    const modal = document.getElementById('shareModal');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
}

/**
 * Social media sharing functions
 */
function shareWhatsApp() {
    const url = encodeURIComponent(window.location.href);
    const text = encodeURIComponent(getShareText());
    window.open(`https://wa.me/?text=${text} ${url}`, '_blank');
}

function shareFacebook() {
    const url = encodeURIComponent(window.location.href);
    window.open(`https://www.facebook.com/sharer/sharer.php?u=${url}`, '_blank');
}

function shareTwitter() {
    const url = encodeURIComponent(window.location.href);
    const text = encodeURIComponent(getShareText());
    window.open(`https://twitter.com/intent/tweet?text=${text}&url=${url}`, '_blank');
}

function shareLinkedIn() {
    const url = encodeURIComponent(window.location.href);
    const title = encodeURIComponent(document.title);
    window.open(`https://www.linkedin.com/sharing/share-offsite/?url=${url}&title=${title}`, '_blank');
}

function shareEmail() {
    const subject = encodeURIComponent(document.title);
    const body = encodeURIComponent(`${getShareText()}\n\n${window.location.href}`);
    window.location.href = `mailto:?subject=${subject}&body=${body}`;
}

function copyLink() {
    if (navigator.clipboard) {
        navigator.clipboard.writeText(window.location.href).then(() => {
            showToast('Link copied to clipboard!');
        }).catch(() => {
            fallbackCopyLink();
        });
    } else {
        fallbackCopyLink();
    }
}

function fallbackCopyLink() {
    const textArea = document.createElement('textarea');
    textArea.value = window.location.href;
    document.body.appendChild(textArea);
    textArea.select();
    
    try {
        document.execCommand('copy');
        showToast('Link copied to clipboard!');
    } catch (err) {
        showToast('Failed to copy link', 'error');
    }
    
    document.body.removeChild(textArea);
}

/**
 * Get share text from page content
 */
function getShareText() {
    const doctorName = document.querySelector('.personname')?.textContent || 'Doctor';
    return `Check out ${doctorName}'s digital card`;
}

/**
 * Add to contacts functionality
 */
function addToContacts() {
    // Extract contact information from the page
    const contact = extractContactInfo();
    
    if (!contact.name) {
        showToast('Contact information not available', 'error');
        return;
    }
    
    // Create vCard
    const vcard = createVCard(contact);
    
    // Download vCard
    downloadVCard(vcard, contact.name);
}

function extractContactInfo() {
    return {
        name: document.querySelector('.personname')?.textContent?.trim() || '',
        phone: extractFromContactTable('phone') || '',
        email: extractFromContactTable('email') || '',
        organization: extractFromContactTable('company') || '',
        website: window.location.href,
        address: extractFromContactTable('address') || ''
    };
}

function extractFromContactTable(type) {
    const rows = document.querySelectorAll('.contactdata tr');
    for (const row of rows) {
        const icon = row.querySelector('i');
        const text = row.querySelector('td:last-child')?.textContent?.trim();
        
        if (!icon || !text) continue;
        
        const iconClass = icon.className;
        
        if (type === 'phone' && iconClass.includes('fa-phone')) {
            return text.replace(/[^\d+]/g, '');
        } else if (type === 'email' && iconClass.includes('fa-envelope')) {
            return text;
        } else if (type === 'address' && iconClass.includes('fa-map')) {
            return text;
        } else if (type === 'website' && iconClass.includes('fa-globe')) {
            return text;
        }
    }
    return '';
}

function createVCard(contact) {
    let vcard = 'BEGIN:VCARD\nVERSION:3.0\n';
    vcard += `FN:${contact.name}\n`;
    
    if (contact.organization) {
        vcard += `ORG:${contact.organization}\n`;
    }
    
    if (contact.phone) {
        vcard += `TEL:${contact.phone}\n`;
    }
    
    if (contact.email) {
        vcard += `EMAIL:${contact.email}\n`;
    }
    
    if (contact.website) {
        vcard += `URL:${contact.website}\n`;
    }
    
    if (contact.address) {
        vcard += `ADR:;;${contact.address};;;;\n`;
    }
    
    vcard += 'END:VCARD';
    return vcard;
}

function downloadVCard(vcard, filename) {
    const blob = new Blob([vcard], { type: 'text/vcard;charset=utf-8' });
    const url = window.URL.createObjectURL(blob);
    
    const link = document.createElement('a');
    link.href = url;
    link.download = `${filename}.vcf`;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    
    window.URL.revokeObjectURL(url);
    showToast('Contact downloaded!');
}

/**
 * Scroll to section functionality
 */
function scrollToSection(sectionName) {
    const sections = {
        'about': '.page-container:has(.section-heading)',
        'services': '.card',
        'gallery': '.images-container',
        'videos': 'iframe',
        'contact': '.contactdata'
    };
    
    const selector = sections[sectionName];
    if (selector) {
        const element = document.querySelector(selector);
        if (element) {
            element.scrollIntoView({ 
                behavior: 'smooth',
                block: 'start'
            });
        }
    }
}

/**
 * Toast notification system
 */
function showToast(message, type = 'success') {
    // Remove existing toasts
    const existingToasts = document.querySelectorAll('.toast-notification');
    existingToasts.forEach(toast => toast.remove());
    
    const toast = document.createElement('div');
    toast.className = `toast-notification toast-${type}`;
    toast.innerHTML = `
        <div class="toast-content">
            <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
            <span>${message}</span>
        </div>
    `;
    
    // Add CSS if not already present
    if (!document.querySelector('#toast-styles')) {
        const style = document.createElement('style');
        style.id = 'toast-styles';
        style.textContent = `
            .toast-notification {
                position: fixed;
                top: 20px;
                right: 20px;
                background: white;
                padding: 15px 20px;
                border-radius: 10px;
                box-shadow: 0 5px 20px rgba(0,0,0,0.15);
                z-index: 10000;
                animation: toastSlideIn 0.3s ease;
                border-left: 4px solid var(--theme-color);
            }
            
            .toast-success { border-left-color: #28a745; }
            .toast-error { border-left-color: #dc3545; }
            
            .toast-content {
                display: flex;
                align-items: center;
                gap: 10px;
            }
            
            .toast-content i {
                font-size: 1.2rem;
            }
            
            .toast-success i { color: #28a745; }
            .toast-error i { color: #dc3545; }
            
            @keyframes toastSlideIn {
                from {
                    opacity: 0;
                    transform: translateX(100%);
                }
                to {
                    opacity: 1;
                    transform: translateX(0);
                }
            }
            
            @keyframes toastSlideOut {
                from {
                    opacity: 1;
                    transform: translateX(0);
                }
                to {
                    opacity: 0;
                    transform: translateX(100%);
                }
            }
        `;
        document.head.appendChild(style);
    }
    
    document.body.appendChild(toast);
    
    // Auto remove after 3 seconds
    setTimeout(() => {
        toast.style.animation = 'toastSlideOut 0.3s ease';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

/**
 * Initialize Service Worker for PWA functionality
 */
function initServiceWorker() {
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('/sw.js')
                .then((registration) => {
                    console.log('SW registered: ', registration);
                })
                .catch((registrationError) => {
                    console.log('SW registration failed: ', registrationError);
                });
        });
    }
}

/**
 * Analytics tracking
 */
function initAnalytics() {
    // Track page views
    trackEvent('page_view', {
        page_title: document.title,
        page_location: window.location.href
    });
    
    // Track contact interactions
    document.querySelectorAll('.contact-icon').forEach(icon => {
        icon.addEventListener('click', function() {
            const action = this.href.includes('tel:') ? 'phone_click' : 
                          this.href.includes('mailto:') ? 'email_click' : 
                          this.href.includes('wa.me') ? 'whatsapp_click' : 'contact_click';
            
            trackEvent(action, {
                contact_method: action.replace('_click', '')
            });
        });
    });
    
    // Track share events
    document.querySelectorAll('[onclick*="share"]').forEach(btn => {
        btn.addEventListener('click', function() {
            const platform = this.onclick.toString().match(/share(\w+)/)?.[1] || 'unknown';
            trackEvent('share', {
                platform: platform.toLowerCase()
            });
        });
    });
}

function trackEvent(eventName, parameters = {}) {
    // Google Analytics 4
    if (typeof gtag !== 'undefined') {
        gtag('event', eventName, parameters);
    }
    
    // Custom analytics can be added here
    console.log('Event tracked:', eventName, parameters);
}

/**
 * Close modals when clicking outside
 */
window.addEventListener('click', function(event) {
    const imageModal = document.getElementById('imageModal');
    const shareModal = document.getElementById('shareModal');
    
    if (event.target === imageModal) {
        closeModal();
    }
    
    if (event.target === shareModal) {
        closeShareModal();
    }
});

/**
 * Keyboard navigation support
 */
document.addEventListener('keydown', function(event) {
    // Close modals with Escape key
    if (event.key === 'Escape') {
        closeModal();
        closeShareModal();
    }
    
    // Navigation with arrow keys
    if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
        const images = document.querySelectorAll('.image-wrapper img');
        if (images.length > 1) {
            // Could implement image gallery navigation
            console.log('Navigation key pressed:', event.key);
        }
    }
});

/**
 * Handle online/offline status
 */
window.addEventListener('online', function() {
    showToast('You are back online!');
});

window.addEventListener('offline', function() {
    showToast('You are offline. Some features may not work.', 'error');
});

/**
 * Performance optimization - preload critical resources
 */
function preloadCriticalResources() {
    const criticalImages = document.querySelectorAll('img[data-critical]');
    criticalImages.forEach(img => {
        if (img.dataset.src) {
            const preloader = new Image();
            preloader.src = img.dataset.src;
        }
    });
}

/**
 * Initialize on page load
 */
window.addEventListener('load', function() {
    preloadCriticalResources();
    
    // Remove loading classes
    document.body.classList.remove('loading');
    
    // Initialize any third-party widgets
    initThirdPartyWidgets();
});

function initThirdPartyWidgets() {
    // Initialize any third-party integrations
    // Map widgets, chat widgets, etc.
}

/**
 * Utility functions
 */
const utils = {
    debounce: function(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    },
    
    throttle: function(func, limit) {
        let inThrottle;
        return function() {
            const args = arguments;
            const context = this;
            if (!inThrottle) {
                func.apply(context, args);
                inThrottle = true;
                setTimeout(() => inThrottle = false, limit);
            }
        };
    },
    
    formatPhoneNumber: function(phone) {
        return phone.replace(/[^\d+]/g, '');
    },
    
    isValidEmail: function(email) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
    }
};

// Export utils for global access
window.DigitalCardUtils = utils;
