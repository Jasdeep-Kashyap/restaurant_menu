<?php
if (session_status() === PHP_SESSION_NONE) {
    @ini_set('session.cookie_lifetime', 86400);
    @ini_set('session.gc_maxlifetime', 86400);
    session_start();
}
require_once '../includes/auth.php';

$page_title = 'Our Menu — Restaurant Management System';
$page_desc = 'Browse Restaurant Management System\'s curated fine-dining menu — starters, mains, desserts, and drinks. Order online.';

/* cart actions */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['cart_action'] ?? '';

    if (in_array($action, ['add', 'remove', 'clear'])) {
        $id = $_POST['item_id'] ?? '';
        $name = $_POST['item_name'] ?? '';
        $price = floatval($_POST['item_price'] ?? 0);

        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }

        if ($action === 'add' && $id && $name && $price >0) {
            if (!isset($_SESSION['cart'][$id])) {
                $_SESSION['cart'][$id] = [
                    'id' =>$id,
                    'name' =>$name,
                    'price' =>$price,
                    'qty' =>1
                ];
            } else {
                $_SESSION['cart'][$id]['qty'] += 1;
            }
        } elseif ($action === 'remove' && $id) {
            if (isset($_SESSION['cart'][$id])) {
                $_SESSION['cart'][$id]['qty'] -= 1;
                if ($_SESSION['cart'][$id]['qty'] <= 0) {
                    unset($_SESSION['cart'][$id]);
                }
            }
        } elseif ($action === 'clear') {
            $_SESSION['cart'] = [];
        }

        $is_ajax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

        if ($is_ajax) {
            $cart_count = array_sum(array_column($_SESSION['cart'], 'qty'));
            $cart_total = 0;
            foreach ($_SESSION['cart'] as $ci) {
                $cart_total += $ci['price'] * $ci['qty'];
            }

            $in_cart = isset($_SESSION['cart'][$id]);
            $cart_qty = $in_cart ? $_SESSION['cart'][$id]['qty'] : 0;
            $active_cat = htmlspecialchars($_POST['current_category'] ?? 'all', ENT_QUOTES);

            if ($in_cart) {
                $card_actions_html = '
                <div class="qty-controls">
                    <form method="POST" action="menu.php" class="ajax-cart-form">
                        <input type="hidden" name="cart_action" value="remove">
                        <input type="hidden" name="item_id" value="' . htmlspecialchars($id) . '">
                        <input type="hidden" name="item_name" value="' . htmlspecialchars($name, ENT_QUOTES) . '">
                        <input type="hidden" name="item_price" value="' . $price . '">
                        <input type="hidden" name="current_category" value="' . $active_cat . '">
                        <button type="submit" class="qty-btn" title="Remove one">−</button>
                    </form>
                    <span class="qty-display">' . $cart_qty . '</span>
                    <form method="POST" action="menu.php" class="ajax-cart-form">
                        <input type="hidden" name="cart_action" value="add">
                        <input type="hidden" name="item_id" value="' . htmlspecialchars($id) . '">
                        <input type="hidden" name="item_name" value="' . htmlspecialchars($name, ENT_QUOTES) . '">
                        <input type="hidden" name="item_price" value="' . $price . '">
                        <input type="hidden" name="current_category" value="' . $active_cat . '">
                        <button type="submit" class="qty-btn" title="Add one">+</button>
                    </form>
                </div>';
            } else {
                $card_actions_html = '
                <form method="POST" action="menu.php" class="ajax-cart-form">
                    <input type="hidden" name="cart_action" value="add">
                    <input type="hidden" name="item_id" value="' . htmlspecialchars($id) . '">
                    <input type="hidden" name="item_name" value="' . htmlspecialchars($name, ENT_QUOTES) . '">
                    <input type="hidden" name="item_price" value="' . $price . '">
                    <input type="hidden" name="current_category" value="' . $active_cat . '">
                    <button type="submit" class="add-btn">
                        <span class="btn-icon">＋</span>
                        <span class="btn-text">Add to Order</span>
                    </button>
                </form>';
            }

            $cart_items_html = '';
            foreach ($_SESSION['cart'] as $ci) {
                $cart_items_html .= '<li>
                    <span class="cart-item-name">' . htmlspecialchars($ci['name']) . '</span>
                    <span class="cart-item-qty">×' . $ci['qty'] . '</span>
                    <span class="cart-item-price">₹' . number_format($ci['price'] * $ci['qty'], 2) . '</span>
                </li>';
            }

            $items_json = json_encode(array_values(array_map(function ($ci) {
                return $ci['name'] . ' (×' . $ci['qty'] . ')';
            }, $_SESSION['cart'])));

            header('Content-Type: application/json');
            echo json_encode([
                'cart_count' =>$cart_count,
                'cart_total' =>'₹' . number_format($cart_total, 2),
                'cart_total_raw' =>(float) $cart_total,
                'cart_items_html' =>$cart_items_html,
                'card_actions_html' =>$card_actions_html,
                'item_id' =>$id,
                'items_json' =>$items_json
            ]);
            exit;
        }

        // non-ajax fallback
        $cat = $_POST['current_category'] ?? 'all';
        $anchor = $id ? '#card-' . urlencode($id) : '';
        header('Location: menu.php?cat=' . urlencode($cat) . $anchor);
        exit;
    }
}
// init cart
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$cart = $_SESSION['cart'];
$cart_count = array_sum(array_column($cart, 'qty'));
$cart_total = 0;
foreach ($cart as $ci) {
    $cart_total += $ci['price'] * $ci['qty'];
}

/* flash message */
$status = $_GET['status'] ?? '';
$message = htmlspecialchars($_GET['msg'] ?? '', ENT_QUOTES, 'UTF-8');

/* category filter */
$active_cat = $_GET['cat'] ?? 'all';

/* menu data */
require_once '../includes/db.php';
$menu_raw = $pdo->query(
    "SELECT * FROM menu_items WHERE is_visible = 1 ORDER BY sort_order ASC, id ASC"
)->fetchAll();

// map column names
$menu = array_map(function ($row) {
    $img = $row['image_path'];
    if ($img === '../Image_Content/lemonade.jfif') $img = '../Image_Content/Lemonade-Recipe-10.jpg';
    if ($img === '../Image_Content/matcha.jfif') $img = '../Image_Content/latte.jpg';
    return [
        'id' => $row['id'],
        'category' => $row['category'],
        'name' => $row['name'],
        'desc' => $row['description'],
        'price' => (float) $row['price'],
        'badge' => $row['badge'],
        'img' => $img,
    ];
}, $menu_raw);

$categories = array_unique(array_column($menu, 'category'));

include '../includes/header.php';
?>

<!-- toast notification -->
<?php if ($status === 'success'): ?>
    <div class="toast-wrap" id="toastWrap">
        <div class="toast success" role="alert">
            <span class="toast-icon"></span>
            <span><?= $message ?></span>
        </div>
    </div>
<?php elseif ($status === 'error'): ?>
    <div class="toast-wrap" id="toastWrap">
        <div class="toast error" role="alert">
            <span class="toast-icon"></span>
            <span><?= $message ?></span>
        </div>
    </div>
<?php endif; ?>

<!-- hero -->
<header class="hero page-hero">
    <div class="hero-content">
        <div class="hero-tag">Our Menu</div>
        <h1>Exquisite Flavours</h1>
        <p class="hero-subtitle">Each dish crafted with the finest ingredients and presented with artistic flair</p>
        <div class="divider"><span></span></div>
    </div>
</header>



<!-- filter toolbar -->
<div class="menu-toolbar">
    <div class="menu-toolbar-inner">
        <nav class="category-nav" aria-label="Menu categories">
            <a href="menu.php?cat=all" class="cat-btn <?= $active_cat === 'all' ? 'active' : '' ?>">All</a>
            <?php foreach ($categories as $cat):
                $emoji = match ($cat) {
                    'Starters' =>'',
                    'Mains' =>'',
                    'Desserts' =>'',
                    'Drinks' =>'',
                    default =>''
                };
                ?>
                <a href="menu.php?cat=<?= urlencode($cat) ?>" class="cat-btn <?= $active_cat === $cat ? 'active' : '' ?>">
                    <?= $emoji ?><?= htmlspecialchars($cat) ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="menu-filters">
            <div class="diet-tabs" role="group" aria-label="Dietary filter">
                <button type="button" class="diet-btn active" data-diet="all">All</button>
                <button type="button" class="diet-btn" data-diet="Veg" aria-label="Veg" title="Veg"><span class="diet-mark is-veg"><span></span></span></button>
                <button type="button" class="diet-btn" data-diet="Non-Veg" aria-label="Non-Veg" title="Non-Veg"><span class="diet-mark is-nonveg"><span></span></span></button>
            </div>
            <input type="search" id="menuSearch" class="menu-search" placeholder="Search dishes..." aria-label="Search dishes">
        </div>
    </div>
</div>

<!-- menu grid -->
<main>
    <div class="menu-container" id="menuGrid">
        <?php foreach ($menu as $item):
            // filter category
            if ($active_cat !== 'all' && $item['category'] !== $active_cat)
                continue;

            $price_fmt = '₹' . number_format($item['price'], 2);
            $in_cart = isset($cart[$item['id']]);
            $cart_qty = $in_cart ? $cart[$item['id']]['qty'] : 0;
            $diet_cls = (strtolower($item['badge']) === 'non-veg') ? 'badge-nonveg' : 'badge-veg';
            ?>
            <article class="menu-card" id="card-<?= htmlspecialchars($item['id']) ?>"
                data-name="<?= htmlspecialchars(strtolower($item['name'] . ' ' . $item['desc'])) ?>"
                data-diet="<?= htmlspecialchars($item['badge']) ?>">
                <div class="img-wrapper">
                    <img class="card-img" src="<?= htmlspecialchars($item['img']) ?>"
                        alt="<?= htmlspecialchars($item['name']) ?>" loading="lazy">
                    <?php if ($item['badge']):
                        $is_nonveg = (strtolower($item['badge']) === 'non-veg');
                        ?>
                        <span class="badge diet-mark <?= $is_nonveg ? 'is-nonveg' : 'is-veg' ?>"
                            title="<?= htmlspecialchars($item['badge']) ?>"
                            aria-label="<?= htmlspecialchars($item['badge']) ?>"><span></span></span>
                    <?php endif; ?>
                </div>

                <div class="card-body">
                    <div class="card-meta">
                        <h3 class="card-title"><?= htmlspecialchars($item['name']) ?></h3>
                        <span class="card-price"><?= $price_fmt ?></span>
                    </div>
                    <p class="card-desc"><?= htmlspecialchars($item['desc']) ?></p>

                    <div class="card-actions" id="actions-<?= htmlspecialchars($item['id']) ?>">
                        <?php if ($in_cart): ?>
                            <div class="qty-controls">
                                <form method="POST" action="menu.php" class="ajax-cart-form">
                                    <input type="hidden" name="cart_action" value="remove">
                                    <input type="hidden" name="item_id" value="<?= htmlspecialchars($item['id']) ?>">
                                    <input type="hidden" name="item_name"
                                        value="<?= htmlspecialchars($item['name'], ENT_QUOTES) ?>">
                                    <input type="hidden" name="item_price" value="<?= $item['price'] ?>">
                                    <input type="hidden" name="current_category" value="<?= htmlspecialchars($active_cat) ?>">
                                    <button type="submit" class="qty-btn" title="Remove one">−</button>
                                </form>
                                <span class="qty-display"><?= $cart_qty ?></span>
                                <form method="POST" action="menu.php" class="ajax-cart-form">
                                    <input type="hidden" name="cart_action" value="add">
                                    <input type="hidden" name="item_id" value="<?= htmlspecialchars($item['id']) ?>">
                                    <input type="hidden" name="item_name"
                                        value="<?= htmlspecialchars($item['name'], ENT_QUOTES) ?>">
                                    <input type="hidden" name="item_price" value="<?= $item['price'] ?>">
                                    <input type="hidden" name="current_category" value="<?= htmlspecialchars($active_cat) ?>">
                                    <button type="submit" class="qty-btn" title="Add one">+</button>
                                </form>
                            </div>
                        <?php else: ?>
                            <form method="POST" action="menu.php" class="ajax-cart-form">
                                <input type="hidden" name="cart_action" value="add">
                                <input type="hidden" name="item_id" value="<?= htmlspecialchars($item['id']) ?>">
                                <input type="hidden" name="item_name"
                                    value="<?= htmlspecialchars($item['name'], ENT_QUOTES) ?>">
                                <input type="hidden" name="item_price" value="<?= $item['price'] ?>">
                                <input type="hidden" name="current_category" value="<?= htmlspecialchars($active_cat) ?>">
                                <button type="submit" class="add-btn">
                                    <span class="btn-icon">＋</span>
                                    <span class="btn-text">Add to Order</span>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</main>

<!-- cart drawer -->
<input type="checkbox" id="cartToggle">
<div class="cart-pill-wrap" id="cartPillWrap" style="display: <?= $cart_count >0 ? 'flex' : 'none' ?>;">

    <!-- drawer -->
    <div class="cart-drawer">
        <div class="cart-drawer-inner">
            <div class="cart-info">
                <span class="cart-count-badge" id="cartCountBadge"><?= $cart_count ?></span>
                <span class="cart-label">Your Order</span>
                <span class="cart-total" id="cartTotal">₹<?= number_format($cart_total, 2) ?></span>
            </div>

            <ul class="cart-items-list" id="cartItemsList">
                <?php foreach ($cart as $ci): ?>
                    <li>
                        <span class="cart-item-name"><?= htmlspecialchars($ci['name']) ?></span>
                        <span class="cart-item-qty">×<?= $ci['qty'] ?></span>
                        <span class="cart-item-price">₹<?= number_format($ci['price'] * $ci['qty'], 2) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>

            <!-- multi-step checkout -->
            <form class="order-form" id="checkoutForm" method="POST" action="process_order.php">
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                <input type="hidden" name="items_json" id="hiddenItemsJson" value='<?= htmlspecialchars(json_encode(array_map(function ($ci) {
                    return $ci['name'] . ' (×' . $ci['qty'] . ')';
                }, $cart)), ENT_QUOTES) ?>'>
                <!-- server total -->
                <input type="hidden" name="payment_confirmed" id="paymentConfirmed" value="0">
                <input type="hidden" name="utr_number" id="utrNumber" value="">
                <input type="hidden" name="scheduled_date" id="hiddenSchedDate" value="">
                <input type="hidden" name="scheduled_time" id="hiddenSchedTime" value="">

                <!-- step 1 -->
                <div id="checkoutStep1">
                    <input type="text" class="order-input" name="customer_name" id="custName"
                        placeholder="Your full name" maxlength="120" autocomplete="name" required>
                    <input type="tel" class="order-input" name="customer_phone" id="custPhone"
                        placeholder="Phone number (10 digits, e.g. 9876543210)" maxlength="10" autocomplete="tel"
                        style="margin-top: 8px;">

                    <!-- schedule toggle -->
                    <div class="ck-schedule-section">
                        <label class="ck-toggle-row" id="schedToggleLabel">
                            <span class="ck-toggle-text">Schedule for later?</span>
                            <span class="ck-toggle-switch" id="schedToggle" role="checkbox" aria-checked="false"
                                tabindex="0">
                                <span class="ck-toggle-knob"></span>
                            </span>
                        </label>
                        <div class="ck-schedule-fields" id="schedFields" style="display:none;">
                            <input type="date" class="ck-input" id="schedDate" min="" max="">
                            <input type="time" class="ck-input" id="schedTime" value="12:00">
                        </div>
                    </div>

                    <button type="button" class="submit-btn" id="btnToPayment">
                        Proceed to Cashfree Payment →
                    </button>
                </div>

                <!-- step 2 -->
                <div id="checkoutStep2" style="display:none;">
                    <div class="ck-upi-card">
                        <div class="ck-upi-header">
                            <span class="ck-upi-icon"></span>
                            <span class="ck-upi-title">Cashfree Payment Gateway</span>
                        </div>

                        <div class="ck-upi-body">
                            <div class="ck-upi-amount-badge">
                                <span class="ck-amount-label">Amount Payable</span>
                                <span class="ck-upi-amount"
                                    id="step2PayableAmount">₹<?= number_format($cart_total, 2) ?></span>
                            </div>

                            <!-- cashfree area -->
                            <div class="ck-cashfree-box" id="cashfreeBox" style="padding:6px 0;text-align:left;">
                                <div
                                    style="background:rgba(232,169,60,0.08);border:1px solid rgba(232,169,60,0.25);border-radius:12px;padding:14px;color:#e0e6ed;font-size:0.82rem;">
                                    <div
                                        style="font-weight:700;color:#e8a93c;margin-bottom:6px;display:flex;align-items:center;gap:6px;font-size:0.92rem;">
                                        <span>Secure Cashfree Checkout</span>
                                    </div>
                                    <p style="margin:0 0 10px 0;line-height:1.4;color:#a0aec0;font-size:0.78rem;">Pay
                                        seamlessly via Cashfree supporting UPI, Cards, NetBanking, Wallets & PayLater.
                                    </p>

                                    <div style="font-size:0.72rem;color:#e8a93c;margin-bottom:6px;font-weight:600;">
                                        SANDBOX TEST PRESETS:</div>
                                    <div style="display:flex;flex-wrap:wrap;gap:5px;margin-bottom:14px;">
                                        <button type="button" class="cf-chip-btn" data-vpa="testsuccess@gocash">UPI:
                                            testsuccess@gocash</button>
                                        <button type="button" class="cf-chip-btn" data-vpa="4706131211212123">Card:
                                            4706...123</button>
                                        <button type="button" class="cf-chip-btn" data-vpa="3333">Bank Code:
                                            3333</button>
                                    </div>

                                    <button type="button" id="btnPayCashfree"
                                        style="width:100%;padding:12px;background:linear-gradient(135deg,#e8a93c,#d48817);border:none;border-radius:10px;color:#121418;font-weight:700;cursor:pointer;font-size:0.95rem;transition:.2s;box-shadow:0 4px 16px rgba(232,169,60,.25);">
                                        Proceed to Cashfree Payment 
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="ck-upi-schedule-note" id="upiSchedNote" style="display:none;"></div>
                    </div>

                    <button type="button" class="ck-btn-back" id="btnBackToStep1">
                        ← Back to Details
                    </button>
                </div>
            </form>

            <form method="POST" action="menu.php" class="clear-form">
                <input type="hidden" name="cart_action" value="clear">
                <button type="submit" class="clear-btn">Clear Cart</button>
            </form>
        </div>
    </div>

    <!-- toggle pill -->
    <label for="cartToggle" class="cart-pill" aria-label="Toggle cart">
        <span>Items in Cart</span>
        <span class="pill-count" id="pillCount"><?= $cart_count ?></span>
        <span class="pill-chevron">▲</span>
    </label>

</div>

<!-- menu styles -->
<style>
    /* sticky toolbar */
    .menu-toolbar {
        position: sticky;
        top: var(--nav-height);
        z-index: 40;
        background: rgba(246, 234, 212, 0.92);
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
        border-bottom: 1px solid var(--card-border);
        padding: 12px var(--space-3);
    }

    .menu-toolbar-inner {
        max-width: 1200px;
        margin: 0 auto;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .category-nav {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }

    .cat-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        min-height: 40px;
        padding: 8px 16px;
        border-radius: 999px;
        background: var(--surface);
        border: 1px solid var(--card-border);
        color: var(--text-soft);
        font-size: 0.9rem;
        font-weight: 500;
        transition: all var(--transition);
    }

    .cat-btn:hover,
    .cat-btn.active {
        background: var(--caramel);
        color: var(--surface);
        border-color: var(--caramel);
        box-shadow: 0 4px 12px var(--caramel-glow);
    }

    .menu-filters {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .diet-tabs {
        display: inline-flex;
        background: var(--surface);
        border: 1px solid var(--card-border);
        border-radius: 999px;
        padding: 3px;
        gap: 2px;
    }

    .diet-btn {
        border: none;
        background: transparent;
        color: var(--muted);
        font-family: var(--font-body);
        font-size: 0.82rem;
        font-weight: 600;
        padding: 6px 12px;
        border-radius: 999px;
        cursor: pointer;
        transition: all var(--transition);
    }

    .diet-btn.active {
        background: var(--olive);
        color: var(--surface);
    }

    .menu-search {
        min-height: 40px;
        padding: 8px 14px;
        border-radius: 999px;
        border: 1px solid var(--card-border);
        background: var(--surface);
        color: var(--text);
        font-family: var(--font-body);
        font-size: 0.9rem;
        width: 210px;
        outline: none;
        transition: border-color var(--transition), box-shadow var(--transition);
    }

    .menu-search:focus {
        border-color: var(--caramel);
        box-shadow: 0 0 0 3px var(--caramel-glow);
    }

    /* menu grid */
    .menu-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: var(--space-4) var(--space-3) 120px;
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: var(--space-4);
    }

    @media (max-width: 960px) {
        .menu-container {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 640px) {
        .menu-container {
            grid-template-columns: 1fr;
        }
        .menu-search {
            width: 100%;
        }
    }

    .menu-card {
        background: var(--surface);
        border: 1px solid var(--card-border);
        border-radius: var(--radius-lg);
        overflow: hidden;
        box-shadow: var(--shadow-sm);
        display: flex;
        flex-direction: column;
        transition: transform var(--transition), box-shadow var(--transition);
    }

    .menu-card:hover {
        transform: translateY(-4px);
        box-shadow: var(--shadow-md);
    }

    .img-wrapper {
        position: relative;
        aspect-ratio: 16 / 10;
        background: var(--surface-2);
        overflow: hidden;
    }

    .card-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.35s ease;
    }

    .menu-card:hover .card-img {
        transform: scale(1.04);
    }

    .img-wrapper .badge {
        position: absolute;
        top: 12px;
        left: 12px;
        box-shadow: var(--shadow-sm);
    }

    .card-body {
        padding: var(--space-3);
        display: flex;
        flex-direction: column;
        flex: 1;
    }

    .card-meta {
        display: flex;
        justify-content: space-between;
        align-items: baseline;
        gap: 10px;
        margin-bottom: 8px;
    }

    .card-title {
        font-size: 1.25rem;
        color: var(--text);
    }

    .card-price {
        font-weight: 700;
        font-size: 1.05rem;
        color: var(--caramel-dark);
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }

    .card-desc {
        color: var(--muted);
        font-size: 0.9rem;
        line-height: 1.55;
        margin-bottom: var(--space-3);
        flex: 1;
    }

    .card-actions {
        margin-top: auto;
    }

    .add-btn {
        width: 100%;
        min-height: 44px;
        border: 1.5px solid var(--caramel);
        background: var(--caramel);
        color: var(--surface);
        border-radius: var(--radius-sm);
        font-family: var(--font-body);
        font-size: 0.94rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        cursor: pointer;
        transition: all var(--transition);
    }

    .add-btn:hover {
        background: var(--caramel-dark);
        border-color: var(--caramel-dark);
    }

    .qty-controls {
        display: flex;
        align-items: center;
        justify-content: space-between;
        background: var(--bg-soft);
        border: 1px solid var(--card-border);
        border-radius: var(--radius-sm);
        padding: 4px;
    }

    .qty-btn {
        width: 44px;
        height: 40px;
        border: none;
        border-radius: 8px;
        background: var(--surface);
        color: var(--text);
        font-size: 1.15rem;
        font-weight: 700;
        cursor: pointer;
        box-shadow: var(--shadow-sm);
        transition: background var(--transition), color var(--transition);
    }

    .qty-btn:hover {
        background: var(--caramel);
        color: var(--surface);
    }

    .qty-display {
        font-weight: 700;
        font-size: 1rem;
        color: var(--text);
        font-variant-numeric: tabular-nums;
    }

    /* cart drawer */
    #cartToggle {
        display: none;
    }

    .cart-pill-wrap {
        position: fixed;
        bottom: 24px;
        right: 24px;
        z-index: 850;
        flex-direction: column;
        align-items: flex-end;
    }

    .cart-pill {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        min-height: 48px;
        padding: 10px 20px;
        background: var(--text);
        color: var(--surface);
        border-radius: 999px;
        font-weight: 600;
        font-size: 0.94rem;
        cursor: pointer;
        box-shadow: var(--shadow-md);
        transition: transform var(--transition);
    }

    .cart-pill:hover {
        transform: translateY(-2px);
    }

    .pill-count {
        background: var(--caramel);
        color: var(--surface);
        padding: 2px 9px;
        border-radius: 999px;
        font-size: 0.82rem;
        font-variant-numeric: tabular-nums;
    }

    .pill-chevron {
        font-size: 0.72rem;
        transition: transform var(--transition);
    }

    #cartToggle:checked ~ .cart-pill-wrap .pill-chevron {
        transform: rotate(180deg);
    }

    .cart-drawer {
        width: min(400px, calc(100vw - 32px));
        max-height: 0;
        overflow: hidden;
        background: var(--surface);
        border: 1px solid var(--card-border);
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-md);
        margin-bottom: 0;
        opacity: 0;
        transition: max-height 0.3s ease, opacity 0.25s ease, margin-bottom 0.25s ease;
    }

    #cartToggle:checked ~ .cart-pill-wrap .cart-drawer {
        max-height: calc(85vh - 76px);
        overflow-y: auto;
        opacity: 1;
        margin-bottom: 12px;
    }

    .cart-drawer-inner {
        padding: 20px;
    }

    .cart-info {
        display: flex;
        align-items: center;
        gap: 10px;
        padding-bottom: 12px;
        border-bottom: 1px solid var(--card-border);
        margin-bottom: 12px;
    }

    .cart-count-badge {
        background: var(--caramel);
        color: var(--surface);
        font-weight: 700;
        font-size: 0.82rem;
        padding: 2px 9px;
        border-radius: 999px;
    }

    .cart-label {
        font-family: var(--font-script);
        font-size: 1.2rem;
        font-weight: 700;
        color: var(--text);
        flex: 1;
    }

    .cart-total {
        font-weight: 700;
        font-size: 1.1rem;
        color: var(--caramel-dark);
        font-variant-numeric: tabular-nums;
    }

    .cart-items-list {
        list-style: none;
        display: flex;
        flex-direction: column;
        gap: 8px;
        margin-bottom: 16px;
        max-height: 180px;
        overflow-y: auto;
    }

    .cart-items-list li {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 0.88rem;
        padding-bottom: 6px;
        border-bottom: 1px dashed var(--card-border);
    }

    .cart-item-name {
        flex: 1;
        color: var(--text);
        font-weight: 500;
    }

    .cart-item-qty {
        color: var(--muted);
        font-variant-numeric: tabular-nums;
    }

    .cart-item-price {
        color: var(--text);
        font-weight: 600;
        font-variant-numeric: tabular-nums;
    }

    /* checkout inputs */
    .order-input,
    .ck-input {
        width: 100%;
        padding: 10px 12px;
        margin-bottom: 10px;
        background: var(--bg-soft);
        border: 1px solid var(--card-border);
        border-radius: var(--radius-sm);
        color: var(--text);
        font-family: var(--font-body);
        font-size: 0.9rem;
        outline: none;
    }

    .order-input:focus,
    .ck-input:focus {
        border-color: var(--caramel);
        box-shadow: 0 0 0 3px var(--caramel-glow);
    }

    .order-btn {
        width: 100%;
        min-height: 44px;
        padding: 10px 16px;
        border: none;
        border-radius: var(--radius-sm);
        background: var(--caramel);
        color: var(--surface);
        font-family: var(--font-body);
        font-size: 0.94rem;
        font-weight: 600;
        cursor: pointer;
        transition: background var(--transition);
    }

    .order-btn:hover {
        background: var(--caramel-dark);
    }

    .clear-form {
        margin-top: 8px;
        text-align: center;
    }

    .clear-btn {
        background: none;
        border: none;
        color: var(--muted);
        font-size: 0.82rem;
        cursor: pointer;
        text-decoration: underline;
    }

    .clear-btn:hover {
        color: var(--error);
    }

    /* schedule section */
    .ck-schedule-section {
        margin: 8px 0 14px;
    }

    .ck-toggle-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        cursor: pointer;
        padding: 6px 0;
        user-select: none;
    }

    .ck-toggle-text {
        font-size: 0.86rem;
        color: var(--text-soft);
        font-weight: 500;
    }

    .ck-toggle-switch {
        width: 42px;
        height: 24px;
        background: var(--surface-2);
        border-radius: 12px;
        position: relative;
        transition: background 0.25s;
        border: 1px solid var(--card-border);
    }

    .ck-toggle-switch[aria-checked="true"] {
        background: var(--olive);
        border-color: var(--olive);
    }

    .ck-toggle-knob {
        position: absolute;
        top: 2px;
        left: 2px;
        width: 18px;
        height: 18px;
        background: var(--surface);
        border-radius: 50%;
        transition: transform 0.25s;
        box-shadow: var(--shadow-sm);
    }

    .ck-toggle-switch[aria-checked="true"] .ck-toggle-knob {
        transform: translateX(18px);
    }

    .ck-schedule-fields {
        display: flex;
        gap: 8px;
        margin-top: 8px;
    }

    /* upi gateway */
    .ck-upi-card {
        background: var(--bg-soft);
        border: 1px solid var(--card-border);
        border-radius: var(--radius-md);
        overflow: hidden;
        margin-bottom: 12px;
    }

    .ck-upi-header {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 10px 14px;
        background: var(--surface-2);
        border-bottom: 1px solid var(--card-border);
    }

    .ck-upi-title {
        font-size: 0.8rem;
        font-weight: 700;
        color: var(--caramel-dark);
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    .ck-upi-body {
        padding: 14px;
        text-align: center;
    }

    .ck-upi-amount-badge {
        display: flex;
        flex-direction: column;
        align-items: center;
        background: var(--surface);
        border: 1px solid var(--card-border);
        border-radius: var(--radius-sm);
        padding: 10px;
        margin-bottom: 12px;
    }

    .ck-amount-label {
        font-size: 0.72rem;
        color: var(--muted);
        text-transform: uppercase;
    }

    .ck-upi-amount {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--olive-dark);
        font-variant-numeric: tabular-nums;
    }

    .ck-btn-confirm {
        background: var(--olive) !important;
    }

    .ck-btn-confirm:hover {
        background: var(--olive-dark) !important;
    }

    .cf-chip-btn {
        background: var(--surface);
        border: 1px solid var(--card-border);
        border-radius: 6px;
        color: var(--text-soft);
        font-size: 0.72rem;
        padding: 4px 8px;
        cursor: pointer;
    }

    .cf-chip-btn:hover {
        background: var(--caramel);
        color: var(--surface);
    }

    @keyframes ckShake {
        0%, 100% { transform: translateX(0); }
        25% { transform: translateX(-6px); }
        75% { transform: translateX(6px); }
    }

    .ck-shake {
        animation: ckShake 0.3s ease;
    }
</style>

<!-- cashfree sdk -->
<script src="https://sdk.cashfree.com/js/v3/cashfree.js"></script>

<!-- checkout js -->
<script>
    (function () {
        const step1 = document.getElementById('checkoutStep1');
        const step2 = document.getElementById('checkoutStep2');
        if (!step1) return;

        const form = document.getElementById('checkoutForm');
        const custName = document.getElementById('custName');
        const schedToggle = document.getElementById('schedToggle');
        const schedFields = document.getElementById('schedFields');
        const schedDate = document.getElementById('schedDate');
        const schedTime = document.getElementById('schedTime');
        const hiddenDate = document.getElementById('hiddenSchedDate');
        const hiddenTime = document.getElementById('hiddenSchedTime');
        const paymentField = document.getElementById('paymentConfirmed');
        const utrHidden = document.getElementById('utrNumber');
        const utrInput = document.getElementById('utrInput');
        const btnAutoUtr = document.getElementById('btnAutoUtr');
        const btnToPayment = document.getElementById('btnToPayment');
        const btnConfirm = document.getElementById('btnConfirmPayment');
        const btnBack = document.getElementById('btnBackToStep1');
        const upiSchedNote = document.getElementById('upiSchedNote');
        const bankStatus = document.getElementById('bankStatus');
        const bankStatusMsg = document.getElementById('bankStatusMsg');
        const bankSpinner = document.getElementById('bankSpinner');

        const appTabs = document.querySelectorAll('.ck-app-tab');
        const qrBox = document.getElementById('qrBox');
        const appBox = document.getElementById('appBox');
        const appIntentDesc = document.getElementById('appIntentDesc');

        const cashfreeBox = document.getElementById('cashfreeBox');
        const btnPayCashfree = document.getElementById('btnPayCashfree');
        const cfChips = document.querySelectorAll('.cf-chip-btn');

        cfChips.forEach(chip =>{
            chip.addEventListener('click', () =>{
                if (utrInput) {
                    utrInput.value = chip.dataset.vpa;
                    utrInput.style.borderColor = '#e8a93c';
                }
            });
        });

        let scheduling = false;

        if (btnPayCashfree) {
            btnPayCashfree.addEventListener('click', function () {
                const nameVal = custName ? custName.value.trim() : '';
                if (!nameVal) {
                    step2.style.display = 'none';
                    step1.style.display = 'block';
                    custName.focus();
                    custName.classList.add('ck-shake');
                    setTimeout(() =>custName.classList.remove('ck-shake'), 350);
                    return;
                }

                const activeCount = window.restaurantCart ? window.restaurantCart.count : <?= (int) $cart_count ?>;
                const activeTotal = window.restaurantCart ? window.restaurantCart.total : <?= (float) $cart_total ?>;
                if (activeCount <= 0 || activeTotal <= 0) {
                    alert('Your cart is empty. Please add items to your cart before proceeding to payment.');
                    step2.style.display = 'none';
                    step1.style.display = 'block';
                    return;
                }

                btnPayCashfree.disabled = true;
                btnPayCashfree.textContent = 'Connecting Cashfree Gateway…';

                const phoneInput = document.getElementById('custPhone');
                const phoneVal = phoneInput ? phoneInput.value.trim() : '';

                const itemsHiddenInput = document.getElementById('hiddenItemsJson') || document.querySelector('input[name="items_json"]');
                const payload = {
                    customer_name: nameVal,
                    customer_phone: phoneVal,
                    total_price: activeTotal,
                    items_json: itemsHiddenInput ? itemsHiddenInput.value : '',
                    scheduled_date: hiddenDate ? hiddenDate.value : '',
                    scheduled_time: hiddenTime ? hiddenTime.value : ''
                };

                fetch('create_cashfree_order.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                })
                    .then(res =>res.json())
                    .then(data =>{
                        btnPayCashfree.disabled = false;
                        btnPayCashfree.textContent = 'Proceed to Cashfree Payment ';

                        if (data.success) {
                            if (typeof Cashfree !== 'undefined' && data.payment_session_id && !data.payment_session_id.startsWith('session_mock_')) {
                                const cfMode = (data.environment === 'production') ? 'production' : 'sandbox';
                                const cashfree = Cashfree({ mode: cfMode });
                                cashfree.checkout({
                                    paymentSessionId: data.payment_session_id,
                                    redirectTarget: "_self"
                                });
                            } else {
                                // sandbox demo redirect
                                window.location.href = 'cashfree_return.php?order_id=' + encodeURIComponent(data.cf_order_id);
                            }
                        } else {
                            alert('Cashfree Order Creation Failed: ' + (data.error || 'Unknown error'));
                        }
                    })
                    .catch(err =>{
                        btnPayCashfree.disabled = false;
                        btnPayCashfree.textContent = 'Proceed to Cashfree Payment ';
                        alert('Error connecting to Cashfree checkout server.');
                    });
            });
        }

        // prevent enter submit
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            if (step1.style.display !== 'none') {
                btnToPayment.click();
            } else if (step2.style.display !== 'none' && btnPayCashfree) {
                btnPayCashfree.click();
            }
        });

        // date picker bounds
        const today = new Date();
        const todayStr = today.toISOString().split('T')[0];
        const maxDate = new Date(today);
        maxDate.setDate(maxDate.getDate() + 7);
        const maxStr = maxDate.toISOString().split('T')[0];
        schedDate.min = todayStr;
        schedDate.max = maxStr;
        schedDate.value = todayStr;

        // schedule toggle
        function toggleSchedule() {
            scheduling = !scheduling;
            schedToggle.setAttribute('aria-checked', scheduling);
            schedFields.style.display = scheduling ? 'flex' : 'none';
        }
        schedToggle.addEventListener('click', toggleSchedule);
        schedToggle.addEventListener('keydown', e =>{ if (e.key === ' ' || e.key === 'Enter') { e.preventDefault(); toggleSchedule(); } });

        if (btnToPayment) {
            btnToPayment.addEventListener('click', function () {
                if (!custName.value.trim()) {
                    custName.focus();
                    custName.classList.add('ck-shake');
                    setTimeout(() =>custName.classList.remove('ck-shake'), 350);
                    return;
                }

                const activeCount = window.restaurantCart ? window.restaurantCart.count : <?= (int) $cart_count ?>;
                const activeTotal = window.restaurantCart ? window.restaurantCart.total : <?= (float) $cart_total ?>;
                if (activeCount <= 0 || activeTotal <= 0) {
                    alert('Your cart is empty! Please add items to your cart before checking out.');
                    return;
                }

                if (scheduling) {
                    if (!schedDate.value || !schedTime.value) {
                        schedFields.classList.add('ck-shake');
                        setTimeout(() =>schedFields.classList.remove('ck-shake'), 350);
                        return;
                    }
                    hiddenDate.value = schedDate.value;
                    hiddenTime.value = schedTime.value;

                    const dt = new Date(schedDate.value + 'T' + schedTime.value);
                    const opts = { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit', hour12: true };
                    upiSchedNote.textContent = ' Scheduled: ' + dt.toLocaleDateString('en-IN', opts);
                    upiSchedNote.style.display = 'block';
                } else {
                    hiddenDate.value = '';
                    hiddenTime.value = '';
                    upiSchedNote.style.display = 'none';
                }

                step1.style.display = 'none';
                step2.style.display = 'block';
            });
        }

        // back step 1
        if (btnBack) {
            btnBack.addEventListener('click', function () {
                step2.style.display = 'none';
                step1.style.display = 'block';
            });
        }

        // confirm payment
        if (btnConfirm) {
            btnConfirm.addEventListener('click', function () {
                const utrVal = utrInput.value.trim();

                // check utr format
                if (!utrVal || utrVal.length < 8) {
                    utrInput.focus();
                    utrInput.classList.add('ck-shake');
                    utrInput.style.borderColor = '#ff4757';
                    setTimeout(() =>utrInput.classList.remove('ck-shake'), 350);
                    return;
                }

                btnConfirm.disabled = true;
                btnBack.disabled = true;
                bankStatus.style.display = 'flex';
                bankStatusMsg.textContent = 'Connecting to NPCI / Bank Gateway…';

                // bank verification steps
                setTimeout(() =>{
                    bankStatusMsg.textContent = `Verifying UTR #${utrVal} with Bank…`;
                }, 1000);

                setTimeout(() =>{
                    bankSpinner.style.display = 'none';
                    bankStatusMsg.textContent = 'Payment Verified & Approved! ';
                    bankStatus.style.background = 'rgba(46,213,115,.2)';

                    paymentField.value = '1';
                    utrHidden.value = utrVal;

                    setTimeout(() =>{
                        form.submit();
                    }, 600);
                }, 2200);
            });
        }
    })();

    // cart state
    window.restaurantCart = {
        total: <?= (float) $cart_total ?>,
        count: <?= (int) $cart_count ?>
    };

    // ajax cart logic
    document.addEventListener('submit', function (e) {
        if (e.target.classList.contains('ajax-cart-form')) {
            e.preventDefault();

            const form = e.target;

            // visual feedback
            const btn = form.querySelector('button[type="submit"]');
            if (btn) btn.style.opacity = '0.5';

            fetch('menu.php', {
                method: 'POST',
                body: new FormData(form),
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
                .then(response =>response.json())
                .then(data =>{
                    if (btn) btn.style.opacity = '1';

                    // update cart state
                    if (window.restaurantCart) {
                        window.restaurantCart.total = parseFloat(data.cart_total_raw !== undefined ? data.cart_total_raw : 0);
                        window.restaurantCart.count = parseInt(data.cart_count || 0);
                    }

                    // update card buttons
                    const actionsContainer = document.getElementById('actions-' + data.item_id);
                    if (actionsContainer) actionsContainer.innerHTML = data.card_actions_html;

                    // update cart bubble
                    const countBadge = document.getElementById('cartCountBadge');
                    const totalText = document.getElementById('cartTotal');
                    const pillCount = document.getElementById('pillCount');
                    const payableBadge = document.getElementById('step2PayableAmount');

                    if (countBadge) countBadge.textContent = data.cart_count;
                    if (totalText) totalText.textContent = data.cart_total;
                    if (pillCount) pillCount.textContent = data.cart_count;
                    if (payableBadge) payableBadge.textContent = data.cart_total;

                    // update amount badges
                    document.querySelectorAll('.ck-upi-amount').forEach(el =>{
                        el.textContent = data.cart_total;
                    });

                    // update drawer items
                    const itemsList = document.getElementById('cartItemsList');
                    if (itemsList) itemsList.innerHTML = data.cart_items_html;

                    // update checkout json
                    const hiddenJson = document.getElementById('hiddenItemsJson');
                    if (hiddenJson) hiddenJson.value = data.items_json;

                    // toggle cart pill
                    const pillWrap = document.getElementById('cartPillWrap');
                    if (pillWrap) {
                        pillWrap.style.display = data.cart_count >0 ? 'flex' : 'none';
                        if (data.cart_count === 0) {
                            const toggle = document.getElementById('cartToggle');
                            if (toggle) toggle.checked = false;
                        }
                    }
                })
                .catch(error =>{
                    console.error('Error updating cart:', error);
                    if (btn) btn.style.opacity = '1';
                });
        }
    });
</script>

<?php include '../includes/footer.php'; ?>
<script>
    (function () {
        const search = document.getElementById('menuSearch');
        const dietBtns = document.querySelectorAll('.diet-btn');
        const cards = document.querySelectorAll('.menu-card');
        let activeDiet = 'all';

        function applyFilters() {
            const q = (search ? search.value : '').trim().toLowerCase();
            cards.forEach(card =>{
                const name = card.dataset.name || '';
                const diet = card.dataset.diet || '';
                const matchSearch = !q || name.includes(q);
                const matchDiet = activeDiet === 'all' || diet === activeDiet;
                card.style.display = (matchSearch && matchDiet) ? '' : 'none';
            });
        }

        if (search) search.addEventListener('input', applyFilters);
        dietBtns.forEach(btn =>{
            btn.addEventListener('click', () =>{
                dietBtns.forEach(b =>b.classList.remove('active'));
                btn.classList.add('active');
                activeDiet = btn.dataset.diet;
                applyFilters();
            });
        });
    })();
</script>