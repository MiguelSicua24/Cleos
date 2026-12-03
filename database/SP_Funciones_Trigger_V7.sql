-- =====================================================================
-- CLEOS - Centro Comercial Digital
-- ARCHIVO 2 de 3: SP_Funciones_Trigger_V7.sql
-- Contiene: 6 funciones, 25 triggers, 3 vistas, 9 procedimientos almacenados
--           y las pruebas de ejecución de cada uno (sección 5).
-- Requiere: ScriptCleos_V7.sql (tablas y datos de prueba, que ya vienen en ese archivo).
--           Las pruebas (sección 5) usan esos datos y la Parte 3 los modifica.
-- Es re-ejecutable (DROP ... IF EXISTS / CREATE OR REPLACE VIEW).
-- Orden interno: funciones -> triggers -> vistas -> procedimientos -> pruebas.
--
-- CAMBIOS v7 (frente a SP_Funciones_Trigger anterior):
--  * Función nueva fn_enlace_ya_sincronizado (RF-40); fn_total_pedido valida su modo.
--  * Trigger nuevo trg_variante_stock_inicial_cero (cierra el hueco del INSERT con stock a mano).
--  * Vistas: v_catalogo_publico (+ciudad, etiquetas, imagen_principal), v_pedidos_resumen
--    (+id_cliente, id_local, id_emprendedor) y v_inventario_critico (+ids de tienda/producto/dueño).
--  * SP nuevos: sp_cancelar_pedido, sp_ajustar_stock, sp_registrar_importacion, sp_registrar_auditoria.
--  * SP corregidos: sp_agregar_item_pedido (FIRMA NUEVA: valida al cliente), sp_responder_cotizacion
--    (p_acepta NULL ya no rechaza), sp_cotizar_pedido (valida plazo; avisa a ambas partes),
--    sp_registrar_usuario (exige hash Bcrypt).
--  * Comentario obsoleto eliminado: V6 ya no trae funciones ni triggers; viven solo aquí.
-- =====================================================================
USE `cleos`;

-- #####################################################################
-- 1. FUNCIONES (6)
-- #####################################################################
DELIMITER $$


DROP FUNCTION IF EXISTS `fn_usuario_tiene_rol`$$
CREATE FUNCTION `fn_usuario_tiene_rol`(p_id_usuario INT, p_rol VARCHAR(50))
RETURNS TINYINT(1)
READS SQL DATA
BEGIN
  RETURN EXISTS (
    SELECT 1
      FROM usuario u
      JOIN usuario_rol ur ON ur.id_usuario = u.id_usuario
      JOIN rol r          ON r.id_rol = ur.id_rol
     WHERE u.id_usuario = p_id_usuario AND u.estado = 'ACTIVO'
       AND r.nombre = p_rol AND r.estado = 'ACTIVO');
END$$

-- RBAC (RNF-13): ¿el usuario ACTIVO tiene el permiso a través de algún rol ACTIVO?
DROP FUNCTION IF EXISTS `fn_usuario_tiene_permiso`$$
CREATE FUNCTION `fn_usuario_tiene_permiso`(p_id_usuario INT, p_permiso VARCHAR(50))
RETURNS TINYINT(1)
READS SQL DATA
BEGIN
  RETURN EXISTS (
    SELECT 1
      FROM usuario u
      JOIN usuario_rol ur  ON ur.id_usuario = u.id_usuario
      JOIN rol r           ON r.id_rol = ur.id_rol
      JOIN rol_permiso rp  ON rp.id_rol = r.id_rol
      JOIN permiso p       ON p.id_permiso = rp.id_permiso
     WHERE u.id_usuario = p_id_usuario AND u.estado = 'ACTIVO'
       AND r.estado = 'ACTIVO' AND p.estado = 'ACTIVO'
       AND p.nombre = p_permiso);
END$$

-- fn_total_pedido: valor de un pedido. Modo 'SOLICITADO' usa lo que pidió el cliente;
-- modo 'COTIZADO' usa lo que el emprendedor puede entregar (RF-32). Total derivado (no se almacena).
DROP FUNCTION IF EXISTS `fn_total_pedido`$$
CREATE FUNCTION `fn_total_pedido`(p_id_pedido INT, p_modo VARCHAR(10))
RETURNS DECIMAL(12,2)
READS SQL DATA
BEGIN
  DECLARE v_total DECIMAL(12,2);
  IF p_modo IS NULL OR p_modo NOT IN ('SOLICITADO','COTIZADO') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'p_modo debe ser SOLICITADO o COTIZADO';
  END IF;
  SELECT SUM(precio_unitario * IF(p_modo = 'COTIZADO', IFNULL(cantidad_cotizada, 0), cantidad_solicitada))
    INTO v_total
    FROM detalle_pedido
   WHERE id_pedido = p_id_pedido;
  RETURN IFNULL(v_total, 0);
END$$

-- fn_estado_stock: clasifica la existencia de una variante (RF-28, RF-29).
DROP FUNCTION IF EXISTS `fn_estado_stock`$$
CREATE FUNCTION `fn_estado_stock`(p_id_variante INT)
RETURNS VARCHAR(12)
READS SQL DATA
BEGIN
  DECLARE v_stock  INT;
  DECLARE v_minimo INT;
  SELECT stock_actual, stock_minimo INTO v_stock, v_minimo
    FROM variante WHERE id_variante = p_id_variante;
  IF v_stock IS NULL THEN RETURN NULL; END IF;
  IF v_stock = 0 THEN RETURN 'AGOTADO'; END IF;
  IF v_stock <= v_minimo THEN RETURN 'BAJO'; END IF;
  RETURN 'DISPONIBLE';
END$$

-- fn_ventas_local: total vendido por una tienda = pedidos CONFIRMADOS (lo cotizado).
DROP FUNCTION IF EXISTS `fn_ventas_local`$$
CREATE FUNCTION `fn_ventas_local`(p_id_local INT)
RETURNS DECIMAL(14,2)
READS SQL DATA
BEGIN
  DECLARE v_total DECIMAL(14,2);
  SELECT SUM(d.precio_unitario * IFNULL(d.cantidad_cotizada, 0)) INTO v_total
    FROM pedido p JOIN detalle_pedido d ON d.id_pedido = p.id_pedido
   WHERE p.id_local = p_id_local AND p.estado = 'CONFIRMADO';
  RETURN IFNULL(v_total, 0);
END$$

-- fn_enlace_ya_sincronizado (RF-40): 1 si la tienda ya tiene ese enlace EXITOSO o EN_PROCESO.
-- Ignora espacios y la "/" final. Los intentos DUPLICADA/FALLIDA no cuentan como sincronización previa.
DROP FUNCTION IF EXISTS `fn_enlace_ya_sincronizado`$$
CREATE FUNCTION `fn_enlace_ya_sincronizado`(p_id_local INT, p_url VARCHAR(500))
RETURNS TINYINT(1)
READS SQL DATA
BEGIN
  DECLARE v_url VARCHAR(500);
  SET v_url = TRIM(TRAILING '/' FROM TRIM(IFNULL(p_url, '')));
  RETURN EXISTS (
    SELECT 1
      FROM importacion_catalogo
     WHERE id_local = p_id_local
       AND estado IN ('EXITOSA','EN_PROCESO')
       AND url_red_social IN (v_url, CONCAT(v_url, '/')));
END$$

DELIMITER ;

-- #####################################################################
-- 2. TRIGGERS (25: 23 de integridad y 2 de auditoría de permisos)
-- #####################################################################
DELIMITER $$

-- ---------- categoria ----------
DROP TRIGGER IF EXISTS `trg_categoria_valida_admin_ins`$$
CREATE TRIGGER `trg_categoria_valida_admin_ins` BEFORE INSERT ON `categoria`
FOR EACH ROW
BEGIN
  IF NOT fn_usuario_tiene_permiso(NEW.id_administrador, 'CATEGORIA_GESTIONAR') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El usuario no tiene el permiso CATEGORIA_GESTIONAR';
  END IF;
END$$

DROP TRIGGER IF EXISTS `trg_categoria_no_autopadre`$$
CREATE TRIGGER `trg_categoria_no_autopadre` BEFORE UPDATE ON `categoria`
FOR EACH ROW
BEGIN
  DECLARE v_actual INT;
  DECLARE v_pasos  INT DEFAULT 0;

  IF NEW.id_administrador <> OLD.id_administrador
     AND NOT fn_usuario_tiene_permiso(NEW.id_administrador, 'CATEGORIA_GESTIONAR') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El usuario no tiene el permiso CATEGORIA_GESTIONAR';
  END IF;

  IF NEW.id_categoria_padre IS NOT NULL
     AND NOT (NEW.id_categoria_padre <=> OLD.id_categoria_padre) THEN
    SET v_actual = NEW.id_categoria_padre;
    WHILE v_actual IS NOT NULL AND v_pasos < 50 DO
      IF v_actual = NEW.id_categoria THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Ciclo en el arbol de categorias: una categoria no puede ser su propio ancestro';
      END IF;
      SELECT id_categoria_padre INTO v_actual FROM categoria WHERE id_categoria = v_actual;
      SET v_pasos = v_pasos + 1;
    END WHILE;
  END IF;
END$$

-- ---------- usuario_rol: no retirar un rol que aún tiene datos asociados ----------
DROP TRIGGER IF EXISTS `trg_usuario_rol_no_retirar_en_uso`$$
CREATE TRIGGER `trg_usuario_rol_no_retirar_en_uso` BEFORE DELETE ON `usuario_rol`
FOR EACH ROW
BEGIN
  DECLARE v_rol VARCHAR(50);
  SELECT nombre INTO v_rol FROM rol WHERE id_rol = OLD.id_rol;
  IF (v_rol = 'EMPRENDEDOR'   AND EXISTS (SELECT 1 FROM local_virtual WHERE id_emprendedor = OLD.id_usuario))
  OR (v_rol = 'ADMINISTRADOR' AND EXISTS (SELECT 1 FROM categoria     WHERE id_administrador = OLD.id_usuario))
  OR (v_rol = 'CLIENTE'       AND EXISTS (SELECT 1 FROM pedido        WHERE id_cliente = OLD.id_usuario)) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No se puede retirar el rol: el usuario tiene registros asociados';
  END IF;
END$$

-- ---------- local_virtual ----------
DROP TRIGGER IF EXISTS `trg_local_valida_emprendedor_ins`$$
CREATE TRIGGER `trg_local_valida_emprendedor_ins` BEFORE INSERT ON `local_virtual`
FOR EACH ROW
BEGIN
  IF NOT fn_usuario_tiene_permiso(NEW.id_emprendedor, 'TIENDA_PERSONALIZAR') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El usuario no tiene el permiso TIENDA_PERSONALIZAR (no es emprendedor)';
  END IF;
END$$

DROP TRIGGER IF EXISTS `trg_local_valida_emprendedor_upd`$$
CREATE TRIGGER `trg_local_valida_emprendedor_upd` BEFORE UPDATE ON `local_virtual`
FOR EACH ROW
BEGIN
  IF NEW.id_emprendedor <> OLD.id_emprendedor
     AND NOT fn_usuario_tiene_permiso(NEW.id_emprendedor, 'TIENDA_PERSONALIZAR') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El usuario no tiene el permiso TIENDA_PERSONALIZAR (no es emprendedor)';
  END IF;
END$$

-- ---------- producto / variante ----------
DROP TRIGGER IF EXISTS `trg_producto_nace_borrador`$$
CREATE TRIGGER `trg_producto_nace_borrador` BEFORE INSERT ON `producto`
FOR EACH ROW
BEGIN
  IF NEW.estado <> 'BORRADOR' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Un producto nuevo debe iniciar en BORRADOR; se activa luego (RF-12)';
  END IF;
END$$

DROP TRIGGER IF EXISTS `trg_producto_valida_upd`$$
CREATE TRIGGER `trg_producto_valida_upd` BEFORE UPDATE ON `producto`
FOR EACH ROW
BEGIN
  IF NEW.id_local <> OLD.id_local THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Un producto no puede cambiar de local';
  END IF;
  IF NEW.estado = 'ACTIVO' AND OLD.estado <> 'ACTIVO' THEN
    IF NOT EXISTS (SELECT 1 FROM variante WHERE id_producto = NEW.id_producto) THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Para activar el producto defina al menos una variante (RF-12)';
    END IF;
    IF NOT EXISTS (SELECT 1 FROM categoria_producto WHERE id_producto = NEW.id_producto) THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Para activar el producto asigne al menos una categoria (RF-12)';
    END IF;
  END IF;
END$$

-- ---------- pedido ----------
DROP TRIGGER IF EXISTS `trg_pedido_valida_cliente_ins`$$
CREATE TRIGGER `trg_pedido_valida_cliente_ins` BEFORE INSERT ON `pedido`
FOR EACH ROW
BEGIN
  DECLARE v_estado_local VARCHAR(20);
  DECLARE v_dueno INT;

  IF NEW.estado <> 'SOLICITADO' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Un pedido nuevo debe iniciar en estado SOLICITADO';
  END IF;
  IF NOT fn_usuario_tiene_permiso(NEW.id_cliente, 'PEDIDO_SOLICITAR') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El usuario no tiene el permiso PEDIDO_SOLICITAR (o no esta ACTIVO)';
  END IF;
  SELECT estado, id_emprendedor INTO v_estado_local, v_dueno FROM local_virtual WHERE id_local = NEW.id_local;
  IF v_estado_local <> 'ACTIVO' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El local no esta ACTIVO y no recibe pedidos';
  END IF;
  IF v_dueno = NEW.id_cliente THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Un emprendedor no puede pedirle a su propio local';
  END IF;
END$$

DROP TRIGGER IF EXISTS `trg_pedido_valida_estado`$$
-- RNF-21 + cotización completa + fechas automáticas + cliente/local inmutables.
CREATE TRIGGER `trg_pedido_valida_estado` BEFORE UPDATE ON `pedido`
FOR EACH ROW
BEGIN
  IF NEW.id_cliente <> OLD.id_cliente OR NEW.id_local <> OLD.id_local THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No se puede cambiar el cliente ni el local de un pedido';
  END IF;

  -- la cotización queda congelada una vez enviada
  IF OLD.estado <> 'SOLICITADO' AND (
        NOT (NEW.plazo_estimado         <=> OLD.plazo_estimado)
     OR NOT (NEW.condiciones_cotizacion <=> OLD.condiciones_cotizacion)
     OR NOT (NEW.fecha_cotizacion       <=> OLD.fecha_cotizacion)) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La cotizacion ya fue enviada y no se puede modificar';
  END IF;

  IF NEW.estado <> OLD.estado THEN
    IF NOT (
         (OLD.estado = 'SOLICITADO' AND NEW.estado IN ('COTIZADO','CANCELADO'))
      OR (OLD.estado = 'COTIZADO'   AND NEW.estado IN ('CONFIRMADO','RECHAZADO','CANCELADO'))
    ) THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Transicion de estado de pedido no permitida (RNF-21)';
    END IF;

    IF NEW.estado = 'COTIZADO' THEN
      IF NEW.plazo_estimado IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Defina el plazo estimado para cotizar (RF-32)';
      END IF;
      IF EXISTS (SELECT 1 FROM detalle_pedido WHERE id_pedido = NEW.id_pedido AND cantidad_cotizada IS NULL) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cada item debe tener cantidad cotizada antes de cotizar (RF-32)';
      END IF;
      IF NOT EXISTS (SELECT 1 FROM detalle_pedido WHERE id_pedido = NEW.id_pedido AND cantidad_cotizada > 0) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La cotizacion debe incluir al menos un item disponible';
      END IF;
      IF NEW.fecha_cotizacion IS NULL THEN SET NEW.fecha_cotizacion = CURRENT_TIMESTAMP; END IF;
    END IF;

    IF NEW.estado = 'CONFIRMADO' AND NEW.fecha_confirmacion IS NULL THEN
      SET NEW.fecha_confirmacion = CURRENT_TIMESTAMP;
    END IF;
    IF NEW.estado IN ('RECHAZADO','CANCELADO') AND NEW.fecha_cierre IS NULL THEN
      SET NEW.fecha_cierre = CURRENT_TIMESTAMP;
    END IF;
  END IF;
END$$

DROP TRIGGER IF EXISTS `trg_pedido_descuenta_stock`$$
-- RF-27: al CONFIRMAR, descuenta automáticamente cantidad_cotizada de cada variante.
-- Si alguna no tiene stock suficiente, falla TODO el UPDATE y el pedido sigue COTIZADO.
CREATE TRIGGER `trg_pedido_descuenta_stock` AFTER UPDATE ON `pedido`
FOR EACH ROW
BEGIN
  IF OLD.estado <> 'CONFIRMADO' AND NEW.estado = 'CONFIRMADO' THEN
    INSERT INTO movimiento_stock (tipo_movimiento, cantidad, motivo, id_variante, id_detalle)
    SELECT 'DESCUENTO_PEDIDO', d.cantidad_cotizada,
           CONCAT('Pedido confirmado #', NEW.id_pedido), d.id_variante, d.id_detalle
      FROM detalle_pedido d
     WHERE d.id_pedido = NEW.id_pedido AND d.cantidad_cotizada > 0;
  END IF;
END$$

-- ---------- detalle_pedido ----------
DROP TRIGGER IF EXISTS `trg_detalle_valida_local`$$
CREATE TRIGGER `trg_detalle_valida_local` BEFORE INSERT ON `detalle_pedido`
FOR EACH ROW
BEGIN
  DECLARE v_local_pedido INT;
  DECLARE v_estado_pedido VARCHAR(20);
  DECLARE v_local_producto INT;
  DECLARE v_estado_producto VARCHAR(20);

  SELECT id_local, estado INTO v_local_pedido, v_estado_pedido FROM pedido WHERE id_pedido = NEW.id_pedido;
  SELECT p.id_local, p.estado INTO v_local_producto, v_estado_producto
    FROM variante v JOIN producto p ON p.id_producto = v.id_producto
   WHERE v.id_variante = NEW.id_variante;

  IF v_estado_pedido <> 'SOLICITADO' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El pedido ya no admite cambios en su detalle';
  END IF;
  IF v_local_pedido <> v_local_producto THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La variante no pertenece al local del pedido';
  END IF;
  IF v_estado_producto <> 'ACTIVO' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El producto no esta ACTIVO (borrador o inactivo)';
  END IF;
  IF NEW.cantidad_cotizada IS NOT NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La cantidad cotizada la define el emprendedor despues de la solicitud (RF-32)';
  END IF;
END$$

DROP TRIGGER IF EXISTS `trg_detalle_bloqueo_upd`$$
CREATE TRIGGER `trg_detalle_bloqueo_upd` BEFORE UPDATE ON `detalle_pedido`
FOR EACH ROW
BEGIN
  DECLARE v_estado_pedido VARCHAR(20);
  IF NEW.id_pedido <> OLD.id_pedido OR NEW.id_variante <> OLD.id_variante THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No se puede cambiar el pedido ni la variante de un detalle';
  END IF;
  IF NEW.cantidad_solicitada <> OLD.cantidad_solicitada THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La cantidad solicitada por el cliente no se modifica';
  END IF;
  SELECT estado INTO v_estado_pedido FROM pedido WHERE id_pedido = OLD.id_pedido;
  IF v_estado_pedido <> 'SOLICITADO' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El pedido ya no admite cambios en su detalle';
  END IF;
END$$

DROP TRIGGER IF EXISTS `trg_detalle_bloqueo_del`$$
CREATE TRIGGER `trg_detalle_bloqueo_del` BEFORE DELETE ON `detalle_pedido`
FOR EACH ROW
BEGIN
  DECLARE v_estado_pedido VARCHAR(20);
  SELECT estado INTO v_estado_pedido FROM pedido WHERE id_pedido = OLD.id_pedido;
  IF v_estado_pedido <> 'SOLICITADO' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El pedido ya no admite cambios en su detalle';
  END IF;
END$$

-- ---------- stock: kardex inmutable + stock_actual sincronizado ----------
DROP TRIGGER IF EXISTS `trg_mov_valida_ins`$$
CREATE TRIGGER `trg_mov_valida_ins` BEFORE INSERT ON `movimiento_stock`
FOR EACH ROW
BEGIN
  DECLARE v_stock INT;
  DECLARE v_var_detalle INT;
  DECLARE v_cotizada INT;
  DECLARE v_estado_pedido VARCHAR(20);

  IF NEW.tipo_movimiento = 'DESCUENTO_PEDIDO' THEN
    SELECT d.id_variante, d.cantidad_cotizada, p.estado
      INTO v_var_detalle, v_cotizada, v_estado_pedido
      FROM detalle_pedido d JOIN pedido p ON p.id_pedido = d.id_pedido
     WHERE d.id_detalle = NEW.id_detalle;
    IF v_estado_pedido <> 'CONFIRMADO' THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Solo se descuenta stock de pedidos CONFIRMADOS (RF-27)';
    END IF;
    IF v_var_detalle <> NEW.id_variante THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El detalle no corresponde a la variante del movimiento';
    END IF;
    IF v_cotizada <> NEW.cantidad THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El descuento debe ser igual a la cantidad cotizada';
    END IF;
  END IF;

  IF NEW.tipo_movimiento IN ('AJUSTE_SALIDA','DESCUENTO_PEDIDO') THEN
    SELECT stock_actual INTO v_stock FROM variante WHERE id_variante = NEW.id_variante FOR UPDATE;
    IF v_stock < NEW.cantidad THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stock insuficiente para el movimiento';
    END IF;
  END IF;
END$$

DROP TRIGGER IF EXISTS `trg_mov_actualiza_stock`$$
CREATE TRIGGER `trg_mov_actualiza_stock` AFTER INSERT ON `movimiento_stock`
FOR EACH ROW
BEGIN
  -- si algo falla, la bandera vuelve a 0 para que la sesión no quede "abierta"
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    SET @cleos_stock_sync = 0;
    RESIGNAL;
  END;
  SET @cleos_stock_sync = 1;
  IF NEW.tipo_movimiento IN ('INICIAL','AJUSTE_ENTRADA') THEN
    UPDATE variante SET stock_actual = stock_actual + NEW.cantidad WHERE id_variante = NEW.id_variante;
  ELSE
    UPDATE variante SET stock_actual = stock_actual - NEW.cantidad WHERE id_variante = NEW.id_variante;
  END IF;
  SET @cleos_stock_sync = 0;
END$$

DROP TRIGGER IF EXISTS `trg_variante_stock_protegido`$$
CREATE TRIGGER `trg_variante_stock_protegido` BEFORE UPDATE ON `variante`
FOR EACH ROW
BEGIN
  IF NEW.id_producto <> OLD.id_producto THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Una variante no puede cambiar de producto';
  END IF;
  IF NEW.stock_actual <> OLD.stock_actual AND IFNULL(@cleos_stock_sync, 0) = 0 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'stock_actual solo cambia insertando un movimiento_stock';
  END IF;
END$$

-- RF-25 / RNF-19: una variante nace con stock 0; el stock inicial entra como movimiento INICIAL.
-- (trg_variante_stock_protegido cubre el UPDATE; este cubre el INSERT, que era un hueco.)
DROP TRIGGER IF EXISTS `trg_variante_stock_inicial_cero`$$
CREATE TRIGGER `trg_variante_stock_inicial_cero` BEFORE INSERT ON `variante`
FOR EACH ROW
BEGIN
  IF NEW.stock_actual <> 0 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Una variante nace con stock 0; registre un movimiento INICIAL (RF-25, RNF-19)';
  END IF;
END$$

DROP TRIGGER IF EXISTS `trg_mov_inmutable_upd`$$
CREATE TRIGGER `trg_mov_inmutable_upd` BEFORE UPDATE ON `movimiento_stock`
FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Los movimientos de stock no se modifican: registre un ajuste';
END$$

DROP TRIGGER IF EXISTS `trg_mov_inmutable_del`$$
CREATE TRIGGER `trg_mov_inmutable_del` BEFORE DELETE ON `movimiento_stock`
FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Los movimientos de stock no se eliminan: registre un ajuste';
END$$

-- ---------- notificacion ----------
DROP TRIGGER IF EXISTS `trg_notif_destinatario_ins`$$
CREATE TRIGGER `trg_notif_destinatario_ins` BEFORE INSERT ON `notificacion`
FOR EACH ROW
BEGIN
  DECLARE v_cliente INT;
  DECLARE v_dueno INT;

  IF NEW.tipo = 'STOCK_BAJO' THEN
    -- RF-28: el aviso de reposición va al dueño del local al que pertenece la variante
    SELECT l.id_emprendedor INTO v_dueno
      FROM variante v
      JOIN producto p       ON p.id_producto = v.id_producto
      JOIN local_virtual l  ON l.id_local = p.id_local
     WHERE v.id_variante = NEW.id_variante;
    IF IFNULL(v_dueno, 0) <> NEW.id_destinatario THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La alerta de stock bajo debe dirigirse al emprendedor dueno de la variante';
    END IF;
  ELSE
    SELECT p.id_cliente, l.id_emprendedor INTO v_cliente, v_dueno
      FROM pedido p JOIN local_virtual l ON l.id_local = p.id_local
     WHERE p.id_pedido = NEW.id_pedido;
    IF NEW.id_destinatario NOT IN (IFNULL(v_cliente, 0), IFNULL(v_dueno, 0)) THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El destinatario debe ser el cliente o el emprendedor del pedido';
    END IF;
  END IF;
END$$

-- ---------- RF-28: alerta automática de stock bajo ----------
-- Se dispara solo al CRUZAR el mínimo hacia abajo (antes estaba por encima, ahora igual o por
-- debajo) y solo si el emprendedor configuró un mínimo > 0; así no genera avisos repetidos.
DROP TRIGGER IF EXISTS `trg_variante_alerta_stock_bajo`$$
CREATE TRIGGER `trg_variante_alerta_stock_bajo` AFTER UPDATE ON `variante`
FOR EACH ROW
BEGIN
  IF NEW.stock_minimo > 0
     AND NEW.stock_actual < OLD.stock_actual
     AND OLD.stock_actual > NEW.stock_minimo
     AND NEW.stock_actual <= NEW.stock_minimo THEN
    INSERT INTO notificacion (tipo, id_variante, id_destinatario)
    SELECT 'STOCK_BAJO', NEW.id_variante, l.id_emprendedor
      FROM producto p JOIN local_virtual l ON l.id_local = p.id_local
     WHERE p.id_producto = NEW.id_producto;
  END IF;
END$$

-- ---------- registro_auditoria (RNF-15): inmutable ----------
DROP TRIGGER IF EXISTS `trg_audit_inmutable_upd`$$
CREATE TRIGGER `trg_audit_inmutable_upd` BEFORE UPDATE ON `registro_auditoria`
FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Los registros de auditoria no se modifican';
END$$

DROP TRIGGER IF EXISTS `trg_audit_inmutable_del`$$
CREATE TRIGGER `trg_audit_inmutable_del` BEFORE DELETE ON `registro_auditoria`
FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Los registros de auditoria no se eliminan';
END$$

-- =====================================================================
-- B. TRIGGERS DE AUDITORÍA (RNF-15) - cambios en los permisos de un rol
-- =====================================================================
DROP TRIGGER IF EXISTS `trg_rol_permiso_audit_ins`$$
CREATE TRIGGER `trg_rol_permiso_audit_ins` AFTER INSERT ON `rol_permiso`
FOR EACH ROW
BEGIN
  INSERT INTO registro_auditoria (tipo_evento, descripcion)
  SELECT 'CAMBIO_PERMISOS',
         CONCAT('Se asignó el permiso ', p.nombre, ' al rol ', r.nombre)
    FROM permiso p JOIN rol r ON r.id_rol = NEW.id_rol
   WHERE p.id_permiso = NEW.id_permiso;
END$$

DROP TRIGGER IF EXISTS `trg_rol_permiso_audit_del`$$
CREATE TRIGGER `trg_rol_permiso_audit_del` AFTER DELETE ON `rol_permiso`
FOR EACH ROW
BEGIN
  INSERT INTO registro_auditoria (tipo_evento, descripcion)
  SELECT 'CAMBIO_PERMISOS',
         CONCAT('Se retiró el permiso ', p.nombre, ' del rol ', r.nombre)
    FROM permiso p JOIN rol r ON r.id_rol = OLD.id_rol
   WHERE p.id_permiso = OLD.id_permiso;
END$$

DELIMITER ;

-- #####################################################################
-- 3. VISTAS (3)
-- #####################################################################
-- =====================================================================
-- D. VISTAS
-- =====================================================================

-- v_catalogo_publico (RF-01, RF-02, RF-03, RF-08): lo que ve el visitante en la vitrina global.
-- Solo productos ACTIVOS de tiendas ACTIVAS; resume precios y existencias por producto.
-- v7: agrega ciudad, etiquetas (búsqueda RF-03) e imagen_principal (la cuadrícula RF-01 la necesita;
-- si el producto solo tiene fotos de variante, toma la primera de ellas).
CREATE OR REPLACE VIEW `v_catalogo_publico` AS
SELECT l.id_local, l.nombre_tienda, l.url_tienda, l.ciudad,
       p.id_producto, p.nombre AS producto, p.marca,
       (SELECT GROUP_CONCAT(c.nombre ORDER BY c.nombre SEPARATOR ', ')
          FROM categoria_producto cp JOIN categoria c ON c.id_categoria = cp.id_categoria
         WHERE cp.id_producto = p.id_producto)               AS categorias,
       (SELECT GROUP_CONCAT(e.nombre ORDER BY e.nombre SEPARATOR ', ')
          FROM producto_etiqueta pe JOIN etiqueta e ON e.id_etiqueta = pe.id_etiqueta
         WHERE pe.id_producto = p.id_producto)               AS etiquetas,
       (SELECT i.url_imagen FROM imagen i
         WHERE i.id_producto = p.id_producto
         ORDER BY (i.id_variante IS NULL) DESC, i.orden
         LIMIT 1)                                            AS imagen_principal,
       MIN(v.precio)       AS precio_desde,
       MAX(v.precio)       AS precio_hasta,
       SUM(v.stock_actual) AS stock_total,
       COUNT(v.id_variante) AS num_variantes
  FROM producto p
  JOIN local_virtual l ON l.id_local = p.id_local
  JOIN variante v      ON v.id_producto = p.id_producto
 WHERE p.estado = 'ACTIVO' AND l.estado = 'ACTIVO'
 GROUP BY l.id_local, l.nombre_tienda, l.url_tienda, l.ciudad, p.id_producto, p.nombre, p.marca;

-- v_pedidos_resumen (RF-31, RF-34, RF-38): tablero de pedidos para ambas partes.
-- v7: expone id_cliente, id_local e id_emprendedor; sin ellos la aplicación no podía filtrar
-- "mis pedidos" (cliente) ni "solicitudes recibidas" (emprendedor) sobre la vista.
CREATE OR REPLACE VIEW `v_pedidos_resumen` AS
SELECT p.id_pedido, p.estado, p.fecha_solicitud, p.fecha_cotizacion, p.fecha_confirmacion, p.fecha_cierre,
       p.id_cliente, p.id_local, l.id_emprendedor,
       l.nombre_tienda, c.nombre AS cliente, c.correo AS correo_cliente,
       COUNT(d.id_detalle)                                                   AS items,
       IFNULL(SUM(d.precio_unitario * d.cantidad_solicitada), 0)             AS total_solicitado,
       IFNULL(SUM(d.precio_unitario * IFNULL(d.cantidad_cotizada, 0)), 0)    AS total_cotizado,
       p.motivo_cierre
  FROM pedido p
  JOIN local_virtual l ON l.id_local   = p.id_local
  JOIN usuario c       ON c.id_usuario = p.id_cliente
  LEFT JOIN detalle_pedido d ON d.id_pedido = p.id_pedido
 GROUP BY p.id_pedido, p.estado, p.fecha_solicitud, p.fecha_cotizacion, p.fecha_confirmacion,
          p.fecha_cierre, p.id_cliente, p.id_local, l.id_emprendedor,
          l.nombre_tienda, c.nombre, c.correo, p.motivo_cierre;

-- v_inventario_critico (RF-28, RF-29): variantes agotadas o en/por debajo del mínimo.
-- v7: agrega id_local, id_producto e id_emprendedor para filtrar por tienda desde la aplicación.
CREATE OR REPLACE VIEW `v_inventario_critico` AS
SELECT l.id_local, l.nombre_tienda, p.id_producto, p.nombre AS producto, v.id_variante, v.talla, v.color,
       v.stock_actual, v.stock_minimo, fn_estado_stock(v.id_variante) AS estado_stock,
       l.id_emprendedor, e.nombre AS emprendedor, e.correo AS correo_emprendedor
  FROM variante v
  JOIN producto p      ON p.id_producto = v.id_producto
  JOIN local_virtual l ON l.id_local    = p.id_local
  JOIN usuario e       ON e.id_usuario  = l.id_emprendedor
 WHERE p.estado = 'ACTIVO' AND v.stock_actual <= v.stock_minimo;

-- #####################################################################
-- 4. PROCEDIMIENTOS ALMACENADOS (9)
-- #####################################################################
DELIMITER $$

-- =====================================================================
-- C. PROCEDIMIENTOS ALMACENADOS (9)
--    Todos validan en el servidor, usan transacción y reenvían el error (RESIGNAL),
--    de modo que las reglas de los triggers siguen siendo la última barrera.
--    Convención: p_* = parámetros, v_* = variables locales, mensajes de SIGNAL <= 128 caracteres.
-- =====================================================================

-- sp_registrar_usuario (registro): crea el usuario y le asigna UN rol de autoservicio.
-- El rol ADMINISTRADOR nunca se asigna por registro público. La contraseña debe llegar ya
-- hasheada con Bcrypt (RNF-11): se rechaza cualquier cosa que no tenga ese formato.
DROP PROCEDURE IF EXISTS `sp_registrar_usuario`$$
CREATE PROCEDURE `sp_registrar_usuario`(
  IN  p_nombre VARCHAR(100), IN p_correo VARCHAR(100), IN p_contrasena_hash VARCHAR(255),
  IN  p_telefono VARCHAR(20), IN p_tipo_doc VARCHAR(12), IN p_num_doc VARCHAR(20),
  IN  p_rol VARCHAR(50),
  OUT p_id_usuario INT)
BEGIN
  DECLARE v_id_rol INT DEFAULT NULL;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  IF p_rol NOT IN ('EMPRENDEDOR','CLIENTE') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Solo se permite registrarse como EMPRENDEDOR o CLIENTE';
  END IF;
  IF IFNULL(p_contrasena_hash, '') NOT REGEXP '^[$]2[aby][$][0-9]{2}[$][./A-Za-z0-9]{53}$' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La contrasena debe llegar como hash Bcrypt (RNF-11)';
  END IF;
  SELECT id_rol INTO v_id_rol FROM rol WHERE nombre = p_rol AND estado = 'ACTIVO';
  IF v_id_rol IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El rol indicado no existe o esta inactivo';
  END IF;

  START TRANSACTION;
    INSERT INTO usuario (nombre, correo, contrasena, telefono, tipo_documento, numero_documento)
    VALUES (p_nombre, p_correo, p_contrasena_hash, p_telefono, p_tipo_doc, p_num_doc);
    SET p_id_usuario = LAST_INSERT_ID();
    INSERT INTO usuario_rol (id_usuario, id_rol) VALUES (p_id_usuario, v_id_rol);
  COMMIT;
END$$

-- sp_solicitar_pedido (RF-30): crea la solicitud con su primer ítem y avisa al emprendedor.
-- El local se deduce de la variante y el precio se congela desde variante.precio.
DROP PROCEDURE IF EXISTS `sp_solicitar_pedido`$$
CREATE PROCEDURE `sp_solicitar_pedido`(
  IN  p_id_cliente INT, IN p_id_variante INT, IN p_cantidad INT,
  OUT p_id_pedido INT)
BEGIN
  DECLARE v_local  INT DEFAULT NULL;
  DECLARE v_precio DECIMAL(10,2);
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  SELECT p.id_local, v.precio INTO v_local, v_precio
    FROM variante v JOIN producto p ON p.id_producto = v.id_producto
   WHERE v.id_variante = p_id_variante;
  IF v_local IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La variante indicada no existe';
  END IF;

  START TRANSACTION;
    INSERT INTO pedido (id_cliente, id_local) VALUES (p_id_cliente, v_local);
    SET p_id_pedido = LAST_INSERT_ID();
    INSERT INTO detalle_pedido (precio_unitario, cantidad_solicitada, id_pedido, id_variante)
    VALUES (v_precio, p_cantidad, p_id_pedido, p_id_variante);
    INSERT INTO notificacion (tipo, id_pedido, id_destinatario)
    SELECT 'SOLICITUD_RECIBIDA', p_id_pedido, l.id_emprendedor
      FROM local_virtual l WHERE l.id_local = v_local;
  COMMIT;
END$$

-- sp_agregar_item_pedido: agrega más ítems mientras el pedido siga SOLICITADO.
-- v7: recibe p_id_cliente y verifica que el pedido sea suyo (antes cualquiera podía agregar
-- ítems a un pedido ajeno). ATENCIÓN: cambió la firma respecto a v6.
DROP PROCEDURE IF EXISTS `sp_agregar_item_pedido`$$
CREATE PROCEDURE `sp_agregar_item_pedido`(
  IN p_id_pedido INT, IN p_id_cliente INT, IN p_id_variante INT, IN p_cantidad INT)
BEGIN
  DECLARE v_cliente INT DEFAULT NULL;
  DECLARE v_precio  DECIMAL(10,2) DEFAULT NULL;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  SELECT id_cliente INTO v_cliente FROM pedido WHERE id_pedido = p_id_pedido;
  IF v_cliente IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El pedido no existe';
  END IF;
  IF v_cliente <> p_id_cliente THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Solo el cliente del pedido puede agregarle items';
  END IF;
  SELECT precio INTO v_precio FROM variante WHERE id_variante = p_id_variante;
  IF v_precio IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La variante indicada no existe';
  END IF;

  START TRANSACTION;
    INSERT INTO detalle_pedido (precio_unitario, cantidad_solicitada, id_pedido, id_variante)
    VALUES (v_precio, p_cantidad, p_id_pedido, p_id_variante);
  COMMIT;
END$$

-- sp_cotizar_pedido (RF-32): el emprendedor DUEÑO del local cotiza. Por cada ítem se ofrece
-- LEAST(solicitada, stock disponible) (0 = no disponible). Luego pasa a COTIZADO y avisa a AMBAS
-- partes (RF-35). v7: valida el plazo con mensaje claro y notifica también al emprendedor.
DROP PROCEDURE IF EXISTS `sp_cotizar_pedido`$$
CREATE PROCEDURE `sp_cotizar_pedido`(
  IN p_id_pedido INT, IN p_id_emprendedor INT, IN p_plazo DATE, IN p_condiciones VARCHAR(500))
BEGIN
  DECLARE v_estado  VARCHAR(20) DEFAULT NULL;
  DECLARE v_cliente INT;
  DECLARE v_dueno   INT;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  SELECT p.estado, p.id_cliente, l.id_emprendedor INTO v_estado, v_cliente, v_dueno
    FROM pedido p JOIN local_virtual l ON l.id_local = p.id_local
   WHERE p.id_pedido = p_id_pedido;

  IF v_estado IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El pedido no existe';
  END IF;
  IF v_dueno <> p_id_emprendedor OR NOT fn_usuario_tiene_permiso(p_id_emprendedor, 'PEDIDO_COTIZAR') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Solo el emprendedor dueno del local puede cotizar este pedido';
  END IF;
  IF v_estado <> 'SOLICITADO' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Solo se cotizan pedidos en estado SOLICITADO';
  END IF;
  IF p_plazo IS NULL OR p_plazo < CURDATE() THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El plazo estimado es obligatorio y no puede estar en el pasado (RF-32)';
  END IF;

  START TRANSACTION;
    UPDATE detalle_pedido d JOIN variante v ON v.id_variante = d.id_variante
       SET d.cantidad_cotizada = LEAST(d.cantidad_solicitada, v.stock_actual)
     WHERE d.id_pedido = p_id_pedido;

    UPDATE pedido
       SET estado = 'COTIZADO', plazo_estimado = p_plazo, condiciones_cotizacion = p_condiciones
     WHERE id_pedido = p_id_pedido;

    INSERT INTO notificacion (tipo, id_pedido, id_destinatario)
    VALUES ('COTIZACION_ENVIADA', p_id_pedido, v_cliente);
    INSERT INTO notificacion (tipo, id_pedido, id_destinatario)
    VALUES ('COTIZACION_ENVIADA', p_id_pedido, v_dueno);
  COMMIT;
END$$

-- sp_responder_cotizacion (RF-33): el cliente dueño del pedido acepta (CONFIRMADO, descuenta stock
-- por trigger) o rechaza (RECHAZADO con motivo). Notifica a ambas partes.
-- v7: p_acepta solo admite 0 o 1 (con NULL antes se RECHAZABA el pedido sin querer).
DROP PROCEDURE IF EXISTS `sp_responder_cotizacion`$$
CREATE PROCEDURE `sp_responder_cotizacion`(
  IN p_id_pedido INT, IN p_id_cliente INT, IN p_acepta TINYINT, IN p_motivo VARCHAR(255))
BEGIN
  DECLARE v_estado  VARCHAR(20) DEFAULT NULL;
  DECLARE v_cliente INT;
  DECLARE v_dueno   INT;
  DECLARE v_tipo    VARCHAR(30);
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  IF p_acepta IS NULL OR p_acepta NOT IN (0, 1) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'p_acepta debe ser 1 (aceptar) o 0 (rechazar)';
  END IF;

  SELECT p.estado, p.id_cliente, l.id_emprendedor INTO v_estado, v_cliente, v_dueno
    FROM pedido p JOIN local_virtual l ON l.id_local = p.id_local
   WHERE p.id_pedido = p_id_pedido;

  IF v_estado IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El pedido no existe';
  END IF;
  IF v_cliente <> p_id_cliente OR NOT fn_usuario_tiene_permiso(p_id_cliente, 'PEDIDO_RESPONDER_COTIZACION') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Solo el cliente del pedido puede responder la cotizacion';
  END IF;
  IF v_estado <> 'COTIZADO' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Solo se responde una cotizacion en estado COTIZADO';
  END IF;

  START TRANSACTION;
    IF p_acepta = 1 THEN
      SET v_tipo = 'PEDIDO_CONFIRMADO';
      UPDATE pedido SET estado = 'CONFIRMADO' WHERE id_pedido = p_id_pedido;   -- trigger descuenta stock
    ELSE
      SET v_tipo = 'PEDIDO_RECHAZADO';
      UPDATE pedido SET estado = 'RECHAZADO', motivo_cierre = p_motivo WHERE id_pedido = p_id_pedido;
    END IF;
    INSERT INTO notificacion (tipo, id_pedido, id_destinatario) VALUES (v_tipo, p_id_pedido, v_cliente);
    INSERT INTO notificacion (tipo, id_pedido, id_destinatario) VALUES (v_tipo, p_id_pedido, v_dueno);
  COMMIT;
END$$

-- sp_cancelar_pedido (RF-34, RNF-21) NUEVO: el cliente o el emprendedor del pedido lo cancelan
-- mientras siga SOLICITADO o COTIZADO. Notifica a ambas partes (RF-35). Antes no existía ninguna
-- ruta para llegar a CANCELADO ni para generar su notificación.
DROP PROCEDURE IF EXISTS `sp_cancelar_pedido`$$
CREATE PROCEDURE `sp_cancelar_pedido`(
  IN p_id_pedido INT, IN p_id_usuario INT, IN p_motivo VARCHAR(255))
BEGIN
  DECLARE v_estado  VARCHAR(20) DEFAULT NULL;
  DECLARE v_cliente INT;
  DECLARE v_dueno   INT;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  SELECT p.estado, p.id_cliente, l.id_emprendedor INTO v_estado, v_cliente, v_dueno
    FROM pedido p JOIN local_virtual l ON l.id_local = p.id_local
   WHERE p.id_pedido = p_id_pedido;

  IF v_estado IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El pedido no existe';
  END IF;
  IF p_id_usuario IS NULL OR p_id_usuario NOT IN (v_cliente, v_dueno)
     OR NOT fn_usuario_tiene_permiso(p_id_usuario, 'PEDIDO_CANCELAR') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Solo el cliente o el emprendedor del pedido pueden cancelarlo';
  END IF;
  IF v_estado NOT IN ('SOLICITADO','COTIZADO') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Solo se cancelan pedidos SOLICITADOS o COTIZADOS (RNF-21)';
  END IF;

  START TRANSACTION;
    UPDATE pedido SET estado = 'CANCELADO', motivo_cierre = p_motivo WHERE id_pedido = p_id_pedido;
    INSERT INTO notificacion (tipo, id_pedido, id_destinatario) VALUES ('PEDIDO_CANCELADO', p_id_pedido, v_cliente);
    INSERT INTO notificacion (tipo, id_pedido, id_destinatario) VALUES ('PEDIDO_CANCELADO', p_id_pedido, v_dueno);
  COMMIT;
END$$

-- sp_ajustar_stock (RF-25, RF-26) NUEVO: única puerta recomendada para tocar el inventario a mano.
-- Verifica que la variante sea de la tienda del emprendedor y que tenga INVENTARIO_GESTIONAR
-- (el trigger del kardex valida el stock, pero no quién lo mueve). INICIAL solo una vez por variante;
-- todo ajuste exige motivo (RF-26). Devuelve el stock resultante.
DROP PROCEDURE IF EXISTS `sp_ajustar_stock`$$
CREATE PROCEDURE `sp_ajustar_stock`(
  IN  p_id_variante INT, IN p_id_emprendedor INT, IN p_tipo VARCHAR(20),
  IN  p_cantidad INT, IN p_motivo VARCHAR(255),
  OUT p_stock_resultante INT)
BEGIN
  DECLARE v_dueno INT DEFAULT NULL;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  IF p_tipo NOT IN ('INICIAL','AJUSTE_ENTRADA','AJUSTE_SALIDA') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tipo permitido: INICIAL, AJUSTE_ENTRADA o AJUSTE_SALIDA';
  END IF;
  IF p_cantidad IS NULL OR p_cantidad <= 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La cantidad debe ser un entero mayor que cero';
  END IF;

  SELECT l.id_emprendedor INTO v_dueno
    FROM variante v
    JOIN producto p      ON p.id_producto = v.id_producto
    JOIN local_virtual l ON l.id_local    = p.id_local
   WHERE v.id_variante = p_id_variante;
  IF v_dueno IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La variante indicada no existe';
  END IF;
  IF v_dueno <> p_id_emprendedor OR NOT fn_usuario_tiene_permiso(p_id_emprendedor, 'INVENTARIO_GESTIONAR') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Solo el emprendedor dueno de la variante puede mover su inventario';
  END IF;
  IF p_tipo = 'INICIAL' AND EXISTS (SELECT 1 FROM movimiento_stock
                                     WHERE id_variante = p_id_variante AND tipo_movimiento = 'INICIAL') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La variante ya tiene stock inicial; use AJUSTE_ENTRADA (RF-25)';
  END IF;
  IF p_tipo <> 'INICIAL' AND (p_motivo IS NULL OR CHAR_LENGTH(TRIM(p_motivo)) = 0) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Todo ajuste manual requiere un motivo (RF-26)';
  END IF;

  START TRANSACTION;
    INSERT INTO movimiento_stock (tipo_movimiento, cantidad, motivo, id_variante)
    VALUES (p_tipo, p_cantidad, IFNULL(p_motivo, 'Stock inicial'), p_id_variante);
    SELECT stock_actual INTO p_stock_resultante FROM variante WHERE id_variante = p_id_variante;
  COMMIT;
END$$

-- sp_registrar_importacion (RF-09, RF-39, RF-40) NUEVO: registra el intento de sincronización.
-- Valida permiso, local ACTIVO y formato de URL. Si el enlace ya fue sincronizado y NO se fuerza,
-- registra el intento como DUPLICADA (queda en el historial, RF-39) y devuelve p_estado = 'DUPLICADA'
-- para que la interfaz pregunte "¿continuar?". Si el emprendedor acepta, se vuelve a llamar con
-- p_forzar = 1 y nace una importación EN_PROCESO. El scraping lo hace la aplicación (RNF-06) y al
-- terminar actualiza estado/mensaje_resultado de la fila.
DROP PROCEDURE IF EXISTS `sp_registrar_importacion`$$
CREATE PROCEDURE `sp_registrar_importacion`(
  IN  p_id_emprendedor INT, IN p_url VARCHAR(500), IN p_forzar TINYINT,
  OUT p_id_importacion INT, OUT p_estado VARCHAR(20))
BEGIN
  DECLARE v_local        INT DEFAULT NULL;
  DECLARE v_estado_local VARCHAR(20) DEFAULT NULL;
  DECLARE v_url          VARCHAR(500);
  DECLARE v_msg          VARCHAR(255) DEFAULT NULL;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  IF NOT fn_usuario_tiene_permiso(p_id_emprendedor, 'SINCRONIZACION_EJECUTAR') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El usuario no tiene el permiso SINCRONIZACION_EJECUTAR';
  END IF;
  SELECT id_local, estado INTO v_local, v_estado_local
    FROM local_virtual WHERE id_emprendedor = p_id_emprendedor;
  IF v_local IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El emprendedor aun no tiene un local virtual';
  END IF;
  IF v_estado_local <> 'ACTIVO' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El local no esta ACTIVO y no puede sincronizar';
  END IF;

  SET v_url = TRIM(TRAILING '/' FROM TRIM(IFNULL(p_url, '')));
  IF v_url NOT REGEXP '^https?://[^ ]+$' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'URL no valida: debe iniciar con http:// o https:// (RF-09)';
  END IF;

  IF fn_enlace_ya_sincronizado(v_local, v_url) = 1 AND IFNULL(p_forzar, 0) = 0 THEN
    SET p_estado = 'DUPLICADA';
    SET v_msg = 'Enlace ya sincronizado previamente (RF-40); confirme si desea continuar';
  ELSE
    SET p_estado = 'EN_PROCESO';
  END IF;

  START TRANSACTION;
    INSERT INTO importacion_catalogo (url_red_social, estado, mensaje_resultado, id_local)
    VALUES (v_url, p_estado, v_msg, v_local);
    SET p_id_importacion = LAST_INSERT_ID();
  COMMIT;
END$$

-- sp_registrar_auditoria (RNF-15) NUEVO: la aplicación la llama en cada login exitoso/fallido,
-- acceso denegado o error crítico. Si llega el correo y no el id, resuelve el usuario; si el correo
-- no existe queda id_usuario NULL y se conserva correo_intentado. CAMBIO_PERMISOS está reservado
-- a los triggers de rol_permiso.
DROP PROCEDURE IF EXISTS `sp_registrar_auditoria`$$
CREATE PROCEDURE `sp_registrar_auditoria`(
  IN p_tipo VARCHAR(30), IN p_descripcion VARCHAR(500), IN p_ip VARCHAR(45),
  IN p_correo VARCHAR(100), IN p_id_usuario INT)
BEGIN
  DECLARE v_id INT DEFAULT NULL;

  IF p_tipo NOT IN ('LOGIN_EXITOSO','LOGIN_FALLIDO','ACCESO_DENEGADO','ERROR_CRITICO') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tipo de evento no permitido (CAMBIO_PERMISOS lo registran los triggers)';
  END IF;

  SET v_id = p_id_usuario;
  IF v_id IS NULL AND p_correo IS NOT NULL THEN
    SELECT id_usuario INTO v_id FROM usuario WHERE correo = p_correo;
  END IF;

  INSERT INTO registro_auditoria (tipo_evento, descripcion, ip_origen, correo_intentado, id_usuario)
  VALUES (p_tipo, p_descripcion, p_ip, p_correo, v_id);
END$$

DELIMITER ;

-- #####################################################################
-- 5. PRUEBAS DE EJECUCIÓN  (usan los datos de la sección 8 de ScriptCleos_V7.sql)
-- #####################################################################
-- * PARTE 2 (funciones y vistas) solo lee: se puede ejecutar cuantas veces quiera.
-- * PARTE 3 (procedimientos) MODIFICA datos: ejecútela una vez por base (cada corrida confirma un
--   pedido y descuenta stock real). El correo y el documento del cliente de prueba se generan con
--   la hora, así no chocan al repetirla.
-- * Las sentencias marcadas "DEBE FALLAR" están comentadas con '-- '. Para ver el error, quite el
--   '-- ' y ejecute solo esa línea.
-- * Los ids fijos (variantes 7 y 9, emprendedor 3, pedidos 3 y 4, producto 3) salen de los
--   datos de ScriptCleos_V7.sql: si cambia esa sección, ajústelos aquí.
-- #####################################################################
-- PARTE 2. FUNCIONES Y VISTAS
-- #####################################################################

-- fn_total_pedido: total solicitado vs. cotizado de cada pedido
SELECT id_pedido AS Pedido, estado AS Estado,
       fn_total_pedido(id_pedido, 'SOLICITADO') AS Total_solicitado,
       fn_total_pedido(id_pedido, 'COTIZADO')   AS Total_cotizado
  FROM pedido ORDER BY id_pedido;

-- fn_estado_stock: semáforo de existencias por variante
SELECT v.id_variante AS Variante, p.nombre AS Producto, v.talla AS Talla, v.color AS Color,
       v.stock_actual AS Stock, v.stock_minimo AS Minimo, fn_estado_stock(v.id_variante) AS Estado_stock
  FROM variante v JOIN producto p ON p.id_producto = v.id_producto
 ORDER BY v.id_variante;

-- fn_ventas_local: ventas confirmadas de cada tienda
SELECT id_local AS Local, nombre_tienda AS Tienda, fn_ventas_local(id_local) AS Ventas_confirmadas
  FROM local_virtual ORDER BY id_local;

-- fn_usuario_tiene_permiso / fn_usuario_tiene_rol: control de acceso
SELECT u.nombre AS Usuario,
       fn_usuario_tiene_permiso(u.id_usuario, 'PEDIDO_COTIZAR')   AS Puede_cotizar,
       fn_usuario_tiene_permiso(u.id_usuario, 'PEDIDO_SOLICITAR') AS Puede_solicitar,
       fn_usuario_tiene_rol(u.id_usuario, 'ADMINISTRADOR')        AS Es_administrador
  FROM usuario u ORDER BY u.id_usuario;

-- fn_enlace_ya_sincronizado (RF-40): 0 = enlace nuevo
SELECT fn_enlace_ya_sincronizado(1, 'https://www.instagram.com/p/NO-EXISTE') AS Ya_sincronizado;

-- DEBE FALLAR: modo inválido en fn_total_pedido
-- SELECT fn_total_pedido(1, 'OTRO');

-- ---- Vistas ---------------------------------------------------------
SELECT * FROM v_catalogo_publico   ORDER BY nombre_tienda, producto;
SELECT * FROM v_pedidos_resumen    ORDER BY id_pedido;
SELECT * FROM v_inventario_critico ORDER BY nombre_tienda, producto;


-- #####################################################################
-- PARTE 3. PROCEDIMIENTOS ALMACENADOS (flujo completo de un pedido nuevo)
-- #####################################################################

-- 3.1 Registrar un cliente nuevo (correo y documento únicos por corrida)
SET @sufijo = UNIX_TIMESTAMP();
CALL sp_registrar_usuario('Carlos Vega', CONCAT('carlos.', @sufijo, '@correo.com'),
     '$2b$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy',
     '3101234567', 'CC', @sufijo, 'CLIENTE', @id_cliente);
SELECT @id_cliente AS id_cliente_nuevo;

-- 3.2 El cliente solicita 4 pares de Tenis Runner (variante 7) en Calzado Urbano
CALL sp_solicitar_pedido(@id_cliente, 7, 4, @id_pedido);
SELECT @id_pedido AS pedido_nuevo;

-- 3.3 Agrega un segundo ítem (Tenis Classic, variante 9). v7: la firma incluye al cliente.
CALL sp_agregar_item_pedido(@id_pedido, @id_cliente, 9, 1);
SELECT * FROM detalle_pedido WHERE id_pedido = @id_pedido;

-- 3.4 El emprendedor dueño (id 3) cotiza: se ofrece lo que hay en stock
CALL sp_cotizar_pedido(@id_pedido, 3, CURDATE() + INTERVAL 5 DAY, 'Entrega en 5 días hábiles. Pago contra entrega.');
SELECT id_pedido, estado, fecha_cotizacion, plazo_estimado FROM pedido WHERE id_pedido = @id_pedido;

-- 3.5 El cliente acepta: el pedido queda CONFIRMADO y el stock se descuenta solo (RF-27)
CALL sp_responder_cotizacion(@id_pedido, @id_cliente, 1, NULL);
SELECT id_pedido, estado, fecha_confirmacion FROM pedido WHERE id_pedido = @id_pedido;

-- 3.6 Evidencia: kardex, stock resultante y avisos generados (ambas partes reciben cada aviso)
SELECT m.tipo_movimiento AS Tipo, m.cantidad AS Cantidad, m.id_variante AS Variante, m.motivo AS Motivo
  FROM movimiento_stock m JOIN detalle_pedido d ON d.id_detalle = m.id_detalle
 WHERE d.id_pedido = @id_pedido;
SELECT id_variante, stock_actual, stock_minimo, fn_estado_stock(id_variante) AS estado FROM variante WHERE id_variante IN (7, 9);
SELECT tipo, id_pedido, id_variante, id_destinatario, estado_envio
  FROM notificacion WHERE id_pedido = @id_pedido OR (tipo = 'STOCK_BAJO' AND id_variante = 7);

-- 3.7 DEBE FALLAR: un administrador no puede crearse por registro público
-- CALL sp_registrar_usuario('Intruso', 'intruso@correo.com', 'x', NULL, 'CC', '9999999', 'ADMINISTRADOR', @x);

-- 3.8 DEBE FALLAR: el emprendedor 2 (Nova Wear) no es dueño del local del pedido 4
-- CALL sp_cotizar_pedido(4, 2, CURDATE() + INTERVAL 3 DAY, 'Intento no autorizado');

-- 3.9 DEBE FALLAR: contraseña en texto plano (RNF-11)
-- CALL sp_registrar_usuario('Sin Hash', 'sinhash@correo.com', 'clave123', NULL, 'CC', '8888888', 'CLIENTE', @x);

-- 3.10 DEBE FALLAR: p_acepta NULL ya no rechaza el pedido por accidente
-- CALL sp_responder_cotizacion(4, 1, NULL, NULL);

-- 3.11 Cancelar (RF-34): el cliente solicita y cancela antes de cotizar
CALL sp_solicitar_pedido(@id_cliente, 9, 1, @id_pedido2);
CALL sp_cancelar_pedido(@id_pedido2, @id_cliente, 'Ya no lo necesito');
SELECT id_pedido, estado, fecha_cierre, motivo_cierre FROM pedido WHERE id_pedido = @id_pedido2;
SELECT tipo, id_destinatario FROM notificacion WHERE id_pedido = @id_pedido2 ORDER BY id_notificacion;
-- DEBE FALLAR: un pedido CANCELADO no vuelve a cancelarse (RNF-21)
-- CALL sp_cancelar_pedido(@id_pedido2, @id_cliente, 'otra vez');

-- 3.12 Ajuste de inventario (RF-26) sobre la primera variante de un producto ACTIVO
SELECT v.id_variante, l.id_emprendedor INTO @v_aj, @e_aj
  FROM variante v JOIN producto p ON p.id_producto = v.id_producto
  JOIN local_virtual l ON l.id_local = p.id_local
 WHERE p.estado = 'ACTIVO' ORDER BY v.id_variante LIMIT 1;
CALL sp_ajustar_stock(@v_aj, @e_aj, 'AJUSTE_ENTRADA', 5, 'Reposición de prueba', @stock_nuevo);
SELECT @v_aj AS variante, @stock_nuevo AS stock_resultante;
-- DEBE FALLAR: ajuste sin motivo
-- CALL sp_ajustar_stock(@v_aj, @e_aj, 'AJUSTE_SALIDA', 1, NULL, @x);

-- 3.13 Sincronización (RF-39, RF-40): nuevo -> duplicado -> forzado
SELECT l.id_emprendedor INTO @e_imp FROM local_virtual l WHERE l.estado = 'ACTIVO' ORDER BY l.id_local LIMIT 1;
SET @url_prueba = CONCAT('https://www.instagram.com/p/PRUEBA', @sufijo);
CALL sp_registrar_importacion(@e_imp, @url_prueba, 0, @imp1, @est1);   -- EN_PROCESO
UPDATE importacion_catalogo SET estado = 'EXITOSA', mensaje_resultado = 'Prueba' WHERE id_importacion = @imp1;
CALL sp_registrar_importacion(@e_imp, CONCAT(@url_prueba, '/'), 0, @imp2, @est2);   -- DUPLICADA
CALL sp_registrar_importacion(@e_imp, @url_prueba, 1, @imp3, @est3);   -- EN_PROCESO (forzado)
SELECT @est1 AS primer_intento, @est2 AS segundo_intento, @est3 AS forzado;
SELECT id_importacion, estado, mensaje_resultado FROM importacion_catalogo WHERE id_importacion IN (@imp1, @imp2, @imp3);

-- 3.14 Auditoría (RNF-15)
CALL sp_registrar_auditoria('LOGIN_FALLIDO', 'Contraseña incorrecta', '192.168.1.10', 'nadie@correo.com', NULL);
SELECT id_registro, tipo_evento, correo_intentado, id_usuario, ip_origen
  FROM registro_auditoria WHERE tipo_evento = 'LOGIN_FALLIDO' ORDER BY id_registro DESC LIMIT 3;


-- #####################################################################
-- PARTE 4. TRIGGERS (destacados + auditoría)
-- #####################################################################

-- 4.1 trg_pedido_valida_estado (RNF-21) - DEBE FALLAR: un pedido RECHAZADO no puede pasar a CONFIRMADO
-- UPDATE pedido SET estado = 'CONFIRMADO' WHERE id_pedido = 3;

-- 4.2 trg_variante_stock_protegido (RNF-19) - DEBE FALLAR: el stock solo cambia por movimiento_stock
-- UPDATE variante SET stock_actual = 999 WHERE id_variante = 1;

-- 4.3 trg_pedido_descuenta_stock + trg_variante_alerta_stock_bajo (RF-27, RF-28)
--     Ya se ejecutaron en la parte 3: el pedido confirmado generó DESCUENTO_PEDIDO y la alerta STOCK_BAJO.
SELECT id_movimiento, tipo_movimiento, cantidad, id_variante FROM movimiento_stock WHERE tipo_movimiento = 'DESCUENTO_PEDIDO';
SELECT id_notificacion, tipo, id_variante, id_destinatario, estado_envio FROM notificacion WHERE tipo = 'STOCK_BAJO';

-- 4.4 trg_rol_permiso_audit_ins / _del (RNF-15): cada cambio de permisos queda auditado
INSERT INTO rol_permiso (id_rol, id_permiso)
SELECT r.id_rol, p.id_permiso FROM rol r JOIN permiso p ON p.nombre = 'PEDIDO_RECIBIR' WHERE r.nombre = 'CLIENTE';
DELETE rp FROM rol_permiso rp JOIN rol r ON r.id_rol = rp.id_rol JOIN permiso p ON p.id_permiso = rp.id_permiso
 WHERE r.nombre = 'CLIENTE' AND p.nombre = 'PEDIDO_RECIBIR';
SELECT id_registro, fecha, tipo_evento, descripcion FROM registro_auditoria WHERE tipo_evento = 'CAMBIO_PERMISOS' ORDER BY id_registro;

-- 4.5 trg_producto_valida_upd (RF-12) - DEBE FALLAR: activar un producto sin variantes
-- UPDATE producto SET estado = 'ACTIVO' WHERE id_producto = 3;

-- 4.6 trg_variante_stock_inicial_cero (RF-25, RNF-19) - DEBE FALLAR: variante con stock escrito a mano
-- INSERT INTO variante (talla, color, precio, stock_actual, id_producto) VALUES ('Z', 'Prueba', 10000, 5, 1);

-- 4.7 trg_audit_inmutable_upd/_del (RNF-15) - DEBE FALLAR: la auditoría no se edita ni se borra
-- DELETE FROM registro_auditoria;
