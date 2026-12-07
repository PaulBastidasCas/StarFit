-- =====================================================================================
--  StarFit ERP — Base de datos v2 (PostgreSQL 16 / Supabase)
--  Cambios respecto a v1 (detalle en el documento de cambios):
--    · Sin cédula: el cliente se identifica por su correo (obligatorio y único) o su cuenta.
--    · Mejora de plan (upgrade) con crédito proporcional: fn_cotizar_mejora / fn_mejorar_membresia.
--    · Fecha de nacimiento protegida (v2.1): trámite solicitar → aprobar (admin) → aplicar cobrando una tarifa.
--    · Historial de compras del cliente en el portal: fn_portal_mis_compras.
--    · v2.5: imágenes en Cloudinary para productos, planes y promociones (imagen_public_id, imagen_url)
--      y cola imagenes_por_eliminar para borrar en Cloudinary la imagen reemplazada o quitada.
--    · v2.4: control diario de asistencia, zonas húmedas el día designado (miércoles) y aforo (asistencias).
--    · v2.3: 4 roles (admin, encargado, entrenador, cliente) y cierre de caja por turno (turnos_caja).
--    · v2.2: autorregistro SOLO de clientes (fn_autorregistro_cliente); las cuentas de personal y los
--      cambios de rol/estado de cualquier cuenta solo los hace un administrador. La fecha de nacimiento
--      autorregistrada se verifica en recepción (fn_verificar_fecha_nacimiento) antes del regalo de cumpleaños.
-- =====================================================================================


BEGIN;

SET LOCAL client_min_messages = warning;

CREATE SCHEMA IF NOT EXISTS extensions;
CREATE EXTENSION IF NOT EXISTS btree_gist WITH SCHEMA extensions;  
CREATE EXTENSION IF NOT EXISTS pg_trgm    WITH SCHEMA extensions;  

DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'starfit_app') THEN
        CREATE ROLE starfit_app LOGIN NOINHERIT CONNECTION LIMIT 30
            PASSWORD 'CAMBIAR_POR_UNA_CLAVE_LARGA_Y_ALEATORIA';
    END IF;
END $$;

ALTER ROLE starfit_app SET search_path = starfit, extensions;
ALTER ROLE starfit_app SET timezone = 'America/Guayaquil';
ALTER ROLE starfit_app SET statement_timeout = '30s';
ALTER ROLE starfit_app SET lock_timeout = '10s';
ALTER ROLE starfit_app SET idle_in_transaction_session_timeout = '60s';

-- -------------------------------------------------------------------------------------
-- 3. Esquema privado
-- -------------------------------------------------------------------------------------
CREATE SCHEMA IF NOT EXISTS starfit;
COMMENT ON SCHEMA starfit IS 'StarFit ERP v2.5 — esquema privado (no expuesto por la API de Supabase).';

REVOKE ALL ON SCHEMA starfit FROM PUBLIC;
DO $$
BEGIN
    IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'anon') THEN
        EXECUTE 'REVOKE ALL ON SCHEMA starfit FROM anon, authenticated';
    END IF;
END $$;
ALTER DEFAULT PRIVILEGES IN SCHEMA starfit REVOKE EXECUTE ON FUNCTIONS FROM PUBLIC;

SET LOCAL search_path = starfit, extensions;

-- -------------------------------------------------------------------------------------
-- Dominios
-- -------------------------------------------------------------------------------------
CREATE DOMAIN starfit.d_dinero AS numeric(12,2)
    CHECK (VALUE >= 0);
COMMENT ON DOMAIN starfit.d_dinero IS 'Importe monetario exacto, nunca negativo (RNF-08, RNF-FIA-02).';

CREATE DOMAIN starfit.d_metodo_pago AS varchar(13)
    CHECK (VALUE IN ('efectivo', 'transferencia'));
COMMENT ON DOMAIN starfit.d_metodo_pago IS 'Métodos de pago admitidos (RF-PAG-01.2).';

CREATE DOMAIN starfit.d_email AS varchar(150)
    CHECK (VALUE ~* '^[A-Z0-9._%+-]+@[A-Z0-9-]+(\.[A-Z0-9-]+)*\.[A-Z]{2,}$');

CREATE DOMAIN starfit.d_telefono AS varchar(20)
    CHECK (VALUE ~ '^\+?[0-9][0-9 ()-]{6,19}$');

-- -------------------------------------------------------------------------------------
-- Funciones utilitarias
-- -------------------------------------------------------------------------------------

CREATE FUNCTION starfit.fn_hoy()
RETURNS date
LANGUAGE sql STABLE PARALLEL SAFE
SET search_path = ''
AS $$ SELECT (now() AT TIME ZONE 'America/Guayaquil')::date $$;
COMMENT ON FUNCTION starfit.fn_hoy() IS 'Fecha actual en America/Guayaquil.';

CREATE FUNCTION starfit.fn_fecha_local(p_ts timestamptz)
RETURNS date
LANGUAGE sql IMMUTABLE PARALLEL SAFE
SET search_path = ''
AS $$ SELECT (p_ts AT TIME ZONE 'America/Guayaquil')::date $$;



CREATE FUNCTION starfit.fn_semaforo(p_fecha_fin date, p_estado text)
RETURNS text
LANGUAGE sql STABLE PARALLEL SAFE
SET search_path = ''
AS $$
    SELECT CASE
        WHEN p_estado IN ('cancelada', 'reemplazada')  THEN 'gris'
        WHEN p_fecha_fin IS NULL                       THEN NULL
        WHEN p_fecha_fin <  starfit.fn_hoy()           THEN 'rojo'
        WHEN p_fecha_fin <= starfit.fn_hoy() + 7       THEN 'amarillo'
        ELSE 'verde'
    END
$$;
COMMENT ON FUNCTION starfit.fn_semaforo(date, text) IS
    'gris = cancelada o reemplazada (mejorada); rojo = fecha_fin < hoy; amarillo = 0..7 días; verde = > 7 días. Se calcula en cada consulta (RNF-FIA-01).';

CREATE FUNCTION starfit.fn_rutina_fecha_fin(p_semana_inicio date, p_duracion_semanas int)
RETURNS date
LANGUAGE sql IMMUTABLE PARALLEL SAFE
SET search_path = ''
AS $$ SELECT p_semana_inicio + (p_duracion_semanas * 7) - 1 $$;

-- =====================================================================================
-- TABLAS
-- =====================================================================================

-- ---------------------------------------------------------------- 6.1 Seguridad
CREATE TABLE starfit.roles (
    id              bigint GENERATED BY DEFAULT AS IDENTITY,
    nombre          varchar(20)  NOT NULL,
    descripcion     varchar(100),
    created_at      timestamptz(0) NOT NULL DEFAULT now(),
    updated_at      timestamptz(0) NOT NULL DEFAULT now(),
    CONSTRAINT roles_pk          PRIMARY KEY (id),
    CONSTRAINT roles_nombre_uk   UNIQUE (nombre),
    CONSTRAINT roles_nombre_ck   CHECK (nombre IN ('admin', 'encargado', 'entrenador', 'cliente'))
);
COMMENT ON TABLE starfit.roles IS 'Roles fijos del sistema (DA-04, v2.3): admin, encargado (recepción y caja), entrenador (rutinas), cliente.';

CREATE TABLE starfit.usuarios (
    id              bigint GENERATED BY DEFAULT AS IDENTITY,
    rol_id          bigint       NOT NULL,
    nombre          varchar(100) NOT NULL,
    email           starfit.d_email NOT NULL,
    password        varchar(255) NOT NULL,
    activo          boolean      NOT NULL DEFAULT true,
    remember_token  varchar(100),
    email_verified_at timestamptz(0),                -- v2.2: verificación de correo de Laravel (MustVerifyEmail)
    created_at      timestamptz(0) NOT NULL DEFAULT now(),
    updated_at      timestamptz(0) NOT NULL DEFAULT now(),
    CONSTRAINT usuarios_pk           PRIMARY KEY (id),
    CONSTRAINT usuarios_email_uk     UNIQUE (email),
    CONSTRAINT usuarios_rol_fk       FOREIGN KEY (rol_id) REFERENCES starfit.roles (id)
                                     ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT usuarios_nombre_ck    CHECK (btrim(nombre) <> ''),
    -- RNF-10 / RNF-SEG-01: solo se aceptan hashes bcrypt o argon2, nunca texto plano.
    CONSTRAINT usuarios_password_hash_ck CHECK (
        password ~ '^\$2[aby]\$[0-9]{2}\$[./A-Za-z0-9]{53}$'
        OR password ~ '^\$argon2(id|i)\$'
    )
);
CREATE INDEX usuarios_rol_id_ix ON starfit.usuarios (rol_id);
COMMENT ON TABLE  starfit.usuarios IS 'Cuentas de acceso (RF-11, RF-17). Se desactivan, no se borran.';
COMMENT ON COLUMN starfit.usuarios.password IS 'Hash bcrypt/argon2 generado por Laravel (RNF-10).';

-- ----------------------------------------------------------------  Clientes y planes
CREATE TABLE starfit.clientes (
    id                bigint GENERATED BY DEFAULT AS IDENTITY,
    usuario_id        bigint,
    nombres           varchar(80)  NOT NULL,
    apellidos         varchar(80)  NOT NULL,
    fecha_nacimiento  date         NOT NULL,
    telefono          starfit.d_telefono NOT NULL,
    correo            starfit.d_email NOT NULL,
    activo            boolean      NOT NULL DEFAULT true,
    origen            varchar(13)  NOT NULL DEFAULT 'recepcion',  -- v2.2: recepcion | autorregistro
    fecha_nac_verificada_por bigint,                              -- v2.2: personal que la cotejó con el documento
    fecha_nac_verificada_en  timestamptz(0),
    created_at        timestamptz(0) NOT NULL DEFAULT now(),
    updated_at        timestamptz(0) NOT NULL DEFAULT now(),
    CONSTRAINT clientes_pk              PRIMARY KEY (id),
    CONSTRAINT clientes_usuario_uk      UNIQUE (usuario_id),
    CONSTRAINT clientes_correo_uk       UNIQUE (correo),      -- v2: reemplaza a la cédula como identificador
    CONSTRAINT clientes_verificador_fk  FOREIGN KEY (fecha_nac_verificada_por) REFERENCES starfit.usuarios (id)
                                        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT clientes_origen_ck       CHECK (origen IN ('recepcion', 'autorregistro')),
    CONSTRAINT clientes_verificacion_ck CHECK ((fecha_nac_verificada_por IS NULL) = (fecha_nac_verificada_en IS NULL)),
    CONSTRAINT clientes_usuario_fk      FOREIGN KEY (usuario_id) REFERENCES starfit.usuarios (id)
                                        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT clientes_nombres_ck      CHECK (btrim(nombres) <> '' AND btrim(apellidos) <> ''),
    CONSTRAINT clientes_fecha_nac_ck    CHECK (fecha_nacimiento > DATE '1900-01-01')
);
CREATE INDEX clientes_apellidos_nombres_ix ON starfit.clientes (apellidos, nombres);
CREATE INDEX clientes_mes_nacimiento_ix    ON starfit.clientes ((EXTRACT(MONTH FROM fecha_nacimiento)));
CREATE INDEX clientes_nombres_trgm_ix      ON starfit.clientes USING gin (nombres   extensions.gin_trgm_ops);
CREATE INDEX clientes_apellidos_trgm_ix    ON starfit.clientes USING gin (apellidos extensions.gin_trgm_ops);
CREATE INDEX clientes_por_verificar_ix     ON starfit.clientes (created_at) WHERE fecha_nac_verificada_en IS NULL;
CREATE INDEX clientes_verificador_ix       ON starfit.clientes (fecha_nac_verificada_por) WHERE fecha_nac_verificada_por IS NOT NULL;
CREATE INDEX clientes_correo_trgm_ix       ON starfit.clientes USING gin (correo    extensions.gin_trgm_ops);
COMMENT ON TABLE  starfit.clientes IS 'Socios del gimnasio (RF-01). usuario_id es la cuenta opcional del portal (RF-12).';
COMMENT ON COLUMN starfit.clientes.correo IS
    'v2: identificador del cliente (obligatorio, único, en minúsculas). Si tiene cuenta, coincide con usuarios.email.';
COMMENT ON COLUMN starfit.clientes.origen IS
    'v2.2: recepcion = la registró el personal; autorregistro = el propio cliente desde la web (fn_autorregistro_cliente).';
COMMENT ON COLUMN starfit.clientes.fecha_nac_verificada_en IS
    'v2.2: cuándo el personal cotejó la fecha con el documento. Sin verificar no hay regalo/descuento de cumpleaños.';
COMMENT ON COLUMN starfit.clientes.fecha_nacimiento IS
    'v2.1: solo cambia mediante el trámite solicitar → aprobar (admin) → aplicar con cobro, por el regalo/descuento de cumpleaños.';
COMMENT ON COLUMN starfit.clientes.activo IS 'RN-12: los clientes con historial se desactivan, no se eliminan.';

CREATE TABLE starfit.planes (
    id              bigint GENERATED BY DEFAULT AS IDENTITY,
    nombre          varchar(60)  NOT NULL,
    duracion_dias   smallint     NOT NULL,
    precio          starfit.d_dinero NOT NULL,
    descripcion     varchar(255),
    imagen_public_id varchar(255),
    imagen_url      varchar(500),
    activo          boolean      NOT NULL DEFAULT true,
    created_at      timestamptz(0) NOT NULL DEFAULT now(),
    updated_at      timestamptz(0) NOT NULL DEFAULT now(),
    CONSTRAINT planes_pk           PRIMARY KEY (id),
    CONSTRAINT planes_nombre_uk    UNIQUE (nombre),
    CONSTRAINT planes_duracion_ck  CHECK (duracion_dias BETWEEN 1 AND 3660),
    CONSTRAINT planes_imagen_par_ck  CHECK ((imagen_public_id IS NULL) = (imagen_url IS NULL)),
    CONSTRAINT planes_imagen_id_ck   CHECK (imagen_public_id ~ '^starfit/planes/[A-Za-z0-9_-]+$'),
    CONSTRAINT planes_imagen_url_ck  CHECK (imagen_url ~ '^https://res\.cloudinary\.com/[A-Za-z0-9_-]+/image/upload/'
                                              AND strpos(imagen_url, imagen_public_id) > 0)
);
COMMENT ON TABLE starfit.planes IS 'Planes de membresía (RF-02): Mensual 30, Trimestral 90, Semestral 180, Anual 365 días.';
CREATE UNIQUE INDEX planes_imagen_uk ON starfit.planes (imagen_public_id) WHERE imagen_public_id IS NOT NULL;
COMMENT ON COLUMN starfit.planes.imagen_public_id IS
    'v2.5: identificador del recurso en Cloudinary (carpeta starfit/planes/). Sirve para pedir tamaños, reemplazar y borrar. Nulo = sin imagen.';
COMMENT ON COLUMN starfit.planes.imagen_url IS 'v2.5: URL https segura que devuelve Cloudinary al subir (secure_url). Va junto con imagen_public_id.';

CREATE TABLE starfit.beneficios (
    id              bigint GENERATED BY DEFAULT AS IDENTITY,
    nombre          varchar(80)  NOT NULL,
    descripcion     varchar(255),
    es_zona_humeda  boolean      NOT NULL DEFAULT false,
    created_at      timestamptz(0) NOT NULL DEFAULT now(),
    updated_at      timestamptz(0) NOT NULL DEFAULT now(),
    CONSTRAINT beneficios_pk         PRIMARY KEY (id),
    CONSTRAINT beneficios_nombre_uk  UNIQUE (nombre)
);
COMMENT ON TABLE starfit.beneficios IS 'Beneficios y zonas húmedas (RF-05).';

CREATE TABLE starfit.plan_beneficio (
    plan_id         bigint NOT NULL,
    beneficio_id    bigint NOT NULL,
    detalle         varchar(150),
    CONSTRAINT plan_beneficio_pk            PRIMARY KEY (plan_id, beneficio_id),
    CONSTRAINT plan_beneficio_plan_fk       FOREIGN KEY (plan_id) REFERENCES starfit.planes (id)
                                            ON UPDATE RESTRICT ON DELETE CASCADE,
    CONSTRAINT plan_beneficio_beneficio_fk  FOREIGN KEY (beneficio_id) REFERENCES starfit.beneficios (id)
                                            ON UPDATE RESTRICT ON DELETE CASCADE
);
CREATE INDEX plan_beneficio_beneficio_id_ix ON starfit.plan_beneficio (beneficio_id);
COMMENT ON TABLE  starfit.plan_beneficio IS 'Beneficios incluidos en cada plan (pivote PlanBeneficio).';
COMMENT ON COLUMN starfit.plan_beneficio.detalle IS 'Condición en ese plan: "acceso libre", "20 % de descuento"... (RF-BEN-01.2).';

-- ---------------------------------------------------------------- v2.3 Turnos de caja
-- Un solo cajón de efectivo: solo puede haber UN turno abierto a la vez. Todo cobro (pago de
-- membresía, venta, tarifa de trámite) se asigna al turno abierto; sin turno abierto no se cobra.
-- Al cerrar, quien entrega la caja declara el efectivo contado; el sistema congela lo esperado
-- (fondo inicial + efectivo del turno) y la diferencia. Un administrador distinto lo revisa.
CREATE TABLE starfit.turnos_caja (
    id                    bigint GENERATED BY DEFAULT AS IDENTITY,
    estado                varchar(8)    NOT NULL DEFAULT 'abierto',
    abierto_por           bigint        NOT NULL,
    abierto_en            timestamptz(0) NOT NULL DEFAULT now(),
    fondo_inicial         starfit.d_dinero NOT NULL DEFAULT 0,      -- sencillo con el que arranca el cajón
    cerrado_por           bigint,
    cerrado_en            timestamptz(0),
    efectivo_esperado     numeric(12,2),                          -- fondo + efectivo cobrado en el turno
    transferencias        numeric(12,2),                          -- informativo: no está en el cajón
    efectivo_contado      numeric(12,2),
    diferencia            numeric(12,2),                          -- contado − esperado (− faltante, + sobrante)
    observacion_cierre    varchar(255),
    revisado_por          bigint,
    revisado_en           timestamptz(0),
    observacion_revision  varchar(255),
    created_at            timestamptz(0) NOT NULL DEFAULT now(),
    updated_at            timestamptz(0) NOT NULL DEFAULT now(),
    CONSTRAINT turnos_caja_pk            PRIMARY KEY (id),
    CONSTRAINT turnos_caja_abre_fk       FOREIGN KEY (abierto_por)  REFERENCES starfit.usuarios (id) ON DELETE RESTRICT,
    CONSTRAINT turnos_caja_cierra_fk     FOREIGN KEY (cerrado_por)  REFERENCES starfit.usuarios (id) ON DELETE RESTRICT,
    CONSTRAINT turnos_caja_revisa_fk     FOREIGN KEY (revisado_por) REFERENCES starfit.usuarios (id) ON DELETE RESTRICT,
    CONSTRAINT turnos_caja_estado_ck     CHECK (estado IN ('abierto', 'cerrado', 'revisado')),
    CONSTRAINT turnos_caja_cierre_ck     CHECK ((estado = 'abierto') = (cerrado_por IS NULL AND cerrado_en IS NULL
                                                  AND efectivo_esperado IS NULL AND transferencias IS NULL
                                                  AND efectivo_contado IS NULL AND diferencia IS NULL)),
    CONSTRAINT turnos_caja_contado_ck    CHECK (efectivo_contado IS NULL OR efectivo_contado >= 0),
    CONSTRAINT turnos_caja_diferencia_ck CHECK (diferencia IS NULL OR diferencia = efectivo_contado - efectivo_esperado),
    CONSTRAINT turnos_caja_justifica_ck  CHECK (coalesce(diferencia, 0) = 0 OR btrim(coalesce(observacion_cierre, '')) <> ''),
    CONSTRAINT turnos_caja_revision_ck   CHECK ((estado = 'revisado') = (revisado_por IS NOT NULL AND revisado_en IS NOT NULL)),
    CONSTRAINT turnos_caja_separacion_ck CHECK (revisado_por IS NULL OR revisado_por <> cerrado_por),
    CONSTRAINT turnos_caja_fechas_ck     CHECK (cerrado_en IS NULL OR cerrado_en >= abierto_en)
);
CREATE UNIQUE INDEX turnos_caja_un_abierto_uk ON starfit.turnos_caja ((true)) WHERE estado = 'abierto';
CREATE INDEX turnos_caja_abierto_en_ix  ON starfit.turnos_caja (abierto_en DESC);
CREATE INDEX turnos_caja_pendientes_ix  ON starfit.turnos_caja (cerrado_en) WHERE estado = 'cerrado';
CREATE INDEX turnos_caja_abre_ix        ON starfit.turnos_caja (abierto_por);
CREATE INDEX turnos_caja_cierra_ix      ON starfit.turnos_caja (cerrado_por)  WHERE cerrado_por IS NOT NULL;
CREATE INDEX turnos_caja_revisa_ix      ON starfit.turnos_caja (revisado_por) WHERE revisado_por IS NOT NULL;
COMMENT ON TABLE starfit.turnos_caja IS
    'v2.3: turnos de caja (apertura con fondo, cierre con efectivo contado y diferencia, revisión del admin). Solo se modifica con fn_*_turno.';

-- ---------------------------------------------------------------- 6.3 Membresías y pagos
CREATE TABLE starfit.membresias (
    id                  bigint GENERATED BY DEFAULT AS IDENTITY,
    cliente_id          bigint      NOT NULL,
    plan_id             bigint      NOT NULL,
    usuario_id          bigint      NOT NULL,
    fecha_inicio        date        NOT NULL,
    fecha_fin           date        NOT NULL,
    precio              starfit.d_dinero NOT NULL,
    estado              varchar(11) NOT NULL DEFAULT 'activa',      -- v2: cabe 'reemplazada'
    cancelada_en        timestamptz(0),
    cancelada_por       bigint,
    motivo_cancelacion  varchar(255),
    reemplazada_en      timestamptz(0),                         -- v2: fecha en que se mejoró a otro plan
    membresia_origen_id bigint,                                 -- v2: membresía que esta reemplaza (mejora)
    credito_aplicado    starfit.d_dinero NOT NULL DEFAULT 0,    -- v2: valor no usado de la membresía anterior
    created_at          timestamptz(0) NOT NULL DEFAULT now(),
    updated_at          timestamptz(0) NOT NULL DEFAULT now(),
    CONSTRAINT membresias_pk              PRIMARY KEY (id),
    CONSTRAINT membresias_cliente_fk      FOREIGN KEY (cliente_id) REFERENCES starfit.clientes (id)
                                          ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT membresias_plan_fk         FOREIGN KEY (plan_id) REFERENCES starfit.planes (id)
                                          ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT membresias_usuario_fk      FOREIGN KEY (usuario_id) REFERENCES starfit.usuarios (id)
                                          ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT membresias_cancelada_por_fk FOREIGN KEY (cancelada_por) REFERENCES starfit.usuarios (id)
                                          ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT membresias_origen_fk       FOREIGN KEY (membresia_origen_id) REFERENCES starfit.membresias (id)
                                          ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT membresias_origen_uk       UNIQUE (membresia_origen_id),   -- una membresía se mejora una sola vez
    CONSTRAINT membresias_estado_ck       CHECK (estado IN ('activa', 'vencida', 'cancelada', 'reemplazada')),
    CONSTRAINT membresias_fechas_ck       CHECK (fecha_fin >= fecha_inicio),
    CONSTRAINT membresias_cancelacion_ck  CHECK (
        (estado = 'cancelada') = (cancelada_en IS NOT NULL AND cancelada_por IS NOT NULL)
    ),
    CONSTRAINT membresias_reemplazo_ck    CHECK ((estado = 'reemplazada') = (reemplazada_en IS NOT NULL)),
    CONSTRAINT membresias_credito_ck      CHECK (credito_aplicado <= precio
                                                 AND (membresia_origen_id IS NOT NULL OR credito_aplicado = 0)),
    -- RN-04 / RNF-BD-03: sin membresías en uso (activa o vencida) superpuestas para el mismo cliente.
    -- v2: las 'reemplazadas' por una mejora tampoco ocupan fechas.
    CONSTRAINT membresias_sin_solapamiento EXCLUDE USING gist (
        cliente_id WITH =,
        daterange(fecha_inicio, fecha_fin, '[]') WITH &&
    ) WHERE (estado IN ('activa', 'vencida'))
);
CREATE INDEX membresias_cliente_fecha_fin_ix ON starfit.membresias (cliente_id, fecha_fin DESC);
CREATE INDEX membresias_activas_fecha_fin_ix ON starfit.membresias (fecha_fin) WHERE estado = 'activa';
CREATE INDEX membresias_plan_id_ix           ON starfit.membresias (plan_id);
CREATE INDEX membresias_usuario_id_ix        ON starfit.membresias (usuario_id);
CREATE INDEX membresias_cancelada_por_ix     ON starfit.membresias (cancelada_por) WHERE cancelada_por IS NOT NULL;
COMMENT ON TABLE  starfit.membresias IS 'Membresías contratadas (RF-02). Precio y fechas congelados; solo cambia el estado.';
COMMENT ON COLUMN starfit.membresias.estado IS
    'activa | vencida (comando diario, RNF-07) | cancelada (solo admin) | reemplazada (v2: mejorada a otro plan con fn_mejorar_membresia).';
COMMENT ON COLUMN starfit.membresias.credito_aplicado IS
    'v2: valor no consumido de la membresía de origen que se descontó del precio. Pago esperado = precio - credito_aplicado.';
COMMENT ON COLUMN starfit.membresias.precio IS 'Precio del plan congelado al momento de la venta (RN-06).';

CREATE TABLE starfit.pagos_membresia (
    id              bigint GENERATED BY DEFAULT AS IDENTITY,
    membresia_id    bigint       NOT NULL,
    usuario_id      bigint       NOT NULL,
    concepto        varchar(100) NOT NULL,
    monto           starfit.d_dinero NOT NULL,
    metodo_pago     starfit.d_metodo_pago NOT NULL,
    fecha_pago      timestamptz(0) NOT NULL DEFAULT now(),
    referencia      varchar(60),
    turno_id        bigint,                                -- v2.3: turno de caja en que se registró
    created_at      timestamptz(0) NOT NULL DEFAULT now(),
    updated_at      timestamptz(0) NOT NULL DEFAULT now(),
    CONSTRAINT pagos_membresia_pk             PRIMARY KEY (id),
    CONSTRAINT pagos_membresia_membresia_fk   FOREIGN KEY (membresia_id) REFERENCES starfit.membresias (id)
                                              ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT pagos_membresia_usuario_fk     FOREIGN KEY (usuario_id) REFERENCES starfit.usuarios (id)
                                              ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT pagos_membresia_monto_ck       CHECK (monto > 0),                       -- RF-PAG-01.4
    CONSTRAINT pagos_membresia_concepto_ck    CHECK (btrim(concepto) <> ''),
    CONSTRAINT pagos_membresia_referencia_ck  CHECK (                                  -- RN-07
        metodo_pago = 'efectivo' OR (referencia IS NOT NULL AND btrim(referencia) <> '')
    )
);
ALTER TABLE starfit.pagos_membresia ADD CONSTRAINT pagos_membresia_turno_fk
    FOREIGN KEY (turno_id) REFERENCES starfit.turnos_caja (id) ON UPDATE RESTRICT ON DELETE RESTRICT;
CREATE INDEX pagos_membresia_turno_ix ON starfit.pagos_membresia (turno_id) WHERE turno_id IS NOT NULL;
CREATE INDEX pagos_membresia_fecha_pago_ix   ON starfit.pagos_membresia (fecha_pago);
CREATE INDEX pagos_membresia_membresia_id_ix ON starfit.pagos_membresia (membresia_id);
CREATE INDEX pagos_membresia_usuario_id_ix   ON starfit.pagos_membresia (usuario_id);
COMMENT ON TABLE starfit.pagos_membresia IS 'Pagos individuales de membresía (RF-13). Solo inserción: no se editan ni se borran.';

-- ---------------------------------------------------------------- 6.4 Comercial
CREATE TABLE starfit.productos (
    id              bigint GENERATED BY DEFAULT AS IDENTITY,
    nombre          varchar(100) NOT NULL,
    precio          starfit.d_dinero NOT NULL,
    stock           integer      NOT NULL DEFAULT 0,
    stock_minimo    integer      NOT NULL DEFAULT 0,
    imagen_public_id varchar(255),
    imagen_url      varchar(500),
    activo          boolean      NOT NULL DEFAULT true,
    created_at      timestamptz(0) NOT NULL DEFAULT now(),
    updated_at      timestamptz(0) NOT NULL DEFAULT now(),
    CONSTRAINT productos_pk              PRIMARY KEY (id),
    CONSTRAINT productos_nombre_uk       UNIQUE (nombre),
    CONSTRAINT productos_stock_ck        CHECK (stock >= 0),          -- RN-08
    CONSTRAINT productos_stock_minimo_ck CHECK (stock_minimo >= 0),
    CONSTRAINT productos_imagen_par_ck  CHECK ((imagen_public_id IS NULL) = (imagen_url IS NULL)),
    CONSTRAINT productos_imagen_id_ck   CHECK (imagen_public_id ~ '^starfit/productos/[A-Za-z0-9_-]+$'),
    CONSTRAINT productos_imagen_url_ck  CHECK (imagen_url ~ '^https://res\.cloudinary\.com/[A-Za-z0-9_-]+/image/upload/'
                                              AND strpos(imagen_url, imagen_public_id) > 0)
);
COMMENT ON TABLE  starfit.productos IS 'Productos de venta (RF-06).';
CREATE UNIQUE INDEX productos_imagen_uk ON starfit.productos (imagen_public_id) WHERE imagen_public_id IS NOT NULL;
COMMENT ON COLUMN starfit.productos.imagen_public_id IS
    'v2.5: identificador del recurso en Cloudinary (carpeta starfit/productos/). Sirve para pedir tamaños, reemplazar y borrar. Nulo = sin foto.';
COMMENT ON COLUMN starfit.productos.imagen_url IS 'v2.5: URL https segura que devuelve Cloudinary al subir (secure_url). Va junto con imagen_public_id.';
COMMENT ON COLUMN starfit.productos.stock IS 'Solo cambia por ventas o por fn_ajustar_stock; cada cambio queda en movimientos_inventario.';

CREATE TABLE starfit.ventas (
    id              bigint GENERATED BY DEFAULT AS IDENTITY,
    cliente_id      bigint,
    usuario_id      bigint       NOT NULL,
    fecha           timestamptz(0) NOT NULL DEFAULT now(),
    total           starfit.d_dinero NOT NULL,
    metodo_pago     starfit.d_metodo_pago NOT NULL,
    referencia      varchar(60),
    turno_id        bigint,                                -- v2.3: turno de caja en que se registró
    created_at      timestamptz(0) NOT NULL DEFAULT now(),
    updated_at      timestamptz(0) NOT NULL DEFAULT now(),
    CONSTRAINT ventas_pk          PRIMARY KEY (id),
    CONSTRAINT ventas_cliente_fk  FOREIGN KEY (cliente_id) REFERENCES starfit.clientes (id)
                                  ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT ventas_usuario_fk  FOREIGN KEY (usuario_id) REFERENCES starfit.usuarios (id)
                                  ON UPDATE RESTRICT ON DELETE RESTRICT
);
ALTER TABLE starfit.ventas ADD CONSTRAINT ventas_turno_fk
    FOREIGN KEY (turno_id) REFERENCES starfit.turnos_caja (id) ON UPDATE RESTRICT ON DELETE RESTRICT;
CREATE INDEX ventas_turno_ix ON starfit.ventas (turno_id) WHERE turno_id IS NOT NULL;
CREATE INDEX ventas_fecha_ix      ON starfit.ventas (fecha);
CREATE INDEX ventas_cliente_id_ix ON starfit.ventas (cliente_id) WHERE cliente_id IS NOT NULL;
CREATE INDEX ventas_usuario_id_ix ON starfit.ventas (usuario_id);
COMMENT ON TABLE starfit.ventas IS 'Cabecera de ventas (RF-14). Solo inserción. cliente_id nulo = venta a no socio.';

CREATE TABLE starfit.detalle_ventas (
    id               bigint GENERATED BY DEFAULT AS IDENTITY,
    venta_id         bigint  NOT NULL,
    producto_id      bigint  NOT NULL,
    cantidad         integer NOT NULL,
    precio_unitario  starfit.d_dinero NOT NULL,
    subtotal         starfit.d_dinero NOT NULL,
    CONSTRAINT detalle_ventas_pk                  PRIMARY KEY (id),
    CONSTRAINT detalle_ventas_venta_fk            FOREIGN KEY (venta_id) REFERENCES starfit.ventas (id)
                                                  ON UPDATE RESTRICT ON DELETE CASCADE,
    CONSTRAINT detalle_ventas_producto_fk         FOREIGN KEY (producto_id) REFERENCES starfit.productos (id)
                                                  ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT detalle_ventas_venta_producto_uk   UNIQUE (venta_id, producto_id),
    CONSTRAINT detalle_ventas_cantidad_ck         CHECK (cantidad > 0),
    CONSTRAINT detalle_ventas_subtotal_ck         CHECK (subtotal = cantidad * precio_unitario)  -- RN-10
);
CREATE INDEX detalle_ventas_producto_id_ix ON starfit.detalle_ventas (producto_id);
COMMENT ON TABLE starfit.detalle_ventas IS 'Detalle de ventas con precio congelado (RN-06). Al insertar descuenta stock automáticamente.';

CREATE TABLE starfit.movimientos_inventario (
    id                bigint GENERATED BY DEFAULT AS IDENTITY,
    producto_id       bigint      NOT NULL,
    tipo              varchar(10) NOT NULL,
    cantidad          integer     NOT NULL,
    stock_anterior    integer     NOT NULL,
    stock_resultante  integer     NOT NULL,
    detalle_venta_id  bigint,
    usuario_id        bigint,
    motivo            varchar(255),
    created_at        timestamptz(0) NOT NULL DEFAULT now(),
    CONSTRAINT movimientos_inventario_pk          PRIMARY KEY (id),
    CONSTRAINT movimientos_inventario_producto_fk FOREIGN KEY (producto_id) REFERENCES starfit.productos (id)
                                                  ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT movimientos_inventario_detalle_fk  FOREIGN KEY (detalle_venta_id) REFERENCES starfit.detalle_ventas (id)
                                                  ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT movimientos_inventario_usuario_fk  FOREIGN KEY (usuario_id) REFERENCES starfit.usuarios (id)
                                                  ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT movimientos_inventario_tipo_ck     CHECK (tipo IN ('inicial', 'venta', 'ajuste')),
    CONSTRAINT movimientos_inventario_cant_ck     CHECK (cantidad <> 0),
    CONSTRAINT movimientos_inventario_saldo_ck    CHECK (stock_resultante = stock_anterior + cantidad
                                                         AND stock_resultante >= 0),
    CONSTRAINT movimientos_inventario_venta_ck    CHECK ((tipo = 'venta') = (detalle_venta_id IS NOT NULL)),
    CONSTRAINT movimientos_inventario_ajuste_ck   CHECK (tipo <> 'ajuste'
                                                         OR (usuario_id IS NOT NULL AND btrim(coalesce(motivo, '')) <> ''))
);
CREATE INDEX movimientos_inventario_producto_ix ON starfit.movimientos_inventario (producto_id, created_at DESC);
CREATE INDEX movimientos_inventario_detalle_ix  ON starfit.movimientos_inventario (detalle_venta_id) WHERE detalle_venta_id IS NOT NULL;
CREATE INDEX movimientos_inventario_usuario_ix  ON starfit.movimientos_inventario (usuario_id) WHERE usuario_id IS NOT NULL;
COMMENT ON TABLE starfit.movimientos_inventario IS 'Kardex: toda variación de stock (inicial, venta, ajuste manual RF-INV-01.2). Solo inserción.';

-- ---------------------------------------------------------------- 6.5 Fidelización
CREATE TABLE starfit.rutinas (
    id                bigint GENERATED BY DEFAULT AS IDENTITY,
    cliente_id        bigint       NOT NULL,
    usuario_id        bigint       NOT NULL,
    nombre            varchar(100) NOT NULL,
    objetivo          varchar(150),
    semana_inicio     date         NOT NULL,
    duracion_semanas  smallint     NOT NULL,
    created_at        timestamptz(0) NOT NULL DEFAULT now(),
    updated_at        timestamptz(0) NOT NULL DEFAULT now(),
    CONSTRAINT rutinas_pk             PRIMARY KEY (id),
    CONSTRAINT rutinas_cliente_fk     FOREIGN KEY (cliente_id) REFERENCES starfit.clientes (id)
                                      ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT rutinas_usuario_fk     FOREIGN KEY (usuario_id) REFERENCES starfit.usuarios (id)
                                      ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT rutinas_duracion_ck    CHECK (duracion_semanas BETWEEN 4 AND 13),         -- RF-09
    CONSTRAINT rutinas_lunes_ck       CHECK (EXTRACT(ISODOW FROM semana_inicio) = 1),   -- lunes
    CONSTRAINT rutinas_nombre_ck      CHECK (btrim(nombre) <> '')
);
CREATE INDEX rutinas_cliente_id_ix ON starfit.rutinas (cliente_id, semana_inicio DESC);
CREATE INDEX rutinas_usuario_id_ix ON starfit.rutinas (usuario_id);
COMMENT ON TABLE starfit.rutinas IS 'Rutinas de entrenamiento por cliente, ciclos de 4 a 13 semanas (RF-09).';

CREATE TABLE starfit.detalle_rutinas (
    id            bigint GENERATED BY DEFAULT AS IDENTITY,
    rutina_id     bigint       NOT NULL,
    dia_semana    smallint     NOT NULL,
    orden         smallint     NOT NULL DEFAULT 1,
    ejercicio     varchar(100) NOT NULL,
    series        smallint     NOT NULL,
    repeticiones  smallint     NOT NULL,
    CONSTRAINT detalle_rutinas_pk          PRIMARY KEY (id),
    CONSTRAINT detalle_rutinas_rutina_fk   FOREIGN KEY (rutina_id) REFERENCES starfit.rutinas (id)
                                           ON UPDATE RESTRICT ON DELETE CASCADE,
    CONSTRAINT detalle_rutinas_orden_uk    UNIQUE (rutina_id, dia_semana, orden),
    CONSTRAINT detalle_rutinas_dia_ck      CHECK (dia_semana BETWEEN 1 AND 7),   -- 1 = lunes (ISO 8601)
    CONSTRAINT detalle_rutinas_orden_ck    CHECK (orden > 0),
    CONSTRAINT detalle_rutinas_series_ck   CHECK (series BETWEEN 1 AND 100),
    CONSTRAINT detalle_rutinas_reps_ck     CHECK (repeticiones BETWEEN 1 AND 1000),
    CONSTRAINT detalle_rutinas_ejercicio_ck CHECK (btrim(ejercicio) <> '')
);
COMMENT ON TABLE starfit.detalle_rutinas IS 'Ejercicios por día de la rutina, ordenados.';

CREATE TABLE starfit.promociones (
    id              bigint GENERATED BY DEFAULT AS IDENTITY,
    plan_id         bigint,
    titulo          varchar(100) NOT NULL,
    descripcion     varchar(500),
    condiciones     varchar(300),
    fecha_inicio    date         NOT NULL,
    fecha_fin       date         NOT NULL,
    descuento_pct   numeric(5,2),
    imagen_public_id varchar(255),
    imagen_url      varchar(500),
    activa          boolean      NOT NULL DEFAULT true,
    created_at      timestamptz(0) NOT NULL DEFAULT now(),
    updated_at      timestamptz(0) NOT NULL DEFAULT now(),
    CONSTRAINT promociones_pk          PRIMARY KEY (id),
    CONSTRAINT promociones_plan_fk     FOREIGN KEY (plan_id) REFERENCES starfit.planes (id)
                                       ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT promociones_fechas_ck   CHECK (fecha_fin >= fecha_inicio),
    CONSTRAINT promociones_desc_ck     CHECK (descuento_pct IS NULL OR (descuento_pct > 0 AND descuento_pct <= 100)),
    CONSTRAINT promociones_titulo_ck   CHECK (btrim(titulo) <> ''),
    CONSTRAINT promociones_imagen_par_ck  CHECK ((imagen_public_id IS NULL) = (imagen_url IS NULL)),
    CONSTRAINT promociones_imagen_id_ck   CHECK (imagen_public_id ~ '^starfit/promociones/[A-Za-z0-9_-]+$'),
    CONSTRAINT promociones_imagen_url_ck  CHECK (imagen_url ~ '^https://res\.cloudinary\.com/[A-Za-z0-9_-]+/image/upload/'
                                              AND strpos(imagen_url, imagen_public_id) > 0)
);
CREATE INDEX promociones_vigencia_ix ON starfit.promociones (fecha_inicio, fecha_fin) WHERE activa;
CREATE INDEX promociones_plan_id_ix  ON starfit.promociones (plan_id) WHERE plan_id IS NOT NULL;
COMMENT ON TABLE starfit.promociones IS 'Promociones por temporada (RF-10). plan_id nulo = promoción general.';
CREATE UNIQUE INDEX promociones_imagen_uk ON starfit.promociones (imagen_public_id) WHERE imagen_public_id IS NOT NULL;
COMMENT ON COLUMN starfit.promociones.imagen_public_id IS
    'v2.5: identificador del recurso en Cloudinary (carpeta starfit/promociones/). Sirve para pedir tamaños, reemplazar y borrar. Nulo = sin imagen.';
COMMENT ON COLUMN starfit.promociones.imagen_url IS 'v2.5: URL https segura que devuelve Cloudinary al subir (secure_url). Va junto con imagen_public_id.';

-- v2.1: parámetros del negocio que el administrador puede ajustar sin tocar código.
CREATE TABLE starfit.parametros (
    clave        varchar(60)  NOT NULL,
    valor        numeric(12,2) NOT NULL,
    descripcion  varchar(255) NOT NULL,
    created_at   timestamptz(0) NOT NULL DEFAULT now(),
    updated_at   timestamptz(0) NOT NULL DEFAULT now(),
    CONSTRAINT parametros_pk       PRIMARY KEY (clave),
    CONSTRAINT parametros_valor_ck CHECK (valor >= 0)
);
COMMENT ON TABLE starfit.parametros IS 'v2.1: valores configurables (p. ej. tarifa del trámite de cambio de fecha de nacimiento).';

-- v2.1: trámite de cambio de fecha de nacimiento (de ella depende el regalo/descuento de cumpleaños).
--   pendiente  → (admin) aprobada | rechazada
--   aprobada   → (personal, cobrando la tarifa) aplicada
-- Quien solicita no puede aprobar su propia solicitud (separación de funciones).
CREATE TABLE starfit.solicitudes_fecha_nacimiento (
    id               bigint GENERATED BY DEFAULT AS IDENTITY,
    cliente_id       bigint       NOT NULL,
    fecha_anterior   date         NOT NULL,
    fecha_nueva      date         NOT NULL,
    motivo           varchar(255) NOT NULL,
    tarifa           starfit.d_dinero NOT NULL,            -- congelada al solicitar (se informa al cliente)
    estado           varchar(10)  NOT NULL DEFAULT 'pendiente',
    solicitada_por   bigint       NOT NULL,
    revisada_por     bigint,
    revisada_en      timestamptz(0),
    observacion      varchar(255),                          -- motivo del rechazo o nota del administrador
    aplicada_por     bigint,
    aplicada_en      timestamptz(0),
    metodo_pago      starfit.d_metodo_pago,
    referencia       varchar(60),
    turno_id         bigint,                                -- v2.3: turno de caja en que se cobró
    exonerada        boolean      NOT NULL DEFAULT false,  -- v2.2: el admin no cobra (p. ej. error del gimnasio)
    created_at       timestamptz(0) NOT NULL DEFAULT now(),
    updated_at       timestamptz(0) NOT NULL DEFAULT now(),
    CONSTRAINT sol_fnac_pk            PRIMARY KEY (id),
    CONSTRAINT sol_fnac_cliente_fk    FOREIGN KEY (cliente_id)     REFERENCES starfit.clientes (id) ON DELETE RESTRICT,
    CONSTRAINT sol_fnac_solicita_fk   FOREIGN KEY (solicitada_por) REFERENCES starfit.usuarios (id) ON DELETE RESTRICT,
    CONSTRAINT sol_fnac_revisa_fk     FOREIGN KEY (revisada_por)   REFERENCES starfit.usuarios (id) ON DELETE RESTRICT,
    CONSTRAINT sol_fnac_aplica_fk     FOREIGN KEY (aplicada_por)   REFERENCES starfit.usuarios (id) ON DELETE RESTRICT,
    CONSTRAINT sol_fnac_estado_ck     CHECK (estado IN ('pendiente', 'aprobada', 'rechazada', 'aplicada')),
    CONSTRAINT sol_fnac_distinta_ck   CHECK (fecha_nueva <> fecha_anterior),
    CONSTRAINT sol_fnac_motivo_ck     CHECK (length(btrim(motivo)) >= 10),
    CONSTRAINT sol_fnac_revision_ck   CHECK ((estado = 'pendiente') = (revisada_por IS NULL AND revisada_en IS NULL)),
    CONSTRAINT sol_fnac_separacion_ck CHECK (revisada_por IS NULL OR revisada_por <> solicitada_por),
    CONSTRAINT sol_fnac_rechazo_ck    CHECK (estado <> 'rechazada' OR btrim(coalesce(observacion, '')) <> ''),
    CONSTRAINT sol_fnac_aplicada_ck   CHECK ((estado = 'aplicada') = (aplicada_por IS NOT NULL AND aplicada_en IS NOT NULL)),
    CONSTRAINT sol_fnac_exonera_ck    CHECK (NOT exonerada OR estado IN ('aprobada', 'aplicada')),
    CONSTRAINT sol_fnac_cobro_ck      CHECK (                -- se cobra al aplicar, salvo tarifa 0 o exonerada
        estado <> 'aplicada'
        OR ((tarifa = 0 OR exonerada) AND metodo_pago IS NULL)
        OR (tarifa > 0 AND NOT exonerada AND metodo_pago IS NOT NULL
            AND (metodo_pago = 'efectivo' OR btrim(coalesce(referencia, '')) <> '')))
);
ALTER TABLE starfit.solicitudes_fecha_nacimiento ADD CONSTRAINT sol_fnac_turno_fk
    FOREIGN KEY (turno_id) REFERENCES starfit.turnos_caja (id) ON UPDATE RESTRICT ON DELETE RESTRICT;
CREATE INDEX sol_fnac_turno_ix ON starfit.solicitudes_fecha_nacimiento (turno_id) WHERE turno_id IS NOT NULL;
-- Un solo trámite abierto por cliente.
CREATE UNIQUE INDEX sol_fnac_abierta_uk ON starfit.solicitudes_fecha_nacimiento (cliente_id)
    WHERE estado IN ('pendiente', 'aprobada');
CREATE INDEX sol_fnac_estado_ix   ON starfit.solicitudes_fecha_nacimiento (estado, created_at);
CREATE INDEX sol_fnac_aplicada_ix ON starfit.solicitudes_fecha_nacimiento (aplicada_en) WHERE estado = 'aplicada';
CREATE INDEX sol_fnac_solicita_ix ON starfit.solicitudes_fecha_nacimiento (solicitada_por);
CREATE INDEX sol_fnac_revisa_ix   ON starfit.solicitudes_fecha_nacimiento (revisada_por) WHERE revisada_por IS NOT NULL;
CREATE INDEX sol_fnac_aplica_ix   ON starfit.solicitudes_fecha_nacimiento (aplicada_por) WHERE aplicada_por IS NOT NULL;
COMMENT ON TABLE starfit.solicitudes_fecha_nacimiento IS
    'v2.1: trámite solicitar → aprobar (admin) → aplicar cobrando la tarifa. Solo se modifica con las funciones fn_*_fecha_nacimiento; no se borra.';

-- ---------------------------------------------------------------- v2.4 Asistencia y aforo
-- Control diario de asistencia (Acta de Trabajo No. 1) y aforo (Perfil MIPYME).
-- No hay reservas por turno ni por área: el gimnasio atiende por orden de llegada. Las zonas
-- húmedas abren el día designado (miércoles, configurable) para todo cliente con membresía vigente.
CREATE TABLE starfit.asistencias (
    id                     bigint GENERATED BY DEFAULT AS IDENTITY,
    cliente_id             bigint       NOT NULL,
    membresia_id           bigint       NOT NULL,       -- membresía vigente que habilitó el ingreso
    area                   varchar(14)  NOT NULL DEFAULT 'general',
    fecha                  date         NOT NULL,       -- día local del ingreso
    entrada_en             timestamptz(0) NOT NULL DEFAULT now(),
    salida_en              timestamptz(0),
    salida_automatica      boolean      NOT NULL DEFAULT false,
    registrado_por         bigint       NOT NULL,
    salida_registrada_por  bigint,
    created_at             timestamptz(0) NOT NULL DEFAULT now(),
    updated_at             timestamptz(0) NOT NULL DEFAULT now(),
    CONSTRAINT asistencias_pk           PRIMARY KEY (id),
    CONSTRAINT asistencias_cliente_fk   FOREIGN KEY (cliente_id)     REFERENCES starfit.clientes (id)   ON DELETE RESTRICT,
    CONSTRAINT asistencias_membresia_fk FOREIGN KEY (membresia_id)   REFERENCES starfit.membresias (id) ON DELETE RESTRICT,
    CONSTRAINT asistencias_registra_fk  FOREIGN KEY (registrado_por) REFERENCES starfit.usuarios (id)   ON DELETE RESTRICT,
    CONSTRAINT asistencias_salida_fk    FOREIGN KEY (salida_registrada_por) REFERENCES starfit.usuarios (id) ON DELETE RESTRICT,
    CONSTRAINT asistencias_area_ck      CHECK (area IN ('general', 'zonas_humedas')),
    CONSTRAINT asistencias_salida_ck    CHECK (salida_en IS NULL OR salida_en >= entrada_en),
    CONSTRAINT asistencias_auto_ck      CHECK (NOT salida_automatica OR salida_en IS NOT NULL)
);
-- Un cliente no puede tener dos ingresos abiertos en la misma área.
CREATE UNIQUE INDEX asistencias_abierta_uk ON starfit.asistencias (cliente_id, area) WHERE salida_en IS NULL;
CREATE INDEX asistencias_fecha_ix      ON starfit.asistencias (fecha, area);
CREATE INDEX asistencias_dentro_ix     ON starfit.asistencias (area) WHERE salida_en IS NULL;
CREATE INDEX asistencias_cliente_ix    ON starfit.asistencias (cliente_id, fecha DESC);
CREATE INDEX asistencias_membresia_ix  ON starfit.asistencias (membresia_id);
CREATE INDEX asistencias_registra_ix   ON starfit.asistencias (registrado_por);
CREATE INDEX asistencias_salida_ix     ON starfit.asistencias (salida_registrada_por) WHERE salida_registrada_por IS NOT NULL;
COMMENT ON TABLE starfit.asistencias IS
    'v2.4: control diario de asistencia (entrada y salida por área) y base del aforo. Solo se modifica con fn_*_asistencia; no se borra.';

-- ---------------------------------------------------------------- 6.5b Imágenes por eliminar (v2.5)
-- Cola de recursos de Cloudinary que ya no usa ninguna fila. La llena un trigger al reemplazar o quitar
-- una imagen, dentro de la misma transacción; si la transacción se revierte, no se encola nada.
-- El comando programado imagenes:limpiar de Laravel los borra en Cloudinary y marca eliminada_en.
CREATE TABLE starfit.imagenes_por_eliminar (
    id              bigint GENERATED BY DEFAULT AS IDENTITY,
    public_id       varchar(255) NOT NULL,
    tabla           varchar(63)  NOT NULL,
    registro_id     bigint       NOT NULL,
    encolada_en     timestamptz(0) NOT NULL DEFAULT now(),
    intentos        smallint     NOT NULL DEFAULT 0,
    ultimo_error    varchar(500),
    eliminada_en    timestamptz(0),
    CONSTRAINT imagenes_por_eliminar_pk       PRIMARY KEY (id),
    CONSTRAINT imagenes_por_eliminar_tabla_ck CHECK (tabla IN ('productos', 'planes', 'promociones')),
    CONSTRAINT imagenes_por_eliminar_int_ck   CHECK (intentos >= 0)
);
CREATE INDEX imagenes_por_eliminar_pend_ix ON starfit.imagenes_por_eliminar (encolada_en) WHERE eliminada_en IS NULL;
COMMENT ON TABLE starfit.imagenes_por_eliminar IS
    'v2.5: imágenes reemplazadas o quitadas que falta borrar en Cloudinary (evita archivos huérfanos). '
    'Solo la llena el trigger; la app solo marca intentos, ultimo_error y eliminada_en.';

-- ---------------------------------------------------------------- 6.6 Auditoría
CREATE TABLE starfit.auditoria (
    id              bigint GENERATED BY DEFAULT AS IDENTITY,
    tabla           varchar(63)  NOT NULL,
    operacion       varchar(6)   NOT NULL,
    registro_id     varchar(60),
    usuario_app_id  bigint,
    usuario_bd      varchar(63)  NOT NULL DEFAULT current_user,
    datos_antes     jsonb,
    datos_despues   jsonb,
    fecha           timestamptz  NOT NULL DEFAULT now(),
    CONSTRAINT auditoria_pk         PRIMARY KEY (id),
    CONSTRAINT auditoria_op_ck      CHECK (operacion IN ('INSERT', 'UPDATE', 'DELETE'))
);
CREATE INDEX auditoria_tabla_registro_ix ON starfit.auditoria (tabla, registro_id);
CREATE INDEX auditoria_fecha_ix          ON starfit.auditoria (fecha DESC);
CREATE INDEX auditoria_usuario_app_ix    ON starfit.auditoria (usuario_app_id) WHERE usuario_app_id IS NOT NULL;
COMMENT ON TABLE  starfit.auditoria IS 'Bitácora automática de cambios en tablas sensibles. Nunca guarda contraseñas.';
COMMENT ON COLUMN starfit.auditoria.usuario_app_id IS
    'Usuario de StarFit. Laravel lo informa con: SELECT set_config(''starfit.usuario_id'', :id, true) dentro de la transacción.';

-- ---------------------------------------------------------------- Infraestructura de Laravel
CREATE TABLE starfit.migrations (
    id         serial       PRIMARY KEY,
    migration  varchar(255) NOT NULL,
    batch      integer      NOT NULL
);

CREATE TABLE starfit.password_reset_tokens (
    email       varchar(255) PRIMARY KEY,
    token       varchar(255) NOT NULL,
    created_at  timestamp(0)
);

CREATE TABLE starfit.sessions (
    id             varchar(255) PRIMARY KEY,
    user_id        bigint REFERENCES starfit.usuarios (id) ON DELETE CASCADE,
    ip_address     varchar(45),
    user_agent     text,
    payload        text    NOT NULL,
    last_activity  integer NOT NULL
);
CREATE INDEX sessions_user_id_ix       ON starfit.sessions (user_id);
CREATE INDEX sessions_last_activity_ix ON starfit.sessions (last_activity);

CREATE TABLE starfit.cache (
    key         varchar(255) PRIMARY KEY,
    value       text    NOT NULL,
    expiration  integer NOT NULL
);
CREATE INDEX cache_expiration_ix ON starfit.cache (expiration);

CREATE TABLE starfit.cache_locks (
    key         varchar(255) PRIMARY KEY,
    owner       varchar(255) NOT NULL,
    expiration  integer NOT NULL
);
CREATE INDEX cache_locks_expiration_ix ON starfit.cache_locks (expiration);

COMMENT ON TABLE starfit.sessions IS 'Sesiones de Laravel (DA-08, SESSION_DRIVER=database).';
COMMENT ON TABLE starfit.cache_locks IS 'Bloqueos de Laravel; los usa withoutOverlapping() del Scheduler.';

-- =====================================================================================
-- FUNCIONES INTERNAS DE VALIDACIÓN
-- =====================================================================================

CREATE FUNCTION starfit.fn__rol_de(p_usuario_id bigint)
RETURNS text
LANGUAGE sql STABLE
SET search_path = ''
AS $$
    SELECT r.nombre
      FROM starfit.usuarios u
      JOIN starfit.roles r ON r.id = u.rol_id
     WHERE u.id = p_usuario_id AND u.activo
$$;

-- El usuario debe ser personal activo (admin, encargado o entrenador).
CREATE FUNCTION starfit.fn__assert_personal(p_usuario_id bigint)
RETURNS void
LANGUAGE plpgsql STABLE
SET search_path = ''
AS $$
BEGIN
    IF coalesce(starfit.fn__rol_de(p_usuario_id), '') NOT IN ('admin', 'encargado', 'entrenador') THEN
        RAISE EXCEPTION 'El usuario % no es personal activo.', p_usuario_id
            USING ERRCODE = 'SF003';
    END IF;
END $$;

-- v2.3: operaciones con dinero, inventario y datos de clientes: solo admin o encargado (no entrenador).
CREATE FUNCTION starfit.fn__assert_caja(p_usuario_id bigint)
RETURNS void
LANGUAGE plpgsql STABLE
SET search_path = ''
AS $$
BEGIN
    IF coalesce(starfit.fn__rol_de(p_usuario_id), '') NOT IN ('admin', 'encargado') THEN
        RAISE EXCEPTION 'El usuario % no está autorizado: la operación requiere un encargado o un administrador activo.', p_usuario_id
            USING ERRCODE = 'SF003';
    END IF;
END $$;

CREATE FUNCTION starfit.fn__assert_admin(p_usuario_id bigint)
RETURNS void
LANGUAGE plpgsql STABLE
SET search_path = ''
AS $$
BEGIN
    IF coalesce(starfit.fn__rol_de(p_usuario_id), '') <> 'admin' THEN
        RAISE EXCEPTION 'La operación requiere un administrador activo (usuario %).', p_usuario_id
            USING ERRCODE = 'SF003';
    END IF;
END $$;

-- v2.2: usuario de StarFit que opera en la transacción (Laravel: set_config('starfit.usuario_id', id, true)).
CREATE FUNCTION starfit.fn__usuario_sesion()
RETURNS bigint
LANGUAGE sql STABLE
SET search_path = ''
AS $$
    SELECT CASE WHEN current_setting('starfit.usuario_id', true) ~ '^[0-9]+$'
                THEN current_setting('starfit.usuario_id', true)::bigint END
$$;

-- v2.3: turno de caja abierto; lo bloquea en modo compartido para que no se cierre mientras se cobra.
-- Sin turno abierto, error SF005 (Laravel debe ofrecer "Abrir turno").
CREATE FUNCTION starfit.fn__turno_abierto()
RETURNS bigint
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = ''
AS $$
DECLARE
    v_id bigint;
BEGIN
    SELECT id INTO v_id FROM starfit.turnos_caja WHERE estado = 'abierto' FOR SHARE;
    IF v_id IS NULL THEN
        RAISE EXCEPTION 'No hay un turno de caja abierto: no se puede registrar el cobro.'
            USING ERRCODE = 'SF005', HINT = 'El encargado debe abrir un turno (fn_abrir_turno).';
    END IF;
    RETURN v_id;
END $$;

-- Único punto que modifica productos.stock y escribe el kardex.
CREATE FUNCTION starfit.fn__mover_stock(
    p_producto_id      bigint,
    p_cantidad         integer,
    p_tipo             text,
    p_usuario_id       bigint,
    p_detalle_venta_id bigint,
    p_motivo           text
)
RETURNS integer
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = ''
AS $$
DECLARE
    v_stock   integer;
    v_nombre  text;
    v_nuevo   integer;
BEGIN
    SELECT stock, nombre INTO v_stock, v_nombre
      FROM starfit.productos
     WHERE id = p_producto_id
       FOR UPDATE;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'El producto % no existe.', p_producto_id USING ERRCODE = 'SF004';
    END IF;

    v_nuevo := v_stock + p_cantidad;
    IF v_nuevo < 0 THEN
        RAISE EXCEPTION 'Stock insuficiente de "%": disponible %, solicitado %.',
                        v_nombre, v_stock, abs(p_cantidad)
            USING ERRCODE = 'SF001',
                  DETAIL  = format('producto_id=%s', p_producto_id);
    END IF;

    PERFORM set_config('starfit.mov_inventario', 'on', true);
    UPDATE starfit.productos SET stock = v_nuevo WHERE id = p_producto_id;
    PERFORM set_config('starfit.mov_inventario', 'off', true);

    INSERT INTO starfit.movimientos_inventario
           (producto_id, tipo, cantidad, stock_anterior, stock_resultante,
            detalle_venta_id, usuario_id, motivo)
    VALUES (p_producto_id, p_tipo, p_cantidad, v_stock, v_nuevo,
            p_detalle_venta_id, p_usuario_id, nullif(btrim(p_motivo), ''));

    RETURN v_nuevo;
END $$;

-- =====================================================================================
-- TRIGGERS
-- =====================================================================================

-- created_at / updated_at -----------------------------------------------------------
CREATE FUNCTION starfit.fn_tg_timestamps()
RETURNS trigger
LANGUAGE plpgsql
SET search_path = ''
AS $$
BEGIN
    IF TG_OP = 'INSERT' THEN
        NEW.created_at := coalesce(NEW.created_at, now());
        NEW.updated_at := coalesce(NEW.updated_at, NEW.created_at);
    ELSE
        NEW.created_at := OLD.created_at;          -- created_at es inmutable
        NEW.updated_at := now();
    END IF;
    RETURN NEW;
END $$;

DO $$
DECLARE t text;
BEGIN
    FOREACH t IN ARRAY ARRAY['roles','usuarios','clientes','planes','beneficios','membresias',
                             'pagos_membresia','productos','ventas','rutinas','promociones',
                             'solicitudes_fecha_nacimiento','parametros','turnos_caja','asistencias']
    LOOP
        EXECUTE format(
            'CREATE TRIGGER trg_%1$s_00_timestamps BEFORE INSERT OR UPDATE ON starfit.%1$I
             FOR EACH ROW EXECUTE FUNCTION starfit.fn_tg_timestamps()', t);
    END LOOP;
END $$;

-- Tablas de solo inserción / sin borrado (RNF-SEG-05, RNF-08) ------------------------
CREATE FUNCTION starfit.fn_tg_bloquear_modificacion()
RETURNS trigger
LANGUAGE plpgsql
SET search_path = ''
AS $$
BEGIN
    RAISE EXCEPTION 'Operación % no permitida sobre %: los registros históricos no se modifican ni se eliminan.',
                    TG_OP, TG_TABLE_NAME
        USING ERRCODE = 'SF002',
              HINT    = 'Registre un movimiento compensatorio en lugar de alterar el historial.';
END $$;

DO $$
DECLARE t text;
BEGIN
    -- Solo inserción: ni UPDATE ni DELETE ni TRUNCATE
    FOREACH t IN ARRAY ARRAY['pagos_membresia','ventas','detalle_ventas','movimientos_inventario','auditoria']
    LOOP
        EXECUTE format('CREATE TRIGGER trg_%1$s_01_inmutable BEFORE UPDATE OR DELETE ON starfit.%1$I
                        FOR EACH ROW EXECUTE FUNCTION starfit.fn_tg_bloquear_modificacion()', t);
        EXECUTE format('CREATE TRIGGER trg_%1$s_01_no_truncate BEFORE TRUNCATE ON starfit.%1$I
                        FOR EACH STATEMENT EXECUTE FUNCTION starfit.fn_tg_bloquear_modificacion()', t);
    END LOOP;
    -- Sin borrado (se desactivan o cancelan): RN-12
    FOREACH t IN ARRAY ARRAY['membresias','clientes','usuarios','planes','productos','roles',
                             'solicitudes_fecha_nacimiento','parametros','turnos_caja','asistencias']
    LOOP
        EXECUTE format('CREATE TRIGGER trg_%1$s_01_no_delete BEFORE DELETE ON starfit.%1$I
                        FOR EACH ROW EXECUTE FUNCTION starfit.fn_tg_bloquear_modificacion()', t);
        EXECUTE format('CREATE TRIGGER trg_%1$s_01_no_truncate BEFORE TRUNCATE ON starfit.%1$I
                        FOR EACH STATEMENT EXECUTE FUNCTION starfit.fn_tg_bloquear_modificacion()', t);
    END LOOP;
END $$;

-- Usuarios -----------------------------------------------------------------------------
CREATE FUNCTION starfit.fn_tg_usuarios_validar()
RETURNS trigger
LANGUAGE plpgsql
SET search_path = ''
AS $$
DECLARE
    v_rol_old text;
    v_rol_new text;
    v_rol_ins text;
    v_hay_admin boolean;
BEGIN
    NEW.email  := lower(btrim(NEW.email));
    NEW.nombre := regexp_replace(btrim(NEW.nombre), '\s+', ' ', 'g');

    -- v2.2: solo un administrador crea cuentas o cambia rol / estado activo de una cuenta.
    --   Excepciones: la primera cuenta admin (AdminSeeder, cuando aún no hay admin activo)
    --   y el autorregistro de clientes (fn_autorregistro_cliente, solo rol cliente).
    IF TG_OP = 'INSERT' OR NEW.rol_id IS DISTINCT FROM OLD.rol_id OR NEW.activo IS DISTINCT FROM OLD.activo THEN
        SELECT nombre INTO v_rol_ins FROM starfit.roles WHERE id = NEW.rol_id;
        SELECT EXISTS (SELECT 1 FROM starfit.usuarios u JOIN starfit.roles r ON r.id = u.rol_id
                        WHERE r.nombre = 'admin' AND u.activo) INTO v_hay_admin;
        IF TG_OP = 'INSERT' AND v_rol_ins = 'cliente'
           AND coalesce(current_setting('starfit.autorregistro', true), 'off') = 'on' THEN
            NULL;                                             -- autorregistro de cliente
        ELSIF TG_OP = 'INSERT' AND v_rol_ins = 'admin' AND NOT v_hay_admin THEN
            NULL;                                             -- administrador inicial
        ELSIF coalesce(starfit.fn__rol_de(starfit.fn__usuario_sesion()), '') <> 'admin' THEN
            RAISE EXCEPTION 'Solo un administrador puede crear cuentas o cambiar su rol o estado (usuario en sesión: %).',
                            coalesce(starfit.fn__usuario_sesion()::text, 'ninguno')
                USING ERRCODE = 'SF003',
                      HINT = 'Laravel debe ejecutar set_config(''starfit.usuario_id'', <id del admin>, true) en la transacción. Los clientes pueden usar el autorregistro.';
        END IF;
    END IF;

    IF TG_OP = 'UPDATE' THEN
        SELECT nombre INTO v_rol_old FROM starfit.roles WHERE id = OLD.rol_id;
        SELECT nombre INTO v_rol_new FROM starfit.roles WHERE id = NEW.rol_id;

        -- RF-SEG-02.5: no dejar el sistema sin administrador activo.
        IF OLD.activo AND v_rol_old = 'admin'
           AND (NOT NEW.activo OR v_rol_new <> 'admin') THEN
            PERFORM 1
               FROM starfit.usuarios u
               JOIN starfit.roles r ON r.id = u.rol_id
              WHERE r.nombre = 'admin' AND u.activo
                FOR UPDATE OF u;
            IF NOT EXISTS (
                SELECT 1 FROM starfit.usuarios u JOIN starfit.roles r ON r.id = u.rol_id
                 WHERE r.nombre = 'admin' AND u.activo AND u.id <> OLD.id
            ) THEN
                RAISE EXCEPTION 'No se puede desactivar ni cambiar el rol del único administrador activo.'
                    USING ERRCODE = 'SF004';
            END IF;
        END IF;

        -- Una cuenta vinculada a un cliente debe seguir siendo de rol cliente (RF-SEG-02.3).
        IF NEW.rol_id <> OLD.rol_id AND v_rol_new <> 'cliente'
           AND EXISTS (SELECT 1 FROM starfit.clientes WHERE usuario_id = NEW.id) THEN
            RAISE EXCEPTION 'La cuenta % está vinculada a un cliente; su rol debe ser "cliente".', NEW.id
                USING ERRCODE = 'SF004';
        END IF;
    END IF;
    RETURN NEW;
END $$;

CREATE TRIGGER trg_usuarios_10_validar
    BEFORE INSERT OR UPDATE ON starfit.usuarios
    FOR EACH ROW EXECUTE FUNCTION starfit.fn_tg_usuarios_validar();

-- v2: si cambia el correo de una cuenta vinculada, el correo del cliente se actualiza igual.
CREATE FUNCTION starfit.fn_tg_usuarios_sincronizar_correo()
RETURNS trigger
LANGUAGE plpgsql
SET search_path = ''
AS $$
BEGIN
    IF NEW.email IS DISTINCT FROM OLD.email THEN
        UPDATE starfit.clientes SET correo = NEW.email WHERE usuario_id = NEW.id;
    END IF;
    RETURN NULL;
END $$;

CREATE TRIGGER trg_usuarios_20_sincronizar_correo
    AFTER UPDATE OF email ON starfit.usuarios
    FOR EACH ROW EXECUTE FUNCTION starfit.fn_tg_usuarios_sincronizar_correo();

-- Clientes -----------------------------------------------------------------------------
CREATE FUNCTION starfit.fn_tg_clientes_validar()
RETURNS trigger
LANGUAGE plpgsql
SET search_path = ''
AS $$
DECLARE
    v_email_cuenta text;
BEGIN
    NEW.nombres   := regexp_replace(btrim(NEW.nombres),   '\s+', ' ', 'g');
    NEW.apellidos := regexp_replace(btrim(NEW.apellidos), '\s+', ' ', 'g');
    NEW.telefono  := btrim(NEW.telefono);
    NEW.correo    := nullif(lower(btrim(NEW.correo)), '');

    IF NEW.fecha_nacimiento > starfit.fn_hoy() THEN
        RAISE EXCEPTION 'La fecha de nacimiento no puede ser futura.' USING ERRCODE = 'SF004';
    END IF;

    -- v2.2: origen y verificación de la fecha al crear la ficha.
    --   · autorregistro → nace SIN verificar (lo coteja recepción con el documento).
    --   · recepción     → la verifica quien la registra (debe ser personal activo en starfit.usuario_id).
    IF TG_OP = 'INSERT' THEN
        IF coalesce(current_setting('starfit.autorregistro', true), 'off') = 'on' THEN
            NEW.origen := 'autorregistro';
            NEW.fecha_nac_verificada_por := NULL;
            NEW.fecha_nac_verificada_en  := NULL;
        ELSE
            NEW.origen := 'recepcion';
            IF coalesce(starfit.fn__rol_de(starfit.fn__usuario_sesion()), '') IN ('admin', 'encargado') THEN
                NEW.fecha_nac_verificada_por := starfit.fn__usuario_sesion();
                NEW.fecha_nac_verificada_en  := now();
            ELSE
                NEW.fecha_nac_verificada_por := NULL;
                NEW.fecha_nac_verificada_en  := NULL;
            END IF;
        END IF;
    ELSIF NEW.origen IS DISTINCT FROM OLD.origen THEN
        RAISE EXCEPTION 'El origen del cliente no se modifica.' USING ERRCODE = 'SF002';
    END IF;

    -- v2.1: la fecha de nacimiento solo cambia con fn_aplicar_cambio_fecha_nacimiento() (trámite aprobado).
    IF TG_OP = 'UPDATE' AND NEW.fecha_nacimiento IS DISTINCT FROM OLD.fecha_nacimiento
       AND coalesce(current_setting('starfit.cambio_fecha_nac', true), 'off') <> 'on' THEN
        RAISE EXCEPTION 'La fecha de nacimiento del cliente % no se edita directamente.', OLD.id
            USING ERRCODE = 'SF002',
                  HINT = 'Registre una solicitud (fn_solicitar_cambio_fecha_nacimiento), que la apruebe un administrador y luego aplíquela cobrando la tarifa.';
    END IF;

    -- La cuenta del portal debe ser de rol cliente (RF-SEG-02.3)
    IF NEW.usuario_id IS NOT NULL
       AND (TG_OP = 'INSERT' OR NEW.usuario_id IS DISTINCT FROM OLD.usuario_id)
       AND coalesce((SELECT r.nombre FROM starfit.usuarios u JOIN starfit.roles r ON r.id = u.rol_id
                      WHERE u.id = NEW.usuario_id), '') <> 'cliente' THEN
        RAISE EXCEPTION 'La cuenta % no tiene rol "cliente" y no puede vincularse a un cliente.', NEW.usuario_id
            USING ERRCODE = 'SF004';
    END IF;

    -- v2: el cliente se identifica por correo; si tiene cuenta, debe ser el mismo correo de la cuenta.
    IF NEW.usuario_id IS NOT NULL THEN
        SELECT email INTO v_email_cuenta FROM starfit.usuarios WHERE id = NEW.usuario_id;
        NEW.correo := coalesce(NEW.correo, v_email_cuenta);
        IF NEW.correo IS DISTINCT FROM v_email_cuenta THEN
            RAISE EXCEPTION 'El correo del cliente (%) debe coincidir con el de su cuenta (%).', NEW.correo, v_email_cuenta
                USING ERRCODE = 'SF004';
        END IF;
    END IF;
    RETURN NEW;
END $$;

CREATE TRIGGER trg_clientes_10_validar
    BEFORE INSERT OR UPDATE ON starfit.clientes
    FOR EACH ROW EXECUTE FUNCTION starfit.fn_tg_clientes_validar();

-- 8.5 Membresías ---------------------------------------------------------------------------
CREATE FUNCTION starfit.fn_tg_membresias_insert()
RETURNS trigger
LANGUAGE plpgsql
SET search_path = ''
AS $$
DECLARE
    v_plan    starfit.planes%ROWTYPE;
    v_activo  boolean;
BEGIN
    PERFORM starfit.fn__assert_caja(NEW.usuario_id);

    SELECT activo INTO v_activo FROM starfit.clientes WHERE id = NEW.cliente_id;
    IF v_activo IS DISTINCT FROM true THEN
        RAISE EXCEPTION 'El cliente % no existe o está desactivado.', NEW.cliente_id USING ERRCODE = 'SF004';
    END IF;

    SELECT * INTO v_plan FROM starfit.planes WHERE id = NEW.plan_id;
    IF NOT FOUND OR NOT v_plan.activo THEN                                  -- RF-MEM-01.3
        RAISE EXCEPTION 'Solo se pueden asignar planes activos (plan %).', NEW.plan_id USING ERRCODE = 'SF004';
    END IF;

    NEW.precio       := coalesce(NEW.precio, v_plan.precio);                -- RN-06
    NEW.fecha_inicio := coalesce(NEW.fecha_inicio, starfit.fn_hoy());
    NEW.fecha_fin    := coalesce(NEW.fecha_fin, NEW.fecha_inicio + v_plan.duracion_dias - 1);

    IF NEW.fecha_fin <> NEW.fecha_inicio + v_plan.duracion_dias - 1 THEN    -- RN-03
        RAISE EXCEPTION 'fecha_fin debe ser fecha_inicio + % - 1 = % (RN-03).',
                        v_plan.duracion_dias, NEW.fecha_inicio + v_plan.duracion_dias - 1
            USING ERRCODE = 'SF004';
    END IF;

    -- v2: una membresía que nace de una mejora debe apuntar a una reemplazada del mismo cliente.
    IF NEW.membresia_origen_id IS NOT NULL AND NOT EXISTS (
           SELECT 1 FROM starfit.membresias o
            WHERE o.id = NEW.membresia_origen_id
              AND o.cliente_id = NEW.cliente_id
              AND o.estado = 'reemplazada') THEN
        RAISE EXCEPTION 'La membresía de origen % no es una membresía reemplazada de este cliente.', NEW.membresia_origen_id
            USING ERRCODE = 'SF004', HINT = 'Use fn_mejorar_membresia() para cambiar a un plan mejor.';
    END IF;

    IF NEW.estado IN ('cancelada', 'reemplazada') THEN
        RAISE EXCEPTION 'No se puede registrar una membresía ya %.', NEW.estado USING ERRCODE = 'SF004';
    ELSIF NEW.estado = 'vencida' AND NEW.fecha_fin >= starfit.fn_hoy() THEN
        RAISE EXCEPTION 'Una membresía vigente no puede registrarse como vencida.' USING ERRCODE = 'SF004';
    ELSIF NEW.estado = 'activa' AND NEW.fecha_fin < starfit.fn_hoy() THEN
        NEW.estado := 'vencida';                                            -- carga histórica
    END IF;

    NEW.cancelada_en := NULL;
    NEW.cancelada_por := NULL;
    NEW.motivo_cancelacion := NULL;
    NEW.reemplazada_en := NULL;
    NEW.credito_aplicado := coalesce(NEW.credito_aplicado, 0);
    RETURN NEW;
END $$;

CREATE TRIGGER trg_membresias_10_insert
    BEFORE INSERT ON starfit.membresias
    FOR EACH ROW EXECUTE FUNCTION starfit.fn_tg_membresias_insert();

-- Solo cambia el estado, con transiciones válidas (Diagrama 5.4).
CREATE FUNCTION starfit.fn_tg_membresias_update()
RETURNS trigger
LANGUAGE plpgsql
SET search_path = ''
AS $$
BEGIN
    IF (NEW.cliente_id, NEW.plan_id, NEW.usuario_id, NEW.fecha_inicio, NEW.fecha_fin, NEW.precio,
        NEW.membresia_origen_id, NEW.credito_aplicado)
       IS DISTINCT FROM
       (OLD.cliente_id, OLD.plan_id, OLD.usuario_id, OLD.fecha_inicio, OLD.fecha_fin, OLD.precio,
        OLD.membresia_origen_id, OLD.credito_aplicado) THEN
        RAISE EXCEPTION 'Cliente, plan, fechas y precio de una membresía son inmutables (membresía %).', OLD.id
            USING ERRCODE = 'SF002', HINT = 'Para cambiar de plan, cancele y asigne una nueva membresía.';
    END IF;

    IF NEW.estado IS DISTINCT FROM OLD.estado THEN
        IF OLD.estado = 'activa' AND NEW.estado = 'vencida' THEN
            IF OLD.fecha_fin >= starfit.fn_hoy() THEN
                RAISE EXCEPTION 'La membresía % aún está vigente; no puede marcarse como vencida.', OLD.id
                    USING ERRCODE = 'SF004';
            END IF;
        ELSIF OLD.estado = 'activa' AND NEW.estado = 'cancelada' THEN
            PERFORM starfit.fn__assert_admin(NEW.cancelada_por);            -- solo admin cancela
            IF btrim(coalesce(NEW.motivo_cancelacion, '')) = '' THEN
                RAISE EXCEPTION 'Debe indicar el motivo de la cancelación.' USING ERRCODE = 'SF004';
            END IF;
            NEW.cancelada_en := now();
        ELSIF OLD.estado = 'activa' AND NEW.estado = 'reemplazada' THEN
            -- v2: solo la vigente hoy se mejora. reemplazada_en lo fija fn_mejorar_membresia
            -- (la app no tiene permiso sobre esa columna, así que no puede hacerlo a mano).
            IF NOT (starfit.fn_hoy() BETWEEN OLD.fecha_inicio AND OLD.fecha_fin) THEN
                RAISE EXCEPTION 'Solo se puede mejorar una membresía vigente hoy (membresía %).', OLD.id
                    USING ERRCODE = 'SF004';
            END IF;
        ELSE
            RAISE EXCEPTION 'Transición de estado no permitida: % → % (membresía %).',
                            OLD.estado, NEW.estado, OLD.id
                USING ERRCODE = 'SF004';
        END IF;
    ELSIF (NEW.cancelada_en, NEW.cancelada_por, NEW.motivo_cancelacion, NEW.reemplazada_en)
          IS DISTINCT FROM (OLD.cancelada_en, OLD.cancelada_por, OLD.motivo_cancelacion, OLD.reemplazada_en) THEN
        RAISE EXCEPTION 'Los datos de cancelación o reemplazo no se pueden modificar.' USING ERRCODE = 'SF002';
    END IF;
    RETURN NEW;
END $$;

CREATE TRIGGER trg_membresias_10_update
    BEFORE UPDATE ON starfit.membresias
    FOR EACH ROW EXECUTE FUNCTION starfit.fn_tg_membresias_update();

-- RN-05: no existe membresía sin pago (se verifica al confirmar la transacción).
CREATE FUNCTION starfit.fn_tg_membresia_requiere_pago()
RETURNS trigger
LANGUAGE plpgsql
SET search_path = ''
AS $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM starfit.pagos_membresia WHERE membresia_id = NEW.id) THEN
        RAISE EXCEPTION 'La membresía % no tiene pago registrado (RN-05).', NEW.id
            USING ERRCODE = 'SF004',
                  HINT = 'Inserte membresía y pago en la misma transacción o use fn_asignar_membresia().';
    END IF;
    RETURN NULL;
END $$;

CREATE CONSTRAINT TRIGGER trg_membresias_90_requiere_pago
    AFTER INSERT ON starfit.membresias
    DEFERRABLE INITIALLY DEFERRED
    FOR EACH ROW EXECUTE FUNCTION starfit.fn_tg_membresia_requiere_pago();

-- Pagos de membresía -------------------------------------------------------------------
CREATE FUNCTION starfit.fn_tg_pagos_membresia_insert()
RETURNS trigger
LANGUAGE plpgsql
SET search_path = ''
AS $$
DECLARE
    v_estado text;
BEGIN
    PERFORM starfit.fn__assert_caja(NEW.usuario_id);

    SELECT estado INTO v_estado FROM starfit.membresias WHERE id = NEW.membresia_id;
    IF v_estado IN ('cancelada', 'reemplazada') THEN
        RAISE EXCEPTION 'No se pueden registrar pagos sobre la membresía % (estado %).', NEW.membresia_id, v_estado
            USING ERRCODE = 'SF004';
    END IF;

    NEW.concepto   := btrim(NEW.concepto);
    NEW.referencia := nullif(upper(btrim(NEW.referencia)), '');
    NEW.fecha_pago := coalesce(NEW.fecha_pago, now());
    NEW.turno_id   := starfit.fn__turno_abierto();                     -- v2.3
    IF NEW.fecha_pago > now() + interval '5 minutes' THEN
        RAISE EXCEPTION 'La fecha de pago no puede ser futura.' USING ERRCODE = 'SF004';
    END IF;
    RETURN NEW;
END $$;

CREATE TRIGGER trg_pagos_membresia_10_insert
    BEFORE INSERT ON starfit.pagos_membresia
    FOR EACH ROW EXECUTE FUNCTION starfit.fn_tg_pagos_membresia_insert();

--  Productos y stock --------------------------------------------------------------------
CREATE FUNCTION starfit.fn_tg_productos_stock_protegido()
RETURNS trigger
LANGUAGE plpgsql
SET search_path = ''
AS $$
BEGIN
    IF NEW.stock IS DISTINCT FROM OLD.stock
       AND coalesce(current_setting('starfit.mov_inventario', true), 'off') <> 'on' THEN
        RAISE EXCEPTION 'El stock no se modifica directamente (producto %).', OLD.id
            USING ERRCODE = 'SF002',
                  HINT = 'Use fn_ajustar_stock() para ingresos/ajustes; las ventas lo descuentan solas.';
    END IF;
    NEW.nombre := regexp_replace(btrim(NEW.nombre), '\s+', ' ', 'g');
    RETURN NEW;
END $$;

CREATE TRIGGER trg_productos_10_stock_protegido
    BEFORE UPDATE ON starfit.productos
    FOR EACH ROW EXECUTE FUNCTION starfit.fn_tg_productos_stock_protegido();

CREATE FUNCTION starfit.fn_tg_productos_stock_inicial()
RETURNS trigger
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = ''
AS $$
BEGIN
    IF NEW.stock > 0 THEN
        INSERT INTO starfit.movimientos_inventario
               (producto_id, tipo, cantidad, stock_anterior, stock_resultante, usuario_id, motivo)
        VALUES (NEW.id, 'inicial', NEW.stock, 0, NEW.stock,
                CASE WHEN current_setting('starfit.usuario_id', true) ~ '^[0-9]+$'
                     THEN current_setting('starfit.usuario_id', true)::bigint END,
                'Stock inicial');
    END IF;
    RETURN NULL;
END $$;

CREATE TRIGGER trg_productos_20_stock_inicial
    AFTER INSERT ON starfit.productos
    FOR EACH ROW EXECUTE FUNCTION starfit.fn_tg_productos_stock_inicial();

-- Ventas -------------------------------------------------------------------------------
CREATE FUNCTION starfit.fn_tg_ventas_insert()
RETURNS trigger
LANGUAGE plpgsql
SET search_path = ''
AS $$
BEGIN
    PERFORM starfit.fn__assert_caja(NEW.usuario_id);
    NEW.fecha      := coalesce(NEW.fecha, now());
    NEW.turno_id   := starfit.fn__turno_abierto();                     -- v2.3
    NEW.referencia := nullif(upper(btrim(NEW.referencia)), '');
    IF NEW.fecha > now() + interval '5 minutes' THEN
        RAISE EXCEPTION 'La fecha de la venta no puede ser futura.' USING ERRCODE = 'SF004';
    END IF;
    RETURN NEW;
END $$;

CREATE TRIGGER trg_ventas_10_insert
    BEFORE INSERT ON starfit.ventas
    FOR EACH ROW EXECUTE FUNCTION starfit.fn_tg_ventas_insert();

CREATE FUNCTION starfit.fn_tg_detalle_ventas_insert()
RETURNS trigger
LANGUAGE plpgsql
SET search_path = ''
AS $$
DECLARE
    v_precio  numeric(12,2);
    v_activo  boolean;
    v_nombre  text;
BEGIN
    SELECT precio, activo, nombre INTO v_precio, v_activo, v_nombre
      FROM starfit.productos WHERE id = NEW.producto_id;
    IF NOT FOUND THEN
        RAISE EXCEPTION 'El producto % no existe.', NEW.producto_id USING ERRCODE = 'SF004';
    ELSIF NOT v_activo THEN
        RAISE EXCEPTION 'El producto "%" está desactivado y no se puede vender.', v_nombre USING ERRCODE = 'SF004';
    END IF;

    NEW.precio_unitario := coalesce(NEW.precio_unitario, v_precio);        -- RN-06 precio congelado
    NEW.subtotal        := coalesce(NEW.subtotal, NEW.cantidad * NEW.precio_unitario);  -- RN-10
    RETURN NEW;
END $$;

CREATE TRIGGER trg_detalle_ventas_10_insert
    BEFORE INSERT ON starfit.detalle_ventas
    FOR EACH ROW EXECUTE FUNCTION starfit.fn_tg_detalle_ventas_insert();

-- RF-INV-01.3 / RN-09: descuento automático de existencias.
CREATE FUNCTION starfit.fn_tg_detalle_ventas_descontar_stock()
RETURNS trigger
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = ''
AS $$
BEGIN
    PERFORM starfit.fn__mover_stock(
        NEW.producto_id,
        -NEW.cantidad,
        'venta',
        (SELECT usuario_id FROM starfit.ventas WHERE id = NEW.venta_id),
        NEW.id,
        format('Venta #%s', NEW.venta_id)
    );
    RETURN NULL;
END $$;

CREATE TRIGGER trg_detalle_ventas_20_descontar_stock
    AFTER INSERT ON starfit.detalle_ventas
    FOR EACH ROW EXECUTE FUNCTION starfit.fn_tg_detalle_ventas_descontar_stock();

-- RN-10: total = Σ subtotales y al menos un detalle (se verifica al confirmar).
CREATE FUNCTION starfit.fn_tg_venta_consistente()
RETURNS trigger
LANGUAGE plpgsql
SET search_path = ''
AS $$
DECLARE
    v_venta_id bigint;
    v_total    numeric(12,2);
    v_suma     numeric(12,2);
    v_lineas   int;
BEGIN
    IF TG_TABLE_NAME = 'ventas' THEN
        v_venta_id := (to_jsonb(NEW) ->> 'id')::bigint;
    ELSE
        v_venta_id := (to_jsonb(NEW) ->> 'venta_id')::bigint;
    END IF;

    SELECT v.total, coalesce(sum(d.subtotal), 0), count(d.id)
      INTO v_total, v_suma, v_lineas
      FROM starfit.ventas v
      LEFT JOIN starfit.detalle_ventas d ON d.venta_id = v.id
     WHERE v.id = v_venta_id
     GROUP BY v.total;

    IF v_lineas = 0 THEN
        RAISE EXCEPTION 'La venta % no tiene productos.', v_venta_id USING ERRCODE = 'SF004';
    ELSIF v_total <> v_suma THEN
        RAISE EXCEPTION 'El total de la venta % (%) no coincide con la suma de subtotales (%) (RN-10).',
                        v_venta_id, v_total, v_suma
            USING ERRCODE = 'SF004';
    END IF;
    RETURN NULL;
END $$;

CREATE CONSTRAINT TRIGGER trg_ventas_90_consistente
    AFTER INSERT ON starfit.ventas
    DEFERRABLE INITIALLY DEFERRED
    FOR EACH ROW EXECUTE FUNCTION starfit.fn_tg_venta_consistente();

CREATE CONSTRAINT TRIGGER trg_detalle_ventas_90_consistente
    AFTER INSERT ON starfit.detalle_ventas
    DEFERRABLE INITIALLY DEFERRED
    FOR EACH ROW EXECUTE FUNCTION starfit.fn_tg_venta_consistente();

-- Rutinas ------------------------------------------------------------------------------
CREATE FUNCTION starfit.fn_tg_rutinas_validar()
RETURNS trigger
LANGUAGE plpgsql
SET search_path = ''
AS $$
BEGIN
    IF TG_OP = 'INSERT' OR NEW.usuario_id IS DISTINCT FROM OLD.usuario_id THEN
        PERFORM starfit.fn__assert_personal(NEW.usuario_id);
    END IF;
    IF TG_OP = 'UPDATE' AND NEW.cliente_id IS DISTINCT FROM OLD.cliente_id THEN
        RAISE EXCEPTION 'Una rutina no puede reasignarse a otro cliente.' USING ERRCODE = 'SF002';
    END IF;
    NEW.nombre := btrim(NEW.nombre);
    RETURN NEW;
END $$;

CREATE TRIGGER trg_rutinas_10_validar
    BEFORE INSERT OR UPDATE ON starfit.rutinas
    FOR EACH ROW EXECUTE FUNCTION starfit.fn_tg_rutinas_validar();

-- Imágenes (v2.5) ----------------------------------------------------------------------
-- Al cambiar o quitar imagen_public_id, la imagen anterior se encola para borrarla en Cloudinary.
CREATE FUNCTION starfit.fn_tg_imagen_encolar_anterior()
RETURNS trigger
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = ''
AS $$
BEGIN
    IF OLD.imagen_public_id IS NOT NULL
       AND (TG_OP = 'DELETE' OR NEW.imagen_public_id IS DISTINCT FROM OLD.imagen_public_id) THEN
        INSERT INTO starfit.imagenes_por_eliminar (public_id, tabla, registro_id)
        VALUES (OLD.imagen_public_id, TG_TABLE_NAME, OLD.id);
    END IF;
    RETURN NULL;
END $$;

DO $$
DECLARE t text;
BEGIN
    FOREACH t IN ARRAY ARRAY['productos','planes','promociones']
    LOOP
        EXECUTE format('CREATE TRIGGER trg_%1$s_50_imagen_anterior
                        AFTER UPDATE OF imagen_public_id OR DELETE ON starfit.%1$I
                        FOR EACH ROW EXECUTE FUNCTION starfit.fn_tg_imagen_encolar_anterior()', t);
    END LOOP;
END $$;

-- Auditoría ---------------------------------------------------------------------------
CREATE FUNCTION starfit.fn_tg_auditoria()
RETURNS trigger
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = ''
AS $$
DECLARE
    v_antes    jsonb;
    v_despues  jsonb;
    v_ref      jsonb;
    v_setting  text := current_setting('starfit.usuario_id', true);
BEGIN
    IF TG_OP IN ('UPDATE', 'DELETE') THEN
        v_antes := to_jsonb(OLD) - 'password' - 'remember_token';
    END IF;
    IF TG_OP IN ('INSERT', 'UPDATE') THEN
        v_despues := to_jsonb(NEW) - 'password' - 'remember_token';
    END IF;

    IF TG_OP = 'UPDATE' AND (v_antes - 'updated_at') = (v_despues - 'updated_at') THEN
        IF TG_TABLE_NAME = 'usuarios'
           AND (to_jsonb(OLD) ->> 'password') IS DISTINCT FROM (to_jsonb(NEW) ->> 'password') THEN
            v_despues := v_despues || '{"password": "(modificada)"}'::jsonb;
        ELSE
            RETURN NULL;   -- sin cambios relevantes (p. ej. remember_token)
        END IF;
    END IF;

    v_ref := coalesce(v_despues, v_antes);

    INSERT INTO starfit.auditoria (tabla, operacion, registro_id, usuario_app_id, usuario_bd,
                                   datos_antes, datos_despues)
    VALUES (TG_TABLE_NAME,
            TG_OP,
            coalesce(v_ref ->> 'id', v_ref ->> 'clave', (v_ref ->> 'plan_id') || '-' || (v_ref ->> 'beneficio_id')),
            CASE WHEN v_setting ~ '^[0-9]+$' THEN v_setting::bigint
                 WHEN (v_ref ->> 'usuario_id') ~ '^[0-9]+$' AND TG_TABLE_NAME <> 'clientes'
                      THEN (v_ref ->> 'usuario_id')::bigint END,
            session_user,
            v_antes,
            v_despues);
    RETURN NULL;
END $$;

DO $$
DECLARE t text;
BEGIN
    FOREACH t IN ARRAY ARRAY['roles','usuarios','clientes','planes','beneficios','plan_beneficio',
                             'membresias','pagos_membresia','productos','ventas','promociones',
                             'solicitudes_fecha_nacimiento','parametros','turnos_caja']
    LOOP
        EXECUTE format('CREATE TRIGGER trg_%1$s_99_auditoria
                        AFTER INSERT OR UPDATE OR DELETE ON starfit.%1$I
                        FOR EACH ROW EXECUTE FUNCTION starfit.fn_tg_auditoria()', t);
    END LOOP;
END $$;

-- =====================================================================================
-- 9 FUNCIONES DE NEGOCIO (API transaccional para los Services de Laravel)
-- =====================================================================================

-- CU-MEM-02 + CU-PAG-01: asignar o renovar membresía con su pago (RN-01..RN-07).
CREATE FUNCTION starfit.fn_asignar_membresia(
    p_cliente_id   bigint,
    p_plan_id      bigint,
    p_usuario_id   bigint,
    p_metodo_pago  text,
    p_monto        numeric DEFAULT NULL,
    p_referencia   text    DEFAULT NULL,
    p_concepto     text    DEFAULT NULL
)
RETURNS bigint
LANGUAGE plpgsql
SET search_path = ''
AS $$
DECLARE
    v_plan     starfit.planes%ROWTYPE;
    v_ultima   starfit.membresias%ROWTYPE;
    v_hoy      date := starfit.fn_hoy();
    v_inicio   date;
    v_concepto text;
    v_id       bigint;
BEGIN
    PERFORM starfit.fn__assert_caja(p_usuario_id);

    -- Serializa operaciones concurrentes sobre el mismo cliente (DA-06).
    PERFORM 1 FROM starfit.clientes WHERE id = p_cliente_id FOR UPDATE;
    IF NOT FOUND THEN
        RAISE EXCEPTION 'El cliente % no existe.', p_cliente_id USING ERRCODE = 'SF004';
    END IF;

    SELECT * INTO v_plan FROM starfit.planes WHERE id = p_plan_id;
    IF NOT FOUND OR NOT v_plan.activo THEN
        RAISE EXCEPTION 'Solo se pueden asignar planes activos (plan %).', p_plan_id USING ERRCODE = 'SF004';
    END IF;

    SELECT * INTO v_ultima
      FROM starfit.membresias
     WHERE cliente_id = p_cliente_id AND estado IN ('activa', 'vencida')
     ORDER BY fecha_fin DESC
     LIMIT 1;

    IF FOUND AND v_ultima.fecha_fin >= v_hoy THEN
        v_inicio   := v_ultima.fecha_fin + 1;     -- RN-02 renovación anticipada
        v_concepto := 'Renovación';
    ELSE
        v_inicio   := v_hoy;                      -- RN-01 nueva o vencida
        v_concepto := CASE WHEN FOUND THEN 'Renovación' ELSE 'Nueva membresía' END;
    END IF;

    INSERT INTO starfit.membresias (cliente_id, plan_id, usuario_id, fecha_inicio, fecha_fin, precio)
    VALUES (p_cliente_id, p_plan_id, p_usuario_id,
            v_inicio, v_inicio + v_plan.duracion_dias - 1,              -- RN-03
            v_plan.precio)                                              -- RN-06
    RETURNING id INTO v_id;

    INSERT INTO starfit.pagos_membresia (membresia_id, usuario_id, concepto, monto, metodo_pago, referencia)
    VALUES (v_id, p_usuario_id,
            coalesce(nullif(btrim(p_concepto), ''), v_concepto),
            coalesce(p_monto, v_plan.precio),
            p_metodo_pago,
            p_referencia);

    RETURN v_id;
END $$;
COMMENT ON FUNCTION starfit.fn_asignar_membresia(bigint, bigint, bigint, text, numeric, text, text) IS
    'Crea membresía + pago en una sola transacción. Calcula fechas según RN-01..RN-03. Devuelve el id de la membresía.';

-- Pago adicional (abono) sobre una membresía existente.
CREATE FUNCTION starfit.fn_registrar_pago(
    p_membresia_id bigint,
    p_usuario_id   bigint,
    p_monto        numeric,
    p_metodo_pago  text,
    p_referencia   text DEFAULT NULL,
    p_concepto     text DEFAULT 'Abono'
)
RETURNS bigint
LANGUAGE sql
SET search_path = ''
AS $$
    INSERT INTO starfit.pagos_membresia (membresia_id, usuario_id, concepto, monto, metodo_pago, referencia)
    VALUES (p_membresia_id, p_usuario_id, p_concepto, p_monto, p_metodo_pago, p_referencia)
    RETURNING id
$$;

-- RF-MEM-02.7: cancelación por el administrador.
CREATE FUNCTION starfit.fn_cancelar_membresia(
    p_membresia_id bigint,
    p_admin_id     bigint,
    p_motivo       text
)
RETURNS void
LANGUAGE plpgsql
SET search_path = ''
AS $$
BEGIN
    UPDATE starfit.membresias
       SET estado = 'cancelada',
           cancelada_por = p_admin_id,
           cancelada_en = now(),
           motivo_cancelacion = btrim(p_motivo)
     WHERE id = p_membresia_id;
    IF NOT FOUND THEN
        RAISE EXCEPTION 'La membresía % no existe.', p_membresia_id USING ERRCODE = 'SF004';
    END IF;
END $$;

-- v2 · Mejora de plan (upgrade) ----------------------------------------------------------
-- Regla: solo se mejora la membresía ACTIVA y VIGENTE HOY, a un plan ACTIVO de MAYOR precio,
-- y si el cliente no tiene ya una renovación futura en cola.
--   días_no_usados = fecha_fin − hoy + 1          (hoy ya cuenta para el plan nuevo)
--   base           = menor(precio congelado, total realmente pagado)
--   crédito        = redondeo(base × días_no_usados / días_totales, 2)
--   a pagar        = precio del plan nuevo − crédito          (siempre > 0)
-- La membresía nueva empieza hoy y dura lo que dura el plan nuevo; la anterior pasa a 'reemplazada'.
-- Bajar de plan (downgrade) NO se permite: implicaría devolver dinero y el sistema no maneja egresos.
CREATE FUNCTION starfit.fn_cotizar_mejora(p_membresia_id bigint, p_plan_nuevo_id bigint)
RETURNS TABLE (
    membresia_id        bigint,
    cliente_id          bigint,
    plan_actual         varchar,
    plan_nuevo          varchar,
    dias_totales        integer,
    dias_no_usados      integer,
    total_pagado        numeric(12,2),
    credito             numeric(12,2),
    precio_plan_nuevo   numeric(12,2),
    monto_a_pagar       numeric(12,2),
    nueva_fecha_inicio  date,
    nueva_fecha_fin     date
)
LANGUAGE plpgsql STABLE
SET search_path = ''
AS $$
DECLARE
    v_m      starfit.membresias%ROWTYPE;
    v_actual starfit.planes%ROWTYPE;
    v_nuevo  starfit.planes%ROWTYPE;
    v_hoy    date := starfit.fn_hoy();
    v_pagado numeric(12,2);
    v_tot    integer;
    v_rest   integer;
    v_cred   numeric(12,2);
    v_fut    bigint;
BEGIN
    SELECT * INTO v_m FROM starfit.membresias WHERE id = p_membresia_id;
    IF NOT FOUND THEN
        RAISE EXCEPTION 'La membresía % no existe.', p_membresia_id USING ERRCODE = 'SF004';
    END IF;
    IF v_m.estado <> 'activa' OR NOT (v_hoy BETWEEN v_m.fecha_inicio AND v_m.fecha_fin) THEN
        RAISE EXCEPTION 'Solo se puede mejorar una membresía activa y vigente hoy (membresía %, estado %, % a %).',
                        v_m.id, v_m.estado, v_m.fecha_inicio, v_m.fecha_fin
            USING ERRCODE = 'SF004';
    END IF;

    SELECT id INTO v_fut
      FROM starfit.membresias
     WHERE membresias.cliente_id = v_m.cliente_id
       AND estado IN ('activa', 'vencida')
       AND fecha_inicio > v_m.fecha_fin
     ORDER BY fecha_inicio
     LIMIT 1;
    IF v_fut IS NOT NULL THEN
        RAISE EXCEPTION 'El cliente ya tiene una renovación futura (membresía %); no se puede mejorar la actual.', v_fut
            USING ERRCODE = 'SF004',
                  HINT = 'Un administrador debe cancelar primero la renovación futura, o mejorar cuando ésta empiece.';
    END IF;

    SELECT * INTO v_actual FROM starfit.planes WHERE id = v_m.plan_id;
    SELECT * INTO v_nuevo  FROM starfit.planes WHERE id = p_plan_nuevo_id;
    IF NOT FOUND OR NOT v_nuevo.activo THEN
        RAISE EXCEPTION 'Solo se puede cambiar a un plan activo (plan %).', p_plan_nuevo_id USING ERRCODE = 'SF004';
    END IF;
    IF v_nuevo.id = v_m.plan_id OR v_nuevo.precio <= v_m.precio THEN
        RAISE EXCEPTION 'El plan "%" (%) no es una mejora del plan actual "%" (%).',
                        v_nuevo.nombre, v_nuevo.precio, v_actual.nombre, v_m.precio
            USING ERRCODE = 'SF004',
                  HINT = 'Solo se permite subir a un plan de mayor precio. Para bajar de plan, espere al vencimiento.';
    END IF;

    SELECT coalesce(sum(p.monto), 0) INTO v_pagado
      FROM starfit.pagos_membresia p WHERE p.membresia_id = v_m.id;

    v_tot  := v_m.fecha_fin - v_m.fecha_inicio + 1;
    v_rest := v_m.fecha_fin - v_hoy + 1;
    v_cred := round(least(v_m.precio, v_pagado) * v_rest / v_tot, 2);

    RETURN QUERY SELECT v_m.id, v_m.cliente_id, v_actual.nombre, v_nuevo.nombre,
                        v_tot, v_rest, v_pagado, v_cred,
                        v_nuevo.precio::numeric(12,2), (v_nuevo.precio - v_cred)::numeric(12,2),
                        v_hoy, v_hoy + v_nuevo.duracion_dias - 1;
END $$;
COMMENT ON FUNCTION starfit.fn_cotizar_mejora(bigint, bigint) IS
    'v2: calcula (sin guardar nada) el crédito y el monto a pagar para mejorar una membresía. Úsela para mostrar la cotización.';

CREATE FUNCTION starfit.fn_mejorar_membresia(
    p_membresia_id   bigint,
    p_plan_nuevo_id  bigint,
    p_usuario_id     bigint,
    p_metodo_pago    text,
    p_referencia     text DEFAULT NULL
)
RETURNS bigint
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = ''
AS $$
DECLARE
    v_cliente bigint;
    c         record;
    v_id      bigint;
BEGIN
    PERFORM starfit.fn__assert_caja(p_usuario_id);

    SELECT m.cliente_id INTO v_cliente FROM starfit.membresias m WHERE m.id = p_membresia_id;
    IF NOT FOUND THEN
        RAISE EXCEPTION 'La membresía % no existe.', p_membresia_id USING ERRCODE = 'SF004';
    END IF;

    -- Mismo orden de bloqueo que fn_asignar_membresia: primero el cliente (DA-06).
    PERFORM 1 FROM starfit.clientes WHERE id = v_cliente FOR UPDATE;
    PERFORM 1 FROM starfit.membresias WHERE id = p_membresia_id FOR UPDATE;

    SELECT * INTO c FROM starfit.fn_cotizar_mejora(p_membresia_id, p_plan_nuevo_id);

    UPDATE starfit.membresias
       SET estado = 'reemplazada', reemplazada_en = now()
     WHERE id = p_membresia_id;

    INSERT INTO starfit.membresias (cliente_id, plan_id, usuario_id, fecha_inicio, fecha_fin, precio,
                                    membresia_origen_id, credito_aplicado)
    VALUES (v_cliente, p_plan_nuevo_id, p_usuario_id, c.nueva_fecha_inicio, c.nueva_fecha_fin,
            c.precio_plan_nuevo, p_membresia_id, c.credito)
    RETURNING id INTO v_id;

    INSERT INTO starfit.pagos_membresia (membresia_id, usuario_id, concepto, monto, metodo_pago, referencia)
    VALUES (v_id, p_usuario_id,
            left(format('Mejora %s → %s (crédito %s)', c.plan_actual, c.plan_nuevo, c.credito), 100),
            c.monto_a_pagar, p_metodo_pago, p_referencia);

    RETURN v_id;
END $$;
COMMENT ON FUNCTION starfit.fn_mejorar_membresia(bigint, bigint, bigint, text, text) IS
    'v2: mejora de plan en una sola transacción: la membresía actual pasa a reemplazada, se crea la nueva desde hoy '
    'con el crédito descontado y se registra el pago de la diferencia. Devuelve el id de la membresía nueva.';

-- v2.1 · Trámite de cambio de fecha de nacimiento ------------------------------------------
-- El cliente nunca la cambia. El flujo es:
--   1) fn_solicitar_cambio_fecha_nacimiento  → encargado o admin registra el pedido y el motivo;
--                                             la tarifa vigente (parametros) queda congelada.
--   2) fn_revisar_cambio_fecha_nacimiento    → un ADMINISTRADOR distinto de quien solicitó aprueba o rechaza.
--   3) fn_aplicar_cambio_fecha_nacimiento    → personal cobra la tarifa (efectivo / transferencia) y se cambia la fecha.
-- El cobro entra al cierre de caja como origen 'tramite'.
CREATE FUNCTION starfit.fn_solicitar_cambio_fecha_nacimiento(
    p_cliente_id  bigint,
    p_usuario_id  bigint,
    p_fecha_nueva date,
    p_motivo      text
)
RETURNS bigint
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = ''
AS $$
DECLARE
    v_anterior date;
    v_tarifa   numeric(12,2);
    v_id       bigint;
BEGIN
    PERFORM starfit.fn__assert_caja(p_usuario_id);

    IF length(btrim(coalesce(p_motivo, ''))) < 10 THEN
        RAISE EXCEPTION 'Indique el motivo del cambio (mínimo 10 caracteres).' USING ERRCODE = 'SF004';
    END IF;

    SELECT fecha_nacimiento INTO v_anterior FROM starfit.clientes WHERE id = p_cliente_id FOR UPDATE;
    IF NOT FOUND THEN
        RAISE EXCEPTION 'El cliente % no existe.', p_cliente_id USING ERRCODE = 'SF004';
    END IF;
    IF p_fecha_nueva IS NULL OR p_fecha_nueva = v_anterior THEN
        RAISE EXCEPTION 'La fecha nueva debe ser distinta de la actual (%).', v_anterior USING ERRCODE = 'SF004';
    END IF;
    IF p_fecha_nueva > starfit.fn_hoy() OR p_fecha_nueva <= DATE '1900-01-01' THEN
        RAISE EXCEPTION 'La fecha de nacimiento % no es válida.', p_fecha_nueva USING ERRCODE = 'SF004';
    END IF;
    IF EXISTS (SELECT 1 FROM starfit.solicitudes_fecha_nacimiento
                WHERE cliente_id = p_cliente_id AND estado IN ('pendiente', 'aprobada')) THEN
        RAISE EXCEPTION 'El cliente % ya tiene un trámite de cambio de fecha abierto.', p_cliente_id
            USING ERRCODE = 'SF004';
    END IF;

    SELECT valor INTO v_tarifa FROM starfit.parametros WHERE clave = 'tarifa_cambio_fecha_nacimiento';

    INSERT INTO starfit.solicitudes_fecha_nacimiento
           (cliente_id, fecha_anterior, fecha_nueva, motivo, tarifa, solicitada_por)
    VALUES (p_cliente_id, v_anterior, p_fecha_nueva, btrim(p_motivo), coalesce(v_tarifa, 0), p_usuario_id)
    RETURNING id INTO v_id;
    RETURN v_id;
END $$;
COMMENT ON FUNCTION starfit.fn_solicitar_cambio_fecha_nacimiento(bigint, bigint, date, text) IS
    'v2.1: paso 1 del trámite. Congela la tarifa vigente. Devuelve el id de la solicitud.';

CREATE FUNCTION starfit.fn_revisar_cambio_fecha_nacimiento(
    p_solicitud_id bigint,
    p_admin_id     bigint,
    p_aprobar      boolean,
    p_observacion  text    DEFAULT NULL,
    p_exonerar     boolean DEFAULT false
)
RETURNS void
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = ''
AS $$
DECLARE
    v_s starfit.solicitudes_fecha_nacimiento%ROWTYPE;
BEGIN
    PERFORM starfit.fn__assert_admin(p_admin_id);

    SELECT * INTO v_s FROM starfit.solicitudes_fecha_nacimiento WHERE id = p_solicitud_id FOR UPDATE;
    IF NOT FOUND THEN
        RAISE EXCEPTION 'La solicitud % no existe.', p_solicitud_id USING ERRCODE = 'SF004';
    END IF;
    IF v_s.estado <> 'pendiente' THEN
        RAISE EXCEPTION 'La solicitud % ya fue revisada (estado %).', p_solicitud_id, v_s.estado USING ERRCODE = 'SF004';
    END IF;
    IF v_s.solicitada_por = p_admin_id THEN
        RAISE EXCEPTION 'Quien registró la solicitud no puede aprobarla ni rechazarla (separación de funciones).'
            USING ERRCODE = 'SF003';
    END IF;
    IF p_aprobar IS NULL THEN
        RAISE EXCEPTION 'Indique si aprueba (true) o rechaza (false).' USING ERRCODE = 'SF004';
    END IF;
    IF NOT p_aprobar AND btrim(coalesce(p_observacion, '')) = '' THEN
        RAISE EXCEPTION 'Indique el motivo del rechazo.' USING ERRCODE = 'SF004';
    END IF;
    IF coalesce(p_exonerar, false) AND (NOT p_aprobar OR btrim(coalesce(p_observacion, '')) = '') THEN
        RAISE EXCEPTION 'Solo se exonera una solicitud aprobada, indicando el motivo en la observación.'
            USING ERRCODE = 'SF004';
    END IF;

    UPDATE starfit.solicitudes_fecha_nacimiento
       SET estado      = CASE WHEN p_aprobar THEN 'aprobada' ELSE 'rechazada' END,
           revisada_por = p_admin_id,
           revisada_en  = now(),
           observacion  = nullif(btrim(p_observacion), ''),
           exonerada    = coalesce(p_exonerar, false)
     WHERE id = p_solicitud_id;
END $$;
COMMENT ON FUNCTION starfit.fn_revisar_cambio_fecha_nacimiento(bigint, bigint, boolean, text, boolean) IS
    'v2.1: paso 2. Solo un administrador distinto de quien solicitó. Rechazar exige observación. '
    'v2.2: p_exonerar = aprobar sin cobro (p. ej. error del gimnasio al registrar o verificar), con observación.';

CREATE FUNCTION starfit.fn_aplicar_cambio_fecha_nacimiento(
    p_solicitud_id bigint,
    p_usuario_id   bigint,
    p_metodo_pago  text DEFAULT NULL,
    p_referencia   text DEFAULT NULL
)
RETURNS date
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = ''
AS $$
DECLARE
    v_s starfit.solicitudes_fecha_nacimiento%ROWTYPE;
BEGIN
    PERFORM starfit.fn__assert_caja(p_usuario_id);

    SELECT * INTO v_s FROM starfit.solicitudes_fecha_nacimiento WHERE id = p_solicitud_id FOR UPDATE;
    IF NOT FOUND THEN
        RAISE EXCEPTION 'La solicitud % no existe.', p_solicitud_id USING ERRCODE = 'SF004';
    END IF;
    IF v_s.estado <> 'aprobada' THEN
        RAISE EXCEPTION 'La solicitud % no está aprobada (estado %).', p_solicitud_id, v_s.estado
            USING ERRCODE = 'SF004', HINT = 'Un administrador debe aprobarla antes de aplicar el cambio.';
    END IF;
    IF v_s.tarifa > 0 AND NOT v_s.exonerada AND p_metodo_pago IS NULL THEN
        RAISE EXCEPTION 'Debe cobrar la tarifa del trámite (%): indique el método de pago.', v_s.tarifa
            USING ERRCODE = 'SF004';
    END IF;

    PERFORM 1 FROM starfit.clientes WHERE id = v_s.cliente_id FOR UPDATE;
    PERFORM set_config('starfit.cambio_fecha_nac', 'on', true);
    UPDATE starfit.clientes
       SET fecha_nacimiento         = v_s.fecha_nueva,
           fecha_nac_verificada_por = v_s.revisada_por,      -- v2.2: la fecha nueva la validó el administrador
           fecha_nac_verificada_en  = now()
     WHERE id = v_s.cliente_id;
    PERFORM set_config('starfit.cambio_fecha_nac', 'off', true);

    UPDATE starfit.solicitudes_fecha_nacimiento
       SET estado       = 'aplicada',
           aplicada_por = p_usuario_id,
           aplicada_en  = now(),
           metodo_pago  = CASE WHEN v_s.tarifa > 0 AND NOT v_s.exonerada THEN p_metodo_pago END,
           referencia   = CASE WHEN v_s.tarifa > 0 AND NOT v_s.exonerada THEN nullif(upper(btrim(p_referencia)), '') END,
           turno_id     = CASE WHEN v_s.tarifa > 0 AND NOT v_s.exonerada THEN starfit.fn__turno_abierto() END
     WHERE id = p_solicitud_id;
    RETURN v_s.fecha_nueva;
END $$;
COMMENT ON FUNCTION starfit.fn_aplicar_cambio_fecha_nacimiento(bigint, bigint, text, text) IS
    'v2.1: paso 3. Cobra la tarifa congelada (transferencia exige referencia) y cambia la fecha. Devuelve la fecha nueva.';

-- v2.2 · Autorregistro de clientes ------------------------------------------------------------
-- Solo para CLIENTES: crea la cuenta (rol cliente) y su ficha en una transacción. El personal
-- (encargado, entrenador, admin) nunca se autorregistra: esas cuentas las crea un administrador.
-- Laravel envía la contraseña YA hasheada (Hash::make) y debe exigir verificar el correo
-- (MustVerifyEmail → usuarios.email_verified_at) y limitar intentos (throttle) en la ruta pública.
-- Si el correo ya pertenece a un cliente registrado en recepción, NO se vincula automáticamente
-- (cualquiera podría reclamar una ficha ajena conociendo el correo): la cuenta la crea el admin.
CREATE FUNCTION starfit.fn_autorregistro_cliente(
    p_nombres          text,
    p_apellidos        text,
    p_fecha_nacimiento date,
    p_telefono         text,
    p_correo           text,
    p_password_hash    text
)
RETURNS bigint
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = ''
AS $$
DECLARE
    v_correo  text := lower(btrim(coalesce(p_correo, '')));
    v_usuario bigint;
    v_cliente bigint;
BEGIN
    IF v_correo = '' THEN
        RAISE EXCEPTION 'El correo es obligatorio.' USING ERRCODE = 'SF004';
    END IF;
    IF EXISTS (SELECT 1 FROM starfit.usuarios WHERE email = v_correo) THEN
        RAISE EXCEPTION 'Ya existe una cuenta con el correo %.', v_correo
            USING ERRCODE = 'SF004', HINT = 'Inicie sesión o recupere su contraseña.';
    END IF;
    IF EXISTS (SELECT 1 FROM starfit.clientes WHERE correo = v_correo) THEN
        RAISE EXCEPTION 'El correo % ya está registrado en el gimnasio.', v_correo
            USING ERRCODE = 'SF004', HINT = 'Solicite en recepción que le creen el acceso al portal.';
    END IF;

    PERFORM set_config('starfit.autorregistro', 'on', true);

    INSERT INTO starfit.usuarios (rol_id, nombre, email, password)
    VALUES ((SELECT id FROM starfit.roles WHERE nombre = 'cliente'),
            btrim(coalesce(p_nombres, '')) || ' ' || btrim(coalesce(p_apellidos, '')),
            v_correo, p_password_hash)
    RETURNING id INTO v_usuario;

    INSERT INTO starfit.clientes (usuario_id, nombres, apellidos, fecha_nacimiento, telefono, correo)
    VALUES (v_usuario, p_nombres, p_apellidos, p_fecha_nacimiento, p_telefono, v_correo)
    RETURNING id INTO v_cliente;

    PERFORM set_config('starfit.autorregistro', 'off', true);
    RETURN v_cliente;
END $$;
COMMENT ON FUNCTION starfit.fn_autorregistro_cliente(text, text, date, text, text, text) IS
    'v2.2: registro público de un cliente (cuenta rol cliente + ficha). Fecha de nacimiento sin verificar. Devuelve clientes.id.';

-- v2.2 · Verificación de la fecha en recepción -----------------------------------------------
-- El personal coteja la fecha con el documento (normalmente al primer pago). Si NO coincide,
-- no se verifica: se registra un trámite de cambio (fn_solicitar_cambio_fecha_nacimiento).
CREATE FUNCTION starfit.fn_verificar_fecha_nacimiento(p_cliente_id bigint, p_usuario_id bigint)
RETURNS void
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = ''
AS $$
DECLARE
    v_ver timestamptz;
BEGIN
    PERFORM starfit.fn__assert_caja(p_usuario_id);
    SELECT fecha_nac_verificada_en INTO v_ver FROM starfit.clientes WHERE id = p_cliente_id FOR UPDATE;
    IF NOT FOUND THEN
        RAISE EXCEPTION 'El cliente % no existe.', p_cliente_id USING ERRCODE = 'SF004';
    END IF;
    IF v_ver IS NOT NULL THEN
        RAISE EXCEPTION 'La fecha de nacimiento del cliente % ya fue verificada.', p_cliente_id USING ERRCODE = 'SF004';
    END IF;
    UPDATE starfit.clientes
       SET fecha_nac_verificada_por = p_usuario_id,
           fecha_nac_verificada_en  = now()
     WHERE id = p_cliente_id;
END $$;
COMMENT ON FUNCTION starfit.fn_verificar_fecha_nacimiento(bigint, bigint) IS
    'v2.2: el personal confirma que la fecha registrada coincide con el documento. Solo una vez.';

-- CU-VEN-01: venta completa con bloqueo pesimista de productos ordenado por id (DA-06).
--   p_items: [{"producto_id": 1, "cantidad": 2}, ...]
CREATE FUNCTION starfit.fn_registrar_venta(
    p_usuario_id  bigint,
    p_metodo_pago text,
    p_items       jsonb,
    p_cliente_id  bigint DEFAULT NULL,
    p_referencia  text   DEFAULT NULL
)
RETURNS bigint
LANGUAGE plpgsql
SET search_path = ''
AS $$
DECLARE
    r         record;
    v_total   numeric(12,2) := 0;
    v_venta   bigint;
BEGIN
    PERFORM starfit.fn__assert_caja(p_usuario_id);

    IF p_items IS NULL OR jsonb_typeof(p_items) <> 'array' OR jsonb_array_length(p_items) = 0 THEN
        RAISE EXCEPTION 'La venta debe tener al menos un producto.' USING ERRCODE = 'SF004';
    END IF;

    CREATE TEMP TABLE IF NOT EXISTS _sf_items (producto_id bigint PRIMARY KEY, cantidad int NOT NULL)
        ON COMMIT DROP;
    TRUNCATE _sf_items;

    INSERT INTO _sf_items (producto_id, cantidad)
    SELECT (e ->> 'producto_id')::bigint, sum((e ->> 'cantidad')::int)
      FROM jsonb_array_elements(p_items) e
     GROUP BY 1;

    -- Bloqueo en orden de id para evitar interbloqueos.
    PERFORM 1 FROM starfit.productos
     WHERE id IN (SELECT producto_id FROM _sf_items)
     ORDER BY id
       FOR UPDATE;

    FOR r IN
        SELECT i.producto_id, i.cantidad, p.id AS existe, p.nombre, p.precio, p.stock, p.activo
          FROM _sf_items i
          LEFT JOIN starfit.productos p ON p.id = i.producto_id
         ORDER BY i.producto_id
    LOOP
        IF r.existe IS NULL THEN
            RAISE EXCEPTION 'El producto % no existe.', r.producto_id USING ERRCODE = 'SF004';
        ELSIF NOT r.activo THEN
            RAISE EXCEPTION 'El producto "%" está desactivado.', r.nombre USING ERRCODE = 'SF004';
        ELSIF r.cantidad IS NULL OR r.cantidad <= 0 THEN
            RAISE EXCEPTION 'Cantidad inválida para "%".', r.nombre USING ERRCODE = 'SF004';
        ELSIF r.stock < r.cantidad THEN
            RAISE EXCEPTION 'Stock insuficiente de "%": disponible %, solicitado %.', r.nombre, r.stock, r.cantidad
                USING ERRCODE = 'SF001', DETAIL = format('producto_id=%s', r.producto_id);
        END IF;
        v_total := v_total + r.cantidad * r.precio;
    END LOOP;

    INSERT INTO starfit.ventas (cliente_id, usuario_id, total, metodo_pago, referencia)
    VALUES (p_cliente_id, p_usuario_id, v_total, p_metodo_pago, p_referencia)
    RETURNING id INTO v_venta;

    INSERT INTO starfit.detalle_ventas (venta_id, producto_id, cantidad, precio_unitario, subtotal)
    SELECT v_venta, i.producto_id, i.cantidad, p.precio, i.cantidad * p.precio
      FROM _sf_items i
      JOIN starfit.productos p ON p.id = i.producto_id
     ORDER BY i.producto_id;          -- el trigger descuenta el stock

    TRUNCATE _sf_items;
    RETURN v_venta;
END $$;
COMMENT ON FUNCTION starfit.fn_registrar_venta(bigint, text, jsonb, bigint, text) IS
    'Registra venta + detalle y descuenta stock atómicamente. Error SF001 si falta stock. Devuelve el id de la venta.';

-- RF-INV-01.2: ingreso de mercadería o ajuste manual (cantidad con signo).
CREATE FUNCTION starfit.fn_ajustar_stock(
    p_producto_id bigint,
    p_cantidad    integer,
    p_usuario_id  bigint,
    p_motivo      text
)
RETURNS integer
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = ''
AS $$
BEGIN
    PERFORM starfit.fn__assert_caja(p_usuario_id);
    IF p_cantidad IS NULL OR p_cantidad = 0 THEN
        RAISE EXCEPTION 'La cantidad del ajuste no puede ser cero.' USING ERRCODE = 'SF004';
    END IF;
    IF btrim(coalesce(p_motivo, '')) = '' THEN
        RAISE EXCEPTION 'Debe indicar el motivo del ajuste.' USING ERRCODE = 'SF004';
    END IF;
    RETURN starfit.fn__mover_stock(p_producto_id, p_cantidad, 'ajuste', p_usuario_id, NULL, p_motivo);
END $$;
COMMENT ON FUNCTION starfit.fn_ajustar_stock(bigint, integer, bigint, text) IS
    'Ajuste de inventario: positivo = ingreso, negativo = baja. Devuelve el nuevo stock.';

-- CU-MEM-05 / RNF-07: idempotente.
CREATE FUNCTION starfit.fn_actualizar_membresias_vencidas()
RETURNS integer
LANGUAGE plpgsql
SET search_path = ''
AS $$
DECLARE
    v_n integer;
BEGIN
    UPDATE starfit.membresias
       SET estado = 'vencida'
     WHERE estado = 'activa'
       AND fecha_fin < starfit.fn_hoy();
    GET DIAGNOSTICS v_n = ROW_COUNT;
    RETURN v_n;
END $$;
COMMENT ON FUNCTION starfit.fn_actualizar_membresias_vencidas() IS
    'Marca como vencidas las membresías activas con fecha_fin < hoy. Devuelve filas afectadas. Idempotente.';

-- CU-CAJ-01 / RN-11: cierre diario (siempre devuelve una fila).
CREATE FUNCTION starfit.fn_cierre_caja(p_fecha date DEFAULT NULL)
RETURNS TABLE (
    fecha                      date,
    membresias_efectivo        numeric(12,2),
    membresias_transferencia   numeric(12,2),
    productos_efectivo         numeric(12,2),
    productos_transferencia    numeric(12,2),
    tramites_efectivo          numeric(12,2),
    tramites_transferencia     numeric(12,2),
    total_efectivo             numeric(12,2),
    total_transferencia        numeric(12,2),
    total_dia                  numeric(12,2),
    num_movimientos            integer
)
LANGUAGE sql STABLE
SET search_path = ''
AS $$
    WITH rango AS (
        SELECT coalesce(p_fecha, starfit.fn_hoy())                                             AS dia,
               (coalesce(p_fecha, starfit.fn_hoy())::timestamp     AT TIME ZONE 'America/Guayaquil') AS desde,
               ((coalesce(p_fecha, starfit.fn_hoy()) + 1)::timestamp AT TIME ZONE 'America/Guayaquil') AS hasta
    ),
    mov AS (
        SELECT 'membresia' AS origen, p.metodo_pago::text AS metodo, p.monto::numeric AS monto
          FROM starfit.pagos_membresia p, rango r
         WHERE p.fecha_pago >= r.desde AND p.fecha_pago < r.hasta
        UNION ALL
        SELECT 'producto', v.metodo_pago::text, v.total::numeric
          FROM starfit.ventas v, rango r
         WHERE v.fecha >= r.desde AND v.fecha < r.hasta
        UNION ALL
        SELECT 'tramite', s.metodo_pago::text, s.tarifa::numeric
          FROM starfit.solicitudes_fecha_nacimiento s, rango r
         WHERE s.estado = 'aplicada' AND s.tarifa > 0 AND NOT s.exonerada
           AND s.aplicada_en >= r.desde AND s.aplicada_en < r.hasta
    )
    SELECT (SELECT dia FROM rango),
           coalesce(sum(monto) FILTER (WHERE origen = 'membresia' AND metodo = 'efectivo'), 0),
           coalesce(sum(monto) FILTER (WHERE origen = 'membresia' AND metodo = 'transferencia'), 0),
           coalesce(sum(monto) FILTER (WHERE origen = 'producto'  AND metodo = 'efectivo'), 0),
           coalesce(sum(monto) FILTER (WHERE origen = 'producto'  AND metodo = 'transferencia'), 0),
           coalesce(sum(monto) FILTER (WHERE origen = 'tramite'   AND metodo = 'efectivo'), 0),
           coalesce(sum(monto) FILTER (WHERE origen = 'tramite'   AND metodo = 'transferencia'), 0),
           coalesce(sum(monto) FILTER (WHERE metodo = 'efectivo'), 0),
           coalesce(sum(monto) FILTER (WHERE metodo = 'transferencia'), 0),
           coalesce(sum(monto), 0),
           count(*)::int
      FROM mov
$$;
COMMENT ON FUNCTION starfit.fn_cierre_caja(date) IS 'Resumen de ingresos de un día local (por defecto hoy), por origen y método de pago.';
-- v2.3 · Turnos de caja ---------------------------------------------------------------------
-- Resumen de un turno (abierto o cerrado): lo cobrado por origen y método y el efectivo esperado.
CREATE FUNCTION starfit.fn_resumen_turno(p_turno_id bigint)
RETURNS TABLE (
    turno_id                   bigint,
    estado                     varchar,
    fondo_inicial              numeric(12,2),
    membresias_efectivo        numeric(12,2),
    membresias_transferencia   numeric(12,2),
    productos_efectivo         numeric(12,2),
    productos_transferencia    numeric(12,2),
    tramites_efectivo          numeric(12,2),
    tramites_transferencia     numeric(12,2),
    efectivo_cobrado           numeric(12,2),
    transferencias             numeric(12,2),
    efectivo_esperado          numeric(12,2),
    num_movimientos            integer
)
LANGUAGE sql STABLE
SET search_path = ''
AS $$
    WITH mov AS (
        SELECT 'membresia' AS origen, p.metodo_pago::text AS metodo, p.monto::numeric AS monto
          FROM starfit.pagos_membresia p WHERE p.turno_id = p_turno_id
        UNION ALL
        SELECT 'producto', v.metodo_pago::text, v.total::numeric
          FROM starfit.ventas v WHERE v.turno_id = p_turno_id
        UNION ALL
        SELECT 'tramite', s.metodo_pago::text, s.tarifa::numeric
          FROM starfit.solicitudes_fecha_nacimiento s
         WHERE s.turno_id = p_turno_id AND s.estado = 'aplicada' AND NOT s.exonerada
    )
    SELECT t.id, t.estado, t.fondo_inicial,
           coalesce(sum(m.monto) FILTER (WHERE m.origen = 'membresia' AND m.metodo = 'efectivo'), 0),
           coalesce(sum(m.monto) FILTER (WHERE m.origen = 'membresia' AND m.metodo = 'transferencia'), 0),
           coalesce(sum(m.monto) FILTER (WHERE m.origen = 'producto'  AND m.metodo = 'efectivo'), 0),
           coalesce(sum(m.monto) FILTER (WHERE m.origen = 'producto'  AND m.metodo = 'transferencia'), 0),
           coalesce(sum(m.monto) FILTER (WHERE m.origen = 'tramite'   AND m.metodo = 'efectivo'), 0),
           coalesce(sum(m.monto) FILTER (WHERE m.origen = 'tramite'   AND m.metodo = 'transferencia'), 0),
           coalesce(sum(m.monto) FILTER (WHERE m.metodo = 'efectivo'), 0),
           coalesce(sum(m.monto) FILTER (WHERE m.metodo = 'transferencia'), 0),
           t.fondo_inicial + coalesce(sum(m.monto) FILTER (WHERE m.metodo = 'efectivo'), 0),
           count(m.monto)::int
      FROM starfit.turnos_caja t
      LEFT JOIN mov m ON true
     WHERE t.id = p_turno_id
     GROUP BY t.id, t.estado, t.fondo_inicial
$$;
COMMENT ON FUNCTION starfit.fn_resumen_turno(bigint) IS
    'v2.3: cobrado en el turno por origen y método; efectivo_esperado = fondo_inicial + efectivo cobrado.';

CREATE FUNCTION starfit.fn_abrir_turno(p_usuario_id bigint, p_fondo_inicial numeric DEFAULT 0)
RETURNS bigint
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = ''
AS $$
DECLARE
    v_id bigint;
BEGIN
    PERFORM starfit.fn__assert_caja(p_usuario_id);
    SELECT id INTO v_id FROM starfit.turnos_caja WHERE estado = 'abierto';
    IF v_id IS NOT NULL THEN
        RAISE EXCEPTION 'Ya hay un turno de caja abierto (turno %). Ciérrelo antes de abrir otro.', v_id
            USING ERRCODE = 'SF004';
    END IF;
    INSERT INTO starfit.turnos_caja (abierto_por, fondo_inicial)
    VALUES (p_usuario_id, coalesce(p_fondo_inicial, 0))
    RETURNING id INTO v_id;
    RETURN v_id;
END $$;
COMMENT ON FUNCTION starfit.fn_abrir_turno(bigint, numeric) IS
    'v2.3: abre el turno de caja con el fondo inicial (sencillo). Solo encargado o admin; un turno abierto a la vez.';

CREATE FUNCTION starfit.fn_cerrar_turno(
    p_turno_id          bigint,
    p_usuario_id        bigint,
    p_efectivo_contado  numeric,
    p_observacion       text DEFAULT NULL
)
RETURNS numeric
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = ''
AS $$
DECLARE
    v_t starfit.turnos_caja%ROWTYPE;
    r   record;
BEGIN
    PERFORM starfit.fn__assert_caja(p_usuario_id);
    SELECT * INTO v_t FROM starfit.turnos_caja WHERE id = p_turno_id FOR UPDATE;   -- espera cobros en curso
    IF NOT FOUND THEN
        RAISE EXCEPTION 'El turno % no existe.', p_turno_id USING ERRCODE = 'SF004';
    END IF;
    IF v_t.estado <> 'abierto' THEN
        RAISE EXCEPTION 'El turno % ya está cerrado.', p_turno_id USING ERRCODE = 'SF004';
    END IF;
    IF v_t.abierto_por <> p_usuario_id AND starfit.fn__rol_de(p_usuario_id) <> 'admin' THEN
        RAISE EXCEPTION 'Solo quien abrió el turno (o un administrador) puede cerrarlo.' USING ERRCODE = 'SF003';
    END IF;
    IF p_efectivo_contado IS NULL OR p_efectivo_contado < 0 THEN
        RAISE EXCEPTION 'Indique el efectivo contado en el cajón.' USING ERRCODE = 'SF004';
    END IF;

    SELECT * INTO r FROM starfit.fn_resumen_turno(p_turno_id);
    IF round(p_efectivo_contado, 2) <> r.efectivo_esperado AND btrim(coalesce(p_observacion, '')) = '' THEN
        RAISE EXCEPTION 'El efectivo contado (%) no cuadra con el esperado (%): explique la diferencia.',
                        round(p_efectivo_contado, 2), r.efectivo_esperado
            USING ERRCODE = 'SF004';
    END IF;

    UPDATE starfit.turnos_caja
       SET estado             = 'cerrado',
           cerrado_por        = p_usuario_id,
           cerrado_en         = now(),
           efectivo_esperado  = r.efectivo_esperado,
           transferencias     = r.transferencias,
           efectivo_contado   = round(p_efectivo_contado, 2),
           diferencia         = round(p_efectivo_contado, 2) - r.efectivo_esperado,
           observacion_cierre = nullif(btrim(p_observacion), '')
     WHERE id = p_turno_id;
    RETURN round(p_efectivo_contado, 2) - r.efectivo_esperado;
END $$;
COMMENT ON FUNCTION starfit.fn_cerrar_turno(bigint, bigint, numeric, text) IS
    'v2.3: cierra el turno con el efectivo contado; congela esperado y diferencia (negativa = faltante). '
    'Si no cuadra exige observación. Devuelve la diferencia.';

CREATE FUNCTION starfit.fn_revisar_turno(p_turno_id bigint, p_admin_id bigint, p_observacion text DEFAULT NULL)
RETURNS void
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = ''
AS $$
DECLARE
    v_t starfit.turnos_caja%ROWTYPE;
BEGIN
    PERFORM starfit.fn__assert_admin(p_admin_id);
    SELECT * INTO v_t FROM starfit.turnos_caja WHERE id = p_turno_id FOR UPDATE;
    IF NOT FOUND THEN
        RAISE EXCEPTION 'El turno % no existe.', p_turno_id USING ERRCODE = 'SF004';
    END IF;
    IF v_t.estado <> 'cerrado' THEN
        RAISE EXCEPTION 'Solo se revisa un turno cerrado (turno %, estado %).', p_turno_id, v_t.estado USING ERRCODE = 'SF004';
    END IF;
    IF v_t.cerrado_por = p_admin_id THEN
        RAISE EXCEPTION 'Quien cerró el turno no puede revisarlo (separación de funciones).' USING ERRCODE = 'SF003';
    END IF;
    IF v_t.diferencia <> 0 AND btrim(coalesce(p_observacion, '')) = '' THEN
        RAISE EXCEPTION 'El turno tiene diferencia de %: registre la observación de la revisión.', v_t.diferencia
            USING ERRCODE = 'SF004';
    END IF;
    UPDATE starfit.turnos_caja
       SET estado = 'revisado', revisado_por = p_admin_id, revisado_en = now(),
           observacion_revision = nullif(btrim(p_observacion), '')
     WHERE id = p_turno_id;
END $$;
COMMENT ON FUNCTION starfit.fn_revisar_turno(bigint, bigint, text) IS
    'v2.3: el administrador (distinto de quien cerró) da por revisado el turno; con diferencia exige observación.';

-- v2.4 · Asistencia y aforo -----------------------------------------------------------------
-- Personas dentro de cada área (ingresos sin salida) frente al aforo configurado (0 = sin límite).
CREATE FUNCTION starfit.fn_aforo_actual()
RETURNS TABLE (area varchar, personas_dentro integer, aforo_maximo integer, disponible integer)
LANGUAGE sql STABLE
SET search_path = ''
AS $$
    SELECT a.area::varchar,
           (SELECT count(*)::int FROM starfit.asistencias s WHERE s.area = a.area AND s.salida_en IS NULL),
           a.aforo,
           CASE WHEN a.aforo = 0 THEN NULL
                ELSE greatest(a.aforo - (SELECT count(*)::int FROM starfit.asistencias s
                                          WHERE s.area = a.area AND s.salida_en IS NULL), 0) END
      FROM (VALUES ('general',       coalesce((SELECT valor::int FROM starfit.parametros WHERE clave = 'aforo_general'), 0)),
                   ('zonas_humedas', coalesce((SELECT valor::int FROM starfit.parametros WHERE clave = 'aforo_zonas_humedas'), 0))
           ) a(area, aforo)
$$;
COMMENT ON FUNCTION starfit.fn_aforo_actual() IS
    'v2.4: ocupación actual por área (general, zonas_humedas) frente al aforo máximo configurado; 0 = sin límite.';

CREATE FUNCTION starfit.fn_registrar_entrada(p_cliente_id bigint, p_usuario_id bigint, p_area text DEFAULT 'general')
RETURNS bigint
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = ''
AS $$
DECLARE
    v_activo    boolean;
    v_membresia bigint;
    v_hoy       date := starfit.fn_hoy();
    v_dia       int;
    v_aforo     int;
    v_dentro    int;
    v_id        bigint;
BEGIN
    PERFORM starfit.fn__assert_caja(p_usuario_id);

    IF p_area IS NULL OR p_area NOT IN ('general', 'zonas_humedas') THEN
        RAISE EXCEPTION 'Área no válida: % (use general o zonas_humedas).', p_area USING ERRCODE = 'SF004';
    END IF;

    SELECT activo INTO v_activo FROM starfit.clientes WHERE id = p_cliente_id;
    IF v_activo IS DISTINCT FROM true THEN
        RAISE EXCEPTION 'El cliente % no existe o está desactivado.', p_cliente_id USING ERRCODE = 'SF004';
    END IF;

    -- Membresía vigente HOY (por fechas, aunque el comando diario no se haya ejecutado).
    SELECT id INTO v_membresia
      FROM starfit.membresias
     WHERE cliente_id = p_cliente_id AND estado = 'activa'
       AND v_hoy BETWEEN fecha_inicio AND fecha_fin
     ORDER BY fecha_fin DESC
     LIMIT 1;
    IF v_membresia IS NULL THEN
        RAISE EXCEPTION 'El cliente % no tiene una membresía vigente hoy: no puede ingresar.', p_cliente_id
            USING ERRCODE = 'SF004', HINT = 'Renueve la membresía antes de registrar el ingreso.';
    END IF;

    IF p_area = 'zonas_humedas' THEN
        v_dia := coalesce((SELECT valor::int FROM starfit.parametros WHERE clave = 'dia_zonas_humedas'), 3);
        IF EXTRACT(ISODOW FROM v_hoy)::int <> v_dia THEN
            RAISE EXCEPTION 'Las zonas húmedas solo abren el día designado (día ISO %, 1 = lunes … 7 = domingo).', v_dia
                USING ERRCODE = 'SF004';
        END IF;
    END IF;

    -- Aforo: se serializan los ingresos de la misma área para no superar el máximo.
    PERFORM pg_advisory_xact_lock(hashtext('starfit.aforo.' || p_area));
    v_aforo := coalesce((SELECT valor::int FROM starfit.parametros
                          WHERE clave = CASE p_area WHEN 'general' THEN 'aforo_general' ELSE 'aforo_zonas_humedas' END), 0);
    IF v_aforo > 0 THEN
        SELECT count(*) INTO v_dentro FROM starfit.asistencias WHERE area = p_area AND salida_en IS NULL;
        IF v_dentro >= v_aforo THEN
            RAISE EXCEPTION 'Aforo completo en % (% de % personas).', p_area, v_dentro, v_aforo
                USING ERRCODE = 'SF004', HINT = 'Espere a que alguien registre su salida.';
        END IF;
    END IF;

    IF EXISTS (SELECT 1 FROM starfit.asistencias WHERE cliente_id = p_cliente_id AND area = p_area AND salida_en IS NULL) THEN
        RAISE EXCEPTION 'El cliente % ya tiene un ingreso abierto en %.', p_cliente_id, p_area USING ERRCODE = 'SF004';
    END IF;

    INSERT INTO starfit.asistencias (cliente_id, membresia_id, area, fecha, registrado_por)
    VALUES (p_cliente_id, v_membresia, p_area, v_hoy, p_usuario_id)
    RETURNING id INTO v_id;
    RETURN v_id;
END $$;
COMMENT ON FUNCTION starfit.fn_registrar_entrada(bigint, bigint, text) IS
    'v2.4: registra el ingreso del cliente (exige membresía vigente hoy; zonas húmedas solo el día designado; respeta el aforo).';

CREATE FUNCTION starfit.fn_registrar_salida(p_asistencia_id bigint, p_usuario_id bigint)
RETURNS void
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = ''
AS $$
DECLARE
    v_salida timestamptz;
BEGIN
    PERFORM starfit.fn__assert_caja(p_usuario_id);
    SELECT salida_en INTO v_salida FROM starfit.asistencias WHERE id = p_asistencia_id FOR UPDATE;
    IF NOT FOUND THEN
        RAISE EXCEPTION 'La asistencia % no existe.', p_asistencia_id USING ERRCODE = 'SF004';
    END IF;
    IF v_salida IS NOT NULL THEN
        RAISE EXCEPTION 'La salida de la asistencia % ya fue registrada.', p_asistencia_id USING ERRCODE = 'SF004';
    END IF;
    PERFORM set_config('starfit.mov_asistencia', 'on', true);
    UPDATE starfit.asistencias
       SET salida_en = now(), salida_registrada_por = p_usuario_id
     WHERE id = p_asistencia_id;
    PERFORM set_config('starfit.mov_asistencia', 'off', true);
END $$;
COMMENT ON FUNCTION starfit.fn_registrar_salida(bigint, bigint) IS 'v2.4: registra la salida de un ingreso abierto.';

-- Cierra los ingresos que quedaron abiertos de días anteriores (lo llama el comando diario).
CREATE FUNCTION starfit.fn_cerrar_asistencias_pendientes()
RETURNS integer
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = ''
AS $$
DECLARE
    v_n integer;
BEGIN
    PERFORM set_config('starfit.mov_asistencia', 'on', true);
    UPDATE starfit.asistencias
       SET salida_en = greatest(entrada_en, ((fecha + 1)::timestamp AT TIME ZONE 'America/Guayaquil') - interval '1 second'),
           salida_automatica = true
     WHERE salida_en IS NULL AND fecha < starfit.fn_hoy();
    GET DIAGNOSTICS v_n = ROW_COUNT;
    PERFORM set_config('starfit.mov_asistencia', 'off', true);
    RETURN v_n;
END $$;
COMMENT ON FUNCTION starfit.fn_cerrar_asistencias_pendientes() IS
    'v2.4: cierra al final de su día los ingresos sin salida de días anteriores (salida_automatica = true). Idempotente.';

-- Protege el historial de asistencia: solo cambian la salida y solo mediante las funciones.
CREATE FUNCTION starfit.fn_tg_asistencias_proteger()
RETURNS trigger
LANGUAGE plpgsql
SET search_path = ''
AS $$
BEGIN
    IF coalesce(current_setting('starfit.mov_asistencia', true), 'off') <> 'on'
       OR (NEW.cliente_id, NEW.membresia_id, NEW.area, NEW.fecha, NEW.entrada_en, NEW.registrado_por)
          IS DISTINCT FROM (OLD.cliente_id, OLD.membresia_id, OLD.area, OLD.fecha, OLD.entrada_en, OLD.registrado_por) THEN
        RAISE EXCEPTION 'La asistencia % no se modifica directamente.', OLD.id
            USING ERRCODE = 'SF002', HINT = 'Use fn_registrar_salida().';
    END IF;
    RETURN NEW;
END $$;

CREATE TRIGGER trg_asistencias_10_proteger
    BEFORE UPDATE ON starfit.asistencias
    FOR EACH ROW EXECUTE FUNCTION starfit.fn_tg_asistencias_proteger();


-- =====================================================================================
-- VISTAS (security_invoker: respetan permisos y RLS de quien consulta)
-- =====================================================================================

CREATE VIEW starfit.vw_membresias WITH (security_invoker = true) AS
SELECT m.id                                   AS membresia_id,
       m.cliente_id,
       c.correo,
       c.nombres || ' ' || c.apellidos        AS cliente,
       m.plan_id,
       p.nombre                               AS plan,
       m.fecha_inicio,
       m.fecha_fin,
       m.precio,
       m.estado,
       (m.fecha_fin - starfit.fn_hoy())       AS dias_restantes,
       starfit.fn_semaforo(m.fecha_fin, m.estado) AS semaforo,
       m.usuario_id                           AS registrada_por,
       m.cancelada_en,
       m.motivo_cancelacion,
       m.reemplazada_en,
       sig.id                                 AS reemplazada_por_id,
       m.membresia_origen_id,
       m.credito_aplicado,
       (m.precio - m.credito_aplicado)        AS monto_esperado,
       coalesce((SELECT sum(pg.monto) FROM starfit.pagos_membresia pg WHERE pg.membresia_id = m.id), 0)
                                              AS monto_pagado,
       m.created_at
  FROM starfit.membresias m
  JOIN starfit.clientes c ON c.id = m.cliente_id
  JOIN starfit.planes   p ON p.id = m.plan_id
  LEFT JOIN starfit.membresias sig ON sig.membresia_origen_id = m.id;
COMMENT ON VIEW starfit.vw_membresias IS
    'Todas las membresías con días restantes, semáforo, datos de mejora de plan y lo pagado frente a lo esperado.';

-- RF-CLI-02: estado de cada cliente según su última membresía no cancelada (sección 9.5).
CREATE VIEW starfit.vw_clientes_estado WITH (security_invoker = true) AS
SELECT c.id                                    AS cliente_id,
       c.usuario_id,
       c.nombres,
       c.apellidos,
       c.nombres || ' ' || c.apellidos         AS nombre_completo,
       c.telefono,
       c.correo,
       c.fecha_nacimiento,
       (c.fecha_nac_verificada_en IS NOT NULL) AS fecha_nac_verificada,   -- v2.2
       c.origen,                                                          -- v2.2
       c.activo,
       m.id                                    AS membresia_id,
       m.plan_id,
       p.nombre                                AS plan,
       m.fecha_inicio,
       m.fecha_fin,
       m.estado                                AS estado_membresia,
       (m.fecha_fin - starfit.fn_hoy())        AS dias_restantes,
       coalesce(starfit.fn_semaforo(m.fecha_fin, m.estado), 'sin_membresia') AS semaforo
  FROM starfit.clientes c
  LEFT JOIN LATERAL (
        SELECT mm.*
          FROM starfit.membresias mm
         WHERE mm.cliente_id = c.id AND mm.estado IN ('activa', 'vencida')
         ORDER BY mm.fecha_fin DESC
         LIMIT 1
       ) m ON true
  LEFT JOIN starfit.planes p ON p.id = m.plan_id;
COMMENT ON VIEW starfit.vw_clientes_estado IS
    'Cliente + última membresía no cancelada + semáforo (verde/amarillo/rojo/sin_membresia). Base de búsqueda y filtros RF-04.';

-- RF-MEM-04 / RF-15: alertas internas de vencimiento.
CREATE VIEW starfit.vw_alertas_vencimiento WITH (security_invoker = true) AS
SELECT cliente_id, nombre_completo, telefono, correo, plan, fecha_fin, dias_restantes, semaforo
  FROM starfit.vw_clientes_estado
 WHERE activo AND semaforo IN ('amarillo', 'rojo');
COMMENT ON VIEW starfit.vw_alertas_vencimiento IS 'Clientes activos con membresía próxima a vencer (amarillo) o vencida (rojo). Ordenar por fecha_fin.';

-- RF-07: movimientos de caja (columnas del diccionario 9.2.15 + datos de apoyo).
CREATE VIEW starfit.vw_movimientos_caja WITH (security_invoker = true) AS
SELECT 'membresia'::varchar(10)                AS origen,
       p.id                                    AS id_origen,
       starfit.fn_fecha_local(p.fecha_pago)    AS fecha,
       p.metodo_pago::varchar(13)              AS metodo_pago,
       p.monto::numeric(12,2)                  AS monto,
       p.usuario_id,
       p.fecha_pago                            AS fecha_hora,
       p.concepto                              AS descripcion,
       p.referencia,
       m.cliente_id,
       u.nombre                                AS registrado_por
  FROM starfit.pagos_membresia p
  JOIN starfit.membresias m ON m.id = p.membresia_id
  JOIN starfit.usuarios   u ON u.id = p.usuario_id
UNION ALL
SELECT 'producto'::varchar(10),
       v.id,
       starfit.fn_fecha_local(v.fecha),
       v.metodo_pago::varchar(13),
       v.total::numeric(12,2),
       v.usuario_id,
       v.fecha,
       'Venta de productos',
       v.referencia,
       v.cliente_id,
       u.nombre
  FROM starfit.ventas v
  JOIN starfit.usuarios u ON u.id = v.usuario_id
UNION ALL
SELECT 'tramite'::varchar(10),
       s.id,
       starfit.fn_fecha_local(s.aplicada_en),
       s.metodo_pago::varchar(13),
       s.tarifa::numeric(12,2),
       s.aplicada_por,
       s.aplicada_en,
       'Cambio de fecha de nacimiento',
       s.referencia,
       s.cliente_id,
       u.nombre
  FROM starfit.solicitudes_fecha_nacimiento s
  JOIN starfit.usuarios u ON u.id = s.aplicada_por
 WHERE s.estado = 'aplicada' AND s.tarifa > 0 AND NOT s.exonerada;
COMMENT ON VIEW starfit.vw_movimientos_caja IS
    'Pagos de membresía + ventas + cobros de trámites (v2.1) para el cierre diario (RF-07). Solo lectura.';

CREATE VIEW starfit.vw_cierre_caja_diario WITH (security_invoker = true) AS
SELECT fecha,
       sum(monto) FILTER (WHERE origen = 'membresia' AND metodo_pago = 'efectivo')      AS membresias_efectivo,
       sum(monto) FILTER (WHERE origen = 'membresia' AND metodo_pago = 'transferencia') AS membresias_transferencia,
       sum(monto) FILTER (WHERE origen = 'producto'  AND metodo_pago = 'efectivo')      AS productos_efectivo,
       sum(monto) FILTER (WHERE origen = 'producto'  AND metodo_pago = 'transferencia') AS productos_transferencia,
       sum(monto) FILTER (WHERE origen = 'tramite'   AND metodo_pago = 'efectivo')      AS tramites_efectivo,
       sum(monto) FILTER (WHERE origen = 'tramite'   AND metodo_pago = 'transferencia') AS tramites_transferencia,
       sum(monto) FILTER (WHERE metodo_pago = 'efectivo')                               AS total_efectivo,
       sum(monto) FILTER (WHERE metodo_pago = 'transferencia')                          AS total_transferencia,
       sum(monto)                                                                       AS total_dia,
       count(*)                                                                         AS num_movimientos
  FROM starfit.vw_movimientos_caja
 GROUP BY fecha;
COMMENT ON VIEW starfit.vw_cierre_caja_diario IS 'Histórico de cierres por día. Para un día concreto use fn_cierre_caja(fecha).';

-- v2.3: turnos de caja con nombres y resumen (pantalla de caja y revisión del admin).
CREATE VIEW starfit.vw_turnos_caja WITH (security_invoker = true) AS
SELECT t.id AS turno_id, t.estado,
       t.abierto_en, ua.nombre AS abierto_por,
       t.fondo_inicial,
       r.efectivo_cobrado, r.transferencias AS transferencias_cobradas, r.num_movimientos,
       coalesce(t.efectivo_esperado, r.efectivo_esperado) AS efectivo_esperado,
       t.efectivo_contado, t.diferencia,
       CASE WHEN t.diferencia < 0 THEN 'faltante' WHEN t.diferencia > 0 THEN 'sobrante'
            WHEN t.diferencia = 0 THEN 'cuadra' END AS resultado,
       t.cerrado_en, uc.nombre AS cerrado_por, t.observacion_cierre,
       t.revisado_en, ur.nombre AS revisado_por, t.observacion_revision
  FROM starfit.turnos_caja t
  JOIN starfit.usuarios ua ON ua.id = t.abierto_por
  LEFT JOIN starfit.usuarios uc ON uc.id = t.cerrado_por
  LEFT JOIN starfit.usuarios ur ON ur.id = t.revisado_por
  CROSS JOIN LATERAL starfit.fn_resumen_turno(t.id) r;
COMMENT ON VIEW starfit.vw_turnos_caja IS
    'v2.3: turnos de caja (abiertos, cerrados y revisados) con lo cobrado, lo esperado, lo contado y la diferencia.';

-- RF-12 / RF-POR-01: historial de pagos.
CREATE VIEW starfit.vw_historial_pagos WITH (security_invoker = true) AS
SELECT p.id                                 AS pago_id,
       p.fecha_pago,
       starfit.fn_fecha_local(p.fecha_pago) AS fecha,
       p.concepto,
       p.monto,
       p.metodo_pago,
       p.referencia,
       m.id                                 AS membresia_id,
       pl.nombre                            AS plan,
       m.fecha_inicio,
       m.fecha_fin,
       m.cliente_id,
       c.usuario_id                         AS cliente_usuario_id,
       c.nombres || ' ' || c.apellidos      AS cliente,
       p.usuario_id                         AS registrado_por_id,
       u.nombre                             AS registrado_por
  FROM starfit.pagos_membresia p
  JOIN starfit.membresias m  ON m.id  = p.membresia_id
  JOIN starfit.planes     pl ON pl.id = m.plan_id
  JOIN starfit.clientes   c  ON c.id  = m.cliente_id
  JOIN starfit.usuarios   u  ON u.id  = p.usuario_id;

-- v2.4: asistencia del día (recepción) y resumen diario de asistencia (informes).
CREATE VIEW starfit.vw_asistencia_hoy WITH (security_invoker = true) AS
SELECT a.id AS asistencia_id, a.cliente_id, c.nombres || ' ' || c.apellidos AS cliente, a.area,
       a.entrada_en, a.salida_en, a.salida_automatica, (a.salida_en IS NULL) AS dentro,
       u.nombre AS registrado_por
  FROM starfit.asistencias a
  JOIN starfit.clientes c ON c.id = a.cliente_id
  JOIN starfit.usuarios u ON u.id = a.registrado_por
 WHERE a.fecha = starfit.fn_hoy();
COMMENT ON VIEW starfit.vw_asistencia_hoy IS 'v2.4: ingresos del día con quién está dentro (control diario de asistencia).';

CREATE VIEW starfit.vw_asistencia_diaria WITH (security_invoker = true) AS
SELECT fecha, area, count(*) AS ingresos, count(DISTINCT cliente_id) AS clientes_distintos,
       count(*) FILTER (WHERE salida_automatica) AS salidas_automaticas
  FROM starfit.asistencias
 GROUP BY fecha, area;
COMMENT ON VIEW starfit.vw_asistencia_diaria IS 'v2.4: número de ingresos y clientes por día y área.';

-- RF-08: cumpleaños del mes.
CREATE VIEW starfit.vw_cumpleanos_mes WITH (security_invoker = true) AS
SELECT c.id                                              AS cliente_id,
       c.nombres || ' ' || c.apellidos                   AS nombre_completo,
       c.telefono,
       c.correo,
       c.fecha_nacimiento,
       EXTRACT(DAY FROM c.fecha_nacimiento)::int         AS dia,
       (EXTRACT(YEAR FROM starfit.fn_hoy()) - EXTRACT(YEAR FROM c.fecha_nacimiento))::int AS edad_que_cumple,
       (EXTRACT(DAY FROM c.fecha_nacimiento) = EXTRACT(DAY FROM starfit.fn_hoy())) AS es_hoy,
       (c.fecha_nac_verificada_en IS NOT NULL)           AS fecha_verificada,   -- v2.2
       (c.fecha_nac_verificada_en IS NOT NULL
        AND NOT EXISTS (SELECT 1 FROM starfit.solicitudes_fecha_nacimiento s
                         WHERE s.cliente_id = c.id AND s.estado IN ('pendiente', 'aprobada')))
                                                         AS apto_regalo          -- v2.2: verificada y sin trámite abierto
  FROM starfit.clientes c
 WHERE c.activo
   AND EXTRACT(MONTH FROM c.fecha_nacimiento) = EXTRACT(MONTH FROM starfit.fn_hoy());
COMMENT ON VIEW starfit.vw_cumpleanos_mes IS
    'Clientes activos que cumplen años en el mes actual (RF-08). es_hoy destaca el día (RF-FID-01.2). '
    'v2.2: apto_regalo = fecha verificada en recepción y sin trámite de cambio abierto.';

-- RF-06 / RN-09: inventario con aviso de reposición.
CREATE VIEW starfit.vw_productos_stock WITH (security_invoker = true) AS
SELECT id AS producto_id, nombre, precio, stock, stock_minimo, activo,
       (stock <= stock_minimo) AS requiere_reposicion,
       imagen_public_id, imagen_url                                  -- v2.5
  FROM starfit.productos;

-- RF-10 / RN-13: promociones vigentes (página pública).
CREATE VIEW starfit.vw_promociones_vigentes WITH (security_invoker = true) AS
SELECT pr.id AS promocion_id, pr.titulo, pr.descripcion, pr.condiciones,
       pr.fecha_inicio, pr.fecha_fin, pr.descuento_pct, pr.plan_id, pl.nombre AS plan,
       pr.imagen_public_id, pr.imagen_url                            -- v2.5
  FROM starfit.promociones pr
  LEFT JOIN starfit.planes pl ON pl.id = pr.plan_id
 WHERE pr.activa
   AND starfit.fn_hoy() BETWEEN pr.fecha_inicio AND pr.fecha_fin;

-- RF-16 / RF-BEN-01.3: planes activos con sus beneficios.
CREATE VIEW starfit.vw_planes_publicos WITH (security_invoker = true) AS
SELECT pl.id AS plan_id, pl.nombre, pl.duracion_dias, pl.precio, pl.descripcion,
       coalesce(jsonb_agg(jsonb_build_object(
                    'beneficio',      b.nombre,
                    'descripcion',    b.descripcion,
                    'detalle',        pb.detalle,
                    'es_zona_humeda', b.es_zona_humeda)
                ORDER BY b.nombre) FILTER (WHERE b.id IS NOT NULL), '[]'::jsonb) AS beneficios,
       pl.imagen_public_id, pl.imagen_url                            -- v2.5
  FROM starfit.planes pl
  LEFT JOIN starfit.plan_beneficio pb ON pb.plan_id = pl.id
  LEFT JOIN starfit.beneficios     b  ON b.id = pb.beneficio_id
 WHERE pl.activo
 GROUP BY pl.id;

-- RF-09: rutinas con fecha de fin y vigencia.
CREATE VIEW starfit.vw_rutinas WITH (security_invoker = true) AS
SELECT r.id AS rutina_id, r.cliente_id, c.usuario_id AS cliente_usuario_id,
       c.nombres || ' ' || c.apellidos AS cliente,
       r.usuario_id AS entrenador_id, u.nombre AS entrenador,
       r.nombre, r.objetivo, r.semana_inicio, r.duracion_semanas,
       starfit.fn_rutina_fecha_fin(r.semana_inicio, r.duracion_semanas) AS fecha_fin,
       (starfit.fn_hoy() BETWEEN r.semana_inicio
                             AND starfit.fn_rutina_fecha_fin(r.semana_inicio, r.duracion_semanas)) AS vigente
  FROM starfit.rutinas r
  JOIN starfit.clientes c ON c.id = r.cliente_id
  JOIN starfit.usuarios u ON u.id = r.usuario_id;

-- =====================================================================================
--  FUNCIONES DEL PORTAL (RF-12, RNF-11): reciben el usuario de la sesión, NUNCA cliente_id
-- =====================================================================================
CREATE FUNCTION starfit.fn_portal_mi_membresia(p_usuario_id bigint)
RETURNS TABLE (
    cliente_id      bigint,
    nombre_completo text,
    plan            varchar,
    fecha_inicio    date,
    fecha_fin       date,
    dias_restantes  integer,
    semaforo        text,
    beneficios      jsonb
)
LANGUAGE sql STABLE
SET search_path = ''
AS $$
    SELECT e.cliente_id, e.nombre_completo, e.plan, e.fecha_inicio, e.fecha_fin,
           e.dias_restantes, e.semaforo,
           coalesce((SELECT vp.beneficios FROM starfit.vw_planes_publicos vp WHERE vp.plan_id = e.plan_id),
                    '[]'::jsonb)
      FROM starfit.vw_clientes_estado e
     WHERE e.usuario_id = p_usuario_id
       AND starfit.fn__rol_de(p_usuario_id) = 'cliente'
$$;

CREATE FUNCTION starfit.fn_portal_mis_pagos(p_usuario_id bigint)
RETURNS SETOF starfit.vw_historial_pagos
LANGUAGE sql STABLE
SET search_path = ''
AS $$
    SELECT h.*
      FROM starfit.vw_historial_pagos h
     WHERE h.cliente_usuario_id = p_usuario_id
       AND starfit.fn__rol_de(p_usuario_id) = 'cliente'
     ORDER BY h.fecha_pago DESC
$$;

CREATE FUNCTION starfit.fn_portal_mi_rutina(p_usuario_id bigint)
RETURNS TABLE (
    rutina_id     bigint,
    nombre        varchar,
    objetivo      varchar,
    semana_inicio date,
    fecha_fin     date,
    dia_semana    smallint,
    orden         smallint,
    ejercicio     varchar,
    series        smallint,
    repeticiones  smallint
)
LANGUAGE sql STABLE
SET search_path = ''
AS $$
    SELECT r.rutina_id, r.nombre, r.objetivo, r.semana_inicio, r.fecha_fin,
           d.dia_semana, d.orden, d.ejercicio, d.series, d.repeticiones
      FROM starfit.vw_rutinas r
      JOIN starfit.detalle_rutinas d ON d.rutina_id = r.rutina_id
     WHERE r.cliente_usuario_id = p_usuario_id
       AND r.vigente
       AND starfit.fn__rol_de(p_usuario_id) = 'cliente'
     ORDER BY r.semana_inicio DESC, d.dia_semana, d.orden
$$;

-- v2: compras de productos del cliente que inició sesión (las ventas se asocian a su ficha).
CREATE FUNCTION starfit.fn_portal_mis_compras(p_usuario_id bigint)
RETURNS TABLE (
    venta_id    bigint,
    fecha       timestamptz,
    total       numeric(12,2),
    metodo_pago varchar,
    productos   jsonb
)
LANGUAGE sql STABLE
SET search_path = ''
AS $$
    SELECT v.id, v.fecha, v.total, v.metodo_pago,
           (SELECT jsonb_agg(jsonb_build_object('producto', p.nombre, 'cantidad', d.cantidad,
                                                'precio_unitario', d.precio_unitario, 'subtotal', d.subtotal)
                             ORDER BY p.nombre)
              FROM starfit.detalle_ventas d JOIN starfit.productos p ON p.id = d.producto_id
             WHERE d.venta_id = v.id)
      FROM starfit.ventas v
      JOIN starfit.clientes c ON c.id = v.cliente_id
     WHERE c.usuario_id = p_usuario_id
       AND starfit.fn__rol_de(p_usuario_id) = 'cliente'
     ORDER BY v.fecha DESC
$$;

-- v2.4: asistencias del cliente que inició sesión.
CREATE FUNCTION starfit.fn_portal_mis_asistencias(p_usuario_id bigint)
RETURNS TABLE (fecha date, area varchar, entrada_en timestamptz, salida_en timestamptz)
LANGUAGE sql STABLE
SET search_path = ''
AS $$
    SELECT a.fecha, a.area, a.entrada_en, a.salida_en
      FROM starfit.asistencias a
      JOIN starfit.clientes c ON c.id = a.cliente_id
     WHERE c.usuario_id = p_usuario_id
       AND starfit.fn__rol_de(p_usuario_id) = 'cliente'
     ORDER BY a.entrada_en DESC
$$;

-- Búsqueda rápida de clientes por nombre, apellido, correo o teléfono (RF-CLI-02.1/.2/.4).
CREATE FUNCTION starfit.fn_buscar_clientes(
    p_texto    text    DEFAULT NULL,
    p_semaforo text    DEFAULT NULL,
    p_limite   integer DEFAULT 25,
    p_offset   integer DEFAULT 0
)
RETURNS SETOF starfit.vw_clientes_estado
LANGUAGE sql STABLE
SET search_path = ''
AS $$
    SELECT e.*
      FROM starfit.vw_clientes_estado e
     WHERE (p_texto IS NULL OR btrim(p_texto) = ''
            OR e.nombres   ILIKE '%' || btrim(p_texto) || '%'
            OR e.apellidos ILIKE '%' || btrim(p_texto) || '%'
            OR e.correo    ILIKE '%' || btrim(p_texto) || '%'
            OR e.telefono  ILIKE '%' || btrim(p_texto) || '%'
            OR e.nombre_completo ILIKE '%' || btrim(p_texto) || '%')
       AND (p_semaforo IS NULL OR e.semaforo = p_semaforo)
     ORDER BY e.apellidos, e.nombres
     LIMIT least(greatest(p_limite, 1), 100)
    OFFSET greatest(p_offset, 0)
$$;

-- =====================================================================================
--  SEGURIDAD: RLS + PRIVILEGIOS MÍNIMOS (sección 9.6, DA-09)
-- =====================================================================================

-- 12.1 RLS en todas las tablas; solo starfit_app tiene política.
DO $$
DECLARE t text;
BEGIN
    FOR t IN SELECT tablename FROM pg_tables WHERE schemaname = 'starfit' LOOP
        EXECUTE format('ALTER TABLE starfit.%I ENABLE ROW LEVEL SECURITY', t);
        EXECUTE format('CREATE POLICY %I ON starfit.%I AS PERMISSIVE FOR ALL TO starfit_app
                        USING (true) WITH CHECK (true)', 'pol_' || t || '_app', t);
    END LOOP;
END $$;

-- 12.2 Nada para PUBLIC / anon / authenticated.
REVOKE ALL ON ALL TABLES    IN SCHEMA starfit FROM PUBLIC;
REVOKE ALL ON ALL SEQUENCES IN SCHEMA starfit FROM PUBLIC;
REVOKE ALL ON ALL FUNCTIONS IN SCHEMA starfit FROM PUBLIC;
DO $$
BEGIN
    IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'anon') THEN
        EXECUTE 'REVOKE ALL ON ALL TABLES    IN SCHEMA starfit FROM anon, authenticated';
        EXECUTE 'REVOKE ALL ON ALL SEQUENCES IN SCHEMA starfit FROM anon, authenticated';
        EXECUTE 'REVOKE ALL ON ALL FUNCTIONS IN SCHEMA starfit FROM anon, authenticated';
    END IF;
END $$;

-- 12.3 starfit_app
GRANT USAGE ON SCHEMA starfit TO starfit_app;
GRANT USAGE ON SCHEMA extensions TO starfit_app;
GRANT SELECT ON ALL TABLES IN SCHEMA starfit TO starfit_app;          -- incluye vistas
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA starfit TO starfit_app;

-- Mantenimiento (CRUD sin DELETE salvo donde se indica)
GRANT INSERT, UPDATE ON starfit.usuarios, starfit.planes, starfit.beneficios,
                        starfit.plan_beneficio, starfit.promociones, starfit.rutinas,
                        starfit.detalle_rutinas
      TO starfit_app;

-- Clientes (v2): fecha_nacimiento NO es actualizable por la app (solo fn_aplicar_cambio_fecha_nacimiento).
GRANT INSERT ON starfit.clientes TO starfit_app;
GRANT UPDATE (usuario_id, nombres, apellidos, telefono, correo, activo, updated_at)
      ON starfit.clientes TO starfit_app;

-- Productos: el stock NO es actualizable por la app (solo ventas / fn_ajustar_stock)
GRANT INSERT ON starfit.productos TO starfit_app;
GRANT UPDATE (nombre, precio, stock_minimo, activo, imagen_public_id, imagen_url, updated_at)
      ON starfit.productos TO starfit_app;                              -- v2.5: foto del producto

-- Imágenes por eliminar (v2.5): la app solo registra el resultado del borrado en Cloudinary.
GRANT UPDATE (intentos, ultimo_error, eliminada_en) ON starfit.imagenes_por_eliminar TO starfit_app;

-- Membresías: solo el estado y los datos de cancelación son actualizables
GRANT INSERT ON starfit.membresias TO starfit_app;
GRANT UPDATE (estado, cancelada_en, cancelada_por, motivo_cancelacion, updated_at)
      ON starfit.membresias TO starfit_app;

-- Financieras: solo inserción (RNF-SEG-05)
GRANT INSERT ON starfit.pagos_membresia, starfit.ventas, starfit.detalle_ventas TO starfit_app;

-- DELETE permitido solo aquí (sección 9.6)
GRANT DELETE ON starfit.plan_beneficio, starfit.rutinas, starfit.detalle_rutinas TO starfit_app;

-- Infraestructura de Laravel
GRANT INSERT, UPDATE, DELETE ON starfit.sessions, starfit.cache, starfit.cache_locks,
                                starfit.password_reset_tokens, starfit.migrations
      TO starfit_app;

-- planes y promociones: imagen_public_id / imagen_url entran en el UPDATE general (v2.5).
-- roles, movimientos_inventario, auditoria y solicitudes_fecha_nacimiento: solo lectura (SELECT ya otorgado);
-- las solicitudes solo cambian con las funciones del trámite.
-- parametros: la app puede cambiar el valor (pantalla del administrador); cada cambio queda en auditoria.
GRANT UPDATE (valor, descripcion, updated_at) ON starfit.parametros TO starfit_app;
-- membresias.reemplazada_en / membresia_origen_id / credito_aplicado: solo vía fn_mejorar_membresia.

-- 12.4 Funciones ejecutables por la app (las internas fn__* y las de trigger no).
GRANT EXECUTE ON FUNCTION
    starfit.fn_hoy(),
    starfit.fn_fecha_local(timestamptz),
    starfit.fn_semaforo(date, text),
    starfit.fn_rutina_fecha_fin(date, int),
    starfit.fn_asignar_membresia(bigint, bigint, bigint, text, numeric, text, text),
    starfit.fn_registrar_pago(bigint, bigint, numeric, text, text, text),
    starfit.fn_cancelar_membresia(bigint, bigint, text),
    starfit.fn_cotizar_mejora(bigint, bigint),
    starfit.fn_mejorar_membresia(bigint, bigint, bigint, text, text),
    starfit.fn_solicitar_cambio_fecha_nacimiento(bigint, bigint, date, text),
    starfit.fn_revisar_cambio_fecha_nacimiento(bigint, bigint, boolean, text, boolean),
    starfit.fn_autorregistro_cliente(text, text, date, text, text, text),
    starfit.fn_verificar_fecha_nacimiento(bigint, bigint),
    starfit.fn__usuario_sesion(),
    starfit.fn_aplicar_cambio_fecha_nacimiento(bigint, bigint, text, text),
    starfit.fn_portal_mis_compras(bigint),
    starfit.fn_registrar_venta(bigint, text, jsonb, bigint, text),
    starfit.fn_ajustar_stock(bigint, integer, bigint, text),
    starfit.fn_actualizar_membresias_vencidas(),
    starfit.fn_cierre_caja(date),
    starfit.fn_resumen_turno(bigint),
    starfit.fn_abrir_turno(bigint, numeric),
    starfit.fn_cerrar_turno(bigint, bigint, numeric, text),
    starfit.fn_revisar_turno(bigint, bigint, text),
    starfit.fn_aforo_actual(),
    starfit.fn_registrar_entrada(bigint, bigint, text),
    starfit.fn_registrar_salida(bigint, bigint),
    starfit.fn_cerrar_asistencias_pendientes(),
    starfit.fn_portal_mis_asistencias(bigint),
    starfit.fn_portal_mi_membresia(bigint),
    starfit.fn_portal_mis_pagos(bigint),
    starfit.fn_portal_mi_rutina(bigint),
    starfit.fn_buscar_clientes(text, text, integer, integer),
    -- usadas internamente por triggers/vistas ejecutados con los permisos de la app
    starfit.fn__rol_de(bigint),
    starfit.fn__assert_personal(bigint),
    starfit.fn__assert_caja(bigint),
    starfit.fn__turno_abierto(),
    starfit.fn__assert_admin(bigint)
TO starfit_app;
-- fn__mover_stock queda SIN permiso para la app: solo se alcanza vía triggers/funciones SECURITY DEFINER.

-- =====================================================================================
--  DATOS INICIALES (equivalente a RolSeeder / BeneficioSeeder / planes RF-MEM-01.2)
-- =====================================================================================
INSERT INTO starfit.roles (nombre, descripcion) VALUES
    ('admin',    'Administrador del gimnasio'),
    ('encargado',  'Recepción: clientes, cobros, ventas, inventario y caja'),
    ('entrenador', 'Entrenador: rutinas y consulta de clientes'),
    ('cliente',  'Cliente con acceso al portal');

INSERT INTO starfit.parametros (clave, valor, descripcion) VALUES
    ('tarifa_cambio_fecha_nacimiento', 1.00, 'Valor que se cobra al aplicar un cambio de fecha de nacimiento aprobado (USD).'),
    ('dia_zonas_humedas',               3,    'Día de apertura de zonas húmedas (ISO: 1 = lunes … 7 = domingo). Miércoles según el gimnasio.'),
    ('aforo_general',                   0,    'Aforo máximo del área general (musculación, cardio, bailoterapia). 0 = sin límite. Valor real pendiente (TBD-06).'),
    ('aforo_zonas_humedas',             0,    'Aforo máximo de zonas húmedas. 0 = sin límite. Valor real pendiente (TBD-06).');

INSERT INTO starfit.beneficios (nombre, descripcion, es_zona_humeda) VALUES
    ('Piscina',          'Acceso o descuento en piscina',    true),
    ('Zonas húmedas',    'Sauna, turco e hidromasaje',       true),
    ('Salón de eventos', 'Descuento en alquiler del salón',  false);

-- Precios de referencia (Mensual y Anual tomados del ejemplo 9.5). EDITE los precios reales.
INSERT INTO starfit.planes (nombre, duracion_dias, precio, descripcion) VALUES
    ('Mensual',     30,  25.00, 'Plan de 30 días'),
    ('Trimestral',  90,  70.00, 'Plan de 90 días'),
    ('Semestral',  180, 130.00, 'Plan de 180 días'),
    ('Anual',      365, 240.00, 'Plan de 365 días');

-- El administrador inicial lo crea AdminSeeder con Hash::make() desde variables de entorno.

COMMIT;

