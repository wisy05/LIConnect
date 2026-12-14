/**
 * Small progressive enhancements for the Blade UI. Everything still works
 * without JavaScript; these only improve the experience.
 */

// Mobile sidebar toggle for the portal layout.
const sidebar = document.querySelector('[data-sidebar]');
const backdrop = document.querySelector('[data-sidebar-backdrop]');

const setSidebar = (open) => {
    sidebar?.toggleAttribute('data-open', open);
    backdrop?.classList.toggle('hidden', !open);
};

document.querySelectorAll('[data-sidebar-toggle]').forEach((button) => {
    button.addEventListener('click', () => setSidebar(!sidebar?.hasAttribute('data-open')));
});

backdrop?.addEventListener('click', () => setSidebar(false));

// <x-ui.modal>: open with [data-modal-open="id"], close with [data-modal-close],
// Esc, or a click on the backdrop.
document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-modal-open]');

    if (opener) {
        event.preventDefault();
        document.getElementById(opener.dataset.modalOpen)?.showModal();

        return;
    }

    if (event.target.closest('[data-modal-close]')) {
        event.target.closest('dialog')?.close();

        return;
    }

    if (event.target instanceof HTMLDialogElement) {
        event.target.close();
    }
});

// Open a modal straight away when the page loads with a matching #hash
// (e.g. after validation errors redirect back to the form).
const hashTarget = document.getElementById(window.location.hash.slice(1));

if (hashTarget instanceof HTMLDialogElement) {
    hashTarget.showModal();
}

// Show the chosen file name inside <x-form.file> drop zones.
document.addEventListener('change', (event) => {
    const input = event.target;

    if (!(input instanceof HTMLInputElement)) {
        return;
    }

    // Keep the <x-form.multi-select> summary in sync with its checkboxes.
    const multiSelect = input.closest('[data-multi-select]');

    if (multiSelect) {
        const summary = multiSelect.querySelector('[data-multi-select-summary]');
        const labels = [...multiSelect.querySelectorAll('input:checked')].map((box) => box.dataset.label);

        summary.textContent = labels.length ? labels.join(', ') : summary.dataset.placeholder;
        summary.classList.toggle('text-fg', labels.length > 0);
        summary.classList.toggle('text-fg-muted', labels.length === 0);

        return;
    }

    if (input.type !== 'file') {
        return;
    }

    const label = input.closest('label')?.querySelector('[data-file-label]');

    if (label && input.files?.length) {
        label.textContent = [...input.files].map((file) => file.name).join(', ');
    }
});

// Keep "Verify Selected (n)" in sync with the ticked logbook entries.
const verifyCountButton = document.querySelector('[data-verify-count]');

if (verifyCountButton) {
    const form = document.getElementById(verifyCountButton.getAttribute('form'));
    const baseLabel = verifyCountButton.textContent.trim();
    const updateVerifyCount = () => {
        const count = form?.querySelectorAll('input[name="entries[]"]:checked').length ?? 0;

        verifyCountButton.textContent = count ? `${baseLabel} (${count})` : baseLabel;
    };

    form?.addEventListener('change', updateVerifyCount);
    updateVerifyCount();
}

// Live score + grade on the supervisor evaluation form.
const evaluationForm = document.querySelector('[data-evaluation-form]');
const gradeScale = document.querySelector('[data-grade-scale]');

if (evaluationForm && gradeScale) {
    const grades = Object.entries(JSON.parse(gradeScale.dataset.gradeScale));
    const maxTotal = Number(gradeScale.dataset.criteriaCount) * Number(gradeScale.dataset.maxRating);
    const scoreLabel = document.querySelector('[data-score]');
    const gradeLabel = gradeScale.querySelector('p:last-child');
    const progressBar = gradeScale.querySelector('[role="progressbar"]');

    evaluationForm.addEventListener('change', () => {
        const total = [...evaluationForm.querySelectorAll('input[type="radio"]:checked')]
            .reduce((sum, input) => sum + Number(input.value), 0);
        const score = Math.round((total / maxTotal) * 100);

        scoreLabel.textContent = score;
        gradeLabel.textContent = grades.find(([, minimum]) => score >= minimum)?.[0] ?? '';
        progressBar.setAttribute('aria-valuenow', score);
        progressBar.firstElementChild.style.width = `${score}%`;
    });
}

// "Download PDF": open the browser print dialog (save as PDF).
document.querySelectorAll('[data-print]').forEach((button) => {
    button.addEventListener('click', () => window.print());
});

if (new URLSearchParams(window.location.search).has('print')) {
    window.addEventListener('load', () => window.print());
}

// Lecturer "Record supervision visit": far-location warning + meeting link for online visits.
const visitForm = document.querySelector('[data-visit-form]');

if (visitForm) {
    const studentSelect = visitForm.querySelector('[data-visit-student]');
    const modeSelect = visitForm.querySelector('[data-visit-mode]');
    const linkField = visitForm.querySelector('[data-visit-link]')?.closest('div.flex-col') ?? null;
    const warning = visitForm.querySelector('[data-visit-warning]');
    const updateVisitForm = () => {
        const option = studentSelect.selectedOptions[0];
        const estimate = Number(option?.dataset.estimate ?? 0);
        const cap = Number(option?.dataset.cap ?? 0);

        warning.querySelectorAll('[data-visit-location]').forEach((node) => { node.textContent = option?.dataset.location ?? ''; });
        warning.querySelector('[data-visit-estimate]').textContent = estimate;
        warning.querySelector('[data-visit-cap]').textContent = cap;
        warning.hidden = estimate <= cap;
        linkField?.toggleAttribute('hidden', modeSelect.value !== 'online');
    };

    visitForm.addEventListener('change', updateVisitForm);
    updateVisitForm();
}

// Lecturer "New Expense Claim": add/remove rows, mileage, total and limit check.
const claimForm = document.querySelector('[data-claim-form]');

if (claimForm) {
    const rate = Number(claimForm.dataset.rate);
    const visitSelect = claimForm.querySelector('[data-claim-visit]');
    const template = claimForm.querySelector('[data-claim-template]');
    const totalRow = claimForm.querySelector('[data-claim-total-row]');
    const money = (value) => value.toLocaleString('en-MY', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const setText = (selector, text) => claimForm.querySelectorAll(selector).forEach((node) => { node.textContent = text; });

    const updateClaim = () => {
        const option = visitSelect.selectedOptions[0];
        const distance = Number(option?.dataset.distance ?? 0);
        // Claim capping of the visit's state ('' = state unknown: nothing can be claimed).
        const hasCap = (option?.dataset.cap ?? '') !== '';
        const limit = hasCap ? Number(option.dataset.cap) : 0;
        const mileage = Math.round(distance * rate * 100) / 100;
        const items = [...claimForm.querySelectorAll('[data-claim-amount]')]
            .filter((input) => !input.closest('template'))
            .reduce((sum, input) => sum + (Number(input.value) || 0), 0);
        const total = Math.round((mileage + items) * 100) / 100;
        const usage = claimForm.querySelector('[data-claim-usage]');
        const bar = usage.querySelector('[role="progressbar"]');

        setText('[data-claim-mode]', option?.dataset.mode ?? '');
        setText('[data-claim-status]', option?.dataset.status ?? '');
        setText('[data-claim-distance]', distance);
        setText('[data-claim-mileage]', money(mileage));
        setText('[data-claim-total]', money(total));
        setText('[data-claim-remaining]', money(Math.max(0, limit - total)));
        setText('[data-claim-zone]', option?.dataset.zone ?? '');
        setText('[data-claim-cap]', hasCap ? money(limit) : '—');

        const isOver = !hasCap || total > limit;
        const percent = limit > 0 ? (total / limit) * 100 : 100;

        usage.querySelector('p:last-child').textContent = `${Math.round(percent)}%`;
        bar.setAttribute('aria-valuemax', Math.max(1, limit));
        bar.setAttribute('aria-valuenow', Math.min(total, limit));
        bar.firstElementChild.style.width = `${Math.min(100, percent)}%`;
        claimForm.querySelector('[data-claim-within]').hidden = isOver;
        claimForm.querySelector('[data-claim-over]').hidden = !isOver;
    };

    claimForm.addEventListener('input', updateClaim);
    claimForm.addEventListener('change', updateClaim);

    claimForm.querySelector('[data-claim-add]').addEventListener('click', () => {
        const html = template.innerHTML.replaceAll('__INDEX__', String(Date.now()));

        totalRow.insertAdjacentHTML('beforebegin', html);
        totalRow.previousElementSibling.querySelector('select')?.focus();
    });

    claimForm.addEventListener('click', (event) => {
        const remove = event.target.closest('[data-claim-remove]');

        if (remove) {
            remove.closest('[data-claim-item]').remove();
            updateClaim();
        }
    });
}

// Submit small GET forms (e.g. "Added from" on Add Company) when a select changes.
document.querySelectorAll('[data-auto-submit]').forEach((control) => {
    control.addEventListener('change', () => control.form?.submit());
});

// Admin "Supervisor Assignment": live "n students selected" count.
const assignCount = document.querySelector('[data-assign-count]');

if (assignCount) {
    const updateAssignCount = () => {
        assignCount.textContent = document.querySelectorAll('input[form="assign-form"][name="students[]"]:checked').length;
    };

    document.addEventListener('change', (event) => {
        if (event.target.matches('input[form="assign-form"]')) {
            updateAssignCount();
        }
    });
}

// Admin "Add Company": add branch rows to the list (submitted with the main form).
const branchList = document.querySelector('[data-branch-list]');

if (branchList) {
    const branchForm = document.querySelector('[data-branch-form]');
    const nameInput = branchForm.querySelector('[name="new_branch_name"]');
    const addressInput = branchForm.querySelector('[name="new_branch_address"]');
    const icon = document.querySelector('[data-branch-icon]')?.innerHTML ?? '';

    document.querySelector('[data-branch-add]').addEventListener('click', () => {
        branchForm.hidden = false;
        nameInput.focus();
    });

    branchForm.querySelector('[data-branch-save]').addEventListener('click', () => {
        const name = nameInput.value.trim();

        if (!name) {
            nameInput.focus();

            return;
        }

        const index = Date.now();
        const item = document.createElement('li');
        item.className = 'flex items-start gap-3';
        item.innerHTML = `${icon}
            <div class="flex min-w-0 flex-1 flex-col">
                <span class="text-body font-semibold text-fg"></span>
                <span class="text-small font-medium text-fg-secondary"></span>
            </div>
            <input type="hidden" form="company-form" name="branches[${index}][name]">
            <input type="hidden" form="company-form" name="branches[${index}][address]">`;
        item.querySelector('span.text-body').textContent = name;
        item.querySelector('span.text-small').textContent = addressInput.value.trim();
        item.querySelector(`[name="branches[${index}][name]"]`).value = name;
        item.querySelector(`[name="branches[${index}][address]"]`).value = addressInput.value.trim();
        branchList.append(item);

        nameInput.value = '';
        addressInput.value = '';
        branchForm.hidden = true;
    });
}

// Reload the page with a select's value in the query string, e.g. the
// company picker on "Generate Application Letter" refreshes its positions.
document.querySelectorAll('[data-reload-with]').forEach((select) => {
    select.addEventListener('change', () => {
        const url = new URL(window.location.href);

        url.searchParams.set(select.dataset.reloadWith, select.value);
        window.location.assign(url);
    });
});

// Student "Generate Application Letter": refresh the preview when the company, position or language changes.
document.querySelectorAll('[data-letter-preview]').forEach((select) => {
    select.addEventListener('change', () => {
        if (select.name === 'company') {
            select.form?.querySelector('select[name="position"]')?.setAttribute('disabled', 'disabled');
        }

        document.querySelector('[data-letter-preview-button]')?.click();
    });
});

// Submit POST forms only once: a double click or an impatient second click would send the
// same decision twice (the second request then fails because the record already changed).
// Buttons are dimmed rather than disabled so the clicked button's name/value is still sent.
const submitButtonsOf = (form) => [
    ...form.querySelectorAll('button[type="submit"], input[type="submit"]'),
    ...(form.id ? document.querySelectorAll(`[type="submit"][form="${form.id}"]`) : []),
];

const releaseForm = (form) => {
    delete form.dataset.submitting;
    submitButtonsOf(form).forEach((button) => {
        button.classList.remove('opacity-60', 'pointer-events-none');
        button.removeAttribute('aria-busy');
    });
};

document.addEventListener('submit', (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement) || event.defaultPrevented) {
        return;
    }

    const method = (event.submitter?.getAttribute('formmethod') || form.getAttribute('method') || 'get').toLowerCase();

    if (method !== 'post') {
        return;
    }

    if (form.dataset.submitting === '1') {
        event.preventDefault();

        return;
    }

    form.dataset.submitting = '1';
    submitButtonsOf(form).forEach((button) => button.classList.add('opacity-60', 'pointer-events-none'));
    event.submitter?.setAttribute('aria-busy', 'true');

    // Safety net, e.g. when the response is a file download and the page stays open.
    setTimeout(() => releaseForm(form), 10000);
});

// Coming back with the browser's Back button restores the page from cache: unlock its forms.
window.addEventListener('pageshow', (event) => {
    if (event.persisted) {
        document.querySelectorAll('form[data-submitting]').forEach(releaseForm);
    }
});

// Scrollable lists: bring the selected item (aria-current) into view on page load.
document.querySelectorAll('[data-scroll-active]').forEach((list) => {
    const active = list.querySelector('[aria-current]')?.closest('li');

    if (active) {
        list.scrollTop = active.offsetTop - list.offsetTop - list.clientHeight / 2 + active.clientHeight / 2;
    }
});
