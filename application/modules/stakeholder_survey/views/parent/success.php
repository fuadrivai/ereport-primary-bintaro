<?php
$escape = function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#9b0000">
  <title>Survey Submitted | MHIS</title>
  <style>
    * { box-sizing: border-box; }
    body { min-height: 100vh; display: grid; place-items: center; margin: 0; padding: 20px; color: #303238; background: #f5f5f5; font: 15px/1.6 "Segoe UI", Arial, sans-serif; }
    .card { width: min(100%, 620px); padding: 42px 38px; background: #fff; border: 1px solid #e4e5e7; border-radius: 18px; box-shadow: 0 14px 36px rgba(48, 24, 24, .12); text-align: center; }
    .check { width: 58px; height: 58px; display: grid; place-items: center; margin: 0 auto 18px; color: #fff; background: #668d25; border-radius: 50%; font-size: 30px; font-weight: 700; }
    h1 { margin: 0; color: #71151d; font-size: clamp(24px, 4vw, 32px); line-height: 1.25; }
    p { margin: 12px 0 24px; color: #72757a; }
    .islamic-note { margin: 24px 0; padding: 20px; background: #f8f6ef; border: 1px solid #ece6d5; border-radius: 12px; }
    .islamic-note p { margin: 8px 0; }
    .button { min-height: 48px; display: inline-flex; align-items: center; justify-content: center; padding: 0 22px; color: #fff; background: #9b0000; border-radius: 9px; font-weight: 700; text-decoration: none; }
    .button:hover { background: #780000; }
    @media (max-width: 600px) { .card { padding: 32px 20px; border-radius: 14px; } .button { width: 100%; } }
  </style>
</head>
<body>
  <main class="card">
    <div class="check" aria-hidden="true">&check;</div>
    <h1>Survey submitted successfully</h1>
    <p id="draft-clear-warning" role="alert" hidden>Browser draft storage is unavailable. The saved draft could not be removed from this tab.</p>
    <section class="islamic-note" aria-label="Islamic words of thanks and prayers for our school">
      <strong>Alhamdulillah — All praise is to Allah</strong>
      <p>Jazakumullahu khairan for your valuable feedback and for supporting our school.</p>
      <p>May Allah bless our students, families, teachers, and the whole school community; grant us beneficial knowledge; and guide us to nurture good character and success. Ameen.</p>
    </section>
    <a class="button" href="<?= $escape($report_url); ?>">View report card</a>
  </main>
  <?php if ($draft_key !== null): ?>
  <script>
    try {
      sessionStorage.removeItem(<?= json_encode($draft_key, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>);
    } catch (error) {
      document.getElementById('draft-clear-warning').hidden = false;
    }
  </script>
  <?php endif; ?>
</body>
</html>
