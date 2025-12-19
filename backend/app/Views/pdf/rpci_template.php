<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RPCI - Report on Physical Count of Inventories</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            font-size: 9pt;
            line-height: 1.2;
            padding: 15mm;
        }

        .header {
            text-align: center;
            margin-bottom: 15px;
        }

        .header h2 {
            font-size: 11pt;
            font-weight: bold;
            margin: 3px 0;
        }

        .header h3 {
            font-size: 10pt;
            font-weight: bold;
            margin: 3px 0;
        }

        .header p {
            font-size: 9pt;
            margin: 2px 0;
        }

        .info-section {
            margin: 15px 0;
        }

        .info-row {
            display: table;
            width: 100%;
            margin-bottom: 3px;
        }

        .info-left {
            display: table-cell;
            width: 40%;
            vertical-align: top;
        }

        .info-right {
            display: table-cell;
            width: 60%;
            text-align: right;
            vertical-align: top;
        }

        .info-label {
            font-weight: normal;
            display: inline-block;
            min-width: 100px;
        }

        .info-value {
            font-weight: normal;
            border-bottom: 1px solid #000;
            display: inline-block;
            min-width: 200px;
            padding: 0 5px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0;
            font-size: 8pt;
        }

        th {
            background-color: #f0f0f0;
            border: 1px solid #000;
            padding: 4px 3px;
            text-align: center;
            font-weight: bold;
            font-size: 7.5pt;
            vertical-align: middle;
        }

        td {
            border: 1px solid #000;
            padding: 3px;
            vertical-align: top;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .text-left {
            text-align: left;
        }

        .item-number {
            width: 30px;
            text-align: center;
        }

        .description {
            width: 180px;
        }

        .stock-number {
            width: 70px;
            text-align: center;
        }

        .unit {
            width: 40px;
            text-align: center;
        }

        .unit-value {
            width: 60px;
            text-align: right;
        }

        .balance {
            width: 50px;
            text-align: center;
        }

        .on-hand {
            width: 50px;
            text-align: center;
        }

        .shortage-qty {
            width: 50px;
            text-align: center;
        }

        .shortage-value {
            width: 65px;
            text-align: right;
        }

        .remarks {
            width: 80px;
            font-size: 7pt;
        }

        .total-row {
            font-weight: bold;
            background-color: #f9f9f9;
        }

        .signature-section {
            margin-top: 25px;
            font-size: 8.5pt;
        }

        .signature-row {
            display: table;
            width: 100%;
            margin-top: 15px;
        }

        .signature-col {
            display: table-cell;
            width: 33.33%;
            text-align: center;
            vertical-align: top;
            padding: 0 10px;
        }

        .signature-line {
            border-bottom: 1px solid #000;
            min-height: 30px;
            margin-bottom: 3px;
        }

        .signature-name {
            font-weight: bold;
            margin: 3px 0;
        }

        .signature-title {
            font-size: 7.5pt;
            margin: 2px 0;
        }

        .column-header-group {
            background-color: #e8e8e8;
        }

        .sub-header {
            font-size: 7pt;
            font-weight: normal;
        }

        .note {
            font-size: 7pt;
            font-style: italic;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h2>REPORT ON THE PHYSICAL COUNT OF INVENTORIES</h2>
        <h3>CONSUMABLE AND SEMI-EXPENDABLE PROPERTIES</h3>
        <p>(Type of Inventory Item)</p>
    </div>

    <div class="info-section">
        <div class="info-row">
            <div class="info-left">
                <span class="info-label">Fund Cluster:</span>
                <span class="info-value"><?= esc($rpci['fund_cluster_name'] ?? '') ?></span>
            </div>
            <div class="info-right">
                <span class="info-label">Stock Card No.:</span>
                <span class="info-value"><?= esc($rpci['stock_card_no'] ?? '') ?></span>
            </div>
        </div>
        
        <div class="info-row">
            <div class="info-left">
                <span class="info-label">For which</span>
                <span class="info-value"><?= esc($rpci['accountable_person'] ?? '') ?></span>
            </div>
            <div class="info-right">
                <span class="info-label">As at</span>
                <span class="info-value"><?= date('F d, Y', strtotime($rpci['report_date'])) ?></span>
            </div>
        </div>
        
        <div class="info-row">
            <div class="info-left"></div>
            <div class="info-right">
                <span class="info-value" style="min-width: 150px;">
                    <?= esc($rpci['fund_cluster_name'] ?? 'ASCOT') ?>
                </span>
                <span class="info-label">is accountable, having assumed such accountability on</span>
                <span class="info-value" style="min-width: 120px;">
                    <?= date('F d, Y', strtotime($rpci['report_date'])) ?>
                </span>
            </div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th rowspan="2" class="item-number">Item<br>Number</th>
                <th rowspan="2" class="description">Article/Description</th>
                <th rowspan="2" class="stock-number">Stock<br>Number</th>
                <th rowspan="2" class="unit">Unit of<br>Measure</th>
                <th rowspan="2" class="unit-value">Unit<br>Value</th>
                <th colspan="3" class="column-header-group">Balance Per Card</th>
                <th colspan="3" class="column-header-group">On Hand Per</th>
                <th colspan="2" class="column-header-group">Shortage/Overage</th>
                <th rowspan="2" class="remarks">Remarks</th>
            </tr>
            <tr>
                <th class="balance sub-header">(Quantity)</th>
                <th class="balance sub-header">(Quantity)</th>
                <th class="balance sub-header">(Quantity)</th>
                <th class="on-hand sub-header">(Quantity)</th>
                <th class="on-hand sub-header">(Quantity)</th>
                <th class="on-hand sub-header">(Quantity)</th>
                <th class="shortage-qty sub-header">(Quantity)</th>
                <th class="shortage-value sub-header">Value</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($items)): ?>
                <?php 
                $totalValue = 0;
                $totalShortageOverage = 0;
                foreach ($items as $item): 
                    $itemTotal = floatval($item['unit_value'] ?? 0) * intval($item['balance_per_card'] ?? 0);
                    $shortageOverageValue = floatval($item['shortage_overage_value'] ?? 0);
                    $totalValue += $itemTotal;
                    $totalShortageOverage += $shortageOverageValue;
                ?>
                <tr>
                    <td class="item-number text-center"><?= esc($item['item_number'] ?? '') ?></td>
                    <td class="description text-left"><?= esc($item['description'] ?? '') ?></td>
                    <td class="stock-number text-center"><?= esc($item['stock_number'] ?? '') ?></td>
                    <td class="unit text-center"><?= esc($item['unit'] ?? '') ?></td>
                    <td class="unit-value text-right"><?= number_format(floatval($item['unit_value'] ?? 0), 2) ?></td>
                    <td class="balance text-center"><?= esc($item['balance_per_card'] ?? '0') ?></td>
                    <td class="balance text-center">0</td>
                    <td class="balance text-center">0</td>
                    <td class="on-hand text-center"><?= esc($item['on_hand_per_count'] ?? '0') ?></td>
                    <td class="on-hand text-center">0</td>
                    <td class="on-hand text-center">0</td>
                    <td class="shortage-qty text-center"><?= esc($item['shortage_overage_qty'] ?? '0') ?></td>
                    <td class="shortage-value text-right"><?= number_format($shortageOverageValue, 2) ?></td>
                    <td class="remarks text-left"><?= esc($item['remarks'] ?? 'issued') ?></td>
                </tr>
                <?php endforeach; ?>
                
                <!-- Total Row -->
                <tr class="total-row">
                    <td colspan="4" class="text-center">Total</td>
                    <td class="text-right"><?= number_format($totalValue, 2) ?></td>
                    <td colspan="7"></td>
                    <td class="text-right"><?= number_format($totalShortageOverage, 2) ?></td>
                    <td></td>
                </tr>
                
                <!-- Empty Rows for spacing -->
                <?php for ($i = count($items); $i < 8; $i++): ?>
                <tr>
                    <td class="item-number">&nbsp;</td>
                    <td class="description">&nbsp;</td>
                    <td class="stock-number">&nbsp;</td>
                    <td class="unit">&nbsp;</td>
                    <td class="unit-value">&nbsp;</td>
                    <td class="balance">&nbsp;</td>
                    <td class="balance">&nbsp;</td>
                    <td class="balance">&nbsp;</td>
                    <td class="on-hand">&nbsp;</td>
                    <td class="on-hand">&nbsp;</td>
                    <td class="on-hand">&nbsp;</td>
                    <td class="shortage-qty">&nbsp;</td>
                    <td class="shortage-value">&nbsp;</td>
                    <td class="remarks">&nbsp;</td>
                </tr>
                <?php endfor; ?>
            <?php else: ?>
                <tr>
                    <td colspan="14" class="text-center" style="padding: 20px;">No items found</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="signature-section">
        <div class="signature-row">
            <div class="signature-col">
                <div style="margin-bottom: 5px;">Certified Correct by:</div>
                <div class="signature-line">
                    <?php if (!empty($rpci['certified_by'])): ?>
                        <div style="padding-top: 15px;"><?= esc($rpci['certified_by']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="signature-title">Administrative Officer V / Supply Officer</div>
            </div>
            
            <div class="signature-col">
                <div style="margin-bottom: 5px;">Approved by:</div>
                <div class="signature-line">
                    <?php if (!empty($rpci['approved_by'])): ?>
                        <div style="padding-top: 15px;"><?= esc($rpci['approved_by']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="signature-title">Vice President for Administration, Planning and Finance</div>
            </div>
            
            <div class="signature-col">
                <div style="margin-bottom: 5px;">Verified by:</div>
                <div class="signature-line">
                    <?php if (!empty($rpci['verified_by'])): ?>
                        <div style="padding-top: 15px;"><?= esc($rpci['verified_by']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="signature-title">Signature over Printed Name of COA Representative</div>
            </div>
        </div>
    </div>
</body>
</html>
