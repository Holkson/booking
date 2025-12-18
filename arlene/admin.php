<?php
// admin.php - ENHANCED VERSION
session_start();

// Check if user is logged in
if (!isset($_SESSION['is_logged_in']) || $_SESSION['is_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

require_once 'db_connect.php'; 
require_once 'functions.php';  

$message = "";
$view = 'list'; // default view
$editData = null;

// --- 1. Handle Form Submission (Update) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_booking'])) {
    // If a quick action button was clicked, update the status field before saving
    if (isset($_POST['quick_status']) && !empty($_POST['quick_status'])) {
        $_POST['status'] = $_POST['quick_status'];
    }

    calculateBookingAndSave($_POST['id'], $_POST, $pdo);
    $message = "Booking updated successfully!";
    
    // Refresh data
    $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ?");
    $stmt->execute([$_POST['id']]);
    $editData = $stmt->fetch();
    $view = 'edit';
}

// --- 2. Handle Edit View Request ---
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id']) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $view = 'edit';
    $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $editData = $stmt->fetch();
    if (!$editData) die("Booking not found.");
}

// --- 3. Handle Delete Request ---
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("DELETE FROM bookings WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $message = "Booking deleted successfully!";
    $view = 'list';
}

// --- 4. Filters (for list view) ---
$filter_status = $_GET['status'] ?? '';
$filter_organizer = $_GET['organizer'] ?? '';
$filter_date = $_GET['date'] ?? '';

// --- 5. Fetch Data for List ---
$bookings = [];
if ($view === 'list') {
    $sql = "SELECT * FROM bookings WHERE 1=1";
    $params = [];

    if (!empty($filter_status)) { $sql .= " AND status = ?"; $params[] = $filter_status; }
    if (!empty($filter_organizer)) { $sql .= " AND organizer LIKE ?"; $params[] = "%$filter_organizer%"; }
    if (!empty($filter_date)) { $sql .= " AND DATE(date_time) = ?"; $params[] = $filter_date; }

    $sql .= " ORDER BY date_time DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $bookings = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | FHTA</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        @media print { 
            .no-print { display: none !important; } 
            body { background: white; }
            .print-container { box-shadow: none; border: none; }
        }
        .fade-in { animation: fadeIn 0.5s ease-in; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body class="bg-gray-100 min-h-screen font-sans text-gray-800">

    <nav class="bg-green-900 text-white p-4 shadow-lg sticky top-0 z-50 no-print">
        <div class="max-w-7xl mx-auto flex justify-between items-center">
            <div class="flex items-center gap-6">
                <span class="text-xl font-bold tracking-wider">FHTA ADMIN</span>
                <a href="admin.php" class="hover:text-green-200 transition">Dashboard</a>
            </div>
            <a href="logout.php" class="bg-red-600 px-4 py-1.5 rounded text-sm hover:bg-red-700 transition shadow-md">
                <i class="fas fa-sign-out-alt mr-2"></i>Logout
            </a>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto p-6">
        
        <?php if ($message): ?>
            <div class="fade-in bg-green-100 border-l-4 border-green-500 text-green-800 px-4 py-3 rounded shadow mb-6 flex justify-between items-center">
                <span><i class="fas fa-check-circle mr-2"></i><?= htmlspecialchars($message) ?></span>
                <button onclick="this.parentElement.remove()" class="text-green-600 hover:text-green-800"><i class="fas fa-times"></i></button>
            </div>
        <?php endif; ?>

        <?php if ($view === 'edit' && $editData): ?>
            <div class="flex justify-between items-center mb-6 no-print">
                <a href="admin.php" class="text-gray-600 hover:text-gray-900 font-semibold flex items-center gap-2 transition">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
                <button onclick="window.print()" class="bg-gray-700 text-white px-4 py-2 rounded hover:bg-gray-800 shadow transition">
                    <i class="fas fa-print mr-2"></i> Print Booking
                </button>
            </div>

            <form method="POST" action="admin.php?action=edit&id=<?= htmlspecialchars($editData['id']) ?>" id="bookingForm">
                <input type="hidden" name="id" value="<?= htmlspecialchars($editData['id']) ?>">
                <input type="hidden" name="quick_status" id="quickStatusInput" value="">

                <div class="flex flex-col lg:flex-row gap-6">
                    
                    <div class="flex-1 space-y-6">
                        
                        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 print-container">
                            <h3 class="text-lg font-bold text-gray-800 border-b pb-2 mb-4 flex items-center gap-2">
                                <i class="fas fa-user-circle text-blue-600"></i> Organizer Details
                            </h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label class="block text-xs font-bold text-gray-500 uppercase">Organizer Name</label>
            <input type="text" name="organizer" value="<?= htmlspecialchars($editData['organizer'] ?? '') ?>" class="w-full bg-gray-50 border border-gray-300 p-2 rounded focus:ring-2 focus:ring-blue-500 outline-none">
        </div>
        
        <div>
            <label class="block text-xs font-bold text-gray-500 uppercase">Contact Person Name</label>
            <input type="text" name="contact_person" value="<?= htmlspecialchars($editData['contact_person'] ?? '') ?>" class="w-full bg-gray-50 border border-gray-300 p-2 rounded focus:ring-2 focus:ring-blue-500 outline-none">
        </div>
        <div>
            <label class="block text-xs font-bold text-gray-500 uppercase">Phone Contact</label>
            <input type="text" name="phone" value="<?= htmlspecialchars($editData['phone'] ?? '') ?>" class="w-full bg-gray-50 border border-gray-300 p-2 rounded focus:ring-2 focus:ring-blue-500 outline-none">
        </div>
        <div>
            <label class="block text-xs font-bold text-gray-500 uppercase">Visit Date & Time</label>
            <input type="datetime-local" name="date_time" value="<?= htmlspecialchars(date('Y-m-d\TH:i', strtotime($editData['date_time'] ?? '')) ) ?>" class="w-full bg-gray-50 border border-gray-300 p-2 rounded focus:ring-2 focus:ring-blue-500 outline-none">
        </div>
        <div>
            <label class="block text-xs font-bold text-gray-500 uppercase">Guide Count</label>
            <input type="number" name="guide_count" value="<?= htmlspecialchars($editData['guide_count'] ?? 0) ?>" class="w-full bg-gray-50 border border-gray-300 p-2 rounded focus:ring-2 focus:ring-blue-500 outline-none">
        </div>
    </div>
                        </div>

                        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 print-container">
                            <h3 class="text-lg font-bold text-gray-800 border-b pb-2 mb-4 flex items-center gap-2">
                                <i class="fas fa-ticket-alt text-purple-600"></i> Ticket Allocation
                            </h3>
                            <div class="grid grid-cols-2 md:grid-cols-4 gap-x-4 gap-y-6">
                                <?php 
                                function renderInput($label, $name, $val, $price) {
                                    echo "<div>";
                                    echo "<label class='block text-xs font-bold text-gray-500 mb-1'>$label <span class='text-green-600'>(RM$price)</span></label>";
                                    echo "<input type='number' min='0' name='$name' value='".htmlspecialchars($val)."' data-price='$price' class='qty-input w-full border border-gray-300 p-2 rounded text-center font-semibold focus:border-purple-500 outline-none transition'>";
                                    echo "</div>";
                                }
                                renderInput('Adult (MY)', 'adult_my', $editData['adult_my'] ?? 0, 15);
                                renderInput('Child 1-5 (MY)', 'child_my_1to5', $editData['child_my_1to5'] ?? 0, 10);
                                renderInput('Child >5 (MY)', 'child_my_above5', $editData['child_my_above5'] ?? 0, 15);
                                renderInput('OKU (MY)', 'oku_my', $editData['oku_my'] ?? 0, 10);
                                
                                echo '<div class="col-span-2 md:col-span-4 border-t my-2"></div>';

                                renderInput('Adult (Foreign)', 'adult_foreign', $editData['adult_foreign'] ?? 0, 25);
                                renderInput('Child 1-5 (For.)', 'child_foreign_1to5', $editData['child_foreign_1to5'] ?? 0, 20);
                                renderInput('Child >5 (For.)', 'child_foreign_above5', $editData['child_foreign_above5'] ?? 0, 25);
                                renderInput('OKU (Foreign)', 'oku_foreign', $editData['oku_foreign'] ?? 0, 20);
                                ?>
                            </div>
                        </div>

                         <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 no-print">
                            <h3 class="text-lg font-bold text-gray-800 border-b pb-2 mb-4 flex items-center gap-2">
                                <i class="fas fa-folder-open text-yellow-600"></i> Attached Documents
                            </h3>
                            <div class="flex gap-4">
                                <?php if (!empty($editData['guide_file_path'])): ?>
                                    <a href="<?= htmlspecialchars($editData['guide_file_path']) ?>" target="_blank" class="flex items-center gap-2 bg-blue-50 text-blue-700 px-4 py-2 rounded hover:bg-blue-100 border border-blue-200">
                                        <i class="fas fa-id-card"></i> Guide License
                                    </a>
                                <?php else: ?>
                                    <span class="text-gray-400 text-sm italic">No Guide License</span>
                                <?php endif; ?>

                                <?php if (!empty($editData['oku_file_path'])): ?>
                                    <a href="<?= htmlspecialchars($editData['oku_file_path']) ?>" target="_blank" class="flex items-center gap-2 bg-blue-50 text-blue-700 px-4 py-2 rounded hover:bg-blue-100 border border-blue-200">
                                        <i class="fas fa-wheelchair"></i> OKU Card
                                    </a>
                                <?php else: ?>
                                    <span class="text-gray-400 text-sm italic">No OKU Doc</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="w-full lg:w-1/3">
                        <div class="sticky top-24 space-y-4">
                            
                            <div class="bg-white p-6 rounded-lg shadow-md border-t-4 border-blue-600">
                                <label class="block text-sm font-bold text-gray-500 uppercase mb-2">Booking Status</label>
                                <select name="status" class="w-full p-2 border rounded font-bold text-lg mb-4 bg-gray-50">
                                    <?php foreach(['Pending','Confirmed','Cancelled','Completed'] as $s): ?>
                                        <option value="<?= $s ?>" <?= $editData['status'] == $s ? 'selected' : '' ?>><?= $s ?></option>
                                    <?php endforeach; ?>
                                </select>
                                
                                <div class="grid grid-cols-2 gap-2 no-print">
                                    <button type="button" onclick="setQuickStatus('Confirmed')" class="bg-green-100 text-green-700 py-2 rounded hover:bg-green-200 text-sm font-bold transition">
                                        <i class="fas fa-check"></i> Confirm
                                    </button>
                                    <button type="button" onclick="setQuickStatus('Cancelled')" class="bg-red-100 text-red-700 py-2 rounded hover:bg-red-200 text-sm font-bold transition">
                                        <i class="fas fa-ban"></i> Cancel
                                    </button>
                                </div>
                            </div>

                            <div class="bg-gray-800 text-white p-6 rounded-lg shadow-lg relative overflow-hidden">
                                <div class="absolute top-0 right-0 -mt-2 -mr-2 w-16 h-16 bg-white opacity-10 rounded-full"></div>
                                
                                <h3 class="text-lg font-bold mb-4 border-b border-gray-600 pb-2">Payment Summary</h3>
                                
                                <div class="space-y-3 text-sm mb-4">
                                    <div class="flex justify-between items-center">
                                        <span class="text-gray-400">Paid Teachers (Calc)</span>
                                        <input type="number" readonly value="<?= $editData['paid_teachers'] ?? 0 ?>" class="w-16 bg-gray-900 border border-gray-700 rounded text-center text-gray-500 p-1 cursor-not-allowed">
                                    </div>

                                    <div class="flex justify-between items-center">
                                        <div class="flex flex-col">
                                            <span class="text-gray-400">FOC Teachers</span>
                                            <span class="text-[10px] text-green-400">Manual Override</span>
                                        </div>
                                        <input type="number" id="focInput" name="foc_teachers" min="0" 
                                               value="<?= htmlspecialchars($editData['foc_teachers'] ?? 0) ?>" 
                                               class="w-16 bg-gray-700 border border-green-600 rounded text-center text-white p-1 focus:ring-1 focus:ring-green-500 outline-none">
                                    </div>

                                    <div class="flex justify-between items-center border-t border-gray-700 pt-3">
                                        <span class="text-gray-400">Discount (%)</span>
                                        <input type="number" id="discountInput" name="discount_percent" value="<?= htmlspecialchars($editData['discount_percent'] ?? 0) ?>" class="w-16 bg-gray-700 border border-gray-600 rounded text-center text-white p-1">
                                    </div>
                                </div>

                                <div class="pt-4 border-t border-gray-600">
                                    <div class="text-gray-400 text-xs uppercase tracking-wide mb-1">Estimated Total</div>
                                    <div class="text-3xl font-bold text-green-400" id="liveTotalDisplay">
                                        RM<?= number_format((float)($editData['final_price'] ?? 0), 2) ?>
                                    </div>
                                    <div class="text-xs text-gray-500 mt-1 italic">* Updates as you type</div>
                                </div>
                            </div>

                            <button type="submit" name="save_booking" class="w-full bg-blue-600 text-white text-lg font-bold py-3 rounded-lg shadow-lg hover:bg-blue-700 transition transform hover:-translate-y-1 no-print">
                                Save Changes
                            </button>

                            <div class="bg-white p-4 rounded-lg shadow border border-gray-200">
                                <label class="block text-xs font-bold text-gray-500 uppercase mb-2">Internal Remark</label>
                                <textarea name="remark" rows="3" class="w-full border p-2 rounded text-sm bg-yellow-50 focus:bg-white transition"><?= htmlspecialchars($editData['remark'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </form>

            <script>
                const inputs = document.querySelectorAll('.qty-input');
                const discountInput = document.getElementById('discountInput');
                const focInput = document.getElementById('focInput'); 
                const totalDisplay = document.getElementById('liveTotalDisplay');

                function calculateTotal() {
                    let subtotal = 0;
                    
                    // 1. Sum up all tickets
                    inputs.forEach(input => {
                        const qty = parseFloat(input.value) || 0;
                        const price = parseFloat(input.dataset.price) || 0;
                        subtotal += (qty * price);
                    });

                    // 2. DEDUCT FOC Teachers (Estimate based on RM15 base rate)
                    const focQty = parseFloat(focInput.value) || 0;
                    const focDeduction = focQty * 15; 
                    
                    subtotal = subtotal - focDeduction;
                    if (subtotal < 0) subtotal = 0; 

                    // 3. Apply Discount
                    const discountPercent = parseFloat(discountInput.value) || 0;
                    const discountAmount = subtotal * (discountPercent / 100);
                    const finalTotal = subtotal - discountAmount;

                    // 4. Update Display
                    totalDisplay.innerText = 'RM' + finalTotal.toFixed(2);
                }

                // Attach listeners
                inputs.forEach(input => input.addEventListener('input', calculateTotal));
                discountInput.addEventListener('input', calculateTotal);
                focInput.addEventListener('input', calculateTotal);

                // Quick Status Helper
                function setQuickStatus(status) {
                    if(confirm('Are you sure you want to set status to ' + status + ' and save?')) {
                        document.querySelector('select[name="status"]').value = status;
                        document.getElementById('quickStatusInput').value = status;
                        document.getElementById('bookingForm').submit();
                    }
                }
            </script>

        <?php else: ?>
            <div class="bg-white p-6 rounded-lg shadow-md mb-6">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-xl font-bold text-gray-800">Booking Management</h2>
                </div>
                
                <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end bg-gray-50 p-4 rounded border">
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Status</label>
                        <select name="status" class="w-full border p-2 rounded bg-white">
                            <option value="">All Statuses</option>
                            <?php foreach(['Pending','Confirmed','Cancelled','Completed'] as $s): ?>
                                <option value="<?= $s ?>" <?= ($filter_status==$s?'selected':'') ?>><?= $s ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Organizer</label>
                        <input type="text" name="organizer" value="<?= htmlspecialchars($filter_organizer) ?>" class="w-full border p-2 rounded" placeholder="Search name...">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Date</label>
                        <input type="date" name="date" value="<?= htmlspecialchars($filter_date) ?>" class="w-full border p-2 rounded">
                    </div>
                    <div>
                        <button class="bg-blue-600 text-white px-6 py-2 rounded hover:bg-blue-700 w-full font-semibold shadow transition">
                            <i class="fas fa-filter mr-2"></i> Filter
                        </button>
                    </div>
                </form>
            </div>

            <div class="bg-white rounded-lg shadow-lg overflow-hidden border border-gray-200">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-gray-100 text-gray-600 uppercase text-xs tracking-wider">
                        <tr>
                            <th class="p-4 border-b">ID</th>
                            <th class="p-4 border-b">Organizer</th>
                            <th class="p-4 border-b">Visit Date</th>
                            <th class="p-4 border-b">Status</th>
                            <th class="p-4 border-b text-right">Total Price</th>
                            <th class="p-4 border-b text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody class="text-sm divide-y divide-gray-100">
                        <?php foreach ($bookings as $b): ?>
                        <tr class="hover:bg-blue-50 transition duration-150">
                            <td class="p-4 font-mono text-gray-500">#<?= htmlspecialchars($b['id']) ?></td>
                            <td class="p-4">
                                <div class="font-bold text-gray-800"><?= htmlspecialchars($b['organizer'] ?? '') ?></div>
                                <div class="text-xs text-gray-500"><i class="fas fa-phone-alt text-gray-400 mr-1"></i><?= htmlspecialchars($b['phone'] ?? '') ?></div>
                            </td>
                            <td class="p-4">
                                <div class="font-semibold"><?= htmlspecialchars(date('d M Y', strtotime($b['date_time'] ?? ''))) ?></div>
                                <div class="text-xs text-gray-500"><?= htmlspecialchars(date('h:i A', strtotime($b['date_time'] ?? ''))) ?></div>
                            </td>
                            <td class="p-4">
                                <?php
                                    $status = $b['status'] ?? 'Pending';
                                    $colors = [
                                        'Confirmed' => 'bg-green-100 text-green-700 border-green-200',
                                        'Pending' => 'bg-yellow-100 text-yellow-700 border-yellow-200',
                                        'Cancelled' => 'bg-red-100 text-red-700 border-red-200',
                                        'Completed' => 'bg-blue-100 text-blue-700 border-blue-200'
                                    ];
                                    $css = $colors[$status] ?? 'bg-gray-100';
                                ?>
                                <span class="px-3 py-1 rounded-full text-xs font-bold border <?= $css ?>">
                                    <?= htmlspecialchars($status) ?>
                                </span>
                            </td>
                            <td class="p-4 text-right font-bold text-gray-700">
                                RM<?= number_format((float)($b['final_price'] ?? 0), 2) ?>
                            </td>
                            <td class="p-4 text-center">
                                <a href="admin.php?action=edit&id=<?= htmlspecialchars($b['id']) ?>" class="text-blue-600 hover:bg-blue-100 p-2 rounded-full transition" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="admin.php?action=delete&id=<?= htmlspecialchars($b['id']) ?>" 
                                   onclick="return confirm('Are you sure you want to delete this booking?');"
                                   class="text-red-600 hover:bg-red-100 p-2 rounded-full transition ml-2" title="Delete">
                                   <i class="fas fa-trash-alt"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($bookings)): ?>
                            <tr><td colspan="6" class="p-8 text-center text-gray-400 italic">No bookings found matching your filters.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>