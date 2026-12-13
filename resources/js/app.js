/**
 * INFORA - Main Application Client Scripts
 */

import './infora-progress';
import './searchable-select';
import './infora-modals';
import './permission-matrix';
import './infora-wilayah';
import './infora-validation';
import './time-picker';

document.addEventListener('DOMContentLoaded', () => {
    // Password visibility toggle
    const togglePasswordBtn = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');

    if (togglePasswordBtn && passwordInput) {
        const eyeIcon = togglePasswordBtn.querySelector('.icon-eye');
        const eyeOffIcon = togglePasswordBtn.querySelector('.icon-eye-off');

        togglePasswordBtn.addEventListener('click', () => {
            const isPassword = passwordInput.getAttribute('type') === 'password';
            passwordInput.setAttribute('type', isPassword ? 'text' : 'password');

            if (eyeIcon && eyeOffIcon) {
                eyeIcon.classList.toggle('hidden', isPassword);
                eyeOffIcon.classList.toggle('hidden', !isPassword);
            }

            const newTitle = isPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi';
            togglePasswordBtn.setAttribute('title', newTitle);
            togglePasswordBtn.setAttribute('aria-label', newTitle);

            passwordInput.focus();
        });
    }

    // Login form submission loading indicator dan anti-spam click
    const loginForm = document.querySelector('form[action*="login"]');
    const btnLogin = document.getElementById('btnLogin');

    if (loginForm && btnLogin) {
        loginForm.addEventListener('submit', (e) => {
            // Respect HTML5 form validation (required, etc.)
            if (loginForm.checkValidity && !loginForm.checkValidity()) {
                return;
            }

            // Prevent spam clicks if already submitted
            if (btnLogin.classList.contains('btn-loading')) {
                e.preventDefault();
                return;
            }

            const spinner = btnLogin.querySelector('.spinner-icon');
            const btnText = btnLogin.querySelector('.btn-text');

            if (spinner) {
                spinner.classList.remove('hidden');
            }
            if (btnText) {
                btnText.textContent = 'Memproses...';
            }

            btnLogin.classList.add('btn-loading');

            // Asynchronously set disabled attribute so browser native form submission is not cancelled
            setTimeout(() => {
                btnLogin.disabled = true;
            }, 0);
        });

        // Reset button state if user navigates back via bfcache
        window.addEventListener('pageshow', () => {
            btnLogin.classList.remove('btn-loading');
            btnLogin.disabled = false;
            const spinner = btnLogin.querySelector('.spinner-icon');
            const btnText = btnLogin.querySelector('.btn-text');
            if (spinner) {
                spinner.classList.add('hidden');
            }
            if (btnText) {
                btnText.textContent = 'Masuk ke Dashboard';
            }
        });
    }

    // Sidebar menu real-time search dan accordion interaction
    const menuSearchInput = document.getElementById('sidebarMenuSearch');
    const menuSearchClear = document.getElementById('sidebarSearchClear');
    const sidebarNavMenu = document.getElementById('sidebarNavMenu');
    const menuSearchEmpty = document.getElementById('menuSearchEmpty');
    const sidebarToggleBtn = document.getElementById('sidebarToggle');
    const layoutSidebar = document.getElementById('layoutSidebar');

    if (sidebarNavMenu) {
        const scrollSidebarToCenter = (targetEl) => {
            if (!targetEl) {
                return;
            }
            const containerRect = sidebarNavMenu.getBoundingClientRect();
            const targetRect = targetEl.getBoundingClientRect();
            const offsetFromCenter = (targetRect.top + targetRect.height / 2) - (containerRect.top + containerRect.height / 2);

            if (offsetFromCenter < 16 && targetRect.top >= containerRect.top) {
                return;
            }

            sidebarNavMenu.scrollTo({
                top: sidebarNavMenu.scrollTop + offsetFromCenter,
                behavior: 'smooth',
            });
        };

        // Nav group accordion toggling
        const navGroupTriggers = sidebarNavMenu.querySelectorAll('.nav-group-trigger');
        navGroupTriggers.forEach((trigger) => {
            trigger.addEventListener('click', (e) => {
                e.preventDefault();
                const group = trigger.closest('.nav-group-item');
                if (!group) {
                    return;
                }

                const scrollAfterExpand = () => {
                    const submenuList = group.querySelector('.nav-submenu-list');
                    if (!submenuList) {
                        scrollSidebarToCenter(group);
                        return;
                    }

                    let done = false;
                    const finish = () => {
                        if (done) {
                            return;
                        }
                        done = true;
                        submenuList.removeEventListener('transitionend', onTransitionEnd);
                        scrollSidebarToCenter(group);
                    };
                    const onTransitionEnd = (ev) => {
                        if (ev.propertyName === 'max-height') {
                            finish();
                        }
                    };

                    submenuList.addEventListener('transitionend', onTransitionEnd);
                    setTimeout(finish, 300);
                };

                // If sidebar is collapsed, expand it first so submenus are accessible
                if (layoutSidebar && layoutSidebar.classList.contains('is-collapsed')) {
                    layoutSidebar.classList.remove('is-collapsed');
                    if (sidebarToggleBtn) {
                        sidebarToggleBtn.classList.remove('active');
                    }
                    localStorage.setItem('infora_sidebar_collapsed', 'false');
                    group.classList.add('is-open');
                    trigger.setAttribute('aria-expanded', 'true');
                    scrollAfterExpand();

                    return;
                }

                const isOpen = group.classList.toggle('is-open');
                trigger.setAttribute('aria-expanded', isOpen ? 'true' : 'false');

                // Scroll opened menu group to the center of the sidebar after accordion transition
                if (isOpen) {
                    scrollAfterExpand();
                }
            });
        });

        // Simpan posisi scroll sidebar sebelum pindah halaman agar transisi scroll terasa natural
        sidebarNavMenu.querySelectorAll('.nav-link-item, .nav-submenu-item').forEach((link) => {
            link.addEventListener('click', () => {
                sessionStorage.setItem('infora_sidebar_scroll', String(sidebarNavMenu.scrollTop));
            });
        });

        // Pulihkan posisi scroll sebelumnya secara instan, lalu scroll halus ke tengah dari posisi tersebut
        const savedScrollTop = sessionStorage.getItem('infora_sidebar_scroll');
        if (savedScrollTop !== null) {
            sidebarNavMenu.scrollTop = Number(savedScrollTop) || 0;
            sessionStorage.removeItem('infora_sidebar_scroll');
        }

        const activeMenuItem = sidebarNavMenu.querySelector('.nav-link-item.active, .nav-submenu-item.active');
        if (activeMenuItem) {
            requestAnimationFrame(() => scrollSidebarToCenter(activeMenuItem));
        }

        // Search filtering logic
        if (menuSearchInput) {
            const categoryLabels = sidebarNavMenu.querySelectorAll('.menu-category-label');

            const filterMenu = () => {
                const query = menuSearchInput.value.trim().toLowerCase();
                let totalMatches = 0;

                if (menuSearchClear) {
                    menuSearchClear.classList.toggle('hidden', query.length === 0);
                }

                if (query === '') {
                    // Reset to default state
                    categoryLabels.forEach((label) => label.classList.remove('hidden'));

                    sidebarNavMenu.querySelectorAll('.nav-link-item').forEach((link) => {
                        link.classList.remove('hidden');
                    });

                    sidebarNavMenu.querySelectorAll('.nav-group-item').forEach((group) => {
                        group.classList.remove('hidden');
                        group.querySelectorAll('.nav-submenu-item').forEach((sub) => {
                            sub.classList.remove('hidden');
                        });
                        // Restore closed state unless active-parent
                        if (!group.classList.contains('active-parent')) {
                            group.classList.remove('is-open');
                            const trigger = group.querySelector('.nav-group-trigger');
                            if (trigger) {
                                trigger.setAttribute('aria-expanded', 'false');
                            }
                        } else {
                            group.classList.add('is-open');
                            const trigger = group.querySelector('.nav-group-trigger');
                            if (trigger) {
                                trigger.setAttribute('aria-expanded', 'true');
                            }
                        }
                    });

                    if (menuSearchEmpty) {
                        menuSearchEmpty.classList.add('hidden');
                    }

                    return;
                }

                // Process each category section
                categoryLabels.forEach((label) => {
                    const labelMatches = label.textContent.trim().toLowerCase().includes(query);
                    let categoryHasMatch = false;

                    let currentEl = label.nextElementSibling;
                    while (
                        currentEl &&
                        !currentEl.classList.contains('menu-category-label') &&
                        !currentEl.classList.contains('empty-state')
                    ) {
                        if (currentEl.classList.contains('nav-link-item')) {
                            const text = currentEl.textContent.trim().toLowerCase();
                            const matches = labelMatches || text.includes(query);
                            currentEl.classList.toggle('hidden', !matches);
                            if (matches) {
                                categoryHasMatch = true;
                                totalMatches++;
                            }
                        } else if (currentEl.classList.contains('nav-group-item')) {
                            const triggerTitle = currentEl.querySelector('.nav-item-title')?.textContent.trim().toLowerCase() || '';
                            const subItems = currentEl.querySelectorAll('.nav-submenu-item');
                            let groupMatches = false;

                            if (labelMatches || triggerTitle.includes(query)) {
                                currentEl.classList.remove('hidden');
                                currentEl.classList.add('is-open');
                                subItems.forEach((sub) => sub.classList.remove('hidden'));
                                groupMatches = true;
                                totalMatches++;
                            } else {
                                let subMatchCount = 0;
                                subItems.forEach((sub) => {
                                    const subText = sub.textContent.trim().toLowerCase();
                                    const isSubMatch = subText.includes(query);
                                    sub.classList.toggle('hidden', !isSubMatch);
                                    if (isSubMatch) {
                                        subMatchCount++;
                                    }
                                });

                                if (subMatchCount > 0) {
                                    currentEl.classList.remove('hidden');
                                    currentEl.classList.add('is-open');
                                    groupMatches = true;
                                    totalMatches++;
                                } else {
                                    currentEl.classList.add('hidden');
                                    currentEl.classList.remove('is-open');
                                }
                            }

                            if (groupMatches) {
                                categoryHasMatch = true;
                            }
                        }

                        currentEl = currentEl.nextElementSibling;
                    }

                    label.classList.toggle('hidden', !categoryHasMatch);
                });

                if (menuSearchEmpty) {
                    menuSearchEmpty.classList.toggle('hidden', totalMatches > 0);
                }
            };

            menuSearchInput.addEventListener('input', filterMenu);

            if (menuSearchClear) {
                menuSearchClear.addEventListener('click', () => {
                    menuSearchInput.value = '';
                    filterMenu();
                    menuSearchInput.focus();
                });
            }

            // Clear on Escape key
            menuSearchInput.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && menuSearchInput.value.length > 0) {
                    e.preventDefault();
                    menuSearchInput.value = '';
                    filterMenu();
                }
            });
        }
    }

    // Sidebar collapsible toggle dan state persistence
    if (sidebarToggleBtn && layoutSidebar) {
        const isCollapsed = localStorage.getItem('infora_sidebar_collapsed') === 'true';
        if (isCollapsed) {
            layoutSidebar.classList.add('is-collapsed');
            sidebarToggleBtn.classList.add('active');
        }

        sidebarToggleBtn.addEventListener('click', () => {
            const nowCollapsed = layoutSidebar.classList.toggle('is-collapsed');
            sidebarToggleBtn.classList.toggle('active', nowCollapsed);
            localStorage.setItem('infora_sidebar_collapsed', nowCollapsed ? 'true' : 'false');
        });

        // Click search box when sidebar is collapsed to auto-expand dan focus input
        const sidebarSearchBox = document.getElementById('sidebarSearchBox');
        if (sidebarSearchBox) {
            sidebarSearchBox.addEventListener('click', () => {
                if (layoutSidebar.classList.contains('is-collapsed')) {
                    layoutSidebar.classList.remove('is-collapsed');
                    sidebarToggleBtn.classList.remove('active');
                    localStorage.setItem('infora_sidebar_collapsed', 'false');
                    setTimeout(() => {
                        if (menuSearchInput) {
                            menuSearchInput.focus();
                        }
                    }, 180);
                }
            });
        }

        // Global shortcut (Ctrl+K or /) to focus search
        document.addEventListener('keydown', (e) => {
            if ((e.ctrlKey && e.key === 'k') || (e.key === '/' && !['INPUT', 'TEXTAREA'].includes(document.activeElement.tagName))) {
                if (menuSearchInput) {
                    e.preventDefault();
                    if (layoutSidebar.classList.contains('is-collapsed')) {
                        layoutSidebar.classList.remove('is-collapsed');
                        sidebarToggleBtn.classList.remove('active');
                        localStorage.setItem('infora_sidebar_collapsed', 'false');
                    }
                    setTimeout(() => {
                        menuSearchInput.focus();
                    }, 180);
                }
            }
        });
    }

    // Sidebar User Profile Dropup Menu
    const userProfileTrigger = document.getElementById('userProfileTrigger');
    const userDropupMenu = document.getElementById('userDropupMenu');

    if (userProfileTrigger && userDropupMenu) {
        const toggleUserMenu = (forceState) => {
            const shouldOpen = typeof forceState === 'boolean' 
                ? forceState 
                : userDropupMenu.classList.contains('hidden');
            
            userDropupMenu.classList.toggle('hidden', !shouldOpen);
            userProfileTrigger.setAttribute('aria-expanded', shouldOpen ? 'true' : 'false');
            userProfileTrigger.classList.toggle('active', shouldOpen);
        };

        userProfileTrigger.addEventListener('click', (e) => {
            e.stopPropagation();
            toggleUserMenu();
        });

        // Close on click outside
        document.addEventListener('click', (e) => {
            if (!userDropupMenu.contains(e.target) && !userProfileTrigger.contains(e.target)) {
                toggleUserMenu(false);
            }
        });

        // Close on Escape key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !userDropupMenu.classList.contains('hidden')) {
                toggleUserMenu(false);
                userProfileTrigger.focus();
            }
        });
    }

    // =========================================================================
    // Auto Text Transformation System (UPPERCASE for Modules, Title Case for Menus)
    // =========================================================================
    const textTransformAcronyms = new Set([
        'smk', 'sma', 'smp', 'sd', 'sim', 'pkl', 'kbm', 'gtk',
        'ban-sm', 'rpp', 'it', 'tu', 'uks', 'osis', 'bk', 'bkk',
        'id', 'api', 'crud', 'ui', 'ux', 'ipk', 'sk', 'kd', 'cp', 'tp', 'atp', 'p5',
        'nip', 'nisn', 'nis', 'nuptk'
    ]);

    const formatTitleCaseText = (str) => {
        if (!str) return str;
        return str.replace(/[^\s-]+/g, (word) => {
            const lower = word.toLowerCase();
            if (textTransformAcronyms.has(lower)) {
                return lower.toUpperCase();
            }
            return word.charAt(0).toUpperCase() + word.slice(1).toLowerCase();
        });
    };

    // Live uppercase transform on input with caret position preserved
    document.addEventListener('input', (e) => {
        const target = e.target;
        if (!(target instanceof HTMLInputElement || target instanceof HTMLTextAreaElement)) {
            return;
        }

        if (target.getAttribute('data-transform') === 'uppercase') {
            const start = target.selectionStart;
            const end = target.selectionEnd;
            target.value = target.value.toUpperCase();
            if (start !== null && end !== null) {
                target.setSelectionRange(start, end);
            }
        }
    });

    // Format title-case on blur when user finishes editing the field
    document.addEventListener('blur', (e) => {
        const target = e.target;
        if (!(target instanceof HTMLInputElement || target instanceof HTMLTextAreaElement)) {
            return;
        }

        const transform = target.getAttribute('data-transform');
        if (transform === 'title-case') {
            target.value = formatTitleCaseText(target.value);
        } else if (transform === 'uppercase') {
            target.value = target.value.toUpperCase();
        }
    }, true);

    // Final sweep on form submission so submitted values are cleanly formatted
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        const transformInputs = form.querySelectorAll('[data-transform]');
        transformInputs.forEach((input) => {
            if (!(input instanceof HTMLInputElement || input instanceof HTMLTextAreaElement)) {
                return;
            }
            const transform = input.getAttribute('data-transform');
            if (transform === 'uppercase') {
                input.value = input.value.toUpperCase();
            } else if (transform === 'title-case') {
                input.value = formatTitleCaseText(input.value);
            }
        });
    });

    // =========================================================================
    // Global Loading Screen — Navigation dan Form Interceptors
    // Intercepts all navigation links and form submissions to show InforaProgress
    // globally. Forms with data-no-progress or that already use InforaProgress.stream()
    // are automatically skipped.
    // =========================================================================

    /**
     * Determine the contextual loading message based on form action and method.
     * @param {HTMLFormElement} form
     * @returns {{ title: string, statusText: string, detail: string }}
     */
    const resolveFormLoadingContext = (form) => {
        const action = (form.getAttribute('action') || '').toLowerCase();
        const methodOverride = (form.querySelector('input[name="_method"]')?.value || '').toUpperCase();
        const isDelete = methodOverride === 'DELETE';
        const isPut = methodOverride === 'PUT' || methodOverride === 'PATCH';

        // Logout
        if (action.includes('logout')) {
            return {
                title: 'Keluar dari Sistem',
                statusText: 'Sesi Anda sedang diakhiri dengan aman...',
                detail: 'Menghapus token sesi dan membersihkan data lokal...',
            };
        }

        // Login
        if (action.includes('login')) {
            return {
                title: 'Masuk ke Sistem',
                statusText: 'Memverifikasi kredensial Anda...',
                detail: 'Menghubungkan ke server autentikasi INFORA...',
            };
        }

        // Delete
        if (isDelete) {
            return {
                title: 'Menghapus Data',
                statusText: 'Mohon tunggu, sistem sedang menghapus data...',
                detail: 'Memproses penghapusan dan memperbarui relasi data...',
            };
        }

        // Update / Edit
        if (isPut) {
            return {
                title: 'Memperbarui Data',
                statusText: 'Mohon tunggu, sistem sedang menyimpan perubahan...',
                detail: 'Memvalidasi dan memperbarui rekaman data...',
            };
        }

        // School Selector / Filter (Khusus ganti unit sekolah)
        const isSchoolFilter = form.id === 'schoolFilterForm' ||
            (form.querySelector('select[name="school_id"]') && !form.querySelector('input[name="_method"]'));
        if (isSchoolFilter) {
            const isJurusan = action.includes('data-jurusan') || window.location.pathname.includes('data-jurusan');
            return {
                title: isJurusan ? 'Memuat Data Jurusan' : 'Memuat Data Sekolah',
                statusText: 'Beralih ke unit sekolah yang dipilih...',
                detail: isJurusan ? 'Mengambil data konsentrasi keahlian dan peminatan...' : 'Mengambil data dan konfigurasi sekolah...',
            };
        }

        // GET forms (filter, search, pagination)
        if ((form.getAttribute('method') || '').toUpperCase() === 'GET') {
            return {
                title: 'Memuat Data',
                statusText: 'Mengambil data dari server...',
                detail: 'Menerapkan filter dan memuat ulang tabel...',
            };
        }

        // Default: Create / Store
        return {
            title: 'Menyimpan Data',
            statusText: 'Mohon tunggu, sistem sedang menyimpan data...',
            detail: 'Memvalidasi dan menyimpan rekaman baru ke database...',
        };
    };

    /**
     * Helper to show loading progress for form submissions.
     */
    let isProgressActive = false;

    const triggerFormProgress = (form) => {
        if (!window.InforaProgress) return;
        if (isProgressActive) return;

        isProgressActive = true;
        setTimeout(() => { isProgressActive = false; }, 1500);

        const ctx = resolveFormLoadingContext(form);
        window.InforaProgress.show({
            title: ctx.title,
            statusText: ctx.statusText,
            detail: ctx.detail,
            percent: 0,
        });

        // Animate to ~85% to simulate server work; finish() happens on page load
        setTimeout(() => {
            if (window.InforaProgress) window.InforaProgress.set(45, ctx.statusText, ctx.detail);
        }, 300);
        setTimeout(() => {
            if (window.InforaProgress) window.InforaProgress.set(75, ctx.statusText, 'Menunggu respons server...');
        }, 800);
    };

    /**
     * Global form submit interceptor.
     * Skip: forms with [data-no-progress], or that already use InforaProgress.stream()
     * (those stop the default submit themselves).
     */
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (form.hasAttribute('data-no-progress')) return;
        if (form.hasAttribute('data-progress-stream')) return; // managed by InforaProgress.stream()

        const action = form.getAttribute('action') || '';
        if (action.includes('/download') || action.includes('/template') || action.includes('/export')) return;

        triggerFormProgress(form);
    }, true); // capture phase so it fires before other handlers

    /**
     * Intercept programmatic form.submit() calls (e.g. from onchange="this.form.submit()").
     * Native form.submit() does NOT dispatch a 'submit' DOM event, so we explicitly
     * trigger InforaProgress here.
     */
    const originalFormSubmit = HTMLFormElement.prototype.submit;
    HTMLFormElement.prototype.submit = function () {
        const action = this.getAttribute('action') || '';
        const isDownload = action.includes('/download') || action.includes('/template') || action.includes('/export');
        if (!this.hasAttribute('data-no-progress') && !this.hasAttribute('data-progress-stream') && !isDownload) {
            triggerFormProgress(this);
        }
        return originalFormSubmit.apply(this, arguments);
    };

    /**
     * Global navigation link interceptor.
     * Shows a lightweight page-transition loading indicator when user clicks
     * sidebar nav links, breadcrumbs, pagination links, and edit/view action links.
     * Skip: links with [data-no-progress], mailto:, tel:, javascript:, anchor (#),
     * links that open in a new tab, and the active current page.
     */
    document.addEventListener('click', (e) => {
        if (!window.InforaProgress) return;

        const link = e.target.closest('a[href]');
        if (!link) return;
        if (link.hasAttribute('data-no-progress')) return;

        const href = link.getAttribute('href') || '';

        // Skip non-navigational hrefs
        if (!href || href === '#' || href.startsWith('#') || href.startsWith('javascript:') ||
            href.startsWith('mailto:') || href.startsWith('tel:')) return;

        // Skip new tab / external links / downloads / template files / exports
        if (
            link.target === '_blank' ||
            link.hasAttribute('download') ||
            link.classList.contains('btn-download') ||
            href.includes('/download') ||
            href.includes('/template') ||
            href.includes('/export')
        ) return;

        // Skip external URLs
        try {
            const url = new URL(href, window.location.origin);
            if (url.origin !== window.location.origin) return;
            // Skip if navigating to exactly the same URL (no-op)
            if (url.href === window.location.href) return;
        } catch (_) {
            return;
        }

        // Show contextual message based on link type
        let title = 'Membuka Halaman';
        let statusText = 'Memuat konten halaman...';
        let detail = 'Menghubungkan dan mengambil data halaman...';

        const isEditLink = link.classList.contains('btn-edit') || href.includes('/edit');
        const isPaginationLink = !!link.closest('.pagination, [role="navigation"]');
        const isSubMenuItem = link.classList.contains('nav-submenu-item');
        const isNavLink = link.classList.contains('nav-link-item') || isSubMenuItem;

        if (isEditLink) {
            title = 'Membuka Formulir Edit';
            statusText = 'Memuat data untuk diedit...';
            detail = 'Mengambil rekaman dan menyiapkan formulir...';
        } else if (isPaginationLink) {
            title = 'Memuat Halaman Data';
            statusText = 'Berpindah ke halaman berikutnya...';
            detail = 'Mengambil data halaman dari server...';
        } else if (isNavLink) {
            title = 'Membuka Menu';
            statusText = 'Memuat konten halaman...';
            detail = 'Menginisialisasi modul yang dipilih...';
        }

        window.InforaProgress.show({ title, statusText, detail, percent: 0 });

        // Animate progress to simulate page load
        setTimeout(() => {
            if (window.InforaProgress) window.InforaProgress.set(40, statusText, detail);
        }, 150);
        setTimeout(() => {
            if (window.InforaProgress) window.InforaProgress.set(70, statusText, 'Merender tampilan halaman...');
        }, 400);
    });

    // Hide loading screen if user navigates back via bfcache (browser back/forward cache)
    window.addEventListener('pageshow', (e) => {
        isProgressActive = false;
        if (e.persisted && window.InforaProgress) {
            window.InforaProgress.hide();
        }
    });

    // Delegated dismissal for alert components
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.alert-close-btn');
        if (btn) {
            const alertEl = btn.closest('.alert, .alert-success, .alert-danger, .alert-warning, .alert-info');
            if (alertEl && !alertEl.classList.contains('alert-dismissing')) {
                alertEl.style.maxHeight = alertEl.offsetHeight + 'px';
                alertEl.offsetHeight;
                alertEl.classList.add('alert-dismissing');
                setTimeout(() => alertEl.remove(), 260);
            }
        }
    });
});

// Lightweight global toast feedback notification
window.showToast = function (message) {
    let container = document.getElementById('toastContainer');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toastContainer';
        container.className = 'toast-container';
        document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.className = 'toast-pill';
    toast.innerHTML = `
        <x-icon name="info" size="16" />
        <span>${message}</span>
    `;
    container.appendChild(toast);

    setTimeout(() => {
        toast.classList.add('fade-out');
        setTimeout(() => toast.remove(), 250);
    }, 3000);
};
