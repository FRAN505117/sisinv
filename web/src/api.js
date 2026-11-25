const BASE_URL = import.meta.env.VITE_API_URL || '/api';

let manejadorNoAutorizado = null;

export function registrarManejador401(fn) {
  manejadorNoAutorizado = fn;
}

async function solicitar(ruta, opciones = {}) {
  const esFormData = opciones.body instanceof FormData;
  const cabeceras = {
    Accept: 'application/json',
    ...(esFormData ? {} : { 'Content-Type': 'application/json' }),
    ...(opciones.headers || {}),
  };

  let respuesta;
  try {
    respuesta = await fetch(`${BASE_URL}${ruta}`, {
      ...opciones,
      headers: cabeceras,
      credentials: 'include',
    });
  } catch {
    throw new Error('No se pudo conectar con el servidor. Verifica que Apache esté encendido.');
  }

  let cuerpo = null;
  try {
    cuerpo = await respuesta.json();
  } catch {
    throw new Error(`Respuesta inválida del servidor (HTTP ${respuesta.status})`);
  }

  if (respuesta.status === 401 && ruta !== '/auth/login' && ruta !== '/me') {
    if (typeof manejadorNoAutorizado === 'function') {
      manejadorNoAutorizado();
    }
  }

  if (!respuesta.ok || !cuerpo?.ok) {
    const err = new Error(cuerpo?.error || `Error en la petición (HTTP ${respuesta.status})`);
    err.status = respuesta.status;
    throw err;
  }

  return cuerpo.datos;
}

export const api = {
  get: (ruta) => solicitar(ruta, { method: 'GET' }),
  post: (ruta, datos) =>
    solicitar(ruta, {
      method: 'POST',
      body: JSON.stringify(datos ?? {}),
    }),
  put: (ruta, datos) =>
    solicitar(ruta, {
      method: 'PUT',
      body: JSON.stringify(datos ?? {}),
    }),
  del: (ruta) => solicitar(ruta, { method: 'DELETE' }),
  subir: (ruta, formData) =>
    solicitar(ruta, {
      method: 'POST',
      body: formData,
    }),
  urlDescarga: (ruta) => `${BASE_URL}${ruta}`,
};