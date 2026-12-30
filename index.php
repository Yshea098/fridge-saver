<?php
// 引入資料庫連線
require_once 'db.php';

// 1. 從 MySQL 撈取標準食材字典 (用於前端防呆自動完成下拉選單)
$ingStmt = $pdo->query("SELECT name FROM ingredients ORDER BY id ASC");
$dbIngredients = $ingStmt->fetchAll(PDO::FETCH_COLUMN);

// 2. 從 MySQL 撈取所有食譜與對應的所需食材
$recipeStmt = $pdo->query("
    SELECT r.*,
           GROUP_CONCAT(i.name ORDER BY i.id SEPARATOR '、') AS ingredient_list
    FROM recipes r
    LEFT JOIN recipe_ingredients ri ON r.id = ri.recipe_id
    LEFT JOIN ingredients i ON ri.ingredient_id = i.id
    GROUP BY r.id
    ORDER BY r.id ASC
");
$recipes = $recipeStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="zh-Hant-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>冰箱救星｜剩食食譜與預算採買助手</title>

    <!-- Google Fonts: Noto Sans TC -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+TC:wght@400;500;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <style>
        :root {
            --bg-cream: #FAF8F5;
            --bg-card: #FFFFFF;
            --sage-green: #4A7C59;
            --sage-dark: #386144;
            --sage-light: #E8F0EA;
            --terracotta: #D97757;
            --terracotta-light: #FDF0EB;
            --community-gold: #C88A36;
            --community-light: #FDF6EC;
            --text-dark: #333735;
            --text-muted: #6C757D;
            --border-soft: #E6E2DC;
        }
        body { font-family: 'Noto Sans TC', sans-serif; background-color: var(--bg-cream); color: var(--text-dark); line-height: 1.6; }
        .navbar-custom { background-color: rgba(250, 248, 245, 0.95); border-bottom: 1px solid var(--border-soft); }
        .brand-icon { width: 38px; height: 38px; border-radius: 12px; background-color: var(--sage-green); color: #FFF; display: inline-flex; align-items: center; justify-content: center; font-size: 1.2rem; }
        .budget-pill { background-color: var(--terracotta-light); color: var(--terracotta); border: 1px solid rgba(217,119,87,0.3); padding: 0.4rem 0.95rem; border-radius: 50px; font-size: 0.88rem; font-weight: 700; white-space: nowrap; }
        .hero-section { padding: 2.2rem 0 1.2rem; }
        .mode-switcher { background-color: #EFECE6; padding: 0.4rem; border-radius: 16px; display: inline-flex; flex-wrap: wrap; justify-content: center; gap: 0.4rem; border: 1px solid var(--border-soft); }
        .mode-tab-btn { border: none; background: transparent; color: var(--text-muted); padding: 0.65rem 1.35rem; border-radius: 12px; font-weight: 700; font-size: 0.98rem; cursor: pointer; display: flex; align-items: center; gap: 0.5rem; }
        .mode-tab-btn.active { background-color: var(--bg-card); color: var(--sage-green); box-shadow: 0 2px 8px rgba(0,0,0,0.06); }
        .mode-tab-btn.active.market-mode { color: var(--terracotta); }
        .mode-tab-btn.active.community-mode { color: var(--community-gold); }
        .ui-card { background-color: var(--bg-card); border: 1px solid var(--border-soft); border-radius: 18px; box-shadow: 0 4px 16px rgba(51,55,53,0.04); }
        .step-badge { width: 26px; height: 26px; border-radius: 50%; background-color: var(--terracotta); color: white; font-size: 0.82rem; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .btn-sage { background-color: var(--sage-green); color: white; border: none; border-radius: 10px; font-weight: 500; }
        .btn-sage:hover { background-color: var(--sage-dark); color: white; }
        .btn-terracotta { background-color: var(--terracotta); color: white; border: none; border-radius: 10px; font-weight: 500; }
        .btn-terracotta:hover { background-color: #c26a43; color: white; }
        .btn-community { background-color: var(--community-gold); color: white; border: none; border-radius: 10px; font-weight: 500; }
        .btn-community:hover { background-color: #b0772a; color: white; }
        .quick-tag { background-color: var(--bg-cream); border: 1px solid var(--border-soft); color: var(--text-dark); font-size: 0.82rem; padding: 0.3rem 0.7rem; border-radius: 50px; cursor: pointer; user-select: none; }
        .quick-tag:hover { background-color: var(--sage-light); border-color: var(--sage-green); color: var(--sage-dark); }
        .selected-ingredient-badge { background-color: var(--sage-light); color: var(--sage-dark); border: 1px solid rgba(74,124,89,0.25); padding: 0.35rem 0.75rem; border-radius: 50px; font-size: 0.88rem; font-weight: 500; display: inline-flex; align-items: center; gap: 0.4rem; }
        .recipe-card { height: 100%; display: flex; flex-direction: column; overflow: hidden; }
        .form-range::-webkit-slider-thumb { background: var(--terracotta); }
        .author-avatar { width: 34px; height: 34px; border-radius: 50%; background-color: var(--community-light); color: var(--community-gold); font-weight: 700; font-size: 0.9rem; display: inline-flex; align-items: center; justify-content: center; border: 1px solid rgba(200,138,54,0.3); }
        .smart-fridge-banner { background-color: #EEF5F9; border: 1px dashed #6C9BB8; border-radius: 12px; padding: 0.75rem 1rem; }
        .autocomplete-list { position: absolute; top: 100%; left: 0; right: 0; z-index: 1050; background: #FFF; border: 1px solid var(--border-soft); border-radius: 10px; box-shadow: 0 6px 18px rgba(0,0,0,0.08); max-height: 200px; overflow-y: auto; }
        .autocomplete-item { padding: 0.5rem 0.85rem; cursor: pointer; font-size: 0.9rem; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #F2EFEA; }
        .autocomplete-item:hover { background-color: var(--sage-light); color: var(--sage-dark); }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-custom sticky-top py-3">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 fw-bold text-dark" href="index.php">
                <span class="brand-icon"><i class="bi bi-box-seam-fill"></i></span>
                <div>
                    <span style="color: var(--sage-dark);">冰箱救星</span>
                    <small class="d-none d-sm-inline text-muted fw-normal fs-6 ms-1">｜剩食食譜與預算採買助手</small>
                </div>
            </a>
            <div class="d-flex align-items-center gap-3">
                <span class="budget-pill" style="cursor: pointer;" onclick="switchMode('market')">
                    <i class="bi bi-wallet2 me-1"></i>採買預算：NT$ <span id="navBudgetValue">200</span>
                </span>
            </div>
        </div>
    </nav>

    <header class="hero-section text-center">
        <div class="container">
            <span class="badge rounded-pill mb-2 px-3 py-2" style="background-color: var(--sage-light); color: var(--sage-dark);">
                <i class="bi bi-database-check me-1"></i> 已連線 MySQL 資料庫（共 <?= count($recipes) ?> 道真實食譜）
            </span>
            <h1 class="fw-bold mb-2" style="font-size: calc(1.45rem + 0.8vw);">不知道煮什麼？清冰箱、算預算、看看大家怎麼吃！</h1>
            <div class="mode-switcher my-3">
                <button type="button" class="mode-tab-btn active" id="tab-fridge" onclick="switchMode('fridge')"><i class="bi bi-snow2"></i> 清冰箱找食譜</button>
                <button type="button" class="mode-tab-btn market-mode" id="tab-market" onclick="switchMode('market')"><i class="bi bi-bag-check-fill"></i> 設預算買什麼</button>
                <button type="button" class="mode-tab-btn community-mode" id="tab-community" onclick="switchMode('community')"><i class="bi bi-people-fill"></i> 大家都吃什麼？</button>
            </div>
        </div>
    </header>

    <main class="container pb-5">

        <!-- 分頁一：清冰箱找食譜 -->
        <section id="section-fridge">
            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="ui-card p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="fw-bold mb-0"><i class="bi bi-basket2-fill me-1" style="color: var(--sage-green);"></i> 我的冰箱有什麼？</h5>
                            <span id="fridgeConnBadge" class="badge rounded-pill bg-light text-secondary border"><i class="bi bi-wifi-off me-1"></i>未連線</span>
                        </div>

                        <div class="smart-fridge-banner mb-3 d-flex justify-content-between align-items-center gap-2">
                            <div>
                                <div class="fw-bold small" style="color: #2B5B78;"><i class="bi bi-cpu-fill me-1"></i>智慧冰箱連動</div>
                                <small class="text-muted" id="fridgeConnText" style="font-size: 0.78rem;">支援 Wi-Fi / 藍牙自動匯入食材</small>
                            </div>
                            <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 text-nowrap" style="background-color: #3D7EA6; border: none;" data-bs-toggle="modal" data-bs-target="#smartFridgeModal">
                                <i class="bi bi-bluetooth me-1"></i>連線同步
                            </button>
                        </div>

                        <div class="position-relative mb-2">
                            <div class="input-group">
                                <input type="text" id="ingredientInput" class="form-control rounded-start-3" placeholder="輸入食材 (例：番茄、雞蛋)" autocomplete="off" oninput="handleIngredientTyping(this.value)">
                                <button class="btn btn-sage px-3" type="button" onclick="addIngredientFromInput()"><i class="bi bi-plus-lg"></i> 新增</button>
                            </div>
                            <div id="autocompleteDropdown" class="autocomplete-list d-none"></div>
                        </div>

                        <div id="typoAlertBox" class="alert alert-warning py-2 px-3 small rounded-3 mb-3 d-none">
                            <div class="d-flex justify-content-between align-items-center gap-2">
                                <span id="typoAlertText"></span>
                                <button type="button" id="typoFixBtn" class="btn btn-sm btn-warning py-0 px-2 fw-bold text-nowrap d-none">一鍵修正</button>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small text-muted fw-bold mb-2">常見剩食快速點擊：</label>
                            <div class="d-flex flex-wrap gap-2">
                                <span class="quick-tag" onclick="addIngredient('雞蛋')">+ 雞蛋</span>
                                <span class="quick-tag" onclick="addIngredient('櫛瓜')">+ 櫛瓜</span>
                                <span class="quick-tag" onclick="addIngredient('豆腐')">+ 豆腐</span>
                                <span class="quick-tag" onclick="addIngredient('豬肉片')">+ 豬肉片</span>
                                <span class="quick-tag" onclick="addIngredient('高麗菜')">+ 高麗菜</span>
                            </div>
                        </div>

                        <hr style="border-color: var(--border-soft);">

                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="form-label small text-muted fw-bold mb-0">已選食材 (<span id="selectedCount">0</span>)：</label>
                                <button type="button" class="btn btn-link btn-sm text-decoration-none p-0 text-muted" onclick="clearIngredients()">清空</button>
                            </div>
                            <div id="selectedIngredientsList" class="d-flex flex-wrap gap-2 p-3 rounded-3" style="background-color: var(--bg-cream); min-height: 60px;"></div>
                        </div>

                        <button type="button" class="btn btn-sage w-100 py-2 fw-bold" onclick="filterRecipesByIngredients()">
                            <i class="bi bi-search me-1"></i> 立即媒合推薦食譜
                        </button>
                    </div>
                </div>

                <!-- 右側欄：純文字食譜卡片（無圖片版） -->
                <div class="col-lg-8">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0">資料庫食譜列表 <span class="badge rounded-pill ms-1" id="recipeCountBadge" style="background-color: var(--sage-green);">共 <?= count($recipes) ?> 道</span></h5>
                    </div>
                    <div class="row g-3" id="recipeResultsGrid">
                        <?php foreach ($recipes as $r): ?>
                        <div class="col-md-6 recipe-card-col"
                             data-ingredients="<?= htmlspecialchars($r['ingredient_list'] ?? '') ?>"
                             data-appliance="<?= htmlspecialchars($r['appliance']) ?>">
                            <div class="ui-card recipe-card p-3">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                    <h6 class="fw-bold mb-0"><?= htmlspecialchars($r['title']) ?></h6>
                                    <span class="badge rounded-pill flex-shrink-0" style="background-color: var(--sage-green);"><?= htmlspecialchars($r['meat_type']) ?></span>
                                </div>
                                <div class="d-flex flex-wrap gap-3 small text-muted mb-2">
                                    <span><i class="bi bi-clock me-1"></i><?= (int)$r['cook_time'] ?> 分鐘</span>
                                    <span><i class="bi bi-fire me-1"></i><?= htmlspecialchars($r['appliance']) ?></span>
                                    <span><i class="bi bi-coin me-1"></i>約 $<?= (int)$r['estimated_cost'] ?></span>
                                </div>
                                <p class="small text-muted mb-3"><strong>所需食材：</strong><?= htmlspecialchars($r['ingredient_list'] ?? '家常食材') ?></p>
                                <button type="button" class="btn btn-sm btn-sage mt-auto"
                                        onclick='openRecipeModal(<?= json_encode($r, JSON_UNESCAPED_UNICODE) ?>)'>
                                    <i class="bi bi-journal-text me-1"></i> 查看完整步驟
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </section>

        <!-- 分頁二：設預算買什麼 -->
        <section id="section-market" class="d-none">
            <div class="row g-4">
                <div class="col-lg-5">
                    <div class="ui-card p-4">
                        <h5 class="fw-bold mb-3"><i class="bi bi-magic me-2" style="color: var(--terracotta);"></i>不知道煮什麼？三步驟幫你配！</h5>
                        <div class="mb-4">
                            <div class="d-flex align-items-center gap-2 mb-2"><span class="step-badge">1</span><label class="fw-bold mb-0">設定本次採買預算 (NT$)</label></div>
                            <div class="d-flex gap-2 mb-2">
                                <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill flex-fill" onclick="syncBudget(100)">$100</button>
                                <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill flex-fill" onclick="syncBudget(200)">$200</button>
                                <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill flex-fill" onclick="syncBudget(350)">$350</button>
                            </div>
                            <div class="d-flex align-items-center gap-3">
                                <input type="range" class="form-range flex-grow-1" id="budgetRange" min="50" max="800" step="10" value="200" oninput="syncBudget(this.value)">
                                <input type="number" id="budgetInput" class="form-control form-control-sm fw-bold text-end" style="width: 90px;" value="200" oninput="syncBudget(this.value)">
                            </div>
                        </div>
                        <button type="button" class="btn btn-terracotta w-100 py-2 fw-bold" onclick="showToastMessage('已根據預算篩選建議！')">更新採買建議</button>
                    </div>
                </div>
                <div class="col-lg-7">
                    <div class="ui-card p-3">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <h6 class="fw-bold mb-0"><i class="bi bi-geo-alt-fill me-1" style="color: var(--sage-green);"></i>附近賣場與傳統市場 Google 地圖</h6>
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" onclick="locateUserGPS()">
                                <i class="bi bi-crosshair me-1"></i> 使用我的目前 GPS 位置
                            </button>
                        </div>

                        <!-- 快捷搜尋按鈕：一鍵切換搜尋附近不同類型的賣場 -->
                        <div class="d-flex flex-wrap gap-2 mb-2">
                            <button type="button" class="btn btn-sm btn-light border rounded-pill" onclick="searchNearbyOnMap('全聯福利中心')">
                                <i class="bi bi-shop text-success me-1"></i>搜尋附近全聯
                            </button>
                            <button type="button" class="btn btn-sm btn-light border rounded-pill" onclick="searchNearbyOnMap('傳統市場')">
                                <i class="bi bi-basket text-danger me-1"></i>搜尋傳統市場
                            </button>
                            <button type="button" class="btn btn-sm btn-light border rounded-pill" onclick="searchNearbyOnMap('超市')">
                                <i class="bi bi-cart3 text-primary me-1"></i>搜尋附近超市
                            </button>
                        </div>

                        <div id="gpsStatusText" class="small text-muted mb-2">
                            <i class="bi bi-info-circle me-1"></i>預設顯示附近區域，點擊「使用我的目前 GPS 位置」即可精準定位。
                        </div>

                        <!-- 嵌入式 Google 地圖 (免 API Key 即可使用) -->
                        <div class="ratio ratio-16x9 rounded-3 overflow-hidden border">
                            <iframe
                                id="googleMapFrame"
                                src="https://maps.google.com/maps?q=傳統市場+全聯&t=&z=14&ie=UTF8&iwloc=&output=embed"
                                style="border:0;"
                                allowfullscreen=""
                                loading="lazy"
                                referrerpolicy="no-referrer-when-downgrade">
                            </iframe>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 分頁三：大家都吃什麼？（純文字卡片，僅保留真實投稿：租屋人小潘） -->
        <section id="section-community" class="d-none">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0">大家都吃什麼？真實餐桌分享</h5>
                <button type="button" class="btn btn-community btn-sm px-3 fw-bold" data-bs-toggle="modal" data-bs-target="#shareRecipeModal">
                    <i class="bi bi-plus-circle-fill me-1"></i> 分享我的食譜
                </button>
            </div>
            <div class="row g-3" id="communityFeedGrid">
                <div class="col-md-6 col-lg-4">
                    <div class="ui-card recipe-card p-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div class="d-flex align-items-center gap-2">
                                <span class="author-avatar">潘</span>
                                <div>
                                    <div class="fw-bold small lh-1">租屋人小潘</div>
                                    <small class="text-muted" style="font-size: 0.75rem;">真實投稿分享</small>
                                </div>
                            </div>
                            <span class="badge rounded-pill" style="background-color: var(--community-gold); color: white;">省錢推薦</span>
                        </div>
                        <h6 class="fw-bold mb-1">美味清湯麵</h6>
                        <p class="small text-muted mb-0">關廟麵煮三分鐘，加入雞蛋跟香油醬油青菜少許鹽巴，在煮三分鐘就好了</p>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- 食譜詳情 Modal -->
    <div class="modal fade" id="recipeDetailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold" id="modalRecipeTitle">食譜標題</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="d-flex gap-2 mb-3" id="modalRecipeMeta"></div>
                    <h6 class="fw-bold small text-muted">所需食材：</h6>
                    <p class="small mb-3" id="modalRecipeIngredients"></p>
                    <h6 class="fw-bold small text-muted">料理步驟：</h6>
                    <div class="small" id="modalRecipeSteps" style="white-space: pre-line;"></div>
                </div>
                <div class="modal-footer border-top-0">
                    <button type="button" class="btn btn-sage w-100" data-bs-dismiss="modal">關閉</button>
                </div>
            </div>
        </div>
    </div>

    <!-- 智慧冰箱連線 Modal -->
    <div class="modal fade" id="smartFridgeModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold" style="color: #2B5B78;"><i class="bi bi-router-fill me-2"></i>連結智慧冰箱</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="list-group rounded-3">
                        <div class="list-group-item d-flex justify-content-between align-items-center py-3">
                            <div><div class="fw-bold small">Samsung Family Hub</div><small class="text-muted">Wi-Fi 偵測到 4 項食材</small></div>
                            <button type="button" class="btn btn-sm btn-sage rounded-pill px-3" onclick="syncSmartFridge('Samsung Family Hub', ['雞蛋', '高麗菜', '豬肉片', '豆腐'])">同步</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Toast 提示 -->
    <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1080;">
        <div id="uiToast" class="toast align-items-center text-bg-dark border-0 rounded-3" role="alert">
            <div class="d-flex">
                <div class="toast-body" id="uiToastBody"></div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // 由 PHP 從 MySQL ingredients 資料表注入的標準食材防呆字典
        const standardIngredients = <?= json_encode($dbIngredients, JSON_UNESCAPED_UNICODE) ?>;
        const typoCorrectionMap = { '蕃茄': '番茄', '高力菜': '高麗菜', '雞旦': '雞蛋', '豆府': '豆腐' };

        function switchMode(mode) {
            ['fridge', 'market', 'community'].forEach(k => {
                document.getElementById('section-' + k).classList.toggle('d-none', k !== mode);
                document.getElementById('tab-' + k).classList.toggle('active', k === mode);
            });
        }

        function handleIngredientTyping(raw) {
            const val = raw.trim();
            const dropdown = document.getElementById('autocompleteDropdown');
            const alertBox = document.getElementById('typoAlertBox');
            const fixBtn = document.getElementById('typoFixBtn');
            alertBox.classList.add('d-none');
            fixBtn.classList.add('d-none');

            if (!val) { dropdown.classList.add('d-none'); return; }

            if (typoCorrectionMap[val]) {
                const s = typoCorrectionMap[val];
                document.getElementById('typoAlertText').innerHTML = `您是不是想找「<strong>${s}</strong>」？`;
                fixBtn.classList.remove('d-none');
                fixBtn.onclick = () => { addIngredient(s); document.getElementById('ingredientInput').value = ''; alertBox.classList.add('d-none'); dropdown.classList.add('d-none'); };
                alertBox.classList.remove('d-none');
            }

            const matches = standardIngredients.filter(item => item.includes(val));
            dropdown.innerHTML = matches.length
                ? matches.map(m => `<div class="autocomplete-item" onclick="selectAutocompleteItem('${m}')"><span>${m}</span><small class="text-muted">標準食材</small></div>`).join('')
                : `<div class="autocomplete-item text-muted">找不到「${val}」</div>`;
            dropdown.classList.remove('d-none');
        }

        function selectAutocompleteItem(name) {
            addIngredient(name);
            document.getElementById('ingredientInput').value = '';
            document.getElementById('autocompleteDropdown').classList.add('d-none');
        }

        function addIngredient(name) {
            const list = document.getElementById('selectedIngredientsList');
            if (Array.from(list.children).some(el => el.textContent.trim() === name)) return;
            const span = document.createElement('span');
            span.className = 'selected-ingredient-badge';
            span.innerHTML = `${name} <i class="bi bi-x-circle-fill" style="cursor:pointer;" onclick="this.parentElement.remove(); updateCount();"></i>`;
            list.appendChild(span);
            updateCount();
        }

        function addIngredientFromInput() {
            const val = document.getElementById('ingredientInput').value.trim();
            if (!val) return;
            if (standardIngredients.includes(val)) {
                addIngredient(val);
                document.getElementById('ingredientInput').value = '';
                document.getElementById('autocompleteDropdown').classList.add('d-none');
            } else {
                handleIngredientTyping(val);
            }
        }

        function clearIngredients() {
            document.getElementById('selectedIngredientsList').innerHTML = '';
            updateCount();
            filterRecipesByIngredients();
        }

        function updateCount() {
            document.getElementById('selectedCount').textContent = document.getElementById('selectedIngredientsList').children.length;
        }

        function filterRecipesByIngredients() {
            const selected = Array.from(document.getElementById('selectedIngredientsList').children).map(el => el.textContent.trim());
            let visible = 0;
            document.querySelectorAll('.recipe-card-col').forEach(col => {
                const ingStr = col.getAttribute('data-ingredients');
                const show = selected.length === 0 || selected.some(item => ingStr.includes(item));
                col.style.display = show ? 'block' : 'none';
                if (show) visible++;
            });
            document.getElementById('recipeCountBadge').textContent = `共 ${visible} 道`;
            showToastMessage(`已為您篩選出 ${visible} 道符合條件的食譜！`);
        }

        function syncSmartFridge(name, items) {
            document.getElementById('selectedIngredientsList').innerHTML = '';
            items.forEach(i => addIngredient(i));
            document.getElementById('fridgeConnBadge').innerHTML = '<i class="bi bi-wifi me-1"></i>已連線';
            document.getElementById('fridgeConnText').textContent = `已同步：${name}`;
            bootstrap.Modal.getInstance(document.getElementById('smartFridgeModal')).hide();
            filterRecipesByIngredients();
        }

        function openRecipeModal(r) {
            document.getElementById('modalRecipeTitle').textContent = r.title;
            document.getElementById('modalRecipeMeta').innerHTML = `
                <span class="badge bg-light text-dark border">${r.cook_time} 分鐘</span>
                <span class="badge bg-light text-dark border">${r.appliance}</span>
                <span class="badge bg-light text-dark border">預估 $${r.estimated_cost}</span>`;
            document.getElementById('modalRecipeIngredients').textContent = r.ingredient_list || '';
            document.getElementById('modalRecipeSteps').textContent = r.steps || '';
            new bootstrap.Modal(document.getElementById('recipeDetailModal')).show();
        }

        function syncBudget(val) {
            document.getElementById('budgetInput').value = val;
            document.getElementById('budgetRange').value = val;
            document.getElementById('navBudgetValue').textContent = val;
        }

        // Google 地圖 GPS 定位與附近賣場搜尋
        let userLat = null;
        let userLng = null;

        function locateUserGPS() {
            const statusEl = document.getElementById('gpsStatusText');
            if (!navigator.geolocation) {
                statusEl.innerHTML = '<span class="text-danger"><i class="bi bi-exclamation-triangle me-1"></i>您的瀏覽器不支援 GPS 定位功能。</span>';
                return;
            }
            statusEl.innerHTML = '<span class="text-primary"><i class="bi bi-arrow-repeat me-1"></i>正在取得您的 GPS 位置...</span>';
            navigator.geolocation.getCurrentPosition(
                (position) => {
                    userLat = position.coords.latitude;
                    userLng = position.coords.longitude;
                    statusEl.innerHTML = `<span class="text-success"><i class="bi bi-check-circle me-1"></i>已成功定位！(緯度 ${userLat.toFixed(4)}, 經度 ${userLng.toFixed(4)})</span>`;
                    document.getElementById('googleMapFrame').src = `https://maps.google.com/maps?q=${userLat},${userLng}&t=&z=15&ie=UTF8&iwloc=&output=embed`;
                    showToastMessage('已定位到您的目前 GPS 位置！');
                },
                () => {
                    statusEl.innerHTML = '<span class="text-danger"><i class="bi bi-x-circle me-1"></i>無法取得位置，請確認瀏覽器已允許定位權限。</span>';
                }
            );
        }

        function searchNearbyOnMap(keyword) {
            const frame = document.getElementById('googleMapFrame');
            if (userLat !== null && userLng !== null) {
                // 若已取得 GPS 座標，直接在座標附近搜尋關鍵字
                frame.src = `https://maps.google.com/maps?q=${encodeURIComponent(keyword)}&sll=${userLat},${userLng}&t=&z=15&ie=UTF8&iwloc=&output=embed`;
            } else {
                frame.src = `https://maps.google.com/maps?q=${encodeURIComponent(keyword)}&t=&z=14&ie=UTF8&iwloc=&output=embed`;
            }
            showToastMessage(`已在地圖上搜尋附近的「${keyword}」`);
        }

        function showToastMessage(msg) {
            document.getElementById('uiToastBody').textContent = msg;
            new bootstrap.Toast(document.getElementById('uiToast')).show();
        }
    </script>
</body>
</html>