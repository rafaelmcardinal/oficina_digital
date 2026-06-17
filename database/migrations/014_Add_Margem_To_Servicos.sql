-- Add margem column to od_servicos table
-- Margem is a percentage applied on top of the outsource service price to calculate the final price for the client
-- e.g. if the service costs 100€ and margem is 10%, the client pays 110€
ALTER TABLE `od_servicos`
ADD COLUMN `margem` DECIMAL(5, 2) NOT NULL DEFAULT 0.00 COMMENT 'Margem da oficina em percentagem (0-100) — apenas aplicável a serviços externos';
