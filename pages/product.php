<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

$db = createDatabaseOrDie($config);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verifyCsrf()) {
        setFlash('error', 'نشست امنیتی منقضی شده است. لطفاً دوباره تلاش کنید.');
        redirectTo('pages/product.php');
    }

    $action = postString('action');

    try {
        if ($action === 'add_product') {
            $name = postString('name');
            $price = postNonNegativeInt('price');
            $categoryId = postPositiveInt('category_id');
            $warehouseId = postPositiveInt('warehouse_id');

            if ($name === '' || $price === null || $categoryId === null || $warehouseId === null) {
                throw new InvalidArgumentException('لطفاً تمام مشخصات محصول را به‌صورت معتبر وارد کنید.');
            }
            $db->executeProcedure('AddProduct', 'sdii', [$name, (float) $price, $categoryId, $warehouseId]);
            setFlash('success', 'اطلاعات محصول با موفقیت ثبت شد.');
        } elseif ($action === 'edit_product') {
            $id = postPositiveInt('id');
            $name = postString('name');
            $price = postNonNegativeInt('price');
            $categoryId = postPositiveInt('category_id');
            $warehouseId = postPositiveInt('warehouse_id');

            if ($id === null || $name === '' || $price === null || $categoryId === null || $warehouseId === null) {
                throw new InvalidArgumentException('اطلاعات ویرایش محصول معتبر نیست.');
            }
            $db->executeProcedure('EditProduct', 'isdii', [$id, $name, (float) $price, $categoryId, $warehouseId]);
            setFlash('success', 'اطلاعات محصول با موفقیت ویرایش شد.');
        } elseif ($action === 'delete_product') {
            $id = postPositiveInt('id');
            if ($id === null) {
                throw new InvalidArgumentException('شناسه محصول نامعتبر است.');
            }
            $db->executeProcedure('DeleteProduct', 'i', [$id]);
            setFlash('success', 'محصول با موفقیت حذف شد.');
        }
    } catch (InvalidArgumentException $e) {
        setFlash('error', $e->getMessage());
    } catch (Throwable $e) {
        setFlash('error', formatDbError($e, 'خطا در انجام عملیات محصول رخ داد.'));
    }

    redirectTo('pages/product.php');
}

$categories = $db->callProcedure('GetCategories');
$warehouses = $db->callProcedure('GetWarehouses');
$products = $db->callProcedure('GetProduct');
$db->close();

renderPageHeader('مدیریت محصولات', 'product');
?>

<div class="page-header">
    <h1><i class="fas fa-box-open"></i> مدیریت محصولات</h1>
    <span class="record-badge"><?php echo count($products); ?> محصول ثبت‌شده</span>
</div>

<section class="form-card">
    <form method="POST" action="">
        <?php echo csrfField(); ?>
        <input type="hidden" name="action" value="add_product">
        <div class="form-grid">
            <div class="form-group">
                <label for="prod-name">نام محصول</label>
                <input type="text" id="prod-name" name="name" maxlength="45" placeholder="مثلاً: لامپ LED کم‌مصرف" required>
            </div>
            <div class="form-group">
                <label for="prod-price">قیمت (تومان)</label>
                <input type="number" id="prod-price" name="price" min="0" placeholder="مثلاً: 250000" required>
            </div>
            <div class="form-group">
                <label for="prod-cat">دسته‌بندی</label>
                <select id="prod-cat" name="category_id" required>
                    <option value="" disabled selected>انتخاب دسته‌بندی</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo e($category['CAT_ID']); ?>">
                            <?php echo e($category['name'] . ' - ' . $category['comment']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="prod-wh">انبار محل نگهداری</label>
                <select id="prod-wh" name="warehouse_id" required>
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
                <i class="fas fa-plus"></i> ثبت محصول
            </button>
        </div>
    </form>
</section>

<h2 class="section-title">فهرست محصولات</h2>
<?php if (count($products) > 0): ?>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>شناسه</th>
                    <th>نام محصول</th>
                    <th>قیمت</th>
                    <th>دسته‌بندی</th>
                    <th>توضیحات دسته</th>
                    <th>انبار</th>
                    <th>ظرفیت انبار</th>
                    <th>موقعیت انبار</th>
                    <th>عملیات</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $product): ?>
                    <tr>
                        <td><?php echo e($product['PRO_ID']); ?></td>
                        <td><strong><?php echo e($product['product_name']); ?></strong></td>
                        <td><?php echo e(number_format((int) $product['price'])); ?> تومان</td>
                        <td><?php echo e($product['category_name']); ?></td>
                        <td><?php echo e($product['category_comment']); ?></td>
                        <td><?php echo e($product['warehouse_name']); ?></td>
                        <td><?php echo e(number_format((int) $product['warehouse_capacity'])); ?></td>
                        <td><?php echo e($product['warehouse_location']); ?></td>
                        <td>
                            <div class="action-group">
                                <button
                                    type="button"
                                    class="icon-btn edit-btn"
                                    title="ویرایش"
                                    data-edit-record="<?php echo jsonAttr($product); ?>"
                                >
                                    <i class="fas fa-edit"></i>
                                </button>
                                <form method="POST" action="" class="inline-form" onsubmit="return confirm('آیا از حذف این محصول مطمئن هستید؟');">
                                    <?php echo csrfField(); ?>
                                    <input type="hidden" name="action" value="delete_product">
                                    <input type="hidden" name="id" value="<?php echo e($product['PRO_ID']); ?>">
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
    <div class="empty-state">هیچ محصولی ثبت نشده است.</div>
<?php endif; ?>

<div class="modal" id="edit-modal" role="dialog" aria-modal="true" aria-labelledby="edit-modal-title">
    <div class="modal-header">
        <h2 id="edit-modal-title">ویرایش محصول</h2>
        <button type="button" class="modal-close" onclick="closeEditModal()" aria-label="بستن">&times;</button>
    </div>
    <form method="POST" action="">
        <?php echo csrfField(); ?>
        <input type="hidden" name="action" value="edit_product">
        <input type="hidden" name="id" id="edit-id">
        <div class="form-grid">
            <div class="form-group">
                <label for="edit-name">نام محصول</label>
                <input type="text" name="name" id="edit-name" maxlength="45" required>
            </div>
            <div class="form-group">
                <label for="edit-price">قیمت (تومان)</label>
                <input type="number" name="price" id="edit-price" min="0" required>
            </div>
            <div class="form-group">
                <label for="edit-category-id">دسته‌بندی</label>
                <select name="category_id" id="edit-category-id" required>
                    <option value="" disabled>انتخاب دسته‌بندی</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo e($category['CAT_ID']); ?>">
                            <?php echo e($category['name'] . ' - ' . $category['comment']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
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
    window.populateEditModal = function (product) {
        document.getElementById('edit-id').value = product.PRO_ID;
        document.getElementById('edit-name').value = product.product_name;
        document.getElementById('edit-price').value = product.price;
        document.getElementById('edit-category-id').value = String(product.category_id ?? '');
        document.getElementById('edit-warehouse-id').value = String(product.warehouse_id ?? '');
    };
</script>

<?php renderPageFooter(); ?>
