<?php 
session_start(); 
include 'admin_header.php'; 

// Get order for invoice generation
$order_id = $_GET['order_id'] ?? null;
$order_data = null;
$order_items = [];

if ($order_id) {
    // Fetch order details
    $order_query = "
        SELECT o.*, u.name as customer_name, u.contact_number
        FROM orders o
        LEFT JOIN users u ON o.user_email = u.email
        WHERE o.order_id = ?
    ";
    $stmt = $conn->prepare($order_query);
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $order_data = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    // Fetch order items with product details
    $items_query = "
        SELECT 
            oi.*,
            p.image_path,
            p.product_description
        FROM order_items oi
        LEFT JOIN product_tbl p ON oi.product_id = p.product_id
        WHERE oi.order_id = ?
        ORDER BY oi.item_id
    ";
    $stmt = $conn->prepare($items_query);
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $order_items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

// FIXED: Get orders from CONFIRMED to DELIVERED (all stages)
$orders_query = "
    SELECT 
        o.order_id, 
        o.full_name, 
        o.user_email, 
        o.order_date, 
        o.total_amount, 
        o.status, 
        o.payment_status,
        o.payment_method,
        o.tracking_number,
        o.delivery_confirmed,
        o.delivery_confirmed_date
    FROM orders o
    WHERE o.status IN ('confirmed', 'processing', 'shipped', 'delivered')
    AND o.payment_status = 'verified'
    ORDER BY 
        CASE 
            WHEN o.status = 'confirmed' THEN 1
            WHEN o.status = 'processing' THEN 2
            WHEN o.status = 'shipped' THEN 3
            WHEN o.status = 'delivered' THEN 4
        END,
        o.order_date DESC
    LIMIT 100
";
$available_orders = $conn->query($orders_query);

// Debug: Check if query executed successfully
if (!$available_orders) {
    die("Query failed: " . $conn->error);
}

$available_orders = $available_orders->fetch_all(MYSQLI_ASSOC);

renderAdminHeader();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="images/loginLogo.png" type="image/x-icon">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="adminStyle.css">
    <link rel="stylesheet" href="adminCreateInvoiceStyle.css">
    <title>Create Invoice/Receipt - Admin Panel</title>
    <style>
        .status-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            margin-left: 8px;
        }
        
        .status-confirmed {
            background: #d4edda;
            color: #155724;
        }
        
        .status-processing {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-shipped {
            background: #cce5ff;
            color: #004085;
        }
        
        .status-delivered {
            background: #d1ecf1;
            color: #0c5460;
        }

        .payment-verified {
            background: #d4edda;
            color: #155724;
        }

        .jnt-logo {
            color: #e74c3c;
            font-weight: bold;
            font-size: 24px;
        }

        .waybill-section {
            border: 2px dashed #e74c3c;
            padding: 20px;
            margin: 20px 0;
            background: #fff5f5;
        }

        .tracking-display {
            font-family: 'Courier New', monospace;
            font-size: 20px;
            font-weight: bold;
            color: #e74c3c;
            letter-spacing: 2px;
            background: white;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            margin: 15px 0;
        }

        .order-count-badge {
            background: #4CAF50;
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-left: 10px;
        }
    </style>
</head>
<body>

    <div class="invoice-container">
        <div class="order-selector">
            <h3>
                <i class='bx bx-receipt'></i> Select Order to Generate Invoice/Receipt
                <?php if (count($available_orders) > 0): ?>
                    <span class="order-count-badge"><?php echo count($available_orders); ?> orders available</span>
                <?php endif; ?>
            </h3>
            
            <?php if (count($available_orders) === 0): ?>
                <div style="padding: 40px; text-align: center; background: #fff3cd; border-radius: 8px; margin-top: 20px;">
                    <i class='bx bx-info-circle' style="font-size: 48px; color: #856404;"></i>
                    <h4 style="color: #856404; margin: 15px 0 10px 0;">No Orders Available</h4>
                    <p style="color: #856404; margin: 0;">
                        Only orders with status <strong>CONFIRMED</strong>, <strong>PROCESSING</strong>, <strong>SHIPPED</strong>, or <strong>DELIVERED</strong> can generate invoices.
                    </p>
                    <p style="color: #856404; margin: 10px 0 0 0; font-size: 14px;">
                        Orders must also have <strong>VERIFIED PAYMENT</strong>. Check <a href="adminPaymentVerification.php" style="color: #e74c3c; font-weight: 600;">Payment Verification</a>.
                    </p>
                </div>
            <?php else: ?>
                <select onchange="if(this.value) window.location.href='adminCreateInvoice.php?order_id=' + this.value" style="width: 100%; padding: 12px; font-size: 14px; border: 2px solid #ddd; border-radius: 8px;">
                    <option value="">-- Select an Order to Print Invoice/Receipt --</option>
                    <?php foreach ($available_orders as $order): ?>
                        <option value="<?php echo $order['order_id']; ?>" 
                                <?php echo ($order_id == $order['order_id']) ? 'selected' : ''; ?>>
                            Order #<?php echo str_pad($order['order_id'], 8, '0', STR_PAD_LEFT); ?> | 
                            <?php echo htmlspecialchars($order['full_name']); ?> | 
                            ₱<?php echo number_format($order['total_amount'], 2); ?> | 
                            <?php echo date('M d, Y', strtotime($order['order_date'])); ?> | 
                            <?php echo strtoupper($order['status']); ?>
                            <?php if ($order['tracking_number']): ?>
                                | 📦 <?php echo $order['tracking_number']; ?>
                            <?php endif; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
        </div>

        <?php if ($order_data && !empty($order_items)): ?>
            <div class="invoice-preview" id="invoiceContent">
                <!-- Invoice Header -->
                <div class="invoice-header">
                    <div class="company-info">
                        <h1>Lalal & Co.</h1>
                        <p>Perfume & Fragrance Shop</p>
                        <p>Email: lalalandc@gmail.com</p>
                        <p>Phone: +63 XXX XXX XXXX</p>
                    </div>
                    <div class="invoice-details">
                        <div class="invoice-number"><?php echo $order_data['status'] === 'delivered' ? 'RECEIPT' : 'INVOICE'; ?></div>
                        <p><strong>#<?php echo str_pad($order_data['order_id'], 8, '0', STR_PAD_LEFT); ?></strong></p>
                        <p>Order Date: <?php echo date('M d, Y', strtotime($order_data['order_date'])); ?></p>
                        <?php if ($order_data['status'] === 'delivered'): ?>
                            <p>Delivered: <?php echo date('M d, Y', strtotime($order_data['updated_at'])); ?></p>
                        <?php endif; ?>
                        <p><span class="status-badge status-<?php echo $order_data['status']; ?>"><?php echo strtoupper($order_data['status']); ?></span></p>
                    </div>
                </div>

                <!-- J&T Express Tracking/Waybill Section -->
                <?php if ($order_data['status'] === 'delivered'): ?>
                    <!-- Delivered: Show completion -->
                    <?php if (!empty($order_data['tracking_number'])): ?>
                    <div class="waybill-section">
                        <div style="text-align: center; margin-bottom: 20px;">
                            <span class="jnt-logo">📦 J&T EXPRESS - DELIVERY COMPLETED</span>
                        </div>
                        <div class="tracking-display">
                            <?php echo htmlspecialchars($order_data['tracking_number']); ?>
                        </div>
                        <div style="text-align: center; margin-top: 15px;">
                            <p style="color: #4CAF50; font-weight: 600; margin: 5px 0;">
                                ✅ Package Successfully Delivered
                            </p>
                            <?php if ($order_data['delivery_confirmed']): ?>
                                <p style="color: #666; font-size: 13px; margin: 5px 0;">
                                    Customer confirmed delivery on: <?php echo date('M d, Y h:i A', strtotime($order_data['delivery_confirmed_date'])); ?>
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="waybill-section">
                        <div style="text-align: center; padding: 20px;">
                            <span class="jnt-logo">📦 J&T EXPRESS</span>
                            <p style="margin: 15px 0 0 0; color: #4CAF50; font-weight: 600;">
                                ✅ Order Delivered Successfully
                            </p>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                <?php elseif (in_array($order_data['status'], ['shipped', 'processing'])): ?>
                    <!-- Shipped/Processing: Show tracking -->
                    <?php if (!empty($order_data['tracking_number'])): ?>
                    <div class="waybill-section">
                        <div style="text-align: center; margin-bottom: 20px;">
                            <span class="jnt-logo">📦 J&T EXPRESS WAYBILL</span>
                        </div>
                        <div class="tracking-display">
                            <?php echo htmlspecialchars($order_data['tracking_number']); ?>
                        </div>
                        <div style="text-align: center; margin-top: 15px;">
                            <p style="color: #2196F3; font-weight: 600; margin: 5px 0;">
                                <?php echo $order_data['status'] === 'shipped' ? '🚚 In Transit' : '📦 Being Prepared'; ?>
                            </p>
                            <p style="font-size: 12px; color: #666; margin: 5px 0;">
                                Track at: <a href="https://www.jtexpress.ph/trajectoryQuery?waybillNo=<?php echo urlencode($order_data['tracking_number']); ?>" target="_blank" style="color: #e74c3c; font-weight: 600;">www.jtexpress.ph</a>
                            </p>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="waybill-section">
                        <div style="text-align: center; padding: 20px;">
                            <span class="jnt-logo">📦 J&T EXPRESS</span>
                            <p style="margin: 15px 0 0 0; color: #ff9800; font-weight: 600;">
                                ⏳ Tracking number will be added when shipped
                            </p>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                <?php else: ?>
                    <!-- Confirmed: Awaiting preparation -->
                    <div class="waybill-section">
                        <div style="text-align: center; padding: 30px;">
                            <span class="jnt-logo">📦 J&T EXPRESS</span>
                            <p style="margin: 15px 0 0 0; color: #856404; font-weight: 600;">
                                ⏳ Order Confirmed - Awaiting Preparation
                            </p>
                            <p style="margin: 10px 0 0 0; color: #666; font-size: 13px;">
                                Tracking number will be provided once shipped
                            </p>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Billing Information -->
                <div class="billing-section">
                    <div class="billing-info">
                        <h3>Bill To:</h3>
                        <p><strong><?php echo htmlspecialchars($order_data['full_name']); ?></strong></p>
                        <p><?php echo htmlspecialchars($order_data['address']); ?></p>
                        <p><?php echo htmlspecialchars($order_data['city']); ?> <?php echo htmlspecialchars($order_data['postal_code']); ?></p>
                        <p>Email: <?php echo htmlspecialchars($order_data['user_email']); ?></p>
                        <p>Phone: <?php echo htmlspecialchars($order_data['phone']); ?></p>
                    </div>
                    
                    <div class="billing-info">
                        <h3>Payment & Status:</h3>
                        <p><strong>Payment Method:</strong> <?php echo strtoupper($order_data['payment_method']); ?></p>
                        <p><strong>Payment Status:</strong> 
                            <span class="status-badge payment-verified">✓ VERIFIED & PAID</span>
                        </p>
                        <p><strong>Order Status:</strong> 
                            <span class="status-badge status-<?php echo $order_data['status']; ?>">
                                <?php 
                                switch($order_data['status']) {
                                    case 'confirmed': echo '✓ CONFIRMED'; break;
                                    case 'processing': echo '📦 PROCESSING'; break;
                                    case 'shipped': echo '🚚 SHIPPED'; break;
                                    case 'delivered': echo '✅ DELIVERED'; break;
                                    default: echo strtoupper($order_data['status']);
                                }
                                ?>
                            </span>
                        </p>
                        <p><strong>Courier Service:</strong> 
                            <span style="color: #e74c3c; font-weight: 600;">📦 J&T Express</span>
                        </p>
                        <?php if ($order_data['status'] === 'delivered' && $order_data['delivery_confirmed']): ?>
                            <p><strong>Confirmed By Customer:</strong> 
                                <span style="color: #4CAF50; font-weight: 600;">✓ Yes</span>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Order Items Table -->
                <table class="items-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Product</th>
                            <th>Price</th>
                            <th>Quantity</th>
                            <th style="text-align: right;">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $item_num = 1; ?>
                        <?php foreach ($order_items as $item): ?>
                            <tr>
                                <td><?php echo $item_num++; ?></td>
                                <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                                <td>₱<?php echo number_format($item['product_price'], 2); ?></td>
                                <td><?php echo $item['quantity']; ?></td>
                                <td style="text-align: right;">₱<?php echo number_format($item['subtotal'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <!-- Totals -->
                <div class="totals-section">
                    <div class="totals-box">
                        <div class="total-row">
                            <span>Subtotal:</span>
                            <span>₱<?php echo number_format($order_data['total_amount'], 2); ?></span>
                        </div>
                        <div class="total-row">
                            <span>Shipping (J&T Express):</span>
                            <span>₱0.00</span>
                        </div>
                        <div class="total-row grand-total">
                            <span>TOTAL:</span>
                            <span>₱<?php echo number_format($order_data['total_amount'], 2); ?></span>
                        </div>
                    </div>
                </div>

                <?php if ($order_data['order_notes']): ?>
                    <div style="margin-top: 30px; padding: 15px; background: #f8f9fa; border-radius: 5px;">
                        <strong>Notes:</strong>
                        <p><?php echo nl2br(htmlspecialchars($order_data['order_notes'])); ?></p>
                    </div>
                <?php endif; ?>

                <div style="margin-top: 50px; padding-top: 20px; border-top: 1px solid #ddd; text-align: center; color: #666; font-size: 12px;">
                    <p><strong>Thank you for your business! ✨</strong></p>
                    <p>
                        <?php if ($order_data['status'] === 'delivered'): ?>
                            This is your official receipt for order #<?php echo str_pad($order_data['order_id'], 8, '0', STR_PAD_LEFT); ?>
                        <?php else: ?>
                            This is your invoice for order #<?php echo str_pad($order_data['order_id'], 8, '0', STR_PAD_LEFT); ?>
                        <?php endif; ?>
                    </p>
                    <p style="margin-top: 10px;">
                        <?php 
                        switch($order_data['status']) {
                            case 'confirmed':
                                echo '<span style="color: #2196F3; font-weight: 600;">✓ Order confirmed and being prepared for shipment</span>';
                                break;
                            case 'processing':
                                echo '<span style="color: #ff9800; font-weight: 600;">📦 Order is being processed and packed</span>';
                                break;
                            case 'shipped':
                                echo '<span style="color: #9C27B0; font-weight: 600;">🚚 Order is on the way via J&T Express</span>';
                                break;
                            case 'delivered':
                                echo '<span style="color: #4CAF50; font-weight: 600;">✅ Order completed and delivered successfully</span>';
                                break;
                        }
                        ?>
                    </p>
                    <p style="margin-top: 15px; font-style: italic;">
                        We hope you enjoy your Lalal & Co. products!
                    </p>
                </div>
            </div>

            <div class="invoice-actions">
                <button class="btn btn-primary" onclick="window.print()">
                    <i class='bx bx-printer'></i> Print <?php echo $order_data['status'] === 'delivered' ? 'Receipt' : 'Invoice'; ?>
                </button>
                <button class="btn btn-secondary" onclick="downloadPDF()">
                    <i class='bx bx-download'></i> Download PDF
                </button>
                <a href="adminOrders.php" class="btn" style="background: #2196F3; color: white; text-decoration: none;">
                    <i class='bx bx-arrow-back'></i> Back to Orders
                </a>
            </div>
        <?php elseif ($order_id && empty($order_items)): ?>
            <div class="empty-state">
                <i class='bx bx-error-circle'></i>
                <h3>No Items Found</h3>
                <p>This order has no items. Please contact support.</p>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class='bx bx-file'></i>
                <h3>No Order Selected</h3>
                <p>Please select an order from the dropdown above to generate an invoice.</p>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function downloadPDF() {
            const orderStatus = '<?php echo $order_data['status'] ?? ''; ?>';
            const docType = orderStatus === 'delivered' ? 'receipt' : 'invoice';
            
            alert('To save as PDF:\n\n1. Click "Print ' + (docType === 'receipt' ? 'Receipt' : 'Invoice') + '" button\n2. In the print dialog, select "Save as PDF" as the destination\n3. Enable "Background graphics" for full colors\n4. Click "Save"\n\nYour ' + docType + ' will be saved with all details including J&T Express tracking (if available).');
            window.print();
        }

        // Debug: Show order count on load
        console.log('Available orders (Confirmed to Delivered): <?php echo count($available_orders); ?>');
    </script>
</body>
</html>
<?php $conn->close(); ?>