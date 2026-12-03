ALTER TABLE stakeholder_survey_questions
  ADD COLUMN is_ranked ENUM('Y','N') NOT NULL DEFAULT 'N' AFTER max_choices;
