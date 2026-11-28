import { useCallback, useEffect, useRef, useState } from 'react';
import { useSearchParams } from 'react-router-dom';
import { api } from '../api';
import EncabezadoVista from '../componentes/EncabezadoVista';
import Formulario from '../componentes/Formulario';
import Tabla from '../componentes/Tabla';

const API_BASE = import.meta.env.VITE_API_URL || '/api';
const NOMBRE_FTP = /^[A-Za-z0-9._\-() ]{1,120}$/;

function nombreFtpValido(nombre) {
  const base = nombre.split('.', 1)[0].trim();
  return (
    NOMBRE_FTP.test(nombre) &&
    nombre.trim() !== '' &&
    nombre !== '.' &&
    nombre !== '..' &&
    !/^(CON|PRN|AUX|NUL|COM[1-9]|LPT[1-9])$/i.test(base)
  );
}

function iconoElemento(item) {
  if (item.tipo === 'carpeta') {
    return 'bi-folder-fill text-warning';
  }
  switch (item.extension) {
    case 'pdf':
      return 'bi-file-earmark-pdf-fill text-danger';
    case 'jpg':
    case 'jpeg':
    case 'png':
    case 'webp':
      return 'bi-file-earmark-image-fill text-primary';
    case 'xlsx':
    case 'xls':
    case 'csv':
      return 'bi-file-earmark-spreadsheet-fill text-success';
    case 'zip':
      return 'bi-file-earmark-zip-fill text-secondary';
    default:
      return 'bi-file-earmark-text text-secondary';
  }
}

export default function Archivos() {
  const [searchParams, setSearchParams] = useSearchParams();
  const rutaQuery = searchParams.get('ruta') || '';

  const [rutaActual, setRutaActual] = useState(rutaQuery);
  const [elementos, setElementos] = useState([]);
  const [estadoFtp, setEstadoFtp] = useState(null);

  const [cargando, setCargando] = useState(true);
  const [errorCarga, setErrorCarga] = useState('');
  const [mensaje, setMensaje] = useState('');
  const [subiendo, setSubiendo] = useState(false);

  const inputArchivoRef = useRef(null);

  // Modal nueva carpeta
  const [modalCarpeta, setModalCarpeta] = useState(false);
  const [nombreCarpeta, setNombreCarpeta] = useState('');
  const [errorCarpeta, setErrorCarpeta] = useState('');
  const [creandoCarpeta, setCreandoCarpeta] = useState(false);

  // Modal renombrar
  const [modalRenombrar, setModalRenombrar] = useState(false);
  const [itemRenombrar, setItemRenombrar] = useState(null);
  const [nuevoNombre, setNuevoNombre] = useState('');
  const [errorRenombrar, setErrorRenombrar] = useState('');
  const [guardandoNombre, setGuardandoNombre] = useState(false);

  const verificarConexion = useCallback(async () => {
    try {
      const info = await api.get('/ftp/estado');
      setEstadoFtp(info);
    } catch (err) {
      setEstadoFtp({ conectado: false, error: err.message });
    }
  }, []);

  const cargarDirectorio = useCallback(async (rutaObjetivo, autoCrear = false) => {
    setCargando(true);
    setErrorCarga('');
    try {
      const params = new URLSearchParams();
      if (rutaObjetivo) params.set('ruta', rutaObjetivo);
      if (autoCrear) params.set('crear', '1');

      const datos = await api.get(`/ftp/listar?${params.toString()}`);
      setRutaActual(datos.ruta || '');
      setElementos(datos.elementos || []);
    } catch (err) {
      setErrorCarga(err.message);
      setElementos([]);
    } finally {
      setCargando(false);
    }
  }, []);

  useEffect(() => {
    verificarConexion();
  }, [verificarConexion]);

  useEffect(() => {
    const esRutaEvidencia = rutaQuery.startsWith('evidencias/');
    cargarDirectorio(rutaQuery, esRutaEvidencia);
  }, [rutaQuery, cargarDirectorio]);

  const navegarA = (nuevaRuta) => {
    setMensaje('');
    if (nuevaRuta) {
      setSearchParams({ ruta: nuevaRuta });
    } else {
      setSearchParams({});
    }
  };

  const subirNivel = () => {
    if (!rutaActual) return;
    const partes = rutaActual.split('/').filter(Boolean);
    partes.pop();
    navegarA(partes.join('/'));
  };

  const manejarSubidaArchivo = async (e) => {
    const archivo = e.target.files?.[0];
    if (!archivo) return;

    if (!nombreFtpValido(archivo.name)) {
      setErrorCarga('El nombre del archivo debe tener de 1 a 120 caracteres válidos y no puede ser un nombre reservado de Windows.');
      e.target.value = '';
      return;
    }
    if (archivo.size === 0 || archivo.size > 15 * 1024 * 1024) {
      setErrorCarga('El archivo debe tener contenido y no exceder 15 MB.');
      e.target.value = '';
      return;
    }

    setSubiendo(true);
    setErrorCarga('');
    setMensaje('');

    try {
      const formData = new FormData();
      formData.append('ruta', rutaActual);
      formData.append('archivo', archivo);

      const respuesta = await fetch(`${API_BASE}/ftp/subir`, {
        method: 'POST',
        credentials: 'include',
        body: formData,
      });

      const json = await respuesta.json();
      if (!respuesta.ok || !json.ok) {
        throw new Error(json.error || 'Error al subir el archivo');
      }

      setMensaje(json.datos.mensaje);
      await cargarDirectorio(rutaActual);
    } catch (err) {
      setErrorCarga(err.message);
    } finally {
      setSubiendo(false);
      if (inputArchivoRef.current) {
        inputArchivoRef.current.value = '';
      }
    }
  };

  const abrirNuevaCarpeta = () => {
    setNombreCarpeta('');
    setErrorCarpeta('');
    setModalCarpeta(true);
  };

  const crearCarpeta = async (e) => {
    e.preventDefault();
    setErrorCarpeta('');
    setCreandoCarpeta(true);
    try {
      const res = await api.post('/ftp/carpeta', {
        ruta: rutaActual,
        nombre: nombreCarpeta,
      });
      setModalCarpeta(false);
      setMensaje(res.mensaje);
      await cargarDirectorio(rutaActual);
    } catch (err) {
      setErrorCarpeta(err.message);
    } finally {
      setCreandoCarpeta(false);
    }
  };

  const abrirRenombrar = (item) => {
    setItemRenombrar(item);
    setNuevoNombre(item.nombre);
    setErrorRenombrar('');
    setModalRenombrar(true);
  };

  const guardarRenombrado = async (e) => {
    e.preventDefault();
    if (!itemRenombrar) return;
    setErrorRenombrar('');
    setGuardandoNombre(true);
    try {
      const res = await api.put('/ftp/renombrar', {
        ruta: itemRenombrar.ruta,
        nuevonombre: nuevoNombre,
      });
      setModalRenombrar(false);
      setMensaje(res.mensaje);
      await cargarDirectorio(rutaActual);
    } catch (err) {
      setErrorRenombrar(err.message);
    } finally {
      setGuardandoNombre(false);
    }
  };

  const eliminarElemento = async (item) => {
    const aviso =
      item.tipo === 'carpeta'
        ? `¿Eliminar la carpeta vacía "${item.nombre}"?`
        : `¿Eliminar el archivo "${item.nombre}" del servidor FTP?`;
    if (!window.confirm(aviso)) return;

    setMensaje('');
    try {
      const params = new URLSearchParams({
        ruta: item.ruta,
        tipo: item.tipo,
      });
      const res = await api.del(`/ftp/eliminar?${params.toString()}`);
      setMensaje(res.mensaje);
      await cargarDirectorio(rutaActual);
    } catch (err) {
      alert(err.message);
    }
  };

  const descargarArchivo = (item) => {
    const params = new URLSearchParams({ ruta: item.ruta });
    window.open(`${API_BASE}/ftp/descargar?${params.toString()}`, '_blank', 'noopener');
  };

  const segmentos = rutaActual ? rutaActual.split('/').filter(Boolean) : [];

  const columnas = [
    {
      campo: 'nombre',
      titulo: 'Nombre',
      render: (item) => (
        <div className="d-flex align-items-center gap-2">
          <i className={`bi ${iconoElemento(item)} fs-5`} aria-hidden="true" />
          {item.tipo === 'carpeta' ? (
            <button
              type="button"
              className="btn btn-link p-0 text-start fw-semibold text-decoration-none"
              onClick={() => navegarA(item.ruta)}
            >
              {item.nombre}
            </button>
          ) : (
            <span className="fw-semibold">{item.nombre}</span>
          )}
        </div>
      ),
    },
    {
      campo: 'tipo',
      titulo: 'Tipo',
      render: (item) =>
        item.tipo === 'carpeta' ? (
          <span className="sisinv-badge sisinv-badge-neutro">Carpeta</span>
        ) : (
          <span className="text-uppercase small text-muted">{item.extension || 'Archivo'}</span>
        ),
    },
    {
      campo: 'tamanotxt',
      titulo: 'Tamaño',
      clase: 'text-end',
    },
    {
      campo: 'modificado',
      titulo: 'Modificado',
      render: (item) => <span className="small text-muted">{item.modificado}</span>,
    },
  ];

  return (
    <div>
      <EncabezadoVista
        titulo="Archivos y evidencias FTP"
        descripcion="Almacenamiento remoto de comprobantes, facturas y respaldos en FileZilla Server"
        acciones={
          <>
            <input
              ref={inputArchivoRef}
              type="file"
              className="d-none"
              accept=".pdf,.jpg,.jpeg,.png,.webp,.xlsx,.xls,.csv,.txt,.doc,.docx,.zip"
              onChange={manejarSubidaArchivo}
            />
            <button
              type="button"
              className="btn btn-primary btn-sm"
              disabled={subiendo || estadoFtp?.conectado === false}
              onClick={() => inputArchivoRef.current?.click()}
            >
              <i className="bi bi-cloud-upload me-1" aria-hidden="true" />
              {subiendo ? 'Subiendo...' : 'Subir archivo'}
            </button>
            <button
              type="button"
              className="btn btn-outline-secondary btn-sm"
              disabled={estadoFtp?.conectado === false}
              onClick={abrirNuevaCarpeta}
            >
              <i className="bi bi-folder-plus me-1" aria-hidden="true" />
              Nueva carpeta
            </button>
            <button
              type="button"
              className="btn btn-outline-secondary btn-sm"
              title="Actualizar lista"
              aria-label="Actualizar lista"
              onClick={() => cargarDirectorio(rutaActual)}
            >
              <i className="bi bi-arrow-clockwise" aria-hidden="true" />
            </button>
          </>
        }
      />

      {estadoFtp && (
        <div
          className={`${
            estadoFtp.conectado ? 'sisinv-estado-ftp px-3 py-2' : 'alert alert-warning py-2'
          } small d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3`}
        >
          {estadoFtp.conectado ? (
            <span>
              <i className="bi bi-hdd-network-fill text-success me-1" />
              Conectado a <strong>{estadoFtp.host}:{estadoFtp.puerto}</strong> (usuario{' '}
              <code>{estadoFtp.usuario}</code> · modo {estadoFtp.pasivo ? 'pasivo' : 'activo'})
            </span>
          ) : (
            <span>
              <i className="bi bi-exclamation-triangle-fill text-warning me-1" />
              {estadoFtp.error}
            </span>
          )}
          <button
            type="button"
            className="btn btn-outline-secondary btn-sm py-0"
            onClick={() => navegarA('evidencias')}
          >
            Ir a evidencias/
          </button>
        </div>
      )}

      {mensaje && (
        <div className="alert alert-success py-2 small d-flex justify-content-between align-items-center">
          <span>{mensaje}</span>
          <button type="button" className="btn-close btn-sm" onClick={() => setMensaje('')} />
        </div>
      )}

      {/* Barra de ruta / Breadcrumb */}
      <div className="sisinv-card px-3 py-2 mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <nav aria-label="Ruta FTP">
          <ol className="breadcrumb mb-0 small">
            <li className="breadcrumb-item">
              <button
                type="button"
                className="btn btn-link btn-sm p-0 text-decoration-none"
                onClick={() => navegarA('')}
              >
                <i className="bi bi-house-door me-1" />
                Raíz FTP
              </button>
            </li>
            {segmentos.map((seg, idx) => {
              const rutaHastaAqui = segmentos.slice(0, idx + 1).join('/');
              const esUltimo = idx === segmentos.length - 1;
              return (
                <li
                  key={rutaHastaAqui}
                  className={`breadcrumb-item ${esUltimo ? 'active fw-semibold' : ''}`}
                >
                  {esUltimo ? (
                    seg
                  ) : (
                    <button
                      type="button"
                      className="btn btn-link btn-sm p-0 text-decoration-none"
                      onClick={() => navegarA(rutaHastaAqui)}
                    >
                      {seg}
                    </button>
                  )}
                </li>
              );
            })}
          </ol>
        </nav>

        {rutaActual !== '' && (
          <button
            type="button"
            className="btn btn-outline-secondary btn-sm py-0"
            onClick={subirNivel}
          >
            <i className="bi bi-arrow-90deg-up me-1" />
            Subir nivel
          </button>
        )}
      </div>

      <Tabla
        columnas={columnas}
        filas={elementos}
        claveFila="ruta"
        cargando={cargando}
        error={errorCarga}
        mensajeVacio="Esta carpeta está vacía. Sube un archivo o crea una subcarpeta."
        renderAcciones={(item) => (
          <div className="btn-group btn-group-sm">
            {item.tipo === 'archivo' && (
              <button
                type="button"
                className="btn btn-outline-primary"
                title="Descargar archivo"
                onClick={() => descargarArchivo(item)}
              >
                <i className="bi bi-download" />
              </button>
            )}
            <button
              type="button"
              className="btn btn-outline-secondary"
              title="Renombrar"
              onClick={() => abrirRenombrar(item)}
            >
              <i className="bi bi-pencil" />
            </button>
            <button
              type="button"
              className="btn btn-outline-danger"
              title="Eliminar"
              onClick={() => eliminarElemento(item)}
            >
              <i className="bi bi-trash" />
            </button>
          </div>
        )}
      />

      {/* Modal Nueva Carpeta */}
      <Formulario
        abierto={modalCarpeta}
        titulo="Nueva carpeta en servidor FTP"
        onCerrar={() => setModalCarpeta(false)}
        onSubmit={crearCarpeta}
        enviando={creandoCarpeta}
        textoGuardar="Crear carpeta"
        error={errorCarpeta}
      >
        <div className="mb-1">
          <label htmlFor="ftp-carpeta" className="form-label small fw-semibold">
            Nombre de la carpeta
          </label>
          <input
            id="ftp-carpeta"
            type="text"
            className="form-control form-control-sm"
            placeholder="Ej. facturas-noviembre"
            value={nombreCarpeta}
            onChange={(e) => setNombreCarpeta(e.target.value)}
            minLength={1}
            maxLength={120}
            pattern="[A-Za-z0-9._() -]{1,120}"
            title="Usa hasta 120 letras, números, espacios, punto, guion, guion bajo o paréntesis; no uses nombres reservados de Windows."
            required
          />
          <div className="form-text small">De 1 a 120 caracteres; no se permiten nombres reservados de Windows (CON, NUL, COM1, etc.).</div>
          <div className="form-text small">
            Se creará dentro de: <code>/{rutaActual}</code>
          </div>
        </div>
      </Formulario>

      {/* Modal Renombrar */}
      <Formulario
        abierto={modalRenombrar}
        titulo="Renombrar elemento"
        onCerrar={() => setModalRenombrar(false)}
        onSubmit={guardarRenombrado}
        enviando={guardandoNombre}
        textoGuardar="Renombrar"
        error={errorRenombrar}
      >
        <div className="mb-1">
          <label htmlFor="ftp-renombrar" className="form-label small fw-semibold">
            Nuevo nombre
          </label>
          <input
            id="ftp-renombrar"
            type="text"
            className="form-control form-control-sm"
            value={nuevoNombre}
            onChange={(e) => setNuevoNombre(e.target.value)}
            minLength={1}
            maxLength={120}
            pattern="[A-Za-z0-9._() -]{1,120}"
            title="Usa hasta 120 letras, números, espacios, punto, guion, guion bajo o paréntesis; no uses nombres reservados de Windows."
            required
          />
          <div className="form-text small">De 1 a 120 caracteres; no se permiten nombres reservados de Windows (CON, NUL, COM1, etc.).</div>
        </div>
      </Formulario>
    </div>
  );
}