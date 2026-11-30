USE appDB;

CREATE TABLE IF NOT EXISTS practice4_sessions (
    session_key VARBINARY(128) PRIMARY KEY,
    payload BLOB NOT NULL,
    expires_at BIGINT UNSIGNED NOT NULL,
    INDEX practice4_session_expiry (expires_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS practice4_pdfs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    session_key VARBINARY(128) NOT NULL,
    filename VARCHAR(204) CHARACTER SET utf8mb4 NOT NULL,
    size_bytes INT UNSIGNED NOT NULL,
    content MEDIUMBLOB NOT NULL,
    CONSTRAINT practice4_pdf_session FOREIGN KEY (session_key)
        REFERENCES practice4_sessions (session_key) ON DELETE CASCADE
) ENGINE=InnoDB;
