-- Banco separado para os testes (Pest), usado pelo .env.testing: os testes não apagam os dados do dev.
CREATE DATABASE IF NOT EXISTS `aureuserp_testing` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON `aureuserp_testing`.* TO 'aureuserp'@'%';
FLUSH PRIVILEGES;
