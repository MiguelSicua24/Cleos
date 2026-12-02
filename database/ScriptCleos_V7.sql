-- =====================================================================
-- CLEOS - Centro Comercial Digital
-- ARCHIVO 1 de 3: ScriptCleos_V7.sql  (ESQUEMA + SEMILLAS)
-- Script MySQL 8.0 (3FN) v7  |  Motor: InnoDB | utf8mb4 | utf8mb4_0900_ai_ci
-- Contiene: 20 tablas con sus llaves, restricciones CHECK e índices, los datos semilla
--           (3 roles, 24 permisos y su asignación a cada rol) y los datos de prueba (sección 8).
-- NO contiene funciones, triggers, vistas ni procedimientos (viven en el archivo 2).
--
-- LOS 3 ARCHIVOS Y SU ORDEN DE EJECUCIÓN (no existe ningún archivo de datos aparte)
--   1) ScriptCleos_V7.sql            (este archivo: tablas + semillas + DATOS DE PRUEBA, sección 8)
--   2) SP_Funciones_Trigger_V7.sql   (6 funciones, 25 triggers, 3 vistas, 9 procedimientos;
--                                     su sección 5 trae las pruebas, que usan los datos de aquí)
--   3) Consultas_V7.sql              (17 consultas multitabla sobre esos datos)
-- IMPORTANTE: los datos de la sección 8 se cargan ANTES de los triggers, por eso ya traen el stock,
-- el kardex y las fechas de los pedidos coherentes entre sí. A partir del archivo 2, todo cambio
-- nuevo pasa por los triggers: una variante nace con stock_actual = 0 y su stock inicial entra
-- como movimiento INICIAL (RF-25).
--
-- Si ya existe la base (v4, v5 o v6) recréela:  DROP DATABASE cleos;  y ejecute los archivos
-- 1 y 2 de nuevo. (CREATE TABLE IF NOT EXISTS no altera tablas existentes y los datos no son
-- re-ejecutables.)
--
-- CAMBIOS v7 (frente a v6):
--  * Índice idx_variante_precio: filtro por rango de precio en la vitrina (RF-02, RNF-01).
--  * Índice idx_notif_cola: la cola de correos busca PENDIENTE por antigüedad (RF-35, RNF-08).
--  * Datos de prueba integrados en este archivo (sección 8): ya no se necesita Cleos_02_Datos.sql.
--  * Encabezado corregido: v6 prometía un 5.º archivo de pruebas que en realidad vive dentro
--    del archivo 2; ahora la carpeta son 3 archivos y el orden queda sin contradicciones.
--
-- RF POR CREAR en el Excel de requisitos (los permisos ya existen aquí): registro e inicio de
--  sesión · gestionar usuarios y roles · moderar tiendas · consultar auditoría.
-- =====================================================================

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

-- =====================================================================
-- 8. DATOS DE PRUEBA (todo en este mismo archivo; ya no existe un archivo de datos aparte)
-- Se cargan AQUÍ, antes de crear los triggers (archivo 2), por eso el stock, el kardex y las fechas
-- de los pedidos se escriben ya coherentes: stock_actual = suma del kardex (INICIAL + entradas -
-- salidas - descuentos de pedidos confirmados). Contraseñas: hash Bcrypt de ejemplo, igual para todos.
-- Cuentas de ejemplo: 1 administrador, 3 emprendedores (uno por tienda) y 4 clientes.
-- Ids que usan las pruebas del archivo 2 y las consultas: tiendas 1 Nova Wear, 2 Calzado Urbano,
-- 3 Cuero y Tradición; emprendedores 2, 3 y 4; variantes 7 (Tenis Runner) y 9 (Tenis Classic);
-- pedido 3 RECHAZADO, pedido 4 SOLICITADO de Calzado Urbano; producto 3 en BORRADOR sin variantes.
-- Los datos NO son re-ejecutables: para recargar, DROP DATABASE cleos; y vuelva a correr los archivos 1 y 2.
-- =====================================================================
USE `cleos`;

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

