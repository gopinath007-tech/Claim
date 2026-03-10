<?php
/*
 * save_invoice.php
 * Updated to support new invoice fields: exam_month, exam_year, degree
 */

require 'db.php';
session_start();

// Custom error handler
set_error_handler(function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
});

try {
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        throw new Exception("Invalid request method.");
    }

    // === 1. Core Invoice Data ===
    $faculty_id      = (int)$_POST['faculty_id'];
    $invoice_date    = $_POST['invoice_date']; // Y-m-d
    $allowance_days  = (int)$_POST['allowance_days'];

    // === 2. New Required Fields: Exam Month, Year, Degree ===
    $exam_month      = trim($_POST['exam_month'] ?? '');
    $exam_year       = trim($_POST['exam_year'] ?? '');
    $degree          = trim($_POST['degree'] ?? ''); // Final value from JS (hidden field)

    // Validate new fields
    $valid_months = ['April', 'June', 'November'];
    if (!in_array($exam_month, $valid_months)) {
        throw new Exception("Please select a valid examination month (April, June, or November).");
    }

    if (!preg_match('/^\d{4}$/', $exam_year) || $exam_year < 2000 || $exam_year > 2100) {
        throw new Exception("Invalid examination year.");
    }

    if (empty($degree) || strlen($degree) > 50) {
        throw new Exception("Please select or enter a valid Degree (max 50 characters).");
    }

    // === 3. Form Totals (for tamper-check) ===
    $papers_total_form     = (float)$_POST['papers_total'];
    $allowance_total_form  = (float)$_POST['allowance_total'];
    $ta_fare_form          = (float)$_POST['ta_fare'];
    $grand_total_form      = (float)$_POST['grand_total'];

    if (empty($faculty_id)) {
        throw new Exception("Please select a faculty member.");
    }

    // === 4. Travel Data (only for Halting) ===
    $travel_from_city         = !empty($_POST['travel_from_city']) ? trim($_POST['travel_from_city']) : null;
    $travel_to_city           = !empty($_POST['travel_to_city']) ? trim($_POST['travel_to_city']) : null;
    $travel_fare              = (float)($_POST['travel_fare'] ?? 0.00);
    $travel_from_city_return  = !empty($_POST['travel_from_city_return']) ? trim($_POST['travel_from_city_return']) : null;
    $travel_to_city_return    = !empty($_POST['travel_to_city_return']) ? trim($_POST['travel_to_city_return']) : null;
    $travel_fare_return       = (float)($_POST['travel_fare_return'] ?? 0.00);

    // === 5. Process Line Items ===
    $line_items_post = $_POST['line_items'] ?? [];
    $line_items_to_save = [];
    $calculated_papers_total = 0.0;

    foreach ($line_items_post as $item) {
        if (!empty($item['course_id']) && !empty($item['papers']) && (int)$item['papers'] > 0) {
            $course_id   = (int)$item['course_id'];
            $price       = (float)$item['price'];
            $papers      = (int)$item['papers'];
            $subtotal    = $price * $papers;
            $calculated_papers_total += $subtotal;

            $line_items_to_save[] = [
                'course_id'     => $course_id,
                'course_code'   => trim($item['course_code'] ?? ''),
                'course_name'   => trim($item['course_name'] ?? ''),
                'price'         => $price,
                'papers'        => $papers,
                'subtotal'      => $subtotal,
            ];
        }
    }

    if (empty($line_items_to_save)) {
        throw new Exception("At least one paper correction is required.");
    }

    // === 6. Determine Allowance Type & Rate (Server-Side Secure) ===
    $stmt = $pdo->prepare("SELECT is_local FROM faculties WHERE id = ? AND is_active = 1");
    $stmt->execute([$faculty_id]);
    $faculty = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$faculty) {
        throw new Exception("Invalid or inactive faculty selected.");
    }

    $is_local = (bool)$faculty['is_local'];
    $allowance_type = $is_local ? 'Local' : 'Halting';
    $allowance_rate = $is_local ? LOCAL_ALLOWANCE_RATE : HALTING_ALLOWANCE_RATE;

    $calculated_allowance_total = $allowance_rate * $allowance_days;

    // === 7. Travel Allowance (Only for Halting) ===
    $calculated_ta_fare = 0.0;
    if (!$is_local) {
        $calculated_ta_fare = $travel_fare + $travel_fare_return;
    } else {
        // Force clear travel data for Local faculty
        $travel_from_city = $travel_to_city = $travel_from_city_return = $travel_to_city_return = null;
        $travel_fare = $travel_fare_return = 0.00;
    }

    // === 8. Final Grand Total ===
    $calculated_grand_total = $calculated_papers_total + $calculated_allowance_total + $calculated_ta_fare;

    // === 9. Tamper-Proof Validation ===
    $tolerance = 0.01;
    if (
        abs($papers_total_form - $calculated_papers_total) > $tolerance ||
        abs($allowance_total_form - $calculated_allowance_total) > $tolerance ||
        abs($ta_fare_form - $calculated_ta_fare) > $tolerance ||
        abs($grand_total_form - $calculated_grand_total) > $tolerance
    ) {
        throw new Exception("Security Error: Form data was modified. Please try again.");
    }

    // === 10. Save Invoice to Database ===
    $sql = "INSERT INTO invoices (
                faculty_id, invoice_date,
                exam_month, exam_year, degree,
                allowance_type, allowance_days,
                papers_total, allowance_total, ta_fare, grand_total,
                travel_from_city, travel_to_city, travel_fare,
                travel_from_city_return, travel_to_city_return, travel_fare_return,
                line_items
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
            )";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $faculty_id,
        $invoice_date . ' 00:00:00', // Convert to DATETIME
        $exam_month,
        $exam_year,
        $degree,
        $allowance_type,
        $allowance_days,
        $calculated_papers_total,
        $calculated_allowance_total,
        $calculated_ta_fare,
        $calculated_grand_total,
        $travel_from_city,
        $travel_to_city,
        $travel_fare,
        $travel_from_city_return,
        $travel_to_city_return,
        $travel_fare_return,
        json_encode($line_items_to_save, JSON_UNESCAPED_UNICODE)
    ]);

    $invoice_id = $pdo->lastInsertId();

    $_SESSION['message'] = "Invoice INV-{$invoice_id} created successfully!";
    header("Location: view_invoice.php?id={$invoice_id}");
    exit;

} catch (Exception $e) {
    $_SESSION['error'] = $e->getMessage();
    header("Location: create_invoice.php");
    exit;
}