-- Add client snapshot to cases so history is preserved even if vehicle ownership changes.
ALTER TABLE `od_casos_reparacao`
ADD COLUMN `id_cliente` INT NULL AFTER `id_veiculo`;

-- Backfill using current vehicle-client association when available.
UPDATE `od_casos_reparacao` cr
SET cr.`id_cliente` = (
    SELECT vc.`id_cliente`
    FROM `od_veiculo_cliente` vc
    WHERE vc.`id_veiculo` = cr.`id_veiculo`
    ORDER BY vc.`id` DESC
    LIMIT 1
)
WHERE cr.`id_cliente` IS NULL;

ALTER TABLE `od_casos_reparacao`
ADD INDEX `idx_od_casos_reparacao_id_cliente` (`id_cliente`);

ALTER TABLE `od_casos_reparacao`
ADD CONSTRAINT `fk_od_casos_reparacao_cliente`
FOREIGN KEY (`id_cliente`) REFERENCES `od_clientes`(`id`)
ON DELETE RESTRICT ON UPDATE CASCADE;
