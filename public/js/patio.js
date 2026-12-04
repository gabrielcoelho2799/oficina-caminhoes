// public/js/patio.js
import { db, auth } from './firebase-config.js';
import {
  signInAnonymously,
} from 'https://www.gstatic.com/firebasejs/13.4.0/firebase-auth.js';
import {
  collection, doc, query, orderBy, onSnapshot,
  setDoc, addDoc, deleteDoc, serverTimestamp,
} from 'https://www.gstatic.com/firebasejs/13.4.0/firebase-firestore.js';

// Entra no Firebase de forma anônima, se ainda não houver sessão
export async function iniciarSessaoFirebase() {
  if (!auth.currentUser) {
    await signInAnonymously(auth);
  }
}

export function ouvirPatio(callback) {
  // Sem orderBy: todos os documentos chegam, inclusive os que não têm "box"
  const consulta = collection(db, 'patio');

  return onSnapshot(consulta, (snapshot) => {
    const itens = snapshot.docs.map((documento) => ({
      id: documento.id,
      ...documento.data(),
    }));

    // Ordena pelo box no navegador. Quem não tem box fica no fim da lista.
    itens.sort((a, b) =>
      String(a.box ?? '').localeCompare(String(b.box ?? ''), 'pt-BR', { numeric: true })
    );

    callback(itens);
  }, (erro) => {
    console.error('Erro ao ouvir o pátio:', erro);
  });
}

// Cria ou atualiza o card de um caminhão no pátio, usando a placa como ID
export function atualizarPatio(placa, dados) {
  const referencia = doc(db, 'patio', placa);
  return setDoc(referencia, {
    ...dados,
    placa,
    atualizadoEm: serverTimestamp(),
  }, { merge: true });
}

// Escuta os recados, do mais recente para o mais antigo
export function ouvirRecados(callback) {
  const consulta = query(collection(db, 'recados'), orderBy('criadoEm', 'desc'));

  return onSnapshot(consulta, (snapshot) => {
    const recados = snapshot.docs.map((documento) => ({
      id: documento.id,
      ...documento.data(),
    }));
    callback(recados);
  });
}

// Grava um recado novo
export function enviarRecado(autor, texto) {
  return addDoc(collection(db, 'recados'), {
    autor,
    texto,
    criadoEm: serverTimestamp(),
  });
}

export function removerDoPatio(placa) {
  return deleteDoc(doc(db, 'patio', placa));
}