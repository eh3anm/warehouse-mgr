<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

$db = createDatabaseOrDie($config);

$allowedStatuses = ['موفق', 'ناموفق', 'نامعلوم'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verifyCsrf()) {
        setFlash('error', 'نشست امنیتی منقضی شده است. لطفاً دوباره تلاش کنید.');
        redirectTo('pages/order.php');
    }

    $action = postString('action');

    try {
        if ($action === 'add_order') {
            $date = postString('date');
            $orderStatus = postString('status');
            $customerId = postString('customer_id');
            $rawProducts = $_POST['products'] ?? [];
            $selectedProducts = array_values(array_unique(array_filter(
                array_map(static fn ($v): int => (int) $v, is_array($rawProducts) ? $rawProducts : []),
                static fn (int $v): bool => $v > 0
            )));

            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !in_array($orderStatus, $allowedStatuses, true) || $customerId === '') {
                throw new InvalidArgumentException('لطفاً تاریخ، وضعیت و مشتری را به‌صورت معتبر انتخاب کنید.');
            }
            if ($selectedProducts === []) {
                throw new InvalidArgumentException('لطفاً حداقل یک محصول برای سفارش انتخاب کنید.');
            }

            $db->beginTransaction();
            try {
                $orderId = $db->executeInsert(
                    'INSERT INTO `order` (`Date`, `Status`, `custmerid_foren`) VALUES (?, ?, ?)',
                    'sss',
                    [$date, $orderStatus, $customerId]
                );

                foreach ($selectedProducts as $productId) {
                    $db->executeProcedure('AddProductToOrder', 'ii', [$orderId, $productId]);
                }

                $db->commit();
                setFlash('success', 'سفارش جدید با موفقیت ثبت شد.');
            } catch (Throwable $inner) {
                $db->rollback();
                throw $inner;
            }
        } elseif ($action === 'edit_order') {
            $id = postPositiveInt('id');
            $date = postString('date');
            $orderStatus = postString('status');
            $customerId = postString('customer_id');
            $rawProducts = $_POST['products'] ?? [];
            $selectedProducts = array_values(array_unique(array_filter(
                array_map(static fn ($v): int => (int) $v, is_array($rawProducts) ? $rawProducts : []),
                static fn (int $v): bool => $v > 0
            )));

            if ($id === null || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !in_array($orderStatus, $allowedStatuses, true) || $customerId === '') {
                throw new InvalidArgumentException('اطلاعات ویرایش سفارش معتبر نیست.');
            }
            if ($selectedProducts === []) {
                throw new InvalidArgumentException('سفارش باید حداقل شامل یک محصول باشد.');
            }

            $db->beginTransaction();
            try {
                $db->executeProcedure('EditOrder', 'isss', [$id, $date, $orderStatus, $customerId]);
                $db->executeStatement('DELETE FROM `include` WHERE `orid` = ?', 'i', [$id]);

                foreach ($selectedProducts as $productId) {
                    $db->executeProcedure('AddProductToInclude', 'ii', [$id, $productId]);
                }

                $db->commit();
                setFlash('success', 'اطلاعات سفارش با موفقیت ویرایش شد.');
            } catch (Throwable $inner) {
                $db->rollback();
                throw $inner;
            }
        } elseif ($action === 'delete_order') {
            $id = postPositiveInt('id');
            if ($id === null) {
                throw new InvalidArgumentException('شناسه سفارش نامعتبر است.');
            }

            $db->beginTransaction();
            try {
                $db->executeProcedure('DeleteIncludeByOrderId', 'i', [$id]);
                $db->executeProcedure('DeleteOrderById', 'i', [$id]);
                $db->commit();
                setFlash('success', 'سفارش با موفقیت حذف شد.');
            } catch (Throwable $inner) {
                $db->rollback();
                throw $inner;
            }
        }
    } catch (InvalidArgumentException $e) {
        setFlash('error', $e->getMessage());
    } catch (Throwable $e) {
        setFlash('error', formatDbError($e, 'خطا در انجام عملیات سفارش رخ داد.'));
    }

    redirectTo('pages/order.php');
}

$customers = $db->callProcedure('GetCustomers');
$products = $db->callProcedure('GetProduct');
$orders = $db->callProcedure('GetOrdersWithDetails');
$db->close();

function orderStatusBadgeClass(string $status): string
{
    return match ($status) {
        'موفق' => 'badge-success',
        'ناموفق' => 'badge-danger',
        default => 'badge-warning',
    };
}

renderPageHeader('مدیریت سفارشات', 'order');
?>

<div class="page-header">
    <h1><i class="fas fa-shopping-cart"></i> مدیریت سفارشات</h1>
    <span class="record-badge"><?php echo count($orders); ?> سفارش ثبت‌شده</span>
</div>

<section class="form-card">
    <form method="POST" action="">
        <?php echo csrfField(); ?>
        <input type="hidden" name="action" value="add_order">
        <div class="form-grid">
            <div class="form-group">
                <label for="order-date">تاریخ سفارش</label>
                <input type="date" id="order-date" name="date" value="<?php echo e(date('Y-m-d')); ?>" required>
            </div>
            <div class="form-group">
                <label for="order-status">وضعیت</label>
                <select id="order-status" name="status" required>
                    <option value="" disabled selected>انتخاب وضعیت</option>
                    <option value="موفق">موفق</option>
                    <option value="ناموفق">ناموفق</option>
                    <option value="نامعلوم">نامعلوم</option>
                </select>
            </div>
            <div class="form-group">
                <label for="order-customer">مشتری</label>
                <select id="order-customer" name="customer_id" required>
                    <option value="" disabled selected>انتخاب مشتری</option>
                    <?php foreach ($customers as $customer): ?>
                        <option value="<?php echo e($customer['cu_ID']); ?>">
                            <?php echo e($customer['first_name'] . ' ' . $customer['last_name'] . ' (' . $customer['cu_ID'] . ') - ' . $customer['type']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group full-width">
                <label>انتخاب محصولات سفارش</label>
                <?php if (count($products) > 0): ?>
                    <div class="checkbox-grid">
                        <?php foreach ($products as $product): ?>
                            <label class="checkbox-item">
                                <input type="checkbox" name="products[]" value="<?php echo e($product['PRO_ID']); ?>">
                                <span><?php echo e($product['product_name'] . ' (' . number_format((int) $product['price']) . ' تومان)'); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="small-muted">ابتدا در بخش محصولات حداقل یک محصول ثبت کنید.</div>
                <?php endif; ?>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-plus"></i> ثبت سفارش
            </button>
        </div>
    </form>
</section>

<h2 class="section-title">فهرست سفارشات</h2>
<?php if (count($orders) > 0): ?>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>شناسه</th>
                    <th>تاریخ</th>
                    <th>وضعیت</th>
                    <th>مشتری</th>
                    <th>محصولات</th>
                    <th>مبلغ کل</th>
                    <th>عملیات</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <td><?php echo e($order['OR_ID']); ?></td>
                        <td><?php echo e($order['Date']); ?></td>
                        <td>
                            <span class="badge <?php echo e(orderStatusBadgeClass((string) $order['Status'])); ?>">
                                <?php echo e($order['Status']); ?>
                            </span>
                        </td>
                        <td>
                            <strong><?php echo e($order['customer_name']); ?></strong>
                            <div class="small-muted"><?php echo e($order['cu_ID'] . ' — ' . $order['type']); ?></div>
                        </td>
                        <td><?php echo e($order['product_names'] ?: '—'); ?></td>
                        <td><strong><?php echo e(number_format((int) ($order['total_price'] ?? 0))); ?> تومان</strong></td>
                        <td>
                            <div class="action-group">
                                <button
                                    type="button"
                                    class="icon-btn edit-btn"
                                    title="ویرایش"
                                    data-edit-record="<?php echo jsonAttr($order); ?>"
                                >
                                    <i class="fas fa-edit"></i>
                                </button>
                                <form method="POST" action="" class="inline-form" onsubmit="return confirm('آیا از حذف این سفارش مطمئن هستید؟');">
                                    <?php echo csrfField(); ?>
                                    <input type="hidden" name="action" value="delete_order">
                                    <input type="hidden" name="id" value="<?php echo e($order['OR_ID']); ?>">
                                    <button type="submit" class="icon-btn delete-btn" title="حذف">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <div class="empty-state">هیچ سفارشی ثبت نشده است.</div>
<?php endif; ?>

<div class="modal" id="edit-modal" role="dialog" aria-modal="true" aria-labelledby="edit-modal-title">
    <div class="modal-header">
        <h2 id="edit-modal-title">ویرایش سفارش</h2>
        <button type="button" class="modal-close" onclick="closeEditModal()" aria-label="بستن">&times;</button>
    </div>
    <form method="POST" action="">
        <?php echo csrfField(); ?>
        <input type="hidden" name="action" value="edit_order">
        <input type="hidden" name="id" id="edit-id">
        <div class="form-grid">
            <div class="form-group">
                <label for="edit-date">تاریخ سفارش</label>
                <input type="date" name="date" id="edit-date" required>
            </div>
            <div class="form-group">
                <label for="edit-status">وضعیت</label>
                <select name="status" id="edit-status" required>
                    <option value="" disabled>انتخاب وضعیت</option>
                    <option value="موفق">موفق</option>
                    <option value="ناموفق">ناموفق</option>
                    <option value="نامعلوم">نامعلوم</option>
                </select>
            </div>
            <div class="form-group full-width">
                <label for="edit-customer_id">مشتری</label>
                <select name="customer_id" id="edit-customer_id" required>
                    <option value="" disabled>انتخاب مشتری</option>
                    <?php foreach ($customers as $customer): ?>
                        <option value="<?php echo e($customer['cu_ID']); ?>">
                            <?php echo e($customer['first_name'] . ' ' . $customer['last_name'] . ' (' . $customer['cu_ID'] . ') - ' . $customer['type']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group full-width">
                <label>محصولات سفارش</label>
                <div class="checkbox-grid">
                    <?php foreach ($products as $product): ?>
                        <label class="checkbox-item">
                            <input type="checkbox" class="edit-product" name="products[]" value="<?php echo e($product['PRO_ID']); ?>">
                            <span><?php echo e($product['product_name'] . ' (' . number_format((int) $product['price']) . ' تومان)'); ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">ذخیره تغییرات</button>
            <button type="button" class="btn btn-secondary" onclick="closeEditModal()">انصراف</button>
        </div>
    </form>
</div>

<script>
    window.populateEditModal = function (order) {
        document.getElementById('edit-id').value = order.OR_ID;
        document.getElementById('edit-date').value = order.Date;
        document.getElementById('edit-status').value = order.Status;
        document.getElementById('edit-customer_id').value = String(order.custmerid_foren ?? order.cu_ID ?? '');

        const selectedIds = String(order.product_ids || '')
            .split(',')
            .map((id) => id.trim())
            .filter(Boolean);

        document.querySelectorAll('.edit-product').forEach((checkbox) => {
            checkbox.checked = selectedIds.includes(String(checkbox.value));
        });
    };
</script>

<?php renderPageFooter(); ?>
