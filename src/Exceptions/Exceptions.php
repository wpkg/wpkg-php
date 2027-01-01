<?php namespace WPKG\Exceptions;

/**
 * Class Exceptions
 * @package WPKG\Exceptions
 */
class Exceptions extends \Exception
{
    public function errorLog(string $error)
    {
        error_log($error);
        return false;
    }
}
