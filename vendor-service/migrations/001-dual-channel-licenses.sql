-- Apply once to an existing vendor database after taking a verified backup.
-- New installs should import vendor-service/schema.sql instead.
ALTER TABLE vendor_licenses
    ADD COLUMN channel ENUM('codecanyon', 'seoxtools') NOT NULL DEFAULT 'codecanyon',
    ADD COLUMN plan_max_domains INT UNSIGNED NOT NULL DEFAULT 1;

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
