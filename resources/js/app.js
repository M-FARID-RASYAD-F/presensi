/**
 * Smart Teacher Attendance - Interactive UI & GPU Animation Engine
 * Handles SVG rings, semi-circular gauge, count-ups, popovers, modals, collapsible sections, and live dashboard period updates.
 */

const REDUCED_MOTION = window.matchMedia?.('(prefers-reduced-motion: reduce)')?.matches ?? false;

function animateNumber(el, target, duration = 620) {
    if (!el) return;
    const suffix = el.dataset.countupSuffix || '';
    const prefix = el.dataset.countupPrefix || '';
    const decimals = Number(el.dataset.countupDecimals || 0);
    const startVal = Number(el.dataset.currentVal ?? 0);
    const endVal = Number(target);

    if (Number.isNaN(endVal)) return;

    if (REDUCED_MOTION) {
        el.dataset.currentVal = String(endVal);
        el.textContent = `${prefix}${decimals > 0 ? endVal.toFixed(decimals) : Math.round(endVal)}${suffix}`;
        return;
    }

    const startTime = performance.now();
    const tick = (now) => {
        const progress = Math.min(1, (now - startTime) / duration);
        const eased = 1 - Math.pow(1 - progress, 3);
        const current = startVal + (endVal - startVal) * eased;
        el.textContent = `${prefix}${decimals > 0 ? current.toFixed(decimals) : Math.round(current)}${suffix}`;
        if (progress < 1) {
            requestAnimationFrame(tick);
        } else {
            el.dataset.currentVal = String(endVal);
            el.textContent = `${prefix}${decimals > 0 ? endVal.toFixed(decimals) : Math.round(endVal)}${suffix}`;
        }
    };
    requestAnimationFrame(tick);
}

function setRingProgress(circleEl, pct) {
    if (!circleEl) return;
    const clamped = Math.max(0, Math.min(100, Number(pct) || 0));
    const r = Number(circleEl.getAttribute('r') || 18);
    const circumference = 2 * Math.PI * r;
    circleEl.style.strokeDasharray = `${circumference}`;
    const offset = circumference * (1 - clamped / 100);
    if (REDUCED_MOTION) {
        circleEl.style.strokeDashoffset = `${offset}`;
        return;
    }
    requestAnimationFrame(() => {
        circleEl.style.strokeDashoffset = `${offset}`;
    });
}

function setGaugeProgress(arcEl, needleEl, pct) {
    const clamped = Math.max(0, Math.min(100, Number(pct) || 0));
    if (arcEl) {
        const length = Number(arcEl.dataset.arcLength || arcEl.getTotalLength?.() || 220);
        arcEl.style.strokeDasharray = `${length}`;
        const offset = length * (1 - clamped / 100);
        requestAnimationFrame(() => {
            arcEl.style.strokeDashoffset = `${offset}`;
        });
    }
    if (needleEl) {
        const angle = -90 + (clamped / 100) * 180;
        requestAnimationFrame(() => {
            needleEl.style.transform = `rotate(${angle}deg)`;
        });
    }
}

function initRingsAndGauges(root = document) {
    root.querySelectorAll('[data-ring-progress]').forEach((el) => {
        const target = Number(el.dataset.ringProgress || 0);
        const r = Number(el.getAttribute('r') || 18);
        const circ = 2 * Math.PI * r;
        el.style.strokeDasharray = `${circ}`;
        if (!REDUCED_MOTION) {
            el.style.strokeDashoffset = `${circ}`;
        }
        setRingProgress(el, target);
    });

    root.querySelectorAll('[data-gauge-root]').forEach((gauge) => {
        const rate = Number(gauge.dataset.gaugeRate || 0);
        const arc = gauge.querySelector('[data-gauge-arc]');
        const needle = gauge.querySelector('[data-gauge-needle]');
        if (arc && !arc.dataset.arcLength && typeof arc.getTotalLength === 'function') {
            const len = arc.getTotalLength();
            arc.dataset.arcLength = String(len);
            arc.style.strokeDasharray = `${len}`;
            if (!REDUCED_MOTION) {
                arc.style.strokeDashoffset = `${len}`;
            }
        }
        setGaugeProgress(arc, needle, rate);
    });

    root.querySelectorAll('[data-countup]').forEach((el) => {
        const target = Number(el.dataset.countup || 0);
        if (!el.dataset.currentVal) {
            el.dataset.currentVal = '0';
        }
        animateNumber(el, target);
    });
}

function initPopovers() {
    const popovers = new Map();

    document.querySelectorAll('[data-popover-trigger]').forEach((trigger) => {
        const targetId = trigger.getAttribute('data-popover-trigger');
        const panel = targetId ? document.getElementById(targetId) : null;
        if (!panel) return;
        popovers.set(trigger, panel);

        trigger.addEventListener('click', (e) => {
            e.stopPropagation();
            const willOpen = !panel.classList.contains('is-open');
            closeAllPopovers();
            if (willOpen) {
                panel.classList.add('is-open');
                trigger.setAttribute('aria-expanded', 'true');
            }
        });
    });

    function closeAllPopovers() {
        popovers.forEach((panel, trigger) => {
            panel.classList.remove('is-open');
            trigger.setAttribute('aria-expanded', 'false');
        });
    }

    document.addEventListener('click', (e) => {
        let inside = false;
        popovers.forEach((panel, trigger) => {
            if (panel.contains(e.target) || trigger.contains(e.target)) {
                inside = true;
            }
        });
        if (!inside) closeAllPopovers();
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeAllPopovers();
    });

    window.AppUI = window.AppUI || {};
    window.AppUI.closeAllPopovers = closeAllPopovers;
}

function initModals() {
    function openModal(id) {
        const modal = document.getElementById(id);
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('overflow-hidden');
        const firstInput = modal.querySelector('input:not([type="hidden"]), button[data-modal-focus]');
        if (firstInput) {
            setTimeout(() => firstInput.focus(), 80);
        }
    }

    function closeModal(modal) {
        if (!modal) return;
        modal.classList.add('hidden');
        modal.setAttribute('aria-hidden', 'true');
        if (!document.querySelector('[data-modal].is-open, [data-modal]:not(.hidden)')) {
            document.body.classList.remove('overflow-hidden');
        }
    }

    document.querySelectorAll('[data-modal-open]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = btn.getAttribute('data-modal-open');
            if (window.AppUI?.closeAllPopovers) {
                window.AppUI.closeAllPopovers();
            }
            if (target) openModal(target);
        });
    });

    document.querySelectorAll('[data-modal]').forEach((modal) => {
        modal.querySelectorAll('[data-modal-close]').forEach((closer) => {
            closer.addEventListener('click', () => closeModal(modal));
        });

        const backdrop = modal.querySelector('[data-modal-backdrop]');
        if (backdrop) {
            backdrop.addEventListener('click', () => closeModal(modal));
        }

        if (modal.dataset.autoOpen === 'true') {
            openModal(modal.id);
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        document.querySelectorAll('[data-modal]:not(.hidden)').forEach((modal) => closeModal(modal));
    });

    window.AppUI = window.AppUI || {};
    window.AppUI.openModal = openModal;
    window.AppUI.closeModal = closeModal;
}

function initCollapsibles() {
    document.querySelectorAll('[data-collapse-toggle]').forEach((btn) => {
        const targetId = btn.getAttribute('data-collapse-toggle');
        const target = targetId ? document.getElementById(targetId) : null;
        const chevron = btn.querySelector('[data-collapse-chevron]');
        if (!target) return;

        btn.addEventListener('click', () => {
            const collapsed = target.classList.toggle('is-collapsed');
            btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            if (chevron) {
                chevron.classList.toggle('rotate-180', collapsed);
            }
        });
    });
}

function initPasswordToggles() {
    document.querySelectorAll('[data-password-toggle]').forEach((btn) => {
        const inputId = btn.getAttribute('data-password-toggle');
        const input = inputId ? document.getElementById(inputId) : null;
        if (!input) return;

        btn.addEventListener('click', () => {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-pressed', show ? 'true' : 'false');
            const eyeOpen = btn.querySelector('[data-eye-open]');
            const eyeClosed = btn.querySelector('[data-eye-closed]');
            if (eyeOpen && eyeClosed) {
                eyeOpen.classList.toggle('hidden', show);
                eyeClosed.classList.toggle('hidden', !show);
            }
        });
    });
}

function initGlobalSearch() {
    const searchInput = document.querySelector('[data-global-search]');
    const suggestBox = document.getElementById('globalSearchSuggestions');
    if (!searchInput) return;

    document.addEventListener('keydown', (e) => {
        if (e.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName)) {
            e.preventDefault();
            searchInput.focus();
        }
    });

    if (!suggestBox) return;

    const items = Array.from(suggestBox.querySelectorAll('[data-search-item]'));
    const updateFilter = () => {
        const q = searchInput.value.trim().toLowerCase();
        let visibleCount = 0;
        items.forEach((item) => {
            const hay = (item.dataset.searchText || '').toLowerCase();
            const match = q === '' || hay.includes(q);
            item.classList.toggle('hidden', !match);
            if (match) visibleCount += 1;
        });
        suggestBox.classList.toggle('is-open', document.activeElement === searchInput && visibleCount > 0);
    };

    searchInput.addEventListener('focus', updateFilter);
    searchInput.addEventListener('input', updateFilter);
    document.addEventListener('click', (e) => {
        if (!searchInput.contains(e.target) && !suggestBox.contains(e.target)) {
            suggestBox.classList.remove('is-open');
        }
    });
}

function initDashboardInteractive() {
    const root = document.querySelector('[data-dashboard-root]');
    if (!root) return;

    const chart = root.querySelector('[data-monthly-chart]');
    if (chart) {
        const bars = Array.from(chart.querySelectorAll('[data-chart-bar]'));
        const tooltip = chart.querySelector('[data-chart-tooltip]');
        const tooltipLabel = chart.querySelector('[data-chart-tooltip-label]');

        const activateBar = (barBtn) => {
            if (!barBtn) return;
            bars.forEach((btn) => {
                const col = btn.querySelector('[data-bar-fill]');
                const lbl = btn.querySelector('[data-bar-label]');
                const isTarget = btn === barBtn;
                if (col) {
                    col.classList.toggle('bar-active-gradient', isTarget);
                    col.classList.toggle('bar-inactive-gradient', !isTarget);
                }
                if (lbl) {
                    lbl.classList.toggle('font-bold', isTarget);
                    lbl.classList.toggle('text-[#212A3E]', isTarget);
                    lbl.classList.toggle('text-[#394867]', !isTarget);
                }
                btn.setAttribute('aria-pressed', isTarget ? 'true' : 'false');
            });

            if (tooltip && tooltipLabel) {
                const mLabel = barBtn.dataset.barMonth || '';
                const mRate = barBtn.dataset.barRate || '0';
                tooltipLabel.textContent = `${mLabel} • ${mRate}%`;
                const chartRect = chart.getBoundingClientRect();
                const barFill = barBtn.querySelector('[data-bar-fill]') || barBtn;
                const fillRect = barFill.getBoundingClientRect();
                const leftPx = fillRect.left - chartRect.left + fillRect.width / 2;
                const topPx = Math.max(8, fillRect.top - chartRect.top - 40);
                tooltip.style.left = `${leftPx}px`;
                tooltip.style.top = `${topPx}px`;
                tooltip.classList.remove('opacity-0');
            }
        };

        bars.forEach((btn) => {
            btn.addEventListener('click', () => activateBar(btn));
            btn.addEventListener('mouseenter', () => activateBar(btn));
        });

        const initialActive = bars.find((b) => b.dataset.barActive === 'true') || bars[bars.length - 1];
        if (initialActive) {
            requestAnimationFrame(() => activateBar(initialActive));
            window.addEventListener('resize', () => {
                const current = bars.find((b) => b.getAttribute('aria-pressed') === 'true') || initialActive;
                activateBar(current);
            });
        }
    }

    // Period Dropdown Live Switcher
    const periodUrl = root.dataset.dashboardUrl;
    const periodLabelEl = document.querySelector('[data-period-label]');
    const periodOptions = document.querySelectorAll('[data-period-option]');

    periodOptions.forEach((optionBtn) => {
        optionBtn.addEventListener('click', async () => {
            const period = optionBtn.dataset.periodOption;
            if (!period || !periodUrl) return;

            if (window.AppUI?.closeAllPopovers) {
                window.AppUI.closeAllPopovers();
            }

            periodOptions.forEach((btn) => {
                const isSel = btn === optionBtn;
                btn.classList.toggle('bg-[#F1F6F9]', isSel);
                btn.classList.toggle('font-bold', isSel);
                btn.classList.toggle('text-[#212A3E]', isSel);
                const check = btn.querySelector('[data-period-check]');
                if (check) check.classList.toggle('opacity-0', !isSel);
            });

            try {
                const url = new URL(periodUrl, window.location.origin);
                url.searchParams.set('period', period);
                const res = await fetch(url.toString(), {
                    headers: { Accept: 'application/json' },
                });
                if (!res.ok) return;
                const data = await res.json();
                if (!data.success) return;

                if (periodLabelEl && data.period_label) {
                    periodLabelEl.textContent = data.period_label;
                }

                // Update KPI counters & rings dynamically
                const mapping = [
                    ['hadir', data.stats.hadir, data.stats.hadir_pct],
                    ['terlambat', data.stats.terlambat, data.stats.terlambat_pct],
                    ['alpa', data.stats.alpa, data.stats.alpa_pct],
                    ['izin', data.stats.izin, data.stats.verifikasi_pct],
                ];

                mapping.forEach(([key, count, pct]) => {
                    const countEl = root.querySelector(`[data-kpi-value="${key}"]`);
                    const pctEl = root.querySelector(`[data-kpi-pct="${key}"]`);
                    const ringEl = root.querySelector(`[data-kpi-ring="${key}"]`);
                    if (countEl) animateNumber(countEl, count);
                    if (pctEl) animateNumber(pctEl, pct);
                    if (ringEl) setRingProgress(ringEl, pct);
                });

                const gaugeRoot = root.querySelector('[data-gauge-root]');
                if (gaugeRoot && data.gauge) {
                    gaugeRoot.dataset.gaugeRate = String(data.gauge.rate);
                    const rateEl = gaugeRoot.querySelector('[data-gauge-value]');
                    const presentEl = gaugeRoot.querySelector('[data-gauge-present]');
                    const targetEl = gaugeRoot.querySelector('[data-gauge-target]');
                    const arc = gaugeRoot.querySelector('[data-gauge-arc]');
                    const needle = gaugeRoot.querySelector('[data-gauge-needle]');
                    if (rateEl) animateNumber(rateEl, data.gauge.rate);
                    if (presentEl) animateNumber(presentEl, data.gauge.present_count);
                    if (targetEl && data.gauge.target_count !== undefined) targetEl.textContent = String(data.gauge.target_count);
                    setGaugeProgress(arc, needle, data.gauge.rate);
                }

                window.history.replaceState({}, '', url.toString());
            } catch (err) {
                console.warn('Gagal memperbarui periode dashboard:', err);
            }
        });
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initRingsAndGauges();
    initPopovers();
    initModals();
    initCollapsibles();
    initPasswordToggles();
    initGlobalSearch();
    initDashboardInteractive();
});

window.AppUI = Object.assign(window.AppUI || {}, {
    animateNumber,
    setRingProgress,
    setGaugeProgress,
});
