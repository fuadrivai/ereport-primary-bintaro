<div class="card">
  <div class="header">
    <h4 class="title">Response Detail</h4>
  </div>
  <div class="content">
    <?php
    $grade_level = isset($response['snapshot_grade_level']) && $response['snapshot_grade_level'] !== null
      ? $response['snapshot_grade_level']
      : $response['tingkat'];
    $grade = $grade_level !== null && $grade_level !== '' ? 'Grade ' . $grade_level : '';
    $class_name = !empty($response['snapshot_class_name'])
      ? $response['snapshot_class_name']
      : (isset($response['class_name']) ? $response['class_name'] : '');
    $grade_class = trim($grade . ($grade !== '' && $class_name !== '' ? ' - ' : '') . $class_name);
    ?>
    <p><strong>Survey:</strong> <?= htmlspecialchars($response['survey_title'], ENT_QUOTES, 'UTF-8'); ?></p>
    <p><strong>Student:</strong> <?= htmlspecialchars($response['student_name'], ENT_QUOTES, 'UTF-8'); ?></p>
    <p><strong>Grade / Class:</strong> <?= htmlspecialchars($grade_class !== '' ? $grade_class : 'Not assigned', ENT_QUOTES, 'UTF-8'); ?></p>
    <?php if (!empty($response['snapshot_academic_year'])): ?>
      <p><strong>Academic Year:</strong> <?= htmlspecialchars($response['snapshot_academic_year'], ENT_QUOTES, 'UTF-8'); ?></p>
    <?php endif; ?>
    <p><strong>Semester:</strong> <?= !empty($response['semester']) ? (int) $response['semester'] : '&mdash;'; ?></p>
    <p><strong>Survey type:</strong> <?= htmlspecialchars($response['survey_report_type'], ENT_QUOTES, 'UTF-8'); ?></p>
    <p><strong>Submitted at:</strong> <?= htmlspecialchars($response['submitted_at'] ? $response['submitted_at'] : '&mdash;', ENT_QUOTES, 'UTF-8'); ?></p>
    <p>
      <a class="btn btn-default" href="<?= base_url('stakeholder_survey/responses/' . (int) $response['survey_id']); ?>">Back to responses</a>
    </p>

    <?php if (!empty($questions)): ?>
      <?php foreach ($questions as $question): ?>
        <section class="panel panel-default">
          <div class="panel-heading">
            <strong><?= htmlspecialchars($question['question'], ENT_QUOTES, 'UTF-8'); ?></strong>
            <?php if (!empty($question['question_indonesian'])): ?>
              <br><small><em><?= htmlspecialchars($question['question_indonesian'], ENT_QUOTES, 'UTF-8'); ?></em></small>
            <?php endif; ?>
          </div>
          <div class="panel-body">
            <?php foreach ($question['display_answers'] as $answer): ?>
              <div style="padding: 7px 0; border-bottom: 1px solid #eee;">
                <strong><?= htmlspecialchars($answer['label'], ENT_QUOTES, 'UTF-8'); ?></strong>
                <?php if (!empty($answer['label_indonesian'])): ?>
                  <br><small><em><?= htmlspecialchars($answer['label_indonesian'], ENT_QUOTES, 'UTF-8'); ?></em></small>
                <?php endif; ?>
                <div style="white-space: pre-wrap; overflow-wrap: anywhere;"><?= nl2br(htmlspecialchars($answer['value'], ENT_QUOTES, 'UTF-8')); ?></div>
              </div>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endforeach; ?>
    <?php else: ?>
      <p class="text-muted">No questions were recorded for this response.</p>
    <?php endif; ?>
  </div>
</div>
