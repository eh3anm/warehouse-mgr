<?php

declare(strict_types=1);

/**
 * Returns the navigation items shared across all CRUD pages.
 *
 * @return list<array{slug: string, label: string, path: string, icon: string}>
 */
function navItems(): array
{
    return [
        ['slug' => 'category', 'label' => 'دسته‌بندی‌ها', 'path' => 'pages/category.php', 'icon' => 'fa-tags'],
        ['slug' => 'warehouse', 'label' => 'انبارها', 'path' => 'pages/warehouse.php', 'icon' => 'fa-warehouse'],
        ['slug' => 'product', 'label' => 'محصولات', 'path' => 'pages/product.php', 'icon' => 'fa-box-open'],
        ['slug' => 'order', 'label' => 'سفارشات', 'path' => 'pages/order.php', 'icon' => 'fa-shopping-cart'],
        ['slug' => 'customer', 'label' => 'مشتریان', 'path' => 'pages/customer.php', 'icon' => 'fa-user-tie'],
        ['slug' => 'employee', 'label' => 'کارمندان', 'path' => 'pages/employee.php', 'icon' => 'fa-id-badge'],
        ['slug' => 'person', 'label' => 'اشخاص', 'path' => 'pages/person.php', 'icon' => 'fa-users'],
    ];
}

/**
 * Renders the shared HTML header, navigation bar, and flash notification.
 */
function renderPageHeader(string $pageTitle, string $activeSlug): void
{
    $flash = getFlash();
    ?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($pageTitle); ?> | مدیریت انبار</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="<?php echo e(appUrl('assets/css/app.css')); ?>">
</head>
<body class="app-body">
    <div class="page-shell">
        <header class="topbar">
            <a href="<?php echo e(appUrl('index.php?open=true')); ?>" class="brand-link" title="صفحه اصلی">
                <span class="home-pill"><i class="fas fa-home"></i></span>
                <span class="brand-text">سامانه مدیریت انبار و سفارشات</span>
            </a>

            <?php if ($activeSlug !== ''): ?>
            <nav class="module-nav" aria-label="بخش‌های سامانه">
                <?php foreach (navItems() as $item): ?>
                    <a
                        href="<?php echo e(appUrl($item['path'])); ?>"
                        class="nav-pill <?php echo $activeSlug === $item['slug'] ? 'is-active' : ''; ?>"
                    >
                        <i class="fas <?php echo e($item['icon']); ?>"></i>
                        <span><?php echo e($item['label']); ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
            <?php endif; ?>
        </header>

        <main class="container">
            <?php if ($flash !== null): ?>
                <div class="alert <?php echo $flash['type'] === 'success' ? 'alert-success' : 'alert-danger'; ?>" role="alert">
                    <span><?php echo e($flash['message']); ?></span>
                    <button type="button" class="alert-close" onclick="this.parentElement.remove();" aria-label="بستن">&times;</button>
                </div>
            <?php endif; ?>
    <?php
}

/**
 * Renders the shared footer and scripts.
 */
function renderPageFooter(): void
{
    ?>
        </main>
        <footer class="app-footer">
            طراحی و توسعه توسط <a href="https://github.com/eh3anm" target="_blank" rel="noopener noreferrer">@eh3anm</a> — پروژه پایگاه داده و CRUD
        </footer>
    </div>

    <div class="modal-overlay" id="modal-overlay"></div>
    <script src="<?php echo e(appUrl('assets/js/app.js')); ?>"></script>
</body>
</html>
    <?php
}
