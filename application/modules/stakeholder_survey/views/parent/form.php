<?php
$escape = function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$year_start = substr($tahun['tahun'], 0, 4);
$semester = substr($tahun['tahun'], -1);
$academic_year = $year_start . '/' . ((int) $year_start + 1);
$old_answers = is_array($old_answers) ? $old_answers : array();
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#9b0000">
  <title><?= $escape($survey['title']); ?> | MHIS</title>
  <style>
    :root {
      --navy: #71151d;
      --navy-soft: #9b0000;
      --green: #8fb83e;
      --green-dark: #668d25;
      --ink: #303238;
      --muted: #72757a;
      --line: #e4e5e7;
      --paper: #fff;
      --page: #f5f5f5;
      --maroon: #9b0000;
      --danger: #a43838;
    }

    * {
      box-sizing: border-box;
    }

    body {
      margin: 0;
      color: var(--ink);
      background: var(--page);
      font: 15px/1.6 "Segoe UI", Arial, sans-serif;
    }

    .brand {
      position: relative;
      z-index: 1;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 16px;
      width: fit-content;
      max-width: 100%;
      margin: 0 auto 20px;
      color: #fff;
      text-align: left;
      text-decoration: none;
    }

    .brand-mark {
      width: 78px;
      height: 78px;
      flex: 0 0 78px;
      display: flex;
      align-items: center;
      overflow: hidden;
    }

    .brand-mark img {
      display: block;
      width: 350px;
      max-width: none;
      height: auto;
      margin: 0;
    }

    .brand-copy {
      display: flex;
      flex-direction: column;
      line-height: 1.35;
    }

    .brand-copy strong {
      font-size: 17px;
      font-weight: 600;
      letter-spacing: .08em;
    }

    .brand-copy small {
      font-size: 11px;
      letter-spacing: .12em;
    }

    .brand-copy .brand-tagline {
      margin-top: 3px;
      font-size: 9px;
      letter-spacing: .08em;
    }

    .page {
      width: min(100% - 52px, 990px);
      margin: 42px auto 56px;
    }

    .hero {
      position: relative;
      overflow: hidden;
      padding: 38px 38px 34px;
      color: #fff;
      background: linear-gradient(135deg, #930000, #a90000);
      border-radius: 22px 22px 0 0;
      text-align: center;
    }

    .hero:after {
      content: "";
      position: absolute;
      width: 240px;
      height: 240px;
      right: -72px;
      top: -135px;
      border: 34px solid rgba(255, 255, 255, .09);
      border-radius: 50%;
    }

    .eyebrow {
      margin: 0 0 10px;
      color: #d3e7ad;
      font-size: 12px;
      font-weight: 700;
      letter-spacing: .12em;
      text-transform: uppercase;
    }

    h1 {
      position: relative;
      z-index: 1;
      margin: 0;
      font-size: clamp(25px, 4vw, 36px);
      line-height: 1.25;
    }

    .hero-description {
      position: relative;
      z-index: 1;
      max-width: 700px;
      margin: 12px auto 0;
      color: #f6eaea;
    }

    .period {
      position: relative;
      z-index: 1;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      margin-top: 21px;
      padding: 7px 12px;
      color: #fff;
      background: rgba(255, 255, 255, .12);
      border: 1px solid rgba(255, 255, 255, .2);
      border-radius: 999px;
      font-size: 13px;
    }

    .form-shell {
      padding: 30px 38px 38px;
      background: var(--paper);
      border-radius: 0 0 22px 22px;
      box-shadow: 0 14px 36px rgba(48, 24, 24, .12);
    }

    .respondent {
      display: flex;
      align-items: center;
      gap: 12px;
      margin-bottom: 24px;
      padding: 14px 16px;
      background: #f7f9fa;
      border: 1px solid var(--line);
      border-radius: 12px;
    }

    .avatar {
      width: 40px;
      height: 40px;
      display: grid;
      flex: 0 0 40px;
      place-items: center;
      color: var(--navy);
      background: #e8f0d9;
      border-radius: 50%;
      font-weight: 700;
    }

    .respondent small {
      display: block;
      color: var(--muted);
      font-size: 12px;
    }

    .progress-card {
      margin-bottom: 24px;
      padding: 16px 18px;
      border: 1px solid var(--line);
      border-radius: 12px;
    }

    .progress-copy {
      display: flex;
      justify-content: space-between;
      gap: 12px;
      margin-bottom: 9px;
      color: var(--muted);
      font-size: 13px;
    }

    .progress-copy strong {
      color: var(--navy);
    }

    .progress-track {
      height: 7px;
      overflow: hidden;
      background: #edf1f3;
      border-radius: 8px;
    }

    .progress-value {
      width: 0;
      height: 100%;
      background: linear-gradient(90deg, var(--green), #b2d16e);
      border-radius: inherit;
      transition: width .2s ease;
    }

    .alert {
      margin: 0 0 22px;
      padding: 13px 15px;
      color: var(--danger);
      background: #fff3f1;
      border: 1px solid #f0d4cf;
      border-radius: 10px;
    }

    .question-card {
      min-width: 0;
      margin: 0 0 15px;
      padding: 20px;
      border: 1px solid var(--line);
      border-radius: 13px;
      transition: border-color .16s ease, box-shadow .16s ease;
    }

    .question-card:focus-within {
      border-color: #b6cc8b;
      box-shadow: 0 0 0 3px rgba(143, 184, 62, .1);
    }

    .question-title {
      display: flex;
      align-items: flex-start;
      margin: 0 0 16px;
      color: var(--navy);
      font-size: 16px;
      font-weight: 650;
    }

    .question-copy,
    .choice-copy {
      display: flex;
      flex-direction: column;
      align-items: flex-start;
    }

    .indonesian-copy {
      display: block;
      margin-top: 3px;
      color: var(--muted);
      font-size: 12px;
      font-style: italic;
      font-weight: 400;
      line-height: 1.4;
    }

    .required {
      margin-left: 4px;
      color: #bc4e48;
    }

    .optional {
      display: inline-block;
      margin-left: 7px;
      color: var(--muted);
      font-size: 12px;
      font-weight: 400;
    }

    .rating-options {
      display: grid;
      grid-template-columns: repeat(5, minmax(48px, 1fr));
      gap: 9px;
    }

    .rating-option,
    .choice-option {
      position: relative;
      display: block;
      cursor: pointer;
    }

    .rating-option input,
    .choice-option input {
      position: absolute;
      width: 1px;
      height: 1px;
      opacity: 0;
    }

    .rating-option span {
      min-height: 58px;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 1px;
      color: #44566a;
      background: #fff;
      border: 1px solid var(--line);
      border-radius: 10px;
      font-size: 17px;
      font-weight: 700;
      transition: all .15s ease;
    }

    .rating-option small {
      color: var(--muted);
      font-size: 10px;
      font-weight: 500;
    }

    .rating-option small.indonesian-copy {
      font-size: 9px;
      font-style: italic;
      font-weight: 400;
    }

    .rating-option input:checked+span,
    .choice-option input:checked+span {
      color: var(--navy);
      background: #f4f8eb;
      border-color: var(--green);
      box-shadow: inset 0 0 0 1px var(--green);
    }

    .rating-option input:focus-visible+span,
    .choice-option input:focus-visible+span {
      outline: 3px solid rgba(143, 184, 62, .35);
      outline-offset: 2px;
    }

    .rating-scale {
      display: flex;
      justify-content: space-between;
      margin-top: 8px;
      color: var(--muted);
      font-size: 12px;
    }

    .matrix-scroll {
      overflow-x: auto;
      margin: 0 -2px;
    }

    .matrix-table {
      width: 100%;
      min-width: 620px;
      border-collapse: separate;
      border-spacing: 0;
      font-size: 13px;
    }

    .matrix-table th,
    .matrix-table td {
      padding: 10px 8px;
      text-align: center;
      border-bottom: 1px solid var(--line);
    }

    .matrix-table th:first-child,
    .matrix-table td:first-child {
      width: 42%;
      text-align: left;
    }

    .matrix-table thead th {
      color: var(--navy);
      background: #f7f9fa;
      font-weight: 600;
      vertical-align: top;
    }

    .matrix-table input[type="radio"] {
      width: 18px;
      height: 18px;
      accent-color: var(--green-dark);
    }

    .matrix-item-copy {
      display: flex;
      flex-direction: column;
      gap: 3px;
    }

    .matrix-item-copy .indonesian-copy,
    .matrix-table th .indonesian-copy {
      font-size: 11px;
      text-align: inherit;
    }

    .matrix-comment {
      margin-top: 18px;
    }

    .matrix-comment label {
      display: block;
      margin-bottom: 8px;
      color: var(--navy);
      font-weight: 600;
    }

    @media (max-width: 700px) {
      .matrix-scroll {
        overflow: visible;
        margin: 0;
      }

      .matrix-table,
      .matrix-table tbody {
        display: block;
        width: 100%;
        min-width: 0;
      }

      .matrix-table thead {
        display: none;
      }

      .matrix-table tr[data-matrix-item] {
        display: block;
        margin-bottom: 9px;
        padding: 10px 12px;
        background: #fff;
        border: 1px solid var(--line);
        border-radius: 9px;
      }

      .matrix-table th:first-child,
      .matrix-table td:first-child {
        width: auto;
        text-align: left;
      }

      .matrix-table tr[data-matrix-item] th {
        display: block;
        padding: 0 0 8px;
        border-bottom: 1px solid var(--line);
      }

      .matrix-table tr[data-matrix-item] td {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 8px 2px;
        text-align: left;
        border-bottom: 1px solid #f0f0f0;
      }

      .matrix-table tr[data-matrix-item] td:last-child {
        border-bottom: 0;
      }

      .matrix-table tr[data-matrix-item] td:before {
        content: attr(data-rating-label);
        flex: 1;
        color: #394d60;
        font-size: 12px;
        line-height: 1.35;
      }

      .matrix-table input[type="radio"] {
        flex: 0 0 18px;
        margin: 0 2px;
      }

      .ranked-choice {
        grid-template-columns: 1fr;
        gap: 5px;
      }
    }

    .choice-list {
      display: grid;
      gap: 9px;
    }

    .choice-option>span {
      min-height: 48px;
      display: flex;
      align-items: center;
      gap: 11px;
      padding: 10px 13px;
      color: #394d60;
      background: #fff;
      border: 1px solid var(--line);
      border-radius: 10px;
      transition: all .15s ease;
    }

    .choice-mark {
      width: 17px;
      height: 17px;
      flex: 0 0 17px;
      border: 1.5px solid #aeb9c4;
      border-radius: 50%;
    }

    .choice-copy {
      line-height: 1.4;
    }

    .choice-option input:checked+span .choice-mark {
      border: 5px solid var(--green);
    }

    .checkbox-question .choice-mark {
      border-radius: 4px;
    }

    .checkbox-question .choice-option input:checked+span .choice-mark {
      display: flex;
      align-items: center;
      justify-content: center;
      border: 0;
      background: var(--green);
    }

    .checkbox-question .choice-option input:checked+span .choice-mark:after {
      content: "";
      width: 8px;
      height: 4px;
      margin-top: -2px;
      border-left: 2px solid #fff;
      border-bottom: 2px solid #fff;
      transform: rotate(-45deg);
    }

    .checkbox-guidance {
      display: flex;
      justify-content: space-between;
      gap: 12px;
      margin: 0 0 10px;
      color: var(--muted);
      font-size: 13px;
    }

    .ranked-choice-list {
      display: grid;
      gap: 10px;
    }

    .ranked-choice {
      display: grid;
      grid-template-columns: minmax(130px, .35fr) minmax(0, 1fr);
      align-items: center;
      gap: 12px;
      color: var(--ink);
      font-weight: 600;
    }

    .ranked-choice select {
      width: 100%;
      min-height: 46px;
      padding: 9px 12px;
      color: var(--ink);
      background: #fff;
      border: 1px solid #dce4ea;
      border-radius: 10px;
      font: inherit;
      font-weight: 400;
    }

    .ranked-choice select:focus {
      outline: 0;
      border-color: var(--green);
      box-shadow: 0 0 0 3px rgba(143, 184, 62, .12);
    }

    .checkbox-error {
      display: none;
      margin: 8px 0 0;
      color: var(--danger);
      font-size: 13px;
    }

    .checkbox-error.is-visible {
      display: block;
    }

    textarea {
      width: 100%;
      min-height: 116px;
      resize: vertical;
      padding: 12px 14px;
      color: var(--ink);
      background: #fff;
      border: 1px solid #dce4ea;
      border-radius: 10px;
      font: inherit;
    }

    textarea:focus {
      outline: 0;
      border-color: var(--green);
      box-shadow: 0 0 0 3px rgba(143, 184, 62, .12);
    }

    .character-count {
      margin-top: 5px;
      color: var(--muted);
      text-align: right;
      font-size: 12px;
    }

    .submit-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 20px;
      margin-top: 24px;
      padding-top: 22px;
      border-top: 1px solid var(--line);
    }

    .privacy-note {
      max-width: 390px;
      color: var(--muted);
      font-size: 12px;
    }

    .submit-button {
      min-height: 48px;
      padding: 0 23px;
      color: #fff;
      background: var(--maroon);
      border: 0;
      border-radius: 10px;
      box-shadow: 0 5px 12px rgba(141, 0, 0, .2);
      cursor: pointer;
      font: inherit;
      font-weight: 700;
      transition: background .15s ease, transform .15s ease;
    }

    .submit-button:hover {
      background: #780000;
      transform: translateY(-1px);
    }

    .footer {
      padding-top: 20px;
      color: #82909c;
      text-align: center;
      font-size: 12px;
    }

    @media (max-width: 600px) {
      .page {
        width: calc(100% - 20px);
        margin: 20px auto 30px;
      }

      .hero {
        padding: 30px 20px 26px;
        border-radius: 16px 16px 0 0;
      }

      .brand {
        gap: 11px;
        margin-bottom: 16px;
      }

      .brand-mark {
        width: 66px;
        height: 66px;
        flex-basis: 66px;
      }

      .brand-mark img {
        width: 278px;
      }

      .brand-copy strong {
        font-size: 13px;
        letter-spacing: .05em;
      }

      .brand-copy small {
        font-size: 9px;
      }

      .brand-copy .brand-tagline {
        font-size: 7px;
      }

      .hero-description {
        font-size: 14px;
      }

      .form-shell {
        padding: 20px 14px 24px;
        border-radius: 0 0 16px 16px;
      }

      .question-card {
        padding: 16px 13px;
      }

      .question-title {
        gap: 9px;
        font-size: 15px;
      }

      .rating-options {
        gap: 5px;
      }

      .rating-option span {
        min-height: 52px;
        border-radius: 8px;
      }

      .rating-option small {
        font-size: 9px;
      }

      .submit-row {
        align-items: stretch;
        flex-direction: column;
        gap: 12px;
      }

      .submit-button {
        width: 100%;
      }
    }
  </style>
</head>

<body>
  <main class="page">
    <section class="hero">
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
      <p class="eyebrow">Your feedback matters</p>
      <h1><?= $escape($survey['title']); ?></h1>
      <?php if (!empty($survey['description'])): ?>
      <p class="hero-description"><?= nl2br($escape($survey['description'])); ?></p>
      <?php else: ?>
      <p class="hero-description">Your feedback helps us continue improving our learning experience and school
        community.</p>
      <?php endif; ?>
      <span class="period">
        <?= $escape($report_type); ?> Report
        <span aria-hidden="true">&bull;</span>
        Semester <?= $escape($semester); ?>, <?= $escape($academic_year); ?>
      </span>
    </section>

    <section class="form-shell">
      <div class="respondent">
        <div class="avatar" aria-hidden="true"><?= $escape(strtoupper(substr($student['nama'], 0, 1))); ?></div>
        <div>
          <strong><?= $escape($student['nama']); ?></strong>
          <small>Class: <?= $escape($student_class !== '' ? $student_class : 'Not assigned'); ?></small>
        </div>
      </div>

      <div class="progress-card" aria-live="polite">
        <div class="progress-copy">
          <strong>Your progress</strong>
          <span><span id="answered-count">0</span> of <?= count($questions); ?> answered</span>
        </div>
        <div class="progress-track">
          <div class="progress-value" id="progress-value"></div>
        </div>
      </div>

      <?php if (!empty($survey_error)): ?>
      <div class="alert" role="alert"><?= $escape($survey_error); ?></div>
      <?php endif; ?>
      <div id="draft-notice" class="alert" role="status" aria-live="polite" hidden></div>

      <form id="survey-form" method="post"
        action="<?= base_url('stakeholder_survey/submit/' . (int) $survey['id']); ?>">
        <input type="hidden" name="report_type" value="<?= $escape($report_type); ?>">

        <?php foreach ($questions as $question): ?>
        <fieldset
          class="question-card <?= $question['question_type'] === 'CHECKBOX' ? 'checkbox-question' : ''; ?> <?= $question['question_type'] === 'RATING_MATRIX' ? 'matrix-question' : ''; ?>"
          data-question data-question-id="<?= (int) $question['id']; ?>"
          data-question-hash="<?= $escape($draft_question_hashes[(int) $question['id']]); ?>"
          <?= $question['question_type'] === 'RATING_MATRIX' ? 'data-matrix-required="' . $question['is_required'] . '"' : ''; ?>>
          <legend class="question-title">
            <span>
              <span class="question-copy">
                <span>
                  <?= $escape($question['question']); ?>
                  <?php if ($question['is_required'] === 'Y'): ?>
                  <span class="required" aria-label="required">*</span>
                  <?php else: ?>
                  <span class="optional">Optional</span>
                  <?php endif; ?>
                </span>
                <?php if (!empty($question['question_indonesian'])): ?>
                <small class="indonesian-copy"><?= $escape($question['question_indonesian']); ?></small>
                <?php endif; ?>
              </span>
            </span>
          </legend>

          <?php if ($question['question_type'] === 'RATING_MATRIX'): ?>
          <div class="matrix-scroll">
            <table class="matrix-table">
              <thead>
                <tr>
                  <th></th>
                  <?php foreach ($question['options'] as $rating_index => $rating_option): ?>
                  <th>
                    <?= $rating_index + 1; ?><br>
                    <?= $escape($rating_option['option_label']); ?>
                    <?php if (!empty($rating_option['option_label_indonesian'])): ?>
                    <small class="indonesian-copy"><?= $escape($rating_option['option_label_indonesian']); ?></small>
                    <?php endif; ?>
                  </th>
                  <?php endforeach; ?>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($question['items'] as $item): ?>
                <tr data-matrix-item>
                  <th scope="row">
                    <span class="matrix-item-copy">
                      <span><?= $escape($item['item_label']); ?></span>
                      <?php if (!empty($item['item_label_indonesian'])): ?>
                      <small class="indonesian-copy"><?= $escape($item['item_label_indonesian']); ?></small>
                      <?php endif; ?>
                    </span>
                  </th>
                  <?php foreach ($question['options'] as $rating_index => $rating_option): ?>
                  <?php
                            $rating = $rating_index + 1;
                            $old_rating = isset($old_matrix_answers[$question['id']][$item['id']])
                              ? (int) $old_matrix_answers[$question['id']][$item['id']]
                              : 0;
                            $input_id = 'q' . (int) $question['id'] . '-item-' . (int) $item['id'] . '-rating-' . $rating;
                          ?>
                  <td
                    data-rating-label="<?= $escape($rating_option['option_label'] . (!empty($rating_option['option_label_indonesian']) ? ' / ' . $rating_option['option_label_indonesian'] : '')); ?>">
                    <input id="<?= $input_id; ?>" type="radio"
                      name="matrix_answers[<?= (int) $question['id']; ?>][<?= (int) $item['id']; ?>]"
                      value="<?= $rating; ?>"
                      aria-label="<?= $escape($item['item_label'] . ': ' . $rating_option['option_label']); ?>"
                      <?= $old_rating === $rating ? 'checked' : ''; ?>
                      <?= $question['is_required'] === 'Y' ? 'required' : ''; ?>>
                  </td>
                  <?php endforeach; ?>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php
                $comment_prompt = !empty($question['comment_prompt'])
                  ? $question['comment_prompt']
                  : 'Which service needs the most improvement, and what would you suggest?';
                $comment_prompt_indonesian = !empty($question['comment_prompt_indonesian'])
                  ? $question['comment_prompt_indonesian']
                  : '';
                $comment_answer = isset($old_answers[$question['id']]) ? $old_answers[$question['id']] : '';
              ?>
          <div class="matrix-comment">
            <label for="q<?= (int) $question['id']; ?>-comment">
              <?= $escape($comment_prompt); ?>
              <?php if ($comment_prompt_indonesian !== ''): ?>
              <small class="indonesian-copy"><?= $escape($comment_prompt_indonesian); ?></small>
              <?php endif; ?>
              <small class="optional">Optional</small>
            </label>
            <textarea id="q<?= (int) $question['id']; ?>-comment" name="answers[<?= (int) $question['id']; ?>]" rows="4"
              placeholder="Share your suggestion here..."
              <?= !empty($question['max_length']) ? 'maxlength="' . (int) $question['max_length'] . '"' : ''; ?>><?= $escape($comment_answer); ?></textarea>
            <?php if (!empty($question['max_length'])): ?>
            <div class="character-count"><span data-character-count>0</span> / <?= (int) $question['max_length']; ?>
              characters</div>
            <?php endif; ?>
          </div>

          <?php elseif ($question['question_type'] === 'RATING'): ?>
          <?php $rating_scale = count($question['options']); ?>
          <div class="rating-options" style="grid-template-columns: repeat(<?= $rating_scale; ?>, minmax(48px, 1fr));">
            <?php
                  foreach ($question['options'] as $rating_index => $rating_option):
                    $rating = $rating_index + 1;
                    $checked = isset($old_answers[$question['id']]) && (int) $old_answers[$question['id']] === $rating;
                    $input_id = 'q' . (int) $question['id'] . '-rating-' . $rating;
                ?>
            <label class="rating-option" for="<?= $input_id; ?>">
              <input id="<?= $input_id; ?>" type="radio" name="answers[<?= (int) $question['id']; ?>]"
                value="<?= $rating; ?>" <?= $checked ? 'checked' : ''; ?>
                <?= $question['is_required'] === 'Y' ? 'required' : ''; ?>>
              <span>
                <?= $rating; ?>
                <small><?= $escape($rating_option['option_label']); ?></small>
                <?php if (!empty($rating_option['option_label_indonesian'])): ?>
                <small class="indonesian-copy"><?= $escape($rating_option['option_label_indonesian']); ?></small>
                <?php endif; ?>
              </span>
            </label>
            <?php endforeach; ?>
          </div>

          <?php elseif ($question['question_type'] === 'CHECKBOX'): ?>
          <?php
                $minimum_choices = $question['min_choices'] === null ? 0 : (int) $question['min_choices'];
                if ($question['is_required'] === 'Y') {
                  $minimum_choices = max(1, $minimum_choices);
                }
                $maximum_choices = $question['max_choices'] === null ? '' : (int) $question['max_choices'];
                $is_ranked = isset($question['is_ranked']) && $question['is_ranked'] === 'Y';
              ?>
          <div class="checkbox-group" data-checkbox-min="<?= $minimum_choices; ?>"
            data-checkbox-max="<?= $maximum_choices; ?>" <?= $is_ranked ? 'data-ranked-checkbox="Y"' : ''; ?>>
            <div class="checkbox-guidance">
              <span>
                <?php if ($is_ranked): ?>
                Rank exactly <?= $maximum_choices; ?> options. Rank 1 is the most important.
                <?php elseif ($minimum_choices > 0 && $maximum_choices !== ''): ?>
                Choose <?= $minimum_choices; ?> to <?= $maximum_choices; ?> options.
                <?php elseif ($minimum_choices > 0): ?>
                Choose at least <?= $minimum_choices; ?> option(s).
                <?php elseif ($maximum_choices !== ''): ?>
                Choose up to <?= $maximum_choices; ?> option(s).
                <?php else: ?>
                Choose any number of options.
                <?php endif; ?>
              </span>
              <span><span data-checkbox-count>0</span> selected</span>
            </div>
            <?php
                  $old_checkbox_answers = isset($old_answers[$question['id']])
                    ? (is_array($old_answers[$question['id']]) ? $old_answers[$question['id']] : explode(',', (string) $old_answers[$question['id']]))
                    : array();
                ?>
            <?php if ($is_ranked): ?>
            <div class="ranked-choice-list">
              <?php for ($rank = 1; $rank <= (int) $maximum_choices; $rank++): ?>
              <?php $ranked_option_id = isset($old_checkbox_answers[$rank - 1]) ? (string) $old_checkbox_answers[$rank - 1] : ''; ?>
              <label class="ranked-choice">
                  <span>Rank <?= $rank; ?><?= $rank === 1 ? ' (most important)' : ''; ?></span>
                  <select name="answers[<?= (int) $question['id']; ?>][]" data-ranked-select
                    aria-label="Rank <?= $rank; ?> option"
                    <?= $question['is_required'] === 'Y' ? 'required' : ''; ?>>
                    <option value="">Choose an option</option>
                    <?php foreach ($question['options'] as $option): ?>
                    <?php $option_value = (string) $option['id']; ?>
                    <option value="<?= (int) $option['id']; ?>" <?= $ranked_option_id === $option_value ? 'selected' : ''; ?>>
                      <?= $escape($option['option_label']); ?><?= !empty($option['option_label_indonesian']) ? ' / ' . $escape($option['option_label_indonesian']) : ''; ?>
                    </option>
                    <?php endforeach; ?>
                  </select>
              </label>
              <?php endfor; ?>
            </div>
            <?php else: ?>
            <?php foreach ($question['options'] as $option): ?>
            <?php
                      $input_id = 'q' . (int) $question['id'] . '-checkbox-' . (int) $option['id'];
                      $checked = in_array((string) $option['id'], array_map('strval', $old_checkbox_answers), true);
                    ?>
            <label class="choice-option" for="<?= $input_id; ?>">
              <input id="<?= $input_id; ?>" type="checkbox" name="answers[<?= (int) $question['id']; ?>][]"
                  value="<?= (int) $option['id']; ?>" <?= $checked ? 'checked' : ''; ?>>
              <span>
                  <i class="choice-mark" aria-hidden="true"></i>
                  <span class="choice-copy">
                    <span><?= $escape($option['option_label']); ?></span>
                    <?php if (!empty($option['option_label_indonesian'])): ?>
                    <small class="indonesian-copy"><?= $escape($option['option_label_indonesian']); ?></small>
                    <?php endif; ?>
                  </span>
              </span>
            </label>
            <?php endforeach; ?>
            <?php endif; ?>
            <p class="checkbox-error" data-checkbox-error role="alert"></p>
          </div>

          <?php elseif ($question['question_type'] === 'RADIO'): ?>
          <div class="choice-list">
            <?php foreach ($question['options'] as $option): ?>
            <?php
                    $input_id = 'q' . (int) $question['id'] . '-option-' . (int) $option['id'];
                    $checked = isset($old_answers[$question['id']]) && (int) $old_answers[$question['id']] === (int) $option['id'];
                  ?>
            <label class="choice-option" for="<?= $input_id; ?>">
              <input id="<?= $input_id; ?>" type="radio" name="answers[<?= (int) $question['id']; ?>]"
                value="<?= (int) $option['id']; ?>" <?= $checked ? 'checked' : ''; ?>
                <?= $question['is_required'] === 'Y' ? 'required' : ''; ?>>
              <span>
                <i class="choice-mark" aria-hidden="true"></i>
                <span class="choice-copy">
                  <span><?= $escape($option['option_label']); ?></span>
                  <?php if (!empty($option['option_label_indonesian'])): ?>
                  <small class="indonesian-copy"><?= $escape($option['option_label_indonesian']); ?></small>
                  <?php endif; ?>
                </span>
              </span>
            </label>
            <?php endforeach; ?>
          </div>
          <?php if (!empty($question['comment_prompt'])): ?>
          <?php $old_comment = isset($old_comment_answers[$question['id']]) && is_scalar($old_comment_answers[$question['id']]) ? $old_comment_answers[$question['id']] : ''; ?>
          <div class="matrix-comment">
            <label for="q<?= (int) $question['id']; ?>-reason">
              <?= $escape($question['comment_prompt']); ?>
              <?php if (!empty($question['comment_prompt_indonesian'])): ?>
              <small class="indonesian-copy"><?= $escape($question['comment_prompt_indonesian']); ?></small>
              <?php endif; ?>
              <small class="optional">Required when an option is selected</small>
            </label>
            <textarea id="q<?= (int) $question['id']; ?>-reason"
              name="comment_answers[<?= (int) $question['id']; ?>]" rows="4"
              maxlength="<?= !empty($question['max_length']) ? (int) $question['max_length'] : 2000; ?>"
              placeholder="Explain your choice..." data-radio-reason
              <?= $question['is_required'] === 'Y' ? 'required' : ''; ?>><?= $escape($old_comment); ?></textarea>
            <div class="character-count"><span data-character-count>0</span> / <?= !empty($question['max_length']) ? (int) $question['max_length'] : 2000; ?> characters</div>
          </div>
          <?php endif; ?>

          <?php else: ?>
          <?php $answer = isset($old_answers[$question['id']]) ? $old_answers[$question['id']] : ''; ?>
          <textarea name="answers[<?= (int) $question['id']; ?>]" rows="4" placeholder="Share your thoughts here..."
            <?= !empty($question['max_length']) ? 'maxlength="' . (int) $question['max_length'] . '"' : ''; ?>
            <?= $question['is_required'] === 'Y' ? 'required' : ''; ?>><?= $escape($answer); ?></textarea>
          <?php if (!empty($question['max_length'])): ?>
          <div class="character-count"><span data-character-count>0</span> / <?= (int) $question['max_length']; ?>
            characters</div>
          <?php endif; ?>
          <?php endif; ?>
        </fieldset>
        <?php endforeach; ?>

        <div class="submit-row">
          <p class="privacy-note">Your answers are submitted securely and will help the school improve its programs and
            services.</p>
          <button class="submit-button" type="submit">Review answers <span aria-hidden="true">&rarr;</span></button>
        </div>
      </form>
    </section>

    <footer class="footer">Mutiara Harapan Islamic School &nbsp;&bull;&nbsp; MHIS E-Report</footer>
  </main>

  <script>
    (function () {
      var questions = document.querySelectorAll('[data-question]');
      var answeredCount = document.getElementById('answered-count');
      var progressValue = document.getElementById('progress-value');
      var draftKey = <?= json_encode($draft_key, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
      var serverAnswers = <?= $draft_server_answers ? 'true' : 'false'; ?>;
      var draftNotice = document.getElementById('draft-notice');
      var storageAvailable = true;

      function showDraftNotice(message) {
        draftNotice.textContent = message;
        draftNotice.hidden = false;
      }

      function storageFailed() {
        storageAvailable = false;
        showDraftNotice('Browser draft storage is unavailable. Your answers will not be saved after a refresh.');
      }

      function controlsFor(question) {
        return Array.prototype.slice.call(question.querySelectorAll('input, select, textarea'));
      }

      function saveDraft() {
        if (!storageAvailable) return;
        var draft = { version: 1, questions: {} };
        questions.forEach(function (question) {
          var id = question.getAttribute('data-question-id');
          draft.questions[id] = {
            hash: question.getAttribute('data-question-hash'),
            controls: controlsFor(question).map(function (control) {
              return {
                name: control.name,
                type: control.type,
                value: control.value,
                checked: control.type === 'checkbox' || control.type === 'radio' ? control.checked : null
              };
            })
          };
        });
        try {
          sessionStorage.setItem(draftKey, JSON.stringify(draft));
        } catch (error) {
          storageFailed();
        }
      }

      function restoreDraft() {
        var saved;
        try {
          saved = sessionStorage.getItem(draftKey);
          sessionStorage.setItem(draftKey + ':probe', '1');
          sessionStorage.removeItem(draftKey + ':probe');
        } catch (error) {
          storageFailed();
          return;
        }
        if (serverAnswers) {
          saveDraft();
          return;
        }
        if (!saved) return;
        var draft;
        try {
          draft = JSON.parse(saved);
        } catch (error) {
          showDraftNotice('The saved browser draft could not be read. Please check your answers.');
          return;
        }
        if (!draft || draft.version !== 1 || !draft.questions || typeof draft.questions !== 'object') {
          showDraftNotice('The saved browser draft could not be read. Please check your answers.');
          return;
        }
        var current = {};
        var changed = false;
        questions.forEach(function (question) {
          var id = question.getAttribute('data-question-id');
          current[id] = true;
          var entry = draft.questions[id];
          if (!entry) {
            changed = true;
            return;
          }
          var controls = controlsFor(question);
          if (!entry.hash || entry.hash !== question.getAttribute('data-question-hash')
            || !Array.isArray(entry.controls) || entry.controls.length !== controls.length
            || !entry.controls.every(function (savedControl, index) {
              var control = controls[index];
              return savedControl && savedControl.name === control.name && savedControl.type === control.type
                && typeof savedControl.value === 'string'
                && ((control.type !== 'checkbox' && control.type !== 'radio') || savedControl.value === control.value)
                && (control.tagName !== 'SELECT' || Array.prototype.some.call(control.options, function (option) {
                  return option.value === savedControl.value;
                }));
            })) {
            changed = true;
            return;
          }
          controls.forEach(function (control, index) {
            var savedControl = entry.controls[index];
            if (control.type === 'checkbox' || control.type === 'radio') {
              control.checked = savedControl.checked === true;
            } else {
              control.value = savedControl.value;
            }
          });
        });
        Object.keys(draft.questions).forEach(function (id) {
          if (!current[id]) changed = true;
        });
        if (changed) {
          showDraftNotice('Some survey questions have changed. Answers for changed or removed questions were not restored; please review them.');
        } else {
          showDraftNotice('Your unfinished answers were restored from this browser tab.');
        }
      }

      function updateRadioReason(question) {
        var reason = question.querySelector('[data-radio-reason]');
        if (reason) {
          var radio = question.querySelector('.choice-list input[type="radio"]');
          var selected = question.querySelector('.choice-list input[type="radio"]:checked');
          reason.required = !!selected || !!(radio && radio.required);
        }
      }

      function updateProgress() {
        var answered = 0;
        questions.forEach(function (question) {
          var matrixRows = question.querySelectorAll('[data-matrix-item]');
          if (matrixRows.length) {
            var ratedItems = question.querySelectorAll('[data-matrix-item] input[type="radio"]:checked').length;
            var matrixComment = question.querySelector('textarea');
            var requiredMatrix = question.getAttribute('data-matrix-required') === 'Y';
            var matrixAnswered = requiredMatrix ?
              ratedItems === matrixRows.length :
              (ratedItems > 0 || (matrixComment && matrixComment.value.trim() !== ''));
            if (matrixAnswered) answered++;
            return;
          }

          var selected = question.querySelector('input[type="radio"]:checked');
          var checked = question.querySelector('input[type="checkbox"]:checked');
          var rankedSelects = question.querySelectorAll('select[data-ranked-select]');
          var rankedAnswered = false;
          rankedSelects.forEach(function (select) {
            if (select.value !== '') rankedAnswered = true;
          });
          var text = question.querySelector('textarea');
          var reason = question.querySelector('[data-radio-reason]');
          if (reason) {
            if (selected && reason.value.trim() !== '') answered++;
            return;
          }
          if (selected || checked || rankedAnswered || (text && text.value.trim() !== '')) answered++;
        });

        answeredCount.textContent = answered;
        progressValue.style.width = (questions.length ? (answered / questions.length) * 100 : 0) + '%';
      }

      function updateCheckboxGroup(group, showError) {
        var ranked = group.getAttribute('data-ranked-checkbox') === 'Y';
        var selectedCount;
        var duplicateRanks = false;
        if (ranked) {
          var rankSelects = Array.prototype.slice.call(group.querySelectorAll('select[data-ranked-select]'));
          var rankedValues = rankSelects.map(function (select) { return select.value; }).filter(function (value) { return value !== ''; });
          selectedCount = rankedValues.length;
          duplicateRanks = (new Set(rankedValues)).size !== rankedValues.length;
          rankSelects.forEach(function (select) {
            var selectedByOthers = rankSelects.filter(function (other) {
              return other !== select && other.value !== '';
            }).map(function (other) { return other.value; });
            Array.prototype.forEach.call(select.options, function (option) {
              if (option.value !== '') option.disabled = selectedByOthers.indexOf(option.value) !== -1;
            });
          });
        } else {
          selectedCount = group.querySelectorAll('input[type="checkbox"]:checked').length;
        }
        var min = parseInt(group.getAttribute('data-checkbox-min'), 10) || 0;
        var maxValue = group.getAttribute('data-checkbox-max');
        var max = maxValue === '' ? null : parseInt(maxValue, 10);
        var count = group.querySelector('[data-checkbox-count]');
        var error = group.querySelector('[data-checkbox-error]');
        var message = '';

        if (duplicateRanks) {
          message = 'Each rank must use a different option.';
        } else if (ranked && max !== null && selectedCount < max) {
          message = 'Please rank exactly ' + max + ' options.';
        } else if (selectedCount < min) {
          message = 'Please select at least ' + min + ' option(s).';
        } else if (max !== null && selectedCount > max) {
          message = 'Please select no more than ' + max + ' option(s).';
        }

        if (count) count.textContent = selectedCount + (ranked ? ' ranked' : '');
        if (error) {
          error.textContent = showError ? message : '';
          error.classList.toggle('is-visible', showError && message !== '');
        }
        return message === '';
      }

      restoreDraft();
      questions.forEach(updateRadioReason);
      document.querySelectorAll('.checkbox-group').forEach(function (group) {
        updateCheckboxGroup(group, false);
        group.addEventListener('change', function () {
          updateCheckboxGroup(group, true);
          updateProgress();
        });
      });

      document.getElementById('survey-form').addEventListener('submit', function (event) {
        var groups = document.querySelectorAll('.checkbox-group');
        for (var index = 0; index < groups.length; index++) {
          if (!updateCheckboxGroup(groups[index], true)) {
            event.preventDefault();
            var firstChoice = groups[index].querySelector('select[data-ranked-select], input[type="checkbox"]');
            if (firstChoice) firstChoice.focus();
            return;
          }
        }
      });

      document.querySelectorAll('.question-card input, .question-card select, .question-card textarea').forEach(function (input) {
        input.addEventListener('change', function () {
          var question = input.closest('[data-question]');
          if (question) updateRadioReason(question);
          updateProgress();
          saveDraft();
        });
        input.addEventListener('input', function () {
          var counter = input.tagName === 'TEXTAREA' ? input.parentElement.querySelector('[data-character-count]') : null;
          if (counter) counter.textContent = input.value.length;
          updateProgress();
          saveDraft();
        });

        if (input.tagName === 'TEXTAREA') {
          var counter = input.parentElement.querySelector('[data-character-count]');
          if (counter) counter.textContent = input.value.length;
        }
      });

      updateProgress();
    }());
  </script>
</body>

</html>