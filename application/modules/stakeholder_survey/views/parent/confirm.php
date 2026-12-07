<?php
$escape = function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$render_hidden = null;
$render_hidden = function ($name, $value) use (&$render_hidden, $escape) {
    if (is_array($value)) {
        foreach ($value as $key => $child) {
            $render_hidden($name . '[' . $key . ']', $child);
        }
        return;
    }

    if (is_scalar($value)) {
        echo '<input type="hidden" name="' . $escape($name) . '" value="' . $escape($value) . '">' . PHP_EOL;
    }
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#9b0000">
  <title>Confirm Survey Answers | MHIS</title>
  <style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 24px 12px; color: #303238; background: #f5f5f5; font: 15px/1.6 "Segoe UI", Arial, sans-serif; }
    .page { width: min(100%, 850px); margin: 0 auto; }
    .hero { padding: 28px 32px; color: #fff; background: linear-gradient(135deg, #930000, #a90000); border-radius: 16px 16px 0 0; text-align: center; }
    .brand { display: flex; align-items: center; justify-content: center; gap: 16px; width: fit-content; max-width: 100%; margin: 0 auto 20px; color: #fff; text-align: left; text-decoration: none; }
    .brand-mark { width: 68px; height: 68px; flex: 0 0 68px; display: flex; align-items: center; overflow: hidden; }
    .brand-mark img { display: block; width: 304px; max-width: none; height: auto; margin: 0; }
    .brand-copy { display: flex; flex-direction: column; line-height: 1.35; }
    .brand-copy strong { font-size: 15px; font-weight: 600; letter-spacing: .08em; }
    .brand-copy small { font-size: 10px; letter-spacing: .12em; }
    .brand-copy .brand-tagline { margin-top: 3px; font-size: 8px; letter-spacing: .08em; }
    .hero p { margin: 0 0 6px; color: #d3e7ad; font-size: 12px; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; }
    .hero h1 { margin: 0; font-size: clamp(24px, 4vw, 32px); line-height: 1.25; }
    .hero .subtitle { margin: 8px 0 0; color: #f6eaea; font-size: 14px; font-weight: 400; letter-spacing: normal; text-transform: none; }
    .content { padding: 26px 30px 30px; background: #fff; border-radius: 0 0 16px 16px; box-shadow: 0 14px 36px rgba(48, 24, 24, .12); }
    .respondent { margin-bottom: 20px; padding: 12px 15px; background: #f7f8f8; border: 1px solid #e4e5e7; border-radius: 10px; }
    .respondent small { display: block; color: #72757a; }
    .answer-card { margin-bottom: 12px; padding: 15px 16px; border: 1px solid #e4e5e7; border-radius: 10px; }
    .question { margin: 0 0 10px; color: #71151d; font-weight: 700; }
    .translation { display: block; color: #72757a; font-size: 12px; font-style: italic; font-weight: 400; }
    .answer { display: grid; grid-template-columns: minmax(120px, 34%) 1fr; gap: 12px; padding: 7px 0; border-top: 1px solid #f0f0f0; }
    .answer-label { color: #72757a; font-size: 13px; }
    .answer-value { overflow-wrap: anywhere; white-space: pre-wrap; }
    .actions { display: flex; justify-content: space-between; gap: 12px; margin-top: 22px; padding-top: 18px; border-top: 1px solid #e4e5e7; }
    .button { min-height: 44px; display: inline-flex; align-items: center; justify-content: center; padding: 0 18px; color: #fff; background: #9b0000; border: 0; border-radius: 8px; cursor: pointer; font: inherit; font-weight: 700; text-decoration: none; }
    .button:hover { background: #780000; }
    .button-secondary { color: #71151d; background: #fff; border: 1px solid #d9c6c8; }
    .button-secondary:hover { color: #71151d; background: #fbf5f5; }
    @media (max-width: 600px) {
      body { padding: 12px 10px; }
      .hero { padding: 24px 18px; border-radius: 13px 13px 0 0; }
      .brand { gap: 10px; margin-bottom: 16px; }
      .brand-mark { width: 56px; height: 56px; flex-basis: 56px; }
      .brand-mark img { width: 250px; }
      .brand-copy strong { font-size: 13px; }
      .brand-copy small { font-size: 9px; }
      .brand-copy .brand-tagline { font-size: 7px; }
      .content { padding: 18px 14px 20px; border-radius: 0 0 13px 13px; }
      .answer { grid-template-columns: 1fr; gap: 2px; }
      .actions { flex-direction: column-reverse; }
      .button { width: 100%; }
    }
  </style>
</head>
<body>
  <main class="page">
    <header class="hero">
      <a class="brand" href="<?= base_url(); ?>" aria-label="Mutiara Harapan Islamic School">
        <span class="brand-mark" aria-hidden="true">
          <img src="<?= base_url('aset/img/logo_MH.png'); ?>" alt="">
        </span>
        <span class="brand-copy">
          <strong>MUTIARA HARAPAN</strong>
          <small>ISLAMIC SCHOOL</small>
          <small class="brand-tagline">PRESCHOOL &bull; PRIMARY &bull; SECONDARY</small>
        </span>
      </a>
      <p>Review and confirm</p>
      <h1>Confirm your answers</h1>
      <p class="subtitle">Please check your responses before submitting the survey.</p>
    </header>
    <section class="content">
      <div class="respondent">
        <strong><?= $escape($student['nama']); ?></strong>
        <small>Class: <?= $escape($student_class !== '' ? $student_class : 'Not assigned'); ?></small>
      </div>

      <?php foreach ($answer_review as $entry): ?>
        <section class="answer-card">
          <h2 class="question">
            <?= $escape($entry['question']); ?>
            <?php if (!empty($entry['question_indonesian'])): ?>
              <span class="translation"><?= $escape($entry['question_indonesian']); ?></span>
            <?php endif; ?>
          </h2>
          <?php foreach ($entry['answers'] as $answer): ?>
            <div class="answer">
              <div class="answer-label">
                <?= $escape($answer['label']); ?>
                <?php if (!empty($answer['label_indonesian'])): ?>
                  <span class="translation"><?= $escape($answer['label_indonesian']); ?></span>
                <?php endif; ?>
              </div>
              <div class="answer-value"><?= $escape($answer['value']); ?></div>
            </div>
          <?php endforeach; ?>
        </section>
      <?php endforeach; ?>

      <form method="post" action="<?= base_url('stakeholder_survey/complete/' . (int) $survey['id']); ?>">
        <?php $render_hidden('answers', $answers); ?>
        <?php $render_hidden('matrix_answers', $matrix_answers); ?>
        <?php $render_hidden('comment_answers', $comment_answers); ?>
        <div class="actions">
          <button class="button button-secondary" type="submit"
            formaction="<?= base_url('stakeholder_survey/edit_answers/' . (int) $survey['id']); ?>">
            Edit answers
          </button>
          <button class="button" type="submit">Confirm and submit</button>
        </div>
      </form>
    </section>
  </main>
</body>
</html>
