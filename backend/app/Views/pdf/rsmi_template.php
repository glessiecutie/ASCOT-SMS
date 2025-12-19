<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Report of Supplies and Materials Issued</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            font-size: 10px;
            padding: 20px;
        }
        
        .header {
            text-align: center;
            margin-bottom: 10px;
            position: relative;
            border: 2px solid #000;
            padding: 0;
        }
        
        .header-image {
            width: 100%;
            display: block;
        }
        
        .document-info {
            margin-bottom: 10px;
        }
        
        .info-row {
            display: table;
            width: 100%;
            margin-bottom: 5px;
        }
        
        .info-left {
            display: table-cell;
            width: 50%;
            padding-right: 10px;
        }
        
        .info-right {
            display: table-cell;
            width: 50%;
            padding-left: 10px;
        }
        
        .field-label {
            display: inline-block;
            width: 80px;
            font-weight: normal;
        }
        
        .field-value {
            display: inline-block;
            border-bottom: 1px solid #000;
            min-width: 200px;
            padding: 0 5px;
        }
        
        .section-header {
            background-color: #e8e8e8;
            padding: 5px;
            margin-bottom: 5px;
            font-weight: bold;
            text-align: center;
            border: 1px solid #000;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        
        table, th, td {
            border: 1px solid #000;
        }
        
        th {
            background-color: #f0f0f0;
            padding: 4px;
            font-size: 9px;
            font-weight: bold;
            text-align: center;
        }
        
        td {
            padding: 3px;
            font-size: 9px;
            vertical-align: top;
        }
        
        .col-ris {
            width: 8%;
            text-align: center;
        }
        
        .col-stock {
            width: 8%;
            text-align: center;
        }
        
        .col-description {
            width: 35%;
        }
        
        .col-unit {
            width: 10%;
            text-align: center;
        }
        
        .col-qty {
            width: 8%;
            text-align: center;
        }
        
        .accounting-header {
            text-align: center;
            border-bottom: 1px solid #000;
        }
        
        .col-unit-cost {
            width: 12%;
            text-align: right;
        }
        
        .col-total-cost {
            width: 12%;
            text-align: right;
        }
        
        .price-cell {
            text-align: right;
            padding-right: 5px;
        }
        
        .total-row {
            font-weight: bold;
        }
        
        .total-label {
            text-align: right;
            padding-right: 10px;
        }
        
        .certification-section {
            margin-top: 20px;
            margin-bottom: 15px;
        }
        
        .certification-text {
            text-align: right;
            font-size: 10px;
            margin-bottom: 5px;
        }
        
        .signatures {
            display: table;
            width: 100%;
            margin-top: 20px;
        }
        
        .signature-block {
            display: table-cell;
            width: 50%;
            text-align: center;
            padding: 0 15px;
            vertical-align: top;
        }
        
        .signature-label {
            font-size: 9px;
            margin-bottom: 5px;
        }
        
        .signature-line {
            border-bottom: 1px solid #000;
            min-height: 35px;
            margin-bottom: 2px;
        }
        
        .signature-name {
            font-weight: bold;
            font-size: 11px;
            margin-bottom: 2px;
        }
        
        .signature-title {
            font-size: 9px;
        }
    </style>
</head>
<body>
    <div class="header">
        <img src="<?= base_url('images/rsmi_header.jpg') ?>" alt="RSMI Header" class="header-image">
    </div>

    <div class="document-info">
        <div class="info-row">
            <div class="info-left">
                <span class="field-label">RSMI No.</span>
                <span class="field-value"><?= isset($rsmi['rsmi_number']) ? htmlspecialchars($rsmi['rsmi_number']) : '2023-06-0072' ?></span>
            </div>
            <div class="info-right">
                <span class="field-label">Date:</span>
                <span class="field-value"><?= isset($rsmi['date_issued']) ? date('n/j/y', strtotime($rsmi['date_issued'])) : '' ?></span>
            </div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th colspan="5" class="section-header">To be filled up in the Supply Unit</th>
                <th colspan="2" class="accounting-header">To be filled up in the Accounting Unit</th>
            </tr>
            <tr>
                <th class="col-ris">RIS No.</th>
                <th class="col-stock">Stock No.</th>
                <th class="col-description">Description</th>
                <th class="col-unit">Unit</th>
                <th class="col-qty">Qty</th>
                <th class="col-unit-cost">Unit Cost</th>
                <th class="col-total-cost">Total Cost</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $total = 0;
            $rowCount = isset($items) && is_array($items) ? count($items) : 0;
            $minRows = 12;
            $itemNo = 1;
            
            if (isset($items) && is_array($items)):
                foreach ($items as $item): 
                    $itemTotal = ($item['quantity'] ?? 0) * ($item['unit_cost'] ?? 0);
                    $total += $itemTotal;
            ?>
            <tr>
                <td class="col-ris"><?= isset($rsmi['ris_number']) ? htmlspecialchars($rsmi['ris_number']) : '' ?></td>
                <td class="col-stock"><?= $itemNo++ ?></td>
                <td class="col-description"><?= htmlspecialchars($item['description'] ?? '') ?></td>
                <td class="col-unit"><?= htmlspecialchars($item['unit'] ?? '') ?></td>
                <td class="col-qty"><?= htmlspecialchars($item['quantity'] ?? '') ?></td>
                <td class="price-cell"><?= number_format($item['unit_cost'] ?? 0, 2) ?></td>
                <td class="price-cell"><?= number_format($itemTotal, 2) ?></td>
            </tr>
            <?php 
                endforeach;
            endif;
            
            // Add empty rows to reach minimum
            for ($i = $rowCount; $i < $minRows; $i++): 
            ?>
            <tr>
                <td class="col-ris">&nbsp;</td>
                <td class="col-stock">&nbsp;</td>
                <td class="col-description">&nbsp;</td>
                <td class="col-unit">&nbsp;</td>
                <td class="col-qty">&nbsp;</td>
                <td>&nbsp;</td>
                <td>&nbsp;</td>
            </tr>
            <?php endfor; ?>
            
            <tr class="total-row">
                <td colspan="6" class="total-label">TOTAL</td>
                <td class="price-cell"><?= number_format($total, 2) ?></td>
            </tr>
        </tbody>
    </table>

    <div class="certification-section">
        <div class="certification-text">
            I Hereby certify the correctness of the above information.
        </div>
    </div>

    <div class="signatures">
        <div class="signature-block">
            <div class="signature-label">Received by:</div>
            <div class="signature-line">
                <?= isset($rsmi['received_by_signature']) ? htmlspecialchars($rsmi['received_by_signature']) : '' ?>
            </div>
            <div class="signature-name">RB J. GALLEGO, PhD</div>
            <div class="signature-title">VPAA</div>
        </div>
        
        <div class="signature-block">
            <div class="signature-line">
                <?= isset($rsmi['issued_by_signature']) ? htmlspecialchars($rsmi['issued_by_signature']) : '' ?>
            </div>
            <div class="signature-name">SHERYL ROSE F. TECUICO</div>
            <div class="signature-title">AO III/Acting Supply Officer</div>
        </div>
    </div>
</body>
</html>
