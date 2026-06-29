<?php
require_once __DIR__ . '/BaseEntity.php';

class ApiToken extends BaseEntity
{
    public static function tableName()
    {
        return 'api_tokens';
    }

    public static function primaryKey()
    {
        return 'token_id';
    }

    public static function fields()
    {
        return ['token_id', 'user_id', 'token', 'expires_at', 'created_at', 'revoked_at'];
    }

    public static function requiredFields()
    {
        return ['user_id', 'token'];
    }
}
