<?php
require_once __DIR__ . '/BaseEntity.php';

class GradeCorrectionRequest extends BaseEntity
{
    public static function tableName()
    {
        return 'grade_correction_requests';
    }

    public static function primaryKey()
    {
        return 'request_id';
    }

    public static function fields()
    {
        return ['request_id', 'teacher_id', 'student_id', 'offering_id', 'reason', 'status', 'review_note', 'created_at', 'updated_at'];
    }

    public static function requiredFields()
    {
        return ['teacher_id', 'student_id', 'offering_id', 'reason'];
    }
}
