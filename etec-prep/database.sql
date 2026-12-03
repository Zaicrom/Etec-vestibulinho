CREATE DATABASE IF NOT EXISTS etec_prep CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE etec_prep;

CREATE TABLE IF NOT EXISTS usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(80) NOT NULL,
  login VARCHAR(40) NOT NULL UNIQUE,
  senha_hash VARCHAR(255) NOT NULL,
  papel ENUM('veterano','admin') NOT NULL DEFAULT 'admin',
  ano_prova SMALLINT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS provas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ano SMALLINT NOT NULL UNIQUE,
  data_exame DATE NULL,
  arquivo_prova VARCHAR(255) NULL,
  arquivo_gabarito VARCHAR(255) NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS comentarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  prova_id INT NOT NULL,
  autor VARCHAR(80) NOT NULL,
  texto TEXT NOT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (prova_id) REFERENCES provas(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS perguntas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  materia VARCHAR(30) NOT NULL,
  autor VARCHAR(80) NOT NULL,
  texto TEXT NOT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS respostas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pergunta_id INT NOT NULL,
  usuario_id INT NOT NULL,
  texto TEXT NOT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (pergunta_id) REFERENCES perguntas(id) ON DELETE CASCADE,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- Login único do site: ID de acesso "admin", senha "12345" (para a apresentação).
-- Para trocar, entre no site e use o menu "Trocar senha".
INSERT IGNORE INTO usuarios (nome, login, senha_hash, papel)
VALUES ('Administrador', 'admin', '$6$apresentacao2026$iSYKHf/Ir9jzGpUNapGVRICCm2z1YhGlvHmE5v0AYcrjrilnZD0PObQV/o.xg7sIn9UgaPEWyVB4caihsVZ6V0', 'admin');

-- Provas e gabaritos (PDFs na pasta uploads/)
INSERT IGNORE INTO provas (ano, data_exame, arquivo_prova, arquivo_gabarito) VALUES
 (2026, '2025-11-30', 'A-CADERNO-VESTIBULINHO-1SEM2026.pdf', 'A-GABARITO-VESTIBULINHO-1SEM2026.pdf'),
 (2025, '2024-12-15', 'A-CADERNO-VESTIBULINHO-1SEM2025.pdf', 'A-GABARITO-VESTIBULINHO-1SEM2025.pdf');

INSERT INTO perguntas (materia, autor, texto) VALUES
 ('Matemática', 'Anônimo', 'Cai muita porcentagem e regra de três na prova? Por onde vale a pena começar a estudar?'),
 ('Português', 'Anônimo', 'A prova tem redação ou é só múltipla escolha?');
