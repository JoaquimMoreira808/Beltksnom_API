CREATE DATABASE IF NOT EXISTS beltksnom;
USE beltksnom;

CREATE TABLE user (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    nome VARCHAR(255) NOT NULL,
    senha VARCHAR(255) NOT NULL
);

CREATE TABLE task (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(255) NOT NULL,
    descricao TEXT,
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    deadline DATETIME NULL,
    id_dependencia INT NULL,
    ready BOOLEAN DEFAULT 0,
    FOREIGN KEY (id_dependencia) REFERENCES task(id) ON DELETE SET NULL,
    CONSTRAINT chk_no_self_reference CHECK (id != id_dependencia)
);

-- Dados de exemplo
INSERT INTO user (email, nome, senha, icon) VALUES 
('admin@beltksnom.com', 'Administrador', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '👨💼'),
('dev@beltksnom.com', 'Desenvolvedor', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '🧑💻');

INSERT INTO task (nome, descricao, deadline, user_id) VALUES 
('Primeira Task', 'Descrição da primeira task', '2024-12-31 23:59:59', 1),
('Segunda Task', 'Task dependente da primeira', NULL, 1),
('Implementar API', 'Criar endpoints REST', '2024-12-25 18:00:00', 2),
('Testar Frontend', 'Validar componentes React', '2024-12-26 12:00:00', 2),
('Deploy', 'Subir para produção', NULL, 2);

UPDATE task SET id_dependencia = 1 WHERE id = 2;
UPDATE task SET id_dependencia = 3 WHERE id = 4;