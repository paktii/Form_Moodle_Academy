const dialogTriggers = new WeakMap();
let pdfJsPromise;

const portalTabRoleKey = 'portal.devTabRole';
const portalTabRoleParameter = '_portal_role';
const validPortalTabRoles = ['user', 'officer', 'admin'];

const portalTabRoleMeta = document.querySelector('meta[name="portal-tab-role"]');
const portalTabRoleFromUrl = new URL(window.location.href).searchParams.get(portalTabRoleParameter);
let portalTabRole = validPortalTabRoles.includes(portalTabRoleFromUrl)
    ? portalTabRoleFromUrl
    : (validPortalTabRoles.includes(portalTabRoleMeta?.content)
        ? portalTabRoleMeta.content
        : sessionStorage.getItem(portalTabRoleKey));
if (portalTabRoleMeta && validPortalTabRoles.includes(portalTabRole)) {
    sessionStorage.setItem(portalTabRoleKey, portalTabRole);
}

function addPortalTabRole(url) {
    const scopedUrl = new URL(url, window.location.href);
    if (!portalTabRoleMeta || !validPortalTabRoles.includes(portalTabRole)) return scopedUrl;

    if (scopedUrl.origin === window.location.origin && !scopedUrl.searchParams.has(portalTabRoleParameter)) {
        scopedUrl.searchParams.set(portalTabRoleParameter, portalTabRole);
    }

    return scopedUrl;
}

if (portalTabRoleMeta && validPortalTabRoles.includes(portalTabRole)) {
    const currentUrl = addPortalTabRole(window.location.href);
    window.history.replaceState(window.history.state, '', currentUrl);

    document.querySelectorAll('a[href]').forEach((link) => {
        const scopedUrl = addPortalTabRole(link.href);
        if (scopedUrl.origin === window.location.origin) link.href = scopedUrl;
    });

    document.querySelectorAll('form').forEach((form) => {
        if (new URL(form.action, window.location.href).origin !== window.location.origin) return;

        let roleInput = form.querySelector(`input[name="${portalTabRoleParameter}"]`);
        if (!roleInput) {
            roleInput = document.createElement('input');
            roleInput.type = 'hidden';
            roleInput.name = portalTabRoleParameter;
            form.append(roleInput);
        }
        roleInput.value = portalTabRole;
    });
}

const requesterShell = document.querySelector('[data-requester-shell]');
const requesterSidebarToggle = requesterShell?.querySelector('[data-requester-sidebar-toggle]');
const requesterSidebarCloseButtons = requesterShell?.querySelectorAll('[data-requester-sidebar-close]') ?? [];
const requesterSidebarGroups = requesterShell?.querySelectorAll('[data-requester-sidebar-group]') ?? [];
const requesterSidebarGroupAnimations = new WeakMap();

function setRequesterSidebarGroup(group, expanded, animate = false) {
    const toggle = group.querySelector('[data-requester-sidebar-group-toggle]');
    const panel = group.querySelector('[data-requester-sidebar-group-panel]');
    if (!toggle || !panel) return;

    const previousAnimation = requesterSidebarGroupAnimations.get(group);
    const wasHidden = panel.getAttribute('aria-hidden') === 'true';
    const currentHeight = wasHidden ? 0 : panel.getBoundingClientRect().height;
    const currentOpacity = wasHidden ? 0 : Number.parseFloat(getComputedStyle(panel).opacity) || 1;
    previousAnimation?.cancel();
    requesterSidebarGroupAnimations.delete(group);

    group.classList.toggle('is-expanded', expanded);
    toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
    panel.inert = !expanded;

    if (!animate) {
        panel.setAttribute('aria-hidden', expanded ? 'false' : 'true');
        panel.style.removeProperty('height');
        panel.style.removeProperty('opacity');
        panel.style.removeProperty('overflow');
        return;
    }

    if (expanded) {
        panel.setAttribute('aria-hidden', 'false');
        const expandedHeight = panel.scrollHeight;
        const animation = panel.animate(
            [
                { height: `${currentHeight}px`, opacity: currentOpacity },
                { height: `${expandedHeight}px`, opacity: 1 },
            ],
            { duration: 600, easing: 'cubic-bezier(0.4, 0, 0.2, 1)' },
        );
        requesterSidebarGroupAnimations.set(group, animation);
        animation.addEventListener('finish', () => {
            if (requesterSidebarGroupAnimations.get(group) !== animation) return;
            requesterSidebarGroupAnimations.delete(group);
            panel.style.removeProperty('height');
            panel.style.removeProperty('opacity');
            panel.style.removeProperty('overflow');
        }, { once: true });
        return;
    }

    panel.setAttribute('aria-hidden', 'false');
    const animation = panel.animate(
        [
            { height: `${currentHeight}px`, opacity: currentOpacity },
            { height: '0px', opacity: 0 },
        ],
        { duration: 600, easing: 'cubic-bezier(0.4, 0, 0.2, 1)' },
    );
    requesterSidebarGroupAnimations.set(group, animation);
    animation.addEventListener('finish', () => {
        if (requesterSidebarGroupAnimations.get(group) !== animation) return;
        requesterSidebarGroupAnimations.delete(group);
        panel.setAttribute('aria-hidden', 'true');
        panel.style.removeProperty('height');
        panel.style.removeProperty('opacity');
        panel.style.removeProperty('overflow');
    }, { once: true });
}

requesterSidebarGroups.forEach((group) => {
    const toggle = group.querySelector('[data-requester-sidebar-group-toggle]');
    toggle?.addEventListener('click', () => {
        const shouldExpand = toggle.getAttribute('aria-expanded') !== 'true';
        setRequesterSidebarGroup(group, shouldExpand, true);
    });
});

function setRequesterSidebar(open) {
    if (!requesterShell || !requesterSidebarToggle) return;

    requesterShell.classList.toggle('is-sidebar-open', open);
    requesterSidebarToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    document.documentElement.classList.toggle('has-requester-sidebar', open);

    if (open) {
        requesterShell.querySelector('.requester-sidebar__close')?.focus();
    }
}

requesterSidebarToggle?.addEventListener('click', () => {
    setRequesterSidebar(!requesterShell.classList.contains('is-sidebar-open'));
});

requesterSidebarCloseButtons.forEach((button) => {
    button.addEventListener('click', () => {
        setRequesterSidebar(false);
        requesterSidebarToggle?.focus();
    });
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && requesterShell?.classList.contains('is-sidebar-open')) {
        setRequesterSidebar(false);
        requesterSidebarToggle?.focus();
    }
});

function loadPdfJs() {
    if (!pdfJsPromise) {
        pdfJsPromise = Promise.all([
            import('pdfjs-dist'),
            import('pdfjs-dist/build/pdf.worker.min.mjs?url'),
        ]).then(([pdfJs, worker]) => {
            pdfJs.GlobalWorkerOptions.workerSrc = worker.default;
            return pdfJs;
        });
    }

    return pdfJsPromise;
}

async function renderPdfPreview(dialog) {
    const viewer = dialog.querySelector('[data-pdf-preview]');
    if (!viewer || viewer.dataset.pdfState === 'loading') return;

    viewer.dataset.pdfState = 'loading';
    viewer.setAttribute('aria-busy', 'true');

    try {
        const previewUrl = addPortalTabRole(viewer.dataset.pdfUrl);
        previewUrl.searchParams.set('_preview', Date.now().toString());
        const [pdfJs, response] = await Promise.all([
            loadPdfJs(),
            fetch(previewUrl, {
                credentials: 'same-origin',
                cache: 'no-store',
            }),
        ]);
        if (!response.ok) throw new Error(`PDF preview failed with status ${response.status}`);

        const pdf = await pdfJs.getDocument({ data: await response.arrayBuffer() }).promise;
        const pages = document.createDocumentFragment();

        for (let pageNumber = 1; pageNumber <= pdf.numPages; pageNumber += 1) {
            const page = await pdf.getPage(pageNumber);
            const viewport = page.getViewport({ scale: 2 });
            const canvas = document.createElement('canvas');
            const context = canvas.getContext('2d');
            canvas.className = 'pdf-preview-page';
            canvas.width = Math.ceil(viewport.width);
            canvas.height = Math.ceil(viewport.height);
            canvas.setAttribute('aria-label', `หน้า ${pageNumber} จาก ${pdf.numPages}`);
            await page.render({ canvasContext: context, viewport }).promise;
            pages.append(canvas);
        }

        viewer.replaceChildren(pages);
        viewer.dataset.pdfState = 'ready';
    } catch {
        const message = document.createElement('p');
        message.className = 'pdf-preview-status';
        message.textContent = 'ไม่สามารถแสดงตัวอย่างเอกสารได้ กรุณาลองใหม่อีกครั้ง';
        viewer.replaceChildren(message);
        viewer.dataset.pdfState = 'error';
    } finally {
        viewer.removeAttribute('aria-busy');
    }
}

function openDialog(id, trigger) {
    const dialog = document.getElementById(id);
    if (!(dialog instanceof HTMLDialogElement) || dialog.open) return;
    dialogTriggers.set(dialog, trigger ?? document.activeElement);
    dialog.showModal();
    document.documentElement.classList.add('has-open-dialog');
    const nativePdfPreview = dialog.querySelector('[data-native-pdf-preview]');
    if (nativePdfPreview) {
        const previewUrl = addPortalTabRole(nativePdfPreview.dataset.pdfUrl);
        previewUrl.searchParams.set('_preview', Date.now().toString());
        nativePdfPreview.src = previewUrl.toString();
    }
    renderPdfPreview(dialog);
}

function updateDropzoneFile(input, event) {
    const zone = input.closest('[data-dropzone]');
    const filename = zone?.querySelector('[data-file-name]');
    if (!zone || !filename) return;

    const file = input.files[0];
    input.setCustomValidity('');
    if (!file || event?.detail?.source === 'signature-pad') {
        filename.innerHTML = '';
        zone.classList.remove('has-file');
        return;
    }

    const allowed = input.accept.split(',').map((extension) => extension.trim());
    if (!allowed.some((extension) => file.name.toLowerCase().endsWith(extension))) {
        input.setCustomValidity('ประเภทไฟล์ไม่ถูกต้อง กรุณาเลือกไฟล์ที่รองรับ');
    } else if (file.size > 10 * 1024 * 1024) {
        input.setCustomValidity('ไฟล์ต้องมีขนาดไม่เกิน 10 MB');
    }

    const text = input.validationMessage || `${file.name} (${(file.size / 1024 / 1024).toFixed(2)} MB)`;
    const iconUrl = '/img/icons/file-text.svg';
    filename.innerHTML = `
        <img src="${iconUrl}" alt="" class="portal-icon file-upload__file-icon">
        <span class="file-upload__file-row">
            <span class="file-upload__filename-text">${text}</span>
            <button type="button" class="file-upload__remove" aria-label="ยกเลิกการเลือกไฟล์">×</button>
        </span>
    `;
    zone.classList.add('has-file');
}

document.addEventListener('change', (event) => {
    const input = event.target.closest('[data-dropzone] input[type="file"]');
    if (input) updateDropzoneFile(input, event);
});

function resetCourseIdDialog(dialog) {
    const form = dialog.querySelector('form[id^="course-id-form-"]');
    if (!form) return;

    form.reset();
    const step1 = form.querySelector('[id^="course-id-step1-"]');
    const step2 = form.querySelector('[id^="course-id-step2-"]');
    if (step1) step1.hidden = false;
    if (step2) step2.hidden = true;
}

document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-open-dialog]');
    if (opener) {
        event.preventDefault();
        openDialog(opener.dataset.openDialog, opener);
    }
    const closer = event.target.closest('[data-close-dialog]');
    if (closer) closer.closest('dialog')?.close();
});

document.querySelector('[data-finish-request]')?.addEventListener('click', (event) => {
    const form = document.getElementById('course-form');
    const deanValue = form?.querySelector('input[name="dean_pers_id"]');
    const deanInput = deanValue
        ?.closest('[data-searchable-select]')
        ?.querySelector('[data-searchable-select-input]');

    if (deanValue && deanValue.value === '' && deanInput) {
        deanInput.setCustomValidity('กรุณาเลือกหัวหน้าส่วนงาน คณบดี หรือผู้อำนวยการ');
        deanInput.reportValidity();
        deanInput.focus();
        return;
    }

    if (form && !form.checkValidity()) {
        form.reportValidity();
        return;
    }

    if (form) delete form.dataset.submitting;
    openDialog('finish-dialog', event.currentTarget);
});

document.querySelectorAll('dialog').forEach((dialog) => {
    dialog.addEventListener('close', () => {
        resetCourseIdDialog(dialog);
        if (!document.querySelector('dialog[open]')) {
            document.documentElement.classList.remove('has-open-dialog');
        }
        dialogTriggers.get(dialog)?.focus();
    });
    if (dialog.hasAttribute('data-auto-open')) openDialog(dialog.id);
});

const portalActionResultDialog = document.getElementById('portal-action-result-dialog');
if (portalActionResultDialog) {
    const resultTitle = portalActionResultDialog.querySelector('.modal-heading h2');
    const resultContent = portalActionResultDialog.querySelector('[data-portal-action-result-content]');
    const resultIcon = portalActionResultDialog.querySelector('[data-portal-action-result-icon]');
    const resultMessage = portalActionResultDialog.querySelector('[data-portal-action-result-message]');
    let pendingRedirectUrl = null;
    let pendingReload = false;

    function showPortalActionResult(title, message, trigger, successful) {
        pendingRedirectUrl = null;
        pendingReload = false;
        portalActionResultDialog.classList.toggle('portal-modal--success', successful);
        if (resultTitle) resultTitle.textContent = title;
        if (resultContent) resultContent.className = successful ? 'success-message' : 'confirmation-message';
        if (resultIcon) resultIcon.hidden = !successful;
        if (resultMessage) {
            resultMessage.textContent = message;
            resultMessage.style.whiteSpace = 'pre-line';
        }
        openDialog('portal-action-result-dialog', trigger);
    }

    document.addEventListener('submit', async (event) => {
        const form = event.target.closest('form[data-portal-ajax-action]');
        if (!form || event.defaultPrevented) return;

        event.preventDefault();
        if (!form.reportValidity()) return;

        const submissionDialog = event.submitter?.closest('dialog') || form.closest('dialog');
        const controls = new Set([
            ...form.querySelectorAll('button'),
            ...(event.submitter ? [event.submitter] : []),
        ]);
        controls.forEach((control) => { control.disabled = true; });
        form.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(addPortalTabRole(form.action), {
                method: form.method,
                body: new FormData(form),
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const payload = await response.json().catch(() => ({}));

            if (!response.ok) {
                const validationMessage = Object.values(payload.errors || {}).flat()[0];
                const fallbackMessage = response.status === 419
                    ? 'เซสชันหมดอายุ กรุณารีเฟรชหน้าและเข้าสู่ระบบอีกครั้ง'
                    : 'ไม่สามารถดำเนินการได้ กรุณาลองใหม่อีกครั้ง';
                throw new Error(validationMessage || payload.message || fallbackMessage);
            }

            submissionDialog?.close();
            showPortalActionResult(
                'ดำเนินการสำเร็จ',
                payload.message || 'บันทึกข้อมูลเรียบร้อยแล้ว',
                event.submitter,
                true,
            );
            const removeAfterSuccess = form.hasAttribute('data-remove-after-success');
            if (removeAfterSuccess) {
                const rosterSection = form.closest('.student-roster');
                const rosterDescription = rosterSection?.querySelector('.student-roster__heading p');
                const rosterStatus = rosterSection?.querySelector('.roster-status');
                if (rosterDescription) rosterDescription.textContent = 'แนบรายชื่อแล้วและรอเจ้าหน้าที่รับทราบ';
                if (rosterStatus) {
                    rosterStatus.className = 'roster-status roster-status--pending';
                    rosterStatus.textContent = 'รอรับทราบ';
                }
                form.remove();
                submissionDialog?.remove();
            }
            const successRedirectUrl = payload.redirect_url || form.dataset.successRedirect;
            pendingReload = removeAfterSuccess || form.hasAttribute('data-reload-after-success');
            pendingRedirectUrl = !pendingReload && successRedirectUrl
                ? addPortalTabRole(successRedirectUrl).toString()
                : null;
        } catch (error) {
            showPortalActionResult(
                'ไม่สามารถดำเนินการได้',
                error instanceof Error ? error.message : 'ไม่สามารถดำเนินการได้ กรุณาลองใหม่อีกครั้ง',
                event.submitter,
                false,
            );
        } finally {
            controls.forEach((control) => {
                if (control.isConnected) control.disabled = false;
            });
            form.removeAttribute('aria-busy');
        }
    });

    portalActionResultDialog.addEventListener('click', (event) => {
        const closer = event.target.closest('[data-close-dialog]');
        if (!closer || (!pendingRedirectUrl && !pendingReload)) return;

        event.preventDefault();
        event.stopPropagation();
        if (pendingReload) {
            pendingReload = false;
            window.location.reload();
            return;
        }
        const redirectUrl = pendingRedirectUrl;
        pendingRedirectUrl = null;
        window.location.replace(redirectUrl);
    });

    portalActionResultDialog.addEventListener('close', () => {
        if (pendingReload) {
            pendingReload = false;
            window.location.reload();
            return;
        }
        if (!pendingRedirectUrl) return;
        const redirectUrl = pendingRedirectUrl;
        pendingRedirectUrl = null;
        window.location.replace(redirectUrl);
    });
}

document.addEventListener('click', (event) => {
    const rosterConfirmButton = event.target.closest('[data-roster-confirm]');
    if (rosterConfirmButton) {
        event.preventDefault();
        const requestId = rosterConfirmButton.dataset.rosterConfirm;
        const input = document.getElementById(`student-roster-file-${requestId}`);
        if (!input?.files.length) {
            input?.setCustomValidity('กรุณาเลือกไฟล์รายชื่อผู้เรียน');
            input?.reportValidity();
            return;
        }
        if (!input.checkValidity()) {
            input.reportValidity();
            return;
        }

        input.setCustomValidity('');
        openDialog(rosterConfirmButton.dataset.confirmDialog, rosterConfirmButton);
        return;
    }

    const courseIdNext = event.target.closest('[data-course-id-next]');
    if (courseIdNext) {
        const requestId = courseIdNext.dataset.courseIdNext;
        const input = document.getElementById(`course-id-${requestId}`);
        if (!input?.form?.reportValidity()) {
            return;
        }
        const step1 = document.getElementById(`course-id-step1-${requestId}`);
        const step2 = document.getElementById(`course-id-step2-${requestId}`);
        step2.querySelector('[data-course-id-preview]').textContent = input.value;
        step1.hidden = true;
        step2.hidden = false;
        return;
    }

    const courseIdBack = event.target.closest('[data-course-id-back]');
    if (courseIdBack) {
        const requestId = courseIdBack.dataset.courseIdBack;
        document.getElementById(`course-id-step1-${requestId}`).hidden = false;
        document.getElementById(`course-id-step2-${requestId}`).hidden = true;
        document.getElementById(`course-id-${requestId}`)?.focus();
        return;
    }

    const courseIdCancel = event.target.closest('[data-course-id-cancel]');
    if (courseIdCancel) {
        const requestId = courseIdCancel.dataset.courseIdCancel;
        document.getElementById(`course-id-step1-${requestId}`).hidden = true;
        document.getElementById(`course-id-step2-${requestId}`).hidden = true;
        document.getElementById(`course-id-step3-${requestId}`).hidden = false;
        return;
    }

    const courseIdCancelBack = event.target.closest('[data-course-id-cancel-back]');
    if (courseIdCancelBack) {
        const requestId = courseIdCancelBack.dataset.courseIdCancelBack;
        document.getElementById(`course-id-step1-${requestId}`).hidden = false;
        document.getElementById(`course-id-step3-${requestId}`).hidden = true;
        document.getElementById(`course-id-${requestId}`)?.focus();
        return;
    }

    const courseIdCancelConfirm = event.target.closest('[data-course-id-cancel-confirm]');
    if (courseIdCancelConfirm) {
        const requestId = courseIdCancelConfirm.dataset.courseIdCancelConfirm;
        const input = document.getElementById(`course-id-${requestId}`);
        if (input) input.value = '';
        const executionDetail = document.getElementById(`course-execution-detail-${requestId}`);
        if (executionDetail) executionDetail.value = '';
        document.getElementById(`course-id-step1-${requestId}`).hidden = false;
        document.getElementById(`course-id-step3-${requestId}`).hidden = true;
        document.getElementById(`course-id-${requestId}`)?.focus();
        document.getElementById(`course-${requestId}`)?.close();
    }
});

document.querySelector('[data-review-submit]')?.addEventListener('click', (event) => {
    const choice = document.querySelector('input[name="review_choice"]:checked')?.value;
    openDialog(choice === 'reject' ? 'officer-reject-dialog' : 'review-dialog', event.currentTarget);
});

document.querySelectorAll('input[name="review_choice"]').forEach((input) => {
    input.addEventListener('change', () => {
        const btn = document.querySelector('[data-review-submit]');
        if (btn) {
            btn.disabled = false;
            btn.textContent = input.value === 'reject'
                ? 'ไม่อนุมัติ' : 'อนุมัติ';
        }
    });
});

const officerApprovalDialog = document.getElementById('review-dialog');
if (officerApprovalDialog) {
    const form = officerApprovalDialog.querySelector('[data-officer-approval-form]');
    const entry = officerApprovalDialog.querySelector('[data-officer-approval-entry]');
    const confirmStep = officerApprovalDialog.querySelector('[data-officer-approval-confirm]');
    const confirmMessage = officerApprovalDialog.querySelector('[data-officer-approval-confirm-message]');
    const confirmAction = officerApprovalDialog.querySelector('[data-officer-approval-confirm-action]');
    const confirmBack = officerApprovalDialog.querySelector('[data-officer-approval-confirm-back]');
    const sendButton = officerApprovalDialog.querySelector('[data-officer-approval-send]');
    const cancelButton = officerApprovalDialog.querySelector('[data-officer-approval-cancel]');
    const closeButton = officerApprovalDialog.querySelector('.modal-close');
    const executionDetail = officerApprovalDialog.querySelector('[data-officer-execution-detail]');
    const heading = officerApprovalDialog.querySelector('.modal-heading h2');
    let confirmationMode = null;

    function resetOfficerApprovalForm() {
        if (!form) return;

        form.reset();
        form.querySelectorAll('input:not([type="hidden"]), textarea, select').forEach((control) => {
            if (control instanceof HTMLInputElement && ['checkbox', 'radio'].includes(control.type)) {
                control.checked = false;
            } else if (control instanceof HTMLSelectElement) {
                control.selectedIndex = 0;
            } else {
                control.value = '';
            }
            control.setCustomValidity('');
            control.classList.remove('form-field--error');
        });
        form.querySelectorAll('.field-error').forEach((message) => { message.hidden = true; });
        form.querySelectorAll('[data-dropzone] input[type="file"]').forEach((input) => {
            updateDropzoneFile(input);
        });
    }

    function showOfficerApprovalEntry() {
        confirmationMode = null;
        if (heading) heading.textContent = 'ยืนยันอนุมัติคำร้อง';
        if (entry) entry.hidden = false;
        if (confirmStep) confirmStep.hidden = true;
    }

    function showOfficerApprovalConfirmation(mode) {
        confirmationMode = mode;
        if (heading) heading.textContent = mode === 'submit' ? 'ยืนยันอนุมัติคำร้อง' : 'ยืนยันการยกเลิก';
        if (entry) entry.hidden = true;
        if (confirmStep) confirmStep.hidden = false;
        if (confirmMessage) {
            confirmMessage.textContent = mode === 'submit'
                ? (executionDetail
                    ? 'ระบบจะบันทึกข้อมูลการดำเนินการโดยใช้ชื่อจากบัญชีที่เข้าสู่ระบบ และแจ้งผู้ยื่นคำร้อง\nคุณต้องการยืนยันอนุมัติใช่หรือไม่?'
                    : 'ระบบจะบันทึกผลอนุมัติโดยใช้ชื่อจากบัญชีที่เข้าสู่ระบบ\nคุณต้องการยืนยันอนุมัติใช่หรือไม่?')
                : 'คุณต้องการยกเลิกการอนุมัติใช่หรือไม่? ข้อมูลที่กรอกไว้จะถูกล้างทั้งหมด';
        }
        if (confirmAction) {
            confirmAction.textContent = mode === 'submit'
                ? 'ยืนยันอนุมัติ'
                : 'ยืนยันยกเลิก';
            confirmAction.className = 'portal-button';
        }
        confirmAction?.focus();
    }

    sendButton?.addEventListener('click', () => {
        if (!form?.reportValidity()) return;
        showOfficerApprovalConfirmation('submit');
    });

    cancelButton?.addEventListener('click', () => showOfficerApprovalConfirmation('cancel'));
    closeButton?.addEventListener('click', (event) => {
        event.preventDefault();
        event.stopPropagation();
        showOfficerApprovalConfirmation('cancel');
    });
    confirmBack?.addEventListener('click', showOfficerApprovalEntry);
    confirmAction?.addEventListener('click', () => {
        if (confirmationMode === 'submit') {
            form?.requestSubmit();
            return;
        }
        if (confirmationMode !== 'cancel') return;
        resetOfficerApprovalForm();
        showOfficerApprovalEntry();
        officerApprovalDialog.close();
    });
    officerApprovalDialog.addEventListener('close', showOfficerApprovalEntry);
}

const editResultDialog = document.getElementById('edit-result-dialog');
if (editResultDialog) {
    const form = editResultDialog.querySelector('[data-edit-result-form]');
    const entry = editResultDialog.querySelector('[data-edit-result-entry]');
    const confirmStep = editResultDialog.querySelector('[data-edit-result-confirm]');
    const confirmMessage = editResultDialog.querySelector('[data-edit-result-confirm-message]');
    const confirmAction = editResultDialog.querySelector('[data-edit-result-confirm-action]');
    const confirmBack = editResultDialog.querySelector('[data-edit-result-confirm-back]');
    const saveButton = editResultDialog.querySelector('[data-edit-result-save]');
    const cancelButton = editResultDialog.querySelector('[data-edit-result-cancel]');
    const closeButton = editResultDialog.querySelector('.modal-close');
    const heading = editResultDialog.querySelector('.modal-heading h2');
    let confirmationMode = null;

    function showEditResultEntry() {
        confirmationMode = null;
        if (heading) heading.textContent = 'แก้ไขผลการดำเนินการ';
        if (entry) entry.hidden = false;
        if (confirmStep) confirmStep.hidden = true;
    }

    function showEditResultConfirmation(mode) {
        confirmationMode = mode;
        if (heading) heading.textContent = mode === 'submit'
            ? 'ยืนยันการบันทึกการแก้ไข'
            : 'ยืนยันการยกเลิก';
        if (entry) entry.hidden = true;
        if (confirmStep) confirmStep.hidden = false;
        if (confirmMessage) {
            confirmMessage.textContent = mode === 'submit'
                ? 'คุณต้องการบันทึกการแก้ไขผลการดำเนินการใช่หรือไม่?'
                : 'คุณต้องการยกเลิกการแก้ไขใช่หรือไม่? ข้อมูลที่แก้ไขจะไม่ถูกบันทึก';
        }
        if (confirmAction) {
            confirmAction.textContent = mode === 'submit'
                ? 'ยืนยันบันทึกการแก้ไข'
                : 'ยืนยันยกเลิก';
        }
        confirmAction?.focus();
    }

    saveButton?.addEventListener('click', () => {
        if (!form?.reportValidity()) return;
        showEditResultConfirmation('submit');
    });

    cancelButton?.addEventListener('click', () => showEditResultConfirmation('cancel'));
    closeButton?.addEventListener('click', (event) => {
        event.preventDefault();
        event.stopPropagation();
        showEditResultConfirmation('cancel');
    });
    confirmBack?.addEventListener('click', showEditResultEntry);
    confirmAction?.addEventListener('click', () => {
        if (confirmationMode === 'submit') {
            form?.requestSubmit();
            return;
        }
        if (confirmationMode !== 'cancel') return;
        form?.reset();
        showEditResultEntry();
        editResultDialog.close();
    });
    editResultDialog.addEventListener('cancel', (event) => {
        event.preventDefault();
        if (confirmationMode) {
            showEditResultEntry();
            return;
        }
        showEditResultConfirmation('cancel');
    });
    editResultDialog.addEventListener('close', showEditResultEntry);
}

document.querySelectorAll('[data-conditional]').forEach((conditional) => {
    const controls = conditional.matches('input, select, textarea')
        ? [conditional]
        : [...conditional.querySelectorAll('input, select, textarea')];
    const radios = document.querySelectorAll(`input[name="${conditional.dataset.conditional}"]`);
    const itemModes = conditional.hasAttribute('data-conditional-single-item')
        ? [...document.querySelectorAll('input[name="item_mode"]')]
        : [];
    function update() {
        const selected = [...radios].find((radio) => radio.checked)?.value;
        const modeAllowsField = !itemModes.length || itemModes.some((radio) => radio.checked && radio.value === 'SINGLE');
        conditional.hidden = !modeAllowsField || selected !== conditional.dataset.when;
        controls.forEach((control) => {
            control.required = !conditional.hidden && !conditional.hasAttribute('data-conditional-optional');
            control.disabled = conditional.hidden;
        });
    }
    radios.forEach((radio) => radio.addEventListener('change', update));
    itemModes.forEach((radio) => radio.addEventListener('change', update));
    update();
});

document.querySelectorAll('[data-emeeting-current-contact]').forEach((section) => {
    const controls = [...section.querySelectorAll('input, select, textarea')];
    const requiredIndicators = [...section.querySelectorAll('[data-required-indicator]')];
    const actionTypeRadios = [...document.querySelectorAll('input[name="action_type"]')];
    function update() {
        const isChangeContact = actionTypeRadios.some((radio) => radio.checked && radio.value === 'CHANGE_CONTACT');
        controls.forEach((control) => {
            control.required = isChangeContact;
            control.disabled = !isChangeContact;
            if (!isChangeContact) control.value = '';
        });
        if (!isChangeContact) {
            section.querySelectorAll('[data-admin-person-menu]').forEach((menu) => { menu.hidden = true; });
            section.querySelectorAll('[data-admin-person-input]').forEach((input) => input.setAttribute('aria-expanded', 'false'));
            section.style.setProperty('--admin-person-menu-space', '0px');
        }
        requiredIndicators.forEach((indicator) => {
            indicator.hidden = !isChangeContact;
        });
    }
    actionTypeRadios.forEach((radio) => radio.addEventListener('change', update));
    update();
});

const websitePeriod = document.querySelector('[data-website-period]');
if (websitePeriod) {
    const updateWebsitePeriod = () => {
        const scope = document.querySelector('input[name="site_scope_type"]:checked')?.value;
        const isTemporary = scope === 'PROJECT' || scope === 'CONFERENCE';
        websitePeriod.hidden = !isTemporary;
        websitePeriod.querySelectorAll('input').forEach((input) => {
            input.required = isTemporary;
            input.disabled = !isTemporary;
        });
    };
    document.querySelectorAll('input[name="site_scope_type"]').forEach((radio) => radio.addEventListener('change', updateWebsitePeriod));
    updateWebsitePeriod();
}

const networkItemModeControls = document.querySelectorAll('[name="item_mode"]');
const networkSingleItemFields = document.querySelectorAll('[data-network-single-item-field]');
if (networkItemModeControls.length && networkSingleItemFields.length) {
    const updateNetworkSingleItemFields = () => {
        const selectedMode = [...networkItemModeControls].find((control) => control.type !== 'radio' || control.checked)?.value;
        const isSingleItem = selectedMode === 'SINGLE';
        networkSingleItemFields.forEach((field) => {
            field.querySelectorAll('[data-conditional]').forEach((conditional) => {
                const selectedValue = field.querySelector(`input[name="${conditional.dataset.conditional}"]:checked`)?.value;
                conditional.hidden = !isSingleItem || selectedValue !== conditional.dataset.when;
            });
            const inputs = field.querySelectorAll('input, select, textarea');
            if (!inputs.length) return;
            inputs.forEach((input) => {
                const hiddenConditional = input.closest('[data-conditional][hidden]');
                input.disabled = !isSingleItem || Boolean(hiddenConditional);
                input.required = isSingleItem && !hiddenConditional && !field.hasAttribute('data-network-single-item-optional');
            });
            const requiredIndicator = field.querySelector('[data-required-indicator]');
            if (requiredIndicator) requiredIndicator.hidden = !isSingleItem || field.hasAttribute('data-network-single-item-optional');
        });
    };
    networkItemModeControls.forEach((control) => control.addEventListener('change', updateNetworkSingleItemFields));
    updateNetworkSingleItemFields();
}

const groupMailChangeTypeField = document.querySelector('[data-group-mail-change-type]');
const groupMailChangeSections = [...document.querySelectorAll('[data-group-mail-change-section]')];
if (groupMailChangeTypeField && groupMailChangeSections.length) {
    const groupMailChangeTypeControls = [...groupMailChangeTypeField.querySelectorAll('input[name="change_types[]"]')];
    const updateGroupMailChangeFields = () => {
        const selectedChangeTypes = groupMailChangeTypeControls.filter((control) => control.checked).map((control) => control.value);
        groupMailChangeTypeControls.forEach((control, index) => {
            control.required = selectedChangeTypes.length === 0 && index === 0;
        });

        let visibleSectionIndex = 0;
        groupMailChangeSections.forEach((section) => {
            const isSelected = selectedChangeTypes.includes(section.dataset.groupMailChangeSection);
            section.hidden = !isSelected;
            section.classList.toggle('group-mail-change-section--divided', isSelected && visibleSectionIndex > 0);
            section.querySelectorAll('input').forEach((input) => {
                input.disabled = !isSelected;
                input.required = isSelected;
                if (!isSelected) input.value = '';
            });
            if (isSelected) visibleSectionIndex += 1;
        });
    };

    groupMailChangeTypeControls.forEach((control) => control.addEventListener('change', updateGroupMailChangeFields));
    updateGroupMailChangeFields();
}

const networkServiceStart = document.querySelector('[data-network-start-date]');
const networkServiceEnd = document.querySelector('[data-network-end-date]');
if (networkServiceStart && networkServiceEnd) {
    const nextDate = (value) => {
        const [year, month, day] = value.split('-').map(Number);
        const date = new Date(year, month - 1, day + 1);
        const pad = (part) => String(part).padStart(2, '0');

        return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
    };
    const updateNetworkServiceEnd = () => {
        const minimumEnd = nextDate(networkServiceStart.value || networkServiceStart.min);
        networkServiceEnd.min = minimumEnd;
        networkServiceEnd.setCustomValidity(
            networkServiceEnd.value && networkServiceEnd.value < minimumEnd
                ? 'วันที่สิ้นสุดต้องเป็นหลังจากวันที่เริ่มใช้งาน'
                : '',
        );
    };

    networkServiceStart.addEventListener('change', updateNetworkServiceEnd);
    networkServiceEnd.addEventListener('change', updateNetworkServiceEnd);
    updateNetworkServiceEnd();
}

const activityDetails = document.querySelector('[data-activity-details]');
if (activityDetails) {
    const learningOptions = document.querySelectorAll('input[name="learning"]');
    const activityInputs = activityDetails.querySelectorAll('input');
    function updateActivityDetails() {
        const selected = [...learningOptions].find((radio) => radio.checked)?.value;
        const isPhaseBased = selected === 'เปิดแบบตามวงรอบ (Phase/Batch-based)';
        const isEventBased = selected === 'แบบเปิดตามกรอบระยะเวลาของโครงการ (Event / Project-based)';
        activityInputs.forEach((input) => {
            if (isEventBased) input.value = '';
            input.required = isPhaseBased;
            input.disabled = !isPhaseBased;
            const requiredIndicator = input.closest('.form-label')?.querySelector('[data-required-indicator]');
            if (requiredIndicator) requiredIndicator.hidden = !isPhaseBased;
        });
    }
    learningOptions.forEach((radio) => radio.addEventListener('change', updateActivityDetails));
    updateActivityDetails();
}

document.querySelectorAll('[data-searchable-select]').forEach((field) => {
    const input = field.querySelector('[data-searchable-select-input]');
    const value = field.querySelector('[data-searchable-select-value]');
    const menu = field.querySelector('[data-searchable-select-menu]');
    const empty = field.querySelector('[data-searchable-select-empty]');
    const arrow = field.querySelector('[data-searchable-select-arrow]');
    const clear = field.querySelector('[data-searchable-select-clear]');
    const options = [...field.querySelectorAll('[data-searchable-select-option]')];
    const showAllOnFocus = field.hasAttribute('data-searchable-select-show-all-on-focus');
    const dependencyName = field.dataset.searchableSelectDependsOn;
    const dependencyValue = dependencyName
        ? [...document.querySelectorAll('[data-searchable-select-value]')].find((candidate) => candidate.name === dependencyName)
        : null;
    const defaultPlaceholder = input.dataset.defaultPlaceholder || input.placeholder;
    const dependencyPlaceholder = input.dataset.dependencyPlaceholder || defaultPlaceholder;
    let activeIndex = -1;

    function setValue(nextValue) {
        if (value.value === nextValue) return;
        value.value = nextValue;
        value.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function matchesDependency(option) {
        return !dependencyValue
            || (dependencyValue.value !== '' && option.dataset.parentValue === dependencyValue.value);
    }

    function visibleOptions() {
        return options.filter((option) => !option.hidden);
    }

    function updateControls() {
        const hasText = input.value.trim() !== '';
        arrow.hidden = hasText || input.readOnly;
        clear.hidden = !hasText || input.readOnly;
    }

    function openMenu() {
        if (input.disabled) return;
        menu.hidden = false;
        input.setAttribute('aria-expanded', 'true');
    }

    function closeMenu() {
        menu.hidden = true;
        input.setAttribute('aria-expanded', 'false');
        setActive(-1);
    }

    function setActive(index) {
        const visible = visibleOptions();
        activeIndex = index;
        options.forEach((option) => option.classList.remove('is-active'));
        if (visible[index]) {
            visible[index].classList.add('is-active');
            visible[index].scrollIntoView({ block: 'nearest' });
            input.setAttribute('aria-activedescendant', `${input.id}-option-${visible[index].dataset.value}`);
        } else {
            input.removeAttribute('aria-activedescendant');
        }
    }

    function selectOption(option) {
        input.value = option.textContent.trim();
        setValue(option.dataset.value);
        options.forEach((item) => item.setAttribute('aria-selected', item === option ? 'true' : 'false'));
        input.setCustomValidity('');
        updateControls();
        input.focus();
        closeMenu();
    }

    function filterOptions() {
        const search = input.value.trim().toLocaleLowerCase('th');
        let resultCount = 0;
        let selected = null;
        options.forEach((option) => {
            const label = option.textContent.trim().toLocaleLowerCase('th');
            option.hidden = !matchesDependency(option) || (search !== '' && !label.includes(search));
            if (!option.hidden) resultCount += 1;
            if (!option.hidden && label === search) selected = option;
        });
        setValue(selected?.dataset.value ?? '');
        options.forEach((option) => option.setAttribute('aria-selected', option === selected ? 'true' : 'false'));
        input.setCustomValidity(input.value && !selected ? 'กรุณาเลือกหน่วยงานจากรายการ' : '');
        empty.hidden = resultCount !== 0 || (dependencyValue && dependencyValue.value === '');
        updateControls();
        setActive(-1);
    }

    function showAvailableOptions() {
        let resultCount = 0;
        options.forEach((option) => {
            option.hidden = !matchesDependency(option);
            option.setAttribute('aria-selected', option.dataset.value === value.value ? 'true' : 'false');
            if (!option.hidden) resultCount += 1;
        });
        empty.hidden = resultCount !== 0 || (dependencyValue && dependencyValue.value === '');
        updateControls();
        setActive(-1);
    }

    input.addEventListener('focus', () => {
        if (showAllOnFocus && value.value !== '') showAvailableOptions();
        else filterOptions();
        openMenu();
    });
    input.addEventListener('click', () => {
        if (!showAllOnFocus || value.value === '') return;
        showAvailableOptions();
        openMenu();
    });
    input.addEventListener('input', () => {
        filterOptions();
        openMenu();
    });
    input.addEventListener('keydown', (event) => {
        const visible = visibleOptions();
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            openMenu();
            setActive(Math.min(activeIndex + 1, visible.length - 1));
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            openMenu();
            setActive(Math.max(activeIndex - 1, 0));
        } else if (event.key === 'Enter' && activeIndex >= 0) {
            event.preventDefault();
            selectOption(visible[activeIndex]);
        } else if (event.key === 'Escape') {
            closeMenu();
        }
    });
    clear.addEventListener('click', () => {
        input.value = '';
        setValue('');
        input.setCustomValidity('');
        filterOptions();
        input.focus();
        openMenu();
    });
    options.forEach((option) => option.addEventListener('click', () => selectOption(option)));
    document.addEventListener('click', (event) => {
        if (!field.contains(event.target)) closeMenu();
    });
    function syncDependency() {
        if (!dependencyValue) {
            filterOptions();
            return;
        }

        const enabled = dependencyValue.value !== '';
        const selected = options.find((option) => option.dataset.value === value.value);
        if (!enabled || !selected || !matchesDependency(selected)) {
            input.value = '';
            setValue('');
        }
        input.disabled = !enabled;
        input.placeholder = enabled ? defaultPlaceholder : dependencyPlaceholder;
        input.setCustomValidity('');
        if (!enabled) closeMenu();
        filterOptions();
        updateControls();
    }

    dependencyValue?.addEventListener('change', syncDependency);
    syncDependency();
});

const adminDeanPagination = document.querySelector('[data-admin-dean-pagination]');
if (adminDeanPagination) {
    const previous = adminDeanPagination.querySelector('[data-admin-dean-previous]');
    const next = adminDeanPagination.querySelector('[data-admin-dean-next]');
    const status = adminDeanPagination.querySelector('[data-admin-dean-page-status]');
    const mobileViewport = window.matchMedia('(max-width: 760px)');
    const perPage = 5;
    let currentPage = 1;

    function renderDeanPage() {
        const rows = [...document.querySelectorAll('[data-admin-dean-row]')];
        if (!mobileViewport.matches || rows.length <= perPage) {
            rows.forEach((row) => { row.hidden = false; });
            adminDeanPagination.hidden = true;
            return;
        }

        const pageCount = Math.ceil(rows.length / perPage);
        currentPage = Math.min(Math.max(currentPage, 1), pageCount);
        const firstRow = (currentPage - 1) * perPage;
        const lastRow = firstRow + perPage;

        rows.forEach((row, index) => {
            row.hidden = index < firstRow || index >= lastRow;
        });

        previous.disabled = currentPage === 1;
        next.disabled = currentPage === pageCount;
        status.textContent = `หน้า ${currentPage} จาก ${pageCount}`;
        adminDeanPagination.hidden = false;
    }

    previous.addEventListener('click', () => {
        currentPage -= 1;
        renderDeanPage();
    });

    next.addEventListener('click', () => {
        currentPage += 1;
        renderDeanPage();
    });

    mobileViewport.addEventListener('change', () => {
        currentPage = 1;
        renderDeanPage();
    });

    document.addEventListener('admin:dean-updated', renderDeanPage);

    renderDeanPage();
}

document.querySelectorAll('.admin-form-card').forEach((details) => {
    const summary = details.querySelector(':scope > .admin-form-card__header');
    const body = details.querySelector(':scope > .admin-form-card__body');

    if (!summary || !body) return;

    let animation = null;
    let closing = false;

    function clearAnimationStyles() {
        body.style.removeProperty('height');
        body.style.removeProperty('overflow');
        body.style.removeProperty('opacity');
        body.style.removeProperty('padding-top');
    }

    function cancelAnimation() {
        if (!animation) return;

        animation.cancel();
        animation = null;
        clearAnimationStyles();
    }

    function openDetails() {
        closing = false;
        details.open = true;

        const expandedHeight = body.scrollHeight;
        const expandedPadding = getComputedStyle(body).paddingTop;
        body.style.overflow = 'hidden';

        animation = body.animate(
            [
                { height: '0px', opacity: 0, paddingTop: '0px' },
                { height: `${expandedHeight}px`, opacity: 1, paddingTop: expandedPadding },
            ],
            { duration: 600, easing: 'cubic-bezier(0.4, 0, 0.2, 1)' },
        );

        animation.addEventListener('finish', () => {
            animation = null;
            clearAnimationStyles();
        }, { once: true });
    }

    function closeDetails() {
        closing = true;
        const currentHeight = body.getBoundingClientRect().height;
        const currentPadding = getComputedStyle(body).paddingTop;
        body.style.overflow = 'hidden';

        animation = body.animate(
            [
                { height: `${currentHeight}px`, opacity: 1, paddingTop: currentPadding },
                { height: '0px', opacity: 0, paddingTop: '0px' },
            ],
            { duration: 600, easing: 'cubic-bezier(0.4, 0, 0.2, 1)' },
        );

        animation.addEventListener('finish', () => {
            animation = null;
            closing = false;
            details.open = false;
            clearAnimationStyles();
        }, { once: true });
    }

    summary.addEventListener('click', (event) => {
        event.preventDefault();
        const wasClosing = closing;
        cancelAnimation();

        if (wasClosing || !details.open) {
            openDetails();
        } else {
            closeDetails();
        }
    });
});

document.querySelectorAll('[data-admin-person-search]').forEach((field) => {
    const input = field.querySelector('[data-admin-person-input]');
    const value = field.querySelector('[data-admin-person-value]');
    const menu = field.querySelector('[data-admin-person-menu]');
    const status = field.querySelector('[data-admin-person-status]');
    const arrow = field.querySelector('[data-admin-person-arrow]');
    const clear = field.querySelector('[data-admin-person-clear]');
    const form = field.closest('form');
    const dependencyName = field.dataset.adminPersonDependsOn;
    const dependency = dependencyName ? form?.querySelector(`[name="${dependencyName}"]`) : null;
    const fillPrefix = field.dataset.adminPersonFillPrefix;
    const selectionField = field.dataset.adminPersonSelectionField;
    const searchField = field.dataset.adminPersonSearchField;
    const syncGroup = field.dataset.adminPersonSyncGroup;
    const menuSpace = field.closest('[data-admin-person-menu-space]');
    const defaultPlaceholder = input.dataset.defaultPlaceholder || input.placeholder;
    const dependencyPlaceholder = input.dataset.dependencyPlaceholder || defaultPlaceholder;
    let debounceTimer;
    let requestNumber = 0;
    let activeIndex = -1;

    function options() {
        return [...menu.querySelectorAll('[data-admin-person-option]')];
    }

    function updateMenuSpace() {
        if (!menuSpace) return;
        const openMenus = [...menuSpace.querySelectorAll('[data-admin-person-menu]:not([hidden])')];
        const menuHeight = openMenus.reduce((height, openMenu) => Math.max(height, openMenu.offsetHeight), 0);
        menuSpace.style.setProperty('--admin-person-menu-space', menuHeight > 0 ? `${menuHeight + 12}px` : '0px');
    }

    function updateControls() {
        const hasText = input.value.trim() !== '';
        arrow.hidden = hasText;
        clear.hidden = !hasText;
    }

    function syncedFields() {
        if (!syncGroup) return [field];
        return [...document.querySelectorAll('[data-admin-person-search]')]
            .filter((candidate) => candidate.dataset.adminPersonSyncGroup === syncGroup);
    }

    function selectedValueInput() {
        return value || syncedFields()
            .map((candidate) => candidate.querySelector('[data-admin-person-value]'))
            .find(Boolean);
    }

    function selectedValue() {
        return selectedValueInput()?.value || '';
    }

    function updateSyncedControls(candidate) {
        const candidateInput = candidate.querySelector('[data-admin-person-input]');
        const candidateArrow = candidate.querySelector('[data-admin-person-arrow]');
        const candidateClear = candidate.querySelector('[data-admin-person-clear]');
        const hasText = candidateInput?.value.trim() !== '';
        if (candidateArrow) candidateArrow.hidden = hasText || candidateInput?.readOnly;
        if (candidateClear) candidateClear.hidden = !hasText || candidateInput?.readOnly;
    }

    function closeSyncedMenu(candidate) {
        const candidateInput = candidate.querySelector('[data-admin-person-input]');
        const candidateMenu = candidate.querySelector('[data-admin-person-menu]');
        if (candidateMenu) candidateMenu.hidden = true;
        candidateInput?.setAttribute('aria-expanded', 'false');
        candidateInput?.removeAttribute('aria-activedescendant');
    }

    function clearSyncedSelection(preserveInput = null) {
        syncedFields().forEach((candidate) => {
            const candidateInput = candidate.querySelector('[data-admin-person-input]');
            const candidateValue = candidate.querySelector('[data-admin-person-value]');
            if (candidateInput && candidateInput !== preserveInput) candidateInput.value = '';
            if (candidateValue) candidateValue.value = '';
            candidateInput?.setCustomValidity('');
            updateSyncedControls(candidate);
            closeSyncedMenu(candidate);
        });

        ['position', 'email'].forEach((fieldName) => {
            const readonlyInput = fillPrefix && form
                ? form.elements.namedItem(`${fillPrefix}_${fieldName}`)
                : null;
            if (readonlyInput instanceof HTMLInputElement) readonlyInput.value = '';
        });
    }

    function syncSelectedPerson(person) {
        syncedFields().forEach((candidate) => {
            const candidateInput = candidate.querySelector('[data-admin-person-input]');
            const candidateValue = candidate.querySelector('[data-admin-person-value]');
            const candidateSelectionField = candidate.dataset.adminPersonSelectionField;
            if (candidateInput) candidateInput.value = person?.[candidateSelectionField] || '';
            if (candidateValue) candidateValue.value = person?.value || '';
            candidateInput?.setCustomValidity('');
            updateSyncedControls(candidate);
            closeSyncedMenu(candidate);
        });

        ['position', 'email'].forEach((fieldName) => {
            const readonlyInput = fillPrefix && form
                ? form.elements.namedItem(`${fillPrefix}_${fieldName}`)
                : null;
            if (readonlyInput instanceof HTMLInputElement) readonlyInput.value = person?.[fieldName] || '';
        });
    }

    function openMenu() {
        if (input.disabled || input.readOnly) return;
        menu.hidden = false;
        input.setAttribute('aria-expanded', 'true');
        requestAnimationFrame(updateMenuSpace);
    }

    function closeMenu() {
        menu.hidden = true;
        input.setAttribute('aria-expanded', 'false');
        setActive(-1);
        requestAnimationFrame(updateMenuSpace);
    }

    function setActive(index) {
        const items = options();
        activeIndex = index;
        items.forEach((option) => option.classList.remove('is-active'));
        if (items[index]) {
            items[index].classList.add('is-active');
            items[index].scrollIntoView({ block: 'nearest' });
            input.setAttribute('aria-activedescendant', items[index].id);
        } else {
            input.removeAttribute('aria-activedescendant');
        }
    }

    function fillPersonFields(person = null) {
        if (!fillPrefix || !form) return;
        const values = {
            first: person?.first_name || '',
            last: person?.last_name || '',
            position: person?.position || '',
            email: person?.email || '',
        };
        Object.entries(values).forEach(([suffix, fieldValue]) => {
            const target = form.elements.namedItem(`${fillPrefix}_${suffix}`);
            if (!(target instanceof HTMLInputElement)) return;
            target.value = fieldValue;
            target.dispatchEvent(new Event('input', { bubbles: true }));
        });
    }

    function selectPerson(option) {
        if (syncGroup) {
            syncSelectedPerson(option.personData);
        } else {
            input.value = selectionField
                ? (option.personData?.[selectionField] || option.dataset.personLabel)
                : option.dataset.personLabel;
            if (value) value.value = option.dataset.value;
            fillPersonFields(option.personData);
        }
        input.setCustomValidity('');
        updateControls();
        closeMenu();
        input.focus();
    }

    function makeOption(person, index) {
        const option = document.createElement('button');
        const name = document.createElement('strong');
        const detail = document.createElement('small');
        option.type = 'button';
        option.id = `${input.id}-person-${person.person_id || index}`;
        option.className = 'searchable-select__option admin-person-search__option';
        option.setAttribute('role', 'option');
        option.setAttribute('aria-selected', 'false');
        option.dataset.adminPersonOption = '';
        option.dataset.value = person.value;
        option.dataset.personLabel = selectionField
            ? (person[selectionField] || '')
            : `${person.name} (${person.buasri_id})`;
        option.personData = person;
        name.textContent = person.name;
        detail.textContent = [person.buasri_id, person.department].filter(Boolean).join(' • ');
        option.append(name, detail);
        option.addEventListener('click', () => selectPerson(option));
        return option;
    }

    function renderResults(results) {
        menu.querySelectorAll('[data-admin-person-option]').forEach((option) => option.remove());
        results.forEach((person, index) => menu.append(makeOption(person, index)));
        status.textContent = results.length === 0
            ? 'ไม่พบบุคลากรที่ค้นหา กรุณาลองระบุชื่อเต็มหรือ Buasri ID'
            : '';
        status.hidden = results.length > 0;
        setActive(-1);
        openMenu();
        requestAnimationFrame(updateMenuSpace);
    }

    async function searchPeople(query) {
        if (dependency && dependency.value === '') return;
        const currentRequest = ++requestNumber;
        status.hidden = false;
        status.textContent = 'กำลังค้นหา...';
        menu.querySelectorAll('[data-admin-person-option]').forEach((option) => option.remove());
        openMenu();

        try {
            const url = addPortalTabRole(field.dataset.searchUrl);
            url.searchParams.set('q', query);
            if (searchField) url.searchParams.set('field', searchField);
            if (dependency) url.searchParams.set('target_dept_id', dependency.value);
            const response = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error(`Personnel search failed with status ${response.status}`);
            const payload = await response.json();
            if (currentRequest === requestNumber) renderResults(Array.isArray(payload.results) ? payload.results : []);
        } catch {
            if (currentRequest !== requestNumber) return;
            status.hidden = false;
            status.textContent = 'ไม่สามารถค้นหาบุคลากรได้ กรุณาลองใหม่';
            openMenu();
        }
    }

    input.addEventListener('input', () => {
        if (syncGroup) {
            clearSyncedSelection(input);
        } else {
            if (value) value.value = '';
            fillPersonFields();
        }
        input.setCustomValidity('');
        updateControls();
        clearTimeout(debounceTimer);
        const query = input.value.trim();
        if (query.length < 2) {
            requestNumber += 1;
            status.hidden = false;
            status.textContent = 'พิมพ์อย่างน้อย 2 ตัวอักษรแล้วเลือกบุคลากรจากรายการ';
            menu.querySelectorAll('[data-admin-person-option]').forEach((option) => option.remove());
            query === '' ? closeMenu() : openMenu();
            return;
        }
        debounceTimer = setTimeout(() => searchPeople(query), 300);
    });

    input.addEventListener('focus', () => {
        if (input.readOnly) {
            closeMenu();
            return;
        }
        if (input.value.trim().length >= 2 && selectedValue() === '') searchPeople(input.value.trim());
    });

    input.addEventListener('change', () => {
        updateControls();
        if (input.readOnly) closeMenu();
    });

    input.addEventListener('keydown', (event) => {
        const items = options();
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            openMenu();
            setActive(Math.min(activeIndex + 1, items.length - 1));
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            setActive(Math.max(activeIndex - 1, 0));
        } else if (event.key === 'Enter' && activeIndex >= 0) {
            event.preventDefault();
            selectPerson(items[activeIndex]);
        } else if (event.key === 'Escape') {
            closeMenu();
        }
    });

    clear.addEventListener('click', () => {
        if (input.readOnly) return;
        if (syncGroup) {
            clearSyncedSelection();
        } else {
            input.value = '';
            if (value) value.value = '';
            fillPersonFields();
        }
        input.setCustomValidity('');
        updateControls();
        closeMenu();
        input.focus();
    });

    function syncDependency(clearSelection = false) {
        if (!dependency) return;
        const enabled = dependency.value !== '';
        if (clearSelection) {
            input.value = '';
            if (value) value.value = '';
            fillPersonFields();
            input.setCustomValidity('');
            menu.querySelectorAll('[data-admin-person-option]').forEach((option) => option.remove());
            closeMenu();
        }
        input.disabled = !enabled;
        input.placeholder = enabled ? defaultPlaceholder : dependencyPlaceholder;
        updateControls();
    }

    dependency?.addEventListener('change', () => syncDependency(true));

    form?.addEventListener('submit', (event) => {
        if (event.submitter?.formNoValidate || event.submitter?.value === 'back') return;
        if (!input.required || input.disabled || selectedValue() !== '') return;
        event.preventDefault();
        input.setCustomValidity('กรุณาเลือกบุคลากรจากรายการค้นหา');
        input.reportValidity();
        input.focus();
    });

    document.addEventListener('click', (event) => {
        if (!field.contains(event.target)) closeMenu();
    });

    syncDependency(false);
    updateControls();
});

document.querySelectorAll('[data-acting-dean]').forEach((field) => {
    const toggle = field.querySelector('[data-acting-dean-toggle]');
    const search = field.querySelector('[data-acting-dean-search]');
    const input = search?.querySelector('[data-admin-person-input]');
    const principalField = field.closest('.dean-selection')?.querySelector('[data-searchable-select]');
    const principalInput = principalField?.querySelector('[data-searchable-select-input]');
    const principalValue = principalField?.querySelector('[data-searchable-select-value]');
    const principalMenu = principalField?.querySelector('[data-searchable-select-menu]');
    const principalArrow = principalField?.querySelector('[data-searchable-select-arrow]');
    const principalClear = principalField?.querySelector('[data-searchable-select-clear]');
    const principalWasRequired = principalInput?.required ?? false;

    if (!toggle || !search || !input) return;

    function syncActingDean() {
        search.hidden = !toggle.checked;
        input.required = toggle.checked;
        if (principalInput) {
            principalInput.required = principalWasRequired && !toggle.checked;
            principalInput.disabled = toggle.checked;
            principalInput.setAttribute('aria-disabled', toggle.checked ? 'true' : 'false');
            if (toggle.checked) {
                principalInput.setCustomValidity('');
                principalInput.blur();
                principalInput.setAttribute('aria-expanded', 'false');
                if (principalMenu) principalMenu.hidden = true;
                if (principalArrow) principalArrow.hidden = true;
                if (principalClear) principalClear.hidden = true;
            } else {
                const hasPrincipalText = principalInput.value.trim() !== '';
                if (principalArrow) principalArrow.hidden = hasPrincipalText;
                if (principalClear) principalClear.hidden = !hasPrincipalText;
                if (principalWasRequired && hasPrincipalText && principalValue?.value === '') {
                    principalInput.setCustomValidity('กรุณาเลือกผู้รับรองจากรายการ');
                }
            }
        }
        if (toggle.checked) return;

        const clear = search.querySelector('[data-admin-person-clear]');
        if (input.value !== '') clear?.click();
    }

    toggle.addEventListener('change', () => {
        syncActingDean();
        if (toggle.checked) input.focus();
    });
    syncActingDean();
});

const adminAssignmentConfirmDialog = document.getElementById('admin-assignment-confirm-dialog');

document.querySelectorAll('[data-admin-form-grid]').forEach((grid) => {
    const groups = [...grid.querySelectorAll('[data-admin-form-group]')];
    const animations = new WeakMap();
    const setGroupExpanded = (group, expanded, animate = false) => {
        const toggle = group.querySelector('[data-admin-form-group-toggle]');
        const panel = group.querySelector('[data-admin-form-group-panel]');
        if (!toggle || !panel) return;

        const previousAnimation = animations.get(group);
        const wasHidden = panel.getAttribute('aria-hidden') === 'true';
        const currentHeight = wasHidden ? 0 : panel.getBoundingClientRect().height;
        const currentOpacity = wasHidden ? 0 : Number.parseFloat(getComputedStyle(panel).opacity) || 1;
        previousAnimation?.cancel();
        animations.delete(group);

        group.classList.toggle('is-expanded', expanded);
        toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        panel.inert = !expanded;

        if (!animate) {
            panel.setAttribute('aria-hidden', expanded ? 'false' : 'true');
            panel.style.removeProperty('height');
            panel.style.removeProperty('opacity');
            panel.style.removeProperty('overflow');
            return;
        }

        if (expanded) {
            panel.setAttribute('aria-hidden', 'false');
            const expandedHeight = panel.scrollHeight;
            const animation = panel.animate(
                [
                    { height: `${currentHeight}px`, opacity: currentOpacity },
                    { height: `${expandedHeight}px`, opacity: 1 },
                ],
                { duration: 600, easing: 'cubic-bezier(0.4, 0, 0.2, 1)' },
            );
            animations.set(group, animation);
            animation.addEventListener('finish', () => {
                if (animations.get(group) !== animation) return;
                animations.delete(group);
                panel.style.removeProperty('height');
                panel.style.removeProperty('opacity');
                panel.style.removeProperty('overflow');
            }, { once: true });
            return;
        }

        panel.setAttribute('aria-hidden', 'false');
        const animation = panel.animate(
            [
                { height: `${currentHeight}px`, opacity: currentOpacity },
                { height: '0px', opacity: 0 },
            ],
            { duration: 600, easing: 'cubic-bezier(0.4, 0, 0.2, 1)' },
        );
        animations.set(group, animation);
        animation.addEventListener('finish', () => {
            if (animations.get(group) !== animation) return;
            animations.delete(group);
            panel.setAttribute('aria-hidden', 'true');
            panel.style.removeProperty('height');
            panel.style.removeProperty('opacity');
            panel.style.removeProperty('overflow');
        }, { once: true });
    };

    groups.forEach((group) => {
        const toggle = group.querySelector('[data-admin-form-group-toggle]');
        toggle?.addEventListener('click', () => {
            const shouldExpand = toggle.getAttribute('aria-expanded') !== 'true';
            groups.forEach((candidate) => {
                setGroupExpanded(candidate, shouldExpand && candidate === group, true);
            });
        });
    });

});

if (adminAssignmentConfirmDialog) {
    const dialogTitle = adminAssignmentConfirmDialog.querySelector('.modal-heading h2');
    const message = adminAssignmentConfirmDialog.querySelector('[data-admin-assignment-confirm-message]');
    const confirmAction = adminAssignmentConfirmDialog.querySelector('[data-admin-assignment-confirm-action]');
    const resultDialog = document.getElementById('admin-assignment-result-dialog');
    const resultTitle = resultDialog?.querySelector('.modal-heading h2');
    const resultContent = resultDialog?.querySelector('[data-admin-assignment-result-content]');
    const resultIcon = resultDialog?.querySelector('[data-admin-assignment-result-icon]');
    const resultMessage = resultDialog?.querySelector('[data-admin-assignment-result-message]');
    let pendingForm = null;

    function resetAdminPersonSearch(form) {
        const input = form.querySelector('[data-admin-person-input]');
        const value = form.querySelector('[data-admin-person-value]');
        if (!input || !value) return;

        input.value = '';
        value.value = '';
        input.dispatchEvent(new Event('input', { bubbles: true }));
    }

    function showAssignmentResult(title, text, trigger, successful) {
        if (!resultDialog || !resultTitle || !resultContent || !resultIcon || !resultMessage) return;
        resultDialog.classList.toggle('portal-modal--success', successful);
        resultContent.className = successful ? 'success-message' : 'confirmation-message';
        resultIcon.hidden = !successful;
        resultTitle.textContent = title;
        resultMessage.textContent = text;
        openDialog('admin-assignment-result-dialog', trigger);
    }

    function updateAssignmentSection(form, payload) {
        const responsibility = form.closest('[data-admin-responsibility]');
        const list = responsibility?.querySelector('.admin-assignment-list');
        if (!responsibility || !list) return;

        const removing = form.dataset.confirmMode === 'remove';
        const kind = form.dataset.adminAssignmentKind;

        if (removing) {
            form.closest('.admin-assignment')?.remove();
        } else if (payload.row_html) {
            const template = document.createElement('template');
            template.innerHTML = payload.row_html.trim();
            const row = template.content.firstElementChild;
            const assignmentId = row?.dataset.adminAssignmentId;
            const existingRow = assignmentId
                ? list.querySelector(`[data-admin-assignment-id="${CSS.escape(assignmentId)}"]`)
                : null;

            list.querySelector('.admin-assignment-list__empty')?.remove();
            if (row && existingRow) existingRow.replaceWith(row);
            else if (row) list.append(row);
            resetAdminPersonSearch(form);
        }

        if (!list.querySelector('.admin-assignment')) {
            const empty = document.createElement('p');
            empty.className = 'admin-assignment-list__empty';
            empty.textContent = kind === 'head'
                ? 'ยังไม่ได้กำหนดหัวหน้าผู้รับผิดชอบ'
                : 'ยังไม่ได้กำหนดเจ้าหน้าที่ผู้รับผิดชอบ';
            list.append(empty);
        }

        if (kind === 'head') {
            const notice = responsibility.querySelector('[data-admin-head-notice]');
            const addForm = responsibility.querySelector('form[data-confirm-mode="add"]');
            const hasHead = Boolean(list.querySelector('.admin-assignment'));
            if (notice) notice.hidden = !hasHead;
            if (addForm) addForm.hidden = hasHead;
        }
    }

    function updateDeanSection(form, payload) {
        const rows = document.querySelector('[data-admin-dean-rows]');
        if (!rows || !payload.row_html) return;

        const template = document.createElement('template');
        template.innerHTML = payload.row_html.trim();
        const row = template.content.firstElementChild;
        const departmentId = row?.dataset.adminDepartmentId;
        const existingRow = departmentId
            ? rows.querySelector(`[data-admin-department-id="${CSS.escape(departmentId)}"]`)
            : null;

        rows.querySelector('.empty-state')?.closest('tr')?.remove();
        if (row && existingRow) existingRow.replaceWith(row);
        else if (row) rows.append(row);

        form.reset();
        form.querySelector('[name="target_dept_id"]')?.dispatchEvent(new Event('change', { bubbles: true }));
        resetAdminPersonSearch(form);
        document.dispatchEvent(new Event('admin:dean-updated'));
    }

    async function submitAssignmentForm(form) {
        const submitButton = form.querySelector('[type="submit"]');
        if (submitButton) submitButton.disabled = true;

        try {
            const response = await fetch(addPortalTabRole(form.action), {
                method: form.method,
                body: new FormData(form),
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const payload = await response.json().catch(() => ({}));

            if (!response.ok) {
                const validationMessage = Object.values(payload.errors || {}).flat()[0];
                throw new Error(validationMessage || payload.message || 'ไม่สามารถดำเนินการได้ กรุณาลองใหม่อีกครั้ง');
            }

            if (form.dataset.confirmMode === 'dean') updateDeanSection(form, payload);
            else updateAssignmentSection(form, payload);
            const resultTrigger = form.closest('.admin-form-card')?.querySelector('summary') || submitButton;
            showAssignmentResult('ดำเนินการสำเร็จ', payload.message || 'บันทึกข้อมูลเรียบร้อยแล้ว', resultTrigger, true);
        } catch (error) {
            showAssignmentResult('ไม่สามารถดำเนินการได้', error.message, submitButton, false);
        } finally {
            if (submitButton?.isConnected) submitButton.disabled = false;
        }
    }

    document.addEventListener('submit', (event) => {
        const form = event.target.closest('form[data-admin-assignment-confirm]');
        if (!form) return;

        if (form.dataset.assignmentConfirmed === 'true') {
            delete form.dataset.assignmentConfirmed;
            if (form.matches('[data-admin-assignment-ajax]')) {
                event.preventDefault();
                event.stopImmediatePropagation();
                submitAssignmentForm(form);
            }
            return;
        }

        const selectedPerson = form.querySelector('[data-admin-person-value]');
        if (selectedPerson && selectedPerson.value === '') return;

        event.preventDefault();
        event.stopImmediatePropagation();
        pendingForm = form;

        const confirmMode = form.dataset.confirmMode;
        const removing = confirmMode === 'remove';
        const person = form.dataset.confirmPerson
            || form.querySelector('[data-admin-person-input]')?.value.trim()
            || 'บุคลากรที่เลือก';
        const role = form.dataset.confirmRole;
        const formCode = form.dataset.confirmForm;

        if (confirmMode === 'dean') {
            const departmentSelect = form.querySelector('[name="target_dept_id"]');
            const department = departmentSelect.options[departmentSelect.selectedIndex]?.text.trim();
            const position = form.querySelector('[name="position_name"]')?.value.trim();
            dialogTitle.textContent = 'ยืนยันการเปลี่ยนผู้รับรอง';
            message.textContent = `คุณต้องการกำหนด ${person} เป็น ${position} ของ ${department} ใช่หรือไม่? ผู้รับรองคนเดิมจะถูกปิดใช้งาน`;
            confirmAction.textContent = 'ยืนยันบันทึกผู้รับรอง';
            confirmAction.className = 'portal-button portal-button--primary';
        } else {
            dialogTitle.textContent = removing ? 'ยืนยันการยกเลิกสิทธิ์' : 'ยืนยันการเพิ่มสิทธิ์';
            message.textContent = removing
                ? `คุณต้องการยกเลิกสิทธิ์ ${role} ของ ${person} สำหรับแบบฟอร์ม ${formCode} ใช่หรือไม่?`
                : `คุณต้องการเพิ่มสิทธิ์ ${role} ให้ ${person} สำหรับแบบฟอร์ม ${formCode} ใช่หรือไม่?`;
            confirmAction.textContent = removing ? 'ยืนยันยกเลิกสิทธิ์' : 'ยืนยันเพิ่มสิทธิ์';
            confirmAction.className = removing
                ? 'portal-button portal-button--danger'
                : 'portal-button portal-button--primary';
        }

        openDialog('admin-assignment-confirm-dialog', form.querySelector('[type="submit"]'));
    }, true);

    confirmAction.addEventListener('click', () => {
        if (!pendingForm) return;

        const form = pendingForm;
        pendingForm = null;
        form.dataset.assignmentConfirmed = 'true';
        adminAssignmentConfirmDialog.close();
        form.requestSubmit();
    });

    adminAssignmentConfirmDialog.addEventListener('close', () => {
        pendingForm = null;
    });
}

const instructorList = document.querySelector('[data-instructor-list]');
function renumberInstructors() {
    instructorList.querySelectorAll('[data-instructor]').forEach((row, index) => {
        row.querySelector('[data-instructor-title]').textContent = `อาจารย์ผู้สอนคนที่ ${index + 1}`;
        row.querySelectorAll('input').forEach((input) => {
            const label = input.closest('label');
            input.name = input.name.replace(/instructors\[\d+\]/, `instructors[${index}]`);
            input.id = `field-${input.name.replaceAll('[', '-').replaceAll(']', '')}`;
            label.htmlFor = input.id;
        });
        row.querySelector('[data-remove-instructor]').hidden = index === 0;
    });
    const addButton = document.querySelector('[data-add-instructor]');
    if (addButton) addButton.disabled = instructorList.children.length >= 20;
}
document.querySelector('[data-add-instructor]')?.addEventListener('click', () => {
    if (instructorList.children.length >= 20) return;
    const row = instructorList.firstElementChild.cloneNode(true);
    row.querySelectorAll('input').forEach((input) => { input.value = ''; });
    instructorList.append(row);
    renumberInstructors();
    row.querySelector('input').focus();
});
instructorList?.addEventListener('click', (event) => {
    if (!event.target.closest('[data-remove-instructor]')) return;
    if (instructorList.children.length <= 1) return;
    event.target.closest('[data-instructor]').remove();
    renumberInstructors();
    document.querySelector('[data-add-instructor]').focus();
});

document.querySelectorAll('[data-dropzone]').forEach((zone) => {
    const input = zone.querySelector('input[type="file"]');
    const filename = zone.querySelector('[data-file-name]');
    filename.addEventListener('click', (event) => {
        if (event.target.closest('.file-upload__remove')) {
            input.value = '';
            updateDropzoneFile(input);
        }
    });
    ['dragenter', 'dragover'].forEach((name) => zone.addEventListener(name, (event) => {
        event.preventDefault();
        zone.classList.add('is-dragging');
    }));
    ['dragleave', 'drop'].forEach((name) => zone.addEventListener(name, () => zone.classList.remove('is-dragging')));
    zone.addEventListener('drop', (event) => {
        event.preventDefault();
        if (!event.dataTransfer?.files.length) return;
        const transfer = new DataTransfer();
        transfer.items.add(event.dataTransfer.files[0]);
        input.files = transfer.files;
        updateDropzoneFile(input);
    });
});

document.querySelectorAll('[data-signature-pad]').forEach((signaturePad) => {
    const canvas = signaturePad.querySelector('[data-signature-canvas]');
    const clearButton = signaturePad.querySelector('[data-signature-clear]');
    const status = signaturePad.querySelector('[data-signature-status]');
    const dialog = signaturePad.closest('dialog');
    const dialogTitle = dialog?.querySelector('.modal-heading h2');
    const form = signaturePad.closest('form');
    const signatureContext = form?.dataset.signatureContext;
    const isApprovalSignature = signatureContext === 'approve';
    const isRejectionSignature = signatureContext === 'reject';
    const entry = form?.querySelector('[data-signature-entry]');
    const confirmStep = form?.querySelector('[data-signature-confirm]');
    const confirmMessage = form?.querySelector('[data-signature-confirm-message]');
    const confirmAction = form?.querySelector('[data-signature-confirm-action]');
    const confirmBackButton = form?.querySelector('[data-signature-confirm-back]');
    const sendButton = form?.querySelector('[data-signature-send]');
    const cancelButton = form?.querySelector('[data-signature-cancel]');
    const reason = form?.querySelector('textarea[name="reason"]');
    const input = dialog?.querySelector('input[name="signature_file"]');
    const context = canvas.getContext('2d');
    const drawnFilename = 'signature-drawn.png';
    let drawing = false;
    let hasSignature = false;
    let syncingDrawnFile = false;
    let exportVersion = 0;
    let confirmationMode = null;

    context.strokeStyle = '#111827';
    context.lineWidth = 5;
    context.lineCap = 'round';
    context.lineJoin = 'round';

    function pointFromEvent(event) {
        const bounds = canvas.getBoundingClientRect();
        return {
            x: (event.clientX - bounds.left) * (canvas.width / bounds.width),
            y: (event.clientY - bounds.top) * (canvas.height / bounds.height),
        };
    }

    function updatePadState(signed) {
        hasSignature = signed;
        clearButton.disabled = !signed;
        status.textContent = signed ? 'ลายเซ็นพร้อมส่งแล้ว' : 'ใช้เมาส์หรือปลายนิ้ววาดภายในกรอบ';
        // If drawing exists, disable file upload zone
        const dropzone = input?.closest('[data-dropzone]');
        if (dropzone) {
            dropzone.style.opacity = signed ? '0.4' : '';
            dropzone.style.pointerEvents = signed ? 'none' : '';
        }
    }

    function updateUploadState(hasFile) {
        // If file uploaded (not drawn), disable canvas
        const isDrawnFile = input?.files[0]?.name === drawnFilename;
        const uploadedExternal = hasFile && !isDrawnFile;
        canvas.style.opacity = uploadedExternal ? '0.4' : '';
        canvas.style.pointerEvents = uploadedExternal ? 'none' : '';
        canvas.style.cursor = uploadedExternal ? 'not-allowed' : '';
        clearButton.disabled = uploadedExternal ? true : !hasSignature;
        if (uploadedExternal) {
            status.textContent = 'ปิดใช้งาน: กำลังใช้ไฟล์ที่อัปโหลด';
        } else if (!hasSignature) {
            status.textContent = 'ใช้เมาส์หรือปลายนิ้ววาดภายในกรอบ';
        }
    }

    function clearCanvas(clearDrawnFile = true) {
        exportVersion += 1;
        drawing = false;
        context.clearRect(0, 0, canvas.width, canvas.height);
        updatePadState(false);

        if (clearDrawnFile && input?.files[0]?.name === drawnFilename) {
            input.value = '';
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }
    }

    function syncCanvasToFile() {
        const version = ++exportVersion;
        canvas.toBlob((blob) => {
            if (!blob || !hasSignature || version !== exportVersion || !input) return;
            const transfer = new DataTransfer();
            transfer.items.add(new File([blob], drawnFilename, { type: 'image/png', lastModified: Date.now() }));
            syncingDrawnFile = true;
            input.files = transfer.files;
            input.dispatchEvent(new CustomEvent('change', { bubbles: true, detail: { source: 'signature-pad' } }));
            syncingDrawnFile = false;
        }, 'image/png');
    }

    canvas.addEventListener('pointerdown', (event) => {
        if (event.pointerType === 'mouse' && event.button !== 0) return;
        event.preventDefault();
        exportVersion += 1;
        canvas.setPointerCapture(event.pointerId);
        drawing = true;
        const point = pointFromEvent(event);
        context.beginPath();
        context.moveTo(point.x, point.y);
        context.lineTo(point.x + 0.01, point.y + 0.01);
        context.stroke();
        updatePadState(true);
    });

    canvas.addEventListener('pointermove', (event) => {
        if (!drawing) return;
        event.preventDefault();
        const point = pointFromEvent(event);
        context.lineTo(point.x, point.y);
        context.stroke();
    });

    function finishDrawing(event) {
        if (!drawing) return;
        event.preventDefault();
        drawing = false;
        syncCanvasToFile();
    }

    canvas.addEventListener('pointerup', finishDrawing);
    canvas.addEventListener('pointercancel', finishDrawing);
    canvas.addEventListener('contextmenu', (event) => event.preventDefault());
    clearButton.addEventListener('click', () => clearCanvas());

    input?.addEventListener('change', () => {
        if (syncingDrawnFile) return;
        if (input.files[0]?.name !== drawnFilename) clearCanvas(false);
        updateUploadState(input.files.length > 0);
    });

    input?.closest('[data-dropzone]')?.addEventListener('click', (event) => {
        if (event.target.closest('.file-upload__remove')) {
            if (input.files[0]?.name === drawnFilename) {
                clearCanvas(false);
            }
            // Use setTimeout so the input files are cleared before we check
            setTimeout(() => updateUploadState(input.files.length > 0), 0);
        }
    }, true);

    function showEntry() {
        confirmationMode = null;
        if (dialogTitle) dialogTitle.textContent = isApprovalSignature
            ? 'ยืนยันการอนุมัติ'
            : (isRejectionSignature ? 'ยืนยันไม่อนุมัติการสร้างรายวิชา' : 'ยืนยันอนุมัติคำร้อง');
        if (entry) entry.hidden = false;
        if (confirmStep) confirmStep.hidden = true;
    }

    function showConfirmation(mode) {
        confirmationMode = mode;
        if (dialogTitle) {
            dialogTitle.textContent = mode === 'submit'
                ? (isApprovalSignature
                    ? 'ยืนยันการอนุมัติ'
                    : (isRejectionSignature ? 'ยืนยันไม่อนุมัติการสร้างรายวิชา' : 'ยืนยันอนุมัติคำร้อง'))
                : 'ยืนยันการยกเลิก';
        }
        if (entry) entry.hidden = true;
        if (confirmStep) confirmStep.hidden = false;
        if (confirmMessage) {
            confirmMessage.textContent = mode === 'submit'
                ? (isApprovalSignature
                    ? 'ระบบจะอนุมัติเอกสารพร้อมลายเซ็นของคุณ คุณต้องการยืนยันการอนุมัติใช่หรือไม่?'
                    : (isRejectionSignature
                        ? 'ระบบจะบันทึกผลไม่อนุมัติพร้อมเหตุผลและลายเซ็นของคุณ คุณต้องการยืนยันไม่อนุมัติใช่หรือไม่?'
                        : 'ระบบจะบันทึกผลอนุมัติและส่งเอกสารพร้อมลายเซ็นให้ผู้มีอำนาจพิจารณา คุณต้องการยืนยันอนุมัติใช่หรือไม่?'))
                : `คุณต้องการยกเลิกใช่หรือไม่? ${isRejectionSignature ? 'เหตุผลและ' : ''}ลายเซ็นที่วาดหรือไฟล์ที่เลือกจะถูกล้าง`;
        }
        if (confirmAction) {
            confirmAction.textContent = mode === 'submit'
                ? (isApprovalSignature ? 'ยืนยันอนุมัติ' : (isRejectionSignature ? 'ยืนยันไม่อนุมัติ' : 'ยืนยันอนุมัติ'))
                : 'ยืนยันยกเลิก';
        }
        confirmAction?.focus();
    }

    sendButton?.addEventListener('click', () => {
        if (reason && !reason.checkValidity()) {
            reason.reportValidity();
            return;
        }
        if (!input?.checkValidity()) {
            input?.reportValidity();
            return;
        }
        showConfirmation('submit');
    });

    cancelButton?.addEventListener('click', () => showConfirmation('cancel'));
    confirmBackButton?.addEventListener('click', showEntry);
    confirmAction?.addEventListener('click', () => {
        if (confirmationMode === 'submit') {
            form?.requestSubmit();
            return;
        }
        if (confirmationMode !== 'cancel') return;
        form.reset();
        input?.setCustomValidity('');
        input?.dispatchEvent(new Event('change', { bubbles: true }));
        clearCanvas();
        updateUploadState(false);
        showEntry();
        dialog?.close();
    });

    dialog?.addEventListener('close', () => {
        showEntry();
        clearCanvas();
        updateUploadState(false);
    });
});

const additionalDocumentListTarget = document.querySelector('[data-additional-document-list]');
if (additionalDocumentListTarget) {
    const additionalDocumentList = document.querySelector('[data-multi-upload-list]');
    if (additionalDocumentList) additionalDocumentListTarget.append(additionalDocumentList);
}

document.querySelectorAll('[data-multi-upload]').forEach((upload) => {
    const input = upload.querySelector('[data-multi-upload-input]');
    const list = upload.querySelector('[data-multi-upload-list]')
        || document.querySelector('[data-additional-document-list] [data-multi-upload-list]');
    const trigger = upload.querySelector('[data-multi-upload-trigger]');
    const error = upload.querySelector('[data-multi-upload-error]');
    const emptyState = document.querySelector('[data-additional-document-empty]');
    const attachmentContent = document.querySelector('[data-additional-documents-content]');
    const errorHome = document.createComment('multi-upload-error-home');
    error.before(errorHome);
    const form = document.getElementById(input.getAttribute('form')) || input.closest('form');
    const maxFiles = Number(upload.dataset.maxFiles || 5);
    const allowedExtensions = input.accept.split(',').map((extension) => extension.trim().toLowerCase());
    const studentRosterSelector = upload.dataset.studentRosterSelector === 'true';
    const rosterFieldName = upload.dataset.rosterFieldName || 'student_roster_file';
    const rosterLabel = upload.dataset.rosterLabel || 'ใช้เป็นรายชื่อผู้เรียน';
    const deviceListModeMessage = rosterFieldName === 'network_list_file' ? form?.dataset.deviceListModeMessage : null;
    const deviceItemModes = deviceListModeMessage ? [...form.querySelectorAll('input[name="item_mode"]')] : [];
    const rosterChoiceSelector = `input[name="${rosterFieldName}"]`;
    const enrollmentInputs = [...document.querySelectorAll('input[name="enrollment"]')];
    let selectedFiles = [];
    let selectedNewRosterFile = null;

    function canSelectDeviceList() {
        const mode = deviceItemModes.length
            ? deviceItemModes.find((control) => control.checked)?.value
            : form?.dataset.savedItemMode;
        return mode === 'BATCH';
    }

    function clearDeviceListSelection() {
        selectedNewRosterFile = null;
        list.querySelectorAll(`${rosterChoiceSelector}:checked`).forEach((radio) => { radio.checked = false; });
    }

    function existingCount() {
        return list.querySelectorAll('[data-existing-file]').length;
    }

    function formatSize(bytes) {
        return `${(bytes / 1024 / 1024).toFixed(2)} MB`;
    }

    function isSpreadsheet(filename) {
        const extension = filename.split('.').pop()?.toLowerCase();
        return ['xls', 'xlsx', 'csv'].includes(extension);
    }

    function studentRosterEnabled() {
        if (!studentRosterSelector) return false;
        if (enrollmentInputs.length === 0) return upload.dataset.studentRosterEnabled === 'true';
        return enrollmentInputs.some((enrollment) => enrollment.checked && enrollment.value === 'ผู้ดูแลระบบนำเข้ารายชื่อ');
    }

    function syncStudentRosterChoices() {
        const enabled = studentRosterEnabled();
        upload.querySelectorAll('[data-roster-choice]').forEach((choice) => {
            choice.hidden = !enabled;
            const radio = choice.querySelector(`input[name="${rosterFieldName}"]`);
            if (radio) radio.disabled = !enabled;
        });
    }

    function syncInputFiles() {
        const transfer = new DataTransfer();
        selectedFiles.forEach((file) => transfer.items.add(file));
        input.files = transfer.files;
    }

    function updateTrigger() {
        const full = existingCount() + selectedFiles.length >= maxFiles;
        trigger.classList.toggle('is-disabled', full);
        trigger.setAttribute('aria-disabled', full ? 'true' : 'false');
        const hasFiles = list.children.length > 0;
        upload.classList.toggle('is-empty', !hasFiles);
        if (emptyState) emptyState.hidden = hasFiles;
        attachmentContent?.classList.toggle('has-files', hasFiles);
        syncErrorPlacement(hasFiles);
    }

    function syncErrorPlacement(hasFiles = list.children.length > 0) {
        const isRosterSelectionError = error.dataset.rosterValidationError === 'true'
            && error.textContent.trim() !== '';
        const showWithAttachedFiles = attachmentContent && hasFiles && isRosterSelectionError;

        if (showWithAttachedFiles) {
            attachmentContent.append(error);
            attachmentContent.classList.add('has-error');
            upload.classList.remove('has-error');
            return;
        }

        errorHome.after(error);
        attachmentContent?.classList.remove('has-error');
        if (isRosterSelectionError) upload.classList.add('has-error');
    }

    function renderNewFiles() {
        list.querySelectorAll('[data-new-file]').forEach((item) => item.remove());
        selectedFiles.forEach((file, index) => {
            const item = document.createElement('li');
            item.className = 'multi-upload__item';
            item.dataset.newFile = String(index);

            const filename = document.createElement('span');
            filename.className = 'multi-upload__filename';
            filename.textContent = `${file.name} (${formatSize(file.size)})`;

            let rosterChoice = null;
            if (studentRosterSelector && isSpreadsheet(file.name)) {
                rosterChoice = document.createElement('label');
                rosterChoice.className = 'multi-upload__roster-choice';
                rosterChoice.dataset.rosterChoice = '';

                const rosterRadio = document.createElement('input');
                rosterRadio.type = 'radio';
                rosterRadio.name = rosterFieldName;
                rosterRadio.value = `new:${index}`;
                rosterRadio.checked = file === selectedNewRosterFile;
                if (input.getAttribute('form')) rosterRadio.setAttribute('form', input.getAttribute('form'));
                rosterChoice.append(rosterRadio, rosterLabel);
            }

            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'multi-upload__remove';
            remove.dataset.removeNew = String(index);
            remove.setAttribute('aria-label', `ลบไฟล์ ${file.name}`);
            remove.textContent = '×';

            item.append(filename);
            if (rosterChoice) item.append(rosterChoice);
            item.append(remove);
            list.append(item);
        });
        syncInputFiles();
        updateTrigger();
        syncStudentRosterChoices();
    }

    function addFiles(incoming) {
        error.textContent = '';
        error.dataset.rosterValidationError = 'false';
        upload.classList.remove('has-error');
        for (const file of incoming) {
            const extension = `.${file.name.split('.').pop()?.toLowerCase()}`;
            if (allowedExtensions.length && !allowedExtensions.includes(extension)) {
                const types = allowedExtensions.map((type) => type.slice(1).toUpperCase()).join(', ');
                error.textContent = `รองรับเฉพาะไฟล์ ${types}`;
                continue;
            }
            if (file.size > 10 * 1024 * 1024) {
                error.textContent = `ไฟล์ ${file.name} มีขนาดเกิน 10 MB`;
                continue;
            }
            const duplicate = selectedFiles.some((selected) => selected.name === file.name && selected.size === file.size);
            if (duplicate) continue;
            if (existingCount() + selectedFiles.length >= maxFiles) {
                error.textContent = `อัปโหลดได้ไม่เกิน ${maxFiles} ไฟล์`;
                break;
            }
            selectedFiles.push(file);
        }
        renderNewFiles();
        upload.classList.toggle('has-error', error.textContent !== '');
    }

    input.addEventListener('change', () => addFiles(Array.from(input.files)));

    upload.addEventListener('dragover', (event) => {
        if (!event.dataTransfer?.types.includes('Files')) return;
        event.preventDefault();
        event.dataTransfer.dropEffect = 'copy';
        trigger.classList.add('is-dragging');
    });

    upload.addEventListener('dragleave', (event) => {
        if (!upload.contains(event.relatedTarget)) trigger.classList.remove('is-dragging');
    });

    upload.addEventListener('drop', (event) => {
        trigger.classList.remove('is-dragging');
        if (!event.dataTransfer?.types.includes('Files')) return;
        event.preventDefault();
        const files = Array.from(event.dataTransfer.files);
        if (files.length) addFiles(files);
    });

    input.addEventListener('invalid', () => upload.classList.add('has-error'));

    list.addEventListener('click', (event) => {
        const removeNew = event.target.closest('[data-remove-new]');
        if (removeNew) {
            const removedFile = selectedFiles.splice(Number(removeNew.dataset.removeNew), 1)[0];
            if (removedFile === selectedNewRosterFile) selectedNewRosterFile = null;
            error.textContent = '';
            renderNewFiles();
            return;
        }

        const removeExisting = event.target.closest('[data-remove-existing]');
        if (!removeExisting) return;
        const hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = 'remove_additional[]';
        hidden.value = removeExisting.dataset.removeExisting;
        form.append(hidden);
        removeExisting.closest('[data-existing-file]').remove();
        error.textContent = '';
        updateTrigger();
    });

    list.addEventListener('change', (event) => {
        const rosterRadio = event.target.closest(`input[name="${rosterFieldName}"]`);
        if (!rosterRadio?.checked) return;
        if (deviceListModeMessage && !canSelectDeviceList()) {
            clearDeviceListSelection();
            error.textContent = deviceListModeMessage;
            error.dataset.rosterValidationError = 'true';
            syncErrorPlacement();
            return;
        }
        selectedNewRosterFile = rosterRadio.value.startsWith('new:')
            ? selectedFiles[Number(rosterRadio.value.slice(4))]
            : null;
        if (error.dataset.rosterValidationError === 'true') {
            error.textContent = '';
            error.dataset.rosterValidationError = 'false';
            upload.classList.remove('has-error');
            syncErrorPlacement();
        }
    });

    if (deviceListModeMessage) {
        if (!canSelectDeviceList()) clearDeviceListSelection();
        deviceItemModes.forEach((control) => control.addEventListener('change', () => {
            if (!canSelectDeviceList()) clearDeviceListSelection();
            if (error.textContent.trim() === deviceListModeMessage) {
                error.textContent = '';
                error.dataset.rosterValidationError = 'false';
                upload.classList.remove('has-error');
                syncErrorPlacement();
            }
        }));
    }

    if (form?.hasAttribute('data-require-batch-list') && rosterFieldName === 'network_list_file') {
        const itemModes = [...form.querySelectorAll('input[name="item_mode"]')];
        const missingFileMessage = 'กรุณาดาวน์โหลด Template และแนบไฟล์รายการเครื่องแม่ข่าย';
        const missingSelectionMessage = 'กรุณาเลือกไฟล์รายการเครื่องแม่ข่าย';
        const rosterRadioSelector = `input[name="${rosterFieldName}"]:not(:disabled)`;

        function clearBatchListError() {
            if (![missingFileMessage, missingSelectionMessage].includes(error.textContent.trim())) return;
            error.textContent = '';
            error.dataset.rosterValidationError = 'false';
            upload.classList.remove('has-error');
            syncErrorPlacement();
        }

        itemModes.forEach((mode) => mode.addEventListener('change', clearBatchListError));
        list.addEventListener('change', (event) => {
            if (event.target.matches(rosterRadioSelector) && event.target.checked) clearBatchListError();
        });

        form.addEventListener('submit', (event) => {
            if (event.defaultPrevented || event.submitter?.value === 'back') return;
            const itemMode = itemModes.length
                ? itemModes.find((mode) => mode.checked)?.value
                : form.dataset.savedItemMode;
            if (itemMode !== 'BATCH' || list.querySelector(`${rosterRadioSelector}:checked`)) return;

            event.preventDefault();
            const firstListChoice = list.querySelector(rosterRadioSelector);
            error.textContent = firstListChoice ? missingSelectionMessage : missingFileMessage;
            error.dataset.rosterValidationError = 'true';
            upload.classList.add('has-error');
            syncErrorPlacement();
            event.submitter?.closest('dialog')?.close();
            (firstListChoice || input).focus();
        });
    }

    enrollmentInputs.forEach((enrollment) => enrollment.addEventListener('change', syncStudentRosterChoices));

    updateTrigger();
    syncStudentRosterChoices();
});

const requestList = document.querySelector('[data-request-list]');
if (requestList) {
    const search = requestList.querySelector('[data-search]');
    const formType = requestList.querySelector('[data-type-filter]');
    const typeMenu = requestList.querySelector('[data-type-filter-menu]');
    const typeMenuTrigger = typeMenu?.querySelector('[data-type-filter-trigger]');
    const typeMenuOptions = typeMenu?.querySelector('[data-type-filter-options]');
    const typeMenuLabel = typeMenu?.querySelector('[data-type-filter-label]');
    const typeMenuItems = [...(typeMenu?.querySelectorAll('[data-type-filter-option]') ?? [])];
    const status = requestList.querySelector('[data-status-filter]');
    const statusMenu = requestList.querySelector('[data-status-filter-menu]');
    const statusMenuTrigger = statusMenu?.querySelector('[data-status-filter-trigger]');
    const statusMenuOptions = statusMenu?.querySelector('[data-status-filter-options]');
    const statusMenuLabel = statusMenu?.querySelector('[data-status-filter-label]');
    const statusMenuItems = [...(statusMenu?.querySelectorAll('[data-status-filter-option]') ?? [])];
    const date = requestList.querySelector('[data-date-filter]');
    const dateMenu = requestList.querySelector('[data-date-filter-menu]');
    const dateMenuTrigger = dateMenu?.querySelector('[data-date-filter-trigger]');
    const dateMenuOptions = dateMenu?.querySelector('[data-date-filter-options]');
    const dateMenuLabel = dateMenu?.querySelector('[data-date-filter-label]');
    const dateMenuItems = [...(dateMenu?.querySelectorAll('[data-date-filter-option]') ?? [])];
    const rows = [...requestList.querySelectorAll('[data-request-row]')];
    const pagination = requestList.querySelector('[data-pagination]');
    const pageNumbers = pagination.querySelector('[data-page-numbers]');
    const previousPage = pagination.querySelector('[data-page-prev]');
    const nextPage = pagination.querySelector('[data-page-next]');
    const pageInput = pagination.querySelector('[data-page-input]');
    const goToPage = pagination.querySelector('[data-page-go]');
    const completedBanner = requestList.querySelector('[data-completed-only-banner]');
    const completedBannerMessage = requestList.querySelector('[data-completed-banner-message]');
    const completedBannerCount = requestList.querySelector('[data-completed-banner-count]');
    const completedBannerButton = requestList.querySelector('[data-filter-newly-completed]');
    const mobilePagination = window.matchMedia('(max-width: 600px)');
    let currentPage = 1;
    let rosterOnly = false;
    let rosterUpdatesOnly = false;
    let newlyCompletedOnly = false;
    let newlyCompletedNotificationIds = new Set();

    function closeTypeMenu() {
        if (!typeMenuOptions || !typeMenuTrigger) return;
        typeMenuOptions.hidden = true;
        typeMenuTrigger.setAttribute('aria-expanded', 'false');
    }

    function syncTypeMenu() {
        if (!typeMenuLabel) return;
        const selectedOption = [...formType.options].find((option) => option.value === formType.value);
        typeMenuLabel.textContent = selectedOption?.textContent ?? '';
        typeMenuItems.forEach((item) => {
            item.setAttribute('aria-selected', String(item.dataset.value === formType.value));
        });
    }

    function closeStatusMenu() {
        if (!statusMenuOptions || !statusMenuTrigger) return;
        statusMenuOptions.hidden = true;
        statusMenuTrigger.setAttribute('aria-expanded', 'false');
    }

    function syncStatusMenu() {
        if (!statusMenuLabel) return;
        const selectedOption = status.options[status.selectedIndex];
        const selectedLabel = selectedOption?.textContent.trim() ?? '';
        statusMenuLabel.textContent = selectedOption?.textContent ?? '';
        statusMenuItems.forEach((item) => {
            item.setAttribute('aria-selected', String(
                item.dataset.value === status.value
                && item.textContent.trim() === selectedLabel
            ));
        });
    }

    function closeDateMenu() {
        if (!dateMenuOptions || !dateMenuTrigger) return;
        dateMenuOptions.hidden = true;
        dateMenuTrigger.setAttribute('aria-expanded', 'false');
    }

    function syncDateMenu() {
        if (!dateMenuLabel) return;
        const selectedOption = [...date.options].find((option) => option.value === date.value);
        dateMenuLabel.textContent = selectedOption?.textContent ?? '';
        dateMenuItems.forEach((item) => {
            item.setAttribute('aria-selected', String(item.dataset.value === date.value));
        });
    }

    if (typeMenu && typeMenuTrigger && typeMenuOptions) {
        typeMenuTrigger.addEventListener('click', () => {
            const willOpen = typeMenuOptions.hidden;
            closeStatusMenu();
            closeDateMenu();
            typeMenuOptions.hidden = !willOpen;
            typeMenuTrigger.setAttribute('aria-expanded', String(willOpen));
        });

        typeMenuItems.forEach((item) => {
            item.addEventListener('click', () => {
                formType.value = item.dataset.value;
                syncTypeMenu();
                closeTypeMenu();
                formType.dispatchEvent(new Event('change', { bubbles: true }));
            });
        });

        document.addEventListener('click', (event) => {
            if (!typeMenu.contains(event.target)) closeTypeMenu();
        });

        typeMenu.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                closeTypeMenu();
                typeMenuTrigger.focus();
            }
        });
    }

    if (statusMenu && statusMenuTrigger && statusMenuOptions) {
        statusMenuTrigger.addEventListener('click', () => {
            const willOpen = statusMenuOptions.hidden;
            closeTypeMenu();
            closeDateMenu();
            statusMenuOptions.hidden = !willOpen;
            statusMenuTrigger.setAttribute('aria-expanded', String(willOpen));
        });

        statusMenuItems.forEach((item) => {
            item.addEventListener('click', () => {
                const matchingOptionIndex = [...status.options].findIndex((option) =>
                    option.value === item.dataset.value
                    && option.textContent.trim() === item.textContent.trim()
                );
                if (matchingOptionIndex >= 0) status.selectedIndex = matchingOptionIndex;
                syncStatusMenu();
                closeStatusMenu();
                status.dispatchEvent(new Event('change', { bubbles: true }));
            });
        });

        document.addEventListener('click', (event) => {
            if (!statusMenu.contains(event.target)) closeStatusMenu();
        });

        statusMenu.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                closeStatusMenu();
                statusMenuTrigger.focus();
            }
        });
    }

    if (dateMenu && dateMenuTrigger && dateMenuOptions) {
        dateMenuTrigger.addEventListener('click', () => {
            const willOpen = dateMenuOptions.hidden;
            closeTypeMenu();
            closeStatusMenu();
            dateMenuOptions.hidden = !willOpen;
            dateMenuTrigger.setAttribute('aria-expanded', String(willOpen));
        });

        dateMenuItems.forEach((item) => {
            item.addEventListener('click', () => {
                date.value = item.dataset.value;
                syncDateMenu();
                closeDateMenu();
                date.dispatchEvent(new Event('change', { bubbles: true }));
            });
        });

        document.addEventListener('click', (event) => {
            if (!dateMenu.contains(event.target)) closeDateMenu();
        });

        dateMenu.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                closeDateMenu();
                dateMenuTrigger.focus();
            }
        });
    }

    if (completedBannerMessage && completedBannerCount && completedBannerButton) {
        const completionRows = rows.filter((row) => row.dataset.completionNotification);
        const seenStorageKey = 'course133.completed-notification-seen.v1';
        let seenNotificationIds = [];

        try {
            const savedIds = JSON.parse(window.localStorage.getItem(seenStorageKey) || '[]');
            if (Array.isArray(savedIds)) seenNotificationIds = savedIds.map(String);
        } catch {
            // Keep the completion notice usable when browser storage is unavailable.
        }

        let unseenNotificationIds = completionRows
            .map((row) => row.dataset.completionNotification)
            .filter((notificationId) => !seenNotificationIds.includes(notificationId));

        function updateCompletedBanner() {
            const hasUnseenNotifications = unseenNotificationIds.length > 0;
            completedBannerCount.textContent = String(unseenNotificationIds.length);
            completedBannerMessage.hidden = !hasUnseenNotifications;
            completedBannerButton.hidden = !hasUnseenNotifications;
            if (completedBanner) completedBanner.hidden = !hasUnseenNotifications;
        }

        function markCompletionNotificationsSeen(notificationIds) {
            seenNotificationIds = [...new Set([...seenNotificationIds, ...notificationIds])];
            unseenNotificationIds = unseenNotificationIds.filter((notificationId) => !notificationIds.includes(notificationId));

            try {
                window.localStorage.setItem(seenStorageKey, JSON.stringify(seenNotificationIds));
            } catch {
                // The banner still updates for this page view if storage is unavailable.
            }

            updateCompletedBanner();
        }

        completionRows.forEach((row) => {
            const detailLink = row.querySelector('[data-default-actions] a');
            const notificationId = row.dataset.completionNotification;

            detailLink?.addEventListener('click', () => {
                markCompletionNotificationsSeen([notificationId]);
            });
        });

        completedBannerButton.addEventListener('click', () => {
            const notificationIdsToShow = [...unseenNotificationIds];
            markCompletionNotificationsSeen(notificationIdsToShow);

            rosterOnly = false;
            rosterUpdatesOnly = false;
            newlyCompletedOnly = true;
            newlyCompletedNotificationIds = new Set(notificationIdsToShow);
            formType.value = '';
            status.value = '';
            date.value = '';
            search.value = '';
            filterRows();
        });

        updateCompletedBanner();
    }

    function pageSize() {
        return mobilePagination.matches ? 5 : 10;
    }

    function updatePageInputWidth() {
        const minimumWidth = mobilePagination.matches ? 34 : 36;
        const digits = Math.max(pageInput.value.length, 1);
        pageInput.style.setProperty('--page-input-width', `${minimumWidth + ((digits - 1) * 8)}px`);
    }

    function matchesFilters(row) {
        const term = search.value.trim().toLocaleLowerCase('th');
        const now = new Date();
        const submitted = new Date(`${row.dataset.date}T00:00:00`);
        const sameYear = submitted.getFullYear() === now.getFullYear();
        const matchesDate = !date.value || (sameYear && (date.value === 'year' || submitted.getMonth() === now.getMonth()));
        const contentToSearch = row.dataset.searchContent || row.textContent;

        return contentToSearch.toLocaleLowerCase('th').includes(term)
            && (!formType.value || row.dataset.formType === formType.value)
            && (!status.value || status.value.split(',').includes(row.dataset.status))
            && (!rosterOnly || row.dataset.missingRoster === 'true')
            && (!rosterUpdatesOnly || row.dataset.rosterUpdate === 'true')
            && (!newlyCompletedOnly || newlyCompletedNotificationIds.has(row.dataset.completionNotification))
            && matchesDate;
    }

    function paginationItems(totalPages) {
        if (mobilePagination.matches && totalPages > 5) {
            if (currentPage <= 3) return [1, 2, 3, 'ellipsis', totalPages];
            if (currentPage >= totalPages - 2) return [1, 'ellipsis', totalPages - 2, totalPages - 1, totalPages];

            return [1, 'ellipsis', currentPage, 'ellipsis', totalPages];
        }
        if (totalPages <= 7) return Array.from({ length: totalPages }, (_, index) => index + 1);
        if (currentPage <= 4) return [1, 2, 3, 4, 5, 'ellipsis', totalPages];
        if (currentPage >= totalPages - 3) return [1, 'ellipsis', totalPages - 4, totalPages - 3, totalPages - 2, totalPages - 1, totalPages];

        return [1, 'ellipsis', currentPage - 1, currentPage, currentPage + 1, 'ellipsis', totalPages];
    }

    function renderPagination(totalPages) {
        pageNumbers.replaceChildren();
        paginationItems(totalPages).forEach((item) => {
            if (item === 'ellipsis') {
                const ellipsis = document.createElement('span');
                ellipsis.className = 'request-pagination__ellipsis';
                ellipsis.textContent = '…';
                ellipsis.setAttribute('aria-hidden', 'true');
                pageNumbers.append(ellipsis);
                return;
            }

            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'request-pagination__button';
            button.dataset.page = String(item);
            button.textContent = String(item);
            button.setAttribute('aria-label', `หน้าที่ ${item}`);
            if (item === currentPage) {
                button.classList.add('is-active');
                button.setAttribute('aria-current', 'page');
            }
            pageNumbers.append(button);
        });

        previousPage.disabled = currentPage === 1;
        nextPage.disabled = currentPage === totalPages;
        pageInput.max = String(totalPages);
        pageInput.value = String(currentPage);
        updatePageInputWidth();
    }

    function renderRows() {
        const filteredRows = rows.filter(matchesFilters);
        const size = pageSize();
        const totalPages = Math.max(1, Math.ceil(filteredRows.length / size));
        currentPage = Math.min(Math.max(currentPage, 1), totalPages);
        const firstRow = (currentPage - 1) * size;
        const visibleRows = new Set(filteredRows.slice(firstRow, firstRow + size));

        rows.forEach((row) => {
            row.hidden = !visibleRows.has(row);
            const defaultActions = row.querySelector('[data-default-actions]');
            const rosterAction = row.querySelector('[data-roster-action]');
            if (defaultActions) defaultActions.hidden = rosterOnly && Boolean(rosterAction);
            if (rosterAction) rosterAction.hidden = !rosterOnly;
        });
        const count = filteredRows.length;
        requestList.querySelector('[data-empty-row]').hidden = count !== 0;
        pagination.hidden = count <= size;
        renderPagination(totalPages);
        requestList.querySelector('[data-filter-count]').textContent = `พบ ${count} คำร้อง หน้า ${currentPage} จาก ${totalPages}`;
    }

    function filterRows() {
        currentPage = 1;
        syncTypeMenu();
        syncStatusMenu();
        syncDateMenu();
        renderRows();
    }

    function selectPage(page) {
        const totalPages = Math.max(1, Math.ceil(rows.filter(matchesFilters).length / pageSize()));
        currentPage = Math.min(Math.max(Number(page) || 1, 1), totalPages);
        renderRows();
    }

    function runStandardFilter() {
        rosterOnly = false;
        rosterUpdatesOnly = false;
        newlyCompletedOnly = false;
        filterRows();
    }

    search.addEventListener('input', runStandardFilter);
    formType.addEventListener('change', runStandardFilter);
    status.addEventListener('change', runStandardFilter);
    date.addEventListener('change', runStandardFilter);
    previousPage.addEventListener('click', () => selectPage(currentPage - 1));
    nextPage.addEventListener('click', () => selectPage(currentPage + 1));
    pageNumbers.addEventListener('click', (event) => {
        const button = event.target.closest('[data-page]');
        if (button) selectPage(button.dataset.page);
    });
    goToPage.addEventListener('click', () => selectPage(pageInput.value));
    pageInput.addEventListener('input', () => {
        pageInput.value = pageInput.value.replace(/\D/g, '');
        updatePageInputWidth();
    });
    pageInput.addEventListener('blur', () => {
        if (!pageInput.value) pageInput.value = String(currentPage);
        updatePageInputWidth();
    });
    pageInput.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            selectPage(pageInput.value);
        }
    });
    mobilePagination.addEventListener('change', filterRows);
    requestList.querySelector('[data-filter-officer-pending]')?.addEventListener('click', () => {
        rosterOnly = false;
        rosterUpdatesOnly = false;
        newlyCompletedOnly = false;
        formType.value = '';
        status.value = 'UNDER_OFFICER_REVIEW';
        date.value = '';
        search.value = '';
        filterRows();
    });
    requestList.querySelector('[data-filter-approver-pending]')?.addEventListener('click', () => {
        rosterOnly = false;
        rosterUpdatesOnly = false;
        newlyCompletedOnly = false;
        formType.value = '';
        const pendingApprovalOption = [...status.options].find((option) =>
            option.value === 'PENDING_APPROVAL'
            && !option.hasAttribute('data-default-queue-status')
        );
        status.selectedIndex = pendingApprovalOption?.index ?? 0;
        date.value = '';
        search.value = '';
        filterRows();
    });
    requestList.querySelector('[data-filter-roster]')?.addEventListener('click', () => {
        rosterOnly = true;
        rosterUpdatesOnly = false;
        newlyCompletedOnly = false;
        formType.value = '';
        status.value = '';
        date.value = '';
        search.value = '';
        filterRows();
    });
    requestList.querySelector('[data-filter-roster-updates]')?.addEventListener('click', () => {
        rosterOnly = false;
        rosterUpdatesOnly = true;
        newlyCompletedOnly = false;
        formType.value = '';
        status.value = '';
        date.value = '';
        search.value = '';
        filterRows();
    });
    requestList.querySelector('[data-clear-filter]')?.addEventListener('click', () => {
        rosterOnly = false;
        rosterUpdatesOnly = false;
        newlyCompletedOnly = false;
        formType.value = '';
        const defaultQueueStatus = status.querySelector('[data-default-queue-status]');
        status.value = defaultQueueStatus?.value ?? '';
        date.value = defaultQueueStatus ? '' : 'month';
        search.value = '';
        filterRows();
    });
    syncTypeMenu();
    syncStatusMenu();
    syncDateMenu();
    renderRows();
}

const courseForm = document.getElementById('course-form');
courseForm?.addEventListener('keydown', (event) => {
    const input = event.target;
    if (
        event.defaultPrevented
        || event.key !== 'Enter'
        || event.isComposing
        || !(input instanceof HTMLInputElement)
        || ['button', 'submit', 'radio', 'checkbox', 'file'].includes(input.type)
    ) return;

    const nextButton = courseForm.querySelector('button[type="submit"][name="navigation"][value="next"]');
    if (nextButton) {
        event.preventDefault();
        courseForm.requestSubmit(nextButton);
        return;
    }

    const finishButton = courseForm.querySelector('[data-finish-request]');
    if (finishButton) {
        event.preventDefault();
        finishButton.click();
    }
});

document.querySelectorAll('form').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (event.defaultPrevented) return;
        if (form.dataset.submitting) { event.preventDefault(); return; }
        form.dataset.submitting = 'true';
        event.submitter?.setAttribute('aria-busy', 'true');
    });
});
window.addEventListener('pageshow', () => {
    document.querySelectorAll('form[data-submitting]').forEach((form) => {
        delete form.dataset.submitting;
        form.querySelectorAll('[aria-busy]').forEach((button) => button.removeAttribute('aria-busy'));
    });
});

const officerRejectDialog = document.getElementById('officer-reject-dialog');
if (officerRejectDialog) {
    const entry = officerRejectDialog.querySelector('[data-officer-reject-entry]');
    const confirmStep = officerRejectDialog.querySelector('[data-officer-reject-confirm]');
    const confirmMessage = officerRejectDialog.querySelector('[data-officer-reject-confirm-message]');
    const confirmAction = officerRejectDialog.querySelector('[data-officer-reject-confirm-action]');
    const confirmBack = officerRejectDialog.querySelector('[data-officer-reject-confirm-back]');
    const sendButton = officerRejectDialog.querySelector('[data-officer-reject-send]');
    const cancelButton = officerRejectDialog.querySelector('[data-officer-reject-cancel]');
    const closeButton = officerRejectDialog.querySelector('.modal-close');
    const form = officerRejectDialog.querySelector('form');
    const textarea = form?.querySelector('textarea[name="reason"]');
    let confirmationMode = null;

    function resetOfficerRejectForm() {
        form?.reset();
        if (textarea) {
            textarea.value = '';
            textarea.setCustomValidity('');
            textarea.classList.remove('form-field--error');
        }
        form?.querySelectorAll('.field-error').forEach((message) => { message.hidden = true; });
    }

    function showEntry() {
        confirmationMode = null;
        const h2 = officerRejectDialog.querySelector('.modal-heading h2');
        if (h2) h2.textContent = 'ระบุเหตุผลที่ไม่อนุมัติ';
        if (entry) entry.hidden = false;
        if (confirmStep) confirmStep.hidden = true;
    }

    function showConfirmation(mode) {
        confirmationMode = mode;
        const h2 = officerRejectDialog.querySelector('.modal-heading h2');
        if (h2) {
            h2.textContent = mode === 'submit' ? 'ยืนยันไม่อนุมัติ' : 'ยืนยันการยกเลิก';
        }
        if (entry) entry.hidden = true;
        if (confirmStep) confirmStep.hidden = false;
        if (confirmMessage) {
            confirmMessage.innerHTML = mode === 'submit'
                ? 'ระบบจะบันทึกผลไม่อนุมัติและแจ้งผู้ยื่นคำร้องพร้อมเหตุผลที่ระบุไว้<br>คำร้องนี้จะสิ้นสุดและไม่สามารถแก้ไขได้ คุณต้องการยืนยันใช่หรือไม่?'
                : 'คุณต้องการยกเลิกและกลับไปเลือกผลการตรวจสอบใช่หรือไม่?<br>เหตุผลที่ระบุไว้จะถูกลบออกทั้งหมด';
        }
        if (confirmAction) {
            confirmAction.textContent = mode === 'submit' ? 'ยืนยันไม่อนุมัติ' : 'ยืนยันยกเลิก';
            confirmAction.className = mode === 'submit' ? 'portal-button portal-button--danger' : 'portal-button';
        }
        confirmAction?.focus();
    }

    sendButton?.addEventListener('click', () => {
        if (!textarea?.checkValidity()) {
            textarea?.reportValidity();
            return;
        }
        showConfirmation('submit');
    });

    cancelButton?.addEventListener('click', () => showConfirmation('cancel'));
    closeButton?.addEventListener('click', (event) => {
        event.preventDefault();
        event.stopPropagation();
        showConfirmation('cancel');
    });
    confirmBack?.addEventListener('click', showEntry);

    confirmAction?.addEventListener('click', () => {
        if (confirmationMode === 'submit') {
            form?.requestSubmit();
            return;
        }
        if (confirmationMode === 'cancel') {
            resetOfficerRejectForm();
            showEntry();
            officerRejectDialog.close();
        }
    });

    officerRejectDialog.addEventListener('cancel', (event) => {
        event.preventDefault();
        if (confirmationMode) {
            showEntry();
            return;
        }
        showConfirmation('cancel');
    });
    officerRejectDialog.addEventListener('close', showEntry);
}

const deanRejectDialog = document.getElementById('dean-reject-dialog');
if (deanRejectDialog) {
    const entry = deanRejectDialog.querySelector('[data-dean-reject-entry]');
    const confirmStep = deanRejectDialog.querySelector('[data-dean-reject-confirm]');
    const confirmMessage = deanRejectDialog.querySelector('[data-dean-reject-confirm-message]');
    const confirmAction = deanRejectDialog.querySelector('[data-dean-reject-confirm-action]');
    const confirmBack = deanRejectDialog.querySelector('[data-dean-reject-confirm-back]');
    const sendButton = deanRejectDialog.querySelector('[data-dean-reject-send]');
    const cancelButton = deanRejectDialog.querySelector('[data-dean-reject-cancel]');
    const closeButton = deanRejectDialog.querySelector('.modal-close');
    const form = deanRejectDialog.querySelector('form');
    const textarea = form?.querySelector('textarea[name="reason"]');
    let confirmationMode = null;

    function resetDeanRejectForm() {
        form?.reset();
        if (textarea) {
            textarea.value = '';
            textarea.setCustomValidity('');
            textarea.classList.remove('form-field--error');
        }
        form?.querySelectorAll('.field-error').forEach((message) => { message.hidden = true; });
    }

    function showDeanRejectEntry() {
        confirmationMode = null;
        const heading = deanRejectDialog.querySelector('.modal-heading h2');
        if (heading) heading.textContent = 'ยืนยันไม่รับรองคำร้อง';
        if (entry) entry.hidden = false;
        if (confirmStep) confirmStep.hidden = true;
    }

    function showDeanRejectConfirmation(mode) {
        confirmationMode = mode;
        const heading = deanRejectDialog.querySelector('.modal-heading h2');
        if (heading) {
            heading.textContent = mode === 'submit' ? 'ยืนยันไม่รับรองคำร้อง' : 'ยืนยันการยกเลิก';
        }
        if (entry) entry.hidden = true;
        if (confirmStep) confirmStep.hidden = false;
        if (confirmMessage) {
            confirmMessage.innerHTML = mode === 'submit'
                ? 'คุณต้องการไม่รับรองคำร้องนี้ใช่หรือไม่?<br>ระบบจะแจ้งผลพร้อมเหตุผลให้ผู้ยื่นคำร้องทราบ'
                : 'คุณต้องการยกเลิกการไม่รับรองใช่หรือไม่?<br>เหตุผลที่ระบุไว้จะถูกลบออกทั้งหมด';
        }
        if (confirmAction) {
            confirmAction.textContent = mode === 'submit' ? 'ยืนยันไม่รับรองคำร้อง' : 'ยืนยันยกเลิก';
            confirmAction.className = mode === 'submit' ? 'portal-button portal-button--danger' : 'portal-button';
        }
        confirmAction?.focus();
    }

    sendButton?.addEventListener('click', () => {
        if (!textarea?.checkValidity()) {
            textarea?.reportValidity();
            return;
        }
        showDeanRejectConfirmation('submit');
    });

    cancelButton?.addEventListener('click', () => showDeanRejectConfirmation('cancel'));
    closeButton?.addEventListener('click', (event) => {
        event.preventDefault();
        event.stopPropagation();
        showDeanRejectConfirmation('cancel');
    });
    confirmBack?.addEventListener('click', showDeanRejectEntry);

    confirmAction?.addEventListener('click', () => {
        if (confirmationMode === 'submit') {
            form?.requestSubmit();
            return;
        }
        if (confirmationMode === 'cancel') {
            resetDeanRejectForm();
            showDeanRejectEntry();
            deanRejectDialog.close();
        }
    });

    deanRejectDialog.addEventListener('cancel', (event) => {
        event.preventDefault();
        if (confirmationMode) {
            showDeanRejectEntry();
            return;
        }
        showDeanRejectConfirmation('cancel');
    });
    deanRejectDialog.addEventListener('close', showDeanRejectEntry);
}

document.querySelectorAll('[data-report-filter]').forEach((form) => {
    form.querySelectorAll('select').forEach((select) => {
        select.addEventListener('change', () => form.requestSubmit());
    });
});

document.querySelectorAll('[data-group-mail-admin-copy]').forEach((button) => {
    if (!(button instanceof HTMLButtonElement)) return;

    const form = button.closest('form');
    if (!form) return;
    const label = button.querySelector('[data-group-mail-admin-copy-label]');

    const fieldPairs = [
        ['contact_first', 'group_admin_first'],
        ['contact_last', 'group_admin_last'],
        ['contact_position', 'group_admin_position'],
        ['contact_email', 'group_admin_email'],
        ['contact_phone', 'group_admin_phone'],
    ].map(([sourceName, targetName]) => {
        const source = form.elements.namedItem(sourceName);
        const target = form.elements.namedItem(targetName);

        if (!(source instanceof HTMLInputElement) || !(target instanceof HTMLInputElement)) return null;
        target.dataset.groupMailAdminField = '';

        return { source, target, alwaysReadOnly: target.readOnly };
    }).filter(Boolean);

    const isUsingCoordinator = () => button.getAttribute('aria-pressed') === 'true';

    const syncAdminFields = ({ clear = false } = {}) => {
        const active = isUsingCoordinator();
        fieldPairs.forEach(({ source, target, alwaysReadOnly }) => {
            if (active) target.value = source.value;
            if (clear) target.value = '';
            target.readOnly = active || alwaysReadOnly;
            target.setAttribute('aria-readonly', target.readOnly ? 'true' : 'false');
            target.dispatchEvent(new Event('change', { bubbles: true }));
        });
        if (label) {
            label.textContent = active
                ? 'ยกเลิกการใช้ข้อมูลเดียวกับผู้ประสานงาน'
                : 'ใช้ข้อมูลเดียวกับผู้ประสานงาน';
        }
    };

    button.addEventListener('click', () => {
        const active = !isUsingCoordinator();
        button.setAttribute('aria-pressed', active ? 'true' : 'false');
        syncAdminFields({ clear: !active });
    });
    fieldPairs.forEach(({ source }) => source.addEventListener('input', () => {
        if (isUsingCoordinator()) syncAdminFields();
    }));
    syncAdminFields();
});
