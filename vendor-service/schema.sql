CREATE TABLE vendor_licenses (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    license_id CHAR(32) NOT NULL UNIQUE,
    product_id VARCHAR(100) NOT NULL,
    channel ENUM('codecanyon', 'seoxtools') NOT NULL DEFAULT 'codecanyon',
    plan_max_domains INT UNSIGNED NOT NULL DEFAULT 1,
    purchase_hash CHAR(64) NOT NULL UNIQUE,
    sale_code_last4 CHAR(4) NOT NULL,
    installation_id CHAR(32) NOT NULL,
    domain VARCHAR(253) NOT NULL,
    item_id BIGINT UNSIGNED NOT NULL,
    buyer VARCHAR(190) NOT NULL DEFAULT '',
    activated_at DATETIME NOT NULL,
    last_verified_at DATETIME NOT NULL,
    revoked_at DATETIME NULL,
    revoke_reason VARCHAR(500) NULL,
    UNIQUE KEY uq_license_install_domain (installation_id, domain),
    INDEX idx_license_status (revoked_at, last_verified_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE vendor_releases (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id VARCHAR(100) NOT NULL,
    version VARCHAR(50) NOT NULL,
    channel VARCHAR(20) NOT NULL,
    manifest_json JSON NOT NULL,
    signature VARCHAR(128) NOT NULL,
    created_at DATETIME NOT NULL,
    UNIQUE KEY uq_product_release_channel (product_id, version, channel),
    INDEX idx_release_latest (product_id, channel, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE vendor_rate_limits (
    bucket_key CHAR(64) PRIMARY KEY,
    window_start DATETIME NOT NULL,
    hits INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Direct SeoXTools licenses can be bound to multiple domains according to
-- plan_max_domains. Keep activation records separate from the license master.
CREATE TABLE vendor_license_activations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    license_id CHAR(32) NOT NULL,
    installation_id CHAR(32) NOT NULL,
    domain VARCHAR(253) NOT NULL,
    activated_at DATETIME NOT NULL,
    last_verified_at DATETIME NOT NULL,
    deactivated_at DATETIME NULL,
    UNIQUE KEY uq_activation_license_domain (license_id, domain),
    UNIQUE KEY uq_activation_installation_domain (installation_id, domain),
    INDEX idx_activation_license_active (license_id, deactivated_at),
    CONSTRAINT fk_activation_license
        FOREIGN KEY (license_id) REFERENCES vendor_licenses (license_id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
