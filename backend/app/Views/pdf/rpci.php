<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #000; padding: 4px; text-align: center; }
        .header { text-align: center; font-weight: bold; }
        .signatories td { border: none; }
    </style>
</head>
<body>
    <div class="header">REPORT ON THE PHYSICAL COUNT OF INVENTORIES<br>
    CONSUMABLE AND SEMI-EXPENDABLE PROPERTIES<br>
    (Type of Inventory Item)</div>
    <br>
    As at ____ <?= date('F d, Y', strtotime($report['report_date'])) ?> ____
    <br>
    Stock Card No.: <?= $report['stock_card_no'] ?><br>
    Fund Cluster: <?= $report['fund_cluster'] ?><br>
    For which <?= $report['accountable_person'] ?><br>
    <table>
        <tr>
            <th>Item Number</th>
            <th>Article/Description</th>
            <th>Stock Number</th>
            <th>Unit of Measure</th>
            <th>Unit Value</th>
            <th>Balance Per Card (Qty)</th>
            <th>On Hand Per Count (Qty)</th>
            <th>Shortage/Overage (Qty)</th>
            <th>Shortage/Overage (Value)</th>
            <th>Remarks</th>
        </tr>
        <?php foreach ($items as $item): ?>
        <tr>
            <td><?= $item['item_number'] ?></td>
            <td><?= $item['description'] ?></td>
            <td><?= $item['stock_number'] ?></td>
            <td><?= $item['unit'] ?></td>
            <td><?= number_format($item['unit_value'], 2) ?></td>
            <td><?= $item['balance_per_card'] ?></td>
            <td><?= $item['on_hand_per_count'] ?></td>
            <td><?= $item['shortage_overage_qty'] ?></td>
            <td><?= number_format($item['shortage_overage_value'], 2) ?></td>
            <td><?= $item['remarks'] ?></td>
        </tr>
        <?php endforeach; ?>
        <tr>
            <td colspan="4">Total</td>
            <td><?= number_format($report['total_value'], 2) ?></td>
            <td colspan="5"></td>
        </tr>
    </table>
    <br>
    <table class="signatories" width="100%">
        <tr>
            <td>Certified Correct by:<br><br>_________________________<br><?= $report['certified_by'] ?></td>
            <td>Approved by:<br><br>_________________________<br><?= $report['approved_by'] ?></td>
            <td>Verified by:<br><br>_________________________<br><?= $report['verified_by'] ?></td>
        </tr>
    </table>
</body>
</html>
