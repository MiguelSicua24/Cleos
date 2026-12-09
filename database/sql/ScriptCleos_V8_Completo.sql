-- =====================================================================
-- CLEOS - Centro Comercial Digital
-- ScriptCleos_V8_Completo.sql   (v7 + v8 en UN solo archivo, SIN PERDER DATOS y RE-EJECUTABLE)
-- MySQL 8.0 | InnoDB | utf8mb4 | utf8mb4_0900_ai_ci
--
-- QUE HACE ESTE ARCHIVO
--   * Base NUEVA o VACIA: crea todo (tablas, semillas, triggers, vistas, procedimientos) y carga
--     los datos de prueba de la v7 (3 tiendas, 7 productos, 7 pedidos...).
--   * Base YA EXISTENTE (v6, v7 o una v8 anterior): actualiza el esquema y vuelve a crear
--     funciones, triggers, vistas y procedimientos. NO borra, NO vacia y NO reemplaza ningun dato:
--     no hay DROP TABLE, DROP DATABASE, TRUNCATE ni DELETE sobre tablas. Los datos de prueba
--     solo se cargan si no existe ningun usuario ni ninguna tienda.
--   * Se puede ejecutar todas las veces que quiera: cada cambio revisa primero si ya esta hecho.
--
-- QUE INCLUYE (resumen de los cambios frente a la v6)
--   v7: indices idx_variante_precio e idx_notif_cola; funcion fn_enlace_ya_sincronizado;
--       trigger trg_variante_stock_inicial_cero; vistas con ids de tienda; procedimientos
--       sp_cancelar_pedido, sp_ajustar_stock, sp_registrar_importacion, sp_registrar_auditoria y
--       correcciones de sp_agregar_item_pedido (firma nueva), sp_cotizar_pedido y sp_responder_cotizacion.
--   v8: COMPRA NORMAL (detal, se confirma de inmediato) y COMPRA MAYOR (por cotizacion):
--       producto.cantidad_mayorista, pedido.tipo, CHECK de fechas/estados por tipo, triggers
--       trg_pedido_valida_estado y trg_detalle_valida_local actualizados, v_pedidos_resumen con tipo
--       y el procedimiento sp_comprar_directo.
--
-- COMO EJECUTARLO (Workbench): File > Open SQL Script > seleccione todo (Ctrl+A) > rayo.
--   Todas las filas del Output deben quedar en verde. Al final aparece una tabla de verificacion.
--   Haga un respaldo antes si quiere (Server > Data Export > esquema cleos).
--
-- IMPORTANTE
--   * Las pruebas de ejecucion de la v7 NO estan aqui (modifican datos): use Pruebas_V8.sql.
--   * Entre la seccion 3 y la 6 la base queda un momento sin triggers; si el script se corta a la
--     mitad, simplemente vuelva a ejecutarlo completo.
--   * La sesion usa SET FOREIGN_KEY_CHECKS / UNIQUE_CHECKS / SQL_MODE y los restaura al terminar
--     la seccion 1.
-- =====================================================================

-- #####################################################################
-- 1. ESQUEMA v7 (CREATE TABLE IF NOT EXISTS) Y SEMILLAS (roles, permisos)
--    Las tablas se crean como en la v7; la seccion 2 las lleva a la v8.
-- #####################################################################
SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0;
SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0;
SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';

CREATE SCHEMA IF NOT EXISTS `cleos` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
USE `cleos`;

-- =====================================================================
-- 1. SEGURIDAD Y USUARIOS (RBAC - RNF-13)
-- Teléfonos y documento son VARCHAR: no se operan aritméticamente, pueden
-- llevar "+57" o ceros a la izquierda y un celular (3001234567) excede INT.
-- =====================================================================
CREATE TABLE IF NOT EXISTS `usuario` (
  `id_usuario`       INT          NOT NULL AUTO_INCREMENT,
  `nombre`           VARCHAR(100) NOT NULL,
  `correo`           VARCHAR(100) NOT NULL,
  `contrasena`       VARCHAR(255) NOT NULL COMMENT 'Hash Bcrypt (RNF-11)',
  `telefono`         VARCHAR(20)  NULL DEFAULT NULL COMMENT 'Solo dígitos con "+" opcional',
  `tipo_documento`   VARCHAR(12)  NOT NULL,
  `numero_documento` VARCHAR(20)  NOT NULL,
  `fecha_registro`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `estado`           VARCHAR(20)  NOT NULL DEFAULT 'ACTIVO',
  PRIMARY KEY (`id_usuario`),
  UNIQUE KEY `uq_usuario_correo` (`correo`),
  UNIQUE KEY `uq_usuario_documento` (`tipo_documento`, `numero_documento`),
  CONSTRAINT `ck_usuario_estado` CHECK (`estado` IN ('ACTIVO','INACTIVO','BLOQUEADO')),
  CONSTRAINT `ck_usuario_correo` CHECK (`correo` REGEXP '^[^@ ]+@[^@ ]+[.][^@ ]+$'),
  CONSTRAINT `ck_usuario_telefono` CHECK (`telefono` IS NULL OR `telefono` REGEXP '^[+]?[0-9]{7,15}$'),
  CONSTRAINT `ck_usuario_tipo_doc` CHECK (`tipo_documento` IN ('CC','CE','TI','NIT','PASAPORTE')),
  CONSTRAINT `ck_usuario_num_doc` CHECK (`numero_documento` REGEXP '^[A-Za-z0-9-]{4,20}$')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS `rol` (
  `id_rol` INT         NOT NULL AUTO_INCREMENT,
  `nombre` VARCHAR(50) NOT NULL,
  `estado` VARCHAR(20) NOT NULL DEFAULT 'ACTIVO',
  PRIMARY KEY (`id_rol`),
  UNIQUE KEY `uq_rol_nombre` (`nombre`),
  CONSTRAINT `ck_rol_estado` CHECK (`estado` IN ('ACTIVO','INACTIVO'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS `permiso` (
  `id_permiso`  INT          NOT NULL AUTO_INCREMENT,
  `nombre`      VARCHAR(50)  NOT NULL COMMENT 'Formato RECURSO_ACCION',
  `descripcion` VARCHAR(150) NULL DEFAULT NULL,
  `estado`      VARCHAR(20)  NOT NULL DEFAULT 'ACTIVO',
  PRIMARY KEY (`id_permiso`),
  UNIQUE KEY `uq_permiso_nombre` (`nombre`),
  CONSTRAINT `ck_permiso_estado` CHECK (`estado` IN ('ACTIVO','INACTIVO'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS `usuario_rol` (
  `id_usuario` INT NOT NULL,
  `id_rol`     INT NOT NULL,
  PRIMARY KEY (`id_usuario`, `id_rol`),
  KEY `idx_usuario_rol_rol` (`id_rol`),
  CONSTRAINT `fk_usuario_rol_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`)
    ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT `fk_usuario_rol_rol` FOREIGN KEY (`id_rol`) REFERENCES `rol` (`id_rol`)
    ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS `rol_permiso` (
  `id_rol`     INT NOT NULL,
  `id_permiso` INT NOT NULL,
  PRIMARY KEY (`id_rol`, `id_permiso`),
  KEY `idx_rol_permiso_permiso` (`id_permiso`),
  CONSTRAINT `fk_rol_permiso_rol` FOREIGN KEY (`id_rol`) REFERENCES `rol` (`id_rol`)
    ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT `fk_rol_permiso_permiso` FOREIGN KEY (`id_permiso`) REFERENCES `permiso` (`id_permiso`)
    ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Auditoría (RNF-15): intentos de login, accesos denegados y errores críticos.
-- Inmutable (triggers más abajo). id_usuario es NULL cuando el correo no existe
-- (login fallido contra una cuenta inexistente); en ese caso se guarda correo_intentado.
CREATE TABLE IF NOT EXISTS `registro_auditoria` (
  `id_registro`      INT          NOT NULL AUTO_INCREMENT,
  `fecha`            DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `tipo_evento`      VARCHAR(30)  NOT NULL,
  `descripcion`      VARCHAR(500) NOT NULL,
  `ip_origen`        VARCHAR(45)  NULL DEFAULT NULL COMMENT 'IPv4 o IPv6',
  `correo_intentado` VARCHAR(100) NULL DEFAULT NULL,
  `id_usuario`       INT          NULL DEFAULT NULL,
  PRIMARY KEY (`id_registro`),
  KEY `idx_audit_tipo_fecha` (`tipo_evento`, `fecha`),
  KEY `idx_audit_usuario_fecha` (`id_usuario`, `fecha`),
  CONSTRAINT `ck_audit_tipo` CHECK (`tipo_evento` IN ('LOGIN_EXITOSO','LOGIN_FALLIDO','ACCESO_DENEGADO','ERROR_CRITICO','CAMBIO_PERMISOS')),
  CONSTRAINT `fk_audit_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`)
    ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- =====================================================================
-- 2. CATEGORÍAS (RF-22 a RF-24) - árbol con relación reflexiva
-- `padre_clave` convierte NULL en 0 para que el UNIQUE también cubra las raíces.
-- =====================================================================
CREATE TABLE IF NOT EXISTS `categoria` (
  `id_categoria`       INT          NOT NULL AUTO_INCREMENT,
  `nombre`             VARCHAR(50)  NOT NULL,
  `descripcion`        VARCHAR(255) NULL DEFAULT NULL,
  `icono`              VARCHAR(255) NULL DEFAULT NULL,
  `estado`             VARCHAR(20)  NOT NULL DEFAULT 'ACTIVO',
  `id_categoria_padre` INT          NULL DEFAULT NULL COMMENT 'NULL = categoría raíz',
  `id_administrador`   INT          NOT NULL COMMENT 'FK a usuario con permiso CATEGORIA_GESTIONAR',
  `padre_clave`        INT          GENERATED ALWAYS AS (IFNULL(`id_categoria_padre`, 0)) STORED,
  PRIMARY KEY (`id_categoria`),
  UNIQUE KEY `uq_categoria_padre_nombre` (`padre_clave`, `nombre`),
  KEY `idx_categoria_padre` (`id_categoria_padre`),
  KEY `idx_categoria_admin` (`id_administrador`),
  CONSTRAINT `ck_categoria_estado` CHECK (`estado` IN ('ACTIVO','INACTIVO')),
  CONSTRAINT `fk_categoria_padre` FOREIGN KEY (`id_categoria_padre`) REFERENCES `categoria` (`id_categoria`)
    ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_categoria_admin` FOREIGN KEY (`id_administrador`) REFERENCES `usuario` (`id_usuario`)
    ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- =====================================================================
-- 3. MÓDULO 1 - TIENDAS (RF-01 a RF-08)
-- telefono_whatsapp (RF-07/RF-37) es contacto de la TIENDA, no de la persona.
-- =====================================================================
CREATE TABLE IF NOT EXISTS `local_virtual` (
  `id_local`          INT          NOT NULL AUTO_INCREMENT,
  `nombre_tienda`     VARCHAR(100) NOT NULL,
  `url_tienda`        VARCHAR(100) NOT NULL COMMENT 'Slug propio (RF-05): minúsculas, números y guiones',
  `descripcion`       VARCHAR(255) NULL DEFAULT NULL,
  `telefono_whatsapp` VARCHAR(20)  NULL DEFAULT NULL COMMENT 'WhatsApp público de la tienda (RF-07, RF-37)',
  `logo_url`          VARCHAR(255) NULL DEFAULT NULL,
  `banner_url`        VARCHAR(255) NULL DEFAULT NULL,
  `eslogan`           VARCHAR(150) NULL DEFAULT NULL,
  `color_primario`    CHAR(7)      NULL DEFAULT NULL COMMENT 'Paleta del local (RF-06), formato #RRGGBB',
  `color_secundario`  CHAR(7)      NULL DEFAULT NULL COMMENT 'Paleta del local (RF-06), formato #RRGGBB',
  `historia_marca`    VARCHAR(1000) NULL DEFAULT NULL COMMENT 'Historia de la marca (RF-07)',
  `direccion`         VARCHAR(150) NULL DEFAULT NULL COMMENT 'Ubicación del negocio (RF-07)',
  `ciudad`            VARCHAR(80)  NULL DEFAULT NULL COMMENT 'Ubicación del negocio (RF-07)',
  `estado`            VARCHAR(20)  NOT NULL DEFAULT 'ACTIVO',
  `id_emprendedor`    INT          NOT NULL COMMENT 'FK a usuario con permiso TIENDA_PERSONALIZAR',
  PRIMARY KEY (`id_local`),
  UNIQUE KEY `uq_local_emprendedor` (`id_emprendedor`),   -- POSEE 1:1
  UNIQUE KEY `uq_local_url` (`url_tienda`),
  CONSTRAINT `ck_local_estado` CHECK (`estado` IN ('ACTIVO','INACTIVO','SUSPENDIDO')),
  CONSTRAINT `ck_local_url` CHECK (REGEXP_LIKE(`url_tienda`, '^[a-z0-9]+(-[a-z0-9]+)*$', 'c')),
  CONSTRAINT `ck_local_whatsapp` CHECK (`telefono_whatsapp` IS NULL OR `telefono_whatsapp` REGEXP '^[+]?[0-9]{7,15}$'),
  CONSTRAINT `ck_local_color_primario`   CHECK (`color_primario`   IS NULL OR `color_primario`   REGEXP '^#[0-9A-Fa-f]{6}$'),
  CONSTRAINT `ck_local_color_secundario` CHECK (`color_secundario` IS NULL OR `color_secundario` REGEXP '^#[0-9A-Fa-f]{6}$'),
  CONSTRAINT `fk_local_emprendedor` FOREIGN KEY (`id_emprendedor`) REFERENCES `usuario` (`id_usuario`)
    ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Redes sociales del local (RF-07): una fila por plataforma; un local no repite plataforma.
CREATE TABLE IF NOT EXISTS `red_social_local` (
  `id_red`     INT          NOT NULL AUTO_INCREMENT,
  `plataforma` VARCHAR(20)  NOT NULL,
  `url`        VARCHAR(255) NOT NULL,
  `id_local`   INT          NOT NULL,
  PRIMARY KEY (`id_red`),
  UNIQUE KEY `uq_red_local_plataforma` (`id_local`, `plataforma`),
  CONSTRAINT `ck_red_plataforma` CHECK (`plataforma` IN ('INSTAGRAM','FACEBOOK','TIKTOK','YOUTUBE','X','SITIO_WEB')),
  CONSTRAINT `ck_red_url` CHECK (`url` REGEXP '^https?://[^ ]+$'),
  CONSTRAINT `fk_red_local` FOREIGN KEY (`id_local`) REFERENCES `local_virtual` (`id_local`)
    ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- =====================================================================
-- 4. MÓDULO 2 - SINCRONIZACIÓN (RF-09 a RF-12, RF-39, RF-40)
-- Índice NO único: los intentos DUPLICADA también se registran (RF-39).
-- UNIQUE (id_importacion, id_local) existe solo para la FK compuesta de producto.
-- =====================================================================
CREATE TABLE IF NOT EXISTS `importacion_catalogo` (
  `id_importacion`    INT          NOT NULL AUTO_INCREMENT,
  `fecha_solicitud`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `url_red_social`    VARCHAR(500) NOT NULL,
  `estado`            VARCHAR(20)  NOT NULL DEFAULT 'EN_PROCESO',
  `mensaje_resultado` VARCHAR(255) NULL DEFAULT NULL,
  `id_local`          INT          NOT NULL,
  PRIMARY KEY (`id_importacion`),
  UNIQUE KEY `uq_importacion_local` (`id_importacion`, `id_local`),
  KEY `idx_importacion_local_url` (`id_local`, `url_red_social`(191)),  -- búsqueda RF-40
  CONSTRAINT `ck_importacion_estado` CHECK (`estado` IN ('EN_PROCESO','EXITOSA','FALLIDA','DUPLICADA')),
  CONSTRAINT `fk_importacion_local` FOREIGN KEY (`id_local`) REFERENCES `local_virtual` (`id_local`)
    ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- =====================================================================
-- 5. MÓDULO 3 - CATÁLOGO (RF-13 a RF-29)
-- Un producto nace siempre en BORRADOR; para pasar a ACTIVO necesita al menos
-- una variante y una categoría (RF-12). id_importacion es 1:N: una publicación
-- con varias prendas puede generar varios productos (1:1 es el caso N=1).
-- La FK compuesta garantiza que importación y producto sean del MISMO local.
-- =====================================================================
CREATE TABLE IF NOT EXISTS `producto` (
  `id_producto`       INT          NOT NULL AUTO_INCREMENT,
  `nombre`            VARCHAR(100) NOT NULL,
  `descripcion`       VARCHAR(255) NULL DEFAULT NULL,
  `marca`             VARCHAR(80)  NULL DEFAULT NULL,
  `codigo_referencia` VARCHAR(50)  NULL DEFAULT NULL,
  `estado`            VARCHAR(20)  NOT NULL DEFAULT 'BORRADOR',
  `id_local`          INT          NOT NULL,
  `id_importacion`    INT          NULL DEFAULT NULL,
  PRIMARY KEY (`id_producto`),
  UNIQUE KEY `uq_producto_local_codigo` (`id_local`, `codigo_referencia`),
  KEY `idx_producto_importacion` (`id_importacion`, `id_local`),
  KEY `idx_producto_local_estado` (`id_local`, `estado`),
  FULLTEXT KEY `ft_producto_busqueda` (`nombre`, `descripcion`, `marca`),  -- RF-03 / RF-08
  CONSTRAINT `ck_producto_estado` CHECK (`estado` IN ('BORRADOR','ACTIVO','INACTIVO')),
  CONSTRAINT `fk_producto_local` FOREIGN KEY (`id_local`) REFERENCES `local_virtual` (`id_local`)
    ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_producto_importacion` FOREIGN KEY (`id_importacion`, `id_local`)
    REFERENCES `importacion_catalogo` (`id_importacion`, `id_local`)
    ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS `categoria_producto` (
  `id_producto`  INT NOT NULL,
  `id_categoria` INT NOT NULL,
  PRIMARY KEY (`id_producto`, `id_categoria`),
  KEY `idx_catprod_categoria` (`id_categoria`),
  CONSTRAINT `fk_catprod_producto` FOREIGN KEY (`id_producto`) REFERENCES `producto` (`id_producto`)
    ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT `fk_catprod_categoria` FOREIGN KEY (`id_categoria`) REFERENCES `categoria` (`id_categoria`)
    ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Etiquetas (RF-03): vocabulario global compartido; la búsqueda por etiqueta se resuelve
-- con JOIN (producto_etiqueta -> etiqueta). nombre es único sin distinguir mayúsculas/tildes.
CREATE TABLE IF NOT EXISTS `etiqueta` (
  `id_etiqueta` INT         NOT NULL AUTO_INCREMENT,
  `nombre`      VARCHAR(40) NOT NULL,
  PRIMARY KEY (`id_etiqueta`),
  UNIQUE KEY `uq_etiqueta_nombre` (`nombre`),
  CONSTRAINT `ck_etiqueta_nombre` CHECK (CHAR_LENGTH(TRIM(`nombre`)) >= 2)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS `producto_etiqueta` (
  `id_producto` INT NOT NULL,
  `id_etiqueta` INT NOT NULL,
  PRIMARY KEY (`id_producto`, `id_etiqueta`),
  KEY `idx_prodetiq_etiqueta` (`id_etiqueta`),
  CONSTRAINT `fk_prodetiq_producto` FOREIGN KEY (`id_producto`) REFERENCES `producto` (`id_producto`)
    ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT `fk_prodetiq_etiqueta` FOREIGN KEY (`id_etiqueta`) REFERENCES `etiqueta` (`id_etiqueta`)
    ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- variante: stock_actual es derivado CONTROLADO; solo lo cambia el trigger de
-- movimiento_stock (RNF-19). UNIQUE funcional: NULL se trata como '' para evitar
-- variantes repetidas. UNIQUE (id_variante,id_producto) es para la FK de imagen.
CREATE TABLE IF NOT EXISTS `variante` (
  `id_variante`  INT           NOT NULL AUTO_INCREMENT,
  `talla`        VARCHAR(20)   NULL DEFAULT NULL,
  `color`        VARCHAR(30)   NULL DEFAULT NULL,
  `material`     VARCHAR(50)   NULL DEFAULT NULL,
  `precio`       DECIMAL(10,2) NOT NULL,
  `stock_actual` INT UNSIGNED  NOT NULL DEFAULT 0,
  `stock_minimo` INT UNSIGNED  NOT NULL DEFAULT 0,
  `id_producto`  INT           NOT NULL,
  PRIMARY KEY (`id_variante`),
  UNIQUE KEY `uq_variante_producto` (`id_variante`, `id_producto`),
  UNIQUE KEY `uq_variante_atributos` (`id_producto`, (IFNULL(`talla`,'')), (IFNULL(`color`,'')), (IFNULL(`material`,''))),
  KEY `idx_variante_precio` (`precio`),   -- RF-02: filtro por rango de precio
  CONSTRAINT `ck_variante_precio` CHECK (`precio` >= 0),
  CONSTRAINT `fk_variante_producto` FOREIGN KEY (`id_producto`) REFERENCES `producto` (`id_producto`)
    ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- imagen: cuelga del PRODUCTO (el scraping RF-10 trae fotos antes de que existan
-- variantes). id_variante NULL = galería general del producto; con valor = galería
-- de esa variante (RF-17). La FK compuesta obliga a que la variante sea del mismo
-- producto. orden 1 = imagen principal.
CREATE TABLE IF NOT EXISTS `imagen` (
  `id_imagen`      INT          NOT NULL AUTO_INCREMENT,
  `url_imagen`     VARCHAR(255) NOT NULL,
  `orden`          INT UNSIGNED NOT NULL,
  `id_producto`    INT          NOT NULL,
  `id_variante`    INT          NULL DEFAULT NULL,
  PRIMARY KEY (`id_imagen`),
  UNIQUE KEY `uq_imagen_orden` (`id_producto`, (IFNULL(`id_variante`, 0)), `orden`),
  KEY `idx_imagen_variante` (`id_variante`, `id_producto`),
  CONSTRAINT `fk_imagen_producto` FOREIGN KEY (`id_producto`) REFERENCES `producto` (`id_producto`)
    ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT `fk_imagen_variante` FOREIGN KEY (`id_variante`, `id_producto`)
    REFERENCES `variante` (`id_variante`, `id_producto`)
    ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- =====================================================================
-- 6. MÓDULO 4 - PEDIDOS (RF-30 a RF-38)
-- Total no almacenado (derivable). Folio del PDF (RF-36) = id_pedido.
-- Ciclo: SOLICITADO -> COTIZADO -> CONFIRMADO | RECHAZADO | CANCELADO
-- (CANCELADO también desde SOLICITADO). Confirmado/Rechazado/Cancelado son finales.
-- =====================================================================
CREATE TABLE IF NOT EXISTS `pedido` (
  `id_pedido`              INT          NOT NULL AUTO_INCREMENT,
  `estado`                 VARCHAR(20)  NOT NULL DEFAULT 'SOLICITADO',
  `fecha_solicitud`        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_cotizacion`       DATETIME     NULL DEFAULT NULL,
  `plazo_estimado`         DATE         NULL DEFAULT NULL,
  `condiciones_cotizacion` VARCHAR(500) NULL DEFAULT NULL COMMENT 'Condiciones definidas por el emprendedor (RF-32); salen en el PDF (RF-36)',
  `fecha_confirmacion`     DATETIME     NULL DEFAULT NULL,
  `fecha_cierre`           DATETIME     NULL DEFAULT NULL COMMENT 'Cuándo se RECHAZÓ o CANCELÓ',
  `motivo_cierre`          VARCHAR(255) NULL DEFAULT NULL COMMENT 'Motivo opcional de rechazo/cancelación (RF-33)',
  `url_pdf_resumen`        VARCHAR(255) NULL DEFAULT NULL,
  `id_cliente`             INT          NOT NULL COMMENT 'FK a usuario con permiso PEDIDO_SOLICITAR',
  `id_local`               INT          NOT NULL,
  PRIMARY KEY (`id_pedido`),
  KEY `idx_pedido_cliente` (`id_cliente`, `fecha_solicitud`),
  KEY `idx_pedido_local_estado` (`id_local`, `estado`, `fecha_solicitud`),
  CONSTRAINT `ck_pedido_estado` CHECK (`estado` IN ('SOLICITADO','COTIZADO','CONFIRMADO','RECHAZADO','CANCELADO')),
  CONSTRAINT `ck_pedido_fechas` CHECK (
        (`fecha_cotizacion`   IS NULL OR `fecha_cotizacion`   >= `fecha_solicitud`)
    AND (`fecha_confirmacion` IS NULL OR `fecha_cotizacion`   IS NOT NULL)
    AND (`fecha_confirmacion` IS NULL OR `fecha_confirmacion` >= `fecha_cotizacion`)
    AND (`fecha_cierre`       IS NULL OR `fecha_cierre`       >= `fecha_solicitud`)),
  CONSTRAINT `ck_pedido_estado_fechas` CHECK (
        (`estado` = 'SOLICITADO' AND `fecha_cotizacion` IS NULL     AND `fecha_confirmacion` IS NULL     AND `fecha_cierre` IS NULL)
     OR (`estado` = 'COTIZADO'   AND `fecha_cotizacion` IS NOT NULL AND `fecha_confirmacion` IS NULL     AND `fecha_cierre` IS NULL)
     OR (`estado` = 'CONFIRMADO' AND `fecha_cotizacion` IS NOT NULL AND `fecha_confirmacion` IS NOT NULL AND `fecha_cierre` IS NULL)
     OR (`estado` = 'RECHAZADO'  AND `fecha_cotizacion` IS NOT NULL AND `fecha_confirmacion` IS NULL     AND `fecha_cierre` IS NOT NULL)
     OR (`estado` = 'CANCELADO'  AND                                    `fecha_confirmacion` IS NULL     AND `fecha_cierre` IS NOT NULL)),
  CONSTRAINT `ck_pedido_plazo` CHECK (`fecha_cotizacion` IS NULL
     OR (`plazo_estimado` IS NOT NULL AND `plazo_estimado` >= DATE(`fecha_cotizacion`))),
  CONSTRAINT `ck_pedido_motivo` CHECK (`motivo_cierre` IS NULL OR `estado` IN ('RECHAZADO','CANCELADO')),
  CONSTRAINT `fk_pedido_cliente` FOREIGN KEY (`id_cliente`) REFERENCES `usuario` (`id_usuario`)
    ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_pedido_local` FOREIGN KEY (`id_local`) REFERENCES `local_virtual` (`id_local`)
    ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- cantidad_solicitada: lo que pidió el cliente (inmutable). cantidad_cotizada: lo que
-- el emprendedor confirma al cotizar (RF-32); 0 = ítem no disponible. precio_unitario es
-- el precio final (foto histórica; no es redundante con variante.precio).
CREATE TABLE IF NOT EXISTS `detalle_pedido` (
  `id_detalle`         INT           NOT NULL AUTO_INCREMENT,
  `precio_unitario`    DECIMAL(10,2) NOT NULL,
  `cantidad_solicitada` INT UNSIGNED NOT NULL,
  `cantidad_cotizada`  INT UNSIGNED  NULL DEFAULT NULL,
  `id_pedido`          INT           NOT NULL,
  `id_variante`        INT           NOT NULL,
  PRIMARY KEY (`id_detalle`),
  UNIQUE KEY `uq_detalle_pedido_variante` (`id_pedido`, `id_variante`),
  KEY `idx_detalle_variante` (`id_variante`),
  CONSTRAINT `ck_detalle_precio`   CHECK (`precio_unitario` >= 0),
  CONSTRAINT `ck_detalle_cantidad` CHECK (`cantidad_solicitada` > 0),
  CONSTRAINT `ck_detalle_cotizada` CHECK (`cantidad_cotizada` IS NULL OR `cantidad_cotizada` <= `cantidad_solicitada`),  -- RF-32
  CONSTRAINT `fk_detalle_pedido` FOREIGN KEY (`id_pedido`) REFERENCES `pedido` (`id_pedido`)
    ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT `fk_detalle_variante` FOREIGN KEY (`id_variante`) REFERENCES `variante` (`id_variante`)
    ON DELETE RESTRICT ON UPDATE RESTRICT   -- RF-21: no borrar con historial de pedidos
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- movimiento_stock = kardex inmutable. DESCUENTO_PEDIDO lo genera SOLO el trigger de
-- pedido al confirmar (RF-27); UNIQUE(id_detalle) impide descontar dos veces.
-- NOTA DE DISEÑO: InnoDB NO activa triggers en borrados en cascada. Por eso fk_mov_variante
-- conserva ON DELETE CASCADE de forma deliberada: solo puede borrarse una variante que nunca
-- fue pedida (fk_detalle_variante es RESTRICT, RF-21), así que lo único que se elimina junto
-- con ella son sus movimientos INICIAL/AJUSTE. Todo movimiento ligado a un pedido
-- (DESCUENTO_PEDIDO) bloquea el borrado. Un DELETE directo sí lo frena trg_mov_inmutable_del.
CREATE TABLE IF NOT EXISTS `movimiento_stock` (
  `id_movimiento`   INT          NOT NULL AUTO_INCREMENT,
  `tipo_movimiento` VARCHAR(20)  NOT NULL,
  `cantidad`        INT UNSIGNED NOT NULL,
  `fecha`           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `motivo`          VARCHAR(255) NULL DEFAULT NULL,
  `id_variante`     INT          NOT NULL,
  `id_detalle`      INT          NULL DEFAULT NULL,
  PRIMARY KEY (`id_movimiento`),
  UNIQUE KEY `uq_mov_detalle` (`id_detalle`),
  KEY `idx_mov_variante_fecha` (`id_variante`, `fecha`),
  CONSTRAINT `ck_mov_tipo` CHECK (`tipo_movimiento` IN ('INICIAL','AJUSTE_ENTRADA','AJUSTE_SALIDA','DESCUENTO_PEDIDO')),
  CONSTRAINT `ck_mov_cantidad` CHECK (`cantidad` > 0),
  CONSTRAINT `ck_mov_detalle_coherente` CHECK (
        (`tipo_movimiento` =  'DESCUENTO_PEDIDO' AND `id_detalle` IS NOT NULL)
     OR (`tipo_movimiento` <> 'DESCUENTO_PEDIDO' AND `id_detalle` IS NULL)),
  CONSTRAINT `fk_mov_variante` FOREIGN KEY (`id_variante`) REFERENCES `variante` (`id_variante`)
    ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT `fk_mov_detalle` FOREIGN KEY (`id_detalle`) REFERENCES `detalle_pedido` (`id_detalle`)
    ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- una fila por DESTINATARIO (RF-35). Dos familias de aviso:
--  * de pedido  (tipo <> 'STOCK_BAJO'): id_pedido obligatorio, id_variante NULL.
--  * de stock   (tipo  = 'STOCK_BAJO'): id_variante obligatorio, id_pedido NULL (RF-28);
--    la genera el trigger trg_variante_alerta_stock_bajo.
-- fecha_envio NULL mientras no se envíe.
CREATE TABLE IF NOT EXISTS `notificacion` (
  `id_notificacion` INT         NOT NULL AUTO_INCREMENT,
  `tipo`            VARCHAR(30) NOT NULL,
  `fecha_creacion`  DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_envio`     DATETIME    NULL DEFAULT NULL,
  `estado_envio`    VARCHAR(20) NOT NULL DEFAULT 'PENDIENTE',
  `id_pedido`       INT         NULL DEFAULT NULL,
  `id_variante`     INT         NULL DEFAULT NULL,
  `id_destinatario` INT         NOT NULL COMMENT 'FK a usuario que recibe el correo',
  PRIMARY KEY (`id_notificacion`),
  KEY `idx_notif_pedido` (`id_pedido`),
  KEY `idx_notif_variante` (`id_variante`),
  KEY `idx_notif_destinatario` (`id_destinatario`, `estado_envio`),
  KEY `idx_notif_cola` (`estado_envio`, `fecha_creacion`),   -- cola de envío asíncrono (RNF-08)
  CONSTRAINT `ck_notif_tipo` CHECK (`tipo` IN ('SOLICITUD_RECIBIDA','COTIZACION_ENVIADA','PEDIDO_CONFIRMADO','PEDIDO_RECHAZADO','PEDIDO_CANCELADO','STOCK_BAJO')),
  CONSTRAINT `ck_notif_estado_envio` CHECK (`estado_envio` IN ('PENDIENTE','ENVIADA','FALLIDA')),
  CONSTRAINT `ck_notif_fecha_envio` CHECK ((`estado_envio` = 'ENVIADA' AND `fecha_envio` IS NOT NULL)
                                        OR (`estado_envio` <> 'ENVIADA')),
  CONSTRAINT `ck_notif_referencia` CHECK (
        (`tipo` =  'STOCK_BAJO' AND `id_variante` IS NOT NULL AND `id_pedido`   IS NULL)
     OR (`tipo` <> 'STOCK_BAJO' AND `id_pedido`   IS NOT NULL AND `id_variante` IS NULL)),
  CONSTRAINT `fk_notif_pedido` FOREIGN KEY (`id_pedido`) REFERENCES `pedido` (`id_pedido`)
    ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT `fk_notif_variante` FOREIGN KEY (`id_variante`) REFERENCES `variante` (`id_variante`)
    ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT `fk_notif_destinatario` FOREIGN KEY (`id_destinatario`) REFERENCES `usuario` (`id_usuario`)
    ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- (Funciones, triggers, vistas y procedimientos están en SP_Funciones_Trigger_V7.sql)


-- =====================================================================
-- 7. DATOS INICIALES (re-ejecutables): roles, permisos y su asignación
-- =====================================================================
INSERT IGNORE INTO `rol` (`nombre`, `estado`) VALUES
  ('ADMINISTRADOR','ACTIVO'), ('EMPRENDEDOR','ACTIVO'), ('CLIENTE','ACTIVO');

INSERT IGNORE INTO `permiso` (`nombre`, `descripcion`) VALUES
  ('USUARIO_GESTIONAR',           'Administrar usuarios y su estado (Visión: Administrador)'),
  ('ROL_PERMISO_GESTIONAR',       'Asignar roles y permisos (RNF-13)'),
  ('TIENDA_MODERAR',              'Suspender o reactivar locales virtuales'),
  ('AUDITORIA_CONSULTAR',         'Consultar registros de auditoría, intentos de login y errores (RNF-15)'),
  ('CATEGORIA_GESTIONAR',         'Registrar y editar categorías (RF-22, RF-23)'),
  ('CATEGORIA_CONSULTAR',         'Consultar el árbol de categorías (RF-24)'),
  ('TIENDA_PERSONALIZAR',         'Crear y personalizar el local propio: URL, identidad visual, contacto y redes (RF-05, RF-06, RF-07)'),
  ('PRODUCTO_REGISTRAR',          'Registrar producto base, categorías, etiquetas, variantes, precios e imágenes (RF-03, RF-13 a RF-17)'),
  ('PRODUCTO_MODIFICAR',          'Modificar producto y cambiar su estado (RF-19, RF-20)'),
  ('PRODUCTO_ELIMINAR',           'Eliminar productos sin historial de pedidos (RF-21)'),
  ('INVENTARIO_GESTIONAR',        'Stock inicial, ajustes manuales y umbral de alerta de stock bajo (RF-25, RF-26, RF-28)'),
  ('INVENTARIO_CONSULTAR',        'Consultar existencias de la tienda (RF-29)'),
  ('SINCRONIZACION_EJECUTAR',     'Importar productos desde redes sociales y confirmar borradores (RF-09 a RF-12, RF-40)'),
  ('SINCRONIZACION_HISTORIAL',    'Consultar el historial de sincronizaciones (RF-39)'),
  ('PEDIDO_SOLICITAR',            'Crear solicitudes de pedido (RF-30)'),
  ('PEDIDO_RESPONDER_COTIZACION', 'Aceptar o rechazar una cotización (RF-33)'),
  ('PEDIDO_RECIBIR',              'Ver el panel de solicitudes recibidas (RF-31)'),
  ('PEDIDO_COTIZAR',              'Cotizar solicitudes (RF-32)'),
  ('PEDIDO_CANCELAR',             'Cancelar pedidos aún no confirmados (RF-34)'),
  ('PEDIDO_CONSULTAR_PROPIOS',    'Ver estado e historial de los pedidos propios (RF-34, RF-38)'),
  ('PEDIDO_DESCARGAR_PDF',        'Descargar el PDF de resumen del pedido confirmado (RF-36)'),
  ('PEDIDO_CONTACTAR_WHATSAPP',   'Contactar a la tienda por WhatsApp (RF-37)'),
  ('NOTIFICACION_RECIBIR',        'Recibir notificaciones por cambio de estado (RF-35) y alertas de stock bajo (RF-28)'),
  ('CATALOGO_EXPLORAR',           'Explorar catálogo global y locales estando autenticado (RF-01 a RF-04, RF-08)');

INSERT IGNORE INTO `rol_permiso` (`id_rol`, `id_permiso`)
SELECT r.id_rol, p.id_permiso
  FROM rol r JOIN permiso p
 WHERE (r.nombre, p.nombre) IN (
   ('ADMINISTRADOR','USUARIO_GESTIONAR'), ('ADMINISTRADOR','ROL_PERMISO_GESTIONAR'),
   ('ADMINISTRADOR','TIENDA_MODERAR'),    ('ADMINISTRADOR','AUDITORIA_CONSULTAR'),
   ('ADMINISTRADOR','CATEGORIA_GESTIONAR'), ('ADMINISTRADOR','CATEGORIA_CONSULTAR'),
   ('ADMINISTRADOR','CATALOGO_EXPLORAR'),
   ('EMPRENDEDOR','TIENDA_PERSONALIZAR'), ('EMPRENDEDOR','CATEGORIA_CONSULTAR'),
   ('EMPRENDEDOR','PRODUCTO_REGISTRAR'),  ('EMPRENDEDOR','PRODUCTO_MODIFICAR'),
   ('EMPRENDEDOR','PRODUCTO_ELIMINAR'),   ('EMPRENDEDOR','INVENTARIO_GESTIONAR'),
   ('EMPRENDEDOR','INVENTARIO_CONSULTAR'), ('EMPRENDEDOR','SINCRONIZACION_EJECUTAR'),
   ('EMPRENDEDOR','SINCRONIZACION_HISTORIAL'), ('EMPRENDEDOR','PEDIDO_RECIBIR'),
   ('EMPRENDEDOR','PEDIDO_COTIZAR'),      ('EMPRENDEDOR','PEDIDO_CANCELAR'),
   ('EMPRENDEDOR','PEDIDO_CONSULTAR_PROPIOS'), ('EMPRENDEDOR','PEDIDO_DESCARGAR_PDF'),
   ('EMPRENDEDOR','NOTIFICACION_RECIBIR'), ('EMPRENDEDOR','CATALOGO_EXPLORAR'),
   ('CLIENTE','PEDIDO_SOLICITAR'),        ('CLIENTE','PEDIDO_RESPONDER_COTIZACION'),
   ('CLIENTE','PEDIDO_CANCELAR'),         ('CLIENTE','PEDIDO_CONSULTAR_PROPIOS'),
   ('CLIENTE','PEDIDO_DESCARGAR_PDF'),    ('CLIENTE','PEDIDO_CONTACTAR_WHATSAPP'),
   ('CLIENTE','NOTIFICACION_RECIBIR'),    ('CLIENTE','CATEGORIA_CONSULTAR'),
   ('CLIENTE','CATALOGO_EXPLORAR')
 );

SET SQL_MODE=@OLD_SQL_MODE;
SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS;
SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS;


-- #####################################################################
-- 2. ACTUALIZACION DE ESQUEMA (v7 + v8) - cada cambio se aplica solo si falta
-- #####################################################################
DELIMITER $$

DROP PROCEDURE IF EXISTS `v8_actualizar_esquema`$$
CREATE PROCEDURE `v8_actualizar_esquema`()
BEGIN
  -- ---- v7: indices ----
  IF NOT EXISTS (SELECT 1 FROM information_schema.STATISTICS
                  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'variante'
                    AND INDEX_NAME = 'idx_variante_precio') THEN
    ALTER TABLE `variante` ADD KEY `idx_variante_precio` (`precio`);
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.STATISTICS
                  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'notificacion'
                    AND INDEX_NAME = 'idx_notif_cola') THEN
    ALTER TABLE `notificacion` ADD KEY `idx_notif_cola` (`estado_envio`, `fecha_creacion`);
  END IF;

  -- ---- v8: producto.cantidad_mayorista (NULL = solo detal) ----
  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS
                  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'producto'
                    AND COLUMN_NAME = 'cantidad_mayorista') THEN
    ALTER TABLE `producto`
      ADD COLUMN `cantidad_mayorista` INT UNSIGNED NULL DEFAULT NULL
        COMMENT 'Desde esta cantidad por variante la venta es mayorista (se cotiza); NULL = solo detal'
        AFTER `codigo_referencia`;
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.CHECK_CONSTRAINTS
                  WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_NAME = 'ck_producto_mayorista') THEN
    ALTER TABLE `producto`
      ADD CONSTRAINT `ck_producto_mayorista` CHECK (`cantidad_mayorista` IS NULL OR `cantidad_mayorista` >= 2);
  END IF;

  -- ---- v8: pedido.tipo (los pedidos existentes quedan como MAYOR) ----
  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS
                  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pedido'
                    AND COLUMN_NAME = 'tipo') THEN
    ALTER TABLE `pedido`
      ADD COLUMN `tipo` VARCHAR(10) NOT NULL DEFAULT 'MAYOR'
        COMMENT 'NORMAL = compra directa (detal); MAYOR = por cotizacion'
        AFTER `estado`;
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.CHECK_CONSTRAINTS
                  WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_NAME = 'ck_pedido_tipo') THEN
    ALTER TABLE `pedido`
      ADD CONSTRAINT `ck_pedido_tipo` CHECK (`tipo` IN ('NORMAL','MAYOR'));
  END IF;

  -- ---- v8: CHECK de fechas y estados que ya distinguen el tipo ----
  -- Si el CHECK existe en su version antigua (no menciona "tipo"), se quita para poner el nuevo.
  IF EXISTS (SELECT 1 FROM information_schema.CHECK_CONSTRAINTS
              WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_NAME = 'ck_pedido_fechas'
                AND CHECK_CLAUSE NOT LIKE '%tipo%') THEN
    ALTER TABLE `pedido` DROP CHECK `ck_pedido_fechas`;
  END IF;
  IF EXISTS (SELECT 1 FROM information_schema.CHECK_CONSTRAINTS
              WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_NAME = 'ck_pedido_estado_fechas'
                AND CHECK_CLAUSE NOT LIKE '%tipo%') THEN
    ALTER TABLE `pedido` DROP CHECK `ck_pedido_estado_fechas`;
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.CHECK_CONSTRAINTS
                  WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_NAME = 'ck_pedido_fechas') THEN
    ALTER TABLE `pedido`
      ADD CONSTRAINT `ck_pedido_fechas` CHECK (
            (`fecha_cotizacion`   IS NULL OR `fecha_cotizacion`   >= `fecha_solicitud`)
        AND (`fecha_confirmacion` IS NULL OR `fecha_cotizacion`   IS NOT NULL OR `tipo` = 'NORMAL')
        AND (`fecha_confirmacion` IS NULL OR `fecha_cotizacion`   IS NULL     OR `fecha_confirmacion` >= `fecha_cotizacion`)
        AND (`fecha_confirmacion` IS NULL OR `fecha_confirmacion` >= `fecha_solicitud`)
        AND (`fecha_cierre`       IS NULL OR `fecha_cierre`       >= `fecha_solicitud`));
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.CHECK_CONSTRAINTS
                  WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_NAME = 'ck_pedido_estado_fechas') THEN
    ALTER TABLE `pedido`
      ADD CONSTRAINT `ck_pedido_estado_fechas` CHECK (
            (`estado` = 'SOLICITADO' AND `fecha_cotizacion` IS NULL     AND `fecha_confirmacion` IS NULL     AND `fecha_cierre` IS NULL)
         OR (`estado` = 'COTIZADO'   AND `tipo` = 'MAYOR' AND `fecha_cotizacion` IS NOT NULL AND `fecha_confirmacion` IS NULL AND `fecha_cierre` IS NULL)
         OR (`estado` = 'CONFIRMADO' AND `fecha_confirmacion` IS NOT NULL AND `fecha_cierre` IS NULL
             AND ((`tipo` = 'MAYOR'  AND `fecha_cotizacion` IS NOT NULL)
               OR (`tipo` = 'NORMAL' AND `fecha_cotizacion` IS NULL)))
         OR (`estado` = 'RECHAZADO'  AND `tipo` = 'MAYOR' AND `fecha_cotizacion` IS NOT NULL AND `fecha_confirmacion` IS NULL AND `fecha_cierre` IS NOT NULL)
         OR (`estado` = 'CANCELADO'  AND `fecha_confirmacion` IS NULL AND `fecha_cierre` IS NOT NULL));
  END IF;
END$$

DELIMITER ;

CALL `v8_actualizar_esquema`();
DROP PROCEDURE IF EXISTS `v8_actualizar_esquema`;

-- #####################################################################
-- 3. QUITAR LOS TRIGGERS ANTERIORES (se vuelven a crear completos en la seccion 5)
--    Motivo: asi los datos de prueba (seccion 4) entran sin que un trigger los frene.
--    No toca ningun dato.
-- #####################################################################
DROP TRIGGER IF EXISTS `trg_categoria_valida_admin_ins`;
DROP TRIGGER IF EXISTS `trg_categoria_no_autopadre`;
DROP TRIGGER IF EXISTS `trg_usuario_rol_no_retirar_en_uso`;
DROP TRIGGER IF EXISTS `trg_local_valida_emprendedor_ins`;
DROP TRIGGER IF EXISTS `trg_local_valida_emprendedor_upd`;
DROP TRIGGER IF EXISTS `trg_producto_nace_borrador`;
DROP TRIGGER IF EXISTS `trg_producto_valida_upd`;
DROP TRIGGER IF EXISTS `trg_pedido_valida_cliente_ins`;
DROP TRIGGER IF EXISTS `trg_pedido_valida_estado`;
DROP TRIGGER IF EXISTS `trg_pedido_descuenta_stock`;
DROP TRIGGER IF EXISTS `trg_detalle_valida_local`;
DROP TRIGGER IF EXISTS `trg_detalle_bloqueo_upd`;
DROP TRIGGER IF EXISTS `trg_detalle_bloqueo_del`;
DROP TRIGGER IF EXISTS `trg_mov_valida_ins`;
DROP TRIGGER IF EXISTS `trg_mov_actualiza_stock`;
DROP TRIGGER IF EXISTS `trg_variante_stock_protegido`;
DROP TRIGGER IF EXISTS `trg_variante_stock_inicial_cero`;
DROP TRIGGER IF EXISTS `trg_mov_inmutable_upd`;
DROP TRIGGER IF EXISTS `trg_mov_inmutable_del`;
DROP TRIGGER IF EXISTS `trg_notif_destinatario_ins`;
DROP TRIGGER IF EXISTS `trg_variante_alerta_stock_bajo`;
DROP TRIGGER IF EXISTS `trg_audit_inmutable_upd`;
DROP TRIGGER IF EXISTS `trg_audit_inmutable_del`;
DROP TRIGGER IF EXISTS `trg_rol_permiso_audit_ins`;
DROP TRIGGER IF EXISTS `trg_rol_permiso_audit_del`;

-- #####################################################################
-- 4. DATOS DE PRUEBA DE LA v7 - SOLO SI LA BASE ESTA VACIA
--    Si ya hay algun usuario o alguna tienda, esta seccion no hace nada (no pisa tus datos).
--    Se cargan antes de crear los triggers para que el stock, el kardex y las fechas queden
--    coherentes entre si. Contrasenas: hash Bcrypt de ejemplo ($2b$), igual para todos; Laravel
--    solo acepta $2y$, asi que despues ejecute la normalizacion con tinker.
--    Ids que usan las pruebas: tiendas 1 Nova Wear, 2 Calzado Urbano, 3 Cuero y Tradicion;
--    emprendedores 2, 3 y 4; variantes 7 (Tenis Runner) y 9 (Tenis Classic);
--    pedido 3 RECHAZADO y pedido 4 SOLICITADO de Calzado Urbano; producto 3 en BORRADOR.
-- #####################################################################
DELIMITER $$

DROP PROCEDURE IF EXISTS `v8_cargar_datos_demo`$$
CREATE PROCEDURE `v8_cargar_datos_demo`()
BEGIN
  IF NOT EXISTS (SELECT 1 FROM `usuario`) AND NOT EXISTS (SELECT 1 FROM `local_virtual`) THEN
    INSERT INTO `usuario` (`id_usuario`, `nombre`, `correo`, `contrasena`, `telefono`, `tipo_documento`, `numero_documento`) VALUES
      (1, 'Administrador Cleos', 'admin@cleos.com', '$2b$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', '3000000001', 'CC', '1000000001'),
      (2, 'Laura Gómez', 'laura.gomez@novawear.com', '$2b$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', '3101110002', 'CC', '1000000002'),
      (3, 'Andrés Ruiz', 'andres.ruiz@calzadourbano.com', '$2b$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', '3102220003', 'CC', '1000000003'),
      (4, 'Marta Peña', 'marta.pena@cueroytradicion.com', '$2b$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', '3103330004', 'CC', '1000000004'),
      (5, 'Camila Torres', 'camila.torres@correo.com', '$2b$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', '3204440005', 'CC', '1000000005'),
      (6, 'Juan Pérez', 'juan.perez@correo.com', '$2b$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', '3205550006', 'CC', '1000000006'),
      (7, 'Sofía Ramírez', 'sofia.ramirez@correo.com', '$2b$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', '3206660007', 'CE', '2000000007'),
      (8, 'Diego Castro', 'diego.castro@correo.com', '$2b$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', '3207770008', 'CC', '1000000008');

    INSERT INTO `usuario_rol` (`id_usuario`, `id_rol`) SELECT 1, id_rol FROM `rol` WHERE nombre = 'ADMINISTRADOR';
    INSERT INTO `usuario_rol` (`id_usuario`, `id_rol`) SELECT 2, id_rol FROM `rol` WHERE nombre = 'EMPRENDEDOR';
    INSERT INTO `usuario_rol` (`id_usuario`, `id_rol`) SELECT 3, id_rol FROM `rol` WHERE nombre = 'EMPRENDEDOR';
    INSERT INTO `usuario_rol` (`id_usuario`, `id_rol`) SELECT 4, id_rol FROM `rol` WHERE nombre = 'EMPRENDEDOR';
    INSERT INTO `usuario_rol` (`id_usuario`, `id_rol`) SELECT 5, id_rol FROM `rol` WHERE nombre = 'CLIENTE';
    INSERT INTO `usuario_rol` (`id_usuario`, `id_rol`) SELECT 6, id_rol FROM `rol` WHERE nombre = 'CLIENTE';
    INSERT INTO `usuario_rol` (`id_usuario`, `id_rol`) SELECT 7, id_rol FROM `rol` WHERE nombre = 'CLIENTE';
    INSERT INTO `usuario_rol` (`id_usuario`, `id_rol`) SELECT 8, id_rol FROM `rol` WHERE nombre = 'CLIENTE';

    INSERT INTO `categoria` (`id_categoria`, `nombre`, `descripcion`, `id_categoria_padre`, `id_administrador`) VALUES
      (1, 'Ropa', 'Prendas de vestir', NULL, 1),
      (2, 'Calzado', 'Zapatos y tenis', NULL, 1),
      (3, 'Accesorios', 'Complementos y marroquinería', NULL, 1),
      (4, 'Camisetas', 'Camisetas y buzos', 1, 1),
      (5, 'Tenis', 'Tenis deportivos y casuales', 2, 1),
      (6, 'Marroquinería', 'Billeteras y cinturones', 3, 1);

    INSERT INTO `local_virtual` (`id_local`, `nombre_tienda`, `url_tienda`, `descripcion`, `telefono_whatsapp`, `eslogan`, `color_primario`, `color_secundario`, `historia_marca`, `direccion`, `ciudad`, `id_emprendedor`) VALUES
      (1, 'Nova Wear', 'nova-wear', 'Ropa urbana de algodón', '+573101110002', 'Viste tu estilo', '#1F2937', '#F59E0B', 'Nova Wear nació en 2024 como un taller familiar de camisetas estampadas.', 'Cra 27 # 45-10', 'Bucaramanga', 2),
      (2, 'Calzado Urbano', 'calzado-urbano', 'Tenis para el día a día', '+573102220003', 'Camina con actitud', '#111827', '#10B981', 'Calzado Urbano reúne diseños propios de tenis deportivos y clásicos.', 'Calle 36 # 20-15', 'Bucaramanga', 3),
      (3, 'Cuero y Tradición', 'cuero-y-tradicion', 'Marroquinería artesanal', '+573103330004', 'Hecho a mano', '#78350F', '#D97706', 'Tres generaciones trabajando el cuero en Girón.', 'Cra 25 # 30-05', 'Girón', 4);

    INSERT INTO `red_social_local` (`id_red`, `plataforma`, `url`, `id_local`) VALUES
      (1, 'INSTAGRAM', 'https://www.instagram.com/novawear', 1),
      (2, 'FACEBOOK', 'https://www.facebook.com/novawear', 1),
      (3, 'INSTAGRAM', 'https://www.instagram.com/calzadourbano', 2),
      (4, 'TIKTOK', 'https://www.tiktok.com/@cueroytradicion', 3);

    INSERT INTO `importacion_catalogo` (`id_importacion`, `fecha_solicitud`, `url_red_social`, `estado`, `mensaje_resultado`, `id_local`) VALUES
      (1, '2026-09-20 10:00:00', 'https://www.instagram.com/p/CzA1runner', 'EXITOSA', '2 productos extraídos', 2),
      (2, '2026-09-25 16:30:00', 'https://www.instagram.com/p/CzA1runner', 'DUPLICADA', 'Enlace ya sincronizado previamente (RF-40); confirme si desea continuar', 2),
      (3, '2026-09-22 09:15:00', 'https://www.instagram.com/p/CzB2privada', 'FALLIDA', 'La publicación es privada o no responde', 1),
      (4, '2026-09-28 11:45:00', 'https://www.instagram.com/p/CzC3billetera', 'EXITOSA', '1 producto extraído', 3),
      (5, '2026-09-30 14:20:00', 'https://www.instagram.com/p/CzD4chaqueta', 'EXITOSA', '1 borrador extraído', 1);

    INSERT INTO `producto` (`id_producto`, `nombre`, `descripcion`, `marca`, `codigo_referencia`, `estado`, `id_local`, `id_importacion`) VALUES
      (1, 'Camiseta Básica Algodón', 'Camiseta de algodón peinado, corte regular', 'Nova', 'NW-CAM-001', 'ACTIVO', 1, NULL),
      (2, 'Hoodie Oversize', 'Buzo con capucha de algodón afelpado', 'Nova', 'NW-HOO-001', 'ACTIVO', 1, NULL),
      (3, 'Chaqueta Denim', 'Borrador importado, falta precio y variantes', 'Nova', 'NW-CHA-001', 'BORRADOR', 1, 5),
      (4, 'Tenis Runner', 'Tenis deportivos livianos para correr', 'UrbanStep', 'CU-RUN-001', 'ACTIVO', 2, 1),
      (5, 'Tenis Classic', 'Tenis clásicos en cuero sintético para uso diario', 'UrbanStep', 'CU-CLA-001', 'ACTIVO', 2, 1),
      (6, 'Billetera Cuero Artesanal', 'Billetera de cuero natural cosida a mano', 'Cuero y Tradición', 'CT-BIL-001', 'ACTIVO', 3, 4),
      (7, 'Cinturón Cuero Trenzado', 'Cinturón de cuero trenzado con hebilla de latón', 'Cuero y Tradición', 'CT-CIN-001', 'ACTIVO', 3, NULL);

    INSERT INTO `categoria_producto` (`id_producto`, `id_categoria`) VALUES
      (1, 4),
      (2, 1),
      (4, 5),
      (5, 5),
      (6, 6),
      (7, 6);

    INSERT INTO `etiqueta` (`id_etiqueta`, `nombre`) VALUES
      (1, 'cuero'),
      (2, 'deportivo'),
      (3, 'algodón'),
      (4, 'urbano'),
      (5, 'artesanal');

    INSERT INTO `producto_etiqueta` (`id_producto`, `id_etiqueta`) VALUES
      (5, 1),
      (5, 4),
      (6, 1),
      (6, 5),
      (7, 1),
      (7, 5),
      (4, 2),
      (1, 3),
      (2, 3),
      (2, 4);

    -- stock_actual coincide con el kardex de la sección movimiento_stock (verificado al generar el script)
    INSERT INTO `variante` (`id_variante`, `talla`, `color`, `material`, `precio`, `stock_actual`, `stock_minimo`, `id_producto`) VALUES
      (1, 'M', 'Blanco', 'Algodón', 25000, 23, 5, 1),
      (2, 'L', 'Blanco', 'Algodón', 25000, 14, 5, 1),
      (3, 'M', 'Negro', 'Algodón', 28000, 8, 3, 1),
      (4, 'M', 'Gris', 'Algodón', 85000, 8, 3, 2),
      (5, 'L', 'Gris', 'Algodón', 85000, 6, 3, 2),
      (6, '40', 'Negro', NULL, 180000, 4, 2, 4),
      (7, '41', 'Negro', NULL, 180000, 6, 3, 4),
      (8, '42', 'Blanco', NULL, 185000, 4, 2, 4),
      (9, '40', 'Blanco', 'Cuero sintético', 160000, 5, 2, 5),
      (10, '41', 'Blanco', 'Cuero sintético', 160000, 3, 3, 5),
      (11, 'Único', 'Café', 'Cuero', 90000, 8, 3, 6),
      (12, 'M', 'Café', 'Cuero', 60000, 0, 2, 7),
      (13, 'L', 'Café', 'Cuero', 65000, 4, 2, 7);

    INSERT INTO `imagen` (`url_imagen`, `orden`, `id_producto`, `id_variante`) VALUES
      ('https://cdn.cleos.com/nova/camiseta-1.jpg', 1, 1, NULL),
      ('https://cdn.cleos.com/nova/camiseta-2.jpg', 2, 1, NULL),
      ('https://cdn.cleos.com/nova/camiseta-blanca-m.jpg', 1, 1, 1),
      ('https://cdn.cleos.com/nova/hoodie-1.jpg', 1, 2, NULL),
      ('https://cdn.cleos.com/urbano/runner-1.jpg', 1, 4, NULL),
      ('https://cdn.cleos.com/urbano/classic-1.jpg', 1, 5, NULL),
      ('https://cdn.cleos.com/cuero/billetera-1.jpg', 1, 6, NULL),
      ('https://cdn.cleos.com/cuero/cinturon-1.jpg', 1, 7, NULL);

    INSERT INTO `pedido` (`id_pedido`, `estado`, `fecha_solicitud`, `fecha_cotizacion`, `plazo_estimado`, `condiciones_cotizacion`, `fecha_confirmacion`, `fecha_cierre`, `motivo_cierre`, `url_pdf_resumen`, `id_cliente`, `id_local`) VALUES
      (1, 'CONFIRMADO', '2026-09-26 09:00:00', '2026-09-26 15:00:00', '2026-10-03', 'Entrega en 5 días hábiles. Pago contra entrega.', '2026-09-27 10:00:00', NULL, NULL, 'https://cdn.cleos.com/pdf/pedido-1.pdf', 5, 1),
      (2, 'CONFIRMADO', '2026-09-29 11:00:00', '2026-09-29 17:00:00', '2026-10-06', 'Envío a cargo del comprador.', '2026-09-30 08:30:00', NULL, NULL, 'https://cdn.cleos.com/pdf/pedido-2.pdf', 6, 2),
      (3, 'RECHAZADO', '2026-10-01 10:00:00', '2026-10-01 14:00:00', '2026-10-08', 'Pago anticipado del 50%.', NULL, '2026-10-02 09:00:00', 'Precio alto', NULL, 7, 2),
      (4, 'SOLICITADO', '2026-10-09 18:00:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6, 2),
      (5, 'COTIZADO', '2026-10-08 12:00:00', '2026-10-08 16:00:00', '2026-10-15', 'Entrega en Girón o envío a convenir.', NULL, NULL, NULL, NULL, 5, 3),
      (6, 'CANCELADO', '2026-10-03 13:00:00', NULL, NULL, NULL, NULL, '2026-10-03 18:00:00', 'Cambié de opinión', NULL, 7, 1),
      (7, 'CONFIRMADO', '2026-10-05 10:00:00', '2026-10-05 12:00:00', '2026-10-12', 'Pago contra entrega.', '2026-10-06 09:00:00', NULL, NULL, 'https://cdn.cleos.com/pdf/pedido-7.pdf', 5, 3);

    INSERT INTO `detalle_pedido` (`id_detalle`, `id_pedido`, `id_variante`, `precio_unitario`, `cantidad_solicitada`, `cantidad_cotizada`) VALUES
      (1, 1, 1, 25000, 2, 2),
      (2, 1, 4, 85000, 2, 2),
      (3, 2, 6, 180000, 1, 1),
      (4, 3, 8, 185000, 1, 1),
      (5, 4, 7, 180000, 1, NULL),
      (6, 5, 11, 90000, 1, 1),
      (7, 6, 3, 28000, 1, NULL),
      (8, 7, 11, 90000, 2, 2);

    INSERT INTO `movimiento_stock` (`id_variante`, `tipo_movimiento`, `cantidad`, `fecha`, `motivo`, `id_detalle`) VALUES
      (1, 'INICIAL', 20, '2026-09-10 08:00:00', 'Stock inicial', NULL),
      (2, 'INICIAL', 15, '2026-09-10 08:01:00', 'Stock inicial', NULL),
      (3, 'INICIAL', 8, '2026-09-10 08:02:00', 'Stock inicial', NULL),
      (4, 'INICIAL', 10, '2026-09-10 08:03:00', 'Stock inicial', NULL),
      (5, 'INICIAL', 6, '2026-09-10 08:04:00', 'Stock inicial', NULL),
      (6, 'INICIAL', 5, '2026-09-12 09:00:00', 'Stock inicial', NULL),
      (7, 'INICIAL', 6, '2026-09-12 09:01:00', 'Stock inicial', NULL),
      (8, 'INICIAL', 4, '2026-09-12 09:02:00', 'Stock inicial', NULL),
      (9, 'INICIAL', 5, '2026-09-12 09:03:00', 'Stock inicial', NULL),
      (10, 'INICIAL', 3, '2026-09-12 09:04:00', 'Stock inicial', NULL),
      (11, 'INICIAL', 10, '2026-09-14 10:00:00', 'Stock inicial', NULL),
      (13, 'INICIAL', 4, '2026-09-14 10:01:00', 'Stock inicial', NULL),
      (1, 'DESCUENTO_PEDIDO', 2, '2026-09-27 10:00:00', 'Pedido confirmado #1', 1),
      (4, 'DESCUENTO_PEDIDO', 2, '2026-09-27 10:00:00', 'Pedido confirmado #1', 2),
      (6, 'DESCUENTO_PEDIDO', 1, '2026-09-30 08:30:00', 'Pedido confirmado #2', 3),
      (1, 'AJUSTE_ENTRADA', 5, '2026-10-01 09:00:00', 'Reposición de proveedor', NULL),
      (2, 'AJUSTE_SALIDA', 1, '2026-10-02 09:00:00', 'Merma por prenda dañada', NULL),
      (11, 'DESCUENTO_PEDIDO', 2, '2026-10-06 09:00:00', 'Pedido confirmado #7', 8);

    INSERT INTO `notificacion` (`tipo`, `fecha_creacion`, `fecha_envio`, `estado_envio`, `id_pedido`, `id_variante`, `id_destinatario`) VALUES
      ('SOLICITUD_RECIBIDA', '2026-09-26 09:00:00', '2026-09-26 09:01:00', 'ENVIADA', 1, NULL, 2),
      ('COTIZACION_ENVIADA', '2026-09-26 15:00:00', '2026-09-26 15:01:00', 'ENVIADA', 1, NULL, 5),
      ('PEDIDO_CONFIRMADO', '2026-09-27 10:00:00', '2026-09-27 10:01:00', 'ENVIADA', 1, NULL, 5),
      ('PEDIDO_CONFIRMADO', '2026-09-27 10:00:00', '2026-09-27 10:01:00', 'ENVIADA', 1, NULL, 2),
      ('PEDIDO_RECHAZADO', '2026-10-02 09:00:00', NULL, 'FALLIDA', 3, NULL, 7),
      ('PEDIDO_RECHAZADO', '2026-10-02 09:00:00', '2026-10-02 09:01:00', 'ENVIADA', 3, NULL, 3),
      ('SOLICITUD_RECIBIDA', '2026-10-09 18:00:00', NULL, 'PENDIENTE', 4, NULL, 3),
      ('COTIZACION_ENVIADA', '2026-10-08 16:00:00', NULL, 'PENDIENTE', 5, NULL, 5),
      ('STOCK_BAJO', '2026-10-09 08:00:00', NULL, 'PENDIENTE', NULL, 10, 3),
      ('PEDIDO_CANCELADO', '2026-10-03 18:00:00', '2026-10-03 18:01:00', 'ENVIADA', 6, NULL, 2);

    INSERT INTO `registro_auditoria` (`fecha`, `tipo_evento`, `descripcion`, `ip_origen`, `correo_intentado`, `id_usuario`) VALUES
      ('2026-10-01 07:55:00', 'LOGIN_EXITOSO', 'Inicio de sesión correcto', '190.10.20.30', 'laura.gomez@novawear.com', 2),
      ('2026-10-02 22:10:00', 'LOGIN_FALLIDO', 'Contraseña incorrecta', '181.50.60.70', 'camila.torres@correo.com', 5),
      ('2026-10-02 22:11:00', 'LOGIN_FALLIDO', 'Contraseña incorrecta', '181.50.60.70', 'camila.torres@correo.com', 5),
      ('2026-10-03 03:00:00', 'LOGIN_FALLIDO', 'Cuenta inexistente', '45.70.80.90', 'nadie@correo.com', NULL),
      ('2026-10-03 03:01:00', 'LOGIN_FALLIDO', 'Cuenta inexistente', '45.70.80.90', 'nadie@correo.com', NULL),
      ('2026-10-04 10:00:00', 'ACCESO_DENEGADO', 'Cliente intentó abrir el panel administrativo', '181.50.60.70', 'camila.torres@correo.com', 5);
  END IF;
END$$

DELIMITER ;

CALL `v8_cargar_datos_demo`();
DROP PROCEDURE IF EXISTS `v8_cargar_datos_demo`;

-- #####################################################################
-- 5. FUNCIONES, TRIGGERS, VISTAS Y PROCEDIMIENTOS (v7 con los cambios de la v8)
--    Todo es DROP IF EXISTS + CREATE (o CREATE OR REPLACE): re-ejecutable.
-- #####################################################################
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

-- trg_pedido_valida_estado: igual que v7 mas:
--   * el tipo no cambia;
--   * una compra NORMAL pasa de SOLICITADO directo a CONFIRMADO (con la cantidad completa) o CANCELADO;
--   * una compra MAYOR sigue el flujo con cotizacion y no puede saltarse la cotizacion.
DROP TRIGGER IF EXISTS `trg_pedido_valida_estado`$$
CREATE TRIGGER `trg_pedido_valida_estado` BEFORE UPDATE ON `pedido`
FOR EACH ROW
BEGIN
  IF NEW.id_cliente <> OLD.id_cliente OR NEW.id_local <> OLD.id_local THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No se puede cambiar el cliente ni el local de un pedido';
  END IF;
  IF NEW.tipo <> OLD.tipo THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El tipo de pedido (NORMAL o MAYOR) no se puede cambiar';
  END IF;

  -- la cotizacion queda congelada una vez enviada
  IF OLD.estado <> 'SOLICITADO' AND (
        NOT (NEW.plazo_estimado         <=> OLD.plazo_estimado)
     OR NOT (NEW.condiciones_cotizacion <=> OLD.condiciones_cotizacion)
     OR NOT (NEW.fecha_cotizacion       <=> OLD.fecha_cotizacion)) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La cotizacion ya fue enviada y no se puede modificar';
  END IF;

  IF NEW.estado <> OLD.estado THEN
    IF NOT (
         (OLD.estado = 'SOLICITADO' AND NEW.estado = 'COTIZADO'   AND NEW.tipo = 'MAYOR')
      OR (OLD.estado = 'SOLICITADO' AND NEW.estado = 'CONFIRMADO' AND NEW.tipo = 'NORMAL')
      OR (OLD.estado = 'SOLICITADO' AND NEW.estado = 'CANCELADO')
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

    -- compra NORMAL: se confirma con la cantidad completa que pidio el cliente
    IF NEW.estado = 'CONFIRMADO' AND OLD.estado = 'SOLICITADO' THEN
      IF NOT EXISTS (SELECT 1 FROM detalle_pedido WHERE id_pedido = NEW.id_pedido) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El pedido no tiene items';
      END IF;
      IF EXISTS (SELECT 1 FROM detalle_pedido
                  WHERE id_pedido = NEW.id_pedido
                    AND (cantidad_cotizada IS NULL OR cantidad_cotizada <> cantidad_solicitada)) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'En una compra normal se confirma la cantidad completa pedida';
      END IF;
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
-- trg_detalle_valida_local: igual que v7 mas dos reglas para compras NORMAL:
--   * si la cantidad alcanza el minimo mayorista del producto, el pedido debe ser MAYOR;
--   * el precio es siempre el publicado (variante.precio), no se puede alterar.
DROP TRIGGER IF EXISTS `trg_detalle_valida_local`$$
CREATE TRIGGER `trg_detalle_valida_local` BEFORE INSERT ON `detalle_pedido`
FOR EACH ROW
BEGIN
  DECLARE v_local_pedido INT;
  DECLARE v_estado_pedido VARCHAR(20);
  DECLARE v_tipo_pedido VARCHAR(10);
  DECLARE v_local_producto INT;
  DECLARE v_estado_producto VARCHAR(20);
  DECLARE v_umbral INT UNSIGNED;
  DECLARE v_precio_publicado DECIMAL(10,2);

  SELECT id_local, estado, tipo INTO v_local_pedido, v_estado_pedido, v_tipo_pedido
    FROM pedido WHERE id_pedido = NEW.id_pedido;
  SELECT p.id_local, p.estado, p.cantidad_mayorista, v.precio
    INTO v_local_producto, v_estado_producto, v_umbral, v_precio_publicado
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
  IF v_tipo_pedido = 'NORMAL' THEN
    IF v_umbral IS NOT NULL AND NEW.cantidad_solicitada >= v_umbral THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La cantidad alcanza el minimo mayorista del producto: el pedido debe ser MAYOR (cotizacion)';
    END IF;
    IF NEW.precio_unitario <> v_precio_publicado THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'En una compra normal el precio es el publicado';
    END IF;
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
-- v8: agrega la columna tipo (NORMAL o MAYOR).
CREATE OR REPLACE VIEW `v_pedidos_resumen` AS
SELECT p.id_pedido, p.estado, p.tipo, p.fecha_solicitud, p.fecha_cotizacion, p.fecha_confirmacion, p.fecha_cierre,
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
 GROUP BY p.id_pedido, p.estado, p.tipo, p.fecha_solicitud, p.fecha_cotizacion, p.fecha_confirmacion,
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
-- 4. PROCEDIMIENTOS ALMACENADOS (10: los 9 de v7 + sp_comprar_directo de v8)
-- #####################################################################
DELIMITER $$

-- =====================================================================
-- C. PROCEDIMIENTOS ALMACENADOS (10)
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
-- 6. PROCEDIMIENTO NUEVO v8: sp_comprar_directo (compra NORMAL de una variante)
--    Crea el pedido NORMAL, congela el precio publicado, fija la cantidad completa y lo CONFIRMA.
--    El trigger descuenta el stock; si no alcanza, falla todo y no queda nada.
--    Avisa al cliente y al emprendedor (RF-35). La aplicacion web hace lo mismo para varias
--    variantes dentro de una transaccion.
-- #####################################################################
DELIMITER $$

DROP PROCEDURE IF EXISTS `sp_comprar_directo`$$
CREATE PROCEDURE `sp_comprar_directo`(
  IN  p_id_cliente INT, IN p_id_variante INT, IN p_cantidad INT,
  OUT p_id_pedido INT)
BEGIN
  DECLARE v_local  INT DEFAULT NULL;
  DECLARE v_dueno  INT;
  DECLARE v_precio DECIMAL(10,2);
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  IF p_cantidad IS NULL OR p_cantidad < 1 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La cantidad debe ser al menos 1';
  END IF;

  SELECT p.id_local, v.precio, l.id_emprendedor INTO v_local, v_precio, v_dueno
    FROM variante v
    JOIN producto p      ON p.id_producto = v.id_producto
    JOIN local_virtual l ON l.id_local    = p.id_local
   WHERE v.id_variante = p_id_variante;
  IF v_local IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La variante indicada no existe';
  END IF;

  START TRANSACTION;
    INSERT INTO pedido (id_cliente, id_local, tipo) VALUES (p_id_cliente, v_local, 'NORMAL');
    SET p_id_pedido = LAST_INSERT_ID();

    INSERT INTO detalle_pedido (precio_unitario, cantidad_solicitada, id_pedido, id_variante)
    VALUES (v_precio, p_cantidad, p_id_pedido, p_id_variante);

    UPDATE detalle_pedido SET cantidad_cotizada = cantidad_solicitada WHERE id_pedido = p_id_pedido;
    UPDATE pedido SET estado = 'CONFIRMADO' WHERE id_pedido = p_id_pedido;   -- trigger descuenta stock

    INSERT INTO notificacion (tipo, id_pedido, id_destinatario) VALUES ('PEDIDO_CONFIRMADO', p_id_pedido, p_id_cliente);
    INSERT INTO notificacion (tipo, id_pedido, id_destinatario) VALUES ('PEDIDO_CONFIRMADO', p_id_pedido, v_dueno);
  COMMIT;
END$$

DELIMITER ;

-- #####################################################################
-- 7. VERIFICACION: todas las filas de la columna "estado" deben decir OK
-- #####################################################################
SELECT 'Columna producto.cantidad_mayorista' AS comprobacion,
       IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME = 'producto' AND COLUMN_NAME = 'cantidad_mayorista') = 1, 'OK', 'FALTA') AS estado
UNION ALL
SELECT 'Columna pedido.tipo',
       IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME = 'pedido' AND COLUMN_NAME = 'tipo') = 1, 'OK', 'FALTA')
UNION ALL
SELECT 'CHECK de pedido con tipo (2 esperados)',
       IF((SELECT COUNT(*) FROM information_schema.CHECK_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE()
            AND CONSTRAINT_NAME IN ('ck_pedido_fechas','ck_pedido_estado_fechas')
            AND CHECK_CLAUSE LIKE '%tipo%') = 2, 'OK', 'FALTA')
UNION ALL
SELECT 'Indices v7 (idx_variante_precio, idx_notif_cola)',
       IF((SELECT COUNT(DISTINCT INDEX_NAME) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE()
            AND INDEX_NAME IN ('idx_variante_precio','idx_notif_cola')) = 2, 'OK', 'FALTA')
UNION ALL
SELECT 'Triggers (25 esperados)',
       IF((SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE()) = 25, 'OK',
          CONCAT('HAY ', (SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE())))
UNION ALL
SELECT 'Procedimientos sp_* (10 esperados)',
       IF((SELECT COUNT(*) FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = DATABASE()
            AND ROUTINE_TYPE = 'PROCEDURE' AND ROUTINE_NAME LIKE 'sp\\_%') = 10, 'OK',
          CONCAT('HAY ', (SELECT COUNT(*) FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = DATABASE()
            AND ROUTINE_TYPE = 'PROCEDURE' AND ROUTINE_NAME LIKE 'sp\\_%')))
UNION ALL
SELECT 'Funciones fn_* (6 esperadas)',
       IF((SELECT COUNT(*) FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = DATABASE()
            AND ROUTINE_TYPE = 'FUNCTION' AND ROUTINE_NAME LIKE 'fn\\_%') = 6, 'OK', 'FALTA')
UNION ALL
SELECT 'Vistas v_* (3 esperadas)',
       IF((SELECT COUNT(*) FROM information_schema.VIEWS WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME LIKE 'v\\_%') = 3, 'OK', 'FALTA')
UNION ALL
SELECT 'Pedidos por tipo (informativo)',
       (SELECT IFNULL(GROUP_CONCAT(CONCAT(tipo, ': ', n) SEPARATOR ' | '), 'sin pedidos')
          FROM (SELECT tipo, COUNT(*) AS n FROM pedido GROUP BY tipo) t);
