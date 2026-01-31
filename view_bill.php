<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/lib/db.php';
require_once __DIR__ . '/lib/auth.php';
require_once __DIR__ . '/lib/utils.php';
require_once __DIR__ . '/lib/billing.php';

$conn = getDBConnection();
$bill_id = intval($_GET['id'] ?? 0);

$bill_stmt = $conn->prepare("SELECT b.*, u.customer_name, u.house_number, u.address, u.phone_number, u.meter_number, u.service_number, c.name as category_name, c.fine_rate FROM bills b JOIN users u ON b.user_id = u.id JOIN categories c ON u.category_id = c.id WHERE b.id = ?");
$bill_stmt->bind_param("i", $bill_id);
$bill_stmt->execute();
$bill = $bill_stmt->get_result()->fetch_assoc();

if (!$bill) {
    die("Bill not found!");
}

if (getUserRole() == 'user' && isset($_SESSION['user_id']) && $bill['user_id'] != $_SESSION['user_id']) {
    die("Access denied!");
}

$fine_amount = calculateFine($bill['total_amount'], $bill['fine_rate'], $bill['due_date_without_fine']);
$final_amount = $bill['total_amount'] + $fine_amount;

$prev_bills = $conn->query("SELECT bill_number, bill_date, total_amount, status FROM bills WHERE user_id = " . intval($bill['user_id']) . " AND id != " . $bill_id . " ORDER BY id DESC LIMIT 5");
include __DIR__ . '/includes/header.php';
?>
    <div style="text-align: right; margin-bottom: 20px;">
        <button onclick="window.print()" class="btn btn-primary">Print Bill</button>
        <?php if (getUserRole() == 'admin'): ?>
            <a href="/admin/view_bills.php" class="btn btn-secondary">Back to Bills</a>
        <?php elseif (getUserRole() == 'user'): ?>
            <a href="/user/dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
        <?php endif; ?>
    </div>

    <div class="bill-container">
        <div class="bill-header">
            <h2>⚡ ELECTRICITY BILL</h2>
            <p>Bill Number: <?php echo htmlspecialchars($bill['bill_number']); ?></p>
        </div>

        <div class="bill-details">
            <div>
                <div class="bill-detail-item"><label>Customer Name:</label><span><?php echo htmlspecialchars($bill['customer_name']); ?></span></div>
                <div class="bill-detail-item"><label>Service Number:</label><span><?php echo htmlspecialchars($bill['service_number']); ?></span></div>
                <div class="bill-detail-item"><label>House Number:</label><span><?php echo htmlspecialchars($bill['house_number']); ?></span></div>
                <div class="bill-detail-item"><label>Meter ID:</label><span><?php echo htmlspecialchars($bill['meter_id']); ?></span></div>
                <div class="bill-detail-item"><label>Meter Number:</label><span><?php echo htmlspecialchars($bill['meter_number']); ?></span></div>
                <div class="bill-detail-item"><label>Category:</label><span><?php echo htmlspecialchars(ucfirst($bill['category_name'])); ?></span></div>
            </div>
            <div>
                <div class="bill-detail-item"><label>Bill Date:</label><span><?php echo formatDate($bill['bill_date']); ?></span></div>
                <div class="bill-detail-item"><label>Address:</label><span><?php echo htmlspecialchars($bill['address']); ?></span></div>
                <div class="bill-detail-item"><label>Phone Number:</label><span><?php echo htmlspecialchars($bill['phone_number']); ?></span></div>
                <div class="bill-detail-item"><label>Previous Reading:</label><span><?php echo number_format($bill['previous_reading'], 2); ?> units</span></div>
                <div class="bill-detail-item"><label>Current Reading:</label><span><?php echo number_format($bill['current_reading'], 2); ?> units</span></div>
                <div class="bill-detail-item"><label>Units Consumed:</label><span><?php echo number_format($bill['units_consumed'], 2); ?> units</span></div>
            </div>
        </div>

        <div class="bill-summary">
            <h3>Bill Summary</h3>
            <div class="bill-summary-item"><span>Units Consumed:</span><span><?php echo number_format($bill['units_consumed'], 2); ?> units</span></div>
            <div class="bill-summary-item"><span>Rate per Unit:</span><span><?php echo formatCurrency($bill['rate_per_unit']); ?></span></div>
            <div class="bill-summary-item"><span>Base Amount:</span><span><?php echo formatCurrency($bill['base_amount']); ?></span></div>
            <div class="bill-summary-item"><span>Tax Amount:</span><span><?php echo formatCurrency($bill['tax_amount']); ?></span></div>
            <?php if ($bill['pending_amount'] > 0): ?>
                <div class="bill-summary-item"><span>Pending Amount (Previous Bills):</span><span><?php echo formatCurrency($bill['pending_amount']); ?></span></div>
            <?php endif; ?>
            <?php if ($fine_amount > 0): ?>
                <div class="bill-summary-item"><span>Fine Amount:</span><span><?php echo formatCurrency($fine_amount); ?></span></div>
            <?php endif; ?>
            <div class="bill-summary-item"><span>Total Amount:</span><span><?php echo formatCurrency($final_amount); ?></span></div>
        </div>

        <?php if ($prev_bills->num_rows > 0): ?>
            <div style="margin-top: 30px;">
                <h3>Previous Bills</h3>
                <div class="table-container">
                    <table>
                        <thead><tr><th>Bill Number</th><th>Bill Date</th><th>Amount</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php while ($prev = $prev_bills->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($prev['bill_number']); ?></td>
                                    <td><?php echo formatDate($prev['bill_date']); ?></td>
                                    <td><?php echo formatCurrency($prev['total_amount']); ?></td>
                                    <td><span class="status-badge status-<?php echo $prev['status']; ?>"><?php echo ucfirst($prev['status']); ?></span></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <div style="margin-top: 30px; padding: 20px; background: #f8f9fa; border-radius: 5px; text-align: center;">
            <p><strong>Note:</strong> Please pay your bill before the due date to avoid fine charges.</p>
            <p>For any queries, contact: support@electricity.com</p>
        </div>
    </div>
<?php
include __DIR__ . '/includes/footer.php';
$conn->close();
?>