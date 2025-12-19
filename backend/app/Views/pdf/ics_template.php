<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Inventory Custodian Slip</title>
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
            width: 90px;
            font-weight: normal;
        }
        
        .field-value {
            display: inline-block;
            border-bottom: 1px solid #000;
            min-width: 200px;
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
        
        .col-qty {
            width: 8%;
            text-align: center;
        }
        
        .col-unit {
            width: 8%;
            text-align: center;
        }
        
        .col-amount {
            width: 12%;
        }
        
        .amount-header {
            text-align: center;
        }
        
        .col-description {
            width: 35%;
        }
        
        .col-item-no {
            width: 12%;
            text-align: center;
        }
        
        .col-useful-life {
            width: 12%;
            text-align: center;
        }
        
        .price-cell {
            text-align: right;
            padding-right: 5px;
        }
        
        .total-row {
            background-color: #FFD700;
            font-weight: bold;
        }
        
        .total-label {
            text-align: right;
            padding-right: 10px;
        }
        
        .other-equipment-section {
            background-color: #FFD700;
            font-weight: bold;
            text-align: center;
            padding: 5px;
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
            padding: 0 15px;
            vertical-align: top;
        }
        
        .signature-label {
            font-size: 9px;
            margin-bottom: 5px;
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
        
        .signature-sublabel {
            font-size: 8px;
            font-style: italic;
            margin-bottom: 5px;
        }
        
        .signature-title {
            font-size: 9px;
            margin-bottom: 10px;
        }
        
        .date-line {
            border-bottom: 1px solid #000;
            min-height: 20px;
            margin-top: 10px;
        }
        
        .date-label {
            font-size: 9px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="header">
        <img src="<?= base_url('images/ics_header.jpg') ?>" alt="ICS Header" class="header-image">
    </div>

    <div class="entity-info">
        <div class="entity-name">
            Entity Name: <span class="field-value">AURORA STATE COLLEGE OF TECHNOLOGY</span>
        </div>
        
        <div class="info-row">
            <div class="info-left">
                <span class="field-label">Fund Cluster:</span>
                <span class="field-value"><?= isset($ics['fund_cluster']) ? htmlspecialchars($ics['fund_cluster']) : '101' ?></span>
            </div>
            <div class="info-right">
                <span class="field-value" style="min-width: 300px; text-align: right;">
                    <?= isset($ics['ics_number']) ? htmlspecialchars($ics['ics_number']) : 'SPHV-2025-04-038' ?>
                </span>
            </div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th class="col-qty">Quantity</th>
                <th class="col-unit">Unit</th>
                <th colspan="2" class="amount-header">Amount</th>
                <th class="col-description">Description</th>
                <th class="col-item-no">Item No.</th>
                <th class="col-useful-life">Estimated<br>Useful Life</th>
            </tr>
            <tr>
                <th></th>
                <th></th>
                <th style="width: 10%;">Unit Cost</th>
                <th style="width: 10%;">Total Cost</th>
                <th></th>
                <th></th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $total = 0;
            $rowCount = isset($items) && is_array($items) ? count($items) : 0;
            $minRows = 10;
            
            if (isset($items) && is_array($items)):
                foreach ($items as $item): 
                    $itemTotal = ($item['quantity'] ?? 0) * ($item['unit_cost'] ?? 0);
                    $total += $itemTotal;
            ?>
            <tr>
                <td class="col-qty"><?= htmlspecialchars($item['quantity'] ?? '1') ?></td>
                <td class="col-unit"><?= htmlspecialchars($item['unit'] ?? 'unit') ?></td>
                <td class="price-cell"><?= number_format($item['unit_cost'] ?? 14800.00, 2) ?></td>
                <td class="price-cell"><?= number_format($itemTotal, 2) ?></td>
                <td class="col-description"><?= nl2br(htmlspecialchars($item['description'] ?? '')) ?></td>
                <td class="col-item-no"><?= htmlspecialchars($item['item_no'] ?? '') ?></td>
                <td class="col-useful-life"><?= htmlspecialchars($item['useful_life'] ?? '') ?></td>
            </tr>
            <?php 
                endforeach;
            endif;
            
            // Add empty rows to reach minimum
            for ($i = $rowCount; $i < $minRows; $i++): 
            ?>
            <tr>
                <td class="col-qty">&nbsp;</td>
                <td class="col-unit">&nbsp;</td>
                <td>&nbsp;</td>
                <td>&nbsp;</td>
                <td class="col-description">&nbsp;</td>
                <td class="col-item-no">&nbsp;</td>
                <td class="col-useful-life">&nbsp;</td>
            </tr>
            <?php endfor; ?>
            
            <tr class="total-row">
                <td colspan="4" class="total-label"><?= number_format($total, 2) ?></td>
                <td colspan="3">&nbsp;</td>
            </tr>
            
            <tr>
                <td colspan="4" class="other-equipment-section">OTHER EQUIPMENT</td>
                <td colspan="3" style="text-align: center;"><?= isset($ics['other_equipment_code']) ? htmlspecialchars($ics['other_equipment_code']) : '50202211099' ?></td>
            </tr>
        </tbody>
    </table>

    <div class="signatures">
        <div class="signature-block">
            <div class="signature-label">Received from:</div>
            <div class="signature-line">
                <?= isset($ics['received_from_signature']) ? htmlspecialchars($ics['received_from_signature']) : '' ?>
            </div>
            <div class="signature-name">JUNE DL. ESPINOSA</div>
            <div class="signature-sublabel">Signature Over Printed Name</div>
            <div class="signature-title">Admin. Officer V/Supply Officer</div>
            <div class="signature-title">Position/Office</div>
            <div class="date-line"></div>
            <div class="date-label">Date</div>
        </div>
        
        <div class="signature-block">
            <div class="signature-label">Received by:</div>
            <div class="signature-line">
                <?= isset($ics['received_by_signature']) ? htmlspecialchars($ics['received_by_signature']) : '' ?>
            </div>
            <div class="signature-name">GEORGE WILSON A. UY</div>
            <div class="signature-sublabel">Signature Over Printed Name</div>
            <div class="signature-title">Admin. Officer V/ Procurement Officer</div>
            <div class="signature-title">Position/Office</div>
            <div class="date-line"></div>
            <div class="date-label">Date</div>
        </div>
    </div>
</body>
</html>
