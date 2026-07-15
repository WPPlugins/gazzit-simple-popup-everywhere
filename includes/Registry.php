<?php
namespace gazzit_simplepopup;
if (!defined('ABSPATH')) exit;
class Registry extends Magic
{
    /**
     *  To use without Zend Framework
     */
    public $_inititated = 0;
    static $instance;

    public static function & getInstance($config_file = '')
    {
        if (!isset(self::$instance) || !self::$instance) {
            $c = __CLASS__;
            self::$instance = new $c ($config_file);
        }
        return self::$instance;
    }

    static public function get($variable)
    {
        $variable[0] = ucfirst($variable[0]);
        $r = &Registry::getInstance();
        $var = Registry::_implodeCase($variable);
        if (isset($r->$variable)) {
            return $r->{"get$var"}();
        }
        return null;
    }

    static public function set($var, $value)
    {
        $var[0] = ucfirst($var[0]);
        Registry::getInstance()->{"set$var"}($value);
    }

    static public function unRegister($var)
    {
        Registry::getInstance()->del($var);
    }

    static public function isRegistered($var)
    {
        $var[0] = ucfirst($var[0]);
        $r = Registry::getInstance();
        if (isset($r->$var))
            return true;
        else
            return false;
    }
}