<?php
session_start();
require 'db.php';

header('Content-Type: application/json');

$message = trim($_POST['message'] ?? '');
if (empty($message)) {
    echo json_encode(['reply' => 'Sorry, I didn\'t get that.']);
    exit;
}

if (!isset($_SESSION['chat_state'])) {
    $_SESSION['chat_state'] = ['step' => 0, 'type' => '', 'data' => []];
}
$state = &$_SESSION['chat_state'];

$lower = strtolower($message);
$reply = '';

// Cancel / Reset
if (in_array($lower, ['cancel', 'stop', 'reset'])) {
    $state = ['step' => 0, 'type' => '', 'data' => []];
    $reply = "Conversation reset. What would you like to do next?";
    echo json_encode(['reply' => $reply]);
    exit;
}

// Help / Commands
if (strpos($lower, 'help') !== false || strpos($lower, 'commands') !== false) {
    $reply = "Available commands:\n\n"
           . "• add faculty / new faculty\n"
           . "• edit faculty / update faculty\n"
           . "• delete faculty / hide faculty\n"
           . "• add course / new course\n"
           . "• edit course / update course\n"
           . "• delete course / remove course\n"
           . "• create invoice / new invoice\n\n"
           . "• list faculties\n"
           . "• list courses\n"
           . "• list invoices\n"
           . "• open invoice [ID] / view invoice [ID] (e.g., open invoice 5)\n"
           . "• search faculties [keyword]\n"
           . "• search courses [keyword]\n\n"
           . "Type any command to start!";
    echo json_encode(['reply' => $reply]);
    exit;
}

if ($state['step'] === 0) {
    // === OPEN / VIEW INVOICE ===
    if (preg_match('/(?:open|view)\s+invoice\s+(\d+)/i', $message, $matches) ||
        preg_match('/(?:open|view)\s+inv\s+(\d+)/i', $message, $matches)) {
        $id = (int)$matches[1];
        $stmt = $pdo->prepare("SELECT id FROM invoices WHERE id = ?");
        $stmt->execute([$id]);
        if ($stmt->fetch()) {
            $url = "view_invoice.php?id=$id";
            $reply = "Opening Invoice INV-$id...\n\n"
                   . "<a href='$url' target='_blank' class='text-blue-600 font-bold underline'>"
                   . "Click here if it doesn't open automatically</a>";
            echo json_encode([
                'reply'    => $reply,
                'open_url' => $url
            ]);
            exit;
        } else {
            $reply = "Invoice INV-$id not found.";
        }
    }

    // === LIST FACULTIES ===
    elseif (strpos($lower, 'list faculties') !== false) {
        $stmt = $pdo->query("SELECT id, name, phone, is_local, department, college FROM faculties WHERE is_active = 1 ORDER BY name");
        $faculties = $stmt->fetchAll();
        if (empty($faculties)) {
            $reply = "No active faculties found.";
        } else {
            $reply = "Active Faculties:\n\n";
            foreach ($faculties as $f) {
                $local = $f['is_local'] ? 'Local' : 'Halting';
                $dept = $f['department'] ? " ({$f['department']})" : '';
                $college = $f['college'] ? " - {$f['college']}" : '';
                $reply .= "ID: {$f['id']} | {$f['name']} | {$f['phone']} | $local$dept$college\n";
            }
            $reply .= "\nTotal: " . count($faculties);
        }
    }

    // === LIST COURSES ===
    elseif (strpos($lower, 'list courses') !== false) {
        $stmt = $pdo->query("SELECT id, course_code, course_name, price FROM courses ORDER BY course_code LIMIT 50");
        $courses = $stmt->fetchAll();
        if (empty($courses)) {
            $reply = "No courses found.";
        } else {
            $reply = "Courses (up to 50):\n\n";
            foreach ($courses as $c) {
                $reply .= "ID: {$c['id']} | {$c['course_code']} | {$c['course_name']} | ₹{$c['price']}\n";
            }
            $reply .= "\nUse 'search courses [keyword]' for more.";
        }
    }

    // === LIST INVOICES ===
    elseif (strpos($lower, 'list invoices') !== false) {
        $stmt = $pdo->query("
            SELECT i.id, i.invoice_date, i.grand_total, f.name AS faculty_name
            FROM invoices i
            JOIN faculties f ON i.faculty_id = f.id
            ORDER BY i.id DESC LIMIT 20
        ");
        $invoices = $stmt->fetchAll();
        if (empty($invoices)) {
            $reply = "No invoices found.";
        } else {
            $reply = "Recent Invoices (latest 20):\n\n";
            foreach ($invoices as $inv) {
                $date = date('d M Y', strtotime($inv['invoice_date']));
                $reply .= "INV-{$inv['id']} | {$inv['faculty_name']} | $date | ₹" . number_format($inv['grand_total'], 2) . "\n";
            }
            $reply .= "\nSay 'open invoice 5' to view any invoice directly.";
        }
    }

    // === SEARCH FACULTIES ===
    elseif (strpos($lower, 'search faculties') !== false) {
        $keyword = trim(substr($message, strlen('search faculties')));
        if (empty($keyword)) {
            $reply = "Please provide a keyword. Example: search faculties Kumar";
        } else {
            $like = "%$keyword%";
            $stmt = $pdo->prepare("
                SELECT id, name, phone, is_local, department, college 
                FROM faculties 
                WHERE is_active = 1 
                  AND (name LIKE ? OR phone LIKE ? OR department LIKE ? OR college LIKE ? OR city LIKE ? OR district LIKE ?)
                ORDER BY name
            ");
            $stmt->execute([$like, $like, $like, $like, $like, $like]);
            $results = $stmt->fetchAll();
            if (empty($results)) {
                $reply = "No faculties found matching '$keyword'.";
            } else {
                $reply = "Search results for '$keyword':\n\n";
                foreach ($results as $f) {
                    $local = $f['is_local'] ? 'Local' : 'Halting';
                    $dept = $f['department'] ? " ({$f['department']})" : '';
                    $college = $f['college'] ? " - {$f['college']}" : '';
                    $reply .= "ID: {$f['id']} | {$f['name']} | {$f['phone']} | $local$dept$college\n";
                }
            }
        }
    }

    // === SEARCH COURSES ===
    elseif (strpos($lower, 'search courses') !== false) {
        $keyword = trim(substr($message, strlen('search courses')));
        if (empty($keyword)) {
            $reply = "Please provide a keyword. Example: search courses Food";
        } else {
            $like = "%$keyword%";
            $stmt = $pdo->prepare("
                SELECT id, course_code, course_name, price 
                FROM courses 
                WHERE course_code LIKE ? OR course_name LIKE ?
                ORDER BY course_code
                LIMIT 30
            ");
            $stmt->execute([$like, $like]);
            $results = $stmt->fetchAll();
            if (empty($results)) {
                $reply = "No courses found matching '$keyword'.";
            } else {
                $reply = "Search results for '$keyword':\n\n";
                foreach ($results as $c) {
                    $reply .= "ID: {$c['id']} | {$c['course_code']} | {$c['course_name']} | ₹{$c['price']}\n";
                }
            }
        }
    }

    // === START CREATE INVOICE ===
    elseif (strpos($lower, 'create invoice') !== false || strpos($lower, 'new invoice') !== false) {
        $state['type'] = 'create_invoice';
        $state['questions'] = [
            'faculty_id',
            'invoice_date (YYYY-MM-DD)',
            'exam_month (April/June/November)',
            'exam_year (e.g., 2025)',
            'degree (e.g., B.Sc.)',
            'allowance_days (number)',
            'CHECK_FACULTY_TYPE',  // Internal step
            'LINE_ITEMS'
        ];
        $state['data']['line_items'] = [];
        $state['data']['ta_fare'] = 0.00;
        $state['step'] = 1;
        $reply = "Creating a new invoice.\nPlease enter the faculty ID:";
    }

    // === START FACULTY CRUD ===
    elseif (strpos($lower, 'add faculty') !== false || strpos($lower, 'new faculty') !== false) {
        $state['type'] = 'add_faculty';
        $state['questions'] = ['name', 'phone', 'is_local (yes/no)', 'designation', 'department', 'college', 'city', 'district'];
        $state['step'] = 1;
        $reply = "Great! Let's add a faculty. What's the name?";
    }
    elseif (strpos($lower, 'edit faculty') !== false || strpos($lower, 'update faculty') !== false) {
        $state['type'] = 'edit_faculty';
        $state['questions'] = ['id (faculty ID to edit)'];
        $state['step'] = 1;
        $reply = "Which faculty do you want to edit? Enter the ID.";
    }
    elseif (strpos($lower, 'delete faculty') !== false || strpos($lower, 'hide faculty') !== false || strpos($lower, 'remove faculty') !== false) {
        $state['type'] = 'delete_faculty';
        $state['questions'] = ['id (faculty ID to hide)'];
        $state['step'] = 1;
        $reply = "Which faculty do you want to hide? Enter the ID.";
    }

    // === START COURSE CRUD ===
    elseif (strpos($lower, 'add course') !== false || strpos($lower, 'new course') !== false) {
        $state['type'] = 'add_course';
        $state['questions'] = ['course_code (unique)', 'course_name', 'price (number)'];
        $state['step'] = 1;
        $reply = "Adding a new course. What's the course code?";
    }
    elseif (strpos($lower, 'edit course') !== false || strpos($lower, 'update course') !== false) {
        $state['type'] = 'edit_course';
        $state['questions'] = ['id (course ID to edit)'];
        $state['step'] = 1;
        $reply = "Which course do you want to edit? Enter the ID.";
    }
    elseif (strpos($lower, 'delete course') !== false || strpos($lower, 'remove course') !== false) {
        $state['type'] = 'delete_course';
        $state['questions'] = ['id (course ID to delete)'];
        $state['step'] = 1;
        $reply = "Which course do you want to delete? Enter the ID.";
    }
    else {
        $reply = "I don't understand that command. Type 'help' for all options.";
    }
} else {
    // === ONGOING OPERATIONS ===
    switch ($state['type']) {
        case 'create_invoice':
            $questions = $state['questions'];
            $current_q = $questions[$state['step'] - 1];

            $state['data'][$current_q] = $message;

            if ($current_q === 'CHECK_FACULTY_TYPE') {
                $faculty_id = (int)$state['data']['faculty_id'];
                $stmt = $pdo->prepare("SELECT is_local FROM faculties WHERE id = ? AND is_active = 1");
                $stmt->execute([$faculty_id]);
                $faculty = $stmt->fetch();

                if (!$faculty) {
                    $reply = "Invalid faculty ID. Start over with 'create invoice'.";
                    $state = ['step' => 0, 'type' => '', 'data' => []];
                    break;
                }

                if ($faculty['is_local']) {
                    $state['data']['ta_fare'] = 0.00;
                    $reply = "Faculty is Local — no travel allowance.\n\nNow add line items.\nFormat: course_code papers\nExample: B19FSA31 50\nType 'done' when finished.";
                    $state['step'] = array_search('LINE_ITEMS', $questions) + 1;
                } else {
                    $reply = "Faculty is Halting — please enter the one-way travel fare amount (₹). It will be doubled for return journey.";
                    $state['questions'][] = 'travel_fare_one_way';
                    $state['step']++;
                }
            } elseif ($current_q === 'travel_fare_one_way') {
                $fare_one_way = (float)$message;
                if ($fare_one_way <= 0) {
                    $reply = "Travel fare must be greater than 0. Please enter again.";
                    $state['step']--;
                } else {
                    $state['data']['ta_fare'] = $fare_one_way * 2;
                    $reply = "Travel allowance set to ₹" . number_format($fare_one_way * 2, 2) . " (one-way × 2).\n\nNow add line items.\nFormat: course_code papers\nExample: B19FSA31 50\nType 'done' when finished.";
                    $state['step'] = array_search('LINE_ITEMS', $questions) + 1;
                }
            } elseif ($current_q === 'LINE_ITEMS' || $state['step'] > array_search('LINE_ITEMS', $questions)) {
                if (strtolower(trim($message)) === 'done') {
                    if (empty($state['data']['line_items'])) {
                        $reply = "Error: You must add at least one line item.";
                    } else {
                        try {
                            $faculty_id = (int)$state['data']['faculty_id'];
                            $stmt = $pdo->prepare("SELECT is_local FROM faculties WHERE id = ? AND is_active = 1");
                            $stmt->execute([$faculty_id]);
                            $faculty = $stmt->fetch();

                            $is_local = (bool)$faculty['is_local'];
                            $allowance_type = $is_local ? 'Local' : 'Halting';
                            $allowance_rate = $is_local ? LOCAL_ALLOWANCE_RATE : HALTING_ALLOWANCE_RATE;
                            $allowance_days = (int)$state['data']['allowance_days (number)'];
                            $allowance_total = $allowance_rate * $allowance_days;

                            $papers_total = array_sum(array_column($state['data']['line_items'], 'subtotal'));
                            $ta_fare = (float)$state['data']['ta_fare'];
                            $grand_total = $papers_total + $allowance_total + $ta_fare;

                            $exam_month = $state['data']['exam_month (April/June/November)'];
                            if (!in_array($exam_month, ['April', 'June', 'November'])) throw new Exception("Invalid exam month.");

                            $exam_year = (int)$state['data']['exam_year (e.g., 2025)'];
                            $degree = trim($state['data']['degree (e.g., B.Sc.)']);

                            $sql = "INSERT INTO invoices (
                                faculty_id, invoice_date, exam_month, exam_year, degree,
                                allowance_type, allowance_days, papers_total, allowance_total, ta_fare, grand_total, line_items
                            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                            $stmt = $pdo->prepare($sql);
                            $stmt->execute([
                                $faculty_id,
                                $state['data']['invoice_date (YYYY-MM-DD)'] . ' 00:00:00',
                                $exam_month,
                                $exam_year,
                                $degree,
                                $allowance_type,
                                $allowance_days,
                                $papers_total,
                                $allowance_total,
                                $ta_fare,
                                $grand_total,
                                json_encode($state['data']['line_items'])
                            ]);
                            $new_id = $pdo->lastInsertId();

                            $url = "view_invoice.php?id=$new_id";
                            $ta_text = $ta_fare > 0 ? "Travel Allowance: ₹" . number_format($ta_fare, 2) . "\n" : "";
                            $reply = "Invoice created successfully! INV-$new_id\n$ta_text\nOpening it now...";

                            echo json_encode([
                                'reply'    => $reply,
                                'open_url' => $url
                            ]);
                            $state = ['step' => 0, 'type' => '', 'data' => []];
                            exit;
                        } catch (Exception $e) {
                            $reply = "Error: " . $e->getMessage();
                        }
                    }
                } else {
                    if (preg_match('/^([A-Za-z0-9]+)\s+(\d+)$/i', trim($message), $m)) {
                        $code = strtoupper(trim($m[1]));
                        $papers = (int)$m[2];
                        $stmt = $pdo->prepare("SELECT id, course_name, price FROM courses WHERE course_code = ?");
                        $stmt->execute([$code]);
                        $course = $stmt->fetch();
                        if ($course && $papers > 0) {
                            $state['data']['line_items'][] = [
                                'course_id'   => $course['id'],
                                'course_code' => $code,
                                'course_name' => $course['course_name'],
                                'price'       => (float)$course['price'],
                                'papers'      => $papers,
                                'subtotal'    => (float)$course['price'] * $papers
                            ];
                            $reply = "Added: $code – $papers papers\nNext line item or type 'done'";
                        } else {
                            $reply = "Invalid course code or papers count.";
                        }
                    } else {
                        $reply = "Wrong format. Use: course_code papers\nExample: B19FSA31 50";
                    }
                }
            } else {
                $next_q = $questions[$state['step']];
                $reply = "Got it. Next: $next_q";
                $state['step']++;
            }
            break;

        case 'add_faculty':
            $current_q = $state['questions'][$state['step'] - 1];
            $state['data'][$current_q] = $message;
            if ($state['step'] < count($state['questions'])) {
                $next_q = $state['questions'][$state['step']];
                $reply = "Got it. $next_q";
                $state['step']++;
            } else {
                $is_local = strtolower($state['data']['is_local (yes/no)']) === 'yes' ? 1 : 0;
                $stmt = $pdo->prepare("INSERT INTO faculties (name, phone, is_local, designation, department, college, city, district, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)");
                $stmt->execute([
                    $state['data']['name'],
                    $state['data']['phone'],
                    $is_local,
                    $state['data']['designation'],
                    $state['data']['department'],
                    $state['data']['college'],
                    $state['data']['city'],
                    $state['data']['district']
                ]);
                $reply = "Faculty added! ID: " . $pdo->lastInsertId();
                $state = ['step' => 0, 'type' => '', 'data' => []];
            }
            break;

        case 'edit_faculty':
            if ($state['step'] === 1) {
                $state['questions'] = array_merge($state['questions'], [
                    'name', 'phone', 'is_local (yes/no)',
                    'designation', 'department', 'college',
                    'city', 'district'
                ]);
                $reply = "Got ID. New name?";
                $state['step']++;
                break;
            }
            $current_q = $state['questions'][$state['step'] - 1];
            $state['data'][$current_q] = $message;
            if ($state['step'] < count($state['questions'])) {
                $next_q = $state['questions'][$state['step']];
                $reply = "Next: $next_q";
                $state['step']++;
            } else {
                $id = (int)$state['data']['id (faculty ID to edit)'];
                $updates = [];
                $params = [];
                $fields = ['name', 'phone', 'designation', 'department', 'college', 'city', 'district'];
                foreach ($fields as $field) {
                    $updates[] = "$field = ?";
                    $params[] = $state['data'][$field];
                }
                $is_local = strtolower($state['data']['is_local (yes/no)']) === 'yes' ? 1 : 0;
                $updates[] = "is_local = ?";
                $params[] = $is_local;
                $sql = "UPDATE faculties SET " . implode(', ', $updates) . " WHERE id = ?";
                $params[] = $id;
                $pdo->prepare($sql)->execute($params);
                $reply = "Faculty ID $id updated!";
                $state = ['step' => 0, 'type' => '', 'data' => []];
            }
            break;

        case 'delete_faculty':
            $id = (int)$message;
            $pdo->prepare("UPDATE faculties SET is_active = 0 WHERE id = ?")->execute([$id]);
            $reply = "Faculty ID $id hidden.";
            $state = ['step' => 0, 'type' => '', 'data' => []];
            break;

        case 'add_course':
            $current_q = $state['questions'][$state['step'] - 1];
            $state['data'][$current_q] = $message;
            if ($state['step'] < count($state['questions'])) {
                $next_q = $state['questions'][$state['step']];
                $reply = "Got it. $next_q";
                $state['step']++;
            } else {
                $code = strtoupper(trim($state['data']['course_code (unique)']));
                $check = $pdo->prepare("SELECT id FROM courses WHERE course_code = ?");
                $check->execute([$code]);
                if ($check->fetch()) {
                    $reply = "Course code '$code' already exists.";
                } else {
                    $stmt = $pdo->prepare("INSERT INTO courses (course_code, course_name, price) VALUES (?, ?, ?)");
                    $stmt->execute([$code, $state['data']['course_name'], (float)$state['data']['price (number)']]);
                    $reply = "Course added! ID: " . $pdo->lastInsertId();
                }
                $state = ['step' => 0, 'type' => '', 'data' => []];
            }
            break;

        case 'edit_course':
            if ($state['step'] === 1) {
                $state['questions'] = array_merge($state['questions'], ['course_code', 'course_name', 'price (number)']);
                $reply = "Got ID. New course code?";
                $state['step']++;
                break;
            }
            $current_q = $state['questions'][$state['step'] - 1];
            $state['data'][$current_q] = $message;
            if ($state['step'] < count($state['questions'])) {
                $next_q = $state['questions'][$state['step']];
                $reply = "Next: $next_q";
                $state['step']++;
            } else {
                $id = (int)$state['data']['id (course ID to edit)'];
                $updates = [];
                $params = [];
                $updates[] = "course_code = ?";
                $params[] = strtoupper(trim($state['data']['course_code']));
                $updates[] = "course_name = ?";
                $params[] = $state['data']['course_name'];
                $updates[] = "price = ?";
                $params[] = (float)$state['data']['price (number)'];
                $sql = "UPDATE courses SET " . implode(', ', $updates) . " WHERE id = ?";
                $params[] = $id;
                $pdo->prepare($sql)->execute($params);
                $reply = "Course ID $id updated!";
                $state = ['step' => 0, 'type' => '', 'data' => []];
            }
            break;

        case 'delete_course':
            $id = (int)$message;
            $pdo->prepare("DELETE FROM courses WHERE id = ?")->execute([$id]);
            $reply = "Course ID $id deleted.";
            $state = ['step' => 0, 'type' => '', 'data' => []];
            break;
    }
}

echo json_encode(['reply' => $reply ?: 'Processing your request...']);
?>