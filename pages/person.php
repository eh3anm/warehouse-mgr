<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

$db = createDatabaseOrDie($config);

$allowedGenders = ['مرد', 'زن'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verifyCsrf()) {
        setFlash('error', 'نشست امنیتی منقضی شده است. لطفاً دوباره تلاش کنید.');
        redirectTo('pages/person.php');
    }

    $action = postString('action');

    try {
        if ($action === 'add_person' || $action === 'edit_person') {
            $id = postString('id');
            $firstName = postString('first_name');
            $lastName = postString('last_name');
            $fatherName = postString('name_father');
            $gender = postString('gender');
            $phone = postString('phone');
            $email = postString('email');

            if (!preg_match('/^\d{10}$/', $id)) {
                throw new InvalidArgumentException('کد ملی باید دقیقاً شامل ۱۰ رقم باشد.');
            }
            if ($firstName === '' || $lastName === '' || $fatherName === '') {
                throw new InvalidArgumentException('لطفاً نام، نام خانوادگی و نام پدر را وارد کنید.');
            }
            if (!in_array($gender, $allowedGenders, true)) {
                throw new InvalidArgumentException('جنسیت انتخاب‌شده معتبر نیست.');
            }
            if (!preg_match('/^09\d{9}$/', $phone)) {
                throw new InvalidArgumentException('شماره تماس باید با 09 شروع شده و ۱۱ رقم باشد.');
            }
            if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                throw new InvalidArgumentException('آدرس ایمیل واردشده معتبر نیست.');
            }

            if ($action === 'add_person') {
                $db->executeProcedure('AddPerson', 'sssssss', [$id, $firstName, $lastName, $fatherName, $gender, $phone, $email]);
                setFlash('success', 'اطلاعات شخص با موفقیت ثبت شد.');
            } else {
                $db->executeProcedure('EditPerson', 'sssssss', [$id, $firstName, $lastName, $fatherName, $gender, $phone, $email]);
                setFlash('success', 'اطلاعات شخص با موفقیت ویرایش شد.');
            }
        } elseif ($action === 'delete_person') {
            $id = postString('id');
            if (!preg_match('/^\d{10}$/', $id)) {
                throw new InvalidArgumentException('کد ملی شخص نامعتبر است.');
            }
            $db->executeProcedure('DeletePerson', 's', [$id]);
            setFlash('success', 'اطلاعات شخص با موفقیت حذف شد.');
        }
    } catch (InvalidArgumentException $e) {
        setFlash('error', $e->getMessage());
    } catch (Throwable $e) {
        setFlash('error', formatDbError($e, 'خطا در انجام عملیات شخص رخ داد.'));
    }

    redirectTo('pages/person.php');
}

$persons = $db->callProcedure('GetPerson');
$db->close();

renderPageHeader('مدیریت اشخاص', 'person');
?>

<div class="page-header">
    <h1><i class="fas fa-users"></i> مدیریت اشخاص</h1>
    <span class="record-badge"><?php echo count($persons); ?> شخص ثبت‌شده</span>
</div>

<section class="form-card">
    <form method="POST" action="">
        <?php echo csrfField(); ?>
        <input type="hidden" name="action" value="add_person">
        <div class="form-grid">
            <div class="form-group">
                <label for="per-id">کد ملی (۱۰ رقمی)</label>
                <input type="text" id="per-id" name="id" maxlength="10" pattern="^\d{10}$" title="لطفاً ۱۰ رقم وارد کنید" placeholder="مثلاً: 0012345678" required>
            </div>
            <div class="form-group">
                <label for="per-first">نام</label>
                <input type="text" id="per-first" name="first_name" maxlength="45" placeholder="نام" required>
            </div>
            <div class="form-group">
                <label for="per-last">نام خانوادگی</label>
                <input type="text" id="per-last" name="last_name" maxlength="45" placeholder="نام خانوادگی" required>
            </div>
            <div class="form-group">
                <label for="per-father">نام پدر</label>
                <input type="text" id="per-father" name="name_father" maxlength="45" placeholder="نام پدر" required>
            </div>
            <div class="form-group">
                <label for="per-gender">جنسیت</label>
                <select name="gender" id="per-gender" required>
                    <option value="" disabled selected>انتخاب جنسیت</option>
                    <option value="مرد">مرد</option>
                    <option value="زن">زن</option>
                </select>
            </div>
            <div class="form-group">
                <label for="per-phone">شماره تماس</label>
                <input type="text" name="phone" id="per-phone" maxlength="11" pattern="09[0-9]{9}" title="شماره تلفن باید با 09 شروع و شامل 11 رقم باشد" placeholder="09123456789" required>
            </div>
            <div class="form-group full-width">
                <label for="per-email">ایمیل</label>
                <input type="email" name="email" id="per-email" maxlength="100" placeholder="example@domain.com" required>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-plus"></i> ثبت شخص
            </button>
        </div>
    </form>
</section>

<h2 class="section-title">فهرست اشخاص</h2>
<?php if (count($persons) > 0): ?>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>کد ملی</th>
                    <th>نام</th>
                    <th>نام خانوادگی</th>
                    <th>نام پدر</th>
                    <th>جنسیت</th>
                    <th>شماره تماس</th>
                    <th>ایمیل</th>
                    <th>عملیات</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($persons as $person): ?>
                    <tr>
                        <td><?php echo e($person['person_id']); ?></td>
                        <td><strong><?php echo e($person['first_name']); ?></strong></td>
                        <td><?php echo e($person['last_name']); ?></td>
                        <td><?php echo e($person['name_father']); ?></td>
                        <td><?php echo e($person['gender']); ?></td>
                        <td dir="ltr"><?php echo e($person['phone']); ?></td>
                        <td dir="ltr"><?php echo e($person['email']); ?></td>
                        <td>
                            <div class="action-group">
                                <button
                                    type="button"
                                    class="icon-btn edit-btn"
                                    title="ویرایش"
                                    data-edit-record="<?php echo jsonAttr($person); ?>"
                                >
                                    <i class="fas fa-edit"></i>
                                </button>
                                <form method="POST" action="" class="inline-form" onsubmit="return confirm('آیا از حذف این شخص مطمئن هستید؟');">
                                    <?php echo csrfField(); ?>
                                    <input type="hidden" name="action" value="delete_person">
                                    <input type="hidden" name="id" value="<?php echo e($person['person_id']); ?>">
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
    <div class="empty-state">هیچ شخصی ثبت نشده است.</div>
<?php endif; ?>

<div class="modal" id="edit-modal" role="dialog" aria-modal="true" aria-labelledby="edit-modal-title">
    <div class="modal-header">
        <h2 id="edit-modal-title">ویرایش شخص</h2>
        <button type="button" class="modal-close" onclick="closeEditModal()" aria-label="بستن">&times;</button>
    </div>
    <form method="POST" action="">
        <?php echo csrfField(); ?>
        <input type="hidden" name="action" value="edit_person">
        <div class="form-grid">
            <div class="form-group">
                <label for="edit-id">کد ملی</label>
                <input type="text" name="id" id="edit-id" readonly>
            </div>
            <div class="form-group">
                <label for="edit-first_name">نام</label>
                <input type="text" name="first_name" id="edit-first_name" maxlength="45" required>
            </div>
            <div class="form-group">
                <label for="edit-last_name">نام خانوادگی</label>
                <input type="text" name="last_name" id="edit-last_name" maxlength="45" required>
            </div>
            <div class="form-group">
                <label for="edit-name_father">نام پدر</label>
                <input type="text" name="name_father" id="edit-name_father" maxlength="45" required>
            </div>
            <div class="form-group">
                <label for="edit-gender">جنسیت</label>
                <select name="gender" id="edit-gender" required>
                    <option value="" disabled>انتخاب جنسیت</option>
                    <option value="مرد">مرد</option>
                    <option value="زن">زن</option>
                </select>
            </div>
            <div class="form-group">
                <label for="edit-phone">شماره تماس</label>
                <input type="text" name="phone" id="edit-phone" maxlength="11" pattern="09[0-9]{9}" required>
            </div>
            <div class="form-group full-width">
                <label for="edit-email">ایمیل</label>
                <input type="email" name="email" id="edit-email" maxlength="100" required>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">ذخیره تغییرات</button>
            <button type="button" class="btn btn-secondary" onclick="closeEditModal()">انصراف</button>
        </div>
    </form>
</div>

<script>
    window.populateEditModal = function (person) {
        document.getElementById('edit-id').value = person.person_id;
        document.getElementById('edit-first_name').value = person.first_name;
        document.getElementById('edit-last_name').value = person.last_name;
        document.getElementById('edit-name_father').value = person.name_father;
        document.getElementById('edit-gender').value = person.gender;
        document.getElementById('edit-phone').value = person.phone;
        document.getElementById('edit-email').value = person.email;
    };
</script>

<?php renderPageFooter(); ?>
