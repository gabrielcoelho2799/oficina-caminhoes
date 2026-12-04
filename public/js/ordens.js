// public/js/ordens.js
import { apiRequest } from './api.js';
import { iniciarSessaoFirebase, atualizarPatio } from './patio.js';

const form = document.getElementById('form-os');
const selectCaminhao = document.getElementById('caminhao_id');
const mensagem = document.getElementById('mensagem');
const formFiltros = document.getElementById('form-filtros');
const listaOrdens = document.getElementById('lista-ordens');
const btnLimpar = document.getElementById('btn-limpar');

const ROTULOS_STATUS = {
  aberta: 'Aberta',
  em_andamento: 'Em andamento',
  aguardando_peca: 'Aguardando peça',
  concluida: 'Concluída',
  cancelada: 'Cancelada',
};

// Só executa a função quando o usuário para de digitar por "atraso" milissegundos
function debounce(funcao, atraso) {
  let temporizador;
  return (...args) => {
    clearTimeout(temporizador);
    temporizador = setTimeout(() => funcao(...args), atraso);
  };
}

async function carregarCaminhoes() {
  selectCaminhao.replaceChildren(new Option('Selecione um caminhão', ''));

  try {
    const caminhoes = await apiRequest('caminhoes.php');

    for (const caminhao of caminhoes) {
      const opcao = new Option(
        `${caminhao.placa} · ${caminhao.marca} ${caminhao.modelo}`,
        caminhao.id
      );
      selectCaminhao.appendChild(opcao);
    }
  } catch (erro) {
    mensagem.textContent = erro.message;
  }
}

async function buscarOrdens() {
  // FormData lê os filtros; URLSearchParams converte em "placa=ABC&status=aberta"
  const parametros = new URLSearchParams(new FormData(formFiltros));

  try {
    const ordens = await apiRequest(`ordens.php?${parametros.toString()}`);
    renderizarOrdens(ordens);
  } catch (erro) {
    mensagem.textContent = erro.message;
  }
}

function renderizarOrdens(ordens) {
  listaOrdens.replaceChildren();

  if (ordens.length === 0) {
    const linha = document.createElement('tr');
    const celula = document.createElement('td');
    celula.colSpan = 7;
    celula.textContent = 'Nenhuma OS encontrada.';
    linha.appendChild(celula);
    listaOrdens.appendChild(linha);
    return;
  }

  for (const ordem of ordens) {
    const linha = document.createElement('tr');

    // "2026-12-04 15:00:00" vira "04/12/2026"
    const data = ordem.data_abertura.slice(0, 10).split('-').reverse().join('/');

    const valores = [
      ordem.numero,
      ordem.placa,
      `${ordem.marca} ${ordem.modelo}`,
      ordem.cliente_nome,
      ROTULOS_STATUS[ordem.status] ?? ordem.status,
      data,
      `R$ ${Number(ordem.valor_total).toFixed(2)}`,
    ];

    for (const valor of valores) {
      const celula = document.createElement('td');
      celula.textContent = valor;
      linha.appendChild(celula);
    }

    listaOrdens.appendChild(linha);
  }
}

form.addEventListener('submit', async (evento) => {
  evento.preventDefault();
  mensagem.textContent = 'Abrindo OS...';

  const campos = new FormData(form);

  const dados = {
    caminhao_id: campos.get('caminhao_id'),
    km_entrada: campos.get('km_entrada'),
    data_previsao: campos.get('data_previsao'),
    relato_cliente: campos.get('relato_cliente'),
    itens: [{
      tipo: campos.get('item_tipo'),
      descricao: campos.get('item_descricao'),
      quantidade: campos.get('item_quantidade'),
      valor_unitario: campos.get('item_valor'),
    }],
  };

  let os;
  try {
    os = await apiRequest('ordens.php', 'POST', dados);
  } catch (erro) {
    mensagem.textContent = erro.message;
    return;
  }

  // A OS já está gravada no MySQL. Só depois atualizamos o quadro do Firebase.
  try {
    await iniciarSessaoFirebase();
    await atualizarPatio(os.placa, {
      box: campos.get('box'),
      status: 'aberta',
      prioridade: campos.get('prioridade'),
      numeroOS: os.numero,
    });
    mensagem.textContent = `OS ${os.numero} aberta. Total: R$ ${os.valor_total.toFixed(2)}.`;
  } catch (erro) {
    mensagem.textContent = `OS ${os.numero} salva, mas o quadro do pátio não foi atualizado: ${erro.message}`;
  }

  form.reset();
  await carregarCaminhoes();
  await buscarOrdens();
});

// Qualquer mudança nos filtros dispara a busca, com espera de 300 ms
formFiltros.addEventListener('input', debounce(buscarOrdens, 300));

btnLimpar.addEventListener('click', () => {
  formFiltros.reset();
  buscarOrdens();
});

carregarCaminhoes();
buscarOrdens();