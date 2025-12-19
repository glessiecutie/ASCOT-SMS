CREATE TABLE inspection_scar (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    inspection_acceptance_id INT UNSIGNED NOT NULL,
    pr_item_id INT UNSIGNED NOT NULL,
    description VARCHAR(255),
    unit VARCHAR(50),
    quantity_delivered INT,
    quantity_defective INT,
    remarks VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (inspection_acceptance_id) REFERENCES inspection_acceptance(id),
    FOREIGN KEY (pr_item_id) REFERENCES request_items(id)
);