<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

$db = createDatabaseOrDie($config);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verifyCsrf()) {
        setFlash('error', 'نشست امنیتی منقضی شده است. لطفاً دوباره تلاش کنید.');
        redirectTo('pages/warehouse.php');
    }

    $action = postString('action');

    try {
        if ($action === 'add_warehouse') {
            $name = postString('name');
            $capacity = postPositiveInt('capacity');
            $location = postString('location');
            if ($name === '' || $capacity === null || $location === '') {
                throw new InvalidArgumentException('لطفاً نام، ظرفیت معتبر (بزرگتر از صفر) و موقعیت انبار را وارد کنید.');
            }
            $db->executeProcedure('AddWarehouse', 'sis', [$name, $capacity, $location]);
            setFlash('success', 'اطلاعات انبار با موفقیت ثبت شد.');
        } elseif ($action === 'edit_warehouse') {
            $id = postPositiveInt('id');
            $name = postString('name');
            $capacity = postPositiveInt('capacity');
            $location = postString('location');
            if ($id === null || $name === '' || $capacity === null || $location === '') {
                throw new InvalidArgumentException('اطلاعات ویرایش انبار معتبر نیست.');
            }
            $db->executeProcedure('EditWarehouse', 'isis', [$id, $name, $capacity, $location]);
            setFlash('success', 'اطلاعات انبار با موفقیت ویرایش شد.');
        } elseif ($action === 'delete_warehouse') {
            $id = postPositiveInt('id');
            if ($id === null) {
                throw new InvalidArgumentException('شناسه انبار نامعتبر است.');
            }
            $db->executeProcedure('DeleteWarehouse', 'i', [$id]);
            setFlash('success', 'انبار با موفقیت حذف شد.');
        }
    } catch (InvalidArgumentException $e) {
        setFlash('error', $e->getMessage());
    } catch (Throwable $e) {
        setFlash('error', formatDbError($e, 'خطا در انجام عملیات انبار رخ داد.'));
    }

    redirectTo('pages/warehouse.php');
}

$warehouses = $db->callProcedure('GetWarehouses');
$db->close();

renderPageHeader('مدیریت انبارها', 'warehouse');
?>

<div class="page-header">
    <h1><i class="fas fa-warehouse"></i> مدیریت انبارها</h1>
    <span class="record-badge"><?php echo count($warehouses); ?> انبار فعال</span>
</div>

<section class="form-card">
    <form method="POST" action="">
        <?php echo csrfField(); ?>
        <input type="hidden" name="action" value="add_warehouse">
        <div class="form-grid">
            <div class="form-group">
                <label for="wh-name">نام انبار</label>
                <input type="text" id="wh-name" name="name" maxlength="45" placeholder="مثلاً: انبار مرکزی" required>
            </div>
            <div class="form-group">
                <label for="wh-capacity">ظرفیت</label>
                <input type="number" id="wh-capacity" name="capacity" min="1" placeholder="مثلاً: 1500" required>
            </div>
            <div class="form-group">
                <label for="wh-location">موقعیت</label>
                <input type="text" id="wh-location" name="location" maxlength="45" placeholder="مثلاً: منطقه صنعتی غرب" required>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-plus"></i> ثبت انبار
            </button>
        </div>
    </form>
</section>

<h2 class="section-title">فهرست انبارها</h2>
<?php if (count($warehouses) > 0): ?>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>شناسه</th>
                    <th>نام انبار</th>
                    <th>ظرفیت</th>
                    <th>موقعیت</th>
                    <th>عملیات</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($warehouses as $warehouse): ?>
                    <tr>
                        <td><?php echo e($warehouse['WARE_ID']); ?></td>
                        <td><strong><?php echo e($warehouse['name']); ?></strong></td>
                        <td><?php echo e(number_format((int) $warehouse['capacity'])); ?></td>
                        <td><?php echo e($warehouse['location']); ?></td>
                        <td>
                            <div class="action-group">
                                <button
                                    type="button"
                                    class="icon-btn edit-btn"
                                    title="ویرایش"
                                    data-edit-record="<?php echo jsonAttr($warehouse); ?>"
                                >
                                    <i class="fas fa-edit"></i>
                                </button>
                                <form method="POST" action="" class="inline-form" onsubmit="return confirm('آیا از حذف این انبار مطمئن هستید؟');">
                                    <?php echo csrfField(); ?>
                                    <input type="hidden" name="action" value="delete_warehouse">
                                    <input type="hidden" name="id" value="<?php echo e($warehouse['WARE_ID']); ?>">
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
    <div class="empty-state">هیچ انباری ثبت نشده است.</div>
<?php endif; ?>

<div class="modal" id="edit-modal" role="dialog" aria-modal="true" aria-labelledby="edit-modal-title">
    <div class="modal-header">
        <h2 id="edit-modal-title">ویرایش انبار</h2>
        <button type="button" class="modal-close" onclick="closeEditModal()" aria-label="بستن">&times;</button>
    </div>
    <form method="POST" action="">
        <?php echo csrfField(); ?>
        <input type="hidden" name="action" value="edit_warehouse">
        <input type="hidden" name="id" id="edit-id">
        <div class="form-grid">
            <div class="form-group">
                <label for="edit-name">نام انبار</label>
                <input type="text" name="name" id="edit-name" maxlength="45" required>
            </div>
            <div class="form-group">
                <label for="edit-capacity">ظرفیت</label>
                <input type="number" name="capacity" id="edit-capacity" min="1" required>
            </div>
            <div class="form-group full-width">
                <label for="edit-location">موقعیت</label>
                <input type="text" name="location" id="edit-location" maxlength="45" required>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">ذخیره تغییرات</button>
            <button type="button" class="btn btn-secondary" onclick="closeEditModal()">انصراف</button>
        </div>
    </form>
</div>

<script>
    window.populateEditModal = function (warehouse) {
        document.getElementById('edit-id').value = warehouse.WARE_ID;
        document.getElementById('edit-name').value = warehouse.name;
        document.getElementById('edit-capacity').value = warehouse.capacity;
        document.getElementById('edit-location').value = warehouse.location;
    };
</script>

<?php renderPageFooter(); ?>
