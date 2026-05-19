CREATE TABLE IF NOT EXISTS today_files (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    kind VARCHAR(30) NOT NULL DEFAULT 'image',
    original_name VARCHAR(255) NOT NULL DEFAULT '',
    stored_name VARCHAR(255) NOT NULL DEFAULT '',
    path VARCHAR(500) NOT NULL,
    mime_type VARCHAR(120) NOT NULL DEFAULT '',
    size_bytes BIGINT UNSIGNED NOT NULL DEFAULT 0,
    width INT UNSIGNED DEFAULT NULL,
    height INT UNSIGNED DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_today_files_path (path),
    KEY idx_today_files_kind (kind)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS today_categories (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(80) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_today_categories_name (name),
    KEY idx_today_categories_sort (sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS today_surgery_options (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    category_id INT UNSIGNED NOT NULL,
    name VARCHAR(120) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_today_surgery_options_name (category_id, name),
    KEY idx_today_surgery_options_sort (category_id, sort_order),
    CONSTRAINT fk_today_surgery_options_category
        FOREIGN KEY (category_id) REFERENCES today_categories (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS today_models (
    id INT UNSIGNED NOT NULL,
    slug VARCHAR(140) NOT NULL,
    name VARCHAR(100) NOT NULL,
    status ENUM('open','hidden') NOT NULL DEFAULT 'open',
    gallery_effect ENUM('slide','fade','cube','flip','creative') NOT NULL DEFAULT 'slide',
    sort_order INT NOT NULL DEFAULT 0,
    contract_start DATE NOT NULL,
    contract_end DATE NOT NULL,
    profile_file_id INT UNSIGNED DEFAULT NULL,
    profile_image VARCHAR(500) NOT NULL DEFAULT '',
    deleted TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_today_models_slug (slug),
    KEY idx_today_models_public (status, deleted, contract_start, contract_end, sort_order),
    KEY idx_today_models_profile_file (profile_file_id),
    CONSTRAINT fk_today_models_profile_file
        FOREIGN KEY (profile_file_id) REFERENCES today_files (id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS today_model_surgeries (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    model_id INT UNSIGNED NOT NULL,
    category_id INT UNSIGNED DEFAULT NULL,
    category_name VARCHAR(80) NOT NULL,
    name VARCHAR(120) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_today_model_surgeries_model (model_id, sort_order),
    KEY idx_today_model_surgeries_category (category_name),
    CONSTRAINT fk_today_model_surgeries_model
        FOREIGN KEY (model_id) REFERENCES today_models (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_today_model_surgeries_category
        FOREIGN KEY (category_id) REFERENCES today_categories (id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS today_model_images (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    model_id INT UNSIGNED NOT NULL,
    file_id INT UNSIGNED DEFAULT NULL,
    label VARCHAR(80) NOT NULL DEFAULT '',
    path VARCHAR(500) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_today_model_images_order (model_id, sort_order),
    KEY idx_today_model_images_file (file_id),
    CONSTRAINT fk_today_model_images_model
        FOREIGN KEY (model_id) REFERENCES today_models (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_today_model_images_file
        FOREIGN KEY (file_id) REFERENCES today_files (id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
