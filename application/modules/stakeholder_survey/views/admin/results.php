<?php
$e = function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$rating_badge_class = function ($avg, $scale) {
    if ($scale <= 0) {
        return 'label-default';
    }
    $ratio = $avg / $scale;
    if ($ratio >= 0.78) {
        return 'label-success';
    }
    if ($ratio >= 0.60) {
        return 'label-warning';
    }
    return 'label-danger';
};

$segment_colors = array(
    1 => '#ef4444',
    2 => '#f59e0b',
    3 => '#3b82f6',
    4 => '#10b981',
    5 => '#059669'
);

$type_badge_map = array(
    'RATING_MATRIX' => array('label' => 'Rating Matrix', 'class' => 'label-primary'),
    'RATING' => array('label' => 'Rating', 'class' => 'label-info'),
    'RADIO' => array('label' => 'Single Choice', 'class' => 'label-warning'),
    'CHECKBOX' => array('label' => 'Multiple Choice', 'class' => 'label-default'),
    'ESSAY' => array('label' => 'Essay', 'class' => 'label-success')
);

$survey_id = (int) $survey['id'];
$filter_tingkat = $filters['tingkat'];
$filter_class_id = $filters['class_id'];
$overall_kw = isset($keyword_insights['overall']) ? $keyword_insights['overall'] : array('unigrams' => array(), 'bigrams' => array(), 'total_comments' => 0);
$by_question_kw = isset($keyword_insights['by_question']) ? $keyword_insights['by_question'] : array();
$all_comments = isset($keyword_insights['comments']) ? $keyword_insights['comments'] : array();
?>

<style>
  .survey-results-wrap .kpi-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 16px 18px;
    margin-bottom: 18px;
    box-shadow: 0 2px 4px rgba(15, 23, 42, 0.04);
    border-left: 4px solid #3b82f6;
  }
  .survey-results-wrap .kpi-card.kpi-green { border-left-color: #10b981; }
  .survey-results-wrap .kpi-card.kpi-amber { border-left-color: #f59e0b; }
  .survey-results-wrap .kpi-card.kpi-purple { border-left-color: #8b5cf6; }
  .survey-results-wrap .kpi-label {
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: #64748b;
    margin-bottom: 6px;
  }
  .survey-results-wrap .kpi-value {
    font-size: 24px;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.2;
  }
  .survey-results-wrap .kpi-sub {
    font-size: 12px;
    color: #64748b;
    margin-top: 6px;
  }
  .survey-results-wrap .filter-toolbar {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 12px 15px;
    margin-top: 14px;
  }
  .survey-results-wrap .question-card {
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    margin-bottom: 20px;
    box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);
  }
  .survey-results-wrap .question-card > .panel-heading {
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    border-radius: 12px 12px 0 0;
    padding: 14px 18px;
  }
  .survey-results-wrap .question-card > .panel-body {
    padding: 18px;
  }
  .survey-results-wrap .stacked-bar {
    display: flex;
    height: 16px;
    border-radius: 8px;
    overflow: hidden;
    background: #f1f5f9;
    margin-bottom: 4px;
  }
  .survey-results-wrap .stacked-seg {
    height: 100%;
    transition: opacity 0.15s ease;
  }
  .survey-results-wrap .stacked-seg:hover {
    opacity: 0.85;
  }
  .survey-results-wrap .dist-legend {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 12px;
    font-size: 12px;
    color: #475569;
  }
  .survey-results-wrap .legend-dot {
    display: inline-block;
    width: 10px;
    height: 10px;
    border-radius: 3px;
    margin-right: 5px;
    vertical-align: middle;
  }
  .survey-results-wrap .progress-slim {
    height: 10px;
    margin-bottom: 0;
    background-color: #f1f5f9;
    box-shadow: none;
    border-radius: 6px;
  }
  .survey-results-wrap .rating-hero {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 18px;
    text-align: center;
  }
  .survey-results-wrap .rating-hero-score {
    font-size: 36px;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.1;
  }
  .survey-results-wrap .keyword-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 10px;
    margin: 0 6px 8px 0;
    border: 1px solid #cbd5e1;
    border-radius: 999px;
    background: #fff;
    color: #1e293b;
    font-size: 12px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.15s ease;
  }
  .survey-results-wrap .keyword-chip:hover {
    border-color: #3b82f6;
    background: #eff6ff;
    color: #1d4ed8;
  }
  .survey-results-wrap .keyword-chip.active {
    border-color: #2563eb;
    background: #2563eb;
    color: #fff;
  }
  .survey-results-wrap .keyword-chip .chip-count {
    background: #e2e8f0;
    color: #334155;
    border-radius: 999px;
    padding: 1px 7px;
    font-size: 11px;
    font-weight: 700;
  }
  .survey-results-wrap .keyword-chip.active .chip-count {
    background: rgba(255, 255, 255, 0.25);
    color: #fff;
  }
  .survey-results-wrap .keyword-chip.chip-bigram {
    border-color: #c4b5fd;
    background: #faf5ff;
    color: #5b21b6;
  }
  .survey-results-wrap .keyword-chip.chip-bigram:hover {
    border-color: #7c3aed;
    background: #f3e8ff;
  }
  .survey-results-wrap .keyword-chip.chip-bigram.active {
    border-color: #6d28d9;
    background: #6d28d9;
    color: #fff;
  }
  .survey-results-wrap mark.kw-highlight {
    background: #fef08a;
    color: #0f172a;
    padding: 1px 3px;
    border-radius: 3px;
    font-weight: 600;
  }
  .survey-results-wrap .kw-bar-row {
    margin-bottom: 8px;
  }
  .survey-results-wrap .kw-bar-meta {
    display: flex;
    justify-content: space-between;
    font-size: 12px;
    margin-bottom: 3px;
  }
  .survey-results-wrap .nav-tabs-survey {
    margin-bottom: 18px;
    border-bottom: 2px solid #e2e8f0;
  }
  .survey-results-wrap .nav-tabs-survey > li > a {
    font-weight: 600;
    color: #475569;
    border-radius: 8px 8px 0 0;
  }
  .survey-results-wrap .nav-tabs-survey > li.active > a,
  .survey-results-wrap .nav-tabs-survey > li.active > a:hover,
  .survey-results-wrap .nav-tabs-survey > li.active > a:focus {
    color: #1d4ed8;
    border-color: #e2e8f0 #e2e8f0 transparent;
    border-bottom: 2px solid #fff;
  }
  .survey-results-wrap .comment-cell-text {
    white-space: pre-wrap;
    overflow-wrap: anywhere;
    font-size: 13px;
    line-height: 1.5;
  }
  .survey-results-wrap.mode-en .lang-id { display: none !important; }
  .survey-results-wrap.mode-id .lang-en { display: none !important; }
  @media print {
    .no-print, .sidebar, .navbar, .footer, .dataTables_filter, .dataTables_length, .dataTables_paginate {
      display: none !important;
    }
    .main-panel { width: 100% !important; float: none !important; }
    .question-card { break-inside: avoid; }
  }
</style>

<div class="survey-results-wrap mode-both" id="surveyResultsRoot">
  <div class="card">
    <div class="header">
      <div class="row">
        <div class="col-md-7">
          <h4 class="title" style="margin-bottom: 6px;">
            Results: <?= $e($survey['title']); ?>
            <?php if ($survey['is_active'] === 'Y'): ?>
              <span class="label label-success" style="font-size: 11px; vertical-align: middle;">Active</span>
            <?php else: ?>
              <span class="label label-default" style="font-size: 11px; vertical-align: middle;">Inactive</span>
            <?php endif; ?>
          </h4>
          <p class="category" style="margin: 0; color: #64748b;">
            <strong>Period:</strong> <?= $e($tahun ? $tahun['tahun'] : '-'); ?> &bull;
            <strong>Type:</strong> <?= $e($survey['report_type']); ?> &bull;
            <strong>Window:</strong> <?= $e($survey['start_date']); ?> s/d <?= $e($survey['end_date']); ?>
          </p>
        </div>
        <div class="col-md-5 text-right no-print" style="margin-top: 4px;">
          <a class="btn btn-default btn-sm" href="<?= base_url('stakeholder_survey'); ?>">
            <i class="fa fa-arrow-left"></i> Surveys
          </a>
          <a class="btn btn-primary btn-sm" href="<?= base_url('stakeholder_survey/responses/' . $survey_id); ?>">
            <i class="fa fa-list"></i> Responses
          </a>
          <a class="btn btn-success btn-sm" href="<?= base_url('stakeholder_survey/export/' . $survey_id); ?>">
            <i class="fa fa-file-excel-o"></i> Export Excel
          </a>
          <button type="button" class="btn btn-default btn-sm" onclick="window.print();">
            <i class="fa fa-print"></i> Print
          </button>
        </div>
      </div>

      <!-- Filter & View Controls -->
      <div class="filter-toolbar no-print">
        <form method="get" action="<?= base_url('stakeholder_survey/results/' . $survey_id); ?>" class="form-inline" style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: space-between;">
          <div style="display: flex; flex-wrap: wrap; gap: 8px; align-items: center;">
            <label for="filterTingkat" style="margin: 0; font-size: 12px; color: #475569;">Filter:</label>
            <select name="tingkat" id="filterTingkat" class="form-control input-sm">
              <option value="">All Grades</option>
              <?php foreach ($filters['available_grades'] as $grade): ?>
                <option value="<?= (int) $grade; ?>" <?= $filter_tingkat === (int) $grade ? 'selected' : ''; ?>>
                  Grade <?= (int) $grade; ?>
                </option>
              <?php endforeach; ?>
            </select>
            <select name="class_id" id="filterClassId" class="form-control input-sm">
              <option value="">All Classes</option>
              <?php foreach ($filters['available_classes'] as $cls): ?>
                <option value="<?= (int) $cls['id']; ?>" data-tingkat="<?= (int) $cls['tingkat']; ?>" <?= $filter_class_id === (int) $cls['id'] ? 'selected' : ''; ?>>
                  Grade <?= (int) $cls['tingkat']; ?> - <?= $e($cls['nama']); ?>
                </option>
              <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-info btn-sm">
              <i class="fa fa-filter"></i> Apply
            </button>
            <?php if ($filter_tingkat !== null || $filter_class_id !== null): ?>
              <a href="<?= base_url('stakeholder_survey/results/' . $survey_id); ?>" class="btn btn-default btn-sm">Reset</a>
            <?php endif; ?>
          </div>

          <div style="display: flex; flex-wrap: wrap; gap: 8px; align-items: center;">
            <div class="btn-group btn-group-sm" role="group" aria-label="Language toggle">
              <button type="button" class="btn btn-primary lang-toggle-btn" data-mode="both">Bilingual</button>
              <button type="button" class="btn btn-default lang-toggle-btn" data-mode="en">EN</button>
              <button type="button" class="btn btn-default lang-toggle-btn" data-mode="id">ID</button>
            </div>
            <?php if (!empty($results)): ?>
              <select id="quickJumpQuestion" class="form-control input-sm" style="max-width: 240px;">
                <option value="">Jump to question...</option>
                <?php foreach ($results as $idx => $res): ?>
                  <option value="#q-card-<?= (int) $res['question']['id']; ?>">
                    Q<?= $idx + 1; ?>: <?= $e(mb_strimwidth($res['question']['question'], 0, 48, '...', 'UTF-8')); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            <?php endif; ?>
          </div>
        </form>
      </div>
    </div>

    <div class="content">
      <!-- KPI Summary Cards -->
      <div class="row">
        <div class="col-md-3 col-sm-6">
          <div class="kpi-card kpi-green">
            <div class="kpi-label">Completion Rate</div>
            <div class="kpi-value">
              <?= $overview['completion_rate'] !== null ? $e($overview['completion_rate']) . '%' : (int) $overview['completed_count']; ?>
            </div>
            <div class="kpi-sub">
              <?= (int) $overview['completed_count']; ?>
              <?php if ((int) $overview['target_students'] > 0): ?>
                dari <?= (int) $overview['target_students']; ?> siswa aktif
              <?php else: ?>
                completed responses
              <?php endif; ?>
            </div>
            <?php if ($overview['completion_rate'] !== null): ?>
              <div class="progress progress-slim" style="margin-top: 8px;">
                <div class="progress-bar progress-bar-success" style="width: <?= min(100, (float) $overview['completion_rate']); ?>%;"></div>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <div class="col-md-3 col-sm-6">
          <div class="kpi-card">
            <div class="kpi-label">Status Responden</div>
            <div class="kpi-value"><?= (int) $overview['completed_count']; ?> <small style="font-size: 14px; color: #64748b;">Completed</small></div>
            <div class="kpi-sub">
              <span class="label label-warning"><?= (int) $overview['draft_count']; ?> Draft</span>
              &nbsp;
              <span class="label label-default"><?= (int) $overview['not_started_count']; ?> Belum Mengisi</span>
            </div>
          </div>
        </div>

        <div class="col-md-3 col-sm-6">
          <div class="kpi-card kpi-amber">
            <div class="kpi-label">Overall Satisfaction</div>
            <div class="kpi-value">
              <?= $overview['overall_rating_avg'] !== null ? $e($overview['overall_rating_avg']) . ' <small style="font-size: 14px; color: #64748b;">/ 4.00</small>' : 'N/A'; ?>
            </div>
            <div class="kpi-sub">
              <?= $overview['overall_positive_rate'] !== null ? $e($overview['overall_positive_rate']) . '% skor positif (Puas / Sangat Puas)' : 'Belum ada data rating'; ?>
            </div>
          </div>
        </div>

        <div class="col-md-3 col-sm-6">
          <div class="kpi-card kpi-purple">
            <div class="kpi-label">Komentar &amp; Essay</div>
            <div class="kpi-value"><?= (int) $overview['total_comments']; ?></div>
            <div class="kpi-sub">
              <?= count($overall_kw['unigrams']); ?> kata kunci &amp; <?= count($overall_kw['bigrams']); ?> frasa terdeteksi
            </div>
          </div>
        </div>
      </div>

      <!-- Navigation Tabs -->
      <ul class="nav nav-tabs nav-tabs-survey no-print" role="tablist" id="surveyResultsTabs">
        <li role="presentation" class="active">
          <a href="#tab-questions" aria-controls="tab-questions" role="tab" data-toggle="tab">
            <i class="fa fa-bar-chart"></i> Hasil per Pertanyaan (<?= count($results); ?>)
          </a>
        </li>
        <li role="presentation">
          <a href="#tab-keywords" aria-controls="tab-keywords" role="tab" data-toggle="tab">
            <i class="fa fa-tags"></i> Kata &amp; Frasa Terbanyak (<?= (int) $overview['total_comments']; ?> Komentar)
          </a>
        </li>
        <li role="presentation">
          <a href="#tab-participation" aria-controls="tab-participation" role="tab" data-toggle="tab">
            <i class="fa fa-users"></i> Partisipasi &amp; Belum Mengisi (<?= count($participation['pending_students']); ?>)
          </a>
        </li>
      </ul>

      <div class="tab-content">
        <!-- TAB 1: QUESTION RESULTS -->
        <div role="tabpanel" class="tab-pane active" id="tab-questions">
          <?php if (empty($results)): ?>
            <div class="alert alert-info">Belum ada pertanyaan aktif pada survey ini.</div>
          <?php else: ?>
            <?php foreach ($results as $q_index => $result): ?>
              <?php
              $q = $result['question'];
              $qid = (int) $q['id'];
              $qtype = $q['question_type'];
              $type_info = isset($type_badge_map[$qtype]) ? $type_badge_map[$qtype] : array('label' => $qtype, 'class' => 'label-default');
              if ($qtype === 'CHECKBOX' && $q['is_ranked'] === 'Y') {
                  $type_info = array('label' => 'Ranked Choice', 'class' => 'label-primary');
              }
              ?>
              <div class="panel panel-default question-card" id="q-card-<?= $qid; ?>">
                <div class="panel-heading">
                  <div class="row">
                    <div class="col-md-9">
                      <div style="margin-bottom: 6px;">
                        <span class="label <?= $e($type_info['class']); ?>"><?= $e($type_info['label']); ?></span>
                        <?php if (!empty($result['target_classes'])): ?>
                          <span class="label label-default" title="<?= $e(implode(', ', $result['target_classes'])); ?>">
                            Target: <?= count($result['target_classes']); ?> kelas
                          </span>
                        <?php else: ?>
                          <span class="label label-default">All Classes</span>
                        <?php endif; ?>
                      </div>
                      <h4 style="margin: 0; font-size: 16px; font-weight: 700; color: #0f172a;">
                        <span style="color: #3b82f6;">Q<?= $q_index + 1; ?>.</span>
                        <span class="lang-en"><?= $e($q['question']); ?></span>
                        <?php if (!empty($q['question_indonesian'])): ?>
                          <span class="lang-id" style="display: block; font-size: 13px; font-weight: 400; color: #475569; margin-top: 4px;">
                            <em><?= $e($q['question_indonesian']); ?></em>
                          </span>
                        <?php endif; ?>
                      </h4>
                    </div>
                    <div class="col-md-3 text-right">
                      <div style="font-size: 18px; font-weight: 700; color: #0f172a;">
                        <?= (int) $result['total']; ?>
                        <?php if ((int) $result['eligible_total'] > 0): ?>
                          <small style="font-size: 13px; color: #64748b;">/ <?= (int) $result['eligible_total']; ?></small>
                        <?php endif; ?>
                      </div>
                      <div style="font-size: 11px; color: #64748b;">responden menjawab</div>
                    </div>
                  </div>
                </div>

                <div class="panel-body">
                  <?php if ($qtype === 'RATING_MATRIX'): ?>
                    <?php
                    $matrix_options = $result['summary']['options'];
                    $scale = (int) $result['summary']['scale'];
                    ?>
                    <div class="dist-legend">
                      <span><strong>Skala:</strong></span>
                      <?php foreach ($matrix_options as $opt_idx => $opt): ?>
                        <?php $val = $opt_idx + 1; ?>
                        <span>
                          <span class="legend-dot" style="background: <?= isset($segment_colors[$val]) ? $segment_colors[$val] : '#64748b'; ?>;"></span>
                          <strong><?= $val; ?></strong>:
                          <span class="lang-en"><?= $e($opt['option_label']); ?></span>
                          <?php if (!empty($opt['option_label_indonesian'])): ?>
                            <span class="lang-id">(<em><?= $e($opt['option_label_indonesian']); ?></em>)</span>
                          <?php endif; ?>
                        </span>
                      <?php endforeach; ?>
                      <span style="margin-left: auto;">
                        <strong>Overall Avg:</strong>
                        <span class="label <?= $rating_badge_class($result['summary']['overall_average'], $scale); ?>">
                          <?= $e($result['summary']['overall_average']); ?> / <?= $scale; ?>
                        </span>
                        &nbsp;
                        <span class="label label-info"><?= $e($result['summary']['overall_positive_rate']); ?>% Positif</span>
                      </span>
                    </div>

                    <div class="table-responsive">
                      <table class="table table-bordered table-condensed" style="margin-bottom: 12px;">
                        <thead>
                          <tr class="active">
                            <th style="width: 34%;">Aspek Penilaian</th>
                            <th style="width: 32%;">Distribusi Pilihan</th>
                            <?php for ($r = 1; $r <= $scale; $r++): ?>
                              <th class="text-center" style="width: 5%;"><?= $r; ?></th>
                            <?php endfor; ?>
                            <th class="text-center" style="width: 8%;">Avg</th>
                            <th class="text-center" style="width: 8%;">Positif %</th>
                          </tr>
                        </thead>
                        <tbody>
                          <?php foreach ($result['summary']['items'] as $item_summary): ?>
                            <?php $item_total = (int) $item_summary['total']; ?>
                            <tr>
                              <td>
                                <span class="lang-en" style="font-weight: 600; color: #1e293b;"><?= $e($item_summary['item']['item_label']); ?></span>
                                <?php if (!empty($item_summary['item']['item_label_indonesian'])): ?>
                                  <span class="lang-id" style="display: block; font-size: 12px; color: #64748b;">
                                    <em><?= $e($item_summary['item']['item_label_indonesian']); ?></em>
                                  </span>
                                <?php endif; ?>
                              </td>
                              <td>
                                <div class="stacked-bar" title="Total: <?= $item_total; ?> answers">
                                  <?php foreach ($item_summary['distribution'] as $val => $cnt): ?>
                                    <?php $pct = $item_total > 0 ? round(($cnt / $item_total) * 100, 1) : 0; ?>
                                    <?php if ($pct > 0): ?>
                                      <div class="stacked-seg" style="width: <?= $pct; ?>%; background: <?= isset($segment_colors[$val]) ? $segment_colors[$val] : '#64748b'; ?>;" title="Rating <?= $val; ?>: <?= (int) $cnt; ?> (<?= $pct; ?>%)"></div>
                                    <?php endif; ?>
                                  <?php endforeach; ?>
                                </div>
                              </td>
                              <?php for ($r = 1; $r <= $scale; $r++): ?>
                                <?php $cnt = isset($item_summary['distribution'][$r]) ? (int) $item_summary['distribution'][$r] : 0; ?>
                                <td class="text-center"><?= $cnt; ?></td>
                              <?php endfor; ?>
                              <td class="text-center">
                                <span class="label <?= $rating_badge_class($item_summary['average'], $scale); ?>">
                                  <?= $e($item_summary['average']); ?>
                                </span>
                              </td>
                              <td class="text-center"><strong><?= $e($item_summary['positive_rate']); ?>%</strong></td>
                            </tr>
                          <?php endforeach; ?>
                        </tbody>
                      </table>
                    </div>

                  <?php elseif ($qtype === 'RATING'): ?>
                    <?php $scale = (int) $result['summary']['scale']; ?>
                    <div class="row">
                      <div class="col-md-3">
                        <div class="rating-hero">
                          <div class="rating-hero-score"><?= $e($result['summary']['average']); ?></div>
                          <div style="font-size: 12px; color: #64748b; margin-top: 4px;">dari skala <?= $scale; ?></div>
                          <div style="margin-top: 10px;">
                            <span class="label <?= $rating_badge_class($result['summary']['average'], $scale); ?>">
                              <?= $e($result['summary']['positive_rate']); ?>% Skor Positif
                            </span>
                          </div>
                        </div>
                      </div>
                      <div class="col-md-9">
                        <?php $total_rating = (int) $result['total']; ?>
                        <?php foreach ($result['summary']['distribution'] as $value => $count): ?>
                          <?php $pct = $total_rating > 0 ? round(($count / $total_rating) * 100, 1) : 0; ?>
                          <div style="margin-bottom: 10px;">
                            <div style="display: flex; justify-content: space-between; font-size: 13px; margin-bottom: 3px;">
                              <span>
                                <strong>Rating <?= (int) $value; ?></strong> &mdash;
                                <span class="lang-en"><?= $e($result['summary']['labels'][$value]); ?></span>
                                <?php if (!empty($result['summary']['labels_indonesian'][$value])): ?>
                                  <span class="lang-id" style="color: #64748b;">(<em><?= $e($result['summary']['labels_indonesian'][$value]); ?></em>)</span>
                                <?php endif; ?>
                              </span>
                              <span><strong><?= (int) $count; ?></strong> (<?= $pct; ?>%)</span>
                            </div>
                            <div class="progress progress-slim">
                              <div class="progress-bar" style="width: <?= $pct; ?>%; background: <?= isset($segment_colors[$value]) ? $segment_colors[$value] : '#3b82f6'; ?>;"></div>
                            </div>
                          </div>
                        <?php endforeach; ?>
                      </div>
                    </div>

                  <?php elseif ($qtype === 'CHECKBOX' && $q['is_ranked'] === 'Y'): ?>
                    <?php $max_choices = (int) $q['max_choices']; ?>
                    <div class="table-responsive">
                      <table class="table table-striped table-bordered table-condensed" style="margin-bottom: 0;">
                        <thead>
                          <tr class="active">
                            <th class="text-center" style="width: 60px;">Prioritas</th>
                            <th>Pilihan</th>
                            <?php for ($rank = 1; $rank <= $max_choices; $rank++): ?>
                              <th class="text-center" style="width: 75px;">Rank <?= $rank; ?></th>
                            <?php endfor; ?>
                            <th class="text-center" style="width: 110px;">Total Dipilih</th>
                            <th class="text-center" style="width: 110px;">Skor Bobot</th>
                          </tr>
                        </thead>
                        <tbody>
                          <?php
                          $ranked_list = !empty($result['ranked_summary']) ? $result['ranked_summary'] : $result['summary'];
                          $top_score = !empty($ranked_list) ? (int) $ranked_list[0]['weighted_score'] : 0;
                          ?>
                          <?php foreach ($ranked_list as $p_idx => $option): ?>
                            <tr>
                              <td class="text-center">
                                <?php if ($p_idx === 0 && (int) $option['weighted_score'] > 0): ?>
                                  <span class="label label-success">#1</span>
                                <?php else: ?>
                                  <span class="label label-default">#<?= $p_idx + 1; ?></span>
                                <?php endif; ?>
                              </td>
                              <td>
                                <span class="lang-en" style="font-weight: 600;"><?= $e($option['label']); ?></span>
                                <?php if (!empty($option['label_indonesian'])): ?>
                                  <span class="lang-id" style="display: block; font-size: 12px; color: #64748b;">
                                    <em><?= $e($option['label_indonesian']); ?></em>
                                  </span>
                                <?php endif; ?>
                              </td>
                              <?php for ($rank = 1; $rank <= $max_choices; $rank++): ?>
                                <td class="text-center"><?= isset($option['rank_counts'][$rank]) ? (int) $option['rank_counts'][$rank] : 0; ?></td>
                              <?php endfor; ?>
                              <td class="text-center"><?= (int) $option['count']; ?> (<?= $e($option['percentage']); ?>%)</td>
                              <td class="text-center">
                                <strong><?= (int) $option['weighted_score']; ?></strong>
                                <?php if ($top_score > 0): ?>
                                  <div class="progress progress-slim" style="margin-top: 3px;">
                                    <div class="progress-bar progress-bar-primary" style="width: <?= round(((int) $option['weighted_score'] / $top_score) * 100, 1); ?>%;"></div>
                                  </div>
                                <?php endif; ?>
                              </td>
                            </tr>
                          <?php endforeach; ?>
                        </tbody>
                      </table>
                    </div>

                  <?php elseif ($qtype === 'RADIO' || $qtype === 'CHECKBOX'): ?>
                    <?php foreach ($result['summary'] as $option): ?>
                      <div style="margin-bottom: 10px;">
                        <div style="display: flex; justify-content: space-between; font-size: 13px; margin-bottom: 3px;">
                          <span>
                            <span class="lang-en" style="font-weight: 600;"><?= $e($option['label']); ?></span>
                            <?php if (!empty($option['label_indonesian'])): ?>
                              <span class="lang-id" style="color: #64748b;">(<em><?= $e($option['label_indonesian']); ?></em>)</span>
                            <?php endif; ?>
                          </span>
                          <span><strong><?= (int) $option['count']; ?></strong> (<?= $e($option['percentage']); ?>%)</span>
                        </div>
                        <div class="progress progress-slim">
                          <div class="progress-bar progress-bar-info" style="width: <?= $e($option['percentage']); ?>%;"></div>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  <?php endif; ?>

                  <?php if (!empty($result['comment_records'])): ?>
                    <?php $q_kw = $result['keyword_insights']; ?>
                    <hr style="margin: 16px 0;">
                    <div class="q-comment-section" data-question-id="<?= $qid; ?>">
                      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; flex-wrap: wrap; gap: 8px;">
                        <h5 style="margin: 0; font-weight: 700; color: #1e293b;">
                          <i class="fa fa-comments-o"></i>
                          <?php if (!empty($q['comment_prompt'])): ?>
                            <span class="lang-en"><?= $e($q['comment_prompt']); ?></span>
                            <?php if (!empty($q['comment_prompt_indonesian'])): ?>
                              <span class="lang-id" style="font-weight: 400; color: #64748b;"> / <em><?= $e($q['comment_prompt_indonesian']); ?></em></span>
                            <?php endif; ?>
                          <?php else: ?>
                            Jawaban / Komentar Orang Tua
                          <?php endif; ?>
                          <span class="badge"><?= count($result['comment_records']); ?></span>
                        </h5>
                        <button type="button" class="btn btn-xs btn-default q-reset-kw-btn no-print" style="display: none;">
                          <i class="fa fa-times"></i> Reset Filter Kata
                        </button>
                      </div>

                      <?php if (!empty($q_kw['unigrams']) || !empty($q_kw['bigrams'])): ?>
                        <div class="no-print" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px 12px; margin-bottom: 12px;">
                          <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: #64748b; margin-bottom: 6px;">
                            Kata &amp; Frasa Sering Muncul (klik untuk filter komentar):
                          </div>
                          <div>
                            <?php foreach (array_slice($q_kw['bigrams'], 0, 6) as $bi): ?>
                              <span class="keyword-chip chip-bigram q-kw-chip" data-term="<?= $e($bi['term']); ?>">
                                <?= $e($bi['term']); ?> <span class="chip-count"><?= (int) $bi['comments_count']; ?></span>
                              </span>
                            <?php endforeach; ?>
                            <?php foreach (array_slice($q_kw['unigrams'], 0, 8) as $uni): ?>
                              <span class="keyword-chip q-kw-chip" data-term="<?= $e($uni['term']); ?>">
                                <?= $e($uni['term']); ?> <span class="chip-count"><?= (int) $uni['comments_count']; ?></span>
                              </span>
                            <?php endforeach; ?>
                          </div>
                        </div>
                      <?php endif; ?>

                      <div class="table-responsive">
                        <table class="table table-striped table-bordered table-condensed q-comments-table" style="width: 100%;">
                          <thead>
                            <tr>
                              <th style="width: 40px;">No.</th>
                              <th style="width: 130px;">Kelas</th>
                              <th style="width: 150px;">Konteks</th>
                              <th>Komentar</th>
                              <th style="width: 80px;" class="no-print">Detail</th>
                            </tr>
                          </thead>
                          <tbody>
                            <?php foreach ($result['comment_records'] as $c_idx => $rec): ?>
                              <tr>
                                <td><?= $c_idx + 1; ?></td>
                                <td><?= $e($rec['class_label']); ?></td>
                                <td><span class="label label-default"><?= $e($rec['context_label']); ?></span></td>
                                <td class="comment-cell-text" data-raw-text="<?= $e($rec['comment']); ?>"><?= nl2br($e($rec['comment'])); ?></td>
                                <td class="text-center no-print">
                                  <a class="btn btn-xs btn-info" href="<?= base_url('stakeholder_survey/response_detail/' . $survey_id . '/' . (int) $rec['response_id']); ?>" title="Lihat Detail Responden">
                                    <i class="fa fa-eye"></i>
                                  </a>
                                </td>
                              </tr>
                            <?php endforeach; ?>
                          </tbody>
                        </table>
                      </div>
                    </div>
                  <?php elseif ($qtype === 'ESSAY' || ($qtype === 'RADIO' && !empty($q['comment_prompt']))): ?>
                    <p class="text-muted" style="margin-top: 10px; margin-bottom: 0;">Belum ada komentar yang dikirimkan.</p>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>

        <!-- TAB 2: WORD & PHRASE INSIGHTS -->
        <div role="tabpanel" class="tab-pane" id="tab-keywords">
          <?php if (empty($all_comments)): ?>
            <div class="alert alert-info">Belum ada komentar atau essay untuk dianalisis pada filter ini.</div>
          <?php else: ?>
            <div class="panel panel-default" style="border-radius: 12px;">
              <div class="panel-heading" style="background: #f8fafc; border-radius: 12px 12px 0 0;">
                <div class="row">
                  <div class="col-md-7">
                    <h4 style="margin: 0; font-size: 16px; font-weight: 700;">
                      <i class="fa fa-tags text-primary"></i> Ekstraksi Kata &amp; Frasa Terbanyak (Bilingual ID + EN)
                    </h4>
                    <small class="text-muted">Kata umum/stopwords (seperti <em>yang, dan, anak, mhis, the, very</em>) disaring otomatis. Klik kata atau frasa untuk memfilter komentar terkait.</small>
                  </div>
                  <div class="col-md-5 text-right form-inline" style="margin-top: 4px;">
                    <label for="kwQuestionSelect" style="font-size: 12px; margin-right: 6px;">Sumber Pertanyaan:</label>
                    <select id="kwQuestionSelect" class="form-control input-sm" style="max-width: 260px;">
                      <option value="all">Semua Pertanyaan Komentar (<?= count($all_comments); ?>)</option>
                      <?php foreach ($results as $res_idx => $res): ?>
                        <?php if (!empty($res['comment_records'])): ?>
                          <option value="<?= (int) $res['question']['id']; ?>">
                            Q<?= $res_idx + 1; ?>: <?= $e(mb_strimwidth($res['question']['question'], 0, 42, '...', 'UTF-8')); ?> (<?= count($res['comment_records']); ?>)
                          </option>
                        <?php endif; ?>
                      <?php endforeach; ?>
                    </select>
                  </div>
                </div>
              </div>
              <div class="panel-body">
                <div class="row">
                  <div class="col-md-6">
                    <h5 style="font-weight: 700; margin-top: 0;">
                      <i class="fa fa-font"></i> Top Kata (Unigram)
                    </h5>
                    <div id="overallUnigramChips" style="margin-bottom: 12px;"></div>
                    <div id="overallUnigramBars"></div>
                  </div>
                  <div class="col-md-6">
                    <h5 style="font-weight: 700; margin-top: 0;">
                      <i class="fa fa-quote-left"></i> Top Frasa 2-Kata (Bigram)
                    </h5>
                    <div id="overallBigramChips" style="margin-bottom: 12px;"></div>
                    <div id="overallBigramBars"></div>
                  </div>
                </div>

                <hr>
                <div id="overallKwFilterBanner" class="alert alert-info" style="display: none; padding: 8px 14px; margin-bottom: 12px;">
                  <span>Menampilkan komentar yang mengandung: <strong id="overallKwActiveTerm"></strong></span>
                  <button type="button" id="overallKwClearBtn" class="btn btn-xs btn-default pull-right">Reset Filter</button>
                </div>

                <div class="table-responsive">
                  <table class="table table-striped table-bordered table-condensed" id="overallCommentsTable" style="width: 100%;">
                    <thead>
                      <tr>
                        <th style="width: 40px;">No.</th>
                        <th style="width: 120px;">Kelas</th>
                        <th style="width: 180px;">Pertanyaan</th>
                        <th style="width: 130px;">Konteks</th>
                        <th>Komentar Orang Tua</th>
                        <th style="width: 75px;">Detail</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($all_comments as $idx => $rec): ?>
                        <tr data-question-id="<?= (int) $rec['question_id']; ?>">
                          <td><?= $idx + 1; ?></td>
                          <td><?= $e($rec['class_label']); ?></td>
                          <td style="font-size: 12px;"><?= $e(mb_strimwidth($rec['question_label'], 0, 70, '...', 'UTF-8')); ?></td>
                          <td><span class="label label-default"><?= $e($rec['context_label']); ?></span></td>
                          <td class="comment-cell-text" data-raw-text="<?= $e($rec['comment']); ?>"><?= nl2br($e($rec['comment'])); ?></td>
                          <td class="text-center">
                            <a class="btn btn-xs btn-info" href="<?= base_url('stakeholder_survey/response_detail/' . $survey_id . '/' . (int) $rec['response_id']); ?>">
                              <i class="fa fa-eye"></i>
                            </a>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          <?php endif; ?>
        </div>

        <!-- TAB 3: PARTICIPATION & PENDING STUDENTS -->
        <div role="tabpanel" class="tab-pane" id="tab-participation">
          <div class="panel panel-default" style="border-radius: 12px;">
            <div class="panel-heading" style="background: #f8fafc; border-radius: 12px 12px 0 0;">
              <h4 style="margin: 0; font-size: 16px; font-weight: 700;">
                <i class="fa fa-graduation-cap text-success"></i> Rekap Partisipasi per Kelas
              </h4>
            </div>
            <div class="panel-body">
              <div class="table-responsive">
                <table class="table table-striped table-bordered table-condensed" id="classParticipationTable" style="width: 100%;">
                  <thead>
                    <tr class="active">
                      <th>Kelas</th>
                      <th class="text-center">Target Siswa</th>
                      <th class="text-center">Completed</th>
                      <th class="text-center">Draft</th>
                      <th class="text-center">Belum Mengisi</th>
                      <th style="width: 220px;">Completion Rate</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($participation['classes'] as $cp): ?>
                      <tr>
                        <td><strong><?= $e($cp['class_label']); ?></strong></td>
                        <td class="text-center"><?= (int) $cp['target_count']; ?></td>
                        <td class="text-center"><span class="label label-success"><?= (int) $cp['completed_count']; ?></span></td>
                        <td class="text-center"><span class="label label-warning"><?= (int) $cp['draft_count']; ?></span></td>
                        <td class="text-center"><span class="label label-default"><?= (int) $cp['not_started_count']; ?></span></td>
                        <td>
                          <?php if ($cp['completion_rate'] !== null): ?>
                            <div style="display: flex; align-items: center; gap: 8px;">
                              <div class="progress progress-slim" style="flex: 1;">
                                <div class="progress-bar <?= $cp['completion_rate'] >= 80 ? 'progress-bar-success' : ($cp['completion_rate'] >= 50 ? 'progress-bar-warning' : 'progress-bar-danger'); ?>" style="width: <?= min(100, (float) $cp['completion_rate']); ?>%;"></div>
                              </div>
                              <span style="min-width: 45px; font-weight: 600; font-size: 12px;"><?= $e($cp['completion_rate']); ?>%</span>
                            </div>
                          <?php else: ?>
                            <span class="text-muted">N/A</span>
                          <?php endif; ?>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <div class="panel panel-default" style="border-radius: 12px;">
            <div class="panel-heading" style="background: #f8fafc; border-radius: 12px 12px 0 0;">
              <h4 style="margin: 0; font-size: 16px; font-weight: 700;">
                <i class="fa fa-clock-o text-warning"></i> Daftar Siswa Belum Selesai Mengisi (<?= count($participation['pending_students']); ?>)
              </h4>
            </div>
            <div class="panel-body">
              <div class="table-responsive">
                <table class="table table-striped table-bordered table-condensed" id="pendingStudentsTable" style="width: 100%;">
                  <thead>
                    <tr class="active">
                      <th style="width: 45px;">No.</th>
                      <th>NIS</th>
                      <th>Nama Siswa</th>
                      <th>Kelas</th>
                      <th class="text-center">Status</th>
                      <th>Terakhir Diperbarui</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($participation['pending_students'] as $idx => $ps): ?>
                      <tr>
                        <td><?= $idx + 1; ?></td>
                        <td><?= $e($ps['nis']); ?></td>
                        <td><?= $e($ps['student_name']); ?></td>
                        <td><?= $e($ps['class_label']); ?></td>
                        <td class="text-center">
                          <?php if ($ps['status'] === 'DRAFT'): ?>
                            <span class="label label-warning">DRAFT</span>
                          <?php else: ?>
                            <span class="label label-default">NOT STARTED</span>
                          <?php endif; ?>
                        </td>
                        <td><?= $ps['updated_at'] ? $e($ps['updated_at']) : '&mdash;'; ?></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
(function () {
  var keywordDataByQuestion = <?= json_encode($by_question_kw, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>;
  var keywordDataOverall = <?= json_encode($overall_kw, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>;

  function escapeHtml(str) {
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function escapeRegex(str) {
    return String(str).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
  }

  function highlightCellText($cell, term) {
    var raw = $cell.attr('data-raw-text');
    if (typeof raw !== 'string') {
      return;
    }
    var safeHtml = escapeHtml(raw);
    if (term) {
      var pattern = new RegExp('(' + escapeRegex(escapeHtml(term)) + ')', 'gi');
      safeHtml = safeHtml.replace(pattern, '<mark class="kw-highlight">$1</mark>');
    }
    $cell.html(safeHtml.replace(/\r?\n/g, '<br>'));
  }

  function containsTerm(rawText, term) {
    if (!term) {
      return true;
    }
    var text = String(rawText || '').toLowerCase();
    var needle = String(term).toLowerCase();
    if (needle.indexOf(' ') !== -1) {
      return text.indexOf(needle) !== -1;
    }
    var regex = new RegExp('(^|[^a-z0-9])' + escapeRegex(needle) + '([^a-z0-9]|$)', 'i');
    return regex.test(text);
  }

  $(document).ready(function () {
    // 1. Language toggle
    $('.lang-toggle-btn').on('click', function () {
      var mode = $(this).data('mode');
      var $root = $('#surveyResultsRoot');
      $root.removeClass('mode-both mode-en mode-id').addClass('mode-' + mode);
      $('.lang-toggle-btn').removeClass('btn-primary').addClass('btn-default');
      $(this).removeClass('btn-default').addClass('btn-primary');
    });

    // 2. Grade -> Class cascading filter
    function syncClassFilterOptions() {
      var selectedGrade = $('#filterTingkat').val();
      var $classSelect = $('#filterClassId');
      $classSelect.find('option').each(function () {
        var optGrade = $(this).attr('data-tingkat');
        if (!optGrade || !selectedGrade || String(optGrade) === String(selectedGrade)) {
          $(this).show();
        } else {
          $(this).hide();
          if ($(this).is(':selected')) {
            $classSelect.val('');
          }
        }
      });
    }
    $('#filterTingkat').on('change', syncClassFilterOptions);
    syncClassFilterOptions();

    // 3. Quick Jump to Question
    $('#quickJumpQuestion').on('change', function () {
      var target = $(this).val();
      if (!target) {
        return;
      }
      $('#surveyResultsTabs a[href="#tab-questions"]').tab('show');
      var $el = $(target);
      if ($el.length) {
        $('html, body').animate({ scrollTop: $el.offset().top - 70 }, 300);
      }
    });

    // 4. Per-question comments DataTables + clickable keyword chips
    var qTableState = {};
    $('.q-comment-section').each(function () {
      var $section = $(this);
      var qid = String($section.data('question-id'));
      var $tableEl = $section.find('.q-comments-table');
      var tableNode = $tableEl.get(0);
      qTableState[qid] = { term: '' };

      var dt = $tableEl.DataTable({
        pageLength: 5,
        lengthMenu: [5, 10, 25, 50],
        order: [[0, 'asc']],
        language: {
          emptyTable: 'Tidak ada komentar.',
          zeroRecords: 'Tidak ada komentar yang cocok.'
        }
      });

      $.fn.dataTable.ext.search.push(function (settings, data, dataIndex) {
        if (settings.nTable !== tableNode) {
          return true;
        }
        var activeTerm = qTableState[qid].term;
        if (!activeTerm) {
          return true;
        }
        var rowNode = settings.aoData[dataIndex].nTr;
        var rawText = $(rowNode).find('.comment-cell-text').attr('data-raw-text') || '';
        return containsTerm(rawText, activeTerm);
      });

      function applyQuestionKeyword(term) {
        qTableState[qid].term = term;
        $section.find('.q-kw-chip').removeClass('active');
        if (term) {
          $section.find('.q-kw-chip').filter(function () {
            return $(this).attr('data-term') === term;
          }).addClass('active');
          $section.find('.q-reset-kw-btn').show();
        } else {
          $section.find('.q-reset-kw-btn').hide();
        }
        dt.rows().nodes().to$().find('.comment-cell-text').each(function () {
          highlightCellText($(this), term);
        });
        dt.draw();
      }

      $section.on('click', '.q-kw-chip', function () {
        var clickedTerm = $(this).attr('data-term');
        applyQuestionKeyword(qTableState[qid].term === clickedTerm ? '' : clickedTerm);
      });
      $section.on('click', '.q-reset-kw-btn', function () {
        applyQuestionKeyword('');
      });
    });

    // 5. Tab 2: Overall Keyword & Phrase Insights
    var overallTableEl = $('#overallCommentsTable');
    if (overallTableEl.length) {
      var overallTableNode = overallTableEl.get(0);
      var overallState = { questionId: 'all', term: '' };

      var overallDt = overallTableEl.DataTable({
        pageLength: 10,
        lengthMenu: [10, 25, 50, 100],
        order: [[0, 'asc']],
        language: {
          emptyTable: 'Belum ada komentar.',
          zeroRecords: 'Tidak ada komentar yang cocok dengan filter.'
        }
      });

      $.fn.dataTable.ext.search.push(function (settings, data, dataIndex) {
        if (settings.nTable !== overallTableNode) {
          return true;
        }
        var rowNode = settings.aoData[dataIndex].nTr;
        if (overallState.questionId !== 'all') {
          var rowQid = String($(rowNode).attr('data-question-id') || '');
          if (rowQid !== overallState.questionId) {
            return false;
          }
        }
        if (overallState.term) {
          var rawText = $(rowNode).find('.comment-cell-text').attr('data-raw-text') || '';
          return containsTerm(rawText, overallState.term);
        }
        return true;
      });

      function renderInsightGroup(items, $chipsContainer, $barsContainer, isBigram) {
        $chipsContainer.empty();
        $barsContainer.empty();
        if (!items || !items.length) {
          $chipsContainer.html('<p class="text-muted" style="font-size: 12px;">Belum cukup data untuk membentuk daftar ini.</p>');
          return;
        }
        var maxCount = items[0].comments_count || 1;
        var topForBars = items.slice(0, 8);

        for (var i = 0; i < items.length; i++) {
          var item = items[i];
          var cls = 'keyword-chip overall-kw-chip' + (isBigram ? ' chip-bigram' : '');
          if (overallState.term === item.term) {
            cls += ' active';
          }
          var $chip = $('<span/>', {
            'class': cls,
            'data-term': item.term,
            'title': item.comments_count + ' komentar (' + item.mentions + 'x disebut)'
          }).append(
            document.createTextNode(item.term + ' '),
            $('<span/>', { 'class': 'chip-count', text: item.comments_count })
          );
          $chipsContainer.append($chip);
        }

        for (var j = 0; j < topForBars.length; j++) {
          var barItem = topForBars[j];
          var widthPct = Math.max(4, Math.round((barItem.comments_count / maxCount) * 100));
          var barColor = isBigram ? '#7c3aed' : '#2563eb';
          var $row = $('<div/>', { 'class': 'kw-bar-row' });
          var $meta = $('<div/>', { 'class': 'kw-bar-meta' }).append(
            $('<span/>', { style: 'font-weight: 600;', text: barItem.term }),
            $('<span/>', { 'class': 'text-muted', text: barItem.comments_count + ' komentar (' + barItem.mentions + 'x)' })
          );
          var $prog = $('<div/>', { 'class': 'progress progress-slim' }).append(
            $('<div/>', { 'class': 'progress-bar', style: 'width:' + widthPct + '%; background:' + barColor + ';' })
          );
          $row.append($meta, $prog);
          $barsContainer.append($row);
        }
      }

      function refreshOverallKeywordsPanel() {
        var insights = overallState.questionId === 'all'
          ? keywordDataOverall
          : (keywordDataByQuestion[overallState.questionId] || { unigrams: [], bigrams: [] });

        renderInsightGroup(insights.unigrams || [], $('#overallUnigramChips'), $('#overallUnigramBars'), false);
        renderInsightGroup(insights.bigrams || [], $('#overallBigramChips'), $('#overallBigramBars'), true);

        if (overallState.term) {
          $('#overallKwActiveTerm').text(overallState.term);
          $('#overallKwFilterBanner').show();
        } else {
          $('#overallKwFilterBanner').hide();
        }

        overallDt.rows().nodes().to$().find('.comment-cell-text').each(function () {
          highlightCellText($(this), overallState.term);
        });
        overallDt.draw();
      }

      $('#kwQuestionSelect').on('change', function () {
        overallState.questionId = String($(this).val());
        overallState.term = '';
        refreshOverallKeywordsPanel();
      });

      $('#tab-keywords').on('click', '.overall-kw-chip', function () {
        var term = $(this).attr('data-term');
        overallState.term = (overallState.term === term) ? '' : term;
        refreshOverallKeywordsPanel();
      });

      $('#overallKwClearBtn').on('click', function () {
        overallState.term = '';
        refreshOverallKeywordsPanel();
      });

      refreshOverallKeywordsPanel();
    }

    // 6. Tab 3: Participation DataTables
    if ($('#classParticipationTable').length) {
      $('#classParticipationTable').DataTable({
        pageLength: 25,
        lengthMenu: [10, 25, 50],
        order: [],
        language: {
          emptyTable: 'Belum ada data kelas pada tahun ajaran ini.'
        }
      });
    }
    if ($('#pendingStudentsTable').length) {
      $('#pendingStudentsTable').DataTable({
        pageLength: 25,
        lengthMenu: [10, 25, 50, 100],
        order: [[0, 'asc']],
        language: {
          emptyTable: 'Seluruh siswa target sudah menyelesaikan survey.'
        }
      });
    }
  });
})();
</script>
