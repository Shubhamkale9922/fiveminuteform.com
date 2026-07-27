// ============================================================
// fiveminuteform.in — Main JavaScript
// ============================================================

document.addEventListener('DOMContentLoaded', () => {
    initNavbar();
    initHeroSearch();
    initFormFilters();
    initOTPInputs();
    initModals();
    initToasts();
    initAnimations();
    initSlotSelection();
    initPrioritySelection();
    initUploadAreas();
    initCounters();
});

// ─── Navbar ──────────────────────────────────────────────────
function initNavbar() {
    const navbar = document.querySelector('.navbar');
    const hamburger = document.querySelector('.hamburger');
    const navMenu = document.querySelector('.navbar-nav');

    if (navbar) {
        window.addEventListener('scroll', () => {
            navbar.style.background = window.scrollY > 50
                ? 'rgba(6,11,24,0.98)'
                : 'rgba(6,11,24,0.85)';
        });
    }

    if (hamburger && navMenu) {
        hamburger.addEventListener('click', () => {
            navMenu.classList.toggle('mobile-open');
            navMenu.style.display = navMenu.classList.contains('mobile-open') ? 'flex' : '';
            if (navMenu.classList.contains('mobile-open')) {
                navMenu.style.flexDirection = 'column';
                navMenu.style.position = 'absolute';
                navMenu.style.top = '70px';
                navMenu.style.left = '0'; navMenu.style.right = '0';
                navMenu.style.background = 'rgba(6,11,24,0.98)';
                navMenu.style.padding = '1rem';
                navMenu.style.borderBottom = '1px solid rgba(255,255,255,0.08)';
            }
        });
    }
}

// ─── Hero Search ──────────────────────────────────────────────
function initHeroSearch() {
    const heroSearchForm = document.querySelector('#hero-search-form');
    if (heroSearchForm) {
        heroSearchForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const q = document.querySelector('#hero-search-input')?.value.trim();
            if (q) window.location.href = `forms.php?search=${encodeURIComponent(q)}`;
            else window.location.href = 'forms.php';
        });
    }
}

// ─── Form Filters (AJAX) ──────────────────────────────────────
function initFormFilters() {
    const filterBtns = document.querySelectorAll('.filter-btn[data-category]');
    const searchInput = document.querySelector('#forms-search');
    const formsGrid = document.querySelector('#forms-grid');

    if (!formsGrid) return;

    let currentCategory = 'all';
    let searchTimeout;

    filterBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            filterBtns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            currentCategory = btn.dataset.category;
            loadForms(currentCategory, searchInput?.value || '');
        });
    });

    if (searchInput) {
        searchInput.addEventListener('input', () => {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                loadForms(currentCategory, searchInput.value);
            }, 400);
        });
    }
}

function loadForms(category, search, page = 1) {
    const grid = document.querySelector('#forms-grid');
    if (!grid) return;

    grid.innerHTML = `<div style="grid-column:1/-1;text-align:center;padding:3rem"><div class="loading-spinner"></div></div>`;

    fetch(`api/search-forms.php?category=${category}&search=${encodeURIComponent(search)}&page=${page}`)
        .then(r => r.json())
        .then(data => {
            if (!data.forms || data.forms.length === 0) {
                grid.innerHTML = `<div style="grid-column:1/-1;text-align:center;padding:4rem;color:var(--color-text-2)">
                    <i class="fas fa-search" style="font-size:3rem;margin-bottom:1rem;display:block;color:var(--color-primary)"></i>
                    <h3>No forms found</h3>
                    <p>Try a different search or category</p>
                </div>`;
                return;
            }
            grid.innerHTML = data.forms.map(renderFormCard).join('');
            renderPagination(data.total, data.page, data.per_page, category, search);
        })
        .catch(() => {
            grid.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:3rem;color:var(--color-error)">Failed to load forms. Please refresh.</div>';
        });
}

function renderFormCard(form) {
    const daysLeft = form.days_left;
    const urgency = daysLeft !== null && daysLeft <= 7 ? `<span style="color:var(--color-error);font-size:0.72rem;font-weight:700">⚡ ${daysLeft} days left</span>` : '';
    const fee = parseFloat(form.official_fee) === 0 ? '<span style="color:var(--color-success);font-weight:700">FREE</span>' : `₹${parseFloat(form.official_fee).toFixed(0)}`;
    return `
    <div class="form-card" onclick="window.location.href='form-detail.php?id=${form.id}'" style="cursor:pointer">
        <div class="form-card-header">
            <div class="form-card-icon" style="background:${form.cat_color}22;color:${form.cat_color}">
                <i class="fas ${form.cat_icon}"></i>
            </div>
            <div style="flex:1">
                <span class="badge badge-${form.category}">${form.cat_label}</span>
            </div>
            ${form.is_featured == 1 ? '<span style="font-size:0.7rem;color:#FCD34D">⭐ Featured</span>' : ''}
        </div>
        <div class="form-card-body">
            <div class="form-card-title">${form.title}</div>
            <div class="form-card-desc">${form.short_description || ''}</div>
            <div class="form-card-meta">
                <div class="form-card-meta-item"><i class="fas fa-calendar-alt"></i> Last: ${form.last_date_fmt}</div>
                ${urgency}
            </div>
        </div>
        <div class="form-card-footer">
            <div>
                <div style="font-size:0.72rem;color:var(--color-text-3)">Govt Fee</div>
                <div style="font-weight:700;font-size:0.95rem">${fee}</div>
            </div>
            <div style="display:flex;gap:0.5rem">
                <a href="${form.whatsapp_link}" target="_blank" class="btn btn-whatsapp btn-sm" onclick="event.stopPropagation()">
                    <i class="fab fa-whatsapp"></i>
                </a>
                <a href="form-detail.php?id=${form.id}" class="btn btn-primary btn-sm" onclick="event.stopPropagation()">
                    Apply
                </a>
            </div>
        </div>
    </div>`;
}

function renderPagination(total, page, perPage, category, search) {
    const container = document.querySelector('#pagination');
    if (!container) return;
    const pages = Math.ceil(total / perPage);
    if (pages <= 1) { container.innerHTML = ''; return; }

    let html = '';
    if (page > 1) html += `<button class="page-btn" onclick="loadForms('${category}','${search}',${page-1})"><i class="fas fa-chevron-left"></i></button>`;
    for (let i = 1; i <= pages; i++) {
        html += `<button class="page-btn ${i === page ? 'active' : ''}" onclick="loadForms('${category}','${search}',${i})">${i}</button>`;
    }
    if (page < pages) html += `<button class="page-btn" onclick="loadForms('${category}','${search}',${page+1})"><i class="fas fa-chevron-right"></i></button>`;
    container.innerHTML = html;
}

// ─── OTP Input ────────────────────────────────────────────────
function initOTPInputs() {
    const otpDigits = document.querySelectorAll('.otp-digit');
    if (!otpDigits.length) return;

    otpDigits.forEach((input, i) => {
        input.addEventListener('input', () => {
            if (input.value.length === 1 && i < otpDigits.length - 1) {
                otpDigits[i + 1].focus();
            }
            updateOTPHidden();
        });
        input.addEventListener('keydown', (e) => {
            if (e.key === 'Backspace' && !input.value && i > 0) {
                otpDigits[i - 1].focus();
            }
        });
        input.addEventListener('paste', (e) => {
            e.preventDefault();
            const pasteData = e.clipboardData.getData('text').replace(/\D/g, '').slice(0, 6);
            pasteData.split('').forEach((char, idx) => {
                if (otpDigits[idx]) otpDigits[idx].value = char;
            });
            updateOTPHidden();
            if (pasteData.length >= 6) submitOTP();
        });
    });
}

function updateOTPHidden() {
    const otpDigits = document.querySelectorAll('.otp-digit');
    const hidden = document.querySelector('#otp-value');
    if (hidden) hidden.value = Array.from(otpDigits).map(d => d.value).join('');
    if (Array.from(otpDigits).every(d => d.value)) submitOTP();
}

function submitOTP() {
    const form = document.querySelector('#otp-form');
    if (form) form.submit();
}

// ─── Modals ───────────────────────────────────────────────────
function initModals() {
    document.querySelectorAll('[data-modal]').forEach(trigger => {
        trigger.addEventListener('click', () => {
            const modalId = trigger.dataset.modal;
            openModal(modalId);
        });
    });

    document.querySelectorAll('.modal-overlay').forEach(overlay => {
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) closeModal(overlay.id);
        });
    });

    document.querySelectorAll('.modal-close').forEach(btn => {
        btn.addEventListener('click', () => {
            const overlay = btn.closest('.modal-overlay');
            if (overlay) closeModal(overlay.id);
        });
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal-overlay.open').forEach(m => closeModal(m.id));
        }
    });
}

function openModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.add('open');
}

function closeModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.remove('open');
}

// ─── Toast Notifications ──────────────────────────────────────
function initToasts() {
    if (!document.getElementById('toast-container')) {
        const tc = document.createElement('div');
        tc.id = 'toast-container';
        document.body.appendChild(tc);
    }
}

function showToast(message, type = 'info', duration = 4000) {
    const container = document.getElementById('toast-container');
    const icons = { success: 'fa-check-circle', error: 'fa-times-circle', info: 'fa-info-circle', warning: 'fa-exclamation-triangle' };
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `<i class="fas ${icons[type] || icons.info}"></i> ${message}`;
    container.appendChild(toast);

    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(20px)';
        toast.style.transition = 'all 0.3s ease';
        setTimeout(() => toast.remove(), 300);
    }, duration);
}

// ─── Slot Selection ───────────────────────────────────────────
function initSlotSelection() {
    const slotCards = document.querySelectorAll('.slot-card:not(.slot-full)');
    const slotInput = document.querySelector('#selected-slot-id');

    slotCards.forEach(card => {
        card.addEventListener('click', () => {
            slotCards.forEach(c => c.classList.remove('selected'));
            card.classList.add('selected');
            if (slotInput) slotInput.value = card.dataset.slotId;
        });
    });
}

// ─── Priority Selection ───────────────────────────────────────
function initPrioritySelection() {
    const options = document.querySelectorAll('.priority-option');
    const priorityInput = document.querySelector('#priority-days');

    options.forEach(opt => {
        opt.addEventListener('click', () => {
            options.forEach(o => o.classList.remove('selected'));
            opt.classList.add('selected');
            if (priorityInput) priorityInput.value = opt.dataset.days;
            updateOrderTotal();
        });
    });
}

function updateOrderTotal() {
    const officialFee = parseFloat(document.querySelector('#official-fee')?.value || 0);
    const systemFee = parseFloat(document.querySelector('#system-fee')?.value || 150);
    const priorityDays = parseInt(document.querySelector('#priority-days')?.value || 5);
    const urgencyFee = priorityDays <= 1 ? 200 : priorityDays <= 2 ? 100 : 0;
    const total = officialFee + systemFee + urgencyFee;

    const totalEl = document.querySelector('#total-amount-display');
    if (totalEl) totalEl.textContent = '₹' + total.toFixed(2);

    const urgencyEl = document.querySelector('#urgency-fee-display');
    if (urgencyEl) urgencyEl.textContent = '₹' + urgencyFee.toFixed(2);

    const hiddenTotal = document.querySelector('#total-amount-hidden');
    if (hiddenTotal) hiddenTotal.value = total;
}

// ─── Upload Areas ─────────────────────────────────────────────
function initUploadAreas() {
    document.querySelectorAll('.upload-area').forEach(area => {
        const input = area.querySelector('input[type=file]');
        if (!input) return;

        area.addEventListener('click', () => input.click());

        area.addEventListener('dragover', (e) => {
            e.preventDefault();
            area.classList.add('drag-over');
        });
        area.addEventListener('dragleave', () => area.classList.remove('drag-over'));
        area.addEventListener('drop', (e) => {
            e.preventDefault();
            area.classList.remove('drag-over');
            if (e.dataTransfer.files.length) {
                input.files = e.dataTransfer.files;
                updateUploadAreaUI(area, e.dataTransfer.files[0]);
            }
        });

        input.addEventListener('change', () => {
            if (input.files[0]) updateUploadAreaUI(area, input.files[0]);
        });
    });
}

function updateUploadAreaUI(area, file) {
    const icon = area.querySelector('i');
    const label = area.querySelector('p');
    if (icon) { icon.className = 'fas fa-check-circle'; icon.style.color = 'var(--color-success)'; }
    if (label) label.textContent = `✓ ${file.name} (${(file.size/1024).toFixed(1)} KB)`;
    area.style.borderColor = 'var(--color-success)';
}

// ─── Animated Counters ────────────────────────────────────────
function initCounters() {
    const counters = document.querySelectorAll('[data-count]');
    if (!counters.length) return;

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                animateCounter(entry.target);
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.5 });

    counters.forEach(c => observer.observe(c));
}

function animateCounter(el) {
    const target = parseInt(el.dataset.count);
    const duration = 2000;
    const start = performance.now();

    const update = (now) => {
        const progress = Math.min((now - start) / duration, 1);
        const ease = 1 - Math.pow(1 - progress, 3);
        el.textContent = Math.round(ease * target).toLocaleString('en-IN') + (el.dataset.suffix || '');
        if (progress < 1) requestAnimationFrame(update);
    };
    requestAnimationFrame(update);
}

// ─── Scroll Animations ────────────────────────────────────────
function initAnimations() {
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, { threshold: 0.1 });

    document.querySelectorAll('.form-card, .step-card, .card').forEach(el => {
        el.style.opacity = '0';
        el.style.transform = 'translateY(20px)';
        el.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
        observer.observe(el);
    });
}

// ─── Razorpay Payment ─────────────────────────────────────────
function initRazorpay(options) {
    if (typeof Razorpay === 'undefined') {
        showToast('Payment gateway not loaded. Please refresh.', 'error');
        return;
    }
    const rzp = new Razorpay({
        key: options.key,
        amount: options.amount,
        currency: 'INR',
        name: '5MinuteForm',
        description: options.description || 'Form Filling Service',
        order_id: options.razorpay_order_id,
        prefill: { name: options.user_name, contact: options.user_phone },
        theme: { color: '#6C63FF' },
        handler: function(response) {
            document.querySelector('#payment-id').value = response.razorpay_payment_id;
            document.querySelector('#payment-order-id').value = response.razorpay_order_id;
            document.querySelector('#payment-signature').value = response.razorpay_signature;
            document.querySelector('#payment-form').submit();
        },
        modal: {
            ondismiss: () => showToast('Payment cancelled. Please try again.', 'warning')
        }
    });
    rzp.open();
}

// ─── AJAX Form Submission ─────────────────────────────────────
function ajaxPost(url, data, callback) {
    const fd = new FormData();
    Object.entries(data).forEach(([k,v]) => fd.append(k, v));
    fetch(url, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(callback)
        .catch(e => showToast('Network error. Please try again.', 'error'));
}

// ─── WhatsApp Share ───────────────────────────────────────────
function openWhatsApp(formTitle, formId) {
    const msg = `Hello! I want to fill the form: *${formTitle}*\nLink: ${window.location.origin}/form-detail.php?id=${formId}\n\nPlease guide me through the process.`;
    const waNumber = document.querySelector('meta[name="wa-number"]')?.content || '919876543210';
    window.open(`https://wa.me/${waNumber}?text=${encodeURIComponent(msg)}`, '_blank');
}

// ─── Admin Helpers ────────────────────────────────────────────
function confirmDelete(url, name) {
    if (confirm(`Are you sure you want to delete "${name}"? This cannot be undone.`)) {
        window.location.href = url;
    }
}

function toggleStatus(url) {
    fetch(url).then(r => r.json()).then(data => {
        if (data.success) { showToast(data.message, 'success'); setTimeout(() => location.reload(), 800); }
        else showToast(data.message || 'Error', 'error');
    });
}
