// public/js/login.js
import { apiRequest } from './api.js';

const form = document.getElementById('form-login');
const mensagem = document.getElementById('mensagem');

form.addEventListener('submit', async (evento) => {
  evento.preventDefault();
  mensagem.textContent = 'Entrando...';

  const campos = new FormData(form);

  try {
    await apiRequest('login.php', 'POST', {
      email: campos.get('email'),
      senha: campos.get('senha'),
    });

    // Login aceito pelo servidor: segue para o pátio
    window.location.href = 'index.html';
  } catch (erro) {
    mensagem.textContent = erro.message;
  }
});