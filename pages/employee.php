<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

$db = createDatabaseOrDie($config);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verifyCsrf()) {
        setFlash('error', 'نشست امنیتی منقضی شده است. لطفاً دوباره تلاش کنید.');
        redirectTo('pages/employee.php');
    }

    $action = postString('action');

    try {
        if ($action === 'add_employee') {
            $id = postString('id');
            $position = postString('position');
            $salary = postNonNegativeInt('salary');
            $warehouseId = postPositiveInt('warehouse_id');

            if (!preg_match('/^\d{10}$/', $id) || $position === '' || $salary === null || $warehouseId === null) {
                throw new InvalidArgumentException('لطفاً تمام مشخصات کارمند را به‌صورت معتبر وارد کنید.');
            }
            $db->executeProcedure('AddEmployee', 'ssdi', [$id, $position, (float) $salary, $warehouseId]);
            setFlash('success', 'اطلاعات کارمند با موفقیت ثبت شد.');
        } elseif ($action === 'edit_employee') {
            $id = postString('id');
            $position = postString('position');
            $salary = postNonNegativeInt('salary');
            $warehouseId = postPositiveInt('warehouse_id');

            if (!preg_match('/^\d{10}$/', $id) || $position === '' || $salary === null || $warehouseId === null) {
                throw new InvalidArgumentException('اطلاعات ویرایش کارمند معتبر نیست.');
            }
            $db->executeProcedure('EditEmployee', 'ssdi', [$id, $position, (float) $salary, $warehouseId]);
            setFlash('success', 'اطلاعات کارمند با موفقیت ویرایش شد.');
        } elseif ($action === 'delete_employee') {
            $id = postString('id');
            if (!preg_match('/^\d{10}$/', $id)) {
                throw new InvalidArgumentException('کد ملی کارمند نامعتبر است.');
            }
            $db->executeProcedure('DeleteEmploye', 's', [$id]);
            setFlash('success', 'کارمند با موفقیت حذف شد.');
        }
    } catch (InvalidArgumentException $e) {
        setFlash('error', $e->getMessage());
    } catch (Throwable $e) {
        setFlash('error', formatDbError($e, 'خطا در انجام عملیات کارمند رخ داد.'));
    }

    redirectTo('pages/employee.php');
}

$employees = $db->callProcedure('GetEmployees');
$persons = $db->callProcedure('GetPerson');
$warehouses = $db->callProcedure('GetWarehouses');
$db->close();

renderPageHeader('مدیریت کارمندان', 'employee');
?>

<div class="page-header">
    <h1><i class="fas fa-id-badge"></i> مدیریت کارمندان</h1>
    <span class="record-badge"><?php echo count($employees); ?> کارمند ثبت‌شده</span>
</div>

<section class="form-card">
    <form method="POST" action="">
        <?php echo csrfField(); ?>
        <input type="hidden" name="action" value="add_employee">
        <div class="form-grid">
            <div class="form-group">
                <label for="emp-person">انتخاب شخص</label>
                <select id="emp-person" name="id" required>
                    <option value="" disabled selected>انتخاب شخص</option>
                    <?php foreach ($persons as $person): ?>
                        <option value="<?php echo e($person['person_id']); ?>">
                            <?php echo e($person['first_name'] . ' ' . $person['last_name'] . ' (کدملی: ' . $person['person_id'] . ' | تلفن: ' . $person['phone'] . ')'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="emp-position">سمت شغلی</label>
                <input type="text" id="emp-position" name="position" maxlength="45" placeholder="مثلاً: مدیر انبار" required>
            </div>
            <div class="form-group">
                <label for="emp-salary">حقوق (تومان)</label>
                <input type="number" id="emp-salary" name="salary" min="0" placeholder="مثلاً: 25000000" required>
            </div>
            <div class="form-group">
                <label for="emp-wh">انبار محل خدمت</label>
                <select id="emp-wh" name="warehouse_id" required>
                    <option value="" disabled selected>انتخاب انبار</option>
                    <?php foreach ($warehouses as $warehouse): ?>
                        <option value="<?php echo e($warehouse['WARE_ID']); ?>">
                            <?php echo e($warehouse['name'] . ' - ' . $warehouse['location'] . ' (ظرفیت: ' . $warehouse['capacity'] . ')'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-plus"></i> ثبت کارمند
            </button>
        </div>
    </form>
</section>

<h2 class="section-title">فهرست کارمندان</h2>
<?php if (count($employees) > 0): ?>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>کد ملی</th>
                    <th>نام و نام خانوادگی</th>
                    <th>سمت</th>
                    <th>حقوق</th>
                    <th>نام انبار</th>
                    <th>ظرفیت انبار</th>
                    <th>موقعیت انبار</th>
                    <th>عملیات</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($employees as $employee): ?>
                    <tr>
                        <td><?php echo e($employee['EMP_ID']); ?></td>
                        <td><strong><?php echo e($employee['first_name'] . ' ' . $employee['last_name'] . ' (' . $employee['gender'] . ')'); ?></strong></td>
                        <td><?php echo e($employee['position']); ?></td>
                        <td><?php echo e(number_format((int) $employee['salary'])); ?> تومان</td>
                        <td><?php echo e($employee['warehouse_name']); ?></td>
                        <td><?php echo e(number_format((int) $employee['capacity'])); ?></td>
                        <td><?php echo e($employee['location']); ?></td>
                        <td>
                            <div class="action-group">
                                <button
                                    type="button"
                                    class="icon-btn edit-btn"
                                    title="ویرایش"
                                    data-edit-record="<?php echo jsonAttr($employee); ?>"
                                >
                                    <i class="fas fa-edit"></i>
                                </button>
                                <form method="POST" action="" class="inline-form" onsubmit="return confirm('آیا از حذف این کارمند مطمئن هستید؟');">
                                    <?php echo csrfField(); ?>
                                    <input type="hidden" name="action" value="delete_employee">
                                    <input type="hidden" name="id" value="<?php echo e($employee['EMP_ID']); ?>">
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
    <div class="empty-state">هیچ کارمندی ثبت نشده است.</div>
<?php endif; ?>

<div class="modal" id="edit-modal" role="dialog" aria-modal="true" aria-labelledby="edit-modal-title">
    <div class="modal-header">
        <h2 id="edit-modal-title">ویرایش کارمند</h2>
        <button type="button" class="modal-close" onclick="closeEditModal()" aria-label="بستن">&times;</button>
    </div>
    <form method="POST" action="">
        <?php echo csrfField(); ?>
        <input type="hidden" name="action" value="edit_employee">
        <div class="form-grid">
            <div class="form-group">
                <label for="edit-id">کد ملی</label>
                <input type="text" name="id" id="edit-id" readonly>
            </div>
            <div class="form-group">
                <label for="edit-position">سمت</label>
                <input type="text" name="position" id="edit-position" maxlength="45" required>
            </div>
            <div class="form-group">
                <label for="edit-salary">حقوق (تومان)</label>
                <input type="number" name="salary" id="edit-salary" min="0" required>
            </div>
            <div class="form-group">
                <label for="edit-warehouse-id">انبار</label>
                <select name="warehouse_id" id="edit-warehouse-id" required>
                    <option value="" disabled>انتخاب انبار</option>
                    <?php foreach ($warehouses as $warehouse): ?>
                        <option value="<?php echo e($warehouse['WARE_ID']); ?>">
                            <?php echo e($warehouse['name'] . ' - ' . $warehouse['location'] . ' (ظرفیت: ' . $warehouse['capacity'] . ')'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">ذخیره تغییرات</button>
            <button type="button" class="btn btn-secondary" onclick="closeEditModal()">انصراف</button>
        </div>
    </form>
</div>

<script>
    window.populateEditModal = function (employee) {
        document.getElementById('edit-id').value = employee.EMP_ID;
        document.getElementById('edit-position').value = employee.position;
        document.getElementById('edit-salary').value = employee.salary;
        document.getElementById('edit-warehouse-id').value = String(employee.warehouse_foren ?? '');
    };
</script>

<?php renderPageFooter(); ?>
