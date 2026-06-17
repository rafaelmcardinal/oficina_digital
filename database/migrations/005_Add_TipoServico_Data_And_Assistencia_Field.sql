-- Add assistencia_dxt column to od_tipo_servico table
ALTER TABLE `od_tipo_servico` ADD COLUMN `assistencia_dxt` TINYINT(1) NOT NULL DEFAULT 0 AFTER `descricao`;

-- Add tipo_acao column to od_tipo_servico table (equivalent to diagxteam action type)
ALTER TABLE `od_tipo_servico` ADD COLUMN `tipo_acao` VARCHAR(100) NULL AFTER `assistencia_dxt`;

-- Add id_stp_default column with foreign key to stp table
ALTER TABLE `od_tipo_servico` ADD COLUMN `id_stp_default` INT NULL AFTER `tipo_acao`;
ALTER TABLE `od_tipo_servico` ADD CONSTRAINT `fk_od_tipo_servico_stp` 
  FOREIGN KEY (`id_stp_default`) REFERENCES `stp`(`id`) ON DELETE SET NULL ON UPDATE CASCADE;

-- Insert new tipos de serviço
INSERT INTO `od_tipo_servico` (`nome`, `descricao`, `assistencia_dxt`, `created_by`, `updated_by`) VALUES
('Assistencia Remota', 'Assistência técnica remota para resolução de problemas', 1, 0, 0),
('Pedido de Informação', 'Solicitação de informações técnicas ou comerciais', 1, 0, 0),
('Desbloqueio de Gateway', 'Desbloqueio de gateway para acesso ao sistema', 1, 0, 0),
('Lançamento de Manutenção Online', 'Agendamento e lançamento de manutenção através da plataforma online', 1, 0, 0),
('Outro', 'Outros tipos de serviços não especificados', 0, 0, 0);
