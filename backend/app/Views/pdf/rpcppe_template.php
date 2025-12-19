<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Report on Physical Count of Property, Plant and Equipment</title>
    <style>
        @page {
            margin: 15mm;
            size: landscape;
        }
        body {
            font-family: Arial, sans-serif;
            font-size: 9pt;
            line-height: 1.2;
            margin: 0;
            padding: 0;
        }
        .header-section {
            margin-bottom: 15px;
        }
        .header-row {
            margin-bottom: 5px;
        }
        .field-label {
            font-weight: normal;
            font-style: italic;
        }
        .field-value {
            border-bottom: 1px solid #000;
            display: inline-block;
            min-width: 150px;
            padding: 0 5px;
        }
        .accountability-text {
            font-style: italic;
            margin: 10px 0;
        }
        .main-table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }
        .main-table th,
        .main-table td {
            border: 1px solid #000;
            padding: 3px;
            font-size: 8pt;
        }
        .main-table th {
            background-color: #f0f0f0;
            font-weight: bold;
            text-align: center;
            vertical-align: middle;
        }
        .main-table td {
            text-align: center;
            vertical-align: middle;
        }
        .main-table td.text-left {
            text-align: left;
        }
        .main-table td.text-right {
            text-align: right;
        }
        .total-row {
            font-weight: bold;
            background-color: #f0f0f0;
        }
        .signature-section {
            margin-top: 30px;
            display: table;
            width: 100%;
        }
        .sig-col {
            display: table-cell;
            width: 33.33%;
            padding: 10px;
            vertical-align: top;
        }
        .sig-label {
            margin-bottom: 5px;
        }
        .signature-block {
            margin-top: 40px;
        }
        .signature-name {
            font-weight: bold;
            border-top: 1px solid #000;
            padding-top: 2px;
            text-align: center;
        }
        .signature-title {
            font-size: 8pt;
            text-align: center;
            margin-top: 2px;
        }
    </style>
</head>
<body>
    <!-- Header Section -->
    <div class="header-section">
        <div class="header-row" style="text-align: right;">
            <span class="field-label">as of</span>
            <span class="field-value"><?= esc($rpcppe['as_of_date'] ?? '') ?></span>
        </div>
        <div class="header-row">
            <span class="field-label">Fund Cluster:</span>
            <span class="field-value"><?= esc($rpcppe['fund_cluster_name'] ?? '') ?></span>
        </div>
    </div>

    <!-- Accountability Text -->
    <div class="accountability-text">
        <span class="field-label">For which,</span>
        <span class="field-value" style="min-width: 250px;"><?= esc($rpcppe['accountable_person'] ?? '') ?></span>
        <span class="field-label">is accountable, having assumed such accountability in</span>
        <span class="field-value" style="min-width: 200px;"><?= esc($rpcppe['accountability_location'] ?? '') ?></span>
    </div>

    <!-- Main Table -->
    <table class="main-table">
        <thead>
            <tr>
                <th rowspan="2" style="width: 5%;">ARTICLES</th>
                <th rowspan="2" style="width: 18%;">DESCRIPTION</th>
                <th rowspan="2" style="width: 10%;">PROPERTY NUMBER</th>
                <th rowspan="2" style="width: 5%;">QTY.</th>
                <th rowspan="2" style="width: 5%;">UNIT</th>
                <th rowspan="2" style="width: 7%;">UNIT VALUE</th>
                <th rowspan="2" style="width: 8%;">TOTAL VALUE</th>
                <th rowspan="2" style="width: 8%;">QUANTITY PER PROPERTY CARD</th>
                <th rowspan="2" style="width: 8%;">QUANTITY PER PHYSICAL COUNT</th>
                <th colspan="2" style="width: 12%;">SHORTAGE/OVERAGE</th>
                <th rowspan="2" style="width: 14%;">REMARKS</th>
            </tr>
            <tr>
                <th style="width: 6%;">QUANTITY</th>
                <th style="width: 6%;">VALUE</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($items)): ?>
                <?php foreach ($items as $index => $item): ?>
                    <tr>
                        <td><?= $index + 1 ?></td>
                        <td class="text-left"><?= esc($item['description'] ?? '') ?></td>
                        <td><?= esc($item['property_number'] ?? '') ?></td>
                        <td><?= esc($item['quantity'] ?? '') ?></td>
                        <td><?= esc($item['unit'] ?? '') ?></td>
                        <td class="text-right"><?= esc($item['unit_value'] ?? '') ?></td>
                        <td class="text-right"><?= esc($item['total_value'] ?? '') ?></td>
                        <td><?= esc($item['qty_per_property_card'] ?? '') ?></td>
                        <td><?= esc($item['qty_per_physical_count'] ?? '') ?></td>
                        <td><?= esc($item['shortage_overage_qty'] ?? '') ?></td>
                        <td class="text-right"><?= esc($item['shortage_overage_value'] ?? '') ?></td>
                        <td class="text-left"><?= esc($item['remarks'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php 
                // Add empty rows to make at least 10 rows total
                $emptyRows = max(0, 10 - count($items));
                for ($i = 0; $i < $emptyRows; $i++): 
                ?>
                    <tr>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                    </tr>
                <?php endfor; ?>
            <?php else: ?>
                <?php for ($i = 0; $i < 10; $i++): ?>
                    <tr>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                    </tr>
                <?php endfor; ?>
            <?php endif; ?>
            <!-- Total Row -->
            <tr class="total-row">
                <td colspan="2">TOTAL</td>
                <td>&nbsp;</td>
                <td>&nbsp;</td>
                <td>&nbsp;</td>
                <td>&nbsp;</td>
                <td class="text-right"><?= esc($rpcppe['total_value'] ?? '0.00') ?></td>
                <td>&nbsp;</td>
                <td>&nbsp;</td>
                <td>&nbsp;</td>
                <td class="text-right"><?= esc($rpcppe['total_shortage_overage'] ?? '0.00') ?></td>
                <td>&nbsp;</td>
            </tr>
        </tbody>
    </table>

    <!-- Signature Section -->
    <div class="signature-section">
        <div class="sig-col">
            <div class="sig-label">Certified Correct by:</div>
            <div class="signature-block">
                <div class="signature-name">
                    <?= esc($rpcppe['certified_by'] ?? 'SHERYL ROSE F. TECUICO') ?>
                </div>
                <div class="signature-title">
                    Admin Officer I/Acting Supply Officer
                </div>
            </div>
        </div>
        <div class="sig-col">
            <div class="sig-label">Approved by:</div>
            <div class="signature-block">
                <div class="signature-name">
                    <?= esc($rpcppe['approved_by'] ?? 'EUTIQUIO L. ROTAQUIO, JR., PhD.') ?>
                </div>
                <div class="signature-title">
                    SUC President II
                </div>
            </div>
        </div>
        <div class="sig-col">
            <div class="sig-label">Verified by:</div>
            <div class="signature-block">
                <div class="signature-name">
                    <?= esc($rpcppe['verified_by'] ?? '') ?>
                </div>
                <div class="signature-title">
                    &nbsp;
                </div>
            </div>
        </div>
    </div>
</body>
</html>
