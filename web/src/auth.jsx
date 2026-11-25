import { createContext, useCallback, useContext, useEffect, useState } from 'react';
import { api, registrarManejador401 } from './api';

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
  const [usuario, setUsuario] = useState(null);
  const [preferencias, setPreferencias] = useState({
    recordarusuario: '',
    tema: 'claro',
    filaspagina: 10,
    ultimoalmacen: '',
  });
  const [cargando, setCargando] = useState(true);

  const aplicarTema = useCallback((tema) => {
    document.documentElement.setAttribute('data-bs-theme', tema === 'oscuro' ? 'dark' : 'light');
  }, []);

  const recargarPerfil = useCallback(async () => {
    try {
      const datos = await api.get('/me');
      setUsuario(datos.usuario);
      if (datos.preferencias) {
        setPreferencias(datos.preferencias);
        aplicarTema(datos.preferencias.tema);
      }
    } catch {
      setUsuario(null);
    } finally {
      setCargando(false);
    }
  }, [aplicarTema]);

  useEffect(() => {
    registrarManejador401(() => {
      setUsuario(null);
    });
    recargarPerfil();
  }, [recargarPerfil]);

  const iniciarSesion = async (credenciales) => {
    const datos = await api.post('/auth/login', credenciales);
    setUsuario(datos.usuario);
    if (datos.preferencias) {
      setPreferencias(datos.preferencias);
      aplicarTema(datos.preferencias.tema);
    }
    return datos.usuario;
  };

  const cerrarSesion = async () => {
    try {
      await api.post('/auth/logout');
    } finally {
      setUsuario(null);
    }
  };

  const puede = useCallback(
    (permiso) => {
      if (!usuario || !Array.isArray(usuario.permisos)) {
        return false;
      }
      return usuario.permisos.includes(permiso);
    },
    [usuario]
  );

  return (
    <AuthContext.Provider
      value={{
        usuario,
        preferencias,
        setPreferencias,
        cargando,
        iniciarSesion,
        cerrarSesion,
        recargarPerfil,
        puede,
        aplicarTema,
      }}
    >
      {children}
    </AuthContext.Provider>
  );
}

export function useAuth() {
  return useContext(AuthContext);
}