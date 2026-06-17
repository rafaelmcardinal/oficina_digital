-- Add default internal service types.
INSERT INTO `od_tipo_servico` (`nome`, `descricao`, `assistencia_dxt`, `created_by`, `updated_by`)
SELECT 'MANUTENCAO_OLEOS_FILTROS', 'Manutenção de óleos e filtros', 0, 0, 0
WHERE NOT EXISTS (
    SELECT 1 FROM `od_tipo_servico` WHERE `nome` = 'MANUTENCAO_OLEOS_FILTROS'
);

INSERT INTO `od_tipo_servico` (`nome`, `descricao`, `assistencia_dxt`, `created_by`, `updated_by`)
SELECT 'LAVEGEM', 'Lavagem', 0, 0, 0
WHERE NOT EXISTS (
    SELECT 1 FROM `od_tipo_servico` WHERE `nome` = 'LAVEGEM'
);

INSERT INTO `od_tipo_servico` (`nome`, `descricao`, `assistencia_dxt`, `created_by`, `updated_by`)
SELECT 'VERFICACAO_INSPECAO', 'Verificação e inspeção', 0, 0, 0
WHERE NOT EXISTS (
    SELECT 1 FROM `od_tipo_servico` WHERE `nome` = 'VERFICACAO_INSPECAO'
);
