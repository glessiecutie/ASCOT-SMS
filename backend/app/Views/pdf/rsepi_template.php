<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Report of School Equipment Property Issued</title>
    <style>
        @page {
            margin: 15mm;
        }
        body {
            font-family: Arial, sans-serif;
            font-size: 10pt;
            line-height: 1.2;
            margin: 0;
            padding: 0;
        }
        .header-image {
            width: 100%;
            margin-bottom: 10px;
        }
        .entity-info {
            margin-bottom: 15px;
        }
        .info-row {
            display: table;
            width: 100%;
            margin-bottom: 3px;
        }
        .info-field {
            display: table-cell;
            vertical-align: top;
        }
        .info-field.left {
            width: 70%;
        }
        .info-field.right {
            width: 30%;
            text-align: right;
        }
        .field-label {
            font-weight: normal;
            display: inline;
        }
        .field-value {
            display: inline;
            border-bottom: 1px solid #000;
            min-width: 150px;
            padding: 0 5px;
        }
        .main-table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }
        .main-table th,
        .main-table td {
            border: 1px solid #000;
            padding: 4px;
            font-size: 9pt;
        }
        .main-table th {
            background-color: #f0f0f0;
            font-weight: bold;
            text-align: center;
        }
        .header-section {
            text-align: center;
            font-weight: bold;
        }
        .supply-section {
            text-align: left;
            padding-left: 10px !important;
        }
        .accounting-section {
            text-align: center;
        }
        .main-table td.text-left {
            text-align: left;
        }
        .main-table td.text-center {
            text-align: center;
        }
        .main-table td.text-right {
            text-align: right;
        }
        .total-row {
            font-weight: bold;
        }
        .signature-section {
            margin-top: 20px;
            display: table;
            width: 100%;
        }
        .sig-left,
        .sig-right {
            display: table-cell;
            width: 50%;
            vertical-align: top;
            padding: 10px;
        }
        .cert-text {
            font-size: 9pt;
            margin-bottom: 20px;
            text-align: justify;
        }
        .signature-block {
            margin-top: 40px;
            text-align: center;
        }
        .signature-name {
            font-weight: bold;
            border-top: 1px solid #000;
            padding-top: 2px;
            display: inline-block;
            min-width: 250px;
        }
        .signature-title {
            font-size: 9pt;
            margin-top: 2px;
        }
        .date-field {
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <!-- Header Image -->
    <div class="header-image">
        <img src="<?= base_url('images/rsepi_header.jpg') ?>" style="width: 100%; height: auto;" alt="RSEPI Header">
    </div>

    <!-- Entity Information -->
    <div class="entity-info">
        <div class="info-row">
            <div class="info-field left">
                <span class="field-label">Entity Name:</span>
                <span class="field-value"><?= esc($rsepi['entity_name'] ?? 'AURORA STATE COLLEGE OF TECHNOLOGY') ?></span>
            </div>
            <div class="info-field right">
                <span class="field-label">Serial No.:</span>
                <span class="field-value"><?= esc($rsepi['serial_no'] ?? '') ?></span>
            </div>
        </div>
        <div class="info-row">
            <div class="info-field left">
                <span class="field-label">Fund Cluster:</span>
                <span class="field-value"><?= esc($rsepi['fund_cluster_name'] ?? '') ?></span>
            </div>
            <div class="info-field right">
                <span class="field-label">Date:</span>
                <span class="field-value"><?= esc($rsepi['date'] ?? '') ?></span>
            </div>
        </div>
    </div>

    <!-- Main Table -->
    <table class="main-table">
        <thead>
            <tr>
                <th colspan="5" class="header-section supply-section">
                    To be filled up by the Supply and/or Property Division/Unit
                </th>
                <th colspan="2" class="header-section accounting-section">
                    To be filled up by the Accounting<br>Division Unit
                </th>
            </tr>
            <tr>
                <th style="width: 10%;">ICS No.</th>
                <th style="width: 12%;">Semi-<br>expendable</th>
                <th style="width: 35%;">Item Description</th>
                <th style="width: 8%;">Unit</th>
                <th style="width: 10%;">Quantity<br>Issued</th>
                <th style="width: 12%;">Unit Cost</th>
                <th style="width: 13%;">Amount</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($items)): ?>
                <?php 
                $currentIcsNo = '';
                $itemCount = 0;
                foreach ($items as $item): 
                    $showIcsNo = ($item['ics_no'] ?? '') !== $currentIcsNo;
                    $currentIcsNo = $item['ics_no'] ?? '';
                    $itemCount++;
                ?>
                    <tr>
                        <td class="text-center">
                            <?= $showIcsNo ? esc($item['ics_no'] ?? '') : '' ?>
                        </td>
                        <td class="text-center"><?= esc($item['semi_expendable'] ?? '') ?></td>
                        <td class="text-left"><?= esc($item['description'] ?? '') ?></td>
                        <td class="text-center"><?= esc($item['unit'] ?? '') ?></td>
                        <td class="text-center"><?= esc($item['quantity_issued'] ?? '') ?></td>
                        <td class="text-right"><?= esc($item['unit_cost'] ?? '') ?></td>
                        <td class="text-right"><?= esc($item['amount'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php 
                // Add empty rows to make at least 15 rows total
                $emptyRows = max(0, 15 - $itemCount);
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
                    </tr>
                <?php endfor; ?>
            <?php else: ?>
                <?php for ($i = 0; $i < 15; $i++): ?>
                    <tr>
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
                <td colspan="5">&nbsp;</td>
                <td class="text-right">TOTAL</td>
                <td class="text-right"><?= esc($rsepi['total_amount'] ?? '0.00') ?></td>
            </tr>
        </tbody>
    </table>

    <!-- Signature Section -->
    <div class="signature-section">
        <div class="sig-left">
            <div class="cert-text">
                I hereby certify to the correctness of the above information.
            </div>
            <div class="signature-block">
                <div class="signature-name">
                    <?= esc($rsepi['certified_by'] ?? 'JUNE DL. ESPINOSA') ?>
                </div>
                <div class="signature-title">
                    Signature over Printed Name of Supply and/or Property Custodian
                </div>
            </div>
            <div class="date-field">
                Date: <span class="field-value" style="min-width: 150px;"><?= esc($rsepi['certified_date'] ?? '') ?></span>
            </div>
        </div>
        <div class="sig-right">
            <div class="cert-text" style="visibility: hidden;">
                Placeholder for alignment
            </div>
            <div class="signature-block">
                <div style="margin-bottom: 10px;">Posted by:</div>
                <div class="signature-name">
                    <?= esc($rsepi['posted_by'] ?? 'ROXZAN G. ALALAG, CPA') ?>
                </div>
                <div class="signature-title">
                    Signature over Printed Name of Designated of Accounting Staff
                </div>
            </div>
            <div class="date-field">
                Date: <span class="field-value" style="min-width: 150px;"><?= esc($rsepi['posted_date'] ?? '') ?></span>
            </div>
        </div>
    </div>
</body>
</html>
