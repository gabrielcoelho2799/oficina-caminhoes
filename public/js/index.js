// public/js/index.js
import { apiRequest } from './api.js';

const status = document.getElementById('status');
const botao = document.getElementById('btn-testar');
const resultado = document.getElementById('resultado');

async function testarApi() {
  try {
    const caminhoes = await apiRequest('teste.php');
    status.textContent = 'Conexão OK.';
    resultado.textContent = JSON.stringify(caminhoes, null, 2);
  } catch (erro) {
    status.textContent = erro.message;
  }
}

botao.addEventListener('click', testarApi);
testarApi();