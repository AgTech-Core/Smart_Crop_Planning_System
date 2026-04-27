<?php
// index.php - SmartCrop Landing Page
// AgTech Core | Smart Crop Planning System

$features = [
  ["icon" => "sprout",    "title" => "Crop Recommendations", "desc" => "AI-powered suggestions based on your soil, climate, and budget."],
  ["icon" => "bar-chart", "title" => "Market Prices",        "desc" => "Real-time crop prices to help you sell at the best time."],
  ["icon" => "calendar",  "title" => "Planting Calendar",    "desc" => "Know exactly when to plant for maximum yield."],
  ["icon" => "brain",     "title" => "Smart Insights",       "desc" => "Data-driven farming decisions at your fingertips."],
];

$feedbacks = [
  ["name" => "Maria Santos",   "role" => "Rice Farmer",      "text" => "SmartCrop helped me double my yield by recommending the right crop rotation schedule!", "rating" => 5],
  ["name" => "Juan Dela Cruz", "role" => "Vegetable Farmer", "text" => "The market price tracker saved me from selling my harvest too cheap. Highly recommended!", "rating" => 5],
  ["name" => "Ana Reyes",      "role" => "Corn Farmer",      "text" => "Easy to use even for someone like me who isn't tech-savvy. The planting calendar is a lifesaver.", "rating" => 4],
];

$contacts = [
  ["icon" => "facebook",  "label" => "Facebook",         "href" => "https://facebook.com/agtech"],
  ["icon" => "instagram", "label" => "Instagram",        "href" => "https://instagram.com/agtech"],
  ["icon" => "mail",      "label" => "agtech@email.com", "href" => "mailto:agtech@email.com"],
  ["icon" => "phone",     "label" => "+63 912 345 6789", "href" => "tel:+639123456789"],
];

function icon(string $name, string $cls = ''): string {
  $icons = [
    "sprout"    => '<path d="M7 20h10M10 20c5.5-2.5 8-13 3-15-3.5 1.5-6 9-3 15M4.9 9.8C7 8 10 9 11 11c-2 0-4.5-.5-6.1-1.2z"/>',
    "bar-chart" => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
    "calendar"  => '<rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
    "brain"     => '<path d="M9.5 2A2.5 2.5 0 0 1 12 4.5v15a2.5 2.5 0 0 1-4.96-.46 2.5 2.5 0 0 1-2.96-3.08 3 3 0 0 1-.34-5.58 2.5 2.5 0 0 1 1.32-4.24 2.5 2.5 0 0 1 1.98-3A2.5 2.5 0 0 1 9.5 2Z"/><path d="M14.5 2A2.5 2.5 0 0 0 12 4.5v15a2.5 2.5 0 0 0 4.96-.46 2.5 2.5 0 0 0 2.96-3.08 3 3 0 0 0 .34-5.58 2.5 2.5 0 0 0-1.32-4.24 2.5 2.5 0 0 0-1.98-3A2.5 2.5 0 0 0 14.5 2Z"/>',
    "star"      => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
    "facebook"  => '<path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>',
    "instagram" => '<rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/>',
    "mail"      => '<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/>',
    "phone"     => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.69 13a19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 3.6 2.22h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L7.91 9.91a16 16 0 0 0 6.13 6.13l.91-.91a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/>',
    "menu"      => '<line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/>',
    "x"         => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
  ];
  $path = $icons[$name] ?? '';
  return '<svg xmlns="http://www.w3.org/2000/svg" class="sc-icon ' . $cls . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $path . '</svg>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>SmartCrop — Grow Smarter</title>
  <meta name="description" content="Empowering Filipino farmers with data-driven insights, crop recommendations, and market intelligence.">
  <link rel="preconnect" href="https://fonts.googleapis.com"/>
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
  <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500;9..40,600;9..40,700&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="assets/css/indexStyle.css">
</head>
<body>

<!-- ── NAVBAR ─────────────────────────────────────────────────────── -->
<nav class="navbar" id="navbar">
  <a href="#home" class="nav-logo">
    <span style="color:#2d6a4f;">Smart</span><span style="color:#f59e0b;">crop</span>
  </a>
  <ul class="nav-links" id="nav-links">
    <li><a href="#home">Home</a></li>
    <li><a href="#about">About</a></li>
    <li><a href="#feedback">Feedback</a></li>
    <li><a href="#contact">Contact</a></li>
  </ul>
  <div class="nav-right">
    <a href="loginForm/login.php" class="btn-login">Log In</a>
    <button class="nav-toggle" id="menuToggle" aria-label="Toggle menu">
      <?= icon('menu', 'menu-icon') ?>
    </button>
  </div>
</nav>

<!-- Mobile Menu -->
<div class="mobile-menu" id="mobileMenu">
  <a href="#home" class="mobile-link">Home</a>
  <a href="#about" class="mobile-link">About</a>
  <a href="#feedback" class="mobile-link">Feedback</a>
  <a href="#contact" class="mobile-link">Contact</a>
  <a href="loginForm/login.php" class="mobile-link mobile-login">Login</a>
</div>

<!-- ── HERO ──────────────────────────────────────────────────────── -->
<section id="home" class="hero">
  <div class="hero-overlay"></div>
  <div class="hero-content">
    <h1 class="hero-title">
      <span class="hero-line1">Grow Smarter with</span>
      <span class="hero-brand">SmartCrop</span>
    </h1>
    <p class="hero-sub">
      Empowering Filipino farmers with data-driven insights, crop
      recommendations, and Better decision-making.
    </p>
  </div>
</section>

<!-- ── FEATURES ───────────────────────────────────────────────────── -->
<section class="section-features reveal" id="features">
  <div class="section-inner">
    <h2 class="section-title">Our Features</h2>
    <div class="features-grid">
      <?php foreach ($features as $f): ?>
      <div class="feature-card">
        <div class="feature-icon-wrap">
          <?= icon($f['icon'], 'feature-icon') ?>
        </div>
        <h3 class="feature-title"><?= htmlspecialchars($f['title']) ?></h3>
        <p class="feature-desc"><?= htmlspecialchars($f['desc']) ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ── QUOTE ─────────────────────────────────────────────────────── -->
<section class="section-quote reveal">
  <div class="section-inner">
    <blockquote class="quote-text">
      "The farmer is the only man in our economy who buys everything at retail, sells everything at wholesale, and pays the freight both ways."
    </blockquote>
    <p class="quote-attr">— John F. Kennedy</p>
  </div>
</section>

<!-- ── ABOUT ─────────────────────────────────────────────────────── -->
<section id="about" class="section-about reveal">
  <div class="section-inner">
    <h2 class="section-title">About SmartCrop</h2>
    <p class="about-text">
      SmartCrop is a modern agricultural technology platform designed to support Filipino farmers
      in making smarter, data-driven decisions. Our system provides personalized crop
      recommendations based on your farm's unique profile — including soil type, location,
      budget, and experience level. We combine real-time market prices, seasonal planting
      calendars, and intelligent insights to help you maximize profit while minimizing risk. Whether
      you're a seasoned farmer or just starting out, SmartCrop is your partner in growing a more
      sustainable and profitable harvest.
    </p>
  </div>
</section>

<!-- ── TESTIMONIALS ───────────────────────────────────────────────── -->
<section id="feedback" class="section-feedback reveal">
  <div class="section-inner">
    <h2 class="section-title">What Farmers Say</h2>
    <div class="feedback-grid">
      <?php foreach ($feedbacks as $f): ?>
      <div class="feedback-card">
        <div class="stars">
          <?php for ($i = 0; $i < $f['rating']; $i++): ?>
            <?= icon('star', 'star-icon') ?>
          <?php endfor; ?>
          <?php for ($i = $f['rating']; $i < 5; $i++): ?>
            <?= icon('star', 'star-icon star-empty') ?>
          <?php endfor; ?>
        </div>
        <p class="feedback-text">"<?= htmlspecialchars($f['text']) ?>"</p>
        <div class="feedback-divider"></div>
        <div class="feedback-author">
          <span class="author-name"><?= htmlspecialchars($f['name']) ?></span>
          <span class="author-role"><?= htmlspecialchars($f['role']) ?></span>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ── CONTACT ────────────────────────────────────────────────────── -->
<section id="contact" class="section-contact reveal">
  <div class="section-inner">
    <h2 class="section-title">Contact Us</h2>
    <div class="contact-grid">
      <?php foreach ($contacts as $c): ?>
      <a href="<?= htmlspecialchars($c['href']) ?>" class="contact-link" target="_blank" rel="noopener noreferrer">
        <?= icon($c['icon'], 'contact-icon') ?>
        <span><?= htmlspecialchars($c['label']) ?></span>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ── FOOTER ─────────────────────────────────────────────────────── -->
<footer class="footer">
  <div class="container">
    <p>© <?= date('Y') ?> SmartCrop. All rights reserved.</p>
  </div>
</footer>

<script src="assets/js/main.js"></script>
</body>
</html>