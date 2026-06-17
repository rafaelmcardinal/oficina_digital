-- Add id_caso_diagx column to od_casos_reparacao table to link with diagxteam caso
ALTER TABLE `od_casos_reparacao` ADD COLUMN `id_caso_diagx` INT NULL AFTER `id_veiculo`;
