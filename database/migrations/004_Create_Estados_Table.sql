-- Create od_estados table
CREATE TABLE `diagxtea_basedados1`.`od_estados` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `codigo` VARCHAR(100) NOT NULL,
  `descricao` VARCHAR(500) NOT NULL,
  `final` TINYINT(1) NOT NULL DEFAULT 0,
  `inicial` TINYINT(1) NOT NULL DEFAULT 0,
  `nome_entidade` VARCHAR(255) NOT NULL,
  `eventos` TEXT,
  `proximos_estados` TEXT,
  `cor` VARCHAR(50),
  `percentagem_conclusao` DECIMAL(5,2) DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT(11) NOT NULL DEFAULT 0,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE = InnoDB;

-- Add unique constraint for codigo and nome_entidade combination
ALTER TABLE `od_estados` ADD UNIQUE KEY `unique_codigo_entidade` (`codigo`, `nome_entidade`);

-- Insert estados for CasoReparacao
INSERT INTO `od_estados` (`codigo`, `descricao`, `final`, `inicial`, `nome_entidade`, `eventos`, `proximos_estados`, `cor`, `percentagem_conclusao`, `created_by`, `updated_by`) VALUES
('RECEBIDO', 'Caso de reparação recebido e aguardando início', 0, 1, 'CasoReparacao', '', 'EM_CURSO,SUSPENSO,CANCELADO', '#007bff', 0.00, 0, 0),
('EM_CURSO', 'Reparação em andamento', 0, 0, 'CasoReparacao', '', 'TERMINADO,SUSPENSO,CANCELADO', '#ffc107', 50.00, 0, 0),
('SUSPENSO', 'Reparação temporariamente suspensa', 0, 0, 'CasoReparacao', '', 'EM_CURSO,CANCELADO', '#6c757d', 50.00, 0, 0),
('TERMINADO', 'Reparação concluída com sucesso', 1, 0, 'CasoReparacao', '', '', '#28a745', 100.00, 0, 0),
('CANCELADO', 'Caso de reparação cancelado', 1, 0, 'CasoReparacao', '', '', '#dc3545', 0.00, 0, 0),
('EM_CURSO', 'Serviço em execução', 0, 1, 'Servico', '', 'TERMINADO,CANCELADO', '#ffc107', 50.00, 0, 0),
('TERMINADO', 'Serviço concluído', 1, 0, 'Servico', '', '', '#28a745', 100.00, 0, 0),
('CANCELADO', 'Serviço cancelado', 1, 0, 'Servico', '', '', '#dc3545', 0.00, 0, 0);

-- Add id_estado column to od_casos_reparacao table
ALTER TABLE `od_casos_reparacao` ADD COLUMN `id_estado` INT AFTER `id_veiculo`;
ALTER TABLE `od_casos_reparacao` ADD CONSTRAINT `fk_od_casos_reparacao_estado` FOREIGN KEY (`id_estado`) REFERENCES `od_estados`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

-- Add id_estado column to od_servicos table
ALTER TABLE `od_servicos` ADD COLUMN `id_estado` INT AFTER `id_tipo`;
ALTER TABLE `od_servicos` ADD CONSTRAINT `fk_od_servicos_estado` FOREIGN KEY (`id_estado`) REFERENCES `od_estados`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE;
