const reportTriggers = document.querySelectorAll('[data-report-departments]');

if (reportTriggers.length) {
    let active = null;
    let closeTimer;

    const close = () => {
        clearTimeout(closeTimer);
        active?.popup.hidePopover();
        active = null;
    };
    const position = () => {
        if (!active) return;
        const { trigger, popup } = active;
        const rect = trigger.getBoundingClientRect();
        const margin = 16;
        const gap = 8;
        popup.style.setProperty('--report-trigger-width', `${rect.width}px`);
        const left = Math.max(margin, Math.min(rect.left, window.innerWidth - popup.offsetWidth - margin));
        const below = rect.bottom + gap;
        const top = below + popup.offsetHeight <= window.innerHeight - margin
            ? below
            : Math.max(margin, rect.top - popup.offsetHeight - gap);
        popup.style.left = `${left}px`;
        popup.style.top = `${top}px`;
    };
    const open = (trigger, popup) => {
        clearTimeout(closeTimer);
        if (active?.trigger === trigger) return;
        close();
        active = { trigger, popup };
        popup.showPopover();
        position();
    };
    const scheduleClose = () => {
        clearTimeout(closeTimer);
        closeTimer = setTimeout(close, 180);
    };

    reportTriggers.forEach((trigger) => {
        const popup = document.getElementById(trigger.dataset.reportDepartments);
        if (!popup) return;
        trigger.addEventListener('pointerenter', (event) => {
            if (event.pointerType !== 'touch') open(trigger, popup);
        });
        trigger.addEventListener('pointerleave', (event) => {
            if (event.pointerType !== 'touch') scheduleClose();
        });
        trigger.addEventListener('focus', () => open(trigger, popup));
        trigger.addEventListener('click', () => open(trigger, popup));
        popup.addEventListener('pointerenter', () => clearTimeout(closeTimer));
        popup.addEventListener('pointerleave', (event) => {
            if (event.pointerType !== 'touch') scheduleClose();
        });
        popup.addEventListener('focusin', () => clearTimeout(closeTimer));
        [trigger, popup].forEach((element) => element.addEventListener('focusout', (event) => {
            if (!popup.contains(event.relatedTarget) && event.relatedTarget !== trigger) scheduleClose();
        }));
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && active) {
            event.preventDefault();
            close();
        }
    });
    document.addEventListener('pointerdown', (event) => {
        if (active && !active.trigger.contains(event.target) && !active.popup.contains(event.target)) close();
    });
    window.addEventListener('resize', position);
    window.addEventListener('scroll', (event) => {
        if (active && event.target !== active.popup) close();
    }, true);
}
