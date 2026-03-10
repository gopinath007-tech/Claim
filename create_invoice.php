<?php
require 'db.php';
session_start();

/* ----------  FACULTIES  ---------- */
$faculties_stmt = $pdo->query("SELECT id, name, is_local FROM faculties WHERE is_active = 1 ORDER BY name");
$faculties = $faculties_stmt->fetchAll(PDO::FETCH_ASSOC);

/* ----------  TOM-SELECT OPTIONS FOR FACULTY  ---------- */
$faculty_options = json_encode(array_map(function($f){
    return [
        'id'       => (int)$f['id'],
        'text'     => $f['name'],
        'is_local' => (int)$f['is_local']
    ];
}, $faculties));

/* ----------  COURSES  ---------- */
$courses_stmt = $pdo->query("SELECT id, course_code, course_name, price FROM courses ORDER BY course_code");
$courses = $courses_stmt->fetchAll(PDO::FETCH_ASSOC);
$courses_json = json_encode(array_column($courses, null, 'コース'));
$tomselect_options = json_encode(array_map(function($c) {
    return [
        'id'    => (int)$c['id'],
        'text'  => $c['course_code'].' - '.$c['course_name'],
        'price' => (float)$c['price']
    ];
}, $courses));

/* ----------  MESSAGES  ---------- */
$message = $_SESSION['message'] ?? null;
$error   = $_SESSION['error'] ?? null;
unset($_SESSION['message'], $_SESSION['error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create New Invoice</title>
    <link rel="icon" href="logo2.jpeg" type="image/png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>

    <style>
        body { font-family: 'Inter', sans-serif; background-color: burlywood; }
        .form-input{
            width:100%;padding:0.5rem 0.75rem;border:1px solid burlywood;
            border-radius:0.5rem;box-shadow:0 1px 2px 0 rgba(0,0,0,0.05);
            transition:border-color .15s ease-in-out,box-shadow .15s ease-in-out;
            text-align: center;
        }
        .form-input:focus{
            outline:none;border-color:#3B82F6;box-shadow:0 0 0 3px #deb887;
        }
        .total-display{font-size:1.125rem;font-weight:600;color:#1F2937;}
        .ts-control{padding:0.5rem 0.75rem!important;min-height:38px!important;}
        .ts-dropdown{z-index:50;}

        /* ====================== SAVE BUTTON MAGIC ====================== */
        .save-btn {
            position: relative;
            width: 130px;
            height: 60px;
            background: #1e40af;
            border-radius: 16px;
            overflow: hidden;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(7, 13, 30, 1);
            transition: height 0.5s cubic-bezier(0.68, -0.55, 0.265, 1.55),
                transform 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275),
                box-shadow 0.4s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .save-btn:hover {
            height: 80px;
            transform: translateY(-6px);
            box-shadow: 0 12px 30px rgba(30, 64, 175, 0.45);
        }
        .save-btn:active { transform: translateY(-1px); }
        .save-icon {
            width: 30px; height: 30px; fill: white;
            position: absolute; top: 50%; left: 50%;
            transform: translate(-50%, -50%);
            transition: all 0.6s cubic-bezier(0.68, -0.55, 0.265, 1.55); z-index: 2;
        }
        .save-btn:hover .save-icon { top: 28px; animation: spin 2s linear infinite; }
        @keyframes spin { from { transform: translate(-50%, -50%) rotate(0deg); } to { transform: translate(-50%, -50%) rotate(360deg); } }
        .save-text {
            position: absolute; bottom: -30px; left: 0; right: 0;
            text-align: center; color: white; font-weight: 600; font-size: 14px;
            opacity: 0; transform: translateY(10px);
            transition: all 0.6s cubic-bezier(0.68, -0.55, 0.265, 1.55); z-index: 1;
        }
        .save-btn:hover .save-text { bottom: 14px; opacity: 1; transform: translateY(0); }
        .save-btn::before {
            content: ''; position: absolute; top: 50%; left: 50%;
            width: 0; height: 0; background: rgba(255, 255, 255, 0.15);
            border-radius: 50%; transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s; z-index: 0;
        }
        .save-btn:hover::before { width: 300px; height: 300px; }

        /* ====================== ADD PAPER BUTTON MAGIC ====================== */
        .add-paper-btn {
            position: relative; display: flex; align-items: center;
            height: 40px; padding: 0; background: #16a34a; border: none;
            border-radius: 8px; overflow: hidden; cursor: pointer;
            box-shadow: 0 2px 8px rgba(22, 163, 74, 0.3);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            font-family: 'Inter', sans-serif; font-weight: 600; color: white;
            width: 40px;
        }
        .add-icon {
            position: absolute; left: 12px; top: 50%; transform: translateY(-50%);
            font-size: 18px; font-weight: bold; width: 20px; height: 20px;
            display: flex; align-items: center; justify-content: center;
            transition: all 0.5s cubic-bezier(0.68, -0.55, 0.265, 1.55); z-index: 2;
        }
        .add-text {
            opacity: 0; transform: translateX(-10px);
            transition: all 0.5s cubic-bezier(0.68, -0.55, 0.265, 1.55);
            white-space: nowrap; padding-left: 28px; padding-right: 16px; font-size: 14px;
        }
        .add-paper-btn:hover {
            width: 140px; background: #15803d;
            box-shadow: 0 4px 16px rgba(22, 163, 74, 0.4);
        }
        .add-paper-btn:hover .add-icon {
            transform: translateY(-50%) rotate(225deg); color: #fbbf24; left: 10px;
        }
        .add-paper-btn:hover .add-text { opacity: 1; transform: translateX(0); }
        .add-paper-btn:active { transform: translateY(1px); box-shadow: 0 2px 6px rgba(22, 163, 74, 0.3); }
        .add-paper-btn::after {
            content: ''; position: absolute; top: 50%; left: 50%;
            width: 0; height: 0; background: rgba(255, 255, 255, 0.3);
            border-radius: 50%; transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s; pointer-events: none; opacity: 0;
        }
        .add-paper-btn:active::after { width: 200px; height: 200px; opacity: 1; transition: 0s; }

        .back-btn {
            display: flex; align-items: center; justify-content: center;
            width: 150px; height: 50px; background-image: linear-gradient(to top, #D8D9DB 0%, #fff 80%, #FDFDFD 100%);
            border-radius: 30px; border: 1px solid #8F9092; font-family: "Source Sans Pro", sans-serif;
            font-size: 14px; font-weight: 600; color: #8c6532ff; text-shadow: 0 1px #fff;
            text-decoration: none; transition: all 0.2s ease;
        }
        .back-btn:hover {
            box-shadow: 0 4px 3px 1px #deb887, 0 6px 8px #deb887, 0 -4px 4px #deb887,
                        0 -6px 4px #deb887, inset 0 0 3px 3px #b79b76ff;
        }

        /* TRASH BIN */
        .remove-trash { width: 16px; height: 20px; background: gray; display: inline-block;
            margin: 0 auto; position: relative; top: 7px; border-bottom-right-radius: 6px;
            border-bottom-left-radius: 6px; cursor: pointer; transition: transform .2s ease; }
        .remove-trash span { position: absolute; height: 6px; width: 25px; background: gray;
            top: -8px; left: -4px; right: -6px; border-top-left-radius: 6px;
            border-top-right-radius: 6px; transform-origin: 19% 100%; transition: transform .25s; }
        .remove-trash span:after { content: ''; position: absolute; width: 10px; height: 3px;
            background: gray; top: -4px; border-top-left-radius: 6px; border-top-right-radius: 6px; left: 7px; }
        .remove-trash i { position: relative; width: 3px; height: 18px; background: black;
            display: block; margin: 2px auto; border-radius: 1px; }
        .remove-trash i:after, .remove-trash i:before { content: ''; width: 3px; height: 16px;
            background: black; position: absolute; border-radius: 1px; }
        .remove-trash i:after { left: -5px; } .remove-trash i:before { right: -5px; }
        .remove-trash:hover { transform: scale(1.1); }
        .remove-trash:hover span { transform: rotate(-45deg); }
    </style>
</head>
<body>
<div class="container mx-auto p-4 md:p-8">
    <header class="mb-8 flex justify-between items-center">
        <h1 class="text-3xl font-bold text-gray-800">Create New Invoice</h1>
        <a href="index.php" class="back-btn">Back</a>
    </header>

    <?php if ($message): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-4">
            <?=htmlspecialchars($message)?>
        </div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4">
            <?=nl2br(htmlspecialchars($error))?>
        </div>
    <?php endif; ?>

    <form id="invoice-form" action="save_invoice.php" method="POST" class="bg-white p-6 md:p-8 rounded-lg shadow-lg">

        <!-- Faculty Details -->
        <fieldset class="mb-8 p-4 border border-gray-200 rounded-lg">
            <legend class="text-xl font-semibold text-gray-700 px-2">Faculty Details</legend>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mt-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Select Faculty</label>
                    <input type="text" id="faculty-search" class="form-input" placeholder="Search faculty…" autocomplete="off">
                    <input type="hidden" name="faculty_id" id="faculty_id_hidden">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Faculty Type</label>
                    <input type="text" id="faculty_type_display" class="form-input bg-gray-100" value="--" readonly>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Invoice Date</label>
                    <input type="date" name="invoice_date" class="form-input" value="<?=date('Y-m-d')?>" required>
                </div>
            </div>
        </fieldset>

        <!-- NEW: Examination Details -->
        <fieldset class="mb-8 p-4 border border-gray-200 rounded-lg">
            <legend class="text-xl font-semibold text-gray-700 px-2">Examination Details</legend>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mt-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Examination Month <span class="text-red-600">*</span></label>
                    <select name="exam_month" id="exam_month" class="form-input" required>
                        <option value="" disabled>Select Month</option>
                        <option value="April">April</option>
                        <option value="June">June</option>
                        <option value="November" selected>November</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Examination Year <span class="text-red-600">*</span></label>
                    <input type="number" name="exam_year" id="exam_year" class="form-input" value="<?=date('Y')?>" min="2020" max="2035" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Degree / Programme <span class="text-red-600">*</span></label>
                    <select id="degree_select" class="form-input" required>
                        <option value="" disabled selected>Select Degree</option>
                        <option value="B.Sc">B.Sc</option>
                        <option value="B.Com">B.Com</option>
                        <option value="BBA">BBA</option>
                        <option value="BCA">BCA</option>
                        <option value="BA">BA</option>
                        <option value="M.Sc">M.Sc</option>
                        <option value="M.Com">M.Com</option>
                        <option value="MBA">MBA</option>
                        <option value="MA">MA</option>
                        <option value="Other">Other</option>
                    </select>
                    <input type="text" id="degree_other" class="form-input mt-2" placeholder="Enter degree name" style="display:none;" autocomplete="off">
                    <input type="hidden" name="degree" id="degree_hidden">
                </div>
            </div>
        </fieldset>

        <!-- Paper Corrections -->
        <fieldset class="mb-8 p-4 border border-gray-200 rounded-lg">
            <legend class="text-xl font-semibold text-gray-700 px-2">Paper Corrections</legend>
            <div class="overflow-x-auto mt-4">
                <table class="min-w-full">
                    <thead class="border-b border-gray-300">
                        <tr>
                            <th class="py-2 px-2 text-left text-sm font-medium text-gray-600 w-2/5">Course</th>
                            <th class="py-2 px-2 text-left text-sm font-medium text-gray-600 w-1/5">Rate (₹)</th>
                            <th class="py-2 px-2 text-left text-sm font-medium text-gray-600 w-1/5">No. of Papers</th>
                            <th class="py-2 px-2 text-left text-sm font-medium text-gray-600 w-1/5">Subtotal (₹)</th>
                            <th class="py-2 px-2 text-center text-sm font-medium text-gray-600">Action</th>
                        </tr>
                    </thead>
                    <tbody id="line-items-container"></tbody>
                </table>
            </div>
            <div class="mt-4 inline-block">
                <button type="button" id="add-line-item" class="add-paper-btn">
                    <span class="add-icon">+</span>
                    <span class="add-text">Add Paper</span>
                </button>
            </div>
        </fieldset>

        <!-- Allowances & Travel -->
        <fieldset class="mb-8 p-4 border border-gray-200 rounded-lg">
            <legend class="text-xl font-semibold text-gray-700 px-2">Allowances & Travel</legend>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mt-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Allowance Rate (per day)</label>
                    <input type="text" id="allowance_rate_display" class="form-input bg-gray-100" value="0.00" readonly>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Allowance Days</label>
                    <input type="number" name="allowance_days" id="allowance_days" class="form-input" value="0" min="0">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Total Allowance</label>
                    <input type="text" id="allowance_total_display" class="form-input bg-gray-100 text-lg font-semibold" value="0.00" readonly>
                </div>
            </div>

            <div id="travel-section" class="mt-6 pt-6 border-t border-gray-200 grid grid-cols-1 md:grid-cols-4 gap-6" style="display:none;">
                <h3 class="md:col-span-4 text-md font-medium text-gray-600 mt-2">Travel Fare (Onward)</h3>
                <input type="text" name="travel_from_city" id="travel_from_city" placeholder="From City" class="form-input md:col-span-2">
                <input type="text" name="travel_to_city" id="travel_to_city" placeholder="To City" class="form-input">
                <input type="number" name="travel_fare" id="travel_fare_onward" placeholder="Fare (₹)" class="form-input travel-fare" step="0.01" min="0" value="0">

                <h3 class="md:col-span-4 text-md font-medium text-gray-600 mt-2">Travel Fare (Return)</h3>
                <input type="text" name="travel_from_city_return" id="travel_from_city_return" placeholder="From City" class="form-input md:col-span-2">
                <input type="text" name="travel_to_city_return" id="travel_to_city_return" placeholder="To City" class="form-input">
                <input type="number" name="travel_fare_return" id="travel_fare_return" placeholder="Fare (₹)" class="form-input travel-fare" step="0.01" min="0" value="0">
            </div>
        </fieldset>

        <!-- Totals -->
        <div class="bg-gray-50 p-6 rounded-lg shadow-inner">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="text-gray-600">Papers Total:</div>
                <div class="text-right md:text-left total-display" id="papers-total-display">₹0.00</div>
                <div class="text-gray-600">Total TA:</div>
                <div class="text-right md:text-left total-display" id="ta-total-display">₹0.00</div>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-4">
                <div class="text-gray-600">Total Allowance:</div>
                <div class="text-right md:text-left total-display" id="allowance-total-summary">₹0.00</div>
                <div class="text-2xl font-bold text-gray-800">Grand Total:</div>
                <div class="text-right md:text-left text-2xl font-bold text-blue-600" id="grand-total-display">₹0.00</div>
            </div>

            <input type="hidden" name="papers_total" id="papers_total_hidden">
            <input type="hidden" name="ta_fare" id="ta_total_hidden">
            <input type="hidden" name="allowance_total" id="allowance_total_hidden">
            <input type="hidden" name="grand_total" id="grand_total_hidden">
        </div>

        <div class="mt-8 flex justify-end">
            <button type="submit" class="save-btn">
                <svg class="save-icon" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path d="M17 3H5C3.89 3 3 3.9 3 5V19C3 20.1 3.89 21 5 21H19C20.1 21 21 20.1 21 19V7L17 3ZM19 19H5V5H16V8H19V19ZM12 17C13.6569 17 15 15.6569 15 14C15 12.3431 13.6569 11 12 11C10.3431 11 9 12.3431 9 14C9 15.6569 10.3431 17 12 17ZM7 9H17V7H7V9Z"/>
                </svg>
                <div class="save-text">Save Invoice</div>
            </button>
        </div>
    </form>
</div>

<script>
window.addEventListener('DOMContentLoaded', () => {
    const coursesData       = <?php echo $courses_json; ?>;
    const tomselectOptions  = <?php echo $tomselect_options; ?>;
    const facultyOptions    = <?php echo $faculty_options; ?>;
    const LOCAL_RATE        = <?php echo defined('LOCAL_ALLOWANCE_RATE') ? LOCAL_ALLOWANCE_RATE : 150; ?>;
    const HALTING_RATE      = <?php echo defined('HALTING_ALLOWANCE_RATE') ? HALTING_ALLOWANCE_RATE : 300; ?>;
    let lineItemCounter = 0;

    // Degree handling
    const degreeSelect = document.getElementById('degree_select');
    const degreeOther  = document.getElementById('degree_other');
    const degreeHidden = document.getElementById('degree_hidden');

    degreeSelect.addEventListener('change', function() {
        if (this.value === 'Other') {
            degreeOther.style.display = 'block';
            degreeOther.required = true;
            degreeOther.focus();
            degreeHidden.value = degreeOther.value.trim();
        } else {
            degreeOther.style.display = 'none';
            degreeOther.required = false;
            degreeHidden.value = this.value;
        }
    });
    degreeOther.addEventListener('input', () => {
        degreeHidden.value = degreeOther.value.trim();
    });

    // Existing elements
    const facultySearch          = document.getElementById('faculty-search');
    const facultyIdHidden        = document.getElementById('faculty_id_hidden');
    const facultyTypeDisplay     = document.getElementById('faculty_type_display');
    const allowanceRateDisplay   = document.getElementById('allowance_rate_display');
    const allowanceDaysInput     = document.getElementById('allowance_days');
    const travelSection          = document.getElementById('travel-section');
    const fromCityOnward         = document.getElementById('travel_from_city');
    const toCityOnward           = document.getElementById('travel_to_city');
    const fromCityReturn         = document.getElementById('travel_from_city_return');
    const toCityReturn           = document.getElementById('travel_to_city_return');
    const fareOnward             = document.getElementById('travel_fare_onward');
    const fareReturn             = document.getElementById('travel_fare_return');
    const addLineItemBtn         = document.getElementById('add-line-item');
    const lineItemsContainer     = document.getElementById('line-items-container');

    // Faculty TomSelect
    const facultyTS = new TomSelect('#faculty-search', {
        maxItems: 1, valueField: 'id', labelField: 'text', searchField: ['text'],
        options: facultyOptions, placeholder: 'Search faculty…',
        onItemAdd: function(value) {
            const opt = this.options[value];
            facultyIdHidden.value = value;
            if (opt.is_local === 1) {
                facultyTypeDisplay.value = 'Local';
                allowanceRateDisplay.value = LOCAL_RATE.toFixed(2);
                travelSection.style.display = 'none';
                clearTravel();
            } else {
                facultyTypeDisplay.value = 'Halting';
                allowanceRateDisplay.value = HALTING_RATE.toFixed(2);
                travelSection.style.display = 'grid';
            }
            updateTotals();
        },
        onItemRemove: function() {
            facultyIdHidden.value = '';
            facultyTypeDisplay.value = '--';
            allowanceRateDisplay.value = '0.00';
            travelSection.style.display = 'none';
            clearTravel();
            updateTotals();
        }
    });

    addLineItemBtn?.addEventListener('click', addLineItemRow);
    fromCityOnward?.addEventListener('input', () => toCityReturn.value = fromCityOnward.value);
    toCityOnward?.addEventListener('input',   () => fromCityReturn.value = toCityOnward.value);
    fareOnward?.addEventListener('input', () => fareReturn.value = fareOnward.value);
    allowanceDaysInput?.addEventListener('input', updateTotals);
    lineItemsContainer?.addEventListener('input', e => {
        if (e.target.classList.contains('num-papers')) updateLineItemSubtotal(e.target.closest('tr'));
    });
    lineItemsContainer?.addEventListener('click', e => {
        const removeButton = e.target.closest('.remove-line-item');
        if (removeButton) { removeButton.closest('tr').remove(); updateTotals(); }
    });
    fareOnward?.addEventListener('input', updateTotals);
    fareReturn?.addEventListener('input', updateTotals);

    addLineItemRow(); // initial row

    function clearTravel() {
        [fromCityOnward, toCityOnward, fromCityReturn, toCityReturn, fareOnward, fareReturn]
            .forEach(el => el && (el.value = '0'));
    }

    function addLineItemRow() {
        lineItemCounter++;
        const row = document.createElement('tr');
        row.className = 'border-b border-gray-200 line-item-row';
        const searchId = `course-search-${lineItemCounter}`;
        const hiddenId = `line_items[${lineItemCounter}][course_id]`;

        row.innerHTML = `
            <td class="px-2 py-2">
                <input type="text" id="${searchId}" class="form-input course-search w-full" placeholder="Type to search course…" autocomplete="off">
                <input type="hidden" name="${hiddenId}" class="hidden-course-id">
                <input type="hidden" name="line_items[${lineItemCounter}][course_code]" class="hidden-course-code">
                <input type="hidden" name="line_items[${lineItemCounter}][course_name]" class="hidden-course-name">
                <input type="hidden" name="line_items[${lineItemCounter}][price]" class="hidden-price">
            </td>
            <td class="px-2 py-2"><input type="text" class="form-input bg-gray-100 course-rate" value="0.00" readonly></td>
            <td class="px-2 py-2"><input type="number" name="line_items[${lineItemCounter}][papers]" class="form-input num-papers" value="0" min="0" required></td>
            <td class="px-2 py-2"><input type="text" class="form-input bg-gray-100 subtotal" value="0.00" readonly></td>
            <td class="px-2 py-2 text-center">
                <div class="remove-trash remove-line-item">
                    <span></span><i></i>
                </div>
            </td>
        `;
        lineItemsContainer.appendChild(row);

        new TomSelect(`#${searchId}`, {
            maxItems: 1, valueField: 'id', labelField: 'text', searchField: ['text'],
            options: tomselectOptions,
            onItemAdd: function(value) {
                const opt = this.options[value];
                const tr  = this.control.closest('tr');
                const [code, name] = opt.text.split(' - ');
                tr.querySelector('.hidden-course-id').value   = value;
                tr.querySelector('.hidden-course-code').value = code;
                tr.querySelector('.hidden-course-name').value = name;
                tr.querySelector('.hidden-price').value       = opt.price;
                tr.querySelector('.course-rate').value        = opt.price.toFixed(2);
                updateLineItemSubtotal(tr);
            },
            onItemRemove: function() {
                const tr = this.control.closest('tr');
                tr.querySelector('.course-rate').value = '0.00';
                tr.querySelectorAll('.hidden-course-id,.hidden-course-code,.hidden-course-name,.hidden-price')
                    .forEach(i => i.value = '');
                updateLineItemSubtotal(tr);
            }
        });
    }

    function updateLineItemSubtotal(row) {
        const rate   = parseFloat(row.querySelector('.course-rate').value || 0);
        const papers = parseInt(row.querySelector('.num-papers').value || 0, 10);
        const sub    = rate * papers;
        row.querySelector('.subtotal').value = sub.toFixed(2);
        updateTotals();
    }

    function updateTotals() {
        let papersTotal = 0;
        document.querySelectorAll('.line-item-row').forEach(r => {
            papersTotal += parseFloat(r.querySelector('.subtotal').value || 0);
        });

        const allowanceRate = parseFloat(allowanceRateDisplay.value || 0);
        const allowanceDays = parseInt(allowanceDaysInput.value || 0, 10);
        const allowanceTotal = allowanceRate * allowanceDays;

        let taTotal = 0;
        if (travelSection.style.display !== 'none') {
            const onward = parseFloat(fareOnward.value || 0);
            const ret    = parseFloat(fareReturn.value || 0);
            taTotal = onward + ret;
        }

        const grandTotal = papersTotal + allowanceTotal + taTotal;

        document.getElementById('papers-total-display').textContent  = `₹${papersTotal.toFixed(2)}`;
        document.getElementById('allowance_total_display').value     = allowanceTotal.toFixed(2);
        document.getElementById('allowance-total-summary').textContent = `₹${allowanceTotal.toFixed(2)}`;
        document.getElementById('ta-total-display').textContent      = `₹${taTotal.toFixed(2)}`;
        document.getElementById('grand-total-display').textContent   = `₹${grandTotal.toFixed(2)}`;

        document.getElementById('papers_total_hidden').value   = papersTotal.toFixed(2);
        document.getElementById('allowance_total_hidden').value = allowanceTotal.toFixed(2);
        document.getElementById('ta_total_hidden').value       = taTotal.toFixed(2);
        document.getElementById('grand_total_hidden').value   = grandTotal.toFixed(2);
    }
});
</script>
</body>
</html>