<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>College Billing System - Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="icon" href="logo2.jpeg" type="image/png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Montserrat:wght@900&family=Lato:wght@300;700&display=swap" rel="stylesheet">
    <style>
        body { 
            font-family: 'Inter', sans-serif;
            background-color: #fcfdfeff;
            scroll-behavior: smooth;
        }
        .college-header {
            max-height: 150px;
            border-radius: 2rem;
            object-fit: cover;
            box-shadow: 0 4px 50px rgba(0,0,0,0.3);
        }
        .mes { padding-top: 10px; }

        /* MOUNTAINS TITLE */
        .word {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            padding-bottom: 20px;
            padding-left: 120px;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: #f1e718ff;
            font-family: 'Montserrat', sans-serif;
            font-weight: 900;
            user-select: none;
        }
        .char {
            display: inline-block;
            position: relative;
            top: 0;
            transition: top 0.5s cubic-bezier(0.19, 1, 0.22, 1), transform 0.5s ease;
        }
        .word:hover .char:nth-child(even) { top: -20px; transform: translateY(-5px) translateX(20px) scale(1.1); color: yellowgreen; }
        .word:hover .char:nth-child(odd) { top: 20px; transform: translateY(5px) translateX(20px) scale(1.1); color: black; }
        .word:hover .char { text-shadow: 0 10px 20px rgba(0,0,0,0.2); }

        /* ANIMATED BUTTONS */
        .anim-btn {
            position: relative;
            width: 160px;
            height: 50px;
            margin: 8px 0;
            overflow: hidden;
            border: 1px solid #000;
            border-radius: 8px;
            font-family: 'Lato', sans-serif;
            font-weight: 700;
            font-size: 11px;
            letter-spacing: 1px;
            display: block;
            transition: transform 0.3s ease;
            opacity: 0;
            transform: translateY(-10px);
        }
        .anim-btn.show {
            opacity: 1;
            transform: translateY(0);
            transition: all 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
        }
        .anim-btn:nth-child(1).show { transition-delay: 0.1s; }
        .anim-btn:nth-child(2).show { transition-delay: 0.2s; }
        .anim-btn:nth-child(3).show { transition-delay: 0.3s; }

        .anim-btn:hover { transform: scale(1.05); }
        .anim-btn button {
            width: 101%;
            height: 100%;
            background: #000;
            color: #fff;
            border: none;
            cursor: pointer;
            position: relative;
            z-index: 1;
        }
        .anim-btn .mas {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            color: white;
            font-weight: bold;
            font-size: 11px;
            pointer-events: none;
            z-index: 2;
            text-align: center;
            text-shadow: 0 0px 8px rgba(0,0,0,0.8);
        }

        /* Button Animations */
        .btn-create button { -webkit-mask: url("https://raw.githubusercontent.com/robin-dela/css-mask-animation/master/img/nature-sprite.png") no-repeat; mask: url("https://raw.githubusercontent.com/robin-dela/css-mask-animation/master/img/nature-sprite.png") no-repeat; -webkit-mask-size: 2300% 100%; mask-size: 2300% 100%; -webkit-animation: ani2 0.7s steps(22) forwards; animation: ani2 0.7s steps(22) forwards; }
        .btn-create button:hover { -webkit-animation: ani 0.7s steps(22) forwards; animation: ani 0.7s steps(22) forwards; }

        .btn-faculty button { -webkit-mask: url("https://raw.githubusercontent.com/robin-dela/css-mask-animation/master/img/urban-sprite.png") no-repeat; mask: url("https://raw.githubusercontent.com/robin-dela/css-mask-animation/master/img/urban-sprite.png") no-repeat; -webkit-mask-size: 3000% 100%; mask-size: 3000% 100%; -webkit-animation: ani2 0.7s steps(29) forwards; animation: ani2 0.7s steps(29) forwards; }
        .btn-faculty button:hover { -webkit-animation: ani 0.7s steps(29) forwards; animation: ani 0.7s steps(29) forwards; }

        .btn-courses button { -webkit-mask: url("https://raw.githubusercontent.com/pizza3/asset/master/natureSmaller.png") no-repeat; mask: url("https://raw.githubusercontent.com/pizza3/asset/master/natureSmaller.png") no-repeat; -webkit-mask-size: 7100% 100%; mask-size: 7100% 100%; -webkit-animation: ani2 0.7s steps(70) forwards; animation: ani2 0.7s steps(70) forwards; }
        .btn-courses button:hover { -webkit-animation: ani 0.7s steps(70) forwards; animation: ani 0.7s steps(70) forwards; }

        @keyframes ani { from { mask-position: 0 0; } to { mask-position: 100% 0; } }
        @keyframes ani2 { from { mask-position: 100% 0; } to { mask-position: 0 0; } }

        /* EYE ICON PULSE */
        @keyframes softPulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.2); }
        }
        .group-hover\:animate-soft-pulse:hover { animation: softPulse 0.6s ease-in-out; }

        /* Search Input */
        .search-input {
            padding-left: 2.5rem;
            border: 1px solid #d1d5db;
            transition: all 0.2s ease;
        }
        .search-input:focus {
            outline: none;
            border-color: #f59e0b;
            box-shadow: 0 0 0 3px rgba(251, 191, 36, 0.3);
        }
        .search-icon {
            position: absolute;
            left: 0.75rem;
            top: 50%;
            transform: translateY(-50%);
            color: #6b7280;
        }

        /* Hamburger Button */
        .hamburger {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            width: 50px;
            height: 50px;
            background: #1f2937;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
        .hamburger:hover { background: #374151; transform: scale(1.05); }
        .hamburger span {
            width: 22px;
            height: 2px;
            background: white;
            margin: 3px 0;
            transition: 0.3s;
            border-radius: 2px;
        }
        .hamburger.active span:nth-child(1) { transform: rotate(45deg) translate(5px, 5px); }
        .hamburger.active span:nth-child(2) { opacity: 0; }
        .hamburger.active span:nth-child(3) { transform: rotate(-45deg) translate(7px, -6px); }

        /* Dropdown Container */
        .dropdown-menu {
            position: absolute;
            top: 100%;
            right: 0;
            width: 180px;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
            padding: 12px;
            margin-top: 8px;
            z-index: 50;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all 0.3s ease;
        }
        .dropdown-menu.open {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }
        .wel{
            padding-left: 115px;
        }
        /* Responsive */
        @media (max-width: 768px) {
            .word { font-size: 1.8rem; }
            .anim-btn { width: 140px; margin: 6px auto; }
            .dropdown-menu { width: 160px; right: 8px; }
        }
        @media (max-width: 480px) {
            .word { font-size: 1.4rem; letter-spacing: 0.05em; }
            .anim-btn { width: 100%; max-width: 160px; }
            .dropdown-menu { width: calc(100% - 16px); left: 8px; right: 8px; }
        }
    </style>
</head>
<body class="bg-yellow-100 min-h-screen">

<div class="container mx-auto p-4 md:p-8">

    <!-- College Header Banner -->
    <header class="mb-8">
        <img src="head1.jpg" alt="VHNSN College Header" class="college-header w-full shadow-md">
    </header>
    <a href="chat.php" class="ml-4 inline-flex items-center px-4 py-2 bg-blue-600 text-white font-semibold rounded-lg shadow-md hover:bg-blue-700 transition">
    <i class="fas fa-robot mr-2"></i> AI Chat Assistant
</a>

    <!-- Main Card -->
    <section class="bg-white rounded-xl shadow-md p-6 md:p-8 relative max-w-6xl mx-auto">

        <!-- STICKY HEADER: Centered Title + Right Hamburger -->
<div class="sticky-header sticky top-0 bg-white z-10 -mx-6 md:-mx-8 px-6 md:px-8 py-4 border-b border-gray-200">
    <div class="flex flex-col items-center text-center space-y-2 md:flex-row md:justify-between md:items-center md:space-y-0">
        <!-- Centered Text -->
        <div>
            <div class="word mx-20">
                <span class="char">COLLEGE</span>
                <span class="char">&nbsp;</span><span class="char">&nbsp;</span>
                <span class="char">BILLING</span>
                <span class="char">&nbsp;</span><span class="char">&nbsp;</span>
                <span class="char">SYSTEM</span>
            </div>
            <p class="mx-20 wel">Welcome🙏🏻 to the invoice management dashboard.</p>
        </div>

        <!-- Hamburger (Right) -->
        <div class="relative">
            <button id="hamburgerBtn" class="hamburger">
                <span></span><span></span><span></span>
            </button>

            <!-- Dropdown Menu -->
            <div id="dropdownMenu" class="dropdown-menu bg-yellow-100">
                <a href="create_invoice.php" class="anim-btn btn-create">
                    <button></button>
                    <div class="mas">+ CREATE INVOICE</div>
                </a>
                <a href="faculties.php" class="anim-btn btn-faculty">
                    <button></button>
                    <div class="mas">MANAGE FACULTY</div>
                </a>
                <a href="courses.php" class="anim-btn btn-courses">
                    <button></button>
                    <div class="mas">MANAGE COURSES</div>
                </a>
            </div>
        </div>
    </div>
</div>

        <!-- Recent Invoices -->
        <main class="mt-6">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-2xl font-semibold text-gray-700">Recent Invoices</h2>
                <div class="relative">
                    <input type="text" id="invoiceSearch" placeholder="Search invoices..." 
                           class="w-full md:w-64 pl-10 pr-4 py-2 border rounded-lg shadow-sm search-input">
                    <svg class="w-5 h-5 search-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                </div>
            </div>

            <div class="overflow-x-auto rounded-lg border border-gray-200">
                <table class="min-w-full bg-white divide-y divide-gray-200" id="invoicesTable">
                    <thead class="bg-yellow-100">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Invoice ID</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Faculty Name</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Grand Total</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200" id="invoicesBody">
                        <?php
                        require 'db.php';
                        $sql = "SELECT i.id, f.name, i.invoice_date, i.allowance_type, i.grand_total 
                                FROM invoices i
                                JOIN faculties f ON i.faculty_id = f.id
                                ORDER BY i.invoice_date DESC
                                LIMIT 20";
                        $stmt = $pdo->query($sql);

                        if ($stmt->rowCount() > 0) {
                            while ($row = $stmt->fetch()) {
                                $invId = "INV-" . $row['id'];
                                $facultyName = $row['name'];
                                $date = date('d M, Y', strtotime($row['invoice_date']));
                                $type = $row['allowance_type'];
                                $amount = "₹" . number_format($row['grand_total'], 2);

                                echo "<tr class='hover:bg-gray-50 transition-colors invoice-row' data-id='$invId' data-name='$facultyName' data-date='$date' data-type='$type' data-amount='$amount'>";
                                echo "<td class='px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900'>$invId</td>";
                                echo "<td class='px-6 py-4 whitespace-nowrap text-sm text-gray-700'>$facultyName</td>";
                                echo "<td class='px-6 py-4 whitespace-nowrap text-sm text-gray-700'>$date</td>";
                                echo "<td class='px-6 py-4 whitespace-nowrap text-sm text-gray-700'>";
                                if ($type == 'Halting') {
                                    echo "<span class='px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800'>Halting</span>";
                                } else {
                                    echo "<span class='px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800'>Local</span>";
                                }
                                echo "</td>";
                                echo "<td class='px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-medium'>$amount</td>";

                                echo "<td class='px-6 py-4 whitespace-nowrap text-sm font-medium'>";
                                echo "<a href='view_invoice.php?id=" . $row['id'] . "' class='inline-flex items-center justify-center w-9 h-9 rounded-full bg-yellow-100 text-gray-600 hover:bg-yellow-300 hover:text-white transition-all duration-300 group' aria-label='View invoice $invId'>";
                                echo "<svg xmlns='http://www.w3.org/2000/svg' class='h-5 w-5 group-hover:animate-soft-pulse' fill='none' viewBox='0 0 24 24' stroke='currentColor'>";
                                echo "<path stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M15 12a3 3 0 11-6 0 3 3 0 016 0z' />";
                                echo "<path stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z' />";
                                echo "</svg></a></td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr id='noResults'><td colspan='6' class='px-6 py-4 text-center text-gray-500'>No invoices found. <a href='create_invoice.php' class='text-blue-600 hover:underline'>Create one!</a></td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>

            <div id="noSearchResults" class="hidden text-center py-8 text-gray-500">
                No invoices match your search.
            </div>
        </main>
    </section>
</div>

<!-- Dropdown & Search Script -->
<script>
    const hamburger = document.getElementById('hamburgerBtn');
    const dropdown = document.getElementById('dropdownMenu');
    const animBtns = dropdown.querySelectorAll('.anim-btn');

    function toggleDropdown() {
        const isOpen = dropdown.classList.contains('open');
        
        dropdown.classList.toggle('open', !isOpen);
        hamburger.classList.toggle('active', !isOpen);

        animBtns.forEach(btn => {
            if (!isOpen) {
                btn.classList.add('show');
            } else {
                btn.classList.remove('show');
            }
        });
    }

    hamburger.addEventListener('click', function(e) {
        e.stopPropagation();
        toggleDropdown();
    });

    document.addEventListener('click', function(e) {
        if (!hamburger.contains(e.target) && !dropdown.contains(e.target)) {
            dropdown.classList.remove('open');
            hamburger.classList.remove('active');
            animBtns.forEach(btn => btn.classList.remove('show'));
        }
    });

    // Search
    document.getElementById('invoiceSearch').addEventListener('input', function(e) {
        const query = e.target.value.toLowerCase().trim();
        const rows = document.querySelectorAll('.invoice-row');
        let visibleCount = 0;

        rows.forEach(row => {
            const id = row.dataset.id.toLowerCase();
            const name = row.dataset.name.toLowerCase();
            const date = row.dataset.date.toLowerCase();
            const type = row.dataset.type.toLowerCase();
            const amount = row.dataset.amount.toLowerCase().replace(/[₹,]/g, '');

            const searchText = `${id} ${name} ${date} ${type} ${amount}`;
            
            if (searchText.includes(query)) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        const noResults = document.getElementById('noSearchResults');
        const defaultNoResults = document.getElementById('noResults');
        
        if (visibleCount === 0 && query !== '') {
            noResults.classList.remove('hidden');
            if (defaultNoResults) defaultNoResults.style.display = 'none';
        } else {
            noResults.classList.add('hidden');
            if (defaultNoResults) defaultNoResults.style.display = query === '' ? '' : 'none';
        }
    });
</script>

</body>
</html>