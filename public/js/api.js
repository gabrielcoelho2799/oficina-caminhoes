// public/js/api.js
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
    resposta = await fetch(`api/${endpoint}`, opcoes);
  } catch (erroRede) {
    throw new Error('Não foi possível conectar ao servidor.');
  }

  const texto = await resposta.text();

  let corpo;
  try {
    corpo = JSON.parse(texto);
  } catch (erroJson) {
    throw new Error(
      `Resposta inválida (HTTP ${resposta.status}). Verifique se "${endpoint}" existe em public/api/.`
    );
  }

  if (!corpo.ok) {
    throw new Error(corpo.erro || 'Erro desconhecido.');
  }

  return corpo.dados;
}