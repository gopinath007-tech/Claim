<?php
require 'db.php';
$message = '';
$error   = '';
$edit_faculty = null;

/* -------------------------------------------------
   1. POST – Add / Update Faculty
   ------------------------------------------------- */
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name        = trim($_POST['name']);
    $phone       = trim($_POST['phone']);
    $is_local    = (int)$_POST['is_local'];
    $designation = trim($_POST['designation'] ?? '');
    $department  = trim($_POST['department'] ?? '');
    $college     = trim($_POST['college'] ?? '');
    $city        = trim($_POST['city'] ?? '');
    $district    = trim($_POST['district'] ?? '');

    if ($name === '' || $phone === '') {
        $error = "Name and Phone are required.";
    } else {
        if (isset($_POST['id']) && $_POST['id'] !== '') {
            $id = (int)$_POST['id'];
            $stmt = $pdo->prepare("
                UPDATE faculties SET 
                    name = ?, phone = ?, is_local = ?, 
                    designation = ?, department = ?, college = ?, city = ?, district = ?
                WHERE id = ?
            ");
            $stmt->execute([$name, $phone, $is_local, $designation, $department, $college, $city, $district, $id]);
            $message = "Faculty updated successfully!";
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO faculties 
                (name, phone, is_local, designation, department, college, city, district, is_active) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)
            ");
            $stmt->execute([$name, $phone, $is_local, $designation, $department, $college, $city, $district]);
            $message = "Faculty added successfully!";
        }
    }
}

/* -------------------------------------------------
   2. GET – Edit
   ------------------------------------------------- */
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM faculties WHERE id = ? AND is_active = 1");
    $stmt->execute([$id]);
    $edit_faculty = $stmt->fetch(PDO::FETCH_ASSOC);
}

/* -------------------------------------------------
   3. GET – Hide (Soft Delete)
   ------------------------------------------------- */
if (isset($_GET['hide'])) {
    $id = (int)$_GET['hide'];
    $stmt = $pdo->prepare("UPDATE faculties SET is_active = 0 WHERE id = ?");
    $stmt->execute([$id]);
    $message = "Faculty hidden successfully!";
    header("Location: faculties.php");
    exit;
}

/* -------------------------------------------------
   4. Load only ACTIVE faculties
   ------------------------------------------------- */
$stmt = $pdo->query("SELECT * FROM faculties WHERE is_active = 1 ORDER BY id DESC");
$faculties = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Faculty Management</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Montserrat:wght@900&display=swap" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="icon" href="logo2.jpeg" type="image/png">
  <style>
    body { font-family: 'Inter', sans-serif; background-color: #f8fafc; }
    .college-header { max-height: 150px; border-radius: 2rem; object-fit: cover; width: 100%; box-shadow: 0 4px 50px rgba(0,0,0,0.3); }
    .sticky-header { position: sticky; top: 0; background: white; z-index: 10; padding: 1rem 1.5rem; border-bottom: 1px solid #e5e7eb; margin: -1.5rem -1.5rem 1.5rem; display: flex; justify-content: space-between; align-items: center; }
    .hamburger { display: flex; flex-direction: column; justify-content: center; align-items: center; width: 50px; height: 50px; background: #1f2937; border-radius: 12px; cursor: pointer; transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(0,0,0,0.2); }
    .hamburger:hover { background: #374151; transform: scale(1.05); }
    .hamburger span { width: 22px; height: 2px; background: white; margin: 3px 0; transition: 0.3s; border-radius: 2px; }
    .hamburger.active span:nth-child(1) { transform: rotate(45deg) translate(5px, 5px); }
    .hamburger.active span:nth-child(2) { opacity: 0; }
    .hamburger.active span:nth-child(3) { transform: rotate(-45deg) translate(7px, -6px); }
    .dropdown-menu { position: absolute; top: 100%; right: 0; width: 420px; background: #fefce8; border-radius: 16px; box-shadow: 0 15px 40px rgba(0,0,0,0.2); padding: 24px; margin-top: 12px; z-index: 50; opacity: 0; visibility: hidden; transform: translateY(-15px); transition: all 0.3s ease; }
    .dropdown-menu.open { opacity: 1; visibility: visible; transform: translateY(0); }
    .form-input { padding: 0.75rem 1rem 0.75rem 2.5rem; border: 1px solid #93c5fd; border-radius: 0.5rem; background-color: white; font-size: 1rem; transition: all 0.2s ease; width: 100%; }
    .form-input:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.3); }
    .input-wrapper { position: relative; }
    .input-icon { position: absolute; left: 0.75rem; top: 50%; transform: translateY(-50%); color: #6b7280; pointer-events: none; }
    select.form-input { appearance: none; background-image: url("data:image/svg+xml;charset=US-ASCII,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20width%3D%2212%22%20height%3D%228%22%20viewBox%3D%220%200%2012%208%22%3E%3Cpath%20fill%3D%22%236b7280%22%20d%3D%22M0%2C0%20L12%2C0%20L6%2C8%20L0%2C0%22%2F%3E%3C%2Fsvg%3E"); background-repeat: no-repeat; background-position: right 0.75rem center; background-size: 12px; padding-right: 2.5rem; }
    .morphing-button { padding: 12px 20px; background: linear-gradient(135deg, #6a11cb, #2575fc); border: none; border-radius: 8px; color: white; font-weight: 600; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; transition: all 0.3s ease; }
    .morphing-button:hover { transform: translateY(-2px); border-radius: 20px; box-shadow: 0 5px 15px rgba(106, 17, 203, 0.3); }
    @media (max-width: 640px) { .dropdown-menu { width: calc(100% - 16px); left: 8px; right: 8px; } }
  </style>
</head>
<body class="bg-blue-50">

  <div class="container mx-auto p-4 md:p-8">
    <header class="mb-8">
      <a href="index.php"><img src="head1.jpg" alt="College Header" class="college-header"></a>
    </header>
  </div>

  <div class="max-w-7xl mx-auto bg-white shadow-xl rounded-xl p-6 md:p-10 mt-4">
    <div class="sticky-header">
      <div class="flex-1 text-center md:text-left">
        <h1 class="text-3xl font-bold text-gray-800">Faculty Management</h1>
        <p class="text-gray-600 mt-1">Manage faculty members with full details</p>
      </div>

      <div class="relative">
        <button id="hamburgerBtn" class="hamburger"><span></span><span></span><span></span></button>

        <div id="dropdownMenu" class="dropdown-menu">
          <h3 class="text-2xl font-bold text-gray-800 mb-5">
            <?= $edit_faculty ? 'Edit Faculty' : 'Add New Faculty' ?>
          </h3>

          <?php if ($message): ?>
            <div class="bg-green-100 text-green-800 p-3 rounded mb-4 text-sm font-medium"><?= htmlspecialchars($message) ?></div>
          <?php endif; ?>
          <?php if ($error): ?>
            <div class="bg-red-100 text-red-800 p-3 rounded mb-4 text-sm font-medium"><?= htmlspecialchars($error) ?></div>
          <?php endif; ?>

          <form method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <?php if ($edit_faculty): ?>
              <input type="hidden" name="id" value="<?= $edit_faculty['id'] ?>">
            <?php endif; ?>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Name *</label>
              <div class="input-wrapper">
                <input type="text" name="name" value="<?= htmlspecialchars($edit_faculty['name'] ?? '') ?>" class="form-input" placeholder="Full Name" required>
                <i class="fas fa-user input-icon"></i>
              </div>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Phone *</label>
              <div class="input-wrapper">
                <input type="text" name="phone" value="<?= htmlspecialchars($edit_faculty['phone'] ?? '') ?>" class="form-input" placeholder="Mobile Number" required>
                <i class="fas fa-phone input-icon"></i>
              </div>
            </div>

            <div>
  <label class="block text-sm font-medium text-gray-700 mb-1">Designation *</label>
  <div class="input-wrapper text-left">
    <select name="designation" class="form-input" required>
      <option value="" disabled <?= empty($edit_faculty['designation']) ? 'selected' : '' ?>>
        -- Select Designation --
      </option>
      <option value="Professor" <?= (isset($edit_faculty['designation']) && $edit_faculty['designation'] === 'Professor') ? 'selected' : '' ?>>
        Professor
      </option>
      <option value="Associate Professor" <?= (isset($edit_faculty['designation']) && $edit_faculty['designation'] === 'Associate Professor') ? 'selected' : '' ?>>
        Associate Professor
      </option>
      <option value="Assistant Professor" <?= (isset($edit_faculty['designation']) && $edit_faculty['designation'] === 'Assistant Professor') ? 'selected' : '' ?>>
        Assistant Professor
      </option>
    </select>
    <i class="fas fa-user-graduate input-icon"></i>
  </div>
</div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Department</label>
              <div class="input-wrapper">
                <input type="text" name="department" value="<?= htmlspecialchars($edit_faculty['department'] ?? '') ?>" class="form-input" placeholder="e.g. Computer Science">
                <i class="fas fa-building input-icon"></i>
              </div>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">College</label>
              <div class="input-wrapper">
                <input type="text" name="college" value="<?= htmlspecialchars($edit_faculty['college'] ?? '') ?>" class="form-input" placeholder="College Name">
                <i class="fas fa-university input-icon"></i>
              </div>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">City</label>
              <div class="input-wrapper">
                <input type="text" name="city" value="<?= htmlspecialchars($edit_faculty['city'] ?? '') ?>" class="form-input" placeholder="City">
                <i class="fas fa-city input-icon"></i>
              </div>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">District</label>
              <div class="input-wrapper">
                <input type="text" name="district" value="<?= htmlspecialchars($edit_faculty['district'] ?? '') ?>" class="form-input" placeholder="District">
                <i class="fas fa-map input-icon"></i>
              </div>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Is Local?</label>
              <div class="input-wrapper">
                <select name="is_local" class="form-input">
                  <option value="1" <?= (!isset($edit_faculty['is_local']) || $edit_faculty['is_local'] == 1) ? 'selected' : '' ?>>Yes (Local)</option>
                  <option value="0" <?= (isset($edit_faculty['is_local']) && $edit_faculty['is_local'] == 0) ? 'selected' : '' ?>>No (Halting)</option>
                </select>
                <i class="fas fa-map-marker-alt input-icon"></i>
              </div>
            </div>

            <div class="md:col-span-2 flex gap-3 pt-4">
              <button type="submit" class="morphing-button flex-1">
                <i class="fas fa-save"></i> <?= $edit_faculty ? 'Update Faculty' : 'Add Faculty' ?>
              </button>
              <?php if ($edit_faculty): ?>
                <a href="faculties.php" class="morphing-button bg-gray-600 hover:bg-gray-700 flex-1 text-center">
                  <i class="fas fa-times"></i> Cancel
                </a>
              <?php endif; ?>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Search & Table -->
    <div class="mt-8">
      <div class="flex justify-end mb-5">
        <div class="input-wrapper w-full md:w-80">
          <input type="text" id="facultySearch" placeholder="Search by name, phone, department, college, city..." class="form-input">
          <i class="fas fa-search input-icon"></i>
        </div>
      </div>

      <div class="overflow-x-auto rounded-lg shadow">
        <table class="min-w-full text-sm text-gray-700" id="facultyTable">
          <thead class="bg-blue-100 text-black">
            <tr>
              <th class="py-4 px-4 text-left">ID</th>
              <th class="py-4 px-4 text-left">Name</th>
              <th class="py-4 px-4 text-left">Phone</th>
              <th class="py-4 px-4 text-left">Designation</th>
              <th class="py-4 px-4 text-left">Department</th>
              <th class="py-4 px-4 text-left">College</th>
              <th class="py-4 px-4 text-left">City / District</th>
              <th class="py-4 px-4 text-left">Local?</th>
              <th class="py-4 px-4 text-center">Actions</th>
            </tr>
          </thead>
          <tbody id="facultyBody" class="bg-white divide-y divide-gray-200">
            <?php foreach ($faculties as $f): ?>
              <tr class="hover:bg-gray-50 faculty-row"
                  data-name="<?= htmlspecialchars($f['name']) ?>"
                  data-phone="<?= htmlspecialchars($f['phone'] ?? '') ?>"
                  data-designation="<?= htmlspecialchars($f['designation'] ?? '') ?>"
                  data-department="<?= htmlspecialchars($f['department'] ?? '') ?>"
                  data-college="<?= htmlspecialchars($f['college'] ?? '') ?>"
                  data-city="<?= htmlspecialchars($f['city'] ?? '') ?>"
                  data-district="<?= htmlspecialchars($f['district'] ?? '') ?>"
                  data-local="<?= $f['is_local'] ? 'yes' : 'no' ?>">
                <td class="py-4 px-4"><?= $f['id'] ?></td>
                <td class="py-4 px-4 font-medium"><?= htmlspecialchars($f['name']) ?></td>
                <td class="py-4 px-4"><?= htmlspecialchars($f['phone'] ?? '-') ?></td>
                <td class="py-4 px-4"><?= htmlspecialchars($f['designation'] ?? '-') ?></td>
                <td class="py-4 px-4"><?= htmlspecialchars($f['department'] ?? '-') ?></td>
                <td class="py-4 px-4 text-xs"><?= htmlspecialchars($f['college'] ?? '-') ?></td>
                <td class="py-4 px-4 text-xs"><?= htmlspecialchars($f['city'] ?? '') ?><?php if($f['city'] && $f['district']) echo ', '; ?><?= htmlspecialchars($f['district'] ?? '') ?></td>
                <td class="py-4 px-4">
                  <span class="px-3 py-1 rounded-full text-xs font-medium <?= $f['is_local'] ? 'bg-green-100 text-green-800' : 'bg-orange-100 text-orange-800' ?>">
                    <?= $f['is_local'] ? 'Local' : 'Halting' ?>
                  </span>
                </td>
                <td class="py-4 px-4 text-center">
                  <a href="?edit=<?= $f['id'] ?>" class="text-blue-600 hover:text-blue-800 mr-4" title="Edit"><i class="fas fa-edit"></i></a>
                  <a href="?hide=<?= $f['id'] ?>" onclick="return confirm('Hide this faculty? It will no longer appear in lists.');"
                     class="text-red-600 hover:text-red-800" title="Hide"><i class="fas fa-eye-slash"></i></a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div id="noResults" class="hidden text-center py-12 text-gray-500 text-lg">
        <i class="fas fa-search text-4xl mb-4 text-gray-300"></i><br>
        No faculty found matching your search.
      </div>
    </div>
  </div>

  <script>
    const hamburger = document.getElementById('hamburgerBtn');
    const dropdown = document.getElementById('dropdownMenu');

    function toggleDropdown() {
      dropdown.classList.toggle('open');
      hamburger.classList.toggle('active');
    }

    hamburger.addEventListener('click', e => { e.stopPropagation(); toggleDropdown(); });
    document.addEventListener('click', e => {
      if (!hamburger.contains(e.target) && !dropdown.contains(e.target)) {
        dropdown.classList.remove('open');
        hamburger.classList.remove('active');
      }
    });

    // Auto-open on edit/message
    <?php if ($edit_faculty || $message || $error): ?>
      dropdown.classList.add('open');
      hamburger.classList.add('active');
    <?php endif; ?>

    // Live Search
    document.getElementById('facultySearch').addEventListener('input', function(e) {
      const query = e.target.value.toLowerCase().trim();
      const rows = document.querySelectorAll('.faculty-row');
      let visible = 0;

      rows.forEach(row => {
        const text = (
          row.dataset.name + ' ' +
          row.dataset.phone + ' ' +
          row.dataset.designation + ' ' +
          row.dataset.department + ' ' +
          row.dataset.college + ' ' +
          row.dataset.city + ' ' +
          row.dataset.district + ' ' +
          row.dataset.local
        ).toLowerCase();

        if (text.includes(query)) {
          row.style.display = '';
          visible++;
        } else {
          row.style.display = 'none';
        }
      });

      document.getElementById('noResults').classList.toggle('hidden', visible > 0 || query === '');
    });
  </script>
</body>
</html>