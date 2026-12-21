
import { Chart, registerables } from 'chart.js';

Chart.register(...registerables);

const defaultRevenueData = {
    labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
    data: [2, 5, 3, 6, 4, 8, 5, 9, 7, 10, 8, 12],
};

const mobileSidebarTimers = new WeakMap();

function setDropdownOpen(root, isOpen) {
    const toggle = root.querySelector('[data-dropdown-toggle]');
    const menu = root.querySelector('[data-dropdown-menu]');

    if (!toggle || !menu) {
        return;
    }

    toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    menu.classList.toggle('hidden', !isOpen);
}

function closeAllDropdowns(except = null) {
    document.querySelectorAll('[data-dropdown]').forEach((root) => {
        if (root !== except) {
            setDropdownOpen(root, false);
        }
    });
}

function setLegacyNavigationMenuOpen(root, isOpen) {
    const toggle = root.querySelector('[data-navigation-toggle]');
    const menu = root.querySelector('[data-navigation-menu]');
    const openIcon = root.querySelector('[data-navigation-open-icon]');
    const closeIcon = root.querySelector('[data-navigation-close-icon]');

    if (!toggle || !menu) {
        return;
    }

    toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    menu.classList.toggle('hidden', !isOpen);

    if (openIcon) {
        openIcon.classList.toggle('hidden', isOpen);
        openIcon.classList.toggle('inline-flex', !isOpen);
    }

    if (closeIcon) {
        closeIcon.classList.toggle('hidden', !isOpen);
        closeIcon.classList.toggle('inline-flex', isOpen);
    }
}

function closeAllLegacyNavigationMenus() {
    document.querySelectorAll('[data-legacy-navigation]').forEach((root) => {
        setLegacyNavigationMenuOpen(root, false);
    });
}

function setMobileSidebarOpen(root, isOpen) {
    const overlay = root.querySelector("[data-mobile-sidebar-overlay]");
    const panel = root.querySelector("[data-mobile-sidebar-panel]");
    const openButtons = root.querySelectorAll("[data-mobile-sidebar-open]");

    if (!overlay || !panel) {
        return;
    }

    const pendingTimer = mobileSidebarTimers.get(root);
    if (pendingTimer) {
        window.clearTimeout(pendingTimer);
        mobileSidebarTimers.delete(root);
    }

    openButtons.forEach((button) => {
        button.setAttribute("aria-expanded", isOpen ? "true" : "false");
    });

    overlay.setAttribute("aria-hidden", isOpen ? "false" : "true");
    panel.setAttribute("aria-hidden", isOpen ? "false" : "true");

    if (isOpen) {
        overlay.classList.remove("hidden");
        panel.classList.remove("hidden");
        document.body.classList.add("overflow-hidden");

        window.requestAnimationFrame(() => {
            overlay.classList.remove("opacity-0");
            overlay.classList.add("opacity-100");
            panel.classList.remove("-translate-x-full");
            panel.classList.add("translate-x-0");
        });

        return;
    }

    overlay.classList.remove("opacity-100");
    overlay.classList.add("opacity-0");
    panel.classList.remove("translate-x-0");
    panel.classList.add("-translate-x-full");
    document.body.classList.remove("overflow-hidden");

    const hideTimer = window.setTimeout(() => {
        overlay.classList.add("hidden");
        panel.classList.add("hidden");
        mobileSidebarTimers.delete(root);
    }, 300);

    mobileSidebarTimers.set(root, hideTimer);
}

function closeAllMobileSidebars() {
    document.querySelectorAll("[data-mobile-sidebar]").forEach((root) => {
        setMobileSidebarOpen(root, false);
    });
}

function setModalOpen(modal, isOpen) {
    modal.classList.toggle('hidden', !isOpen);
    modal.setAttribute('aria-hidden', isOpen ? 'false' : 'true');
    document.body.classList.toggle('overflow-hidden', document.querySelectorAll('[data-modal]:not(.hidden)').length > 0);

    if (!isOpen) {
        return;
    }

    const firstFocusable = modal.querySelector('input:not([type="hidden"]):not([disabled]), select:not([disabled]), textarea:not([disabled]), button:not([disabled]), a[href]');
    if (firstFocusable) {
        firstFocusable.focus({ preventScroll: true });
    }
}

function closeAllModals() {
    document.querySelectorAll('[data-modal]').forEach((modal) => {
        setModalOpen(modal, false);
    });
}

function initModals() {
    document.querySelectorAll('[data-modal-open-on-load]').forEach((modal) => {
        setModalOpen(modal, true);
    });
}

function initAutoDismiss() {
    document.querySelectorAll('[data-auto-dismiss]').forEach((element) => {
        const delay = Number(element.dataset.autoDismiss || 2000);

        window.setTimeout(() => {
            element.classList.add('hidden');
            element.setAttribute('aria-hidden', 'true');
        }, delay);
    });
}

function initCommunityGallery() {
    const gallery = document.querySelector('[data-gallery]');

    if (!gallery) {
        return;
    }

    const image = gallery.querySelector('#community-gallery-image');
    const caption = gallery.querySelector('#community-gallery-caption');
    const groupButtons = gallery.querySelectorAll('[data-gallery-group-button]');
    const trays = gallery.querySelectorAll('[data-gallery-tray]');

    const selectImage = (button) => {
        gallery.querySelectorAll('.community-gallery-thumb').forEach((thumb) => thumb.classList.remove('active'));
        button.classList.add('active');
        image.src = button.dataset.galleryImage;
        image.alt = button.dataset.galleryAlt;
        caption.textContent = button.dataset.galleryCaption;
    };

    groupButtons.forEach((groupButton) => {
        groupButton.addEventListener('click', () => {
            const group = groupButton.dataset.galleryGroupButton;

            groupButtons.forEach((button) => {
                const selected = button === groupButton;
                button.classList.toggle('active', selected);
                button.setAttribute('aria-selected', selected ? 'true' : 'false');
            });

            trays.forEach((tray) => {
                tray.hidden = tray.dataset.galleryTray !== group;
            });

            const first = gallery.querySelector(`[data-gallery-tray="${group}"] .community-gallery-thumb`);
            if (first) {
                selectImage(first);
            }
        });
    });

    gallery.querySelectorAll('.community-gallery-thumb').forEach((button) => {
        button.addEventListener('click', () => selectImage(button));
    });
}


function inputElement(type, name, className, placeholder = '') {
    const input = document.createElement('input');
    input.type = type;
    input.name = name;
    input.className = className;
    input.placeholder = placeholder;

    return input;
}

function cell(...children) {
    const td = document.createElement('td');
    td.className = 'px-4 py-2';

    children.forEach((child) => td.appendChild(child));

    return td;
}

function showDomainTab(tabId) {
    document.querySelectorAll('.tab-content').forEach((el) => {
        el.classList.add('hidden');
    });

    document.querySelectorAll('#domain-tabs [data-domain-tab]').forEach((el) => {
        el.classList.remove('border-indigo-500', 'text-indigo-600');
        el.classList.add('border-transparent', 'text-slate-500');
    });

    const tabContent = document.getElementById(`tab-${tabId}`);
    if (tabContent) {
        tabContent.classList.remove('hidden');
    }

    if (tabId === 'nameservers') {
        const privateNs = document.getElementById('tab-private-nameservers');
        if (privateNs) {
            privateNs.classList.remove('hidden');
        }
    }

    const button = document.querySelector(`[data-domain-tab="${tabId}"]`);
    if (button) {
        button.classList.remove('border-transparent', 'text-slate-500');
        button.classList.add('border-indigo-500', 'text-indigo-600');
    }
}

function addDnsRow() {
    const tbody = document.getElementById('dns-records-body');
    if (!tbody) {
        return;
    }

    const row = document.createElement('tr');

    row.appendChild(cell(inputElement('text', 'dns_record_name[]', 'block w-full border-slate-300 rounded-md sm:text-sm font-mono', '@')));

    const typeSelect = document.createElement('select');
    typeSelect.name = 'dns_record_type[]';
    typeSelect.className = 'block w-full border-slate-300 rounded-md sm:text-sm font-bold';
    ['A (Address)', 'AAAA (IPv6)', 'CNAME (Alias)', 'MX (Mail)', 'TXT (Text/SPF)'].forEach((label) => {
        const option = document.createElement('option');
        option.value = label.split(' ')[0];
        option.textContent = label;
        typeSelect.appendChild(option);
    });
    row.appendChild(cell(typeSelect));

    row.appendChild(cell(inputElement('text', 'dns_record_address[]', 'block w-full border-slate-300 rounded-md sm:text-sm font-mono', 'IP or Text')));
    row.appendChild(cell(inputElement('number', 'dns_record_mxpref[]', 'block w-full border-slate-300 rounded-md sm:text-sm', '10')));

    tbody.appendChild(row);
}

function addEmailRow(domainName) {
    const tbody = document.getElementById('email-forwards-body');
    if (!tbody) {
        return;
    }

    const row = document.createElement('tr');
    const mailboxWrapper = document.createElement('div');
    mailboxWrapper.className = 'flex items-center';

    const mailbox = inputElement('text', 'mailbox[]', 'block w-full border-slate-300 rounded-md sm:text-sm font-mono text-right', 'hello');
    const suffix = document.createElement('span');
    suffix.className = 'ml-2 text-slate-500 font-mono';
    suffix.textContent = `@${domainName}`;

    mailboxWrapper.appendChild(mailbox);
    mailboxWrapper.appendChild(suffix);
    row.appendChild(cell(mailboxWrapper));
    row.appendChild(cell(inputElement('email', 'forward_to[]', 'block w-full border-slate-300 rounded-md sm:text-sm font-mono', 'your@gmail.com')));

    tbody.appendChild(row);
}

function updateBulkSelection(container) {
    if (!container) {
        return;
    }

    const checkboxSelector = container.dataset.selectionCheckboxes;
    const barSelector = container.dataset.selectionBar;
    const countSelector = container.dataset.selectionCount;

    if (!checkboxSelector || !barSelector || !countSelector) {
        return;
    }

    const checkedCount = container.querySelectorAll(`${checkboxSelector}:checked`).length;
    const bar = document.querySelector(barSelector);
    const count = document.querySelector(countSelector);

    if (count) {
        count.textContent = checkedCount;
    }

    if (bar) {
        bar.classList.toggle('hidden', checkedCount === 0);
    }
}

function parseChartData(value) {
    if (!value) {
        return null;
    }

    try {
        const parsed = JSON.parse(value);
        if (Array.isArray(parsed.labels) && Array.isArray(parsed.data)) {
            return parsed;
        }
    } catch {
        return null;
    }

    return null;
}

function initDashboardRevenueCharts() {
    document.querySelectorAll('[data-dashboard-revenue-chart]').forEach((canvas) => {
        if (!(canvas instanceof HTMLCanvasElement) || canvas.dataset.chartInitialized === 'true') {
            return;
        }

        const context = canvas.getContext('2d');
        if (!context) {
            return;
        }

        const revenueData = parseChartData(canvas.dataset.chart) || defaultRevenueData;
        const gradientGreen = context.createLinearGradient(0, 0, 0, 300);
        gradientGreen.addColorStop(0, 'rgba(129, 200, 104, 0.5)');
        gradientGreen.addColorStop(1, 'rgba(129, 200, 104, 0.0)');

        new Chart(context, {
            type: 'line',
            data: {
                labels: revenueData.labels,
                datasets: [{
                    label: 'Revenue',
                    data: revenueData.data,
                    borderColor: '#81c868',
                    backgroundColor: gradientGreen,
                    borderWidth: 2,
                    pointBackgroundColor: '#81c868',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    fill: true,
                    tension: 0.4,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: '#f1f5f9',
                            drawBorder: false,
                        },
                    },
                    x: {
                        grid: {
                            display: false,
                            drawBorder: false,
                        },
                    },
                },
            },
        });

        canvas.dataset.chartInitialized = 'true';
    });
}

function printPageWhenReady() {
    if (!document.querySelector('[data-print-on-load]')) {
        return;
    }

    const print = () => window.print();

    if (document.readyState === 'complete') {
        print();
    } else {
        window.addEventListener('load', print, { once: true });
    }
}

function submitFormsWhenReady() {
    const submitForms = () => {
        document.querySelectorAll('form[data-submit-on-load]').forEach((form) => {
            if (form instanceof HTMLFormElement) {
                form.submit();
            }
        });
    };

    if (document.readyState === 'complete') {
        submitForms();
    } else {
        window.addEventListener('load', submitForms, { once: true });
    }
}

function updatePricingSections(root) {
    const select = root.querySelector('[data-pricing-type]');
    if (!select) {
        return;
    }

    const pricingType = select.value;
    root.querySelectorAll('[data-pricing-visible]').forEach((section) => {
        const visibilityMode = section.dataset.pricingVisible;
        const isVisible = visibilityMode === 'paid'
            ? pricingType !== 'free'
            : pricingType === visibilityMode;

        section.classList.toggle('hidden', !isVisible);
        section.setAttribute('aria-hidden', isVisible ? 'false' : 'true');
    });
}

function initPricingSections() {
    document.querySelectorAll('[data-pricing-config]').forEach(updatePricingSections);
}

async function copyTextFromTarget(button) {
    const targetSelector = button.dataset.copyTarget;
    if (!targetSelector) {
        return;
    }

    const target = document.querySelector(targetSelector);
    if (!target) {
        return;
    }

    const text = target.value || target.textContent || '';
    if (!text) {
        return;
    }

    if (navigator.clipboard && window.isSecureContext) {
        await navigator.clipboard.writeText(text);
    } else if ('select' in target) {
        target.select();
        target.setSelectionRange(0, text.length);
        document.execCommand('copy');
    }

    const successSelector = button.dataset.copySuccessTarget;
    const success = successSelector ? document.querySelector(successSelector) : null;
    if (success) {
        success.classList.remove('hidden');
        window.setTimeout(() => {
            success.classList.add('hidden');
        }, Number(button.dataset.copySuccessDuration || 3000));
    }
}

document.addEventListener('click', (event) => {
    const dropdownToggle = event.target.closest('[data-dropdown-toggle]');
    if (dropdownToggle) {
        event.preventDefault();
        const root = dropdownToggle.closest('[data-dropdown]');
        if (root) {
            const isOpen = dropdownToggle.getAttribute('aria-expanded') === 'true';
            closeAllDropdowns(root);
            setDropdownOpen(root, !isOpen);
        }
        return;
    }

    if (!event.target.closest('[data-dropdown]')) {
        closeAllDropdowns();
    }

    const navigationToggle = event.target.closest('[data-navigation-toggle]');
    if (navigationToggle) {
        event.preventDefault();
        const root = navigationToggle.closest('[data-legacy-navigation]');
        if (root) {
            const isOpen = navigationToggle.getAttribute('aria-expanded') === 'true';
            setLegacyNavigationMenuOpen(root, !isOpen);
        }
        return;
    }

    const mobileSidebarOpen = event.target.closest("[data-mobile-sidebar-open]");
    if (mobileSidebarOpen) {
        event.preventDefault();
        const root = mobileSidebarOpen.closest("[data-mobile-sidebar]");
        if (root) {
            setMobileSidebarOpen(root, true);
        }
        return;
    }

    const mobileSidebarClose = event.target.closest("[data-mobile-sidebar-close]");
    if (mobileSidebarClose) {
        event.preventDefault();
        const root = mobileSidebarClose.closest("[data-mobile-sidebar]");
        if (root) {
            setMobileSidebarOpen(root, false);
        }
        return;
    }

    const copyButton = event.target.closest('[data-copy-target]');
    if (copyButton) {
        event.preventDefault();
        copyTextFromTarget(copyButton).catch(() => {});
        return;
    }

    const modalOpenButton = event.target.closest('[data-modal-open]');
    if (modalOpenButton) {
        event.preventDefault();
        const modal = document.querySelector(modalOpenButton.dataset.modalOpen);
        if (modal) {
            setModalOpen(modal, true);
        }
        return;
    }

    const modalCloseButton = event.target.closest('[data-modal-close]');
    if (modalCloseButton) {
        event.preventDefault();
        const modal = modalCloseButton.closest('[data-modal]');
        if (modal) {
            setModalOpen(modal, false);
        }
        return;
    }

    const tabButton = event.target.closest('[data-domain-tab]');
    if (tabButton) {
        event.preventDefault();
        showDomainTab(tabButton.dataset.domainTab);
        return;
    }

    const dnsButton = event.target.closest('[data-add-dns-row]');
    if (dnsButton) {
        event.preventDefault();
        addDnsRow();
        return;
    }

    const emailButton = event.target.closest('[data-add-email-row]');
    if (emailButton) {
        event.preventDefault();
        addEmailRow(emailButton.dataset.domainName || '');
        return;
    }

    const printButton = event.target.closest('[data-print-page]');
    if (printButton) {
        event.preventDefault();
        window.print();
        return;
    }

    const toggleButton = event.target.closest('[data-toggle-target]');
    if (toggleButton) {
        event.preventDefault();
        const target = document.querySelector(toggleButton.dataset.toggleTarget);
        if (target) {
            target.classList.toggle('hidden');
        }
    }
});

document.addEventListener('input', (event) => {
    const field = event.target.closest('[data-sync-value-target]');
    if (!field) {
        return;
    }

    const target = document.querySelector(field.dataset.syncValueTarget);
    if (target && 'value' in target) {
        target.value = field.value;
    }
});

document.addEventListener('change', (event) => {
    const pricingType = event.target.closest('[data-pricing-type]');
    if (pricingType) {
        const root = pricingType.closest('[data-pricing-config]');
        if (root) {
            updatePricingSections(root);
        }
        return;
    }

    const field = event.target.closest('[data-submit-on-change]');
    if (field && field.form) {
        field.form.submit();
        return;
    }

    const checkAll = event.target.closest('[data-check-all-target]');
    if (checkAll) {
        document.querySelectorAll(checkAll.dataset.checkAllTarget).forEach((checkbox) => {
            checkbox.checked = checkAll.checked;
        });
        updateBulkSelection(checkAll.closest('[data-bulk-selection]'));
        return;
    }

    const selectionCheckbox = event.target.closest('[data-selection-checkbox]');
    if (selectionCheckbox) {
        updateBulkSelection(selectionCheckbox.closest('[data-bulk-selection]'));
    }
});

document.addEventListener('submit', (event) => {
    const form = event.target.closest('[data-confirm]');
    if (!form) {
        return;
    }

    if (!window.confirm(form.dataset.confirm)) {
        event.preventDefault();
    }
});

document.addEventListener("keydown", (event) => {
    if (event.key === "Escape") {
        closeAllDropdowns();
        closeAllLegacyNavigationMenus();
        closeAllMobileSidebars();
        closeAllModals();
    }
});

window.addEventListener("resize", () => {
    if (window.matchMedia("(min-width: 768px)").matches) {
        closeAllLegacyNavigationMenus();
        closeAllMobileSidebars();
    }
});


if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        initDashboardRevenueCharts();
        printPageWhenReady();
        submitFormsWhenReady();
        initPricingSections();
        initModals();
        initAutoDismiss();
        initCommunityGallery();
    });
} else {
    initDashboardRevenueCharts();
    printPageWhenReady();
    submitFormsWhenReady();
    initPricingSections();
    initModals();
    initAutoDismiss();
    initCommunityGallery();
}
