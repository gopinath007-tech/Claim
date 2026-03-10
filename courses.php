<?php
require 'db.php';
$message = '';
$error = '';
$edit_course = null;

// Handle POST (Add or Update)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $course_code = trim($_POST['course_code']);
    $course_name = trim($_POST['course_name']);
    $price = (float)$_POST['price'];
    $id = isset($_POST['id']) ? (int)$_POST['id'] : null;

    if (empty($course_code) || empty($course_name) || $price <= 0) {
        $error = "All fields are required and price must be positive.";
    } else {
        try {
            if ($id) {
                $sql = "UPDATE courses SET course_code = ?, course_name = ?, price = ? WHERE id = ?";
                $pdo->prepare($sql)->execute([$course_code, $course_name, $price, $id]);
                $message = "Course updated successfully!";
            } else {
                $sql = "INSERT INTO courses (course_code, course_name, price) VALUES (?, ?, ?)";
                $pdo->prepare($sql)->execute([$course_code, $course_name, $price]);
                $message = "Course added successfully!";
            }
        } catch (PDOException $e) {
            if ($e->errorInfo[1] == 1062) {
                $error = "Error: A course with this code already exists.";
            } else {
                $error = "Error: " . $e->getMessage();
            }
        }
    }
}

// Handle Edit
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ?");
    $stmt->execute([$id]);
    $edit_course = $stmt->fetch();
}

// Handle Delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM courses WHERE id = ?");
        $stmt->execute([$id]);
        $message = "Course deleted successfully.";
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Fetch all courses
$courses = $pdo->query("SELECT * FROM courses ORDER BY course_code")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Courses</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Montserrat:wght@900&family=Lato:wght@300;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" href="logo2.jpeg" type="image/png">
    <style>
        body { 
            font-family: 'Inter', sans-serif;
            background-color: #fcfdfeff;
        }

        .college-header {
            max-height: 150px;
            border-radius: 2rem;
            object-fit: cover;
            width: 100%;
            box-shadow: 0 4px 50px rgba(0,0,0,0.3);
        }

        /* Sticky Header */
        .sticky-header {
            position: sticky;
            top: 0;
            background: white;
            z-index: 10;
            padding: 1rem 1.5rem;
            border-bottom: 1px solid #e5e7eb;
            margin: -1.5rem -1.5rem 1.5rem -1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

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

        /* Dropdown Menu */
        .dropdown-menu {
            position: absolute;
            top: 100%;
            right: 0;
            width: 380px;
            background: #ecfdf5;
            border-radius: 16px;
            box-shadow: 0 15px 40px rgba(0,0,0,0.2);
            padding: 20px;
            margin-top: 12px;
            z-index: 50;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-15px);
            transition: all 0.3s ease;
        }
        .dropdown-menu.open {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        /* Input Style */
        .form-input {
            padding-left: 2.5rem;
            padding-right: 1rem;
            padding-top: 0.5rem;
            padding-bottom: 0.5rem;
            border: 1px solid #69beaaff;
            border-radius: 0.5rem;
            background-color: white;
            font-size: 1rem;
            transition: all 0.2s ease;
            width: 100%;
        }
        .form-input:focus {
            outline: none;
            border-color: #34d399;
            box-shadow: 0 0 0 3px rgba(52, 211, 153, 0.3);
        }
        .input-wrapper { position: relative; }
        .input-icon {
            position: absolute;
            left: 0.75rem;
            top: 50%;
            transform: translateY(-50%);
            color: #6b7280;
            pointer-events: none;
        }

        .morphing-button {
            padding: 10px 20px;
            background: linear-gradient(135deg, #54e6f0ff, #9ff3d5ff);
            border: none;
            border-radius: 8px;
            color: white;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.3s ease;
            flex: 1;
        }
        .morphing-button:hover {
            transform: translateY(-2px);
            border-radius: 20px;
            box-shadow: 0 5px 15px rgba(129, 232, 205, 0.79);
        }

        @media (max-width: 640px) {
            .dropdown-menu { width: 100%; left: 8px; right: 8px; }
        }
    </style>
</head>
<body class="bg-green-100">

  <!-- Header -->
  <div class="container mx-auto p-4 md:p-8">
    <header class="mb-8">
      <a href="index.php">
        <img src="head1.jpg" alt="College Header" class="college-header">
      </a>
    </header>
  </div>

  <!-- Main Card -->
  <div class="max-w-6xl mx-auto bg-white shadow-lg rounded-xl p-6 md:p-8 mt-4">
    
    <!-- Sticky Header: Title + Hamburger -->
    <div class="sticky-header">
      <div class="flex-1 text-center md:text-left">
        <h1 class="text-3xl font-bold text-gray-800">Manage Courses</h1>
        <p class="text-gray-600 mt-1">Add, edit, or remove courses and set pricing.</p>
      </div>

      <div class="relative">
        <button id="hamburgerBtn" class="hamburger">
          <span></span><span></span><span></span>
        </button>

        <!-- DROPDOWN: Full Form Inside -->
        <div id="dropdownMenu" class="dropdown-menu">
          <h3 class="text-xl font-semibold text-gray-800 mb-4">
            <?= $edit_course ? 'Edit Course' : 'Add New Course' ?>
          </h3>

          <?php if ($message): ?>
            <p class="text-green-600 text-sm font-medium mb-3"><?= htmlspecialchars($message) ?></p>
          <?php endif; ?>
          <?php if ($error): ?>
            <p class="text-red-600 text-sm font-medium mb-3"><?= htmlspecialchars($error) ?></p>
          <?php endif; ?>

          <form method="POST" class="space-y-4">
            <?php if ($edit_course): ?>
              <input type="hidden" name="id" value="<?= $edit_course['id'] ?>">
            <?php endif; ?>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Course Code</label>
              <div class="input-wrapper">
                <input type="text" name="course_code" value="<?= $edit_course['course_code'] ?? '' ?>" 
                       class="form-input" placeholder="e.g. CS101" required>
                <i class="fas fa-barcode input-icon"></i>
              </div>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Course Name</label>
              <div class="input-wrapper">
                <input type="text" name="course_name" value="<?= $edit_course['course_name'] ?? '' ?>" 
                       class="form-input" placeholder="e.g. Computer Science" required>
                <i class="fas fa-book input-icon"></i>
              </div>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Price per Paper (₹)</label>
              <div class="input-wrapper">
                <input type="number" name="price" step="0.01" min="0" value="<?= $edit_course['price'] ?? '' ?>" 
                       class="form-input" placeholder="0.00" required>
                <i class="fas fa-rupee-sign input-icon"></i>
              </div>
            </div>

            <div class="flex gap-2 pt-2">
              <button type="submit" class="morphing-button">
                <span><?= $edit_course ? 'Update' : 'Save' ?></span>
                <i class="fas fa-check"></i>
              </button>
              <?php if ($edit_course): ?>
                <a href="courses.php" class="morphing-button bg-gray-500 hover:bg-gray-600">
                  <span>Cancel</span>
                </a>
              <?php endif; ?>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Search + Table -->
    <div class="mt-6">
      <div class="flex justify-end mb-4">
        <div class="input-wrapper w-full md:w-64">
          <input type="text" id="courseSearch" placeholder="Search by code or name..." class="form-input">
          <i class="fas fa-search input-icon"></i>
        </div>
      </div>

      <div class="overflow-x-auto">
        <table class="min-w-full text-sm text-gray-700" id="coursesTable">
          <thead class="bg-green-50 text-green-700 sticky top-0">
            <tr>
              <th class="py-3 px-4 text-left">Code</th>
              <th class="py-3 px-4 text-left">Name</th>
              <th class="py-3 px-4 text-left">Price</th>
              <th class="py-3 px-4 text-center">Actions</th>
            </tr>
          </thead>
          <tbody id="coursesBody">
            <?php foreach ($courses as $course): ?>
              <tr class="border-b hover:bg-gray-50 course-row"
                  data-code="<?= htmlspecialchars($course['course_code']) ?>"
                  data-name="<?= htmlspecialchars($course['course_name']) ?>">
                <td class="py-3 px-4"><?= htmlspecialchars($course['course_code']) ?></td>
                <td class="py-3 px-4"><?= htmlspecialchars($course['course_name']) ?></td>
                <td class="py-3 px-4">₹<?= number_format($course['price'], 2) ?></td>
                <td class="py-3 px-4 text-center">
                  <a href="?edit=<?= $course['id'] ?>" class="text-blue-600 hover:text-blue-800 mr-3"><i class="fas fa-edit"></i></a>
                  <a href="?delete=<?= $course['id'] ?>" onclick="return confirm('Delete this course?');" class="text-red-600 hover:text-red-800"><i class="fas fa-trash-alt"></i></a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <div id="noResults" class="hidden text-center py-8 text-gray-500">
          No courses match your search.
        </div>
      </div>
    </div>
  </div>

  <!-- Scripts -->
  <script>
    const hamburger = document.getElementById('hamburgerBtn');
    const dropdown = document.getElementById('dropdownMenu');

    function toggleDropdown() {
      const isOpen = dropdown.classList.contains('open');
      dropdown.classList.toggle('open', !isOpen);
      hamburger.classList.toggle('active', !isOpen);
    }

    hamburger.addEventListener('click', (e) => {
      e.stopPropagation();
      toggleDropdown();
    });

    document.addEventListener('click', (e) => {
      if (!hamburger.contains(e.target) && !dropdown.contains(e.target)) {
        dropdown.classList.remove('open');
        hamburger.classList.remove('active');
      }
    });

    // Auto-open on edit or message
    <?php if ($edit_course || $message || $error): ?>
      dropdown.classList.add('open');
      hamburger.classList.add('active');
    <?php endif; ?>

    // Search - FIXED
    document.getElementById('courseSearch').addEventListener('input', function(e) {
      const query = e.target.value.toLowerCase().trim();
      const rows = document.querySelectorAll('.course-row');
      const noResults = document.getElementById('noResults');
      let visible = 0;

      rows.forEach(row => {
        const code = (row.dataset.code || '').toLowerCase();
        const name = (row.dataset.name || '').toLowerCase();
        const matches = code.includes(query) || name.includes(query);

        row.style.display = matches ? '' : 'none';
        if (matches) visible++;
      });

      // Show "No results" only when search is NOT empty AND no matches
      noResults.classList.toggle('hidden', query === '' || visible > 0);
    });
  </script>
</body>
</html>