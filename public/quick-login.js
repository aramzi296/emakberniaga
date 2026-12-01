const quickLogin = document.getElementById('quick-login');
const loginForm = quickLogin.closest('form');

for (const button of quickLogin.querySelectorAll('button[data-number]')) {
    button.addEventListener('click', () => {
        loginForm.elements.whatsapp_number.value = button.dataset.number;
        loginForm.elements.password.value = quickLogin.dataset.password;
    });
}
