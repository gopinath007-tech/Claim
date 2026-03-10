<?php
require 'db.php';
session_start();

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("<h1 class='text-center text-red-600'>Invalid Invoice</h1>");
}

$id = (int)$_GET['id'];

$stmt = $pdo->prepare("
    SELECT i.*, f.name AS faculty_name, f.designation, f.department, f.college 
    FROM invoices i 
    JOIN faculties f ON i.faculty_id = f.id 
    WHERE i.id = ?
");
$stmt->execute([$id]);
$invoice = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$invoice) {
    die("<h1 class='text-center text-red-600'>Invoice Not Found</h1>");
}

$line_items = json_decode($invoice['line_items'], true) ?? [];
$total_papers = array_sum(array_column($line_items, 'papers'));
$allowance_rate = $invoice['allowance_days'] > 0 ? $invoice['allowance_total'] / $invoice['allowance_days'] : 0;

function numberToWords($num) {
    $ones = ["", "One", "Two", "Three", "Four", "Five", "Six", "Seven", "Eight", "Nine", "Ten",
             "Eleven", "Twelve", "Thirteen", "Fourteen", "Fifteen", "Sixteen", "Seventeen", "Eighteen", "Nineteen"];
    $tens = ["", "", "Twenty", "Thirty", "Forty", "Fifty", "Sixty", "Seventy", "Eighty", "Ninety"];

    if ($num == 0) return "Zero";
    if ($num < 20) return $ones[$num];
    if ($num < 100) return $tens[(int)($num/10)] . ($num%10 ? " " . $ones[$num%10] : "");
    if ($num < 1000) return $ones[(int)($num/100)] . " Hundred" . ($num%100 ? " and " . numberToWords($num%100) : "");
    if ($num < 100000) return numberToWords((int)($num/1000)) . " Thousand" . ($num%1000 ? " " . numberToWords($num%1000) : "");
    return $num;
}
$grand_total_words = ucfirst(numberToWords((int)$invoice['grand_total'])) . " Only";
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Claim Form - <?php echo $id; ?></title>
    <link rel="icon" href="logo2.jpeg" type="image/png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body { font-family: 'Times New Roman', serif; margin: 0; font-size: 13.5px; line-height: 1.35; position: relative; }
        .container { width: 100%; max-width: 800px; margin: auto; padding-top: 50px; }
        .header { text-align: center; border-bottom: 2px solid black; padding-bottom: 8px; position: relative; }
        .header img { max-height: 150px; border-radius: 2rem; object-fit: cover; width: 100%;}
        .college { font-size: 18px; font-weight: bold; margin: 3px 0; }
        .subtitle { font-size: 12px; margin: 2px 0; }
        .form-no { position: absolute;top:105px; right: 0; font-weight: bold; font-size: 13px; }
        .title { text-align: center; font-size: 19px; font-weight: bold; margin: 15px 0 10px; text-decoration: underline; }
        .memo { font-size: 13.5px; text-align: justify; margin: 10px 0 12px; line-height: 1.4; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; font-size: 13px; }
        td, th { border: 1px solid black; padding: 5px 6px; text-align: center; }
        th { background: #f0f0f0; font-weight: bold; }
        .text-left { text-align: left; }
        .text-right { text-align: right; }
        .total-row td { background: #f8f8f8; font-weight: bold; }
        .amount-words { margin: 12px 0 8px; font-size: 13.5px; }
        .signature { margin: 15px 0 20px; text-align: right; font-size: 13.5px; }
        .receipt { border: 0px solid black; padding: 10px; margin-top: 20px; font-size: 13.5px; }
        .receipt-title { text-align: center; font-weight: bold; text-decoration: underline; margin-bottom: 10px; font-size: 16px; }
        .receipt-grid { display: flex; justify-content: space-between; margin: 15px 0; }
        .receipt-grid div { width: 48%; }
        .footer { margin-top: 10px; font-size: 13.5px; }
        .home-btn {
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 1000;
        }
        .button {
            position: relative;
            border: none;
            background: transparent;
            padding: 0;
            outline: none;
            cursor: pointer;
            font-family: sans-serif;
        }
        .button .shadow {
            position: absolute;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(0, 0, 0, 0.25);
            border-radius: 8px;
            transform: translateY(2px) translateX(2PX);
            transition: transform 600ms cubic-bezier(0.3, 0.7, 0.4, 1);
        }
        .button .edge {
            position: absolute;
            top: 0; left: 0;
            width: 100%; height: 100%;
            border-radius: 8px;
            background: linear-gradient(to left, hsl(217, 33%, 16%) 0%, hsl(217, 33%, 32%) 8%, hsl(217, 33%, 32%) 92%, hsl(217, 33%, 16%) 100%);
        }
        .button .front {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 14px 32px;
            font-size: 1.3rem;
            font-weight: bold;
            color: black;
            background: hsla(0, 0%, 100%, 1.00);
            border-radius: 8px;
            transform: translateY(-4px);
            transition: transform 600ms cubic-bezier(0.3, 0.7, 0.4, 1);
        }
        .button:hover .shadow { transform: translateY(4px); transition: transform 250ms cubic-bezier(0.3, 0.7, 0.4, 1.5); }
        .button:hover .front { transform: translateY(-6px); transition: transform 250ms cubic-bezier(0.3, 0.7, 0.4, 1.5); }
        .button:active .shadow { transform: translateY(1px); transition: transform 34ms; }
        .button:active .front { transform: translateY(-2px); transition: transform 34ms; }
        .button .front span { user-select: none; }
        /* TRAPDOOR PRINT BUTTON */
        .trapdoor-print {
            position: fixed;
            top: 20px;
            right: 30px;
            width: 140px;
            height: 60px;
            background: white;
            border-radius: 16px;
            overflow: hidden;
            cursor: pointer;
            transition: all 0.4s ease-in-out;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .trapdoor-print:hover {
            background: #f0e171ff;
            box-shadow: inset 0 6px 15px rgba(0,0,0,0.5);
        }
        .trapdoor-print .door {
            position: absolute;
            width: 100%;
            height: 50%;
            background: white;
            overflow: hidden;
            z-index: 3;
            display: flex;
            justify-content: center;
            transition: top 0.4s cubic-bezier(0.68, -0.55, 0.265, 1.55), opacity 0.2s ease-in-out 0.2s;
        }
        .trapdoor-print .top { top: 0; align-items: flex-end; }
        .trapdoor-print .bottom { top: 50%; align-items: flex-start; }
        .trapdoor-print .door-icon {
            font-size: 24px;
            color: #01050a;
            transition: all 0.4s cubic-bezier(0.68, -0.55, 0.265, 1.55);
        }
        .trapdoor-print .top .door-icon { transform: translateY(12px); }
        .trapdoor-print .bottom .door-icon { transform: translateY(-12px); }
        .trapdoor-print:hover .top { top: -50%; opacity: 0; }
        .trapdoor-print:hover .bottom { top: 100%; opacity: 0; }
        .print-text {
            position: absolute;
            font-weight: 600;
            font-size: 16px;
            color: #00050e;
            opacity: 0;
            transition: opacity 0.3s ease-in-out;
            z-index: 1;
        }
        .trapdoor-print:hover .print-text { opacity: 1; }

        @page { size: A4 portrait; margin: 8mm; }
        @media print {
            body { padding: 5mm; font-size: 13px; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .home-btn,.trapdoor-print, .no-print { display: none !important; }
        }
    </style>
</head>
<body>
<div class="home-btn no-print">
    <button class="button" onclick="window.location.href='index.php'">
        <div class="shadow"></div>
        <div class="edge"></div>
        <div class="front">
            <i class="fas fa-home"></i>
        </div>
    </button>
</div>
<!-- BEAUTIFUL TRAPDOOR PRINT BUTTON -->
<div class="trapdoor-print no-print" onclick="window.print()">
    <div class="door top">
        <i class="fas fa-print door-icon"></i>
    </div>
    <div class="door bottom">
        <i class="fas fa-print door-icon"></i>
    </div>
    <span class="print-text">Print</span>
</div>


<div class="container">
    <!-- Header -->
    <div class="header">
        <img src="head.jpg" alt="College Header">
        <div class="form-no">Form No: COE/V/C-01</div>
    </div>

    <div class="title">CLAIM FORM AND RECEIPT</div>

    <div class="memo">
        Memo of Work done by <strong><?php echo htmlspecialchars($invoice['faculty_name']); ?></strong>, 
        <?php echo htmlspecialchars($invoice['designation'] ?: 'Professor'); ?> in <?php echo htmlspecialchars($invoice['department'] ?: 'CS'); ?>, 
        <?php echo htmlspecialchars($invoice['college'] ?: 'VHNSN College'); ?>, Virudhunagar in connection with valuing the answer 
        scripts of the <strong><?php echo strtoupper($invoice['degree']); ?> (Course) Degree Examination 
        <?php echo $invoice['exam_month'] . ' ' . $invoice['exam_year']; ?></strong> at V.H.N.S.N. College (Autonomous), Virudhunagar.
    </div>

    <table>
        <tr>
            <th width="6%">S.No</th>
            <th width="15%">Subject Code</th>
            <th width="38%">Title of the Paper</th>
            <th width="14%">No.of answer<br>scripts valued</th>
            <th width="12%">Rem.per<br>Script ₹</th>
            <th width="15%">Total ₹</th>
        </tr>
        <?php foreach ($line_items as $i => $item): ?>
        <tr>
            <td><?php echo $i + 1; ?>.</td>
            <td><?php echo htmlspecialchars($item['course_code']); ?></td>
            <td class="text-left"><?php echo htmlspecialchars($item['course_name']); ?></td>
            <td><?php echo (int)$item['papers']; ?></td>
            <td><?php echo number_format($item['price'], 0); ?></td>
            <td><?php echo number_format($item['subtotal'], 0); ?></td>
        </tr>
        <?php endforeach; ?>
        <tr class="total-row">
            <td colspan="3" class="text-left"><strong>Total</strong></td>
            <td><strong><?php echo $total_papers; ?></strong></td>
            <td></td></td>
            <td><strong><?php echo number_format($invoice['papers_total'], 0); ?></strong></td>
        </tr>

        <?php if ($invoice['ta_fare'] > 0): ?>
        <tr>
            <td colspan="6" style="background:#f0f0f0; font-weight:bold;">Travelling Allowance</td>
        </tr>
        <tr>
            <td colspan="2"><strong>Date</strong></td>
            <td><strong>From</strong></td>
            <td><strong>To</strong></td>
            <td colspan="2"><strong>₹</strong></td>
        </tr>
        <?php if ($invoice['travel_fare'] > 0): ?>
        <tr>
            <td colspan="2"><?php echo date('d-m-Y', strtotime($invoice['invoice_date'])); ?></td>
            <td><?php echo htmlspecialchars($invoice['travel_from_city']); ?></td>
            <td><?php echo htmlspecialchars($invoice['travel_to_city']); ?></td>
            <td colspan="2" class="text-right"><?php echo number_format($invoice['travel_fare'], 0); ?></td>
        </tr>
        <?php endif; ?>
        <?php if ($invoice['travel_fare_return'] > 0): ?>
        <tr>
            <td colspan="2"><?php echo date('d-m-Y', strtotime($invoice['invoice_date'])); ?></td>
            <td><?php echo htmlspecialchars($invoice['travel_from_city_return']); ?></td>
            <td><?php echo htmlspecialchars($invoice['travel_to_city_return']); ?></td>
            <td colspan="2" class="text-right"><?php echo number_format($invoice['travel_fare_return'], 0); ?></td>
        </tr>
        <?php endif; ?>
        <?php endif; ?>

        <?php if ($invoice['allowance_total'] > 0): ?>
        <tr>
            <td colspan="5" class="text-left">
                <?php 
                $type = $invoice['allowance_type'] === 'Halting' ? 'Outstation' : ucfirst($invoice['allowance_type']);
                echo $type . " allowance ₹" . number_format($allowance_rate, 0) . " Per day (" . $invoice['allowance_days'] . " day" . ($invoice['allowance_days'] > 1 ? 's' : '') . ")";
                ?>
            </td>
            <td><strong><?php echo number_format($invoice['allowance_total'], 0); ?></strong></td>
        </tr>
        <?php endif; ?>

        <tr class="total-row">
            <td colspan="5" class="text-right"><strong>Total</strong></td>
            <td><strong><?php echo number_format($invoice['grand_total'], 0); ?></strong></td>
        </tr>
    </table>

    <div class="amount-words">
        <strong>Amount (In words):</strong> <?php echo $grand_total_words; ?>
    </div>

    <div class="signature">Signature of Examiner</div><hr>

    <!-- Receipt -->
    <div class="receipt">
        <div class="receipt-title">RECEIPT</div>
        <p>Received the amount: ₹ <?php echo number_format($invoice['grand_total'], 0); ?>/-</p>
        <div class="receipt-grid">
            <div>
                <strong>Station</strong> : Virudhunagar<br>
                <strong>Date</strong>     : <?php echo date('d-m-Y', strtotime($invoice['invoice_date'])); ?>
            </div>
            <div class="text-right">
                <strong>Examiner</strong> : <?php echo htmlspecialchars($invoice['faculty_name']); ?><br>
                <strong>Address</strong>  : <?php echo htmlspecialchars($invoice['designation'] ?: 'Professor'); ?> in <?php echo htmlspecialchars($invoice['department'] ?: 'CS'); ?>,<br>
                      <?php echo htmlspecialchars($invoice['college'] ?: 'VHNSN College'); ?>,<br>
                      Virudhunagar.
            </div>
        </div>
        <div class="signature">Signature of Examiner</div>
    </div>

    <div class="footer">
        Claim made for Rs. <strong><?php echo number_format($invoice['grand_total'], 0); ?></strong> 
        (In words: <strong><?php echo $grand_total_words; ?></strong>) is checked, found correct and passed for payment.<br><br>
        Clerk: ___________________________ &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<br><br> Date : ___________________________<br><br><br>
        <div style="text-align:right;"><strong>Controller of Examinations</strong></div>
    </div>
</div>

</body>
</html>