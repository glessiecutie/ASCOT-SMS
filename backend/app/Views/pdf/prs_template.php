<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Property Return Slip</title>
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
        .header-section {
            margin-bottom: 15px;
        }
        .header-row {
            display: table;
            width: 100%;
            margin-bottom: 3px;
        }
        .header-field {
            display: table-cell;
            vertical-align: top;
        }
        .header-field.left {
            width: 60%;
        }
        .header-field.right {
            width: 40%;
            text-align: right;
        }
        .field-label {
            font-weight: normal;
            display: inline;
        }
        .field-value {
            display: inline;
            border-bottom: 1px solid #000;
            min-width: 200px;
            padding: 0 5px;
        }
        .purpose-section {
            margin: 10px 0;
            border: 1px solid #000;
            padding: 5px;
        }
        .purpose-options {
            display: inline-block;
        }
        .purpose-option {
            margin-right: 20px;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }
        .items-table th,
        .items-table td {
            border: 1px solid #000;
            padding: 4px;
            text-align: center;
            font-size: 9pt;
        }
        .items-table th {
            background-color: #f0f0f0;
            font-weight: bold;
        }
        .items-table td.text-left {
            text-align: left;
        }
        .items-table td.text-right {
            text-align: right;
        }
        .certification-section {
            margin-top: 20px;
            display: table;
            width: 100%;
        }
        .cert-left,
        .cert-right {
            display: table-cell;
            width: 50%;
            vertical-align: top;
            padding: 10px;
        }
        .cert-text {
            font-size: 9pt;
            margin-bottom: 10px;
            text-align: justify;
        }
        .signature-block {
            margin-top: 30px;
        }
        .signature-line {
            border-top: 1px solid #000;
            margin-top: 40px;
            text-align: center;
            font-weight: bold;
        }
        .signature-title {
            margin-top: 2px;
            text-align: center;
            font-size: 9pt;
        }
    </style>
</head>
<body>
    <!-- Header Image -->
    <div class="header-image">
        <img src="<?= base_url('images/prs_header.jpg') ?>" style="width: 100%; height: auto;" alt="PRS Header">
    </div>

    <!-- Header Information -->
    <div class="header-section">
        <div class="header-row">
            <div class="header-field left">
                <span class="field-label">PRS No.</span>
                <span class="field-value"><?= esc($prs['prs_no'] ?? '') ?></span>
            </div>
        </div>
        <div class="header-row">
            <div class="header-field left">
                <span class="field-label">Office:</span>
                <span class="field-value"><?= esc($prs['office_name'] ?? '') ?></span>
            </div>
        </div>
        <div class="header-row">
            <div class="header-field left">
                <span class="field-label">Fund Cluster:</span>
                <span class="field-value"><?= esc($prs['fund_cluster_name'] ?? '') ?></span>
            </div>
        </div>
        <div class="header-row">
            <div class="header-field left">
                <span class="field-label">Place of Storage:</span>
                <span class="field-value"><?= esc($prs['place_of_storage'] ?? '') ?></span>
            </div>
            <div class="header-field right">
                <span class="field-label">Date:</span>
                <span class="field-value"><?= esc($prs['date'] ?? '') ?></span>
            </div>
        </div>
    </div>

    <!-- Purpose Section -->
    <div class="purpose-section">
        <span class="field-label">PURPOSE:</span>
        <div class="purpose-options">
            <span class="purpose-option">
                for ( <?= (isset($prs['purpose']) && $prs['purpose'] == 'DISPOSAL') ? '✓' : '&nbsp;&nbsp;' ?> ) DISPOSAL
            </span>
            <span class="purpose-option">
                ( <?= (isset($prs['purpose']) && $prs['purpose'] == 'REPAIR') ? '✓' : '&nbsp;&nbsp;' ?> ) REPAIR
            </span>
            <span class="purpose-option">
                ( <?= (isset($prs['purpose']) && $prs['purpose'] == 'RETURNED') ? '✓' : '&nbsp;&nbsp;' ?> ) RETURNED
            </span>
            <span class="purpose-option">
                ( <?= (isset($prs['purpose']) && $prs['purpose'] == 'OTHERS') ? '✓' : '&nbsp;&nbsp;' ?> ) OTHERS
            </span>
        </div>
    </div>

    <!-- Items Table -->
    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 5%;">Item</th>
                <th style="width: 5%;">Qty</th>
                <th style="width: 5%;">Unit</th>
                <th style="width: 25%;">Description</th>
                <th style="width: 12%;">Property No.</th>
                <th style="width: 12%;">ICS/PAR No.</th>
                <th style="width: 12%;">Unit Value</th>
                <th style="width: 12%;">Total Value</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($items)): ?>
                <?php foreach ($items as $index => $item): ?>
                    <tr>
                        <td><?= $index + 1 ?></td>
                        <td><?= esc($item['quantity'] ?? '') ?></td>
                        <td><?= esc($item['unit'] ?? '') ?></td>
                        <td class="text-left"><?= esc($item['description'] ?? '') ?></td>
                        <td><?= esc($item['property_no'] ?? '') ?></td>
                        <td><?= esc($item['ics_par_no'] ?? '') ?></td>
                        <td class="text-right"><?= esc($item['unit_value'] ?? '') ?></td>
                        <td class="text-right"><?= esc($item['total_value'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php 
                // Add empty rows to make at least 20 rows total
                $emptyRows = max(0, 20 - count($items));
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
                    </tr>
                <?php endfor; ?>
            <?php else: ?>
                <?php for ($i = 0; $i < 20; $i++): ?>
                    <tr>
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
        </tbody>
    </table>

    <!-- Certification Section -->
    <div class="certification-section">
        <div class="cert-left">
            <div class="cert-text">
                I hereby certify that the item(s) / articles(s) describe above is/are hereby RETURNED as per above-cited purpose this _____ day of ________.
            </div>
            <div class="signature-block">
                <div class="signature-line">
                    <?= esc($prs['returned_by'] ?? '') ?>
                </div>
                <div class="signature-title">
                    Name and Signature
                </div>
            </div>
        </div>
        <div class="cert-right">
            <div class="cert-text">
                I hereby certify that the item(s) / articles(s) describe above is/are hereby ACCEPTED this _____ day of ________.
            </div>
            <div class="signature-block">
                <div class="signature-line">
                    SHERYL ROSE F. TECUICO
                </div>
                <div class="signature-title">
                    AO I/Acting Supply Officer
                </div>
            </div>
        </div>
    </div>
</body>
</html>
