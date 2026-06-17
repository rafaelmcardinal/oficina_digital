<?php

require_once __DIR__ . '/../entity/CasoReparacao.php';
require_once __DIR__ . '/../repository/VeiculoRepository.php';
require_once __DIR__ . '/../repository/ClienteRepository.php';
require_once __DIR__ . '/../repository/ServicoRepository.php';

// Carregar DOMPDF do projeto diagxteam
require_once __DIR__ . '/../../diagxteam/dompdf/autoload.inc.php';

use Dompdf\Dompdf;
use Dompdf\Options;

class PdfGenerationService
{
    private Dompdf $dompdf;

    public function __construct()
    {
        // Suprimir warnings do DOMPDF sobre deprecated string syntax
        $errorReporting = error_reporting();
        error_reporting($errorReporting & ~E_DEPRECATED);
        
        // Configurar opções do DOMPDF
        $options = new Options();
        $options->set('defaultFont', 'Arial');
        $options->set('isRemoteEnabled', true);
        $options->set('isPhpEnabled', true);

        $this->dompdf = new Dompdf($options);
        
        // Restaurar error reporting
        error_reporting($errorReporting);
    }

    /**
     * Gera um PDF com resumo do caso de reparação
     *
     * @param CasoReparacao $caso
     * @param bool $returnFilename Se true, retorna array [pdf_content, filename]
     * @return string|array PDF content ou array com pdf content e filename
     */
    public function generateCasoPdf(CasoReparacao $caso, bool $returnFilename = false)
    {
        // Buscar informações relacionadas
        $veiculoRepo = new VeiculoRepository();
        $clienteRepo = new ClienteRepository();
        $servicoRepo = new ServicoRepository();
        
        $veiculo = $caso->getVeiculo($veiculoRepo);
        $cliente = null;
        $clienteId = $caso->getIdCliente();
        if ($clienteId !== null) {
            $cliente = $clienteRepo->getById((int)$clienteId);
        }
        $servicos = $servicoRepo->getByCasoReparacao($caso->getId());

        // Montar HTML
        $html = $this->buildCasoHtml($caso, $veiculo, $cliente, $servicos);

        // Suprimir warnings do DOMPDF
        $errorReporting = error_reporting();
        error_reporting($errorReporting & ~E_DEPRECATED);
        
        // Configurar DOMPDF
        $this->dompdf->loadHtml($html);
        $this->dompdf->setPaper('A4', 'portrait');
        $this->dompdf->render();
        
        // Restaurar error reporting
        error_reporting($errorReporting);

        // Gerar nome do arquivo
        $filename = 'resumo_caso_' . $caso->getId() . '_' . date('d-m-Y') . '.pdf';

        if ($returnFilename) {
            return [
                $this->dompdf->output(),
                $filename
            ];
        }

        return $this->dompdf->output();
    }

    /**
     * Retorna o PDF para download
     *
     * @param CasoReparacao $caso
     */
    public function downloadCasoPdf(CasoReparacao $caso): void
    {
        // Suprimir warnings do DOMPDF
        $errorReporting = error_reporting();
        error_reporting($errorReporting & ~E_DEPRECATED);
        
        list($pdfContent, $filename) = $this->generateCasoPdf($caso, true);

        // Restaurar error reporting
        error_reporting($errorReporting);

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($pdfContent));

        echo $pdfContent;
        exit;
    }

    /**
     * Constrói o HTML do resumo do caso
     *
     * @param CasoReparacao $caso
     * @param Veiculo|null $veiculo
     * @param Cliente|null $cliente
     * @param array $servicos
     * @return string HTML
     */
    private function buildCasoHtml(CasoReparacao $caso, $veiculo, $cliente, array $servicos)
    {
        $casoId = $caso->getId();
        $descricao = htmlspecialchars($caso->getDescricao() ?? 'N/A');
        $dataCriacao = $caso->getCreatedAt() ?? date('Y-m-d H:i:s');

        $veiculoNome = 'N/A';
        if ($veiculo) {
            $veiculoNome = htmlspecialchars($veiculo->getDisplayName() ?? 'N/A');
        }

        $clienteNome = 'N/A';
        if ($cliente) {
            $clienteNome = htmlspecialchars($cliente->getDisplayName() ?? 'N/A');
        }

        // Montar tabela de serviços
        $servicosHtml = $this->buildServicosTable($servicos);

        $html = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Resumo do Caso {$casoId}</title>
    <style type="text/css">
        * {
            font-family: Arial, Helvetica, sans-serif;
        }
        body {
            margin: 20px;
            color: #333;
        }
        header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
        }
        h1 {
            margin: 0;
            font-size: 24px;
            color: #000;
        }
        .info-section {
            margin-bottom: 20px;
            padding: 10px;
            background-color: #f9f9f9;
            border-left: 4px solid #0073b1;
        }
        .info-row {
            margin-bottom: 15px;
            padding-bottom: 8px;
            border-bottom: 1px solid #e0e0e0;
        }
        .info-label {
            font-weight: bold;
            color: #0073b1;
            margin-bottom: 4px;
            display: block;
        }
        .info-value {
            color: #333;
            word-wrap: break-word;
            display: block;
            padding-left: 10px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        table thead {
            background-color: #0073b1;
            color: white;
        }
        table th {
            padding: 12px;
            text-align: left;
            font-weight: bold;
            border: 1px solid #ddd;
        }
        table td {
            padding: 10px;
            border: 1px solid #ddd;
        }
        table tbody tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .total-row {
            background-color: #e8f4f8;
            font-weight: bold;
        }
        .footer {
            margin-top: 40px;
            text-align: center;
            font-size: 12px;
            color: #666;
            border-top: 1px solid #ddd;
            padding-top: 10px;
        }
        .timestamp {
            color: #999;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <header>
        <h1>Resumo do Caso de Reparação {$casoId}</h1>
        <p class="timestamp">Gerado em {$dataCriacao}</p>
    </header>

    <div class="info-section">
        <h2>Informações do Caso</h2>
        <div class="info-row">
            <span class="info-label">Veículo:</span>
            <span class="info-value">{$veiculoNome}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Cliente:</span>
            <span class="info-value">{$clienteNome}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Descrição:</span>
            <span class="info-value">{$descricao}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Data de Criação:</span>
            <span class="info-value">{$dataCriacao}</span>
        </div>
    </div>

    <div class="info-section">
        <h2>Serviços Associados</h2>
        {$servicosHtml}
    </div>

    <div class="footer">
        <p>Este documento foi gerado automaticamente e contém informações resumidas do caso de reparação.</p>
    </div>
</body>
</html>
HTML;

        return $html;
    }

    /**
     * Monta as informações do veículo
     *
     * @param Veiculo|null $veiculo
     * @return string HTML
     */
    private function getVeiculoInfo($veiculo)
    {
        if (!$veiculo) {
            return '<p>Informações do veículo não disponíveis.</p>';
        }

        // Obter informações da versão se disponível
        $marca = 'N/A';
        $modelo = 'N/A';
        $versao = 'N/A';
        
        try {
            $oVersao = $veiculo->getVersao();
            if ($oVersao) {
                // Versão é uma string
                $versao = htmlspecialchars($oVersao->getVersao() ?? 'N/A');
                
                $oModelo = $oVersao->getModelo();
                if ($oModelo) {
                    // Modelo é uma string
                    $modelo = htmlspecialchars($oModelo->getModelo() ?? 'N/A');
                    
                    $oMarca = $oModelo->getMarca();
                    if ($oMarca) {
                        // Marca - usar getDisplayName() para nome legível
                        $marca = htmlspecialchars($oMarca->getDisplayName() ?? 'N/A');
                    }
                }
            }
        } catch (Exception $e) {
            // Se não conseguir obter versão, continuar com N/A
        }

        $matricula = htmlspecialchars($veiculo->getMatricula() ?? 'N/A');
        $vin = htmlspecialchars($veiculo->getVin() ?? 'N/A');
        $ano = htmlspecialchars($veiculo->getAno() ?? 'N/A');

        return <<<HTML
<div class="info-row">
    <span class="info-label">Marca:</span>
    <span class="info-value">{$marca}</span>
</div>
<div class="info-row">
    <span class="info-label">Modelo:</span>
    <span class="info-value">{$modelo}</span>
</div>
<div class="info-row">
    <span class="info-label">Versão:</span>
    <span class="info-value">{$versao}</span>
</div>
<div class="info-row">
    <span class="info-label">Ano:</span>
    <span class="info-value">{$ano}</span>
</div>
<div class="info-row">
    <span class="info-label">Matrícula:</span>
    <span class="info-value">{$matricula}</span>
</div>
<div class="info-row">
    <span class="info-label">VIN:</span>
    <span class="info-value">{$vin}</span>
</div>
HTML;
    }

    /**
     * Monta a tabela de serviços
     *
     * @param array $servicos
     * @return string HTML
     */
    private function buildServicosTable(array $servicos): string
    {
        if (empty($servicos)) {
            return '<p>Nenhum serviço associado ao caso.</p>';
        }

        $rows = '';
        $totalPrecoFinal = 0;

        foreach ($servicos as $servico) {
            $descricao = htmlspecialchars($servico->getDescricao() ?? 'N/A');
            
            // Obter tipo de serviço
            $tipoServico = 'N/A';
            try {
                $oTipo = $servico->getTipo();
                if ($oTipo) {
                    $tipoServico = htmlspecialchars($oTipo->getDescricao() ?? 'N/A');
                }
            } catch (Exception $e) {
                $tipoServico = 'N/A';
            }
            
            $preco = (float)($servico->getPreco() ?? 0);
            $desconto = (float)($servico->getDesconto() ?? 0);
            $precoFinal = (float)($servico->getPrecoFinal() ?? 0);
            
            $precoFormatado = number_format($preco, 2, ',', '.');
            $descontoFormatado = number_format($desconto, 2, ',', '.');
            $precoFinalFormatado = number_format($precoFinal, 2, ',', '.');
            
            $totalPrecoFinal += $precoFinal;

            $rows .= <<<HTML
<tr>
    <td>{$descricao}</td>
    <td>{$tipoServico}</td>
    <td style="text-align: right;">{$precoFormatado}€</td>
    <td style="text-align: right;">{$descontoFormatado}%</td>
    <td style="text-align: right;">{$precoFinalFormatado}€</td>
</tr>
HTML;
        }

        $totalFormatado = number_format((float)$totalPrecoFinal, 2, ',', '.');

        return <<<HTML
<table>
    <thead>
        <tr>
            <th>Descrição</th>
            <th>Tipo Serviço</th>
            <th style="text-align: right;">Preço (€)</th>
            <th style="text-align: right;">Desconto (%)</th>
            <th style="text-align: right;">Preço Final (€)</th>
        </tr>
    </thead>
    <tbody>
        {$rows}
        <tr class="total-row">
            <td colspan="4" style="text-align: right;">Total:</td>
            <td style="text-align: right;">{$totalFormatado}€</td>
        </tr>
    </tbody>
</table>
HTML;
    }
}
