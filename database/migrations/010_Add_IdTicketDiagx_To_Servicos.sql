-- Add id_ticket_diagx column to od_servicos table to link outsource service with diagxteam ticket
ALTER TABLE `od_servicos`
ADD COLUMN `id_ticket_diagx` VARCHAR(32) NULL AFTER `id_tipo`;