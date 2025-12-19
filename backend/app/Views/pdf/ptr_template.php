<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Property Transfer Report</title>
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
            width: 120px;
            font-weight: normal;
        }
        
        .field-value {
            display: inline-block;
            border-bottom: 1px solid #000;
            min-width: 180px;
            padding: 0 5px;
        }
        
        .transfer-type-section {
            margin-bottom: 8px;
            padding: 5px;
            border: 1px solid #000;
        }
        
        .transfer-type-label {
            font-weight: bold;
            margin-right: 10px;
        }
        
        .checkbox {
            display: inline-block;
            width: 12px;
            height: 12px;
            border: 1px solid #000;
            margin: 0 5px;
            vertical-align: middle;
        }
        
        .checkbox.checked::after {
            content: '✓';
            display: block;
            text-align: center;
            font-size: 10px;
            line-height: 12px;
        }
        
        .checkbox-item {
            display: inline-block;
            margin-right: 20px;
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
        
        .col-date {
            width: 10%;
            text-align: center;
        }
        
        .col-property-no {
            width: 12%;
            text-align: center;
        }
        
        .col-description {
            width: 40%;
        }
        
        .col-amount {
            width: 12%;
            text-align: right;
        }
        
        .col-condition {
            width: 12%;
            text-align: center;
        }
        
        .price-cell {
            text-align: right;
            padding-right: 5px;
        }
        
        .reason-section {
            margin-bottom: 15px;
            margin-top: 10px;
        }
        
        .reason-label {
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .reason-lines {
            margin-bottom: 10px;
        }
        
        .reason-line {
            border-bottom: 1px solid #000;
            min-height: 20px;
            margin-bottom: 5px;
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
        
        .signature-sublabel {
            font-size: 8px;
            margin-bottom: 5px;
        }
        
        .signature-name {
            font-weight: bold;
            font-size: 10px;
            margin-bottom: 2px;
        }
        
        .signature-title {
            font-size: 9px;
        }
        
        .date-field {
            margin-top: 5px;
        }
        
        .date-label {
            font-size: 9px;
            display: inline-block;
            width: 40px;
        }
        
        .date-value {
            border-bottom: 1px solid #000;
            display: inline-block;
            width: 180px;
            padding: 0 5px;
        }
    </style>
</head>
<body>
    <div class="header">
        <img src="<?= base_url('images/ptr_header.jpg') ?>" alt="PTR Header" class="header-image">
    </div>

    <div class="entity-info">
        <div class="entity-name">
            Entity Name: <span class="field-value">AURORA STATE COLLEGE OF TECHNOLOGY</span>
        </div>
        
        <div class="info-row">
            <div class="info-left">
                <span class="field-label">From:</span>
                <span class="field-value"><?= isset($ptr['from_officer']) ? htmlspecialchars($ptr['from_officer']) : 'Accountable Officer' ?></span>
            </div>
            <div class="info-right">
                <span class="field-label">Fund Cluster:</span>
                <span class="field-value"><?= isset($ptr['fund_cluster']) ? htmlspecialchars($ptr['fund_cluster']) : '' ?></span>
            </div>
        </div>
        
        <div class="info-row">
            <div class="info-left">
                <span class="field-label">To:</span>
                <span class="field-value"><?= isset($ptr['to_officer']) ? htmlspecialchars($ptr['to_officer']) : 'Accountable Officer' ?></span>
            </div>
            <div class="info-right">
                <span class="field-label">PTR No.:</span>
                <span class="field-value"><?= isset($ptr['ptr_number']) ? htmlspecialchars($ptr['ptr_number']) : '' ?></span>
            </div>
        </div>
        
        <div class="info-row">
            <div class="info-left">
                <span class="field-label"></span>
                <span class="field-value"></span>
            </div>
            <div class="info-right">
                <span class="field-label">Date:</span>
                <span class="field-value"><?= isset($ptr['transfer_date']) ? date('M d, Y', strtotime($ptr['transfer_date'])) : '' ?></span>
            </div>
        </div>
    </div>

    <div class="transfer-type-section">
        <span class="transfer-type-label">Transfer Type:</span>
        <span class="checkbox-item">
            <span class="checkbox <?= (isset($ptr['transfer_type']) && $ptr['transfer_type'] == 'reassignment') ? 'checked' : '' ?>"></span>
            Reassignment
        </span>
        <span class="checkbox-item">
            <span class="checkbox <?= (isset($ptr['transfer_type']) && $ptr['transfer_type'] == 'relocate') ? 'checked' : '' ?>"></span>
            Relocate
        </span>
        <span class="checkbox-item">
            <span class="checkbox <?= (isset($ptr['transfer_type']) && $ptr['transfer_type'] == 'others') ? 'checked' : '' ?>"></span>
            Others (specify)
            <span style="border-bottom: 1px solid #000; display: inline-block; min-width: 150px; margin-left: 5px;">
                <?= (isset($ptr['transfer_type']) && $ptr['transfer_type'] == 'others' && isset($ptr['transfer_type_others'])) ? htmlspecialchars($ptr['transfer_type_others']) : '' ?>
            </span>
        </span>
    </div>

    <table>
        <thead>
            <tr>
                <th class="col-date">Date<br>Acquired</th>
                <th class="col-property-no">Property No.</th>
                <th class="col-description">Description</th>
                <th class="col-amount">Amount</th>
                <th class="col-condition">Condition of PPE</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $rowCount = isset($items) && is_array($items) ? count($items) : 0;
            $minRows = 15;
            
            if (isset($items) && is_array($items)):
                foreach ($items as $item): 
            ?>
            <tr>
                <td class="col-date"><?= isset($item['date_acquired']) ? date('m/d/Y', strtotime($item['date_acquired'])) : '' ?></td>
                <td class="col-property-no"><?= htmlspecialchars($item['property_no'] ?? '') ?></td>
                <td class="col-description"><?= htmlspecialchars($item['description'] ?? '') ?></td>
                <td class="price-cell"><?= isset($item['amount']) ? number_format($item['amount'], 2) : '' ?></td>
                <td class="col-condition"><?= htmlspecialchars($item['condition'] ?? '') ?></td>
            </tr>
            <?php 
                endforeach;
            endif;
            
            // Add empty rows to reach minimum
            for ($i = $rowCount; $i < $minRows; $i++): 
            ?>
            <tr>
                <td class="col-date">&nbsp;</td>
                <td class="col-property-no">&nbsp;</td>
                <td class="col-description">&nbsp;</td>
                <td>&nbsp;</td>
                <td class="col-condition">&nbsp;</td>
            </tr>
            <?php endfor; ?>
        </tbody>
    </table>

    <div class="reason-section">
        <div class="reason-label">Reason for Transfer:</div>
        <div class="reason-lines">
            <div class="reason-line">
                <?php 
                if (isset($ptr['reason_for_transfer'])) {
                    $lines = explode("\n", $ptr['reason_for_transfer']);
                    echo htmlspecialchars($lines[0] ?? '');
                }
                ?>
            </div>
            <div class="reason-line">
                <?php 
                if (isset($ptr['reason_for_transfer'])) {
                    $lines = explode("\n", $ptr['reason_for_transfer']);
                    echo htmlspecialchars($lines[1] ?? '');
                }
                ?>
            </div>
        </div>
    </div>

    <div class="signatures">
        <div class="signature-block">
            <div class="signature-label">Released/Turn Over by:</div>
            <div class="signature-line">
                <?= isset($ptr['released_by_signature']) ? htmlspecialchars($ptr['released_by_signature']) : '' ?>
            </div>
            <div class="signature-sublabel">Signature:</div>
            <div class="signature-sublabel">Printed Name:</div>
            <div class="signature-sublabel">Designation:</div>
            <div class="date-field">
                <span class="date-label">Date:</span>
                <span class="date-value"><?= isset($ptr['date_released']) ? date('F j, Y', strtotime($ptr['date_released'])) : '' ?></span>
            </div>
        </div>
        
        <div class="signature-block">
            <div class="signature-label">Received/Accepted by:</div>
            <div class="signature-line">
                <?= isset($ptr['received_by_signature']) ? htmlspecialchars($ptr['received_by_signature']) : '' ?>
            </div>
            <div class="signature-name">SHERYL ROSE F. TECUICO</div>
            <div class="signature-title">AO I/Acting Supply Officer</div>
            <div class="date-field">
                <span class="date-label">Date:</span>
                <span class="date-value"><?= isset($ptr['date_received']) ? date('F j, Y', strtotime($ptr['date_received'])) : '' ?></span>
            </div>
        </div>
    </div>
</body>
</html>
