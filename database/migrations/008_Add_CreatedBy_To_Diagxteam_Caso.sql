-- Add created_by column to diagxteam caso table to track who created the case from OD
ALTER TABLE `caso`
    ADD COLUMN `created_by` INT NULL DEFAULT NULL AFTER `client_uid`;