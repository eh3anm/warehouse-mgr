<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

$db = createDatabaseOrDie($config);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verifyCsrf()) {
        setFlash('error', 'نشست امنیتی منقضی شده است. لطفاً دوباره تلاش کنید.');
        redirectTo('pages/category.php');
    }

    $action = postString('action');

    try {
        if ($action === 'add_category') {
            $name = postString('name');
            $comment = postString('comment');
            if ($name === '' || $comment === '') {
                throw new InvalidArgumentException('لطفاً نام و توضیحات دسته‌بندی را وارد کنید.');
            }
            $db->executeProcedure('AddCategory', 'ss', [$name, $comment]);
            setFlash('success', 'دسته‌بندی جدید با موفقیت ثبت شد.');
        } elseif ($action === 'edit_category') {
            $id = postPositiveInt('id');
            $name = postString('name');
            $comment = postString('comment');
            if ($id === null || $name === '' || $comment === '') {
                throw new InvalidArgumentException('اطلاعات ویرایش دسته‌بندی معتبر نیست.');
            }
            $db->executeProcedure('EditCategory', 'iss', [$id, $name, $comment]);
            setFlash('success', 'اطلاعات دسته‌بندی با موفقیت ویرایش شد.');
        } elseif ($action === 'delete_category') {
            $id = postPositiveInt('id');
            if ($id === null) {
                throw new InvalidArgumentException('شناسه دسته‌بندی نامعتبر است.');
            }
            $db->executeProcedure('DeleteCategory', 'i', [$id]);
            setFlash('success', 'دسته‌بندی با موفقیت حذف شد.');
        }
    } catch (InvalidArgumentException $e) {
        setFlash('error', $e->getMessage());
    } catch (Throwable $e) {
        setFlash('error', formatDbError($e, 'خطا در ثبت تغییرات دسته‌بندی رخ داد.'));
    }

    redirectTo('pages/category.php');
}

$categories = $db->callProcedure('GetCategories');
$db->close();

renderPageHeader('مدیریت دسته‌بندی‌ها', 'category');
?>

<div class="page-header">
    <h1><i class="fas fa-tags"></i> مدیریت دسته‌بندی‌ها</h1>
    <span class="record-badge"><?php echo count($categories); ?> دسته‌بندی ثبت‌شده</span>
</div>

<section class="form-card">
    <form method="POST" action="">
        <?php echo csrfField(); ?>
        <input type="hidden" name="action" value="add_category">
        <div class="form-grid">
            <div class="form-group">
                <label for="cat-name">نام دسته‌بندی</label>
                <input type="text" id="cat-name" name="name" maxlength="45" placeholder="مثلاً: لوازم الکترونیکی" required>
            </div>
            <div class="form-group full-width">
                <label for="cat-comment">توضیحات</label>
                <textarea id="cat-comment" name="comment" maxlength="150" rows="3" placeholder="توضیح مختصر درباره محصولات این دسته‌بندی..." required></textarea>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-plus"></i> ثبت دسته‌بندی
            </button>
        </div>
    </form>
</section>

<h2 class="section-title">فهرست دسته‌بندی‌ها</h2>
<?php if (count($categories) > 0): ?>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>شناسه</th>
                    <th>نام دسته‌بندی</th>
                    <th>توضیحات</th>
                    <th>عملیات</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $category): ?>
                    <tr>
                        <td><?php echo e($category['CAT_ID']); ?></td>
                        <td><strong><?php echo e($category['name']); ?></strong></td>
                        <td><?php echo e($category['comment']); ?></td>
                        <td>
                            <div class="action-group">
                                <button
                                    type="button"
                                    class="icon-btn edit-btn"
                                    title="ویرایش"
                                    data-edit-record="<?php echo jsonAttr($category); ?>"
                                >
                                    <i class="fas fa-edit"></i>
                                </button>
                                <form method="POST" action="" class="inline-form" onsubmit="return confirm('آیا از حذف این دسته‌بندی مطمئن هستید؟');">
                                    <?php echo csrfField(); ?>
                                    <input type="hidden" name="action" value="delete_category">
                                    <input type="hidden" name="id" value="<?php echo e($category['CAT_ID']); ?>">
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
    <div class="empty-state">هیچ دسته‌بندی‌ای ثبت نشده است.</div>
<?php endif; ?>

<div class="modal" id="edit-modal" role="dialog" aria-modal="true" aria-labelledby="edit-modal-title">
    <div class="modal-header">
        <h2 id="edit-modal-title">ویرایش دسته‌بندی</h2>
        <button type="button" class="modal-close" onclick="closeEditModal()" aria-label="بستن">&times;</button>
    </div>
    <form method="POST" action="">
        <?php echo csrfField(); ?>
        <input type="hidden" name="action" value="edit_category">
        <div class="form-grid">
            <div class="form-group">
                <label for="edit-id">شناسه</label>
                <input type="number" name="id" id="edit-id" readonly>
            </div>
            <div class="form-group">
                <label for="edit-name">نام دسته‌بندی</label>
                <input type="text" name="name" id="edit-name" maxlength="45" required>
            </div>
            <div class="form-group full-width">
                <label for="edit-comment">توضیحات</label>
                <textarea id="edit-comment" name="comment" maxlength="150" rows="3" required></textarea>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">ذخیره تغییرات</button>
            <button type="button" class="btn btn-secondary" onclick="closeEditModal()">انصراف</button>
        </div>
    </form>
</div>

<script>
    window.populateEditModal = function (category) {
        document.getElementById('edit-id').value = category.CAT_ID;
        document.getElementById('edit-name').value = category.name;
        document.getElementById('edit-comment').value = category.comment;
    };
</script>

<?php renderPageFooter(); ?>
