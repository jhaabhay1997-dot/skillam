-- Migration 014: Add voice_recording question type to exam_questions_meta
ALTER TABLE `exam_questions_meta`
    MODIFY COLUMN `question_type` ENUM(
        'single_mcq',
        'multi_mcq',
        'true_false',
        'fill_blank',
        'short_answer',
        'descriptive',
        'voice_recording'
    ) NOT NULL DEFAULT 'single_mcq';
