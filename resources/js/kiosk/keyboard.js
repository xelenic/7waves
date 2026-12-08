const BACKSPACE = '⌫';
const NEXT = 'Next';
const SPACE = 'Space';

const LAYOUTS = {
    name: [[...'QWERTYUIOP'], [...'ASDFGHJKL'], [...'ZXCVBNM', BACKSPACE], ["'", '-', '.', SPACE, NEXT]],
    phone: [['1', '2', '3'], ['4', '5', '6'], ['7', '8', '9'], ['+', '0', BACKSPACE]],
    bill: [[...'1234567890'], [...'QWERTYUIOP'], [...'ASDFGHJKL'], [...'ZXCVBNM', '-', '/', BACKSPACE]],
};

const WIDE_KEYS = { [BACKSPACE]: 'key-wide', [NEXT]: 'key-wide', [SPACE]: 'key-space' };

/**
 * On-screen keyboard that types into whichever form field has focus.
 *
 * A kiosk often has no keyboard of its own, and the fields use inputmode="none"
 * so a touch keyboard from the operating system never covers the form.
 */
export function attachKeyboard(container, form) {
    const inputs = [...form.querySelectorAll('[data-keyboard]')];
    let activeInput = inputs[0];

    const show = (input) => {
        activeInput = input;

        if (container.dataset.layout === input.dataset.keyboard) {
            return;
        }

        container.dataset.layout = input.dataset.keyboard;
        container.replaceChildren(...LAYOUTS[input.dataset.keyboard].map(buildRow));
    };

    const press = (key) => {
        if (key === NEXT) {
            inputs[inputs.indexOf(activeInput) + 1]?.focus();
            return;
        }

        const { selectionStart: start, selectionEnd: end, value, maxLength } = activeInput;

        if (key === BACKSPACE) {
            activeInput.setRangeText('', start === end ? Math.max(0, start - 1) : start, end, 'end');
        } else if (value.length - (end - start) < maxLength) {
            activeInput.setRangeText(textFor(key, value.slice(0, start)), start, end, 'end');
        }

        activeInput.dispatchEvent(new Event('input', { bubbles: true }));
    };

    const textFor = (key, textBefore) => {
        if (key === SPACE) {
            return ' ';
        }

        const isInsideWord = activeInput.dataset.keyboard === 'name' && /[^\s.'-]$/.test(textBefore);

        return isInsideWord ? key.toLowerCase() : key;
    };

    // Acting on pointerdown keeps the focus and caret in the field, and feels faster than click.
    container.addEventListener('pointerdown', (event) => {
        event.preventDefault();
        const key = event.target.closest('[data-key]')?.dataset.key;

        if (key) {
            press(key);
        }
    });
    container.addEventListener('mousedown', (event) => event.preventDefault());

    inputs.forEach((input) => input.addEventListener('focus', () => show(input)));
    show(activeInput);
}

function buildRow(keys) {
    const row = document.createElement('div');
    row.className = 'keyboard-row';

    row.append(
        ...keys.map((key) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.tabIndex = -1;
            button.className = `key ${WIDE_KEYS[key] ?? ''}`;
            button.dataset.key = key;
            button.textContent = key;

            if (key === BACKSPACE) {
                button.setAttribute('aria-label', 'Delete');
            }

            return button;
        }),
    );

    return row;
}
