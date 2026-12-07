<div class="card"><div class="header"><h4 class="title">Results: <?= htmlspecialchars($survey['title']); ?></h4></div><div class="content">
  <p><strong>Period:</strong> <?= htmlspecialchars($tahun['tahun']); ?> &nbsp; <strong>Type:</strong> <?= htmlspecialchars($survey['report_type']); ?></p>
  <p><strong>Completed responses:</strong> <?= count($completed); ?></p>
  <a class="btn btn-success" href="<?= base_url('stakeholder_survey/export/' . $survey['id']); ?>">Export Excel</a>
  <?php foreach ($results as $result): ?>
    <hr><h4>
      <?= htmlspecialchars($result['question']['question']); ?>
      <?php if (!empty($result['question']['question_indonesian'])): ?>
        <br><small><em><?= htmlspecialchars($result['question']['question_indonesian']); ?></em></small>
      <?php endif; ?>
      (<?= (int) $result['total']; ?> answers)
    </h4>
    <?php if ($result['question']['question_type'] === 'RATING_MATRIX'): ?>
      <?php foreach ($result['summary']['items'] as $item_summary): ?>
        <h5>
          <?= htmlspecialchars($item_summary['item']['item_label']); ?>
          <?php if (!empty($item_summary['item']['item_label_indonesian'])): ?>
            <br><small><em><?= htmlspecialchars($item_summary['item']['item_label_indonesian']); ?></em></small>
          <?php endif; ?>
        </h5>
        <p>Average: <?= htmlspecialchars($item_summary['average']); ?></p>
        <?php foreach ($item_summary['distribution'] as $value => $count): ?>
          <span>
            Rating <?= $value; ?> — <?= htmlspecialchars($result['summary']['options'][$value - 1]['option_label']); ?>:
            <?= (int) $count; ?>
          </span>
          <?php if (!empty($result['summary']['options'][$value - 1]['option_label_indonesian'])): ?>
            <br><small><em><?= htmlspecialchars($result['summary']['options'][$value - 1]['option_label_indonesian']); ?></em></small>
          <?php endif; ?>
          <br>
        <?php endforeach; ?>
      <?php endforeach; ?>
      <?php if (!empty($result['summary']['comments'])): ?>
        <h5>
          <?= htmlspecialchars($result['question']['comment_prompt']); ?>
          <?php if (!empty($result['question']['comment_prompt_indonesian'])): ?>
            <br><small><em><?= htmlspecialchars($result['question']['comment_prompt_indonesian']); ?></em></small>
          <?php endif; ?>
        </h5>
        <ul><?php foreach ($result['summary']['comments'] as $comment): ?><li><?= nl2br(htmlspecialchars($comment)); ?></li><?php endforeach; ?></ul>
      <?php endif; ?>
    <?php elseif ($result['question']['question_type'] === 'RATING'): ?>
      <p>Average: <?= htmlspecialchars($result['summary']['average']); ?></p>
      <?php foreach ($result['summary']['distribution'] as $value => $count): ?>
        <span>Rating <?= $value; ?> — <?= htmlspecialchars($result['summary']['labels'][$value]); ?>: <?= (int) $count; ?></span>
        <?php if (!empty($result['summary']['labels_indonesian'][$value])): ?>
          <br><small><em><?= htmlspecialchars($result['summary']['labels_indonesian'][$value]); ?></em></small>
        <?php endif; ?>
        <br>
      <?php endforeach; ?>
    <?php elseif ($result['question']['question_type'] === 'RADIO' || $result['question']['question_type'] === 'CHECKBOX'): ?>
      <?php foreach ($result['summary'] as $option): ?>
        <span><?= htmlspecialchars($option['label']); ?>: <?= (int) $option['count']; ?></span>
        <?php if (!empty($option['label_indonesian'])): ?>
          <br><small><em><?= htmlspecialchars($option['label_indonesian']); ?></em></small>
        <?php endif; ?>
        <?php if ($result['question']['question_type'] === 'CHECKBOX' && $result['question']['is_ranked'] === 'Y'): ?>
          <br><small>
            <?php for ($rank = 1; $rank <= (int) $result['question']['max_choices']; $rank++): ?>
              Rank <?= $rank; ?>: <?= isset($option['rank_counts'][$rank]) ? (int) $option['rank_counts'][$rank] : 0; ?><?= $rank < (int) $result['question']['max_choices'] ? ' &bull; ' : ''; ?>
            <?php endfor; ?>
          </small>
        <?php endif; ?>
        <br>
      <?php endforeach; ?>
      <?php if ($result['question']['question_type'] === 'RADIO' && !empty($result['question']['comment_prompt'])): ?>
        <h5>
          <?= htmlspecialchars($result['question']['comment_prompt'], ENT_QUOTES, 'UTF-8'); ?>
          <?php if (!empty($result['question']['comment_prompt_indonesian'])): ?>
            <br><small><em><?= htmlspecialchars($result['question']['comment_prompt_indonesian'], ENT_QUOTES, 'UTF-8'); ?></em></small>
          <?php endif; ?>
        </h5>
        <?php if (!empty($result['comments'])): ?>
          <ul><?php foreach ($result['comments'] as $comment): ?><li><?= nl2br(htmlspecialchars($comment, ENT_QUOTES, 'UTF-8')); ?></li><?php endforeach; ?></ul>
        <?php else: ?>
          <p class="text-muted">No reasons submitted.</p>
        <?php endif; ?>
      <?php endif; ?>
    <?php else: ?>
      <ul><?php foreach ($result['summary'] as $answer): ?><li><?= nl2br(htmlspecialchars($answer)); ?></li><?php endforeach; ?></ul>
    <?php endif; ?>
  <?php endforeach; ?>
</div></div>
