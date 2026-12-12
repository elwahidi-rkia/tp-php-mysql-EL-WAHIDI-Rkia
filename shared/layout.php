<?php
declare(strict_types=1);

function heliosSendHeaders(): void
{
    if (!headers_sent()) {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }
}

function heliosEscape(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function renderWorkplaceHeader(string $activeKey, string $basePath): void
{
    $items = [
        'dashboard' => ['label' => 'Accueil', 'href' => $basePath . 'index.php'],
        'assets'    => ['label' => 'Équipements', 'href' => $basePath . 'tp1-crud/index.php'],
        'support'   => ['label' => 'Assistance', 'href' => $basePath . 'tp2-captcha/index.php'],
        'chat'      => ['label' => 'Messagerie', 'href' => $basePath . 'tp3-chat/index.php'],
        'register'  => ['label' => 'Inscription', 'href' => $basePath . 'tp4-formulaire/index.php'],
        'member'    => ['label' => 'Espace Membre', 'href' => $basePath . 'tp5-session/index.php'],
        'upload'    => ['label' => 'Documents', 'href' => $basePath . 'tp6-upload/index.php'],
    ];
    ?>
    <header class="site-header">
        <div class="header-inner">
            <a href="<?= heliosEscape($basePath) ?>index.php" class="brand">
                <span class="brand-dot">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>
                </span>
                <span>Workplace Services</span>
            </a>

            <nav class="nav-links" aria-label="Navigation principale">
                <?php foreach ($items as $key => $item): ?>
                    <a href="<?= heliosEscape($item['href']) ?>" class="nav-item <?= $activeKey === $key ? 'active' : '' ?>">
                        <?= heliosEscape($item['label']) ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        </div>
    </header>
    <?php
}

function renderWorkplaceFooter(): void
{
    ?>
    <footer class="site-footer">
        Workplace Services · Plateforme de gestion interne &amp; services collaborateurs
    </footer>
    <?php
}
