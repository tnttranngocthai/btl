<?php
require_once __DIR__ . '/BaseEntity.php';

class TrainingScore extends BaseEntity
{
    public static function tableName()
    {
        return 'student_training_score';
    }

    public static function primaryKey()
    {
        return 'id';
    }

    public static function fields()
    {
        return ['id', 'student_id', 'term_id', 'study_score', 'activity_score', 'discipline_score', 'total_score', 'rank', 'updated_by', 'updated_at'];
    }

    public static function requiredFields()
    {
        return ['student_id', 'term_id'];
    }
}
