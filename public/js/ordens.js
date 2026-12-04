// public/js/ordens.js
import { apiRequest } from './api.js';
import { iniciarSessaoFirebase, atualizarPatio } from './patio.js';

const form = document.getElementById('form-os');
const selectCaminhao = document.getElementById('caminhao_id');
const mensagem = document.getElementById('mensagem');

async function carregarCaminhoes() {
  // Limpa o select antes de preencher, para não duplicar opções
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
});

carregarCaminhoes(); 