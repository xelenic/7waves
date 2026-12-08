import { attachKeyboard } from './keyboard';
import { post } from './post';

/**
 * Run the form where guests type their name, WhatsApp number and bill number.
 *
 * @param {ReturnType<typeof import('./screens').createScreens>} screens
 * @param {string} url where the details are sent
 * @param {(answer: object) => void} onSaved
 */
export function createDetailsForm(screens, url, onSaved) {
    const form = document.getElementById('details-form');
    attachKeyboard(document.getElementById('keyboard'), form);

    const showErrors = (errors) => {
        for (const field of ['name', 'whatsapp', 'bill_number']) {
            const message = document.getElementById(`${field}-error`);
            message.textContent = errors[field]?.[0] ?? '';
            message.hidden = !errors[field];
            form.elements[field].setAttribute('aria-invalid', Boolean(errors[field]));
        }

        const formError = document.getElementById('form-error');
        formError.textContent = errors.form ?? '';
        formError.hidden = !errors.form;

        form.querySelector('[aria-invalid="true"]')?.focus();
    };

    form.addEventListener('input', ({ target }) => {
        target.setAttribute('aria-invalid', false);
        document.getElementById(`${target.name}-error`).hidden = true;
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const submitButton = form.querySelector('[type="submit"]');
        const currentVisit = screens.visit;

        if (submitButton.disabled) {
            return;
        }

        submitButton.disabled = true;

        try {
            const answer = await post(url, new FormData(form));

            if (currentVisit === screens.visit) {
                onSaved(answer);
            }
        } catch (error) {
            if (currentVisit === screens.visit) {
                showErrors(error.errors ?? { form: error.status === 403 ? error.message : 'We could not save your entry. Please try again.' });
            }
        } finally {
            submitButton.disabled = false;
        }
    });

    return {
        focus: () => form.elements.name.focus(),
        guestName: () => form.elements.name.value.trim(),
        clear() {
            form.reset();
            showErrors({});
        },
    };
}
