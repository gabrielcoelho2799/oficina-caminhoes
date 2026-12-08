// public/js/index.js
import { protegerPagina } from './guarda.js';
import { iniciarSessaoFirebase, ouvirPatio, ouvirRecados, enviarRecado } from './patio.js';

const statusPatio = document.getElementById('status-patio');
const quadro = document.getElementById('quadro');
const formRecado = document.getElementById('form-recado');
const listaRecados = document.getElementById('lista-recados');

function desenharQuadro(itens) {
  quadro.replaceChildren();

  if (itens.length === 0) {
    quadro.textContent = 'Nenhum caminhão no pátio.';
    return;
  }

  for (const item of itens) {
    const card = document.createElement('div');
    card.className = 'card';

    const titulo = document.createElement('strong');
    titulo.textContent = `Box ${item.box ?? '-'} · ${item.placa}`;

    const detalhe = document.createElement('p');
    detalhe.textContent = `${item.status ?? 'sem status'} | prioridade: ${item.prioridade ?? 'normal'}`;

    card.append(titulo, detalhe);
    quadro.appendChild(card);
  }
}

function desenharRecados(recados) {
  listaRecados.replaceChildren();

  for (const recado of recados) {
    const li = document.createElement('li');
    li.textContent = `${recado.autor}: ${recado.texto}`;
    listaRecados.appendChild(li);
  }
}

async function iniciar() {
  try {
    await iniciarSessaoFirebase();
    statusPatio.textContent = 'Quadro em tempo real ativo.';
    ouvirPatio(desenharQuadro);
    ouvirRecados(desenharRecados);
  } catch (erro) {
    statusPatio.textContent = `Falha ao conectar ao Firebase: ${erro.message}`;
  }
}

formRecado.addEventListener('submit', async (evento) => {
  evento.preventDefault();
  const dados = Object.fromEntries(new FormData(formRecado));

  try {
    await enviarRecado(dados.autor, dados.texto);
    formRecado.elements.texto.value = '';
  } catch (erro) {
    statusPatio.textContent = `Não foi possível enviar o recado: ${erro.message}`;
  }
});

protegerPagina().then((usuario) => {
  if (usuario) {
    iniciar();
  }
});