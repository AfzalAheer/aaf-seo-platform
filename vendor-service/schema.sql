CREATE TABLE vendor_licenses (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    license_id CHAR(32) NOT NULL UNIQUE,
    product_id VARCHAR(100) NOT NULL,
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
