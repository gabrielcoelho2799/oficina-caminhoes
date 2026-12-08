// public/js/caminhoes.js
import { protegerPagina } from './guarda.js';
import { apiRequest } from './api.js';

const form = document.getElementById('form-caminhao');
const mensagem = document.getElementById('mensagem');
const lista = document.getElementById('lista-caminhoes');

function renderizarLista(caminhoes) {
  lista.replaceChildren();

  for (const caminhao of caminhoes) {
    const linha = document.createElement('tr');

    for (const valor of [caminhao.placa, caminhao.marca, caminhao.modelo, caminhao.cliente_nome]) {
      const celula = document.createElement('td');
      celula.textContent = valor ?? '';
      linha.appendChild(celula);
    }

    lista.appendChild(linha);
  }
}

async function carregarLista() {
  try {
    const caminhoes = await apiRequest('caminhoes.php');
    renderizarLista(caminhoes);
  } catch (erro) {
    mensagem.textContent = erro.message;
  }
}

form.addEventListener('submit', async (evento) => {
  evento.preventDefault();
  mensagem.textContent = 'Salvando...';

  const dados = Object.fromEntries(new FormData(form));

  try {
    await apiRequest('caminhoes.php', 'POST', dados);
    mensagem.textContent = 'Caminhão cadastrado com sucesso.';
    form.reset();
    await carregarLista();
  } catch (erro) {
    mensagem.textContent = erro.message;
  }
});

// Só carrega a lista depois de confirmar o login
protegerPagina().then((usuario) => {
  if (usuario) {
    carregarLista();
  }
});