import './bootstrap';

// ============================================================
// Digital Cafe Online interface behavior
// ============================================================

// Global state for mobile custom task document staging
window.mobileStagedFiles = [];

// ============================================================
// Doc Slot Upload Handler (used by x-doc-slot component)
// ============================================================
window.handleDocSlotUpload = (event, slotId) => {
    const file = event.target.files?.[0];
    if (!file) return;
    
    const container = document.getElementById(`slot-container-${slotId}`);
    if (container) {
        container.classList.add('border-forest', 'bg-forest/5');
        container.classList.remove('border-ink', 'bg-parchment-50');
        
        const actionBtn = container.querySelector(`#slot-action-${slotId} label`);
        if (actionBtn) {
            actionBtn.innerHTML = `✓ ${file.name}`;
            actionBtn.classList.add('bg-forest', 'text-white');
            actionBtn.classList.remove('bg-parchment-100', 'hover:bg-parchment-200', 'text-ink');
        }
    }
};

// ============================================================
// Mobile Custom Task Document Staging
// ============================================================
window.stageMobileCustomFile = (file, slotLabel) => {
    window.mobileStagedFiles.push({ file, slotLabel, id: Date.now() + Math.random() });
    renderMobileStagedFiles();
};

window.renderMobileStagedFiles = () => {
    const container = document.getElementById('mobileCustomStagedFilesContainer');
    const list = document.getElementById('mobileCustomStagedFilesList');
    const countBadge = document.getElementById('mobileCustomStagedCountBadge');
    
    if (!container || !list || !countBadge) return;
    
    if (window.mobileStagedFiles.length === 0) {
        container.classList.add('hidden');
        return;
    }
    
    container.classList.remove('hidden');
    countBadge.textContent = `📎 Attached Documents (${window.mobileStagedFiles.length})`;
    
    list.innerHTML = window.mobileStagedFiles.map(f => `
        <span class="bg-parchment-100 border border-ink rounded-lg px-2.5 py-1 text-xs font-hand flex items-center gap-1">
            ${f.slotLabel}: ${f.file.name}
            <button onclick="removeMobileStagedFile(${f.id})" class="text-ink-muted hover:text-terracotta">✕</button>
        </span>
    `).join('');
};

window.removeMobileStagedFile = (id) => {
    const idx = window.mobileStagedFiles.findIndex(f => f.id === id);
    if (idx !== -1) window.mobileStagedFiles.splice(idx, 1);
    renderMobileStagedFiles();
};

window.clearMobileCustomStagedFiles = () => {
    window.mobileStagedFiles.length = 0;
    renderMobileStagedFiles();
};

window.handleDedicatedDocSlotUpload = (event, slotId, slotLabel) => {
    const file = event.target.files?.[0];
    if (file) stageMobileCustomFile(file, slotLabel);
    event.target.value = '';
};

window.triggerMobileCustomFileInput = () => {
    document.getElementById('mobileCustomFileInput')?.click();
};

window.handleMobileCustomFileStaging = (event) => {
    Array.from(event.target.files).forEach(f => stageMobileCustomFile(f, 'Bulk'));
    event.target.value = '';
};

window.handleMobileCustomSubmit = () => {
    const task = document.getElementById('mobileCustomTaskInput')?.value?.trim();
    const name = document.getElementById('mobileCustomApplicantName')?.value?.trim();
    const phone = document.getElementById('mobileCustomApplicantPhone')?.value?.trim();
    
    if (!task || !name || !phone) {
        alert('Please fill all required fields: task description, name, and phone.');
        return;
    }
    
    alert(`Custom task submitted!\nTask: ${task}\nName: ${name}\nPhone: ${phone}\nDocuments: ${window.mobileStagedFiles.length} file(s)\n\n(Connect to backend in Phase 2)`);
    
    // Reset form
    document.getElementById('mobileCustomTaskInput').value = '';
    document.getElementById('mobileCustomApplicantName').value = '';
    document.getElementById('mobileCustomApplicantPhone').value = '';
    window.mobileStagedFiles.length = 0;
    renderMobileStagedFiles();
    
    closeTaskModal();
};

// ============================================================
// Homepage Quick Track Handler
// ============================================================
window.handleHomepageQuickTrack = (event) => {
    if (event) event.preventDefault();
    const input = document.getElementById('homepageQuickTrackInput');
    const err = document.getElementById('homepageQuickTrackError');
    const button = document.getElementById('homepageQuickTrackButton');
    const code = (input?.value || '').trim().toUpperCase();
    if (input) input.value = code;
    const valid = /^(DCO-\d{4}-[A-Z0-9]{4,}|TDP-[A-Z0-9]{4}-[A-Z0-9]{4}|[A-Z]{2,}-[A-Z0-9-]{4,})$/.test(code);

    const showError = (message) => {
        if (err) {
            err.textContent = message;
            err.classList.remove('hidden');
        }
        input?.setAttribute('aria-invalid', 'true');
        input?.focus();
    };

    if (!code) {
        showError('Enter your tracking code to continue. You can find it on your receipt.');
        return false;
    }
    if (!valid) {
        showError('That code does not look right. Use the format TDP-XXXX-XXXX.');
        return false;
    }

    if (err) { err.textContent = ''; err.classList.add('hidden'); }
    input?.removeAttribute('aria-invalid');
    if (button) {
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        const label = button.querySelector('span');
        if (label) label.textContent = 'Opening…';
    }
    window.location.href = `/track?code=${encodeURIComponent(code)}`;
    return false;
};

// ============================================================
// Mobile Search & Category Filter (Homepage)
// ============================================================
window.filterCitizenServices = (category, clickedPill) => {
    const allPills = document.querySelectorAll('.mobile-cat-pill');
    const allCards = document.querySelectorAll('#mobileCategoryCardsList a');
    
    allPills.forEach(p => {
        p.classList.remove('active', 'bg-saas-orange', 'text-white');
        p.classList.add('bg-saas-surface', 'text-saas-navy');
    });
    
    if (clickedPill) {
        clickedPill.classList.add('active', 'bg-saas-orange', 'text-white');
        clickedPill.classList.remove('bg-saas-surface', 'text-saas-navy');
    }
    
    allCards.forEach(card => {
        const cat = card.dataset.category || '';
        if (category === 'all' || cat === category) {
            card.style.display = 'block';
        } else {
            card.style.display = 'none';
        }
    });
};

window.filterAndScrollToCategory = (category) => {
    window.filterCitizenServices(category, document.querySelector(`.mobile-cat-pill[data-category="${category}"]`));
    const target = document.getElementById('servicesCatalog');
    if (target) target.scrollIntoView({ behavior: 'smooth' });
};

window.handleCitizenServicesSearch = (query) => {
    const q = query.trim().toLowerCase();
    const clearBtn = document.getElementById('mobileSearchClearBtn');
    const resultsContainer = document.getElementById('mobileSearchResultsContainer');
    const resultsList = document.getElementById('mobileSearchResultsList');
    const countBadge = document.getElementById('mobileSearchCountBadge');
    const catalogSearchLink = document.getElementById('mobileSearchCatalogLink');
    
    if (!q) {
        resultsContainer?.classList.add('hidden');
        clearBtn?.classList.add('hidden');
        if (resultsList) resultsList.innerHTML = '';
        document.querySelectorAll('#mobileCategoryCardsList a').forEach(card => card.style.display = 'block');
        return;
    }
    
    clearBtn?.classList.remove('hidden');
    resultsContainer?.classList.remove('hidden');
    
    const categoryCards = document.querySelectorAll('#mobileCategoryCardsList a');
    let matches = 0;
    
    if (resultsList) resultsList.innerHTML = '';
    
    categoryCards.forEach(card => {
        const name = card.querySelector('h3')?.textContent?.toLowerCase() || '';
        const desc = card.querySelector('p')?.textContent?.toLowerCase() || '';
        
        if (name.includes(q) || desc.includes(q)) {
            matches++;
            card.style.display = 'block';
            
            if (resultsList) {
                const clone = card.cloneNode(true);
                clone.classList.add('mb-2');
                resultsList.appendChild(clone);
            }
        } else {
            card.style.display = 'none';
        }
    });
    
    if (countBadge) countBadge.textContent = `Matching categories (${matches})`;
    if (catalogSearchLink) {
        const catalogUrl = new URL(catalogSearchLink.href, window.location.origin);
        catalogUrl.searchParams.set('q', query.trim());
        catalogSearchLink.href = `${catalogUrl.pathname}${catalogUrl.search}`;
    }
};

window.clearCitizenServicesSearch = () => {
    const searchInput = document.getElementById('citizenServicesSearchInputMobile');
    const clearBtn = document.getElementById('mobileSearchClearBtn');
    const resultsContainer = document.getElementById('mobileSearchResultsContainer');
    
    if (searchInput) searchInput.value = '';
    clearBtn?.classList.add('hidden');
    resultsContainer?.classList.add('hidden');
    
    document.querySelectorAll('#mobileCategoryCardsList a').forEach(card => card.style.display = 'block');
    
    document.querySelectorAll('.mobile-cat-pill').forEach(p => {
        p.classList.remove('active', 'bg-saas-orange', 'text-white');
        p.classList.add('bg-saas-surface', 'text-saas-navy');
    });
    
    const allPill = document.querySelector('.mobile-cat-pill[data-category="all"]');
    allPill?.classList.add('active', 'bg-saas-orange', 'text-white');
    allPill?.classList.remove('bg-saas-surface', 'text-saas-navy');
};

// ============================================================
// Receipt Preview (existing functionality)
// ============================================================
const formatBytes = (bytes) => {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
};

const updateReceiptPreview = (input) => {
    const wrapper = input.closest('div');
    const preview = wrapper?.querySelector('[data-receipt-preview]');
    const file = input.files?.[0];
    
    if (!preview || !file) return;
    
    const submit = document.querySelector(preview.dataset.submitSelector);
    const thumb = preview.querySelector('[data-receipt-thumb]');
    const name = preview.querySelector('[data-receipt-name]');
    const meta = preview.querySelector('[data-receipt-meta]');
    const warning = preview.querySelector('[data-receipt-warning]');
    
    const isOversized = file.size > 1024 * 1024;
    const isImage = file.type.startsWith('image/');
    const isPdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');
    
    preview.classList.remove('hidden');
    name.textContent = file.name;
    meta.textContent = `${formatBytes(file.size)} - ${file.type || 'Unknown file type'}`;
    warning.classList.toggle('hidden', !isOversized);
    
    if (submit) submit.disabled = isOversized;
    
    if (isImage) {
        const url = URL.createObjectURL(file);
        thumb.innerHTML = `<img src="${url}" alt="Selected receipt preview" class="h-full w-full object-contain">`;
    } else if (isPdf) {
        thumb.innerHTML = '<div class="text-center"><div class="mx-auto mb-2 flex h-12 w-10 items-center justify-center border border-ink text-xs font-bold text-ink">PDF</div><p class="text-xs font-semibold text-ink-muted">Document</p></div>';
    } else {
        thumb.innerHTML = '<span class="text-sm font-semibold text-ink-muted">File</span>';
    }
};

// ============================================================
// DOM Ready Initialization
// ============================================================
document.addEventListener('DOMContentLoaded', () => {
    // Initialize Lucide icons (Premium SaaS icon system)
    if (window.lucide && typeof window.lucide.createIcons === 'function') {
        window.lucide.createIcons();
    }

    // Homepage quick track form
    const quickTrackForm = document.getElementById('homepageQuickTrackForm');
    if (quickTrackForm) {
        quickTrackForm.addEventListener('submit', window.handleHomepageQuickTrack);
    }

    // Receipt preview listeners
    document.querySelectorAll('[data-receipt-input]').forEach(input => {
        input.addEventListener('change', () => updateReceiptPreview(input));
    });
    
    document.querySelectorAll('[data-receipt-remove]').forEach(button => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.inputId);
            const preview = button.closest('[data-receipt-preview]');
            const submit = preview ? document.querySelector(preview.dataset.submitSelector) : null;
            
            if (input) input.value = '';
            if (preview) preview.classList.add('hidden');
            if (submit) submit.disabled = false;
        });
    });
    
    // Mobile navigation drawer is initialised in the layout inline script
    // (resources/views/layouts/app.blade.php) with focus/aria/scroll-lock
    // handling. Do not redefine window.toggleMobileNav here.

    // Legacy mobile menu (for backward compat)
    const mobileOverlay = document.querySelector('[data-mobile-overlay]');
    const mobileMenu = document.querySelector('[data-mobile-menu]');
    
    const openMobile = () => {
        mobileOverlay?.classList.remove('hidden', 'opacity-0');
        mobileMenu?.classList.remove('hidden', 'translate-y-[-100%]');
    };
    
    const closeMobile = () => {
        mobileOverlay?.classList.add('opacity-0');
        mobileMenu?.classList.add('translate-y-[-100%]');
        setTimeout(() => {
            mobileOverlay?.classList.add('hidden');
            mobileMenu?.classList.add('hidden');
        }, 300);
    };
    
    document.querySelectorAll('[data-mobile-open]').forEach(btn => btn.addEventListener('click', openMobile));
    document.querySelectorAll('[data-mobile-close]').forEach(btn => btn.addEventListener('click', closeMobile));
    mobileOverlay?.addEventListener('click', closeMobile);
    
    // Admin sidebar
    const adminSidebar = document.querySelector('[data-admin-sidebar]');
    const adminOverlay = document.querySelector('[data-admin-overlay]');
    
    const openAdmin = () => {
        adminOverlay?.classList.remove('hidden', 'opacity-0');
        adminSidebar?.classList.remove('hidden', '-translate-x-full');
    };
    
    const closeAdmin = () => {
        if (window.innerWidth < 1024) {
            adminSidebar?.classList.add('-translate-x-full');
            adminOverlay?.classList.add('opacity-0', 'hidden');
        }
    };
    
    document.querySelectorAll('[data-admin-open]').forEach(btn => btn.addEventListener('click', openAdmin));
    document.querySelectorAll('[data-admin-close]').forEach(btn => btn.addEventListener('click', closeAdmin));
    adminOverlay?.addEventListener('click', closeAdmin);
    
    // Close menus on link click
    document.querySelectorAll('[data-menu-close]').forEach(item => {
        item.addEventListener('click', () => {
            closeMobile();
            closeAdmin();
            window.toggleMobileNav(false);
        });
    });
    
    // Track Order Modal
    window.openTrackModal = () => {
        const modal = document.getElementById('trackModal');
        modal?.classList.remove('hidden');
        modal?.classList.add('flex');
        setTimeout(() => document.getElementById('trackCodeInput')?.focus(), 100);
    };
    
    window.closeTrackModal = () => {
        const modal = document.getElementById('trackModal');
        modal?.classList.add('hidden');
        modal?.classList.remove('flex');
        const input = document.getElementById('trackCodeInput');
        if (input) input.value = '';
    };
    
    window.handleTrackSubmit = () => {
        const code = document.getElementById('trackCodeInput')?.value?.trim();
        if (code) {
            window.closeTrackModal();
            window.location.href = `/bookings/track?code=${encodeURIComponent(code)}`;
        }
    };
    
    // Custom Task Modal
    window.openTaskModal = (title, type) => {
        const modal = document.getElementById('taskModal');
        const content = document.getElementById('taskModalContent');
        if (!modal || !content) return;
        
        if (type === 'custom') {
            content.innerHTML = `
                <div class="mb-5 text-center">
                    <h3 class="font-display text-2xl font-bold text-saas-navy">${title}</h3>
                    <p class="mt-2 text-sm text-saas-slate">Tell us what you need and an operator will guide you.</p>
                </div>
                <div class="space-y-4 rounded-2xl border border-saas-border bg-saas-bg p-4">
                    <label for="customTaskInput" class="block text-sm font-medium text-saas-navy">What do you need help with?</label>
                    <textarea id="customTaskInput" rows="4"
                        placeholder="For example, help with an SSC form or PAN card correction"
                        class="min-h-[120px] w-full resize-y rounded-xl border border-saas-border bg-white px-3 py-3 text-base text-saas-navy placeholder:text-saas-slate-light focus:border-saas-orange focus:outline-none focus:ring-2 focus:ring-saas-orange/20"></textarea>
                    <div class="grid grid-cols-1 gap-3 pt-1 font-sans sm:grid-cols-2">
                        <div>
                            <label for="customApplicantName" class="mb-1 block text-sm font-medium text-saas-navy">Full name</label>
                            <input type="text" id="customApplicantName" placeholder="Enter your full name" autocomplete="name"
                                class="w-full rounded-xl border border-saas-border bg-white px-3 py-2.5 text-sm text-saas-navy focus:border-saas-orange focus:outline-none focus:ring-2 focus:ring-saas-orange/20">
                        </div>
                        <div>
                            <label for="customApplicantPhone" class="mb-1 block text-sm font-medium text-saas-navy">WhatsApp number</label>
                            <input type="tel" id="customApplicantPhone" placeholder="10-digit mobile" maxlength="10" autocomplete="tel"
                                class="w-full rounded-xl border border-saas-border bg-white px-3 py-2.5 text-sm text-saas-navy focus:border-saas-orange focus:outline-none focus:ring-2 focus:ring-saas-orange/20">
                        </div>
                    </div>
                    <button onclick="handleCustomTaskSubmit()" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-saas-orange px-4 py-3 text-base font-semibold text-white transition-colors hover:bg-saas-orange-dark focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-saas-orange">
                        Continue with request
                        <i data-lucide="arrow-right" class="h-4 w-4" aria-hidden="true"></i>
                    </button>
                </div>
            `;
        }
        
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    };
    
    window.closeTaskModal = () => {
        const modal = document.getElementById('taskModal');
        modal?.classList.add('hidden');
        modal?.classList.remove('flex');
    };
    
    window.focusHeroCustomInput = () => {
        const heroInput = document.getElementById('heroCustomTaskInput');
        if (heroInput) {
            heroInput.focus();
            heroInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
        } else {
            window.openTaskModal('Custom Service Request', 'custom');
        }
    };
    
    window.handleCustomTaskSubmit = () => {
        const task = document.getElementById('customTaskInput')?.value?.trim();
        const name = document.getElementById('customApplicantName')?.value?.trim();
        const phone = document.getElementById('customApplicantPhone')?.value?.trim();
        
        if (task && name && phone) {
            alert('Custom task submitted! (Connect to backend in Phase 2)');
            window.closeTaskModal();
        } else {
            alert('Please fill all fields');
        }
    };
    
    // Confirm Delete Modal
    const confirmModal = document.querySelector('[data-confirm-modal]');
    const confirmTitle = document.querySelector('[data-confirm-title]');
    const confirmMessage = document.querySelector('[data-confirm-message]');
    const confirmSubmit = document.querySelector('[data-confirm-submit]');
    const confirmCancel = document.querySelector('[data-confirm-cancel]');
    let pendingDeleteForm = null;
    
    const ensureDeleteFormFields = (form) => {
        if (!form.querySelector('input[name="_token"]')) {
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            if (token) {
                const tokenInput = document.createElement('input');
                tokenInput.type = 'hidden';
                tokenInput.name = '_token';
                tokenInput.value = token;
                form.appendChild(tokenInput);
            }
        }
        let methodInput = form.querySelector('input[name="_method"]');
        if (!methodInput) {
            methodInput = document.createElement('input');
            methodInput.type = 'hidden';
            methodInput.name = '_method';
            form.appendChild(methodInput);
        }
        methodInput.value = 'DELETE';
    };
    
    document.querySelectorAll('[data-confirm-delete]').forEach(form => {
        form.addEventListener('submit', (event) => {
            if (form.dataset.confirmed === 'true') {
                ensureDeleteFormFields(form);
                delete form.dataset.confirmed;
                return;
            }
            event.preventDefault();
            pendingDeleteForm = form;
            if (confirmTitle) confirmTitle.textContent = form.dataset.confirmTitle || 'Delete item?';
            if (confirmMessage) confirmMessage.textContent = form.dataset.confirmMessage || 'This action cannot be undone.';
            confirmModal?.classList.remove('hidden');
            confirmModal?.classList.add('flex');
        });
    });
    
    const closeConfirm = () => {
        confirmModal?.classList.add('hidden');
        confirmModal?.classList.remove('flex');
        pendingDeleteForm = null;
    };
    
    confirmCancel?.addEventListener('click', closeConfirm);
    confirmModal?.addEventListener('click', (event) => { if (event.target === confirmModal) closeConfirm(); });
    confirmSubmit?.addEventListener('click', () => {
        if (pendingDeleteForm) {
            const form = pendingDeleteForm;
            pendingDeleteForm = null;
            ensureDeleteFormFields(form);
            form.dataset.confirmed = 'true';
            form.requestSubmit();
        }
    });
    
    // Hero Slideshow (Homepage)
    const root = document.querySelector('[data-slideshow]');
    if (root) {
        const slides = [...root.querySelectorAll('[data-slide]')];
        const indicators = [...root.querySelectorAll('[data-indicator]')];
        let index = 0;
        
        const show = (next) => {
            index = (next + slides.length) % slides.length;
            slides.forEach((slide, i) => {
                slide.classList.toggle('opacity-100', i === index);
                slide.classList.toggle('opacity-0', i !== index);
            });
            indicators.forEach((indicator, i) => {
                indicator.classList.toggle('bg-white', i === index);
                indicator.classList.toggle('bg-white/40', i !== index);
            });
        };
        
        root.querySelector('[data-prev]')?.addEventListener('click', () => show(index - 1));
        root.querySelector('[data-next]')?.addEventListener('click', () => show(index + 1));
        indicators.forEach((indicator) => indicator.addEventListener('click', () => show(Number(indicator.dataset.indicator))));
        setInterval(() => show(index + 1), 6000);
    }
});

// ============================================================
// Wobbly Button Animation (CSS-in-JS fallback)
// ============================================================
const style = document.createElement('style');
style.textContent = `
    @keyframes wobble {
        0%, 100% { transform: rotate(0deg); }
        25% { transform: rotate(3deg); }
        75% { transform: rotate(-3deg); }
    }
    .wobbly-btn:active {
        animation: wobble 0.3s ease-in-out;
    }
    .wobbly-btn:focus-visible {
        outline: 2px solid #264D3B;
        outline-offset: 2px;
    }
`;
document.head.appendChild(style);