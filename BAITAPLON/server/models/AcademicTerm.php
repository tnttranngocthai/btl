<?php
require_once __DIR__ . '/BaseEntity.php';

class AcademicTerm extends BaseEntity
{
    public static function tableName()
    {
        return 'academic_terms';
    }

    public static function primaryKey()
    {
        return 'term_id';
    }

    public static function fields()
    {
        return ['term_id', 'term_name', 'academic_year', 'start_date', 'end_date', 'status'];
    }

    public static function requiredFields()
    {
        return ['term_id', 'term_name'];
    }
}
