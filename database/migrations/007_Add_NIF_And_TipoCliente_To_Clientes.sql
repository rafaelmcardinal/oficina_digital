-- Add NIF (optional) and tipo_cliente fields to od_clientes
ALTER TABLE `od_clientes`
    ADD COLUMN `nif` VARCHAR(20) NULL DEFAULT NULL AFTER `telemovel`,
    ADD COLUMN `tipo_cliente` ENUM('Particular', 'Empresa') NOT NULL DEFAULT 'Particular' AFTER `nif`;
