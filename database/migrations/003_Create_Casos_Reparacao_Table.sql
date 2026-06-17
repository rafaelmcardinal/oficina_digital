CREATE TABLE `diagxtea_basedados1`.`od_casos_reparacao` (`id` INT NOT NULL AUTO_INCREMENT , `id_veiculo_cliente` INT NOT NULL , `descricao` VARCHAR(1000) NOT NULL , PRIMARY KEY (`id`)) ENGINE = InnoDB;

ALTER TABLE `od_casos_reparacao` ADD CONSTRAINT `fk_od_casos_reparacao_veiculo` FOREIGN KEY (`id_veiculo_cliente`) REFERENCES `od_veiculo_cliente`(`id`) ON DELETE CASCADE ON UPDATE CASCADE;

-- Add audit fields to casos reparacao table
ALTER TABLE `od_casos_reparacao` ADD COLUMN `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE `od_casos_reparacao` ADD COLUMN `created_by` INT(11) NOT NULL DEFAULT 0 AFTER `created_at`;
ALTER TABLE `od_casos_reparacao` ADD COLUMN `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_by`;
ALTER TABLE `od_casos_reparacao` ADD COLUMN `updated_by` INT(11) NOT NULL DEFAULT 0 AFTER `updated_at`;

-- Create od_tipo_servico table
CREATE TABLE `diagxtea_basedados1`.`od_tipo_servico` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `nome` VARCHAR(255) NOT NULL,
  `descricao` VARCHAR(1000),
  PRIMARY KEY (`id`)
) ENGINE = InnoDB;

-- Create od_servicos table
CREATE TABLE `diagxtea_basedados1`.`od_servicos` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `id_caso_reparacao` INT NOT NULL,
  `descricao` VARCHAR(1000) NOT NULL,
  `id_tipo` INT NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE = InnoDB;

-- Add foreign key constraints for od_servicos
ALTER TABLE `od_servicos` ADD CONSTRAINT `fk_od_servicos_caso_reparacao` 
FOREIGN KEY (`id_caso_reparacao`) REFERENCES `od_casos_reparacao`(`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `od_servicos` ADD CONSTRAINT `fk_od_servicos_tipo_servico` 
FOREIGN KEY (`id_tipo`) REFERENCES `od_tipo_servico`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

-- Add audit fields to od_tipo_servico table
ALTER TABLE `od_tipo_servico` ADD COLUMN `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE `od_tipo_servico` ADD COLUMN `created_by` INT(11) NOT NULL DEFAULT 0 AFTER `created_at`;
ALTER TABLE `od_tipo_servico` ADD COLUMN `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_by`;
ALTER TABLE `od_tipo_servico` ADD COLUMN `updated_by` INT(11) NOT NULL DEFAULT 0 AFTER `updated_at`;

-- Add audit fields to od_servicos table
ALTER TABLE `od_servicos` ADD COLUMN `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE `od_servicos` ADD COLUMN `created_by` INT(11) NOT NULL DEFAULT 0 AFTER `created_at`;
ALTER TABLE `od_servicos` ADD COLUMN `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_by`;
ALTER TABLE `od_servicos` ADD COLUMN `updated_by` INT(11) NOT NULL DEFAULT 0 AFTER `updated_at`;

-- Migration: Change CasoReparacao to connect directly to Veiculo instead of VeiculoCliente
ALTER TABLE `od_casos_reparacao` DROP FOREIGN KEY `fk_od_casos_reparacao_veiculo`;
ALTER TABLE `od_casos_reparacao` DROP COLUMN `id_veiculo_cliente`;
ALTER TABLE `od_casos_reparacao` ADD COLUMN `id_veiculo` INT NOT NULL AFTER `id`;
ALTER TABLE `od_casos_reparacao` ADD CONSTRAINT `fk_od_casos_reparacao_veiculo` FOREIGN KEY (`id_veiculo`) REFERENCES `veiculos`(`id`) ON DELETE CASCADE ON UPDATE CASCADE;

