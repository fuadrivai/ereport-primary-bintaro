-- Run once only, after verifying the target MIDTERM survey exists and has no responses.
-- Apply stakeholder_survey_ranked_checkbox.sql before running this seed.
-- Apply stakeholder_survey_radio_comment.sql before collecting RADIO reason responses.
-- Replace this with the survey ID from the target database (IDs may differ by environment).
SET @survey_id = 1;
SET @now = NOW();

START TRANSACTION;

UPDATE stakeholder_survey_questions
SET is_active = 'N', updated_at = @now
WHERE survey_id = @survey_id
  AND question = 'Question 1'
  AND question_indonesian = 'Pertanyaan Pertama'
  AND is_active = 'Y';

INSERT INTO stakeholder_survey_questions
(survey_id, question, question_indonesian, question_type, is_required, sort_order, is_active, is_ranked, created_at, updated_at)
VALUES
(@survey_id, 'To what extent have you seen positive changes in your child’s character and Islamic values (e.g., honesty, discipline, manners, worship) since joining MHIS?', 'Seberapa besar perubahan positif yang Ayah/Bunda lihat pada akhlak dan nilai-nilai keislaman Ananda (misalnya kejujuran, disiplin, adab, ibadah) sejak Ananda bersekolah di MHIS?', 'ESSAY', 'Y', 1, 'Y', 'N', @now, @now);

INSERT INTO stakeholder_survey_questions
(survey_id, question, question_indonesian, question_type, is_required, sort_order, is_active, is_ranked, created_at, updated_at)
VALUES
(@survey_id, 'How would you rate the following aspects of your child’s learning at MHIS?', 'Bagaimana penilaian Ayah/Bunda terhadap hal-hal berikut dalam pembelajaran Ananda di MHIS?', 'RATING_MATRIX', 'Y', 2, 'Y', 'N', @now, @now);
SET @question_id = LAST_INSERT_ID();
INSERT INTO stakeholder_survey_question_options (question_id, option_label, option_label_indonesian, sort_order, created_at, updated_at) VALUES
(@question_id, 'Very dissatisfied', 'Sangat tidak puas', 0, @now, @now),
(@question_id, 'Dissatisfied', 'Tidak puas', 1, @now, @now),
(@question_id, 'Satisfied', 'Puas', 2, @now, @now),
(@question_id, 'Very satisfied', 'Sangat puas', 3, @now, @now);
INSERT INTO stakeholder_survey_question_items (question_id, item_label, item_label_indonesian, sort_order, created_at, updated_at) VALUES
(@question_id, 'Clarity of your child’s learning progress and next steps', 'Kejelasan capaian belajar Ananda dan langkah selanjutnya', 0, @now, @now),
(@question_id, 'Academic support programs, e.g., learning support and enrichment', 'Program pendukung akademik, misalnya learning support dan pengayaan', 1, @now, @now),
(@question_id, 'Digital learning tools', 'Aplikasi pembelajaran digital', 2, @now, @now);

INSERT INTO stakeholder_survey_questions
(survey_id, question, question_indonesian, question_type, is_required, sort_order, is_active, is_ranked, created_at, updated_at)
VALUES
(@survey_id, 'How would you rate your child’s homeroom teacher on the following?', 'Bagaimana penilaian Ayah/Bunda terhadap homeroom teacher Ananda pada hal berikut?', 'RATING_MATRIX', 'Y', 3, 'Y', 'N', @now, @now);
SET @question_id = LAST_INSERT_ID();
INSERT INTO stakeholder_survey_question_options (question_id, option_label, option_label_indonesian, sort_order, created_at, updated_at) VALUES
(@question_id, 'Very dissatisfied', 'Sangat tidak puas', 0, @now, @now),
(@question_id, 'Dissatisfied', 'Tidak puas', 1, @now, @now),
(@question_id, 'Satisfied', 'Puas', 2, @now, @now),
(@question_id, 'Very satisfied', 'Sangat puas', 3, @now, @now);
INSERT INTO stakeholder_survey_question_items (question_id, item_label, item_label_indonesian, sort_order, created_at, updated_at) VALUES
(@question_id, 'Knows my child’s character, strengths, and needs', 'Mengenal karakter, kekuatan, dan kebutuhan Ananda', 0, @now, @now),
(@question_id, 'Easy to reach and responds promptly and clearly', 'Mudah dihubungi serta merespons dengan cepat dan jelas', 1, @now, @now),
(@question_id, 'Gives constructive feedback on my child’s progress', 'Memberikan masukan yang konstruktif tentang perkembangan Ananda', 2, @now, @now);

INSERT INTO stakeholder_survey_questions
(survey_id, question, question_indonesian, question_type, is_required, sort_order, is_active, is_ranked, created_at, updated_at)
VALUES
(@survey_id, 'How safe and comfortable does your child feel at school (physically, emotionally, and socially)?', 'Seberapa aman dan nyaman Ananda berada di sekolah (secara fisik, emosional, dan sosial)?', 'ESSAY', 'Y', 4, 'Y', 'N', @now, @now);

INSERT INTO stakeholder_survey_questions
(survey_id, question, question_indonesian, question_type, is_required, sort_order, is_active, is_ranked, created_at, updated_at)
VALUES
(@survey_id, 'How would you rate the following?', 'Bagaimana penilaian Ayah/Bunda terhadap hal berikut?', 'RATING_MATRIX', 'Y', 5, 'Y', 'N', @now, @now);
SET @question_id = LAST_INSERT_ID();
INSERT INTO stakeholder_survey_question_options (question_id, option_label, option_label_indonesian, sort_order, created_at, updated_at) VALUES
(@question_id, 'Very dissatisfied', 'Sangat tidak puas', 0, @now, @now),
(@question_id, 'Dissatisfied', 'Tidak puas', 1, @now, @now),
(@question_id, 'Satisfied', 'Puas', 2, @now, @now),
(@question_id, 'Very satisfied', 'Sangat puas', 3, @now, @now);
INSERT INTO stakeholder_survey_question_items (question_id, item_label, item_label_indonesian, sort_order, created_at, updated_at) VALUES
(@question_id, 'Wellbeing support: knowing who to contact at school when your child faces a social or emotional challenge and how helpful the support is', 'Dukungan well-being: kejelasan tentang siapa yang harus dihubungi di sekolah saat Ananda menghadapi tantangan sosial atau emosional, dan seberapa membantu dukungannya', 0, @now, @now),
(@question_id, 'Facilities and cleanliness (classrooms, toilets, prayer areas, and play areas)', 'Fasilitas dan kebersihan (kelas, toilet, musala, area bermain)', 1, @now, @now),
(@question_id, 'Community activities that help parents feel connected', 'Kegiatan bersama orang tua yang membuat orang tua merasa dekat satu sama lain', 2, @now, @now);

INSERT INTO stakeholder_survey_questions
(survey_id, question, question_indonesian, question_type, is_required, sort_order, is_active, is_ranked, created_at, updated_at)
VALUES
(@survey_id, 'How would you rate the following?', 'Bagaimana penilaian Ayah/Bunda terhadap hal berikut?', 'RATING_MATRIX', 'Y', 6, 'Y', 'N', @now, @now);
SET @question_id = LAST_INSERT_ID();
INSERT INTO stakeholder_survey_question_options (question_id, option_label, option_label_indonesian, sort_order, created_at, updated_at) VALUES
(@question_id, 'Very dissatisfied', 'Sangat tidak puas', 0, @now, @now),
(@question_id, 'Dissatisfied', 'Tidak puas', 1, @now, @now),
(@question_id, 'Satisfied', 'Puas', 2, @now, @now),
(@question_id, 'Very satisfied', 'Sangat puas', 3, @now, @now);
INSERT INTO stakeholder_survey_question_items (question_id, item_label, item_label_indonesian, sort_order, created_at, updated_at) VALUES
(@question_id, 'Overall communication from the division to parents', 'Komunikasi yang dilakukan divisi kepada orang tua secara keseluruhan', 0, @now, @now),
(@question_id, 'MH Portal as the main information hub from the school', 'MH Portal sebagai pusat informasi dari sekolah', 1, @now, @now),
(@question_id, 'How effectively MHIS responds to parent feedback, including through Constructive Meeting', 'Seberapa efektif MHIS menanggapi masukan orang tua, termasuk melalui Constructive Meeting', 2, @now, @now);

INSERT INTO stakeholder_survey_questions
(survey_id, question, question_indonesian, comment_prompt, comment_prompt_indonesian, question_type, is_required, sort_order, is_active, is_ranked, created_at, updated_at)
VALUES
(@survey_id, 'How satisfied are you with the following services?', 'Seberapa puas Ayah/Bunda dengan layanan berikut?', 'Which service needs the most improvement, and what would you suggest?', 'Layanan mana yang paling perlu diperbaiki dan apa rekomendasi Ayah/Bunda?', 'RATING_MATRIX', 'Y', 7, 'Y', 'N', @now, @now);
SET @question_id = LAST_INSERT_ID();
INSERT INTO stakeholder_survey_question_options (question_id, option_label, option_label_indonesian, sort_order, created_at, updated_at) VALUES
(@question_id, 'Very dissatisfied', 'Sangat tidak puas', 0, @now, @now),
(@question_id, 'Dissatisfied', 'Tidak puas', 1, @now, @now),
(@question_id, 'Satisfied', 'Puas', 2, @now, @now),
(@question_id, 'Very satisfied', 'Sangat puas', 3, @now, @now);
INSERT INTO stakeholder_survey_question_items (question_id, item_label, item_label_indonesian, sort_order, created_at, updated_at) VALUES
(@question_id, 'Drop-off and pick-up', 'Antar-jemput', 0, @now, @now),
(@question_id, 'Canteen and food', 'Kantin dan makanan', 1, @now, @now),
(@question_id, 'Administration (payments, letters, permissions)', 'Administrasi (pembayaran, surat, perizinan)', 2, @now, @now);

INSERT INTO stakeholder_survey_questions
(survey_id, question, question_indonesian, question_type, is_required, min_choices, max_choices, is_ranked, sort_order, is_active, created_at, updated_at)
VALUES
(@survey_id, 'Which three things matter most to you in choosing and staying with a school? (Choose and rank your top 3.)', 'Tiga hal apa yang paling penting untuk Ayah/Bunda dalam memilih dan bertahan di sebuah sekolah? (Pilih dan urutkan 3 teratas)', 'CHECKBOX', 'Y', 3, 3, 'Y', 8, 'Y', @now, @now);
SET @question_id = LAST_INSERT_ID();
INSERT INTO stakeholder_survey_question_options (question_id, option_label, option_label_indonesian, sort_order, created_at, updated_at) VALUES
(@question_id, 'Islamic values and character', 'Nilai-nilai Islam dan akhlak', 0, @now, @now),
(@question_id, 'Academic quality', 'Kualitas akademik', 1, @now, @now),
(@question_id, 'Safe and caring environment', 'Lingkungan yang aman dan penuh kepedulian', 2, @now, @now),
(@question_id, 'Quality of teachers', 'Kualitas guru', 3, @now, @now),
(@question_id, 'Service and communication', 'Layanan dan komunikasi', 4, @now, @now),
(@question_id, 'Facilities', 'Fasilitas', 5, @now, @now),
(@question_id, 'Programs for talents and interests', 'Program untuk bakat dan minat', 6, @now, @now),
(@question_id, 'Cost relative to value received', 'Biaya dibandingkan dengan manfaat yang diterima', 7, @now, @now);

INSERT INTO stakeholder_survey_questions
(survey_id, question, question_indonesian, comment_prompt, comment_prompt_indonesian, question_type, is_required, sort_order, is_active, is_ranked, created_at, updated_at)
VALUES
(@survey_id, 'How likely are you to enrol your child at the next level at MHIS?', 'Seberapa besar kemungkinan Ayah/Bunda mendaftarkan Ananda di level selanjutnya di MHIS?', 'What is the main reason for your answer?', 'Apa alasan utama dari jawaban Ayah/Bunda?', 'RADIO', 'Y', 9, 'Y', 'N', @now, @now);
SET @question_id = LAST_INSERT_ID();
INSERT INTO stakeholder_survey_question_options (question_id, option_label, option_label_indonesian, sort_order, created_at, updated_at) VALUES
(@question_id, 'Definitely', 'Sangat mungkin', 0, @now, @now),
(@question_id, 'Probably', 'Mungkin', 1, @now, @now),
(@question_id, 'Not sure', 'Belum yakin', 2, @now, @now),
(@question_id, 'Probably not', 'Kemungkinan tidak', 3, @now, @now),
(@question_id, 'No', 'Tidak', 4, @now, @now),
(@question_id, 'Not applicable (final level)', 'Tidak berlaku (tingkat akhir)', 5, @now, @now);

INSERT INTO stakeholder_survey_questions
(survey_id, question, question_indonesian, question_type, is_required, sort_order, is_active, is_ranked, created_at, updated_at)
VALUES
(@survey_id, 'What should MHIS keep doing, and what is the one thing it should change first? Please include any concern that has not been addressed yet.', 'Apa yang sebaiknya tetap dipertahankan MHIS, dan satu hal apa yang sebaiknya diubah lebih dulu? Mohon sertakan concern yang belum terjawab, jika ada.', 'ESSAY', 'Y', 10, 'Y', 'N', @now, @now);

COMMIT;
