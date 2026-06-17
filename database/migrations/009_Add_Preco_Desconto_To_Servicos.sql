-- Add price and discount fields to od_servicos table
ALTER TABLE `od_servicos` 
ADD COLUMN `preco` DECIMAL(10, 2) DEFAULT 0.00 NOT NULL,
ADD COLUMN `desconto` DECIMAL(5, 2) DEFAULT 0.00 NOT NULL COMMENT 'Desconto em percentagem (0-100)';
