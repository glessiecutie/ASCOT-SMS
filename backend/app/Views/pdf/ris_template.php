<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Requisition and Issue Slip</title>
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
            padding: 0;
        }
        
        .header-image {
            width: 100%;
            display: block;
        }
        
        .form-title {
            font-size: 12px;
            font-weight: bold;
            text-align: center;
            padding: 5px;
            background-color: #f0f0f0;
            border: 1px solid #000;
            margin-bottom: 10px;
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
            width: 80px;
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
            margin-bottom: 15px;
        }
        
        table, th, td {
            border: 1px solid #000;
        }
        
        th {
            background-color: #f0f0f0;
            padding: 5px;
            font-size: 9px;
            font-weight: bold;
            text-align: center;
        }
        
        td {
            padding: 4px;
            font-size: 10px;
            vertical-align: top;
        }
        
        .col-stock {
            width: 6%;
            text-align: center;
        }
        
        .col-description {
            width: 30%;
        }
        
        .col-yes {
            width: 5%;
            text-align: center;
        }
        
        .col-unit {
            width: 8%;
            text-align: center;
        }
        
        .col-qty {
            width: 6%;
            text-align: center;
        }
        
        .col-no {
            width: 5%;
            text-align: center;
        }
        
        .col-unit-price {
            width: 12%;
            text-align: right;
            padding-right: 5px;
        }
        
        .col-total-price {
            width: 13%;
            text-align: right;
            padding-right: 5px;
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
            width: 25%;
            text-align: center;
            padding: 0 5px;
        }
        
        .signature-line {
            border-bottom: 1px solid #000;
            /* min-height: 40px; */
            margin-bottom: 3px;
        }
        
        .signature-label {
            font-size: 9px;
            margin-bottom: 2px;
        }
        
        .signature-name {
            font-weight: bold;
            font-size: 10px;
            margin-bottom: 2px;
        }
        
        .signature-title {
            font-size: 9px;
            font-style: italic;
        }
        
        .italic-note {
            font-size: 9px;
            font-style: italic;
        }
    </style>
</head>
<body>
    <div class="header">
        <img src="<?= FCPATH . 'images/ris_header.jpg' ?>" alt="RIS Header" class="header-image">
    </div>

    <div class="entity-info">
        <div class="entity-name">
            Entity Name: <span class="field-value">AURORA STATE COLLEGE OF TECHNOLOGY</span>
        </div>
        
        <div class="info-row">
            <div class="info-left">
                <span class="field-label">Division:</span>
                <span class="field-value"><?= isset($ris['division']) ? htmlspecialchars($ris['division']) : '' ?></span>
            </div>
            <div class="info-right">
                <span class="field-label">Date:</span>
                <span class="field-value"><?= isset($ris['created_at']) ? date('M d, Y', strtotime($ris['created_at'])) : '' ?></span>
            </div>
        </div>
        
        <div class="info-row">
            <div class="info-left">
                <span class="field-label">Office:</span>
                <span class="field-value"><?= isset($ris['office_name']) ? htmlspecialchars($ris['office_name']) : '' ?></span>
            </div>
            <div class="info-right">
                <span class="field-label">RIS No.:</span>
                <span class="field-value"><?= isset($ris['ris_number']) ? htmlspecialchars($ris['ris_number']) : '' ?></span>
            </div>
        </div>
        
        <div class="info-row">
            <div class="info-left">
                <span class="field-label"></span>
                <span class="field-value"></span>
            </div>
            <div class="info-right">
                <span class="field-label">Fund Cluster:</span>
                <span class="field-value"><?= isset($ris['fund_cluster']) ? htmlspecialchars($ris['fund_cluster']) : '' ?></span>
            </div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th rowspan="2" class="col-stock">Stock No.</th>
                <th colspan="3" style="border-bottom: 1px solid #000;">Requisition</th>
                <th colspan="3" style="border-bottom: 1px solid #000;">Stock Available</th>
                <th rowspan="2" style="border-top: 0;">Total Price</th>
            </tr>
            <tr>
                <th class="col-description" style="border-top: 0;">Description</th>
                <th  class="col-unit">Unit</th>
                <th  class="col-qty">Qty.</th>
                <th class="col-yes" style="border-top: 0;">Yes</th>
                <th class="col-no" style="border-top: 0;">No</th>
                <th class="col-unit-price" style="border-top: 0;">Unit Price</th>
                
            </tr>
        </thead>
       <tbody>
            <?php 
            $total = 0;
            $rowCount = isset($items) && is_array($items) ? count($items) : 0;
            $minRows = 15;
            
            if (isset($items) && is_array($items)):
                foreach ($items as $item): 
                    $itemTotal = ($item['quantity_requested'] ?? 0) * ($item['estimated_unit_cost'] ?? 0);
                    $total += $itemTotal;
            ?>
            <tr>
                <td class="col-stock"><?= htmlspecialchars($item['id'] ?? '') ?></td>
                <td class="col-description"><?= htmlspecialchars($item['description'] ?? '') ?></td>
                <td class="col-yes"><?= isset($item['stock_available']) && $item['stock_available'] == 'Yes' ? '✓' : '' ?></td>
                <td class="col-unit"><?= htmlspecialchars($item['unit'] ?? '') ?></td>
                <td class="col-qty"><?= htmlspecialchars($item['quantity_requested'] ?? '') ?></td>
                <td class="col-no"><?= isset($item['stock_available']) && $item['stock_available'] == 'No' ? '✓' : '' ?></td>
                <td class="col-unit-price"><?= number_format($item['estimated_unit_cost'] ?? 0, 2) ?></td>
                <td class="col-total-price"><?= number_format($itemTotal, 2) ?></td>
            </tr>
            <?php 
                endforeach;
            endif;
            
            // Add empty rows to reach minimum
            for ($i = $rowCount; $i < $minRows; $i++): 
            ?>
            <tr>
                <td class="col-stock">&nbsp;</td>
                <td class="col-description">&nbsp;</td>
                <td class="col-yes">&nbsp;</td>
                <td class="col-unit">&nbsp;</td>
                <td class="col-qty">&nbsp;</td>
                <td class="col-no">&nbsp;</td>
                <td class="col-unit-price">&nbsp;</td>
                <td class="col-total-price">&nbsp;</td>
            </tr>
            <?php endfor; ?>
            
            <tr>
                <td colspan="7" class="total-row">TOTAL</td>
                <td class="col-total-price total-row"><?= number_format($total, 2) ?></td>
            </tr>
        </tbody> 
    </table>

    <div class="purpose-section">
        <div class="purpose-label">Purpose:</div>
        <div class="purpose-value">
            <?= isset($ris['purpose']) ? nl2br(htmlspecialchars($ris['purpose'])) : '' ?>
        </div>
    </div>

    <div class="signatures">
        <div class="signature-block">
            
            <div style="margin-bottom: 15px; font-size: 9px;">Requested by:</div>
             <div class="signature-name"><?=  $ris['requested_by_name'] ?? '' ?></div>
            <div class="signature-line">
                <?= isset($ris['requested_by']) ? htmlspecialchars($ris['requested_by']) : '' ?>
            </div>
            <div class="signature-title"><?= htmlspecialchars($ris['requested_by_position'] ?? '') ?></div>
            <div class="signature-label italic-note">Signature Over Printed Name</div>
           
        </div>
        
        <div class="signature-block">

            <div style="margin-bottom: 15px; font-size: 9px;">Approved by:</div>
             <div class="signature-name"><?=  $ris['approved_by_name'] ?? '' ?></div>
            <div class="signature-line">
                <?= isset($ris['approved_by']) ? htmlspecialchars($ris['approved_by']) : '' ?>
            </div>
            <div class="signature-title"><?= htmlspecialchars($ris['approved_by_position'] ?? '') ?></div>
            <div class="signature-label italic-note">Signature Over Printed Name</div>
            
        </div>
        
        <div class="signature-block">
            <div style="margin-bottom: 15px; font-size: 9px;">Issued by:</div>
             <div class="signature-name"><?=  $ris['issued_by_name'] ?? '' ?></div>
            <div class="signature-line">
            </div>
            <div class="signature-title"><?= htmlspecialchars($ris['issued_by_position'] ?? '') ?></div>
            <div class="signature-label italic-note">Signature Over Printed Name</div>
            
        </div>
        
        <div class="signature-block">
            <div style="margin-bottom: 15px; font-size: 9px;">Received by:</div>
             <div class="signature-name"><?=  $ris['received_by_name'] ?? '' ?></div>
            <div class="signature-title"><?= htmlspecialchars($ris['received_by_position'] ?? '') ?></div>
            <div class="signature-label italic-note">Signature Over Printed Name</div>
        </div>
    </div>
</body>
</html>
