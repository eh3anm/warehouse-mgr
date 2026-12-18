<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

$db = createDatabaseOrDie($config);

$allowedTypes = ['ساده', 'سطح برنز', 'سطح نقره ای', 'سطح طلایی', 'vip'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verifyCsrf()) {
        setFlash('error', 'نشست امنیتی منقضی شده است. لطفاً دوباره تلاش کنید.');
        redirectTo('pages/customer.php');
    }

    $action = postString('action');

    try {
        if ($action === 'add_customer') {
            $id = postString('id');
            $address = postString('address');
            $type = postString('type');

            if (!preg_match('/^\d{10}$/', $id) || $address === '' || !in_array($type, $allowedTypes, true)) {
                throw new InvalidArgumentException('لطفاً شخص، آدرس و سطح مشتری معتبر را وارد کنید.');
            }
            $db->executeProcedure('AddCustomer', 'sss', [$id, $address, $type]);
            setFlash('success', 'اطلاعات مشتری با موفقیت ثبت شد.');
        } elseif ($action === 'edit_customer') {
            $id = postString('id');
            $address = postString('address');
            $type = postString('type');

            if (!preg_match('/^\d{10}$/', $id) || $address === '' || !in_array($type, $allowedTypes, true)) {
                throw new InvalidArgumentException('اطلاعات ویرایش مشتری معتبر نیست.');
            }
            $db->executeProcedure('EditCustomer', 'sss', [$id, $address, $type]);
            setFlash('success', 'اطلاعات مشتری با موفقیت ویرایش شد.');
        } elseif ($action === 'delete_customer') {
            $id = postString('id');
            if (!preg_match('/^\d{10}$/', $id)) {
                throw new InvalidArgumentException('کد ملی مشتری نامعتبر است.');
            }
            $db->executeProcedure('DeleteCustomerp', 's', [$id]);
            setFlash('success', 'مشتری با موفقیت حذف شد.');
        }
    } catch (InvalidArgumentException $e) {
        setFlash('error', $e->getMessage());
    } catch (Throwable $e) {
        setFlash('error', formatDbError($e, 'خطا در انجام عملیات مشتری رخ داد.'));
    }

    redirectTo('pages/customer.php');
}

$customers = $db->callProcedure('GetCustomers');
$persons = $db->callProcedure('GetPerson');
$db->close();

renderPageHeader('مدیریت مشتریان', 'customer');
?>

<div class="page-header">
    <h1><i class="fas fa-user-tie"></i> مدیریت مشتریان</h1>
    <span class="record-badge"><?php echo count($customers); ?> مشتری ثبت‌شده</span>
</div>

<section class="form-card">
    <form method="POST" action="">
        <?php echo csrfField(); ?>
        <input type="hidden" name="action" value="add_customer">
        <div class="form-grid">
            <div class="form-group">
                <label for="cus-person">انتخاب شخص</label>
                <select id="cus-person" name="id" required>
                    <option value="" disabled selected>انتخاب شخص</option>
                    <?php foreach ($persons as $person): ?>
                        <option value="<?php echo e($person['person_id']); ?>">
                            <?php echo e($person['first_name'] . ' ' . $person['last_name'] . ' (کدملی: ' . $person['person_id'] . ' | تلفن: ' . $person['phone'] . ')'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="cus-type">سطح مشتری</label>
                <select id="cus-type" name="type" required>
                    <option value="" disabled selected>انتخاب سطح مشتری</option>
                    <option value="ساده">ساده</option>
                    <option value="سطح برنز">سطح برنز</option>
                    <option value="سطح نقره ای">سطح نقره ای</option>
                    <option value="سطح طلایی">سطح طلایی</option>
                    <option value="vip">vip</option>
                </select>
            </div>
            <div class="form-group full-width">
                <label for="cus-address">آدرس</label>
                <textarea id="cus-address" name="address" maxlength="255" rows="3" placeholder="آدرس کامل پستی مشتری..." required></textarea>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-plus"></i> ثبت مشتری
            </button>
        </div>
    </form>
</section>

<h2 class="section-title">فهرست مشتریان</h2>
<?php if (count($customers) > 0): ?>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>کد ملی</th>
                    <th>نام و نام خانوادگی</th>
                    <th>آدرس</th>
                    <th>سطح مشتری</th>
                    <th>عملیات</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($customers as $customer): ?>
                    <tr>
                        <td><?php echo e($customer['cu_ID']); ?></td>
                        <td><strong><?php echo e($customer['first_name'] . ' ' . $customer['last_name'] . ' (' . $customer['gender'] . ')'); ?></strong></td>
                        <td><?php echo e($customer['address']); ?></td>
                        <td><span class="badge badge-neutral"><?php echo e($customer['type']); ?></span></td>
                        <td>
                            <div class="action-group">
                                <button
                                    type="button"
                                    class="icon-btn edit-btn"
                                    title="ویرایش"
                                    data-edit-record="<?php echo jsonAttr($customer); ?>"
                                >
                                    <i class="fas fa-edit"></i>
                                </button>
                                <form method="POST" action="" class="inline-form" onsubmit="return confirm('آیا از حذف این مشتری مطمئن هستید؟');">
                                    <?php echo csrfField(); ?>
                                    <input type="hidden" name="action" value="delete_customer">
                                    <input type="hidden" name="id" value="<?php echo e($customer['cu_ID']); ?>">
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
    <div class="empty-state">هیچ مشتری‌ای ثبت نشده است.</div>
<?php endif; ?>

<div class="modal" id="edit-modal" role="dialog" aria-modal="true" aria-labelledby="edit-modal-title">
    <div class="modal-header">
        <h2 id="edit-modal-title">ویرایش مشتری</h2>
        <button type="button" class="modal-close" onclick="closeEditModal()" aria-label="بستن">&times;</button>
    </div>
    <form method="POST" action="">
        <?php echo csrfField(); ?>
        <input type="hidden" name="action" value="edit_customer">
        <div class="form-grid">
            <div class="form-group">
                <label for="edit-id">کد ملی</label>
                <input type="text" name="id" id="edit-id" readonly>
            </div>
            <div class="form-group">
                <label for="edit-type">سطح مشتری</label>
                <select name="type" id="edit-type" required>
                    <option value="" disabled>انتخاب سطح مشتری</option>
                    <option value="ساده">ساده</option>
                    <option value="سطح برنز">سطح برنز</option>
                    <option value="سطح نقره ای">سطح نقره ای</option>
                    <option value="سطح طلایی">سطح طلایی</option>
                    <option value="vip">vip</option>
                </select>
            </div>
            <div class="form-group full-width">
                <label for="edit-address">آدرس</label>
                <textarea id="edit-address" name="address" maxlength="255" rows="3" required></textarea>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">ذخیره تغییرات</button>
            <button type="button" class="btn btn-secondary" onclick="closeEditModal()">انصراف</button>
        </div>
    </form>
</div>

<script>
    window.populateEditModal = function (customer) {
        document.getElementById('edit-id').value = customer.cu_ID;
        document.getElementById('edit-address').value = customer.address;
        document.getElementById('edit-type').value = customer.type;
    };
</script>

<?php renderPageFooter(); ?>
