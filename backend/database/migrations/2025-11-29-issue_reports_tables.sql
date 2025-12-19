CREATE TABLE rsmi_reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ris_id INT NOT NULL,
    rsmi_number VARCHAR(50) NOT NULL,
    issued_by INT NOT NULL,
    received_by INT NOT NULL,
    pdf_path VARCHAR(255) DEFAULT NULL,
    issued_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE rsepi_reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ris_id INT NOT NULL,
    issued_by INT NOT NULL,
    received_by INT NOT NULL,
    pdf_path VARCHAR(255) DEFAULT NULL,
    issued_at DATETIME DEFAULT CURRENT_TIMESTAMP
);