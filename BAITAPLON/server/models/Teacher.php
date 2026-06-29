<?php
require_once __DIR__ . '/BaseEntity.php';

class Teacher extends BaseEntity
{
    public static function tableName()
    {
        return 'teachers';
    }

    public static function primaryKey()
    {
        return 'teacher_id';
    }

    public static function fields()
    {
        return ['teacher_id', 'user_id', 'full_name', 'department_id', 'faculty_id', 'email', 'phone', 'academic_rank', 'degree', 'status'];
    }

    public static function requiredFields()
    {
        return ['teacher_id', 'full_name'];
    }
}
