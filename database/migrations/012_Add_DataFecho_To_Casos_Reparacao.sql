-- Add closing date snapshot to repair cases.
ALTER TABLE `od_casos_reparacao`
ADD COLUMN `data_fecho` DATETIME NULL AFTER `descricao`;

ALTER TABLE `od_casos_reparacao`
ADD INDEX `idx_od_casos_reparacao_data_fecho` (`data_fecho`);
