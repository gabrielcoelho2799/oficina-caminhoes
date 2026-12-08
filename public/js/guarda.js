// public/js/guarda.js
import { apiRequest } from './api.js';

// Confere a sessão. Sem login, leva o usuário para a tela de login.
export async function protegerPagina() {
  let usuario;
  try {
    usuario = await apiRequest('sessao.php');
  } catch (erro) {
    window.location.href = 'login.html';
    return null;
  }

  document.body.classList.add(`perfil-${usuario.perfil}`);
  adicionarBotaoSair();
  return usuario;
}

function adicionarBotaoSair() {
  const nav = document.querySelector('header nav');
  if (!nav) return;

  const botao = document.createElement('button');
  botao.type = 'button';
  botao.textContent = 'Sair';

  botao.addEventListener('click', async () => {
    try {
      await apiRequest('logout.php', 'POST');
    } catch (erro) {
      // Mesmo que a chamada falhe, o usuário sai da tela
    }
    window.location.href = 'login.html';
  });

  nav.appendChild(botao);
}