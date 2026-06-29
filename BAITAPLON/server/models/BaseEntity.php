<?php
/**
 * BaseEntity
 *
 * Entity/model layer dùng để mô tả cấu trúc dữ liệu nghiệp vụ.
 * Repository chịu trách nhiệm truy vấn DB; Entity mô tả bản thân đối tượng.
 */
abstract class BaseEntity
{
    protected $attributes = [];

    public function __construct(array $data = [])
    {
        $this->fill($data);
    }

    public static function tableName()
    {
        return '';
    }

    public static function primaryKey()
    {
        return 'id';
    }

    public static function fields()
    {
        return [];
    }

    public static function requiredFields()
    {
        return [];
    }

    public function fill(array $data)
    {
        foreach (static::fields() as $field) {
            if (array_key_exists($field, $data)) {
                $this->attributes[$field] = $data[$field];
            } elseif (!array_key_exists($field, $this->attributes)) {
                $this->attributes[$field] = null;
            }
        }
        return $this;
    }

    public function toArray()
    {
        return $this->attributes;
    }

    public function validate()
    {
        $errors = [];
        foreach (static::requiredFields() as $field) {
            $value = $this->attributes[$field] ?? null;
            if ($value === null || trim((string)$value) === '') {
                $errors[$field] = 'required';
            }
        }
        return $errors;
    }

    public function __get($name)
    {
        return $this->attributes[$name] ?? null;
    }

    public function __set($name, $value)
    {
        if (in_array($name, static::fields(), true)) {
            $this->attributes[$name] = $value;
        }
    }
}
