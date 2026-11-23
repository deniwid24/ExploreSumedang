const toggle = document.querySelector('[data-partner-password-toggle]');
const confirmation = toggle && document.getElementById(toggle.getAttribute('aria-controls'));

if (confirmation instanceof HTMLInputElement && confirmation.type === 'password') {
    toggle.addEventListener('click', () => {
        const reveal = confirmation.type === 'password';

        confirmation.type = reveal ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', String(reveal));
    });

    toggle.hidden = false;
}
