-- Bootstrap versionado (MariaDB 10.4+ / MySQL 8.0.16+).
-- Selecciona la base destino antes de importar. Este archivo nunca crea, borra ni
-- cambia de base; su importacion es aditiva y segura para datos existentes.
CREATE TABLE IF NOT EXISTS schema_migrations (
  version    VARCHAR(32) NOT NULL,
  applied_at TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT schema_migrations_pkey PRIMARY KEY (version)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS roles (
  idrol       BIGINT       NOT NULL AUTO_INCREMENT,
  nombre      VARCHAR(100) NOT NULL,
  descripcion VARCHAR(255) NULL,
  CONSTRAINT roles_pkey PRIMARY KEY (idrol),
  CONSTRAINT roles_nombre_key UNIQUE (nombre)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS permisos (
  idpermiso   BIGINT       NOT NULL AUTO_INCREMENT,
  clave       VARCHAR(60)  NOT NULL,
  descripcion VARCHAR(255) NULL,
  CONSTRAINT permisos_pkey PRIMARY KEY (idpermiso),
  CONSTRAINT permisos_clave_key UNIQUE (clave)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS rolpermiso (
  idrol     BIGINT NOT NULL,
  idpermiso BIGINT NOT NULL,
  CONSTRAINT rolpermiso_pkey PRIMARY KEY (idrol, idpermiso),
  CONSTRAINT rolpermiso_idrol_fkey FOREIGN KEY (idrol) REFERENCES roles (idrol) ON DELETE CASCADE,
  CONSTRAINT rolpermiso_idpermiso_fkey FOREIGN KEY (idpermiso) REFERENCES permisos (idpermiso) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS usuarios (
  idusuario  BIGINT       NOT NULL AUTO_INCREMENT,
  nombre     VARCHAR(150) NOT NULL,
  usuario    VARCHAR(100) NOT NULL,
  correo     VARCHAR(150) NOT NULL,
  contrasena VARCHAR(255) NOT NULL,
  idrol      BIGINT       NOT NULL,
  activo     TINYINT(1)   NOT NULL DEFAULT 1,
  creadoen   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT usuarios_pkey PRIMARY KEY (idusuario),
  CONSTRAINT usuarios_usuario_key UNIQUE (usuario),
  CONSTRAINT usuarios_correo_key UNIQUE (correo),
  CONSTRAINT usuarios_idrol_fkey FOREIGN KEY (idrol) REFERENCES roles (idrol)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS passwordresets (
  idreset   BIGINT     NOT NULL AUTO_INCREMENT,
  idusuario BIGINT     NOT NULL,
  tokenhash CHAR(64)   NOT NULL,
  expiraen  DATETIME   NOT NULL,
  usado     TINYINT(1) NOT NULL DEFAULT 0,
  creadoen  TIMESTAMP  NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT passwordresets_pkey PRIMARY KEY (idreset),
  CONSTRAINT passwordresets_tokenhash_key UNIQUE (tokenhash),
  CONSTRAINT passwordresets_idusuario_fkey FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categorias (
  idcategoria BIGINT       NOT NULL AUTO_INCREMENT,
  nombre      VARCHAR(100) NOT NULL,
  descripcion VARCHAR(255) NULL,
  CONSTRAINT categorias_pkey PRIMARY KEY (idcategoria),
  CONSTRAINT categorias_nombre_key UNIQUE (nombre)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS proveedores (
  idproveedor BIGINT       NOT NULL AUTO_INCREMENT,
  nombre      VARCHAR(150) NOT NULL,
  telefono    VARCHAR(30)  NULL,
  direccion   VARCHAR(255) NULL,
  activo      TINYINT(1)   NOT NULL DEFAULT 1,
  CONSTRAINT proveedores_pkey PRIMARY KEY (idproveedor),
  CONSTRAINT proveedores_nombre_key UNIQUE (nombre)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS almacenes (
  idalmacen BIGINT       NOT NULL AUTO_INCREMENT,
  nombre    VARCHAR(100) NOT NULL,
  ubicacion VARCHAR(255) NULL,
  activo    TINYINT(1)   NOT NULL DEFAULT 1,
  CONSTRAINT almacenes_pkey PRIMARY KEY (idalmacen),
  CONSTRAINT almacenes_nombre_key UNIQUE (nombre)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS productos (
  idproducto   BIGINT        NOT NULL AUTO_INCREMENT,
  idcategoria  BIGINT        NOT NULL,
  idproveedor  BIGINT        NULL,
  nombre       VARCHAR(200)  NOT NULL,
  codigobarras VARCHAR(100)  NULL,
  unidadmedida VARCHAR(30)   NULL,
  costo        DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  ganancia     DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  precio       DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  stockminimo  DECIMAL(12,3) NOT NULL DEFAULT 0.000,
  stockmaximo  DECIMAL(12,3) NOT NULL DEFAULT 0.000,
  activo       TINYINT(1)    NOT NULL DEFAULT 1,
  CONSTRAINT productos_pkey PRIMARY KEY (idproducto),
  CONSTRAINT productos_codigobarras_key UNIQUE (codigobarras),
  CONSTRAINT productos_idcategoria_fkey FOREIGN KEY (idcategoria) REFERENCES categorias (idcategoria),
  CONSTRAINT productos_idproveedor_fkey FOREIGN KEY (idproveedor) REFERENCES proveedores (idproveedor),
  CONSTRAINT productos_precio_chk CHECK (precio > 0 OR activo = 0),
  CONSTRAINT productos_importes_chk CHECK (costo >= 0 AND ganancia = precio - costo),
  CONSTRAINT productos_stock_chk CHECK (
    stockminimo >= 0 AND stockmaximo >= 0
    AND (stockmaximo = 0 OR stockmaximo >= stockminimo)
  ),
  CONSTRAINT productos_activo_chk CHECK (activo IN (0, 1)),
  INDEX idx_productos_nombre (nombre)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS existencias (
  idproducto BIGINT        NOT NULL,
  idalmacen  BIGINT        NOT NULL,
  cantidad   DECIMAL(12,3) NOT NULL DEFAULT 0.000,
  CONSTRAINT existencias_pkey PRIMARY KEY (idproducto, idalmacen),
  CONSTRAINT existencias_idproducto_fkey FOREIGN KEY (idproducto) REFERENCES productos (idproducto),
  CONSTRAINT existencias_idalmacen_fkey FOREIGN KEY (idalmacen) REFERENCES almacenes (idalmacen),
  CONSTRAINT existencias_cantidad_chk CHECK (cantidad >= 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS movimientos (
  idmovimiento     BIGINT       NOT NULL AUTO_INCREMENT,
  tipo             VARCHAR(15)  NOT NULL,
  idalmacenorigen  BIGINT       NULL,
  idalmacendestino BIGINT       NULL,
  idproveedor      BIGINT       NULL,
  idusuario        BIGINT       NOT NULL,
  motivo           VARCHAR(255) NULL,
  fecha            DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT movimientos_pkey PRIMARY KEY (idmovimiento),
  CONSTRAINT movimientos_origen_fkey FOREIGN KEY (idalmacenorigen) REFERENCES almacenes (idalmacen),
  CONSTRAINT movimientos_destino_fkey FOREIGN KEY (idalmacendestino) REFERENCES almacenes (idalmacen),
  CONSTRAINT movimientos_idproveedor_fkey FOREIGN KEY (idproveedor) REFERENCES proveedores (idproveedor),
  CONSTRAINT movimientos_idusuario_fkey FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario),
  CONSTRAINT movimientos_tipo_chk CHECK (tipo IN ('entrada','salida','transferencia')),
  CONSTRAINT movimientos_proveedor_chk CHECK (idproveedor IS NULL OR tipo = 'entrada'),
  CONSTRAINT movimientos_almacenes_chk CHECK (
       (tipo = 'entrada'       AND idalmacenorigen IS NULL     AND idalmacendestino IS NOT NULL)
    OR (tipo = 'salida'        AND idalmacenorigen IS NOT NULL AND idalmacendestino IS NULL)
    OR (tipo = 'transferencia' AND idalmacenorigen IS NOT NULL AND idalmacendestino IS NOT NULL
                               AND idalmacenorigen <> idalmacendestino)
  ),
  INDEX idx_movimientos_fecha (fecha),
  INDEX idx_movimientos_tipo (tipo)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS detallemovimientos (
  idmovimiento BIGINT        NOT NULL,
  idproducto   BIGINT        NOT NULL,
  cantidad     DECIMAL(12,3) NOT NULL,
  costo        DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  CONSTRAINT detallemovimientos_pkey PRIMARY KEY (idmovimiento, idproducto),
  CONSTRAINT detallemovimientos_idmovimiento_fkey FOREIGN KEY (idmovimiento) REFERENCES movimientos (idmovimiento),
  CONSTRAINT detallemovimientos_idproducto_fkey FOREIGN KEY (idproducto) REFERENCES productos (idproducto),
  CONSTRAINT detallemovimientos_cantidad_chk CHECK (cantidad > 0)
) ENGINE=InnoDB;

SET @proveedor_nombre_idx = (
  SELECT COUNT(*) FROM information_schema.statistics
  WHERE table_schema = DATABASE()
    AND table_name = 'proveedores'
    AND index_name = 'proveedores_nombre_key'
);
SET @proveedor_migracion = IF(
  @proveedor_nombre_idx = 0,
  'ALTER TABLE proveedores ADD CONSTRAINT proveedores_nombre_key UNIQUE (nombre)',
  'SELECT 1'
);
PREPARE sisinv_migracion_proveedor FROM @proveedor_migracion;
EXECUTE sisinv_migracion_proveedor;
DEALLOCATE PREPARE sisinv_migracion_proveedor;

-- Semilla base: roles, permisos, categorÃ­as y almacenes
INSERT IGNORE INTO roles (nombre, descripcion) VALUES
  ('Administrador', 'Acceso total, incluye usuarios y roles'),
  ('Almacenista',   'Opera catÃ¡logos y movimientos de inventario'),
  ('Consulta',      'Solo lectura y reportes');

INSERT IGNORE INTO permisos (clave, descripcion) VALUES
  ('productos.ver',      'Ver productos y existencias'),
  ('productos.editar',   'Crear, editar y dar de baja productos'),
  ('catalogos.ver',      'Ver categorÃ­as, almacenes y proveedores'),
  ('catalogos.editar',   'Administrar categorÃ­as, almacenes y proveedores'),
  ('movimientos.ver',    'Consultar movimientos'),
  ('movimientos.crear',  'Registrar entradas, salidas y transferencias'),
  ('usuarios.admin',     'Administrar usuarios, roles y permisos'),
  ('archivos.gestionar', 'Gestionar evidencias por FTP'),
  ('reportes.ver',       'Ver reportes en pantalla'),
  ('reportes.exportar',  'Exportar reportes a Excel, PDF y CSV');

INSERT IGNORE INTO rolpermiso (idrol, idpermiso)
SELECT r.idrol, p.idpermiso FROM roles r CROSS JOIN permisos p
WHERE r.nombre = 'Administrador';

INSERT IGNORE INTO rolpermiso (idrol, idpermiso)
SELECT r.idrol, p.idpermiso FROM roles r CROSS JOIN permisos p
WHERE r.nombre = 'Almacenista'
  AND p.clave IN ('productos.ver','productos.editar','catalogos.ver','movimientos.ver',
                  'movimientos.crear','archivos.gestionar','reportes.ver','reportes.exportar');

INSERT IGNORE INTO rolpermiso (idrol, idpermiso)
SELECT r.idrol, p.idpermiso FROM roles r CROSS JOIN permisos p
WHERE r.nombre = 'Consulta'
  AND p.clave IN ('productos.ver','catalogos.ver','movimientos.ver','reportes.ver');

INSERT IGNORE INTO categorias (nombre, descripcion) VALUES
  ('Abarrotes',         'Granos, aceites y bÃ¡sicos de despensa'),
  ('PapelerÃ­a',         'Cuadernos, plumas y artÃ­culos de oficina'),
  ('Limpieza',          'Detergentes y artÃ­culos de aseo'),
  ('Bebidas y botanas', 'Refrescos, agua y botanas');

INSERT IGNORE INTO almacenes (nombre, ubicacion) VALUES
  ('Bodega central',  'Nave principal'),
  ('Sucursal Centro', 'Local del centro'),
  ('Mostrador',       'ExhibiciÃ³n en tienda');

-- Proveedores (3)
INSERT IGNORE INTO proveedores (nombre, telefono, direccion, activo) VALUES
  ('Distribuidora Los Altos S.A.', '3414123456', 'Av. CristÃ³bal ColÃ³n 412, Ciudad GuzmÃ¡n, Jal.', 1),
  ('PapelerÃ­a y Oficina del Sur',  '3414198765', 'Calle Reforma 88, Col. Centro, Ciudad GuzmÃ¡n, Jal.', 1),
  ('QuÃ­micos y Limpieza Jalisco',  '3414155510', 'Blvd. Lic. Carlos PÃ¡ez Stille 120, Zapotiltic, Jal.', 1);

-- Productos (13: 12 activos y 1 inactivo; varios quedarÃ¡n bajo stock mÃ­nimo tras los movimientos)
INSERT IGNORE INTO productos (idcategoria, idproveedor, nombre, codigobarras, unidadmedida, costo, ganancia, precio, stockminimo, stockmaximo, activo) VALUES
  ((SELECT idcategoria FROM categorias WHERE nombre = 'Abarrotes'), (SELECT idproveedor FROM proveedores WHERE nombre = 'Distribuidora Los Altos S.A.'), 'Frijol negro 1 kg',                         '7501001000011', 'Bolsa',   28.00, 10.00,  38.00, 15.000, 100.000, 1),
  ((SELECT idcategoria FROM categorias WHERE nombre = 'Abarrotes'), (SELECT idproveedor FROM proveedores WHERE nombre = 'Distribuidora Los Altos S.A.'), 'Aceite vegetal 900 ml',                     '7501001000028', 'Botella', 34.00, 11.00,  45.00, 12.000,  80.000, 1),
  ((SELECT idcategoria FROM categorias WHERE nombre = 'Abarrotes'), (SELECT idproveedor FROM proveedores WHERE nombre = 'Distribuidora Los Altos S.A.'), 'Arroz sÃºper extra 1 kg',                    '7501001000035', 'Bolsa',   21.00,  8.00,  29.00, 15.000, 100.000, 1),
  ((SELECT idcategoria FROM categorias WHERE nombre = 'Abarrotes'), (SELECT idproveedor FROM proveedores WHERE nombre = 'Distribuidora Los Altos S.A.'), 'AzÃºcar estÃ¡ndar 1 kg',                      '7501001000042', 'Bolsa',   24.00,  8.00,  32.00, 15.000,  90.000, 1),
  ((SELECT idcategoria FROM categorias WHERE nombre = 'Abarrotes'), (SELECT idproveedor FROM proveedores WHERE nombre = 'Distribuidora Los Altos S.A.'), 'CafÃ© soluble frasco 200 g',                 '7501001000059', 'Frasco',  68.00, 22.00,  90.00,  8.000,  40.000, 1),
  ((SELECT idcategoria FROM categorias WHERE nombre = 'PapelerÃ­a'), (SELECT idproveedor FROM proveedores WHERE nombre = 'PapelerÃ­a y Oficina del Sur'), 'Cuaderno profesional 100 hojas',            '7502002000018', 'Pieza',   22.00, 10.00,  32.00, 20.000, 120.000, 1),
  ((SELECT idcategoria FROM categorias WHERE nombre = 'PapelerÃ­a'), (SELECT idproveedor FROM proveedores WHERE nombre = 'PapelerÃ­a y Oficina del Sur'), 'Marcador permanente negro',                 '7502002000025', 'Pieza',   11.50,  6.50,  18.00, 15.000, 100.000, 1),
  ((SELECT idcategoria FROM categorias WHERE nombre = 'PapelerÃ­a'), (SELECT idproveedor FROM proveedores WHERE nombre = 'PapelerÃ­a y Oficina del Sur'), 'Pluma punto mediano azul (caja 12)',        '7502002000032', 'Caja',    32.00, 13.00,  45.00, 10.000,  60.000, 1),
  ((SELECT idcategoria FROM categorias WHERE nombre = 'PapelerÃ­a'), (SELECT idproveedor FROM proveedores WHERE nombre = 'PapelerÃ­a y Oficina del Sur'), 'Paquete 500 hojas blancas carta',           '7502002000049', 'Paquete', 78.00, 27.00, 105.00, 10.000,  50.000, 1),
  ((SELECT idcategoria FROM categorias WHERE nombre = 'Limpieza'), (SELECT idproveedor FROM proveedores WHERE nombre = 'QuÃ­micos y Limpieza Jalisco'), 'Detergente en polvo 1 kg',                  '7503003000015', 'Bolsa',   26.00,  9.00,  35.00, 12.000,  70.000, 1),
  ((SELECT idcategoria FROM categorias WHERE nombre = 'Limpieza'), (SELECT idproveedor FROM proveedores WHERE nombre = 'QuÃ­micos y Limpieza Jalisco'), 'Cloro multiusos 1 L',                       '7503003000022', 'Botella', 13.00,  6.00,  19.00, 15.000,  80.000, 1),
  ((SELECT idcategoria FROM categorias WHERE nombre = 'Bebidas y botanas'), (SELECT idproveedor FROM proveedores WHERE nombre = 'Distribuidora Los Altos S.A.'), 'Agua natural 1.5 L (paquete 6)',            '7501001000066', 'Paquete', 36.00, 12.00,  48.00, 10.000,  60.000, 1),
  ((SELECT idcategoria FROM categorias WHERE nombre = 'PapelerÃ­a'), (SELECT idproveedor FROM proveedores WHERE nombre = 'PapelerÃ­a y Oficina del Sur'), 'Carpeta argollas 1 pulgada (descontinuada)', '7502002000056', 'Pieza', 0.00, 0.00, 0.00, 0.000, 0.000, 0);
INSERT IGNORE INTO existencias (idproducto, idalmacen, cantidad)
SELECT
  t.idproducto,
  t.idalmacen,
  SUM(t.delta) AS cantidad
FROM (
  SELECT d.idproducto, m.idalmacendestino AS idalmacen, d.cantidad AS delta
  FROM detallemovimientos d
  INNER JOIN movimientos m ON m.idmovimiento = d.idmovimiento
  WHERE m.idalmacendestino IS NOT NULL
  UNION ALL
  SELECT d.idproducto, m.idalmacenorigen AS idalmacen, -d.cantidad AS delta
  FROM detallemovimientos d
  INNER JOIN movimientos m ON m.idmovimiento = d.idmovimiento
  WHERE m.idalmacenorigen IS NOT NULL
) AS t
GROUP BY t.idproducto, t.idalmacen
HAVING SUM(t.delta) > 0;

-- Consulta de cuadre: verifica que existencias coincida al 100% con movimientos
SELECT
  e.idproducto,
  p.nombre AS producto,
  e.idalmacen,
  a.nombre AS almacen,
  e.cantidad AS stock_registrado,
  k.calculado AS stock_por_movimientos,
  (e.cantidad - k.calculado) AS diferencia
FROM existencias e
INNER JOIN productos p ON p.idproducto = e.idproducto
INNER JOIN almacenes a ON a.idalmacen = e.idalmacen
INNER JOIN (
  SELECT idproducto, idalmacen, SUM(delta) AS calculado
  FROM (
    SELECT d.idproducto, m.idalmacendestino AS idalmacen, d.cantidad AS delta
    FROM detallemovimientos d
    INNER JOIN movimientos m ON m.idmovimiento = d.idmovimiento
    WHERE m.idalmacendestino IS NOT NULL
    UNION ALL
    SELECT d.idproducto, m.idalmacenorigen AS idalmacen, -d.cantidad AS delta
    FROM detallemovimientos d
    INNER JOIN movimientos m ON m.idmovimiento = d.idmovimiento
    WHERE m.idalmacenorigen IS NOT NULL
  ) x
  GROUP BY idproducto, idalmacen
) k ON k.idproducto = e.idproducto AND k.idalmacen = e.idalmacen
ORDER BY e.idalmacen, e.idproducto;

INSERT IGNORE INTO schema_migrations (version) VALUES ('001_initial');
INSERT IGNORE INTO schema_migrations (version) VALUES ('002_unique_proveedor_nombre');
