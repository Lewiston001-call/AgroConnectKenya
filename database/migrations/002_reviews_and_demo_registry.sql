CREATE TABLE IF NOT EXISTS farmer_reviews (
    review_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    buyer_id INT NOT NULL,
    farmer_id INT NOT NULL,
    order_id INT NOT NULL,
    rating TINYINT UNSIGNED NOT NULL,
    comment TEXT NULL,
    status ENUM('Visible','Hidden','Removed') NOT NULL DEFAULT 'Visible',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (review_id),
    UNIQUE KEY uq_farmer_review_order (buyer_id, farmer_id, order_id),
    KEY idx_farmer_review_farmer_status (farmer_id, status),
    KEY idx_farmer_review_buyer (buyer_id),
    CONSTRAINT chk_farmer_review_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS demo_records (
    registry_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    entity_type VARCHAR(40) NOT NULL,
    entity_id BIGINT UNSIGNED NOT NULL,
    batch_key VARCHAR(100) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (registry_id),
    UNIQUE KEY uq_demo_entity (entity_type, entity_id),
    KEY idx_demo_batch (batch_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
