<?php
require_once 'config.php';

$message = '';
$linkData = null;

// Link kısaltma işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $url = trim($_POST['url'] ?? '');
    $title = trim($_POST['title'] ?? '');
    $customCode = trim($_POST['custom_code'] ?? '');

    if (empty($url)) {
        $message = '<div class="alert alert-danger">URL gerekli.</div>';
    } elseif (!filter_var($url, FILTER_VALIDATE_URL)) {
        $message = '<div class="alert alert-danger">Geçerli bir URL girin.</div>';
    } else {
        if (!empty($customCode)) {
            // Özel kod kontrolü
            $stmt = $pdo->prepare("SELECT id FROM links WHERE short_code = ?");
            $stmt->execute([$customCode]);
            if ($stmt->fetch()) {
                $message = '<div class="alert alert-danger">Bu kısa kod zaten kullanılıyor.</div>';
            } else {
                $shortCode = $customCode;
            }
        } else {
            $shortCode = generateShortCode();
            while (true) {
                $stmt = $pdo->prepare("SELECT id FROM links WHERE short_code = ?");
                $stmt->execute([$shortCode]);
                if (!$stmt->fetch()) break;
                $shortCode = generateShortCode();
            }
        }

        if (empty($message)) {
            $stmt = $pdo->prepare("INSERT INTO links (original_url, short_code, title) VALUES (?, ?, ?)");
            $stmt->execute([$url, $shortCode, $title ?: null]);
            $linkData = [
                'original_url' => $url,
                'short_code' => $shortCode,
                'short_url' => BASE_URL . '/go/' . $shortCode
            ];
            $message = '<div class="alert alert-success">Link başarıyla kısaltıldı!</div>';
        }
    }
}

// Son linkleri getir
$recentLinks = $pdo->query("SELECT * FROM links ORDER BY created_at DESC LIMIT 10")->fetchAll();

// İstatistikler
$totalLinks = $pdo->query("SELECT COUNT(*) FROM links")->fetchColumn();
$totalClicks = $pdo->query("SELECT SUM(clicks) FROM links")->fetchColumn();
$todayClicks = $pdo->query("SELECT COUNT(*) FROM clicks WHERE DATE(created_at) = CURDATE()")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Link Kısaltma Servisi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #0f0c29, #302b63, #24243e);
            min-height: 100vh;
            padding: 30px 20px;
        }
        .container { max-width: 900px; margin: 0 auto; }
        .header { text-align: center; margin-bottom: 40px; }
        .header h1 { color: #fff; font-size: 32px; margin-bottom: 8px; }
        .header h1 i { color: #3b82f6; }
        .header p { color: rgba(255,255,255,0.4); font-size: 15px; }

        .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-bottom: 30px; }
        .stat-card {
            background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1);
            border-radius: 14px; padding: 20px; text-align: center;
        }
        .stat-value { color: #fff; font-size: 28px; font-weight: 700; }
        .stat-label { color: rgba(255,255,255,0.4); font-size: 12px; text-transform: uppercase; letter-spacing: 1px; margin-top: 4px; }

        .shorten-box {
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
        }
        .form-label { color: rgba(255,255,255,0.6); font-size: 13px; }
        .form-control {
            background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.15);
            color: #fff; border-radius: 10px; padding: 12px 16px;
        }
        .form-control:focus {
            background: rgba(255,255,255,0.12); border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59,130,246,0.2); color: #fff;
        }
        .form-control::placeholder { color: rgba(255,255,255,0.3); }

        .shorten-btn {
            width: 100%; padding: 14px; font-size: 16px; font-weight: 600;
            background: linear-gradient(135deg, #3b82f6, #2563eb);
            border: none; border-radius: 12px; color: #fff; cursor: pointer;
            margin-top: 10px;
        }
        .shorten-btn:hover { transform: translateY(-2px); box-shadow: 0 10px 30px rgba(59,130,246,0.3); }

        .result-box {
            background: rgba(46,204,113,0.1); border: 1px solid rgba(46,204,113,0.2);
            border-radius: 14px; padding: 20px; margin-top: 20px; display: none;
        }
        .result-box.show { display: block; }
        .result-url {
            display: flex; align-items: center; gap: 10px;
            background: rgba(0,0,0,0.2); border-radius: 10px; padding: 12px 16px;
        }
        .result-url input {
            flex: 1; background: transparent; border: none; color: #2ecc71;
            font-size: 16px; font-weight: 600; outline: none;
        }
        .copy-btn {
            padding: 8px 16px; background: #2ecc71; border: none; border-radius: 8px;
            color: #fff; font-weight: 600; cursor: pointer; white-space: nowrap;
        }
        .copy-btn:hover { background: #27ae60; }

        .links-table {
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 16px;
            overflow: hidden;
        }
        .table-header {
            padding: 16px 20px; border-bottom: 1px solid rgba(255,255,255,0.06);
            font-weight: 600; display: flex; justify-content: space-between; align-items: center;
        }
        .table-dark { --bs-table-bg: transparent; --bs-table-border-color: rgba(255,255,255,0.06); margin: 0; }
        .table-dark th { color: rgba(255,255,255,0.4); font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; }
        .badge { font-weight: 500; padding: 4px 10px; border-radius: 6px; font-size: 11px; }
        .link-url { color: rgba(255,255,255,0.5); font-size: 12px; max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .short-link { color: #3b82f6; font-weight: 600; cursor: pointer; }
        .short-link:hover { text-decoration: underline; }

        .alert { border-radius: 10px; font-size: 14px; }

        @media (max-width: 576px) {
            .stats-grid { grid-template-columns: 1fr; }
            .header h1 { font-size: 24px; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="bi bi-link-45deg"></i> Link Kısaltma Servisi</h1>
            <p>URL'lerinizi kısaltın, tıklama istatistiklerini takip edin</p>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value"><?= number_format($totalLinks) ?></div>
                <div class="stat-label">Toplam Link</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?= number_format($totalClicks) ?></div>
                <div class="stat-label">Toplam Tıklama</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?= number_format($todayClicks) ?></div>
                <div class="stat-label">Bugünkü Tıklama</div>
            </div>
        </div>

        <div class="shorten-box">
            <?= $message ?>
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Uzun URL</label>
                    <input type="url" class="form-control" name="url" placeholder="https://example.com/very-long-url" required value="<?= sanitize($_POST['url'] ?? '') ?>">
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Başlık (isteğe bağlı)</label>
                        <input type="text" class="form-control" name="title" placeholder="Link başlığı" value="<?= sanitize($_POST['title'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Özel Kısa Kod (isteğe bağlı)</label>
                        <input type="text" class="form-control" name="custom_code" placeholder="Ör: benimlinkim" value="<?= sanitize($_POST['custom_code'] ?? '') ?>">
                    </div>
                </div>
                <button type="submit" class="shorten-btn"><i class="bi bi-lightning"></i> Linki Kısalt</button>
            </form>

            <div class="result-box <?= $linkData ? 'show' : '' ?>" id="resultBox">
                <div class="result-url">
                    <input type="text" id="shortUrl" value="<?= $linkData['short_url'] ?? '' ?>" readonly>
                    <button class="copy-btn" onclick="copyUrl()"><i class="bi bi-clipboard"></i> Kopyala</button>
                </div>
                <div style="color:rgba(255,255,255,0.4);font-size:12px;margin-top:10px;">
                    Orijinal: <?= sanitize($linkData['original_url'] ?? '') ?>
                </div>
            </div>
        </div>

        <div class="links-table">
            <div class="table-header">
                <span><i class="bi bi-clock-history me-2"></i>Son Linkler</span>
                <a href="stats.php" class="btn btn-sm btn-outline-light" style="border-radius:8px;">Tümünü Gör</a>
            </div>
            <table class="table table-dark mb-0">
                <thead>
                    <tr>
                        <th>Kısa Link</th>
                        <th>Orijinal URL</th>
                        <th>Başlık</th>
                        <th>Tıklama</th>
                        <th>Tarih</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentLinks as $link): ?>
                    <tr>
                        <td>
                            <span class="short-link" onclick="copyShort('<?= BASE_URL ?>/go/<?= $link['short_code'] ?>')">
                                <?= $link['short_code'] ?>
                            </span>
                        </td>
                        <td><div class="link-url" title="<?= sanitize($link['original_url']) ?>"><?= sanitize($link['original_url']) ?></div></td>
                        <td><?= sanitize($link['title'] ?? '-') ?></td>
                        <td><span class="badge bg-info"><?= number_format($link['clicks']) ?></span></td>
                        <td style="color:rgba(255,255,255,0.4);font-size:13px;"><?= timeAgo($link['created_at']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
    function copyUrl() {
        const input = document.getElementById('shortUrl');
        navigator.clipboard.writeText(input.value).then(() => {
            const btn = document.querySelector('.copy-btn');
            btn.innerHTML = '<i class="bi bi-check"></i> Kopyalandı!';
            setTimeout(() => btn.innerHTML = '<i class="bi bi-clipboard"></i> Kopyala', 2000);
        });
    }
    function copyShort(url) {
        navigator.clipboard.writeText(url).then(() => alert('Link kopyalandı: ' + url));
    }
    </script>
</body>
</html>
