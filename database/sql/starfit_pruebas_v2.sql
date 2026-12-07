-- =====================================================================================
--  StarFit ERP — Pruebas de la base de datos (casos CP del SRS + reglas de negocio)
--  Ejecutar DESPUÉS de starfit_supabase_v2.sql. Todo ocurre en una transacción que se
--  revierte al final: no deja datos.
--     psql "$SUPABASE_DB_URL" -v ON_ERROR_STOP=1 -f starfit_pruebas.sql
-- =====================================================================================
\set ON_ERROR_STOP 1
BEGIN;
SET LOCAL search_path = starfit, extensions;

-- Utilidades de prueba ---------------------------------------------------------------
CREATE FUNCTION pg_temp.ok(p_cond boolean, p_nombre text) RETURNS void LANGUAGE plpgsql AS $$
BEGIN
    IF p_cond IS DISTINCT FROM true THEN
        RAISE EXCEPTION 'FALLÓ: %', p_nombre;
    END IF;
    RAISE NOTICE 'OK   %', p_nombre;
END $$;

CREATE FUNCTION pg_temp.espera_error(p_sql text, p_sqlstate text, p_nombre text) RETURNS void
LANGUAGE plpgsql AS $$
BEGIN
    BEGIN
        EXECUTE p_sql;
        EXECUTE 'SET CONSTRAINTS ALL IMMEDIATE';   -- fuerza los triggers diferidos
    EXCEPTION WHEN OTHERS THEN
        IF SQLSTATE = p_sqlstate THEN
            RAISE NOTICE 'OK   % → [%] %', p_nombre, SQLSTATE, SQLERRM;
            RETURN;
        END IF;
        RAISE EXCEPTION 'FALLÓ: % → se esperaba %, se obtuvo [%] %', p_nombre, p_sqlstate, SQLSTATE, SQLERRM;
    END;
    RAISE EXCEPTION 'FALLÓ: % → no hubo error (se esperaba %)', p_nombre, p_sqlstate;
END $$;
-- Las pruebas usan ids explícitos; esto realinea las secuencias de identidad.
CREATE FUNCTION pg_temp.sync_ids() RETURNS void LANGUAGE plpgsql AS $$
DECLARE t text;
BEGIN
    FOREACH t IN ARRAY ARRAY['usuarios','clientes','membresias','productos','rutinas'] LOOP
        EXECUTE format('SELECT setval(pg_get_serial_sequence(''starfit.%1$s'',''id''), greatest((SELECT max(id) FROM starfit.%1$s), 1))', t);
    END LOOP;
END $$;
GRANT EXECUTE ON ALL FUNCTIONS IN SCHEMA pg_temp TO starfit_app;

-- Desde aquí, todo con el rol de la aplicación -----------------------------------------
SET LOCAL ROLE starfit_app;
SELECT set_config('starfit.usuario_id', '1', true);

INSERT INTO usuarios (id, rol_id, nombre, email, password) VALUES
 (1, (SELECT id FROM roles WHERE nombre='admin'),    'Admin',    'ADMIN@StarFit.ec',  '$2y$12$' || repeat('a', 53)),
 (2, (SELECT id FROM roles WHERE nombre='encargado'), 'Recepción','recepcion@starfit.ec','$2y$12$' || repeat('b', 53)),
 (3, (SELECT id FROM roles WHERE nombre='cliente'),  'Ana',      'ana@mail.com',        '$2y$12$' || repeat('c', 53)),
 (4, (SELECT id FROM roles WHERE nombre='cliente'),  'Luis',     'luis@mail.com',       '$2y$12$' || repeat('d', 53));

RESET ROLE; SELECT pg_temp.sync_ids(); SET LOCAL ROLE starfit_app;
SELECT pg_temp.ok((SELECT email FROM usuarios WHERE id = 1) = 'admin@starfit.ec', 'Email normalizado a minúsculas');
SELECT pg_temp.espera_error($$INSERT INTO usuarios (rol_id, nombre, email, password)
                              VALUES (2, 'X', 'x@starfit.ec', 'texto-plano')$$, '23514', 'RNF-10 contraseña en texto plano rechazada');

INSERT INTO clientes (id, usuario_id, nombres, apellidos, fecha_nacimiento, telefono, correo) VALUES
 (1, 3, ' Ana  María ', 'García', make_date(1995, EXTRACT(MONTH FROM fn_hoy())::int, 1), '0991234567', 'ANA@mail.com'),
 (2, 4, 'Luis', 'Garzón', DATE '1990-05-10', '0987654321', NULL);          -- correo tomado de su cuenta
INSERT INTO clientes (id, nombres, apellidos, fecha_nacimiento, telefono, correo)
VALUES (3, 'John', 'Smith', DATE '1988-02-02', '+593 99 111 2222', 'John.Smith@Mail.com');

RESET ROLE; SELECT pg_temp.sync_ids(); SET LOCAL ROLE starfit_app;
SELECT pg_temp.ok((SELECT nombres FROM clientes WHERE id=1) = 'Ana María', 'Nombres normalizados');
SELECT pg_temp.ok((SELECT correo FROM clientes WHERE id=2) = 'luis@mail.com', 'v2 correo del cliente tomado de su cuenta');
SELECT pg_temp.ok((SELECT correo FROM clientes WHERE id=3) = 'john.smith@mail.com', 'v2 correo normalizado a minúsculas');
SELECT pg_temp.espera_error($$INSERT INTO clientes (nombres, apellidos, fecha_nacimiento, telefono, correo)
                              VALUES ('X', 'Y', '2000-01-01', '0990000000', 'ana@MAIL.com')$$,
                            '23505', 'CP-01 (v2) correo duplicado');
SELECT pg_temp.espera_error($$INSERT INTO clientes (nombres, apellidos, fecha_nacimiento, telefono)
                              VALUES ('X', 'Y', '2000-01-01', '0990000000')$$, '23502', 'v2 cliente sin cuenta exige correo');
SELECT pg_temp.espera_error($$INSERT INTO clientes (nombres, apellidos, fecha_nacimiento, telefono, correo)
                              VALUES ('X', 'Y', '2000-01-01', '0990000000', 'no-es-correo')$$, '23514', 'v2 correo con formato inválido');
SELECT pg_temp.espera_error($$UPDATE clientes SET correo = 'otro@mail.com' WHERE id = 1$$, 'SF004',
                            'v2 correo de cliente con cuenta debe coincidir con la cuenta');
SELECT pg_temp.espera_error(format($$UPDATE clientes SET usuario_id = 2 WHERE id = 3$$), 'SF004', 'RF-SEG-02.3 solo cuentas de rol cliente');
SELECT pg_temp.espera_error($$DELETE FROM clientes WHERE id = 3$$, '42501', 'App sin DELETE en clientes');

-- v2.3 · Sin turno de caja abierto no se cobra ----------------------------------------
SELECT pg_temp.espera_error($$SELECT fn_asignar_membresia(1, 1, 2, 'efectivo')$$, 'SF005', 'v2.3 sin turno abierto no se registran cobros');
SELECT fn_abrir_turno(2, 20.00) AS turno1 \gset
SELECT pg_temp.ok((SELECT estado = 'abierto' AND fondo_inicial = 20.00 FROM turnos_caja WHERE id = :turno1), 'v2.3 el encargado abre el turno con fondo inicial');

-- Membresías ---------------------------------------------------------------------------
SELECT fn_asignar_membresia(1, (SELECT id FROM planes WHERE nombre='Mensual'), 2, 'efectivo');
SELECT pg_temp.ok((SELECT fecha_inicio = fn_hoy() AND fecha_fin = fn_hoy() + 29 AND precio = 25
                     FROM membresias WHERE cliente_id = 1), 'CP-03 nueva membresía: hoy .. hoy+29');
SELECT pg_temp.ok((SELECT concepto = 'Nueva membresía' AND monto = 25 FROM pagos_membresia), 'CP-03 pago registrado con concepto');

SELECT fn_asignar_membresia(1, (SELECT id FROM planes WHERE nombre='Anual'), 2, 'transferencia', NULL, 'trf-001');
SELECT pg_temp.ok((SELECT fecha_inicio = fn_hoy() + 30 AND fecha_fin = fn_hoy() + 30 + 364
                     FROM membresias WHERE cliente_id = 1 ORDER BY fecha_fin DESC LIMIT 1), 'CP-04 renovación anticipada inicia en fecha_fin + 1');
SELECT pg_temp.ok((SELECT semaforo = 'verde' FROM vw_clientes_estado WHERE cliente_id = 1), 'CP-04 cliente renovado en verde');
SELECT pg_temp.ok((SELECT referencia = 'TRF-001' AND concepto = 'Renovación' FROM pagos_membresia WHERE metodo_pago='transferencia'),
                  'Referencia normalizada y concepto Renovación');

SELECT pg_temp.espera_error($$SELECT fn_asignar_membresia(2, 1, 2, 'transferencia', 25, '  ')$$, '23514', 'CP-09 transferencia sin referencia');
SELECT pg_temp.espera_error($$SELECT fn_asignar_membresia(2, 1, 2, 'efectivo', 0)$$, '23514', 'RF-PAG-01.4 monto cero');
SELECT pg_temp.espera_error($$SELECT fn_asignar_membresia(2, 1, 3, 'efectivo')$$, 'SF003', 'Un cliente no puede registrar membresías');
SELECT pg_temp.espera_error($$INSERT INTO membresias (cliente_id, plan_id, usuario_id) VALUES (2, 1, 2)$$,
                            'SF004', 'CP-05 / RN-05 membresía sin pago');
SELECT pg_temp.espera_error(format($$INSERT INTO membresias (cliente_id, plan_id, usuario_id, fecha_inicio) VALUES (1, 1, 2, %L);
                                    INSERT INTO pagos_membresia (membresia_id, usuario_id, concepto, monto, metodo_pago)
                                    VALUES (currval(pg_get_serial_sequence('starfit.membresias','id')), 2, 'X', 25, 'efectivo')$$, fn_hoy() + 5),
                            '23P01', 'RN-04 membresías superpuestas (EXCLUDE)');
SELECT pg_temp.espera_error($$INSERT INTO membresias (cliente_id, plan_id, usuario_id, fecha_inicio, fecha_fin) VALUES (2, 1, 2, '2026-01-01', '2026-02-15')$$,
                            'SF004', 'RN-03 fecha_fin inconsistente con el plan');
UPDATE planes SET activo = false WHERE nombre = 'Semestral';
SELECT pg_temp.espera_error($$SELECT fn_asignar_membresia(2, (SELECT id FROM planes WHERE nombre='Semestral'), 2, 'efectivo')$$,
                            'SF004', 'RF-MEM-01.3 plan inactivo');
SELECT pg_temp.espera_error($$UPDATE membresias SET fecha_fin = fecha_fin + 1 WHERE cliente_id = 1$$, '42501', 'App no puede editar fechas de membresía');
SELECT pg_temp.espera_error($$UPDATE membresias SET estado = 'vencida' WHERE cliente_id = 1$$, 'SF004', 'No se marca vencida una membresía vigente');

-- Semáforo (CP-06, CP-07) --------------------------------------------------------------
RESET ROLE;
SET LOCAL session_replication_role = replica;   -- solo para simular el paso del tiempo
INSERT INTO membresias (id, cliente_id, plan_id, usuario_id, fecha_inicio, fecha_fin, precio, estado) VALUES
 (100, 2, 1, 2, fn_hoy() - 30, fn_hoy() - 1, 25, 'activa'),   -- venció ayer, comando no ejecutado
 (101, 3, 1, 2, fn_hoy() - 22, fn_hoy() + 7, 25, 'activa');   -- vence en 7 días
INSERT INTO pagos_membresia (membresia_id, usuario_id, concepto, monto, metodo_pago, fecha_pago) VALUES
 (100, 2, 'Nueva membresía', 25, 'efectivo', now() - interval '30 days'),
 (101, 2, 'Nueva membresía', 25, 'efectivo', now() - interval '22 days');
SET LOCAL session_replication_role = origin;
SELECT pg_temp.sync_ids();
SET LOCAL ROLE starfit_app;

SELECT pg_temp.ok((SELECT semaforo FROM vw_clientes_estado WHERE cliente_id = 2) = 'rojo', 'CP-07 vencida ayer = rojo sin ejecutar el comando');
SELECT pg_temp.ok((SELECT semaforo FROM vw_clientes_estado WHERE cliente_id = 3) = 'amarillo', 'CP-06 7 días = amarillo');
SELECT pg_temp.ok(fn_semaforo(fn_hoy() + 8, 'activa') = 'verde' AND fn_semaforo(fn_hoy(), 'activa') = 'amarillo'
                  AND fn_semaforo(fn_hoy() - 1, 'activa') = 'rojo' AND fn_semaforo(fn_hoy(), 'cancelada') = 'gris', 'CP-06 límites 8/0/-1 y cancelada');
SELECT pg_temp.ok((SELECT count(*) FROM vw_alertas_vencimiento) = 2, 'RF-MEM-04 alertas: 1 amarillo + 1 rojo');

SELECT pg_temp.ok(fn_actualizar_membresias_vencidas() = 1, 'CP-08 primera ejecución actualiza 1');
SELECT pg_temp.ok(fn_actualizar_membresias_vencidas() = 0, 'CP-08 segunda ejecución no cambia nada');

-- Renovar a un cliente vencido inicia hoy (RN-01)
SELECT fn_asignar_membresia(2, 1, 2, 'efectivo', 25) AS m_luis \gset
SELECT pg_temp.ok((SELECT fecha_inicio = fn_hoy() FROM membresias WHERE id = :m_luis), 'RN-01 cliente vencido renueva desde hoy');

-- Cancelación (RF-MEM-02.7)
SELECT pg_temp.espera_error(format($$SELECT fn_cancelar_membresia(%s, 2, 'x')$$, :m_luis), 'SF003', 'Encargado no puede cancelar');
SELECT pg_temp.espera_error(format($$SELECT fn_cancelar_membresia(%s, 1, '  ')$$, :m_luis), 'SF004', 'Cancelación exige motivo');
SELECT fn_cancelar_membresia(:m_luis, 1, 'Error de digitación');
SELECT pg_temp.ok((SELECT semaforo = 'gris' FROM vw_membresias WHERE membresia_id = :m_luis), 'Cancelada = gris');
SELECT pg_temp.espera_error(format($$SELECT fn_registrar_pago(%s, 2, 5, 'efectivo')$$, :m_luis), 'SF004', 'Sin pagos sobre membresía cancelada');

-- Pagos inmutables (CP-16)
SELECT pg_temp.espera_error($$DELETE FROM pagos_membresia$$, '42501', 'CP-16 app no puede borrar pagos');
SELECT pg_temp.espera_error($$UPDATE pagos_membresia SET monto = 1$$, '42501', 'App no puede editar pagos');
RESET ROLE;
SELECT pg_temp.espera_error($$DELETE FROM starfit.pagos_membresia$$, 'SF002', 'CP-16 ni el dueño puede borrar pagos (trigger)');
SELECT pg_temp.espera_error($$TRUNCATE starfit.ventas CASCADE$$, 'SF002', 'TRUNCATE bloqueado en ventas');
SET LOCAL ROLE starfit_app;

-- Inventario y ventas ------------------------------------------------------------------
INSERT INTO productos (id, nombre, precio, stock, stock_minimo) VALUES
 (1, 'Agua 500 ml', 0.75, 2, 1),
 (2, 'Proteína',   45.00, 5, 2);
RESET ROLE; SELECT pg_temp.sync_ids(); SET LOCAL ROLE starfit_app;
SELECT pg_temp.ok((SELECT count(*) FROM movimientos_inventario WHERE tipo = 'inicial') = 2, 'Kardex: stock inicial registrado');

SELECT pg_temp.espera_error($$SELECT fn_registrar_venta(2, 'efectivo', '[{"producto_id":1,"cantidad":3}]')$$, 'SF001', 'CP-10 venta con stock insuficiente');
SELECT pg_temp.ok((SELECT stock FROM productos WHERE id = 1) = 2, 'CP-10 stock intacto tras el rechazo');
SELECT pg_temp.espera_error($$UPDATE productos SET stock = 100 WHERE id = 1$$, '42501', 'App no puede editar stock directo');

SELECT fn_registrar_venta(2, 'efectivo', '[{"producto_id":1,"cantidad":1},{"producto_id":1,"cantidad":1}]', 1) AS v1 \gset
SELECT pg_temp.ok((SELECT total = 1.50 FROM ventas WHERE id = :v1), 'RN-10 total = Σ subtotales (ítems repetidos agrupados)');
SELECT pg_temp.ok((SELECT stock FROM productos WHERE id = 1) = 0, 'RN-09 stock descontado automáticamente');
SELECT pg_temp.ok((SELECT requiere_reposicion FROM vw_productos_stock WHERE producto_id = 1), 'RF-INV-01.5 aviso de reposición');

SELECT pg_temp.ok(fn_ajustar_stock(1, 24, 2, 'Compra a proveedor') = 24, 'RF-INV-01.2 ajuste de stock');
SELECT pg_temp.espera_error($$SELECT fn_ajustar_stock(1, -5, 2, '')$$, 'SF004', 'Ajuste exige motivo');
SELECT pg_temp.espera_error($$SELECT fn_ajustar_stock(1, -500, 2, 'merma')$$, 'SF001', 'Ajuste no deja stock negativo');

-- Venta manual (como haría Eloquent) con total incorrecto
SELECT pg_temp.espera_error($$WITH v AS (INSERT INTO ventas (usuario_id, total, metodo_pago) VALUES (2, 99, 'efectivo') RETURNING id)
                              INSERT INTO detalle_ventas (venta_id, producto_id, cantidad) SELECT id, 2, 1 FROM v$$,
                            'SF004', 'RN-10 total de venta inconsistente');
SELECT pg_temp.espera_error($$INSERT INTO ventas (usuario_id, total, metodo_pago) VALUES (2, 0, 'efectivo')$$, 'SF004', 'Venta sin productos');
SELECT pg_temp.espera_error($$UPDATE productos SET activo = false WHERE id = 2;
                              SELECT fn_registrar_venta(2, 'efectivo', '[{"producto_id":2,"cantidad":1}]')$$, 'SF004', 'Producto desactivado no se vende');

-- Cierre de caja (CP-12) ----------------------------------------------------------------
-- Hoy: Ana 25,00 efectivo + Ana 240,00 transferencia + agua 1,50 efectivo (= CP-12: 26,50 / 240,00 / 266,50)
--       + renovación de Luis 25,00 efectivo (luego cancelada: el dinero recibido sigue en caja).
SELECT pg_temp.ok((SELECT membresias_efectivo = 50.00 AND membresias_transferencia = 240.00
                          AND productos_efectivo = 1.50 AND total_efectivo = 51.50
                          AND total_transferencia = 240.00 AND total_dia = 291.50 AND num_movimientos = 4
                     FROM fn_cierre_caja()), 'CP-12 cierre por origen y método de pago');
SELECT pg_temp.ok((SELECT total_dia = 291.50 FROM vw_cierre_caja_diario WHERE fecha = fn_hoy()), 'Vista de cierre coincide con la función');
SELECT pg_temp.ok((SELECT num_movimientos = 0 AND total_dia = 0 FROM fn_cierre_caja(DATE '2020-01-01')), 'RF-CAJ-01.4 día sin movimientos');

-- Portal (CP-14) ------------------------------------------------------------------------
SELECT pg_temp.ok((SELECT count(*) FROM fn_portal_mis_pagos(3)) = 2
                  AND (SELECT bool_and(cliente_id = 1) FROM fn_portal_mis_pagos(3)), 'CP-14 Ana solo ve sus 2 pagos');
SELECT pg_temp.ok((SELECT count(*) FROM fn_portal_mis_pagos(2)) = 0, 'Portal no devuelve datos a cuentas que no son cliente');
SELECT pg_temp.ok((SELECT semaforo = 'verde' FROM fn_portal_mi_membresia(3)), 'Portal muestra semáforo propio');

-- Usuarios (RF-SEG-02.5) ----------------------------------------------------------------
SELECT pg_temp.espera_error($$UPDATE usuarios SET activo = false WHERE id = 1$$, 'SF004', 'No se desactiva al único admin');
SELECT pg_temp.espera_error($$UPDATE usuarios SET rol_id = (SELECT id FROM roles WHERE nombre='encargado') WHERE id = 3$$,
                            'SF004', 'Cuenta vinculada a cliente mantiene rol cliente');

-- Rutinas y promociones ----------------------------------------------------------------
SELECT pg_temp.espera_error(format($$INSERT INTO rutinas (cliente_id, usuario_id, nombre, semana_inicio, duracion_semanas)
                                    VALUES (1, 2, 'Fuerza', %L, 4)$$, date_trunc('week', fn_hoy())::date + 1), '23514', 'Rutina debe iniciar en lunes');
SELECT pg_temp.espera_error(format($$INSERT INTO rutinas (cliente_id, usuario_id, nombre, semana_inicio, duracion_semanas)
                                    VALUES (1, 2, 'Fuerza', %L, 14)$$, date_trunc('week', fn_hoy())::date), '23514', 'Rutina máximo 13 semanas');
INSERT INTO rutinas (id, cliente_id, usuario_id, nombre, semana_inicio, duracion_semanas)
VALUES (1, 1, 2, 'Fuerza', date_trunc('week', fn_hoy())::date, 4);
INSERT INTO detalle_rutinas (rutina_id, dia_semana, orden, ejercicio, series, repeticiones) VALUES
 (1, 1, 1, 'Sentadilla', 4, 10), (1, 1, 2, 'Press banca', 4, 8);
SELECT pg_temp.ok((SELECT count(*) FROM fn_portal_mi_rutina(3)) = 2, 'RF-FID-02.5 rutina vigente en el portal');

INSERT INTO promociones (titulo, fecha_inicio, fecha_fin, descuento_pct) VALUES
 ('Verano',   fn_hoy() - 10, fn_hoy() - 1, 20),
 ('Navidad',  fn_hoy() - 1,  fn_hoy() + 10, 15);
SELECT pg_temp.ok((SELECT string_agg(titulo, ',') FROM vw_promociones_vigentes) = 'Navidad', 'CP-17 promoción vencida no se publica');
SELECT pg_temp.espera_error($$INSERT INTO promociones (titulo, fecha_inicio, fecha_fin, descuento_pct) VALUES ('X', '2026-01-01', '2026-01-02', 120)$$,
                            '23514', 'RF-FID-03.2 descuento fuera de rango');

-- Cumpleaños, búsqueda y auditoría -----------------------------------------------------
SELECT pg_temp.ok((SELECT count(*) FROM vw_cumpleanos_mes WHERE cliente_id = 1) = 1, 'RF-08 cumpleaños del mes');
SELECT pg_temp.ok((SELECT count(*) FROM fn_buscar_clientes('gar')) = 2, 'CP-02 búsqueda "gar" encuentra García y Garzón');
SELECT pg_temp.ok((SELECT count(*) FROM auditoria) > 0
                  AND NOT EXISTS (SELECT 1 FROM auditoria WHERE datos_despues ? 'password'), 'Auditoría activa y sin contraseñas');
SELECT pg_temp.espera_error($$DELETE FROM auditoria$$, '42501', 'Auditoría no se puede borrar');

-- v2 · Compras en el portal y correo sincronizado ----------------------------------------
SELECT pg_temp.ok((SELECT count(*) FROM fn_portal_mis_compras(3)) = 1
                  AND (SELECT total = 1.50 FROM fn_portal_mis_compras(3)), 'v2 portal: Ana ve su compra de productos');
SELECT pg_temp.ok((SELECT count(*) FROM fn_portal_mis_compras(4)) = 0, 'v2 portal: Luis no ve compras ajenas');
UPDATE usuarios SET email = 'Ana.Garcia@mail.com' WHERE id = 3;
SELECT pg_temp.ok((SELECT correo FROM clientes WHERE id = 1) = 'ana.garcia@mail.com', 'v2 cambio de correo de la cuenta se refleja en el cliente');
SELECT pg_temp.ok((SELECT count(*) FROM fn_buscar_clientes('garcia@')) = 1, 'v2 búsqueda por correo');

-- v2.1 · Trámite de cambio de fecha de nacimiento ---------------------------------------
-- Para probar la separación de funciones se crea un segundo administrador.
INSERT INTO usuarios (id, rol_id, nombre, email, password) VALUES
 (5, (SELECT id FROM roles WHERE nombre='admin'), 'Dueño 2', 'socio@starfit.ec', '$2y$12$' || repeat('e', 53));
RESET ROLE; SELECT pg_temp.sync_ids(); SET LOCAL ROLE starfit_app;

SELECT pg_temp.espera_error($$UPDATE clientes SET fecha_nacimiento = '1991-01-01' WHERE id = 2$$, '42501',
                            'v2.1 la app no puede editar la fecha de nacimiento directamente');
SELECT pg_temp.espera_error($$SELECT fn_solicitar_cambio_fecha_nacimiento(2, 3, '1990-06-10', 'Error al digitar la fecha')$$, 'SF003',
                            'v2.1 un cliente no puede solicitar el cambio');
SELECT pg_temp.espera_error($$SELECT fn_solicitar_cambio_fecha_nacimiento(2, 2, '1990-06-10', 'error')$$, 'SF004',
                            'v2.1 la solicitud exige motivo de al menos 10 caracteres');
SELECT pg_temp.espera_error($$SELECT fn_solicitar_cambio_fecha_nacimiento(2, 2, '1990-05-10', 'Misma fecha que la registrada')$$, 'SF004',
                            'v2.1 la fecha nueva debe ser distinta');
SELECT pg_temp.espera_error(format($$SELECT fn_solicitar_cambio_fecha_nacimiento(2, 2, %L, 'Fecha futura por error de prueba')$$, fn_hoy() + 1),
                            'SF004', 'v2.1 la fecha nueva no puede ser futura');

-- 1) El encargado solicita. La tarifa vigente (1,00) queda congelada.
SELECT fn_solicitar_cambio_fecha_nacimiento(2, 2, DATE '1990-06-10', 'Documento físico muestra 10/06/1990; error de digitación') AS s1 \gset
SELECT pg_temp.ok((SELECT estado = 'pendiente' AND tarifa = 1.00 AND fecha_anterior = DATE '1990-05-10'
                     FROM solicitudes_fecha_nacimiento WHERE id = :s1), 'v2.1 solicitud pendiente con tarifa congelada');
UPDATE parametros SET valor = 2.00 WHERE clave = 'tarifa_cambio_fecha_nacimiento';
SELECT pg_temp.ok((SELECT tarifa = 1.00 FROM solicitudes_fecha_nacimiento WHERE id = :s1),
                  'v2.1 cambiar la tarifa no afecta solicitudes ya registradas');
SELECT pg_temp.espera_error($$SELECT fn_solicitar_cambio_fecha_nacimiento(2, 2, '1990-07-10', 'Segunda solicitud del mismo cliente')$$,
                            'SF004', 'v2.1 un solo trámite abierto por cliente');
SELECT pg_temp.espera_error(format($$SELECT fn_aplicar_cambio_fecha_nacimiento(%s, 2, 'efectivo')$$, :s1), 'SF004',
                            'v2.1 no se aplica sin aprobación');
SELECT pg_temp.espera_error($$UPDATE solicitudes_fecha_nacimiento SET estado = 'aprobada'$$, '42501',
                            'v2.1 la app no puede aprobar editando la tabla');

-- 2) Revisión del administrador.
SELECT pg_temp.espera_error(format($$SELECT fn_revisar_cambio_fecha_nacimiento(%s, 2, true)$$, :s1), 'SF003',
                            'v2.1 un encargado no puede aprobar');
SELECT pg_temp.espera_error(format($$SELECT fn_revisar_cambio_fecha_nacimiento(%s, 1, false)$$, :s1), 'SF004',
                            'v2.1 rechazar exige observación');
SELECT fn_revisar_cambio_fecha_nacimiento(:s1, 1, true, 'Verificado con documento');
SELECT pg_temp.ok((SELECT estado = 'aprobada' AND revisada_por = 1 FROM solicitudes_fecha_nacimiento WHERE id = :s1),
                  'v2.1 el administrador aprueba');
SELECT pg_temp.ok((SELECT fecha_nacimiento FROM clientes WHERE id = 2) = DATE '1990-05-10',
                  'v2.1 aprobar no cambia la fecha todavía');
SELECT pg_temp.espera_error(format($$SELECT fn_revisar_cambio_fecha_nacimiento(%s, 1, false, 'x')$$, :s1), 'SF004',
                            'v2.1 una solicitud no se revisa dos veces');

-- 3) Aplicar cobrando.
SELECT pg_temp.espera_error(format($$SELECT fn_aplicar_cambio_fecha_nacimiento(%s, 2)$$, :s1), 'SF004',
                            'v2.1 aplicar exige cobrar la tarifa');
SELECT pg_temp.espera_error(format($$SELECT fn_aplicar_cambio_fecha_nacimiento(%s, 2, 'transferencia')$$, :s1), '23514',
                            'v2.1 cobro por transferencia exige referencia');
SELECT pg_temp.espera_error(format($$SELECT fn_aplicar_cambio_fecha_nacimiento(%s, 2, 'tarjeta')$$, :s1), '23514',
                            'v2.1 solo efectivo o transferencia');
SELECT (SELECT total_efectivo FROM fn_cierre_caja()) AS caja_antes \gset
SELECT pg_temp.ok(fn_aplicar_cambio_fecha_nacimiento(:s1, 2, 'efectivo') = DATE '1990-06-10', 'v2.1 se aplica cobrando 1,00');
SELECT pg_temp.ok((SELECT fecha_nacimiento FROM clientes WHERE id = 2) = DATE '1990-06-10'
                  AND (SELECT estado = 'aplicada' AND aplicada_por = 2 AND metodo_pago = 'efectivo'
                         FROM solicitudes_fecha_nacimiento WHERE id = :s1), 'v2.1 fecha cambiada y trámite cerrado');
SELECT pg_temp.ok((SELECT tramites_efectivo = 1.00 AND total_efectivo = :caja_antes + 1.00 FROM fn_cierre_caja()),
                  'v2.1 la tarifa entra al cierre de caja como trámite');
SELECT pg_temp.ok((SELECT count(*) FROM vw_movimientos_caja WHERE origen = 'tramite' AND fecha = fn_hoy()) = 1,
                  'v2.1 el cobro aparece en los movimientos de caja');
SELECT pg_temp.espera_error($$DELETE FROM solicitudes_fecha_nacimiento$$, '42501', 'v2.1 el trámite no se puede borrar');

-- Separación de funciones: un admin no aprueba lo que él mismo solicitó; otro admin sí.
SELECT fn_solicitar_cambio_fecha_nacimiento(3, 1, DATE '1988-03-02', 'Cliente presenta pasaporte con otra fecha') AS s2 \gset
SELECT pg_temp.espera_error(format($$SELECT fn_revisar_cambio_fecha_nacimiento(%s, 1, true)$$, :s2), 'SF003',
                            'v2.1 quien solicita no puede aprobar su propia solicitud');
SELECT fn_revisar_cambio_fecha_nacimiento(:s2, 5, false, 'El pasaporte coincide con la fecha registrada');
SELECT pg_temp.ok((SELECT estado = 'rechazada' AND tarifa = 2.00 FROM solicitudes_fecha_nacimiento WHERE id = :s2),
                  'v2.1 otro administrador rechaza; rechazada no se cobra');
SELECT pg_temp.espera_error(format($$SELECT fn_aplicar_cambio_fecha_nacimiento(%s, 2, 'efectivo')$$, :s2), 'SF004',
                            'v2.1 una solicitud rechazada no se aplica');
RESET ROLE;
SELECT pg_temp.espera_error($$UPDATE starfit.clientes SET fecha_nacimiento = '1980-01-01' WHERE id = 2$$, 'SF002',
                            'v2.1 ni el dueño de la BD cambia la fecha fuera del trámite (trigger)');
SET LOCAL ROLE starfit_app;

-- v2 · Mejora de plan (upgrade) ---------------------------------------------------------
-- Ana: Mensual vigente + Anual ya pagado en cola → no se puede mejorar la Mensual.
SELECT pg_temp.espera_error($$SELECT fn_mejorar_membresia((SELECT id FROM membresias WHERE cliente_id = 1 ORDER BY fecha_inicio LIMIT 1),
                                                         (SELECT id FROM planes WHERE nombre='Trimestral'), 2, 'efectivo')$$,
                            'SF004', 'v2 no se mejora si hay una renovación futura en cola');
-- John: membresía 101 Mensual (25,00 pagados) del hoy-22 al hoy+7 → 30 días, quedan 8 (incluido hoy).
SELECT pg_temp.ok((SELECT dias_totales = 30 AND dias_no_usados = 8 AND credito = 6.67 AND monto_a_pagar = 63.33
                          AND nueva_fecha_inicio = fn_hoy() AND nueva_fecha_fin = fn_hoy() + 89
                     FROM fn_cotizar_mejora(101, (SELECT id FROM planes WHERE nombre='Trimestral'))),
                  'v2 cotización: crédito 25×8/30 = 6,67; paga 70 − 6,67 = 63,33');
SELECT pg_temp.espera_error($$SELECT fn_mejorar_membresia(101, 1, 2, 'efectivo')$$, 'SF004', 'v2 mismo plan no es mejora');
SELECT pg_temp.espera_error($$SELECT fn_mejorar_membresia(101, (SELECT id FROM planes WHERE nombre='Semestral'), 2, 'efectivo')$$,
                            'SF004', 'v2 no se mejora a un plan inactivo');
SELECT pg_temp.espera_error($$SELECT fn_mejorar_membresia(101, (SELECT id FROM planes WHERE nombre='Trimestral'), 3, 'efectivo')$$,
                            'SF003', 'v2 un cliente no puede registrar la mejora');
SELECT pg_temp.espera_error($$SELECT fn_mejorar_membresia(101, (SELECT id FROM planes WHERE nombre='Trimestral'), 2, 'transferencia')$$,
                            '23514', 'v2 mejora por transferencia exige referencia');
SELECT pg_temp.espera_error($$UPDATE membresias SET estado = 'reemplazada' WHERE id = 101$$, '23514',
                            'v2 la app no puede marcar "reemplazada" a mano');

SELECT fn_mejorar_membresia(101, (SELECT id FROM planes WHERE nombre='Trimestral'), 2, 'transferencia', 'trf-777') AS m_john \gset
SELECT pg_temp.ok((SELECT estado = 'reemplazada' AND reemplazada_en IS NOT NULL FROM membresias WHERE id = 101),
                  'v2 la membresía anterior queda reemplazada (se conserva con su pago)');
SELECT pg_temp.ok((SELECT membresia_origen_id = 101 AND credito_aplicado = 6.67 AND precio = 70 AND fecha_inicio = fn_hoy()
                     FROM membresias WHERE id = :m_john), 'v2 nueva membresía desde hoy con crédito aplicado');
SELECT pg_temp.ok((SELECT monto = 63.33 AND metodo_pago = 'transferencia' AND referencia = 'TRF-777'
                     FROM pagos_membresia WHERE membresia_id = :m_john), 'v2 pago registrado por la diferencia');
SELECT pg_temp.ok((SELECT plan = 'Trimestral' AND semaforo = 'verde' FROM vw_clientes_estado WHERE cliente_id = 3),
                  'v2 el cliente aparece con el plan nuevo en verde');
SELECT pg_temp.ok((SELECT semaforo = 'gris' AND reemplazada_por_id = :m_john FROM vw_membresias WHERE membresia_id = 101),
                  'v2 la anterior se ve en gris y apunta a la nueva');
SELECT pg_temp.ok((SELECT monto_esperado = 63.33 AND monto_pagado = 63.33 FROM vw_membresias WHERE membresia_id = :m_john),
                  'v2 lo pagado cuadra con lo esperado');
SELECT pg_temp.ok((SELECT total_transferencia = 240.00 + 63.33 FROM fn_cierre_caja()), 'v2 la diferencia entra al cierre de caja');
SELECT pg_temp.espera_error($$SELECT fn_registrar_pago(101, 2, 5, 'efectivo')$$, 'SF004', 'v2 sin pagos sobre una membresía reemplazada');
SELECT pg_temp.espera_error(format($$SELECT fn_mejorar_membresia(%s, 1, 2, 'efectivo')$$, :m_john), 'SF004',
                            'v2 no se permite bajar de plan (Trimestral → Mensual)');
SELECT pg_temp.espera_error($$SELECT fn_mejorar_membresia(101, (SELECT id FROM planes WHERE nombre='Anual'), 2, 'efectivo')$$,
                            'SF004', 'v2 una membresía reemplazada no se vuelve a mejorar');
-- Renovar después de la mejora sigue la regla RN-02 sobre la membresía nueva.
SELECT fn_asignar_membresia(3, 1, 2, 'efectivo') AS m_ren \gset
SELECT pg_temp.ok((SELECT fecha_inicio = fn_hoy() + 90 FROM membresias WHERE id = :m_ren), 'v2 renovación posterior inicia tras el plan mejorado');

-- v2.2 · Cuentas: solo el admin crea personal; autorregistro solo de clientes ------------------
SELECT set_config('starfit.usuario_id', '2', true);     -- opera el encargado
SELECT pg_temp.espera_error($$INSERT INTO usuarios (rol_id, nombre, email, password)
                              VALUES ((SELECT id FROM roles WHERE nombre='encargado'), 'Nuevo', 'nuevo@starfit.ec', '$2y$12$' || repeat('f', 53))$$,
                            'SF003', 'v2.2 un encargado no puede crear cuentas de personal');
SELECT pg_temp.espera_error($$INSERT INTO usuarios (rol_id, nombre, email, password)
                              VALUES ((SELECT id FROM roles WHERE nombre='cliente'), 'Cli', 'cli@mail.com', '$2y$12$' || repeat('f', 53))$$,
                            'SF003', 'v2.2 un encargado no crea cuentas de cliente (autorregistro o admin)');
SELECT pg_temp.espera_error($$UPDATE usuarios SET rol_id = (SELECT id FROM roles WHERE nombre='admin') WHERE id = 2$$,
                            'SF003', 'v2.2 un encargado no puede subirse a administrador');
SELECT pg_temp.espera_error($$UPDATE usuarios SET activo = false WHERE id = 5$$, 'SF003', 'v2.2 un encargado no desactiva cuentas');
UPDATE usuarios SET nombre = 'Recepción Turno A' WHERE id = 2;
SELECT pg_temp.ok((SELECT nombre FROM usuarios WHERE id = 2) = 'Recepción Turno A', 'v2.2 cambios de datos propios (no rol/estado) siguen permitidos');
SELECT set_config('starfit.usuario_id', '', true);      -- sin usuario en sesión (página pública)
SELECT pg_temp.espera_error($$INSERT INTO usuarios (rol_id, nombre, email, password)
                              VALUES ((SELECT id FROM roles WHERE nombre='admin'), 'Intruso', 'x@x.com', '$2y$12$' || repeat('f', 53))$$,
                            'SF003', 'v2.2 nadie crea un admin si ya existe uno activo');
SELECT set_config('starfit.usuario_id', '1', true);     -- opera el administrador
INSERT INTO usuarios (rol_id, nombre, email, password)
VALUES ((SELECT id FROM roles WHERE nombre='entrenador'), 'Entrenador', 'coach@starfit.ec', '$2y$12$' || repeat('g', 53));
SELECT pg_temp.ok((SELECT count(*) FROM usuarios WHERE email = 'coach@starfit.ec') = 1, 'v2.2 el administrador crea cuentas de personal');
SELECT id AS u_coach FROM usuarios WHERE email = 'coach@starfit.ec' \gset

-- Autorregistro (desde la página pública: sin usuario en sesión)
SELECT set_config('starfit.usuario_id', '', true);
SELECT fn_autorregistro_cliente(' María ', 'Pérez', make_date(1992, EXTRACT(MONTH FROM fn_hoy())::int, 15),
                                '0995556666', 'Maria.Perez@Mail.com', '$2y$12$' || repeat('h', 53)) AS c_auto \gset
SELECT pg_temp.ok((SELECT c.origen = 'autorregistro' AND c.correo = 'maria.perez@mail.com' AND c.fecha_nac_verificada_en IS NULL
                          AND r.nombre = 'cliente' AND u.email = c.correo
                     FROM clientes c JOIN usuarios u ON u.id = c.usuario_id JOIN roles r ON r.id = u.rol_id
                    WHERE c.id = :c_auto), 'v2.2 autorregistro crea cuenta cliente + ficha sin verificar');
SELECT pg_temp.espera_error($$SELECT fn_autorregistro_cliente('A', 'B', '1990-01-01', '0990000000', 'maria.perez@mail.com', '$2y$12$' || repeat('h', 53))$$,
                            'SF004', 'v2.2 autorregistro con correo de cuenta existente');
SELECT pg_temp.espera_error($$SELECT fn_autorregistro_cliente('A', 'B', '1990-01-01', '0990000000', 'john.smith@mail.com', '$2y$12$' || repeat('h', 53))$$,
                            'SF004', 'v2.2 no se reclama por correo una ficha creada en recepción');
SELECT pg_temp.espera_error($$SELECT fn_autorregistro_cliente('A', 'B', '1990-01-01', '0990000000', 'nuevo2@mail.com', 'clave123')$$,
                            '23514', 'v2.2 autorregistro exige contraseña hasheada');
SELECT pg_temp.espera_error(format($$SELECT fn_autorregistro_cliente('A', 'B', %L, '0990000000', 'nuevo3@mail.com', '$2y$12$' || repeat('h', 53))$$, fn_hoy() + 1),
                            'SF004', 'v2.2 autorregistro con fecha futura');
SELECT pg_temp.espera_error($$SELECT fn_autorregistro_cliente('A', 'B', '1990-01-01', '0990000000', '', '$2y$12$' || repeat('h', 53))$$,
                            'SF004', 'v2.2 autorregistro exige correo');
SELECT pg_temp.ok(NOT EXISTS (SELECT 1 FROM usuarios WHERE email IN ('nuevo2@mail.com', 'nuevo3@mail.com')),
                  'v2.2 un autorregistro fallido no deja cuenta suelta');
SELECT pg_temp.ok(fn__usuario_sesion() IS NULL AND coalesce(current_setting('starfit.autorregistro', true), 'off') = 'off',
                  'v2.2 el permiso de autorregistro no queda activo después');
SELECT pg_temp.espera_error($$INSERT INTO usuarios (rol_id, nombre, email, password)
                              VALUES ((SELECT id FROM roles WHERE nombre='encargado'), 'Falso', 'f@f.com', '$2y$12$' || repeat('f', 53))$$,
                            'SF003', 'v2.2 sin sesión no se crean cuentas de personal');

-- Verificación en recepción y regalo de cumpleaños
SELECT set_config('starfit.usuario_id', '2', true);
SELECT pg_temp.ok((SELECT fecha_nac_verificada FROM vw_clientes_estado WHERE cliente_id = 1)
                  AND (SELECT origen = 'recepcion' FROM clientes WHERE id = 1), 'v2.2 la ficha creada en recepción nace verificada');
SELECT pg_temp.ok((SELECT NOT apto_regalo AND NOT fecha_verificada FROM vw_cumpleanos_mes WHERE cliente_id = :c_auto),
                  'v2.2 autorregistrada sin verificar: aparece en cumpleaños pero no es apta para regalo');
SELECT pg_temp.espera_error(format($$UPDATE clientes SET fecha_nac_verificada_en = now(), fecha_nac_verificada_por = 2 WHERE id = %s$$, :c_auto),
                            '42501', 'v2.2 la app no marca verificada editando la tabla');
SELECT pg_temp.espera_error(format($$SELECT fn_verificar_fecha_nacimiento(%s, (SELECT usuario_id FROM clientes WHERE id = %s))$$, :c_auto, :c_auto),
                            'SF003', 'v2.2 el cliente no se verifica a sí mismo');
SELECT fn_verificar_fecha_nacimiento(:c_auto, 2);
SELECT pg_temp.ok((SELECT apto_regalo AND fecha_verificada FROM vw_cumpleanos_mes WHERE cliente_id = :c_auto),
                  'v2.2 verificada en recepción: apta para regalo');
SELECT pg_temp.espera_error(format($$SELECT fn_verificar_fecha_nacimiento(%s, 2)$$, :c_auto), 'SF004', 'v2.2 no se verifica dos veces');

-- Trámite exonerado (error del gimnasio): aprobado sin cobro, no entra a caja.
SELECT fn_solicitar_cambio_fecha_nacimiento(:c_auto, 2, make_date(1992, EXTRACT(MONTH FROM fn_hoy())::int, 16),
                                            'Recepción verificó mal: documento dice día 16') AS s3 \gset
SELECT pg_temp.ok((SELECT NOT apto_regalo FROM vw_cumpleanos_mes WHERE cliente_id = :c_auto),
                  'v2.2 con trámite abierto no es apta para regalo');
SELECT pg_temp.espera_error(format($$SELECT fn_revisar_cambio_fecha_nacimiento(%s, 1, true, NULL, true)$$, :s3), 'SF004',
                            'v2.2 exonerar exige observación');
SELECT pg_temp.espera_error(format($$SELECT fn_revisar_cambio_fecha_nacimiento(%s, 1, false, 'No procede', true)$$, :s3), 'SF004',
                            'v2.2 no se exonera un rechazo');
SELECT fn_revisar_cambio_fecha_nacimiento(:s3, 1, true, 'Error del gimnasio al verificar', true);
SELECT (SELECT total_dia FROM fn_cierre_caja()) AS caja_antes2 \gset
SELECT fn_aplicar_cambio_fecha_nacimiento(:s3, 2);
SELECT pg_temp.ok((SELECT estado = 'aplicada' AND exonerada AND metodo_pago IS NULL FROM solicitudes_fecha_nacimiento WHERE id = :s3)
                  AND (SELECT total_dia = :caja_antes2 FROM fn_cierre_caja()), 'v2.2 trámite exonerado: sin cobro y sin movimiento de caja');
SELECT pg_temp.ok((SELECT fecha_nac_verificada_por = 1 AND apto_regalo FROM clientes c JOIN vw_cumpleanos_mes v ON v.cliente_id = c.id
                    WHERE c.id = :c_auto), 'v2.2 la fecha aplicada queda verificada por el admin que aprobó');
SELECT set_config('starfit.usuario_id', '1', true);

-- v2.3 · Rol entrenador ------------------------------------------------------------------
INSERT INTO rutinas (cliente_id, usuario_id, nombre, semana_inicio, duracion_semanas)
VALUES (2, :u_coach, 'Resistencia', date_trunc('week', fn_hoy())::date, 6);
SELECT pg_temp.ok((SELECT count(*) FROM rutinas WHERE usuario_id = :u_coach) = 1, 'v2.3 el entrenador crea rutinas');
SELECT pg_temp.espera_error(format($$SELECT fn_registrar_venta(%s, 'efectivo', '[{"producto_id":1,"cantidad":1}]')$$, :u_coach),
                            'SF003', 'v2.3 el entrenador no vende');
SELECT pg_temp.espera_error(format($$SELECT fn_asignar_membresia(1, 1, %s, 'efectivo')$$, :u_coach), 'SF003', 'v2.3 el entrenador no cobra membresías');
SELECT pg_temp.espera_error(format($$SELECT fn_ajustar_stock(1, 5, %s, 'Ingreso de mercadería')$$, :u_coach), 'SF003', 'v2.3 el entrenador no mueve inventario');
SELECT pg_temp.espera_error(format($$SELECT fn_verificar_fecha_nacimiento(1, %s)$$, :u_coach), 'SF003', 'v2.3 el entrenador no verifica fechas');
SELECT pg_temp.espera_error(format($$SELECT fn_abrir_turno(%s)$$, :u_coach), 'SF003', 'v2.3 el entrenador no maneja la caja');

-- v2.3 · Cierre de caja por turno ------------------------------------------------------------
SELECT pg_temp.espera_error($$SELECT fn_abrir_turno(2)$$, 'SF004', 'v2.3 solo un turno abierto a la vez');
SELECT 20.00 + coalesce((SELECT sum(monto) FROM pagos_membresia WHERE turno_id = :turno1 AND metodo_pago = 'efectivo'), 0)
             + coalesce((SELECT sum(total) FROM ventas WHERE turno_id = :turno1 AND metodo_pago = 'efectivo'), 0)
             + coalesce((SELECT sum(tarifa) FROM solicitudes_fecha_nacimiento WHERE turno_id = :turno1 AND metodo_pago = 'efectivo'), 0)
       AS esperado1 \gset
SELECT pg_temp.ok((SELECT efectivo_esperado = :esperado1 AND num_movimientos > 0 AND tramites_efectivo = 1.00
                     FROM fn_resumen_turno(:turno1)), 'v2.3 resumen del turno: fondo + efectivo cobrado (membresías, productos, trámites)');
SELECT pg_temp.ok((SELECT count(*) FROM pagos_membresia WHERE turno_id IS NULL AND fecha_pago >= now() - interval '1 hour') = 0,
                  'v2.3 todo cobro del turno queda asignado al turno');
SELECT pg_temp.espera_error(format($$SELECT fn_cerrar_turno(%s, %s, 10)$$, :turno1, :u_coach), 'SF003', 'v2.3 el entrenador no cierra caja');
SELECT pg_temp.espera_error(format($$SELECT fn_cerrar_turno(%s, 2, %s)$$, :turno1, :esperado1 - 1.50), 'SF004',
                            'v2.3 si no cuadra, el cierre exige explicar la diferencia');
SELECT pg_temp.espera_error($$UPDATE turnos_caja SET estado = 'cerrado'$$, '42501', 'v2.3 la app no cierra turnos editando la tabla');
SELECT pg_temp.ok(fn_cerrar_turno(:turno1, 2, :esperado1 - 1.50, 'Se dio cambio de más a un cliente') = -1.50,
                  'v2.3 cierre con faltante de 1,50 registrado');
SELECT pg_temp.ok((SELECT resultado = 'faltante' AND efectivo_contado = :esperado1 - 1.50 AND cerrado_por = 'Recepción Turno A'
                     FROM vw_turnos_caja WHERE turno_id = :turno1), 'v2.3 la vista muestra el faltante y quién cerró');
SELECT pg_temp.espera_error($$SELECT fn_registrar_venta(2, 'efectivo', '[{"producto_id":1,"cantidad":1}]')$$, 'SF005',
                            'v2.3 con el turno cerrado no se cobra');
SELECT pg_temp.espera_error(format($$SELECT fn_cerrar_turno(%s, 2, 0)$$, :turno1), 'SF004', 'v2.3 un turno no se cierra dos veces');
SELECT pg_temp.espera_error(format($$SELECT fn_revisar_turno(%s, 2)$$, :turno1), 'SF003', 'v2.3 el encargado no revisa turnos');
SELECT pg_temp.espera_error(format($$SELECT fn_revisar_turno(%s, 1)$$, :turno1), 'SF004', 'v2.3 revisar un faltante exige observación');
SELECT fn_revisar_turno(:turno1, 1, 'Se descontará al encargado según política');
SELECT pg_temp.ok((SELECT estado = 'revisado' FROM turnos_caja WHERE id = :turno1), 'v2.3 el administrador revisa el turno');
-- Turno de la tarde atendido por el dueño con su cuenta de administrador: otro admin debe revisarlo.
SELECT fn_abrir_turno(1, 15.00) AS turno2 \gset
SELECT fn_registrar_venta(1, 'efectivo', '[{"producto_id":1,"cantidad":2}]') AS v_tarde \gset
SELECT pg_temp.ok((SELECT turno_id = :turno2 FROM ventas WHERE id = :v_tarde), 'v2.3 la venta de la tarde queda en el turno 2');
SELECT pg_temp.ok(fn_cerrar_turno(:turno2, 1, 16.50) = 0, 'v2.3 turno que cuadra: 15,00 + 1,50');
SELECT pg_temp.espera_error(format($$SELECT fn_revisar_turno(%s, 1)$$, :turno2), 'SF003', 'v2.3 quien cerró no revisa su propio turno');
SELECT fn_revisar_turno(:turno2, 5);
SELECT pg_temp.ok((SELECT resultado = 'cuadra' AND revisado_por = 'Dueño 2' FROM vw_turnos_caja WHERE turno_id = :turno2),
                  'v2.3 otro administrador revisa el turno que cuadra');
SELECT pg_temp.espera_error($$DELETE FROM turnos_caja$$, '42501', 'v2.3 los turnos no se borran');

-- v2.4 · Asistencia diaria, zonas húmedas y aforo -------------------------------------------
SELECT pg_temp.espera_error($$SELECT fn_registrar_entrada(2, 2)$$, 'SF004', 'v2.4 sin membresía vigente no se registra el ingreso');
SELECT pg_temp.espera_error(format($$SELECT fn_registrar_entrada(1, %s)$$, :u_coach), 'SF003', 'v2.4 el entrenador no registra asistencia');
SELECT pg_temp.espera_error($$SELECT fn_registrar_entrada(1, 2, 'piscina')$$, 'SF004', 'v2.4 área no válida');
SELECT fn_registrar_entrada(1, 2) AS a1 \gset
SELECT pg_temp.ok((SELECT area = 'general' AND fecha = fn_hoy() AND salida_en IS NULL
                          AND membresia_id = (SELECT id FROM membresias WHERE cliente_id = 1 AND fn_hoy() BETWEEN fecha_inicio AND fecha_fin)
                     FROM asistencias WHERE id = :a1), 'v2.4 ingreso registrado con la membresía vigente de hoy');
SELECT pg_temp.espera_error($$SELECT fn_registrar_entrada(1, 2)$$, 'SF004', 'v2.4 no hay dos ingresos abiertos en la misma área');
SELECT pg_temp.ok((SELECT dentro FROM vw_asistencia_hoy WHERE asistencia_id = :a1), 'v2.4 la vista del día muestra al cliente dentro');
-- Zonas húmedas: solo el día designado (se simula cambiando el parámetro).
UPDATE parametros SET valor = (EXTRACT(ISODOW FROM fn_hoy())::int % 7) + 1 WHERE clave = 'dia_zonas_humedas';
SELECT pg_temp.espera_error($$SELECT fn_registrar_entrada(1, 2, 'zonas_humedas')$$, 'SF004', 'v2.4 zonas húmedas cerradas fuera del día designado');
UPDATE parametros SET valor = EXTRACT(ISODOW FROM fn_hoy())::int WHERE clave = 'dia_zonas_humedas';
SELECT fn_registrar_entrada(1, 2, 'zonas_humedas') AS a2 \gset
SELECT pg_temp.ok((SELECT area = 'zonas_humedas' FROM asistencias WHERE id = :a2), 'v2.4 el día designado cualquier cliente vigente entra a zonas húmedas');
-- Aforo
UPDATE parametros SET valor = 1 WHERE clave = 'aforo_general';
SELECT pg_temp.ok((SELECT personas_dentro = 1 AND aforo_maximo = 1 AND disponible = 0 FROM fn_aforo_actual() WHERE area = 'general'),
                  'v2.4 aforo actual: 1 de 1');
SELECT pg_temp.espera_error($$SELECT fn_registrar_entrada(3, 2)$$, 'SF004', 'v2.4 aforo completo impide el ingreso');
SELECT fn_registrar_salida(:a1, 2);
SELECT pg_temp.ok((SELECT salida_en IS NOT NULL AND NOT salida_automatica AND salida_registrada_por = 2 FROM asistencias WHERE id = :a1),
                  'v2.4 salida registrada');
SELECT pg_temp.espera_error(format($$SELECT fn_registrar_salida(%s, 2)$$, :a1), 'SF004', 'v2.4 una salida no se registra dos veces');
SELECT fn_registrar_entrada(3, 2) AS a3 \gset
SELECT pg_temp.ok(:a3 > 0, 'v2.4 al liberarse un cupo el siguiente cliente entra');
UPDATE parametros SET valor = 0 WHERE clave = 'aforo_general';
SELECT pg_temp.espera_error(format($$UPDATE asistencias SET salida_en = now() WHERE id = %s$$, :a3), '42501', 'v2.4 la app no edita asistencias directamente');
SELECT pg_temp.espera_error($$DELETE FROM asistencias$$, '42501', 'v2.4 las asistencias no se borran');
SELECT pg_temp.ok((SELECT count(*) FROM fn_portal_mis_asistencias(3)) = 2 AND (SELECT count(*) FROM fn_portal_mis_asistencias(4)) = 0,
                  'v2.4 portal: cada cliente ve solo sus asistencias');
SELECT pg_temp.ok((SELECT ingresos = 2 AND clientes_distintos = 2 FROM vw_asistencia_diaria WHERE fecha = fn_hoy() AND area = 'general'),
                  'v2.4 resumen diario de asistencia');
-- Cierre automático de ingresos olvidados de días anteriores (se simula un ingreso de ayer).
RESET ROLE;
SET LOCAL session_replication_role = replica;
INSERT INTO starfit.asistencias (cliente_id, membresia_id, area, fecha, entrada_en, registrado_por)
VALUES (1, (SELECT id FROM starfit.membresias WHERE cliente_id = 1 ORDER BY fecha_inicio LIMIT 1), 'general', fn_hoy() - 1, now() - interval '1 day', 2);
SET LOCAL session_replication_role = origin;
SELECT pg_temp.espera_error($$UPDATE starfit.asistencias SET area = 'zonas_humedas'$$, 'SF002', 'v2.4 ni el dueño edita la asistencia (trigger)');
SET LOCAL ROLE starfit_app;
SELECT pg_temp.ok(fn_cerrar_asistencias_pendientes() = 1 AND fn_cerrar_asistencias_pendientes() = 0,
                  'v2.4 el cierre automático de ingresos de días anteriores es idempotente');
SELECT pg_temp.ok((SELECT count(*) FROM asistencias WHERE fecha = fn_hoy() AND salida_en IS NULL) = 2,
                  'v2.4 el cierre automático no toca los ingresos de hoy');

-- v2.5 · Imágenes en Cloudinary ----------------------------------------------------------------
\set img1 'https://res.cloudinary.com/starfit/image/upload/v1733500000/starfit/productos/proteina-1.webp'
\set img2 'https://res.cloudinary.com/starfit/image/upload/v1733500100/starfit/productos/proteina-2.webp'
UPDATE productos SET imagen_public_id = 'starfit/productos/proteina-1', imagen_url = :'img1' WHERE id = 1;
SELECT pg_temp.ok((SELECT imagen_url = :'img1' FROM vw_productos_stock WHERE producto_id = 1), 'v2.5 foto del producto guardada y visible en el inventario');
SELECT pg_temp.ok((SELECT count(*) FROM imagenes_por_eliminar) = 0, 'v2.5 la primera foto no encola nada');
SELECT pg_temp.espera_error($$UPDATE productos SET imagen_public_id = 'starfit/productos/sin-url' WHERE id = 1$$, '23514',
                            'v2.5 identificador y URL van siempre juntos');
SELECT pg_temp.espera_error($$UPDATE productos SET imagen_public_id = 'starfit/productos/x', imagen_url = 'http://otro-sitio.com/x.jpg' WHERE id = 1$$,
                            '23514', 'v2.5 solo se aceptan URL https de Cloudinary');
SELECT pg_temp.espera_error($$UPDATE productos SET imagen_public_id = 'starfit/planes/x',
                              imagen_url = 'https://res.cloudinary.com/starfit/image/upload/v1/starfit/planes/x.jpg' WHERE id = 1$$,
                            '23514', 'v2.5 la foto de un producto debe estar en la carpeta starfit/productos');
SELECT pg_temp.espera_error($$UPDATE productos SET imagen_public_id = 'starfit/productos/otra',
                              imagen_url = 'https://res.cloudinary.com/starfit/image/upload/v1/starfit/productos/distinta.jpg' WHERE id = 1$$,
                            '23514', 'v2.5 la URL debe corresponder al identificador');
-- Reemplazo: la foto anterior queda en cola para borrarla en Cloudinary.
UPDATE productos SET imagen_public_id = 'starfit/productos/proteina-2', imagen_url = :'img2' WHERE id = 1;
SELECT pg_temp.ok((SELECT count(*) = 1 AND min(public_id) = 'starfit/productos/proteina-1' AND min(tabla) = 'productos'
                     FROM imagenes_por_eliminar WHERE eliminada_en IS NULL), 'v2.5 al reemplazar, la foto anterior se encola para borrar');
UPDATE productos SET nombre = nombre || ' ' WHERE id = 1;
UPDATE productos SET nombre = btrim(nombre) WHERE id = 1;
SELECT pg_temp.ok((SELECT count(*) FROM imagenes_por_eliminar) = 1, 'v2.5 editar otros datos no encola la foto');
SELECT pg_temp.ok((SELECT count(*) FROM auditoria WHERE tabla = 'productos' AND registro_id = '1'
                          AND datos_antes ->> 'imagen_public_id' = 'starfit/productos/proteina-1'
                          AND datos_despues ->> 'imagen_public_id' = 'starfit/productos/proteina-2') = 1,
                  'v2.5 el cambio de foto queda en la auditoría');
SELECT pg_temp.espera_error($$UPDATE productos SET imagen_public_id = 'starfit/productos/proteina-2', imagen_url = 'https://res.cloudinary.com/starfit/image/upload/v1/starfit/productos/proteina-2.webp'
                              WHERE id = (SELECT max(id) FROM productos WHERE id <> 1)$$,
                            '23505', 'v2.5 dos productos no comparten la misma imagen');
-- Quitar la foto también encola la anterior.
UPDATE productos SET imagen_public_id = NULL, imagen_url = NULL WHERE id = 1;
SELECT pg_temp.ok((SELECT count(*) FROM imagenes_por_eliminar WHERE eliminada_en IS NULL) = 2, 'v2.5 al quitar la foto también se encola');
-- El comando imagenes:limpiar marca el resultado; la app no puede encolar ni borrar de la cola.
UPDATE imagenes_por_eliminar SET eliminada_en = now(), intentos = intentos + 1 WHERE public_id = 'starfit/productos/proteina-1';
SELECT pg_temp.ok((SELECT count(*) FROM imagenes_por_eliminar WHERE eliminada_en IS NULL) = 1, 'v2.5 la limpieza marca las imágenes ya borradas');
SELECT pg_temp.espera_error($$INSERT INTO imagenes_por_eliminar (public_id, tabla, registro_id) VALUES ('starfit/planes/x', 'planes', 1)$$,
                            '42501', 'v2.5 la app no encola imágenes a mano');
SELECT pg_temp.espera_error($$UPDATE imagenes_por_eliminar SET public_id = 'otra'$$, '42501', 'v2.5 la app no cambia qué imagen se borra');
SELECT pg_temp.espera_error($$DELETE FROM imagenes_por_eliminar$$, '42501', 'v2.5 la cola no se borra');
SELECT pg_temp.espera_error($$UPDATE productos SET stock = 999 WHERE id = 1$$, '42501', 'v2.5 el permiso de foto no abre el stock');
-- Planes y promociones (página pública)
UPDATE planes SET imagen_public_id = 'starfit/planes/mensual',
                  imagen_url = 'https://res.cloudinary.com/starfit/image/upload/v1/starfit/planes/mensual.jpg' WHERE nombre = 'Mensual';
SELECT pg_temp.ok((SELECT imagen_url LIKE '%/starfit/planes/mensual.jpg' FROM vw_planes_publicos WHERE nombre = 'Mensual'),
                  'v2.5 la página pública muestra la imagen del plan');
UPDATE promociones SET imagen_public_id = 'starfit/promociones/navidad',
                       imagen_url = 'https://res.cloudinary.com/starfit/image/upload/v1/starfit/promociones/navidad.png' WHERE titulo = 'Navidad';
SELECT pg_temp.ok((SELECT imagen_public_id = 'starfit/promociones/navidad' FROM vw_promociones_vigentes WHERE titulo = 'Navidad'),
                  'v2.5 la promoción vigente muestra su imagen');
SELECT pg_temp.espera_error($$UPDATE promociones SET imagen_public_id = 'starfit/productos/navidad',
                              imagen_url = 'https://res.cloudinary.com/starfit/image/upload/v1/starfit/productos/navidad.png' WHERE titulo = 'Navidad'$$,
                            '23514', 'v2.5 la imagen de una promoción debe estar en su carpeta');
UPDATE planes SET imagen_public_id = NULL, imagen_url = NULL WHERE nombre = 'Mensual';
SELECT pg_temp.ok((SELECT count(*) FROM imagenes_por_eliminar WHERE tabla = 'planes' AND public_id = 'starfit/planes/mensual') = 1,
                  'v2.5 quitar la imagen de un plan la encola para borrar');

-- Acceso desde la API de Supabase ------------------------------------------------------
RESET ROLE;
SET LOCAL ROLE anon;
SELECT pg_temp.espera_error($$SELECT * FROM starfit.clientes$$, '42501', 'anon sin acceso al esquema starfit');
RESET ROLE;

\echo '======================  TODAS LAS PRUEBAS PASARON  ======================'
ROLLBACK;
