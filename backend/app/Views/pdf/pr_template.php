<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Purchase Request</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            padding: 20px;
        }
        
        .header {
            text-align: center;
            margin-bottom: 15px;
            position: relative;
            border: 2px solid #000;
            padding: 0;
        }
        
        .header-image {
            width: 100%;
            display: block;
        }
        
        .entity-info {
            margin-bottom: 10px;
        }
        
        .entity-name {
            font-weight: bold;
            margin-bottom: 8px;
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
            width: 100px;
            font-weight: normal;
        }
        
        .field-value {
            display: inline-block;
            border-bottom: 1px solid #000;
            min-width: 250px;
            padding: 0 5px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        
        table, th, td {
            border: 1px solid #000;
        }
        
        th {
            background-color: #f0f0f0;
            padding: 5px;
            font-size: 10px;
            font-weight: bold;
            text-align: center;
        }
        
        td {
            padding: 4px;
            font-size: 10px;
            vertical-align: top;
        }
        
        .col-item-no {
            width: 8%;
            text-align: center;
        }
        
        .col-description {
            width: 45%;
        }
        
        .col-unit {
            width: 10%;
            text-align: center;
        }
        
        .col-qty {
            width: 8%;
            text-align: center;
        }
        
        .col-unit-cost {
            width: 12%;
            text-align: right;
        }
        
        .col-total-cost {
            width: 15%;
            text-align: right;
        }
        
        .total-row {
            font-weight: bold;
            text-align: right;
        }
        
        .purpose-section {
            margin-bottom: 15px;
        }
        
        .purpose-label {
            font-weight: bold;
            display: inline-block;
            margin-bottom: 5px;
        }
        
        .purpose-value {
            border: 1px solid #000;
            min-height: 40px;
            padding: 5px;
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
            padding: 0 10px;
        }
        
        .signature-line {
            /* border-bottom: 1px solid #000; */
            min-height: 40px;
            margin-bottom: 3px;
        }
        
        .signature-name {
            font-weight: bold;
            font-size: 11px;
            margin-bottom: 2px;
        }
        
        .signature-title {
            font-size: 10px;
        }
        
        .signature-label {
            font-size: 9px;
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <div class="header">
        <img src="<?= FCPATH . 'images/pr_header.jpg' ?>" alt="PR Header" class="header-image">
    </div>

    <div class="entity-info">
        <div class="entity-name">
            Entity Name: <span class="field-value">AURORA STATE COLLEGE OF TECHNOLOGY</span>
        </div>
        
        <div class="info-row">
            <div class="info-left">
                <span class="field-label">Division:</span>
                <span class="field-value"><?= isset($pr['division']) ? htmlspecialchars($pr['division']) : '___________________________' ?></span>
            </div>
            <div class="info-right">
                <span class="field-label">Fund Cluster:</span>
                <span class="field-value"><?= isset($pr['fund_cluster']) ? htmlspecialchars($pr['fund_cluster']) : '___________________________' ?></span>
            </div>
        </div>
        
        <div class="info-row">
            <div class="info-left">
                <span class="field-label">Office:</span>
                <span class="field-value"><?= isset($pr['office_name']) ? htmlspecialchars($pr['office_name']) : '___________________________' ?></span>
            </div>
            <div class="info-right">
                <span class="field-label">Date:</span>
                <span class="field-value"><?= isset($pr['date_created']) ? date('M d, Y', strtotime($pr['date_created'])) : '___________________________' ?></span>
            </div>
        </div>
        
        <div class="info-row">
            <div class="info-left">
                <span class="field-label"></span>
                <span class="field-value"></span>
            </div>
            <div class="info-right">
                <span class="field-label">PR No.:</span>
                <span class="field-value"><?= isset($pr['pr_number']) ? htmlspecialchars($pr['pr_number']) : '___________________________' ?></span>
            </div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th class="col-item-no">Item No.</th>
                <th class="col-description">Description</th>
                <th class="col-unit">Unit</th>
                <th class="col-qty">Qty.</th>
                <th class="col-unit-cost">Unit Cost</th>
                <th class="col-total-cost">Total Cost</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $total = 0;
            $rowCount = isset($items) && is_array($items) ? count($items) : 0;
            $minRows = 20;
            
            if (isset($items) && is_array($items)):
                $itemNo = 1;
                foreach ($items as $item): 
                    $itemTotal = ($item['quantity_requested'] ?? 0) * ($item['estimated_unit_cost'] ?? $item['actual_unit_price'] ?? 0);
                    $total += $itemTotal;
            ?>
            <tr>
                <td class="col-item-no"><?= $itemNo++ ?></td>
                <td class="col-description"><?= htmlspecialchars($item['description'] ?? '') ?></td>
                <td class="col-unit"><?= htmlspecialchars($item['unit'] ?? '') ?></td>
                <td class="col-qty"><?= htmlspecialchars($item['quantity_requested'] ?? '') ?></td>
                <td class="col-unit-cost"><?= number_format($item['estimated_unit_cost'] ?? $item['actual_unit_price'] ?? 0, 2) ?></td>
                <td class="col-total-cost"><?= number_format(($item['quantity_requested'] ?? 0) * ($item['estimated_unit_cost'] ?? $item['actual_unit_price'] ?? 0), 2) ?></td>
            </tr>
            <?php 
                endforeach;
            endif;
            
            // Add empty rows to reach minimum
            for ($i = $rowCount; $i < $minRows; $i++): 
            ?>
            <tr>
                <td class="col-item-no">&nbsp;</td>
                <td class="col-description">&nbsp;</td>
                <td class="col-unit">&nbsp;</td>
                <td class="col-qty">&nbsp;</td>
                <td class="col-unit-cost">&nbsp;</td>
                <td class="col-total-cost">&nbsp;</td>
            </tr>
            <?php endfor; ?>
            
            <tr>
                <td colspan="5" class="total-row">TOTAL</td>
                <td class="col-total-cost total-row"><?= number_format($total, 2) ?></td>
            </tr>
        </tbody>
    </table>

    <div class="purpose-section">
        <div class="purpose-label">Purpose:</div>
        <div class="purpose-value">
            <?= isset($pr['purpose']) ? nl2br(htmlspecialchars($pr['purpose'])) : '' ?>
        </div>
    </div>

    <div class="signatures">
        <div class="signature-block">
            <div class="signature-label">Prepared by:</div>
            <div class="signature-line"></div>
            <div class="signature-name"><?= isset($pr['prepared_by_name']) ? strtoupper(htmlspecialchars($pr['prepared_by_name'])) : 'SHERYL ROSE F. TECUICO' ?></div>
            <div class="signature-title">AO I/Acting Supply Officer</div>
        </div>
        
        <div class="signature-block">
            <div class="signature-label">Approved by:</div>
            <div class="signature-line"></div>
            <div class="signature-name"><?= isset($pr['approved_by_name']) ? strtoupper(htmlspecialchars($pr['approved_by_name'])) : 'EUTUQUIO L. ROTAQUIO, JR., PhD' ?></div>
            <div class="signature-title">SUC President II</div>
        </div>
    </div>
</body>
</html>
