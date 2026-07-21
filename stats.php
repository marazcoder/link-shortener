<?php
require_once 'config.php';

$links = $pdo->query("SELECT * FROM links ORDER BY clicks DESC")->fetchAll();

// Son tıklamalar
$recentClicks = $pdo->query("SELECT c.*, l.short_code, l.original_url FROM clicks c JOIN links l ON c.link_id = l.id ORDER BY c.created_at DESC LIMIT 20")->fetchAll();

// Günlük tıklama verisi (son 7 gün)
$dailyClicks = $pdo->query("
    SELECT DATE(created_at) as date, COUNT(*) as count 
    FROM clicks 
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY DATE(created_at)
    ORDER BY date
")->fetchAll();

// Tarayıcı istatistikleri
$browsers = $pdo->query("
    SELECT 
        CASE 
            WHEN user_agent LIKE '%Chrome%' THEN 'Chrome'
            WHEN user_agent LIKE '%Firefox%' THEN 'Firefox'
            WHEN user_agent LIKE '%Safari%' THEN 'Safari'
            WHEN user_agent LIKE '%Edge%' THEN 'Edge'
            WHEN user_agent LIKE '%Opera%' THEN 'Opera'
            ELSE 'Diğer'
        END as browser,
        COUNT(*) as count
    FROM clicks
    GROUP BY browser
    ORDER BY count DESC
    LIMIT 5
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>İstatistikler - Link Kısaltma</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: linear-gradient(135deg, #0f0c29, #302b63, #24243e); min-height: 100vh; padding: 30px 20px; }
        .container { max-width: 1000px; margin: 0 auto; }
        .header { margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center; }
        .header h1 { color: #fff; font-size: 24px; }
        .card-dark { background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); border-radius: 16px; overflow: hidden; margin-bottom: 20px; }
        .card-header { padding: 16px 20px; border-bottom: 1px solid rgba(255,255,255,0.06); font-weight: 600; display: flex; justify-content: space-between; align-items: center; }
        .table-dark { --bs-table-bg: transparent; --bs-table-border-color: rgba(255,255,255,0.06); margin: 0; }
        .table-dark th { color: rgba(255,255,255,0.4); font-size: 11px; text-transform: uppercase; }
        .badge { font-weight: 500; padding: 4px 10px; border-radius: 6px; font-size: 11px; }
        .bar-chart { display: flex; align-items: flex-end; gap: 8px; height: 150px; padding: 20px; }
        .bar { flex: 1; background: linear-gradient(180deg, #3b82f6, #2563eb); border-radius: 6px 6px 0 0; min-height: 10px; position: relative; transition: all 0.3s; }
        .bar:hover { background: linear-gradient(180deg, #60a5fa, #3b82f6); }
        .bar-label { position: absolute; bottom: -24px; left: 50%; transform: translateX(-50%); color: rgba(255,255,255,0.4); font-size: 10px; white-space: nowrap; }
        .bar-value { position: absolute; top: -20px; left: 50%; transform: translateX(-50%); color: #fff; font-size: 12px; font-weight: 600; }
        .browser-bar { display: flex; align-items: center; gap: 12px; padding: 10px 20px; border-bottom: 1px solid rgba(255,255,255,0.04); }
        .browser-name { color: #fff; font-size: 14px; width: 80px; }
        .browser-track { flex: 1; height: 8px; background: rgba(255,255,255,0.08); border-radius: 4px; overflow: hidden; }
        .browser-fill { height: 100%; background: linear-gradient(90deg, #3b82f6, #8b5cf6); border-radius: 4px; }
        .browser-count { color: rgba(255,255,255,0.5); font-size: 13px; width: 60px; text-align: right; }
        .btn-back { color: rgba(255,255,255,0.5); text-decoration: none; font-size: 14px; }
        .btn-back:hover { color: #fff; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="bi bi-bar-chart"></i> İstatistikler</h1>
            <a href="index.php" class="btn-back"><i class="bi bi-arrow-left"></i> Ana Sayfa</a>
        </div>

        <!-- Link Sıralaması -->
        <div class="card-dark">
            <div class="card-header"><i class="bi bi-trophy me-2"></i>En Çok Tıklanan Linkler</div>
            <div class="card-body p-0">
                <table class="table table-dark">
                    <thead><tr><th>#</th><th>Kısa Kod</th><th>Başlık</th><th>Orijinal URL</th><th>Tıklama</th><th>Tarih</th></tr></thead>
                    <tbody>
                        <?php foreach ($links as $i => $link): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><strong style="color:#3b82f6;"><?= $link['short_code'] ?></strong></td>
                            <td><?= sanitize($link['title'] ?? '-') ?></td>
                            <td style="max-width:250px;overflow:hidden;text-overflow:ellipsis;white-space nowrap;color:rgba(255,255,255,0.5);font-size:12px;"><?= sanitize($link['original_url']) ?></td>
                            <td><span class="badge bg-info"><?= number_format($link['clicks']) ?></span></td>
                            <td style="color:rgba(255,255,255,0.4);font-size:13px;"><?= date('d.m.Y', strtotime($link['created_at'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="row g-4">
            <!-- Günlük Tıklamalar -->
            <div class="col-md-8">
                <div class="card-dark">
                    <div class="card-header"><i class="bi bi-graph-up me-2"></i>Son 7 Gün Tıklamaları</div>
                    <div class="card-body">
                        <?php
                        $maxClicks = max(array_column($dailyClicks, 'count') ?: [1]);
                        $days = ['Pzt', 'Sal', 'Çar', 'Per', 'Cum', 'Cmt', 'Paz'];
                        ?>
                        <div class="bar-chart">
                            <?php foreach ($dailyClicks as $day): ?>
                            <?php
                            $date = new DateTime($day['date']);
                            $height = ($day['count'] / $maxClicks) * 100;
                            ?>
                            <div class="bar" style="height:<?= $height ?>%;">
                                <span class="bar-value"><?= $day['count'] ?></span>
                                <span class="bar-label"><?= date('d.m', strtotime($day['date'])) ?></span>
                            </div>
                            <?php endforeach; ?>
                            <?php if (empty($dailyClicks)): ?>
                            <div style="color:rgba(255,255,255,0.3);width:100%;text-align:center;padding:40px;">Henüz veri yok</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tarayıcı İstatistikleri -->
            <div class="col-md-4">
                <div class="card-dark">
                    <div class="card-header"><i class="bi bi-browser-chrome me-2"></i>Tarayıcılar</div>
                    <div class="card-body p-0">
                        <?php
                        $maxBrowser = max(array_column($browsers, 'count') ?: [1]);
                        foreach ($browsers as $browser):
                            $width = ($browser['count'] / $maxBrowser) * 100;
                        ?>
                        <div class="browser-bar">
                            <span class="browser-name"><?= $browser['browser'] ?></span>
                            <div class="browser-track">
                                <div class="browser-fill" style="width:<?= $width ?>%;"></div>
                            </div>
                            <span class="browser-count"><?= $browser['count'] ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Son Tıklamalar -->
        <div class="card-dark">
            <div class="card-header"><i class="bi bi-clock-history me-2"></i>Son 20 Tıklama</div>
            <div class="card-body p-0">
                <table class="table table-dark">
                    <thead><tr><th>Kısa Kod</th><th>IP</th><th>Tarayıcı</th><th>Referer</th><th>Tarih</th></tr></thead>
                    <tbody>
                        <?php foreach ($recentClicks as $click): ?>
                        <tr>
                            <td><strong style="color:#3b82f6;"><?= $click['short_code'] ?></strong></td>
                            <td style="font-family:monospace;font-size:12px;"><?= $click['ip_address'] ?></td>
                            <td style="font-size:12px;"><?= substr($click['user_agent'], 0, 40) ?>...</td>
                            <td style="font-size:12px;color:rgba(255,255,255,0.5);"><?= $click['referer'] ? substr($click['referer'], 0, 30) : '-' ?></td>
                            <td style="color:rgba(255,255,255,0.4);font-size:12px;"><?= date('d.m.Y H:i', strtotime($click['created_at'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
