-- Apply once to an existing Stakeholder Survey installation before using
-- RADIO questions with a required essay comment.
ALTER TABLE stakeholder_survey_answers
  ADD COLUMN answer_comment TEXT NULL AFTER answer;
