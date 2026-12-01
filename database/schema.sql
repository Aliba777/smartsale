-- =============================================================
-- SmartSale AI — Schema
-- База данных: smartsale_db
-- Кодировка:   utf8mb4_unicode_ci
-- MySQL 8.0+
-- =============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- -----------------------------------------------------------
-- 1. РОЛИ ПОЛЬЗОВАТЕЛЕЙ
--    ЛЗ 1 — разделение ответственности (RACI)
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `roles` (
  `id`         TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(50)      NOT NULL,
  `label`      VARCHAR(100)     NOT NULL COMMENT 'Читаемое название',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_role_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Роли: guest, customer, admin';

-- -----------------------------------------------------------
-- 2. ПОЛЬЗОВАТЕЛИ
--    ЛЗ 4 — стейкхолдеры системы
--    ЛЗ 7 — безопасность: пароль хранится только в виде хеша
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id`             INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  `role_id`        TINYINT UNSIGNED NOT NULL DEFAULT 2 COMMENT '2=customer',
  `name`           VARCHAR(100)     NOT NULL,
  `email`          VARCHAR(180)     NOT NULL,
  `password_hash`  VARCHAR(255)     NOT NULL COMMENT 'bcrypt через password_hash()',
  `phone`          VARCHAR(30)               DEFAULT NULL,
  `avatar`         VARCHAR(255)              DEFAULT NULL,
  `is_active`      TINYINT(1)       NOT NULL DEFAULT 1,
  `email_verified` TINYINT(1)       NOT NULL DEFAULT 0,
  `created_at`     DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_email` (`email`),
  KEY `idx_user_role`   (`role_id`),
  KEY `idx_user_active` (`is_active`),
  CONSTRAINT `fk_user_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Пользователи системы';

-- -----------------------------------------------------------
-- 3. АДРЕСА ДОСТАВКИ
--    ЛЗ 5 — данные, нужные для оформления заказа
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `addresses` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`     INT UNSIGNED NOT NULL,
  `label`       VARCHAR(50)  NOT NULL DEFAULT 'Дом' COMMENT 'Дом / Работа / Другое',
  `full_name`   VARCHAR(150) NOT NULL,
  `phone`       VARCHAR(30)  NOT NULL,
  `city`        VARCHAR(100) NOT NULL,
  `street`      VARCHAR(200) NOT NULL,
  `apartment`   VARCHAR(50)           DEFAULT NULL,
  `postal_code` VARCHAR(20)           DEFAULT NULL,
  `is_default`  TINYINT(1)   NOT NULL DEFAULT 0,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_addr_user` (`user_id`),
  CONSTRAINT `fk_addr_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Адреса доставки пользователей';

-- -----------------------------------------------------------
-- 4. БРЕНДЫ
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `brands` (
  `id`         SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(100)      NOT NULL,
  `slug`       VARCHAR(110)      NOT NULL,
  `logo`       VARCHAR(255)               DEFAULT NULL,
  `is_active`  TINYINT(1)        NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_brand_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Бренды товаров';

-- -----------------------------------------------------------
-- 5. КАТЕГОРИИ (древовидная структура через parent_id)
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `categories` (
  `id`          SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `parent_id`   SMALLINT UNSIGNED          DEFAULT NULL COMMENT 'NULL = корневая',
  `name`        VARCHAR(100)      NOT NULL,
  `slug`        VARCHAR(110)      NOT NULL,
  `description` TEXT                       DEFAULT NULL,
  `image`       VARCHAR(255)               DEFAULT NULL,
  `sort_order`  SMALLINT          NOT NULL DEFAULT 0,
  `is_active`   TINYINT(1)        NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cat_slug` (`slug`),
  KEY `idx_cat_parent` (`parent_id`),
  CONSTRAINT `fk_cat_parent` FOREIGN KEY (`parent_id`) REFERENCES `categories` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Категории товаров';

-- -----------------------------------------------------------
-- 6. ТОВАРЫ
--    ЛЗ 4 — основная сущность каталога
--    ЛЗ 12 — поля используются content-based рекомендациями
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `products` (
  `id`              INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  `category_id`     SMALLINT UNSIGNED NOT NULL,
  `brand_id`        SMALLINT UNSIGNED          DEFAULT NULL,
  `name`            VARCHAR(255)      NOT NULL,
  `slug`            VARCHAR(270)      NOT NULL,
  `description`     TEXT                       DEFAULT NULL,
  `short_desc`      VARCHAR(500)               DEFAULT NULL,
  `price`           DECIMAL(12,2)     NOT NULL,
  `old_price`       DECIMAL(12,2)              DEFAULT NULL COMMENT 'Зачёркнутая цена',
  `stock_qty`       INT               NOT NULL DEFAULT 0,
  `sku`             VARCHAR(100)               DEFAULT NULL COMMENT 'Артикул',
  `image_main`      VARCHAR(255)               DEFAULT NULL,
  `weight_kg`       DECIMAL(8,3)               DEFAULT NULL,
  `is_active`       TINYINT(1)        NOT NULL DEFAULT 1,
  `is_featured`     TINYINT(1)        NOT NULL DEFAULT 0 COMMENT 'Показывать на главной',
  `view_count`      INT UNSIGNED      NOT NULL DEFAULT 0,
  `cart_count`      INT UNSIGNED      NOT NULL DEFAULT 0 COMMENT 'Сколько раз добавляли в корзину',
  `purchase_count`  INT UNSIGNED      NOT NULL DEFAULT 0,
  `avg_rating`      DECIMAL(3,2)               DEFAULT NULL,
  `review_count`    INT UNSIGNED      NOT NULL DEFAULT 0,
  `created_at`      DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_product_slug` (`slug`),
  KEY `idx_prod_category`  (`category_id`),
  KEY `idx_prod_brand`     (`brand_id`),
  KEY `idx_prod_active`    (`is_active`),
  KEY `idx_prod_featured`  (`is_featured`),
  KEY `idx_prod_price`     (`price`),
  KEY `idx_prod_views`     (`view_count`),
  KEY `idx_prod_purchases` (`purchase_count`),
  CONSTRAINT `fk_prod_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_prod_brand` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Товары магазина';

-- -----------------------------------------------------------
-- 7. ДОПОЛНИТЕЛЬНЫЕ ИЗОБРАЖЕНИЯ ТОВАРА
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `product_images` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` INT UNSIGNED NOT NULL,
  `image_path` VARCHAR(255) NOT NULL,
  `sort_order` SMALLINT     NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_pimg_product` (`product_id`),
  CONSTRAINT `fk_pimg_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Галерея изображений товара';

-- -----------------------------------------------------------
-- 8. КОРЗИНЫ
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `carts` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED          DEFAULT NULL COMMENT 'NULL = гостевая корзина',
  `session_id` VARCHAR(128)          DEFAULT NULL COMMENT 'Для гостей',
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cart_user`    (`user_id`),
  KEY `idx_cart_session` (`session_id`),
  CONSTRAINT `fk_cart_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Корзины (авторизованных и гостевых пользователей)';

-- -----------------------------------------------------------
-- 9. ПОЗИЦИИ КОРЗИНЫ
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cart_items` (
  `id`         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `cart_id`    INT UNSIGNED  NOT NULL,
  `product_id` INT UNSIGNED  NOT NULL,
  `quantity`   SMALLINT      NOT NULL DEFAULT 1,
  `price_snap` DECIMAL(12,2) NOT NULL COMMENT 'Цена на момент добавления',
  `added_at`   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cart_product` (`cart_id`, `product_id`),
  KEY `idx_citem_product` (`product_id`),
  CONSTRAINT `fk_citem_cart`    FOREIGN KEY (`cart_id`)    REFERENCES `carts`    (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_citem_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Позиции корзины';

-- -----------------------------------------------------------
-- 10. ЗАКАЗЫ
--     ЛЗ 5 — статусы заказа; ЛЗ 8 — SLA по обработке
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `orders` (
  `id`              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `user_id`         INT UNSIGNED           DEFAULT NULL,
  `status`          ENUM('new','processing','shipped','delivered','cancelled')
                                  NOT NULL DEFAULT 'new',
  `total_amount`    DECIMAL(14,2) NOT NULL,
  `delivery_name`   VARCHAR(150)  NOT NULL,
  `delivery_phone`  VARCHAR(30)   NOT NULL,
  `delivery_city`   VARCHAR(100)  NOT NULL,
  `delivery_street` VARCHAR(200)  NOT NULL,
  `delivery_apt`    VARCHAR(50)            DEFAULT NULL,
  `delivery_postal` VARCHAR(20)            DEFAULT NULL,
  `comment`         TEXT                   DEFAULT NULL,
  `payment_method`  VARCHAR(50)   NOT NULL DEFAULT 'cash' COMMENT 'cash / card_on_delivery',
  `created_at`      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_order_user`   (`user_id`),
  KEY `idx_order_status` (`status`),
  KEY `idx_order_date`   (`created_at`),
  CONSTRAINT `fk_order_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Заказы';

-- -----------------------------------------------------------
-- 11. ПОЗИЦИИ ЗАКАЗА
--     Цены фиксируются на момент покупки (price_snap)
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `order_items` (
  `id`           INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `order_id`     INT UNSIGNED  NOT NULL,
  `product_id`   INT UNSIGNED           DEFAULT NULL COMMENT 'NULL если товар удалён',
  `product_name` VARCHAR(255)  NOT NULL COMMENT 'Снимок названия',
  `quantity`     SMALLINT      NOT NULL,
  `price_snap`   DECIMAL(12,2) NOT NULL COMMENT 'Цена на момент покупки',
  PRIMARY KEY (`id`),
  KEY `idx_oitem_order`   (`order_id`),
  KEY `idx_oitem_product` (`product_id`),
  CONSTRAINT `fk_oitem_order`   FOREIGN KEY (`order_id`)   REFERENCES `orders`   (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_oitem_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Позиции заказа';

-- -----------------------------------------------------------
-- 12. ИЗБРАННОЕ
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `favorites` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `added_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_fav` (`user_id`, `product_id`),
  KEY `idx_fav_product` (`product_id`),
  CONSTRAINT `fk_fav_user`    FOREIGN KEY (`user_id`)    REFERENCES `users`    (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_fav_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Избранные товары пользователя';

-- -----------------------------------------------------------
-- 13. ОТЗЫВЫ
--     ЛЗ 11 — UAT: пользователь оставляет отзыв после покупки
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `reviews` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id`  INT UNSIGNED NOT NULL,
  `user_id`     INT UNSIGNED NOT NULL,
  `rating`      TINYINT      NOT NULL COMMENT '1–5',
  `title`       VARCHAR(200)          DEFAULT NULL,
  `body`        TEXT                  DEFAULT NULL,
  `is_approved` TINYINT(1)   NOT NULL DEFAULT 1 COMMENT '0 = на модерации',
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_review_user_product` (`user_id`, `product_id`) COMMENT 'Один отзыв на товар',
  KEY `idx_review_product` (`product_id`),
  KEY `idx_review_rating`  (`rating`),
  CONSTRAINT `fk_review_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_review_user`    FOREIGN KEY (`user_id`)    REFERENCES `users`    (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Отзывы и оценки товаров';

-- -----------------------------------------------------------
-- 14. ВЗАИМОДЕЙСТВИЯ ПОЛЬЗОВАТЕЛЯ С ТОВАРАМИ
--     ЛЗ 12 — сырые события для рекомендательного движка
--     Типы: product_view, add_to_cart, remove_from_cart,
--           add_to_favorites, purchase, search
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `product_interactions` (
  `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`      INT UNSIGNED             DEFAULT NULL COMMENT 'NULL = гость',
  `session_id`   VARCHAR(128)             DEFAULT NULL,
  `product_id`   INT UNSIGNED             DEFAULT NULL,
  `event_type`   VARCHAR(50)     NOT NULL,
  `search_query` VARCHAR(255)             DEFAULT NULL COMMENT 'Только для event_type=search',
  `metadata`     JSON                     DEFAULT NULL COMMENT 'Доп. данные события',
  `ip_address`   VARCHAR(45)              DEFAULT NULL,
  `created_at`   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pi_user`      (`user_id`),
  KEY `idx_pi_product`   (`product_id`),
  KEY `idx_pi_event`     (`event_type`),
  KEY `idx_pi_created`   (`created_at`),
  CONSTRAINT `fk_pi_user`    FOREIGN KEY (`user_id`)    REFERENCES `users`    (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_pi_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Лог событий пользователя — источник данных для AI-рекомендаций';

-- -----------------------------------------------------------
-- 15. РЕКОМЕНДАЦИИ (кэш результатов движка)
--     ЛЗ 12 — хранение и инвалидация рекомендаций
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `recommendations` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`        INT UNSIGNED          DEFAULT NULL COMMENT 'NULL = популярные (baseline)',
  `product_id`     INT UNSIGNED NOT NULL COMMENT 'Рекомендуемый товар',
  `source_product` INT UNSIGNED          DEFAULT NULL COMMENT 'Товар-источник (content-based)',
  `algorithm`      VARCHAR(50)  NOT NULL COMMENT 'popularity / content_based / hybrid',
  `score`          DECIMAL(8,4) NOT NULL DEFAULT 0 COMMENT 'Скор релевантности',
  `reason`         VARCHAR(255)          DEFAULT NULL COMMENT 'Объяснение рекомендации',
  `generated_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `expires_at`     DATETIME               DEFAULT NULL COMMENT 'Когда инвалидировать кэш',
  PRIMARY KEY (`id`),
  KEY `idx_rec_user`    (`user_id`),
  KEY `idx_rec_product` (`product_id`),
  KEY `idx_rec_algo`    (`algorithm`),
  CONSTRAINT `fk_rec_user`           FOREIGN KEY (`user_id`)        REFERENCES `users`    (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rec_product`        FOREIGN KEY (`product_id`)     REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rec_source_product` FOREIGN KEY (`source_product`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Кэш рекомендаций для пользователей';

-- -----------------------------------------------------------
-- 16. ИСТОРИЯ ПОИСКА
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `search_history` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED          DEFAULT NULL,
  `session_id` VARCHAR(128)          DEFAULT NULL,
  `query`      VARCHAR(255) NOT NULL,
  `results`    SMALLINT     NOT NULL DEFAULT 0 COMMENT 'Количество найденных товаров',
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sh_user`  (`user_id`),
  KEY `idx_sh_query` (`query`),
  CONSTRAINT `fk_sh_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='История поисковых запросов';

-- -----------------------------------------------------------
-- 17. ЖУРНАЛ АУДИТА
--     ЛЗ 7 — RAID / безопасность; ЛЗ 11 — postmortem
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED             DEFAULT NULL,
  `action`     VARCHAR(100)    NOT NULL COMMENT 'login, logout, order_create, product_edit …',
  `entity`     VARCHAR(50)              DEFAULT NULL COMMENT 'Таблица/сущность',
  `entity_id`  INT UNSIGNED             DEFAULT NULL,
  `old_value`  JSON                     DEFAULT NULL,
  `new_value`  JSON                     DEFAULT NULL,
  `ip_address` VARCHAR(45)              DEFAULT NULL,
  `created_at` DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_al_user`   (`user_id`),
  KEY `idx_al_action` (`action`),
  KEY `idx_al_date`   (`created_at`),
  CONSTRAINT `fk_al_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Журнал аудита действий пользователей и администраторов';

SET FOREIGN_KEY_CHECKS = 1;
