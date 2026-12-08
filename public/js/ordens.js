// public/js/ordens.js
import { protegerPagina } from './guarda.js';
import { apiRequest } from './api.js';
import { iniciarSessaoFirebase, atualizarPatio, removerDoPatio } from './patio.js';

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

const STATUS_DISPONIVEIS = Object.keys(ROTULOS_STATUS);

// Só executa a função quando o usuário para de digitar por "atraso" milissegundos
function debounce(funcao, atraso) {
  let temporizador;
  return (...args) => {
    clearTimeout(temporizador);
    temporizador = setTimeout(() => funcao(...args), atraso);
  };
}

// ---------- Carregamento ----------

async function carregarCaminhoes() {
  selectCaminhao.replaceChildren(new Option('Selecione um caminhão', ''));

  try {
    const caminhoes = await apiRequest('caminhoes.php');

    for (const caminhao of caminhoes) {
      selectCaminhao.appendChild(
        new Option(`${caminhao.placa} · ${caminhao.marca} ${caminhao.modelo}`, caminhao.id)
      );
    }
  } catch (erro) {
    mensagem.textContent = erro.message;
  }
}

async function buscarOrdens() {
  const parametros = new URLSearchParams(new FormData(formFiltros));

  try {
    const ordens = await apiRequest(`ordens.php?${parametros.toString()}`);
    renderizarOrdens(ordens);
  } catch (erro) {
    mensagem.textContent = erro.message;
  }
}

// ---------- Desenho da tabela ----------

function criarCelula(conteudo) {
  const celula = document.createElement('td');
  if (conteudo instanceof Node) {
    celula.appendChild(conteudo);
  } else {
    celula.textContent = conteudo;
  }
  return celula;
}

function renderizarOrdens(ordens) {
  listaOrdens.replaceChildren();

  if (ordens.length === 0) {
    const linha = document.createElement('tr');
    const celula = document.createElement('td');
    celula.colSpan = 8;
    celula.textContent = 'Nenhuma OS encontrada.';
    linha.appendChild(celula);
    listaOrdens.appendChild(linha);
    return;
  }

  for (const ordem of ordens) {
    const linha = document.createElement('tr');

    // "2026-12-04 15:00:00" vira "04/12/2026"
    const data = ordem.data_abertura.slice(0, 10).split('-').reverse().join('/');

    const colunas = [
      ordem.numero,
      ordem.placa,
      `${ordem.marca} ${ordem.modelo}`,
      ordem.cliente_nome,
      ROTULOS_STATUS[ordem.status] ?? ordem.status,
      data,
      `R$ ${Number(ordem.valor_total).toFixed(2)}`,
    ];

    for (const valor of colunas) {
      linha.appendChild(criarCelula(valor));
    }

    linha.appendChild(criarCelula(criarAcoes(ordem)));
    listaOrdens.appendChild(linha);
  }
}

// Monta o seletor de status e os botões da linha, respeitando as regras do servidor
function criarAcoes(ordem) {
  const area = document.createElement('div');

  const bloqueadaParaStatus = ['concluida', 'cancelada'].includes(ordem.status);
  const podeExcluir = ['aberta', 'cancelada'].includes(ordem.status);

  const select = document.createElement('select');
  for (const status of STATUS_DISPONIVEIS) {
    select.appendChild(new Option(ROTULOS_STATUS[status], status, false, status === ordem.status));
  }
  select.disabled = bloqueadaParaStatus;

  const btnSalvar = document.createElement('button');
  btnSalvar.type = 'button';
  btnSalvar.textContent = 'Salvar';
  btnSalvar.disabled = bloqueadaParaStatus;
  btnSalvar.addEventListener('click', () => {
    if (select.value !== ordem.status) {
      alterarStatus(ordem, select.value);
    }
  });

  const btnExcluir = document.createElement('button');
  btnExcluir.type = 'button';
  btnExcluir.textContent = 'Excluir';
  btnExcluir.disabled = !podeExcluir;
  btnExcluir.addEventListener('click', () => excluirOrdem(ordem));

  area.append(select, btnSalvar, btnExcluir);
  return area;
}

// ---------- Sincronização com o pátio (Firebase) ----------

// Espelha a situação da OS no quadro. Concluída ou cancelada sai do pátio.
// Falhas aqui não desfazem o MySQL, que é a fonte da verdade.
async function sincronizarPatio(placa, status, dadosPatio = {}) {
  try {
    await iniciarSessaoFirebase();

    if (['concluida', 'cancelada'].includes(status)) {
      await removerDoPatio(placa);
    } else {
      // merge: true (dentro de atualizarPatio) preserva box e prioridade já gravados
      await atualizarPatio(placa, { status, ...dadosPatio });
    }
    return true;
  } catch (erro) {
    mensagem.textContent = `Alteração salva no MySQL, mas o quadro do pátio não foi atualizado: ${erro.message}`;
    return false;
  }
}

// ---------- Ações ----------

// Trata falhas de alteração. Em conflito (409), recarrega a lista com a versão atual.
async function tratarErro(erro) {
  mensagem.textContent = erro.message;

  if (erro.status === 409) {
    await buscarOrdens();
  }
}

async function alterarStatus(ordem, novoStatus) {
  mensagem.textContent = 'Salvando status...';

  let atualizada;
  try {
    atualizada = await apiRequest('ordens.php', 'PUT', {
      numero: ordem.numero,
      versao: ordem.versao,
      acao: 'status',
      status: novoStatus,
    });
  } catch (erro) {
    await tratarErro(erro);
    return;
  }

  const sincronizou = await sincronizarPatio(atualizada.placa, atualizada.status);
  if (sincronizou) {
    mensagem.textContent = `OS ${atualizada.numero}: status alterado para ${ROTULOS_STATUS[atualizada.status]}.`;
  }

  await buscarOrdens();
}

async function excluirOrdem(ordem) {
  if (!window.confirm(`Excluir a OS ${ordem.numero}? Esta ação não pode ser desfeita.`)) {
    return;
  }

  mensagem.textContent = 'Excluindo OS...';

  try {
    await apiRequest('ordens.php', 'DELETE', {
      numero: ordem.numero,
      versao: ordem.versao,
    });
  } catch (erro) {
    await tratarErro(erro);
    return;
  }

  try {
    await iniciarSessaoFirebase();
    await removerDoPatio(ordem.placa);
  } catch (erro) {
    mensagem.textContent = `OS ${ordem.numero} excluída, mas o quadro do pátio não foi atualizado: ${erro.message}`;
    await buscarOrdens();
    return;
  }

  mensagem.textContent = `OS ${ordem.numero} excluída.`;
  await buscarOrdens();
}

// ---------- Abertura de OS ----------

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

  const sincronizou = await sincronizarPatio(os.placa, 'aberta', {
    box: campos.get('box'),
    prioridade: campos.get('prioridade'),
    numeroOS: os.numero,
  });

  if (sincronizou) {
    mensagem.textContent = `OS ${os.numero} aberta. Total: R$ ${os.valor_total.toFixed(2)}.`;
  }

  form.reset();
  await carregarCaminhoes();
  await buscarOrdens();
});

// ---------- Eventos de filtro e inicialização ----------

formFiltros.addEventListener('input', debounce(buscarOrdens, 300));

btnLimpar.addEventListener('click', () => {
  formFiltros.reset();
  buscarOrdens();
});

protegerPagina().then((usuario) => {
  if (usuario) {
    carregarCaminhoes();
    buscarOrdens();
  }
});