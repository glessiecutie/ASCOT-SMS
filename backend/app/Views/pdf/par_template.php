<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Property Acknowledgement Receipt</title>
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
            width: 100px;
            font-weight: normal;
        }
        
        .field-value {
            display: inline-block;
            border-bottom: 1px solid #000;
            min-width: 200px;
            padding: 0 5px;
        }
        
        .fund-cluster-text {
            font-weight: bold;
            font-style: italic;
            font-size: 9px;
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
            width: 6%;
            text-align: center;
        }
        
        .col-unit {
            width: 8%;
            text-align: center;
        }
        
        .col-description {
            width: 35%;
        }
        
        .col-inventory-no {
            width: 15%;
            text-align: center;
        }
        
        .col-date {
            width: 10%;
            text-align: center;
        }
        
        .col-amount {
            width: 12%;
            text-align: right;
        }
        
        .price-cell {
            text-align: right;
            padding-right: 5px;
        }
        
        .location-label {
            font-weight: bold;
            font-style: italic;
            padding: 3px;
        }
        
        .location-content {
            padding: 3px;
        }
        
        .total-row {
            font-weight: bold;
        }
        
        .total-label {
            text-align: right;
            padding-right: 10px;
        }
        
        .document-ref {
            font-size: 8px;
            margin-top: 5px;
            margin-bottom: 10px;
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
        
        .signature-sublabel {
            font-size: 8px;
            font-style: italic;
            margin-bottom: 2px;
        }
        
        .signature-title {
            font-size: 9px;
        }
        
        .date-field {
            margin-top: 10px;
        }
        
        .date-label {
            font-size: 9px;
            display: inline-block;
            width: 40px;
        }
        
        .date-value {
            border-bottom: 1px solid #000;
            display: inline-block;
            width: 200px;
            padding: 0 5px;
        }
    </style>
</head>
<body>
    <div class="header">
        <img src="<?= base_url('images/par_header.jpg') ?>" alt="PAR Header" class="header-image">
    </div>

    <!-- <div class="entity-info">
        <div class="entity-name">
            Entity Name: <span class="field-value">AURORA STATE COLLEGE OF TECHNOLOGY</span>
        </div>
        
        <div class="info-row">
            <div class="info-left">
                <span class="fund-cluster-text">Fund Cluster:</span>
                <span class="field-value"><?= isset($par['fund_cluster']) ? htmlspecialchars($par['fund_cluster']) : 'SP-DOST' ?></span>
            </div>
            <div class="info-right">
                <span class="field-label">PAR No.:</span>
                <span class="field-value"><?= isset($par['par_number']) ? htmlspecialchars($par['par_number']) : '2025-07-037' ?></span>
            </div>
        </div>
        
        <?php if (isset($par['fund_cluster_description'])): ?>
        <div style="font-size: 8px; font-style: italic; margin-bottom: 5px;">
            (<?= htmlspecialchars($par['fund_cluster_description']) ?>)
        </div>
        <?php endif; ?>
    </div> -->

    <table>
        <thead>
            <tr>
                <th class="col-qty">Qty</th>
                <th class="col-unit">Unit</th>
                <th class="col-description">Description</th>
                <th class="col-inventory-no">Inventory Item No.</th>
                <th class="col-date">Date Acquired</th>
                <th class="col-amount">Amount</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $total = 0;
            $rowCount = isset($items) && is_array($items) ? count($items) : 0;
            $minRows = 15;
            $hasLocation = false;
            
            if (isset($items) && is_array($items)):
                foreach ($items as $item): 
                    $itemAmount = $item['amount'] ?? 0;
                    $total += $itemAmount;
                    
                    // Check if this is a location row
                    if (isset($item['is_location']) && $item['is_location'] == 1):
                        $hasLocation = true;
            ?>
            <tr>
                <td colspan="6" class="location-label">
                    LOCATION: <?= htmlspecialchars($item['location'] ?? '') ?>
                </td>
            </tr>
            <?php 
                    else:
            ?>
            <tr>
                <td class="col-qty"><?= htmlspecialchars($item['quantity'] ?? '') ?></td>
                <td class="col-unit"><?= htmlspecialchars($item['unit'] ?? 'sets') ?></td>
                <td class="col-description"><?= nl2br(htmlspecialchars($item['description'] ?? '')) ?></td>
                <td class="col-inventory-no"><?= htmlspecialchars($item['inventory_no'] ?? '') ?></td>
                <td class="col-date"><?= isset($item['date_acquired']) ? date('M Y', strtotime($item['date_acquired'])) : '' ?></td>
                <td class="price-cell"><?= $itemAmount > 0 ? number_format($itemAmount, 2) : '' ?></td>
            </tr>
            <?php 
                    endif;
                endforeach;
            endif;
            
            // Add empty rows to reach minimum
            for ($i = $rowCount; $i < $minRows; $i++): 
            ?>
            <tr>
                <td class="col-qty">&nbsp;</td>
                <td class="col-unit">&nbsp;</td>
                <td class="col-description">&nbsp;</td>
                <td class="col-inventory-no">&nbsp;</td>
                <td class="col-date">&nbsp;</td>
                <td>&nbsp;</td>
            </tr>
            <?php endfor; ?>
        </tbody>
    </table>

    <?php if (!$hasLocation && isset($par['location'])): ?>
    <div style="margin-bottom: 10px;">
        <span style="font-weight: bold; font-style: italic;">LOCATION:</span>
        <span style="margin-left: 10px;"><?= htmlspecialchars($par['location']) ?></span>
    </div>
    <?php endif; ?>

    <table style="margin-bottom: 5px;">
        <tr>
            <td style="width: 70%; border: none;">&nbsp;</td>
            <td class="total-row total-label" style="width: 18%;">TOTAL</td>
            <td class="total-row price-cell" style="width: 12%;"><?= number_format($total, 2) ?></td>
        </tr>
    </table>

    <div class="document-ref">
        SO - F006 Rev. 00 (21.10.2022)
    </div>

    <div class="signatures">
        <div class="signature-block">
            <div class="signature-label">Issued by:</div>
            <div class="signature-line">
                <?= isset($par['issued_by_signature']) ? htmlspecialchars($par['issued_by_signature']) : '' ?>
            </div>
            <div class="signature-name">JUNE DL. ESPINOSA</div>
            <div class="signature-sublabel">Signature Over Printed Name</div>
            <div class="signature-title">Administrative Officer V</div>
            <div class="date-field">
                <span class="date-label">Date:</span>
                <span class="date-value"><?= isset($par['date_issued']) ? date('F j, Y', strtotime($par['date_issued'])) : '' ?></span>
            </div>
        </div>
        
        <div class="signature-block">
            <div class="signature-label">Received by:</div>
            <div class="signature-line">
                <?= isset($par['received_by_signature']) ? htmlspecialchars($par['received_by_signature']) : '' ?>
            </div>
            <div class="signature-name">GLENDA N. GINES</div>
            <div class="signature-sublabel">Signature Over Printed Name</div>
            <div class="signature-title">Director - Extension and Rural Development Office</div>
            <div class="date-field">
                <span class="date-label">Date:</span>
                <span class="date-value"><?= isset($par['date_received']) ? date('F j, Y', strtotime($par['date_received'])) : '' ?></span>
            </div>
        </div>
    </div>
</body>
</html>
