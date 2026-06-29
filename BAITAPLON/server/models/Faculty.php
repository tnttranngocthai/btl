<?php
require_once __DIR__ . '/BaseEntity.php';

class Faculty extends BaseEntity
{
    public static function tableName()
    {
        return 'faculties';
    }

    public static function primaryKey()
    {
        return 'faculty_id';
    }

    public static function fields()
    {
        return ['faculty_id', 'faculty_name', 'description', 'status'];
    }

    public static function requiredFields()
    {
        return ['faculty_id', 'faculty_name'];
    }
}
