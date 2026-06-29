<?php
require_once __DIR__ . '/BaseEntity.php';

class Course extends BaseEntity
{
    public static function tableName()
    {
        return 'courses';
    }

    public static function primaryKey()
    {
        return 'course_id';
    }

    public static function fields()
    {
        return ['course_id', 'course_name', 'credit', 'theory_credit', 'practice_credit', 'major_id', 'semester', 'status'];
    }

    public static function requiredFields()
    {
        return ['course_id', 'course_name'];
    }
}
