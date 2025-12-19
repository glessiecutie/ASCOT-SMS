<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Inspection and Acceptance Report</title>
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
        
        .entity-info {
            margin-bottom: 8px;
            font-size: 10px;
        }
        
        .entity-name {
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .info-row {
            display: table;
            width: 100%;
            margin-bottom: 3px;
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
            width: 130px;
            font-weight: normal;
        }
        
        .field-value {
            display: inline-block;
            border-bottom: 1px solid #000;
            min-width: 180px;
            padding: 0 5px;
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
        
        .col-stock {
            width: 10%;
            text-align: center;
        }
        
        .col-description {
            width: 50%;
        }
        
        .col-unit {
            width: 10%;
            text-align: center;
        }
        
        .col-qty {
            width: 10%;
            text-align: center;
        }
        
        .total-row {
            font-weight: bold;
        }
        
        .total-label {
            text-align: left;
            padding-left: 5px;
        }
        
        .total-amount {
            text-align: right;
            padding-right: 5px;
        }
        
        .additional-section {
            background-color: #e8e8e8;
            font-weight: bold;
            padding: 3px 5px;
        }
        
        .inspection-footer {
            margin-top: 15px;
        }
        
        .date-row {
            display: table;
            width: 100%;
            margin-bottom: 10px;
        }
        
        .date-item {
            display: table-cell;
            width: 50%;
        }
        
        .date-label {
            display: inline-block;
            width: 120px;
        }
        
        .date-value {
            display: inline-block;
            border-bottom: 1px solid #000;
            width: 250px;
            padding: 0 5px;
        }
        
        .checkbox-row {
            margin-bottom: 10px;
        }
        
        .checkbox {
            display: inline-block;
            width: 15px;
            height: 15px;
            border: 1px solid #000;
            margin-right: 5px;
            vertical-align: middle;
        }
        
        .checkbox.checked::after {
            content: '✓';
            display: block;
            text-align: center;
            font-size: 12px;
            line-height: 15px;
        }
        
        .checkbox-label {
            display: inline-block;
            margin-right: 30px;
            font-size: 10px;
        }
        
        .signatures {
            display: table;
            width: 100%;
            margin-top: 15px;
        }
        
        .signature-block {
            display: table-cell;
            width: 50%;
            text-align: center;
            padding: 0 10px;
        }
        
        .signature-line {
            border-bottom: 1px solid #000;
            min-height: 30px;
            margin-bottom: 2px;
        }
        
        .signature-name {
            font-weight: bold;
            font-size: 10px;
            margin-bottom: 2px;
        }
        
        .signature-title {
            font-size: 9px;
        }
        
        .signature-label {
            font-size: 9px;
            margin-bottom: 5px;
        }
    </style>
</head>
<body>
    <div class="header">
        <img src="<?= base_url('images/iar_header.jpg') ?>" alt="IAR Header" class="header-image">
    </div>

    <div class="entity-info">
        <div class="entity-name">
            Entity Name: <span class="field-value">AURORA STATE COLLEGE OF TECHNOLOGY</span>
        </div>
        
        <div class="info-row">
            <div class="info-left">
                <span class="field-label">Supplier:</span>
                <span class="field-value"><?= isset($iar['supplier']) ? htmlspecialchars($iar['supplier']) : '___________________________' ?></span>
            </div>
            <div class="info-right">
                <span class="field-label">Fund Cluster:</span>
                <span class="field-value"><?= isset($iar['fund_cluster']) ? htmlspecialchars($iar['fund_cluster']) : '___________________________' ?></span>
            </div>
        </div>
        
        <div class="info-row">
            <div class="info-left">
                <span class="field-label">JO No.:</span>
                <span class="field-value"><?= isset($iar['jo_number']) ? htmlspecialchars($iar['jo_number']) : '___________________________' ?></span>
            </div>
            <div class="info-right">
                <span class="field-label">IAR No.:</span>
                <span class="field-value"><?= isset($iar['iar_number']) ? htmlspecialchars($iar['iar_number']) : '___________________________' ?></span>
            </div>
        </div>
        
        <div class="info-row">
            <div class="info-left">
                <span class="field-label">Requisition Office/Dept.:</span>
                <span class="field-value"><?= isset($iar['office_name']) ? htmlspecialchars($iar['office_name']) : '___________________________' ?></span>
            </div>
            <div class="info-right">
                <span class="field-label">Date:</span>
                <span class="field-value"><?= isset($iar['date_inspected']) ? date('M d, Y', strtotime($iar['date_inspected'])) : '___________________________' ?></span>
            </div>
        </div>
        
        <div class="info-row">
            <div class="info-left">
                <span class="field-label"></span>
                <span class="field-value"></span>
            </div>
            <div class="info-right">
                <span class="field-label">OR No.:</span>
                <span class="field-value"><?= isset($iar['or_number']) ? htmlspecialchars($iar['or_number']) : '___________________________' ?></span>
            </div>
        </div>
        
        <div class="info-row">
            <div class="info-left">
                <span class="field-label"></span>
                <span class="field-value"></span>
            </div>
            <div class="info-right">
                <span class="field-label">OR Date:</span>
                <span class="field-value"><?= isset($iar['or_date']) ? date('M d, Y', strtotime($iar['or_date'])) : '___________________________' ?></span>
            </div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th class="col-stock">Stock / Property No.</th>
                <th class="col-description">Description</th>
                <th class="col-unit">Unit</th>
                <th class="col-qty">Qty.</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $rowCount = isset($items) && is_array($items) ? count($items) : 0;
            $minRows = 15;
            $totalAmount = 0;
            $additionalTotal = 0;
            $grandTotal = 0;
            
            if (isset($items) && is_array($items)):
                foreach ($items as $item): 
                    if (isset($item['is_additional']) && $item['is_additional'] == 1) {
                        $additionalTotal += ($item['quantity'] ?? 0) * ($item['unit_price'] ?? 0);
                    } else {
                        $totalAmount += ($item['quantity'] ?? 0) * ($item['unit_price'] ?? 0);
                    }
            ?>
            <tr>
                <td class="col-stock"><?= htmlspecialchars($item['stock_property_no'] ?? '') ?></td>
                <td class="col-description"><?= htmlspecialchars($item['description'] ?? '') ?></td>
                <td class="col-unit"><?= htmlspecialchars($item['unit'] ?? '') ?></td>
                <td class="col-qty"><?= htmlspecialchars($item['quantity'] ?? '') ?></td>
            </tr>
            <?php 
                endforeach;
            endif;
            
            $grandTotal = $totalAmount + $additionalTotal;
            
            // Add empty rows to reach minimum
            for ($i = $rowCount; $i < $minRows; $i++): 
            ?>
            <tr>
                <td class="col-stock">&nbsp;</td>
                <td class="col-description">&nbsp;</td>
                <td class="col-unit">&nbsp;</td>
                <td class="col-qty">&nbsp;</td>
            </tr>
            <?php endfor; ?>
            
            <tr class="total-row">
                <td colspan="3" class="total-label">Total Amt.</td>
                <td class="total-amount">(Php<?= number_format($totalAmount, 2) ?>)</td>
            </tr>
            
            <tr>
                <td colspan="4" class="additional-section">Additional:</td>
            </tr>
            
            <tr>
                <td class="col-stock">&nbsp;</td>
                <td class="col-description">&nbsp;</td>
                <td class="col-unit">&nbsp;</td>
                <td class="col-qty">&nbsp;</td>
            </tr>
            
            <tr class="total-row">
                <td colspan="3" class="total-label">Total Amt.</td>
                <td class="total-amount">(Php<?= number_format($additionalTotal, 2) ?>)</td>
            </tr>
            
            <tr>
                <td colspan="4">&nbsp;</td>
            </tr>
            
            <tr class="total-row">
                <td colspan="3" class="total-label">TOTAL: Php<?= number_format($grandTotal, 2) ?></td>
                <td>&nbsp;</td>
            </tr>
        </tbody>
    </table>

    <div class="inspection-footer">
        <div class="date-row">
            <div class="date-item">
                <span class="date-label">Date Inspected:</span>
                <span class="date-value"><?= isset($iar['date_inspected']) ? date('M d, Y', strtotime($iar['date_inspected'])) : '' ?></span>
            </div>
            <div class="date-item">
                <span class="date-label">Date Received:</span>
                <span class="date-value"><?= isset($iar['date_received']) ? date('M d, Y', strtotime($iar['date_received'])) : '' ?></span>
            </div>
        </div>

        <div class="checkbox-row">
            <span class="checkbox-label">
                <span class="checkbox <?= (isset($iar['inspection_status']) && $iar['inspection_status'] == 'complete') ? 'checked' : '' ?>"></span>
                Inspected, verified, and found in order
            </span>
        </div>
        
        <div class="checkbox-row">
            <span style="margin-right: 100px;">as to quality and specification</span>
            <span class="checkbox-label">
                <span class="checkbox <?= (isset($iar['delivery_status']) && $iar['delivery_status'] == 'complete') ? 'checked' : '' ?>"></span>
                Complete
            </span>
        </div>
        
        <div class="checkbox-row">
            <span class="checkbox-label">
                <span class="checkbox <?= (isset($iar['delivery_status']) && $iar['delivery_status'] == 'partial') ? 'checked' : '' ?>"></span>
                Partial (please specify quantity)
            </span>
        </div>

        <div class="signatures">
            <div class="signature-block">
                <div class="signature-line">
                    <?= isset($iar['inspector_signature']) ? htmlspecialchars($iar['inspector_signature']) : '' ?>
                </div>
                <div class="signature-name">GODFREY B. GUDOY</div>
                <div class="signature-title">Inspection committee (Goods and Equipment)</div>
            </div>
            
            <div class="signature-block">
                <div class="signature-line">
                    <?= isset($iar['supply_officer_signature']) ? htmlspecialchars($iar['supply_officer_signature']) : '' ?>
                </div>
                <div class="signature-name">JUNE DL. ESPINOSA</div>
                <div class="signature-title">Administrative Officer V/Supply Officer</div>
            </div>
        </div>
    </div>
</body>
</html>
