// public/js/patio.js
import { db, auth } from './firebase-config.js';
import {
  signInAnonymously,
} from 'https://www.gstatic.com/firebasejs/13.4.0/firebase-auth.js';
import {
  collection, doc, query, orderBy, onSnapshot,
  setDoc, addDoc, serverTimestamp,
} from 'https://www.gstatic.com/firebasejs/13.4.0/firebase-firestore.js';

// Entra no Firebase de forma anônima, se ainda não houver sessão
export async function iniciarSessaoFirebase() {
  if (!auth.currentUser) {
    await signInAnonymously(auth);
  }
}

// Escuta o quadro do pátio em tempo real; chama callback a cada mudança
export function ouvirPatio(callback) {
  const consulta = query(collection(db, 'patio'), orderBy('box'));

  return onSnapshot(consulta, (snapshot) => {
    const itens = snapshot.docs.map((documento) => ({
      id: documento.id,
      ...documento.data(),
    }));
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