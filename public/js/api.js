// public/js/api.js
// Único ponto de comunicação com os endpoints PHP.

export async function apiRequest(endpoint, metodo = 'GET', dados = null) {
  const opcoes = {
    method: metodo,
    headers: { 'Content-Type': 'application/json' },
  };

  if (dados !== null && metodo !== 'GET') {
    opcoes.body = JSON.stringify(dados);
  }

  let resposta;
  try {
    // Caminho relativo: funciona em localhost e na hospedagem
    resposta = await fetch(`api/${endpoint}`, opcoes);
  } catch (erroRede) {
    throw new Error('Não foi possível conectar ao servidor.');
  }

  const corpo = await resposta.json();

  if (!corpo.ok) {
    throw new Error(corpo.erro || 'Erro desconhecido.');
  }

  return corpo.dados;
}