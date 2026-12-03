// public/js/firebase-config.js
import { initializeApp } from 'https://www.gstatic.com/firebasejs/13.4.0/firebase-app.js';
import { getFirestore } from 'https://www.gstatic.com/firebasejs/13.4.0/firebase-firestore.js';
import { getAuth } from 'https://www.gstatic.com/firebasejs/13.4.0/firebase-auth.js';

  const firebaseConfig = {
    apiKey: "AIzaSyATHsg91xgbmU0kd_CnhCqvtdhQC6NrpfA",
    authDomain: "oficina-caminhoes-82d96.firebaseapp.com",
    projectId: "oficina-caminhoes-82d96",
    storageBucket: "oficina-caminhoes-82d96.firebasestorage.app",
    messagingSenderId: "777318692342",
    appId: "1:777318692342:web:968bfa6907915148b7c3d7"
  };

const app = initializeApp(firebaseConfig);

export const db = getFirestore(app);
export const auth = getAuth(app);