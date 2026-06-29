<?php
require_once __DIR__ . '/BaseEntity.php';

class ClassRoom extends BaseEntity
{
    public static function tableName()
    {
        return 'classes';
    }

    public static function primaryKey()
    {
        return 'class_id';
    }

    public static function fields()
    {
        return ['class_id', 'class_name', 'major_id', 'faculty_id', 'academic_year', 'advisor_id', 'status'];
    }

    public static function requiredFields()
    {
        return ['class_id', 'class_name'];
    }
}
