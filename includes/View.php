<?php
namespace gazzit_simplepopup;

if (!defined('ABSPATH')) exit;

class View extends Magic {

    protected $_path = GAZZIT_POPUP_PLUGIN_MAIN_PATH;

    protected $_template = 'default';

    protected $_isAdmin = false;

    protected $_adminPath = '/admin';

    public function setRenderPath($path)
    {
        $this->_path = $path;
    }

    public function getRenderPath()
    {
        return $this->_path;
    }

    public function getTemplate()
    {
        return $this->_template;
    }

    public function setTemplate($template)
    {
        $this->_template = $template;
    }

    public function isIsAdmin()
    {
        return $this->_isAdmin;
    }

    public function setIsAdmin($isAdmin)
    {
        $this->_isAdmin = $isAdmin;
    }

    function render($filename) {

        if ($this->_isAdmin) {
            $fn = $this->getRenderPath() . $this->_adminPath . '/view/';
        } else {
            $fn = $this->getRenderPath() . '/templates/' . $this->_template . '/view/';
        }

        $fn = rtrim($fn,'/').'/'.ltrim($filename,'/');

        if(file_exists($fn) && !is_dir($fn)) {
            ob_start();
            include($fn);
            $result = ob_get_contents();
            ob_end_clean();
        } else {
            throw new Exception(esc_html("Template file $filename not found ($fn)"));
        }
        return $result;
    }

    function escape($string, $esc_type = 'html', $char_set = 'UTF-8')
    {
        switch ($esc_type) {
            case 'html':
                //$string = mb_convert_encoding($string, 'UTF-8', mb_detect_encoding($string));
                return htmlspecialchars($string, ENT_QUOTES|ENT_IGNORE, $char_set);

            case 'htmlall':
                return htmlentities($string, ENT_QUOTES, $char_set);

            case 'url':
                return rawurlencode($string);

            case 'urlpathinfo':
                return str_replace('%2F','/',rawurlencode($string));

            case 'quotes':
                // escape unescaped single quotes
                return preg_replace("%(?<!\\\\)'%", "\\'", $string);

            case 'hex':
                // escape every character into hex
                $return = '';
                for ($x=0; $x < strlen($string); $x++) {
                    $return .= '%' . bin2hex($string[$x]);
                }
                return $return;

            case 'hexentity':
                $return = '';
                for ($x=0; $x < strlen($string); $x++) {
                    $return .= '&#x' . bin2hex($string[$x]) . ';';
                }
                return $return;

            case 'decentity':
                $return = '';
                for ($x=0; $x < strlen($string); $x++) {
                    $return .= '&#' . ord($string[$x]) . ';';
                }
                return $return;

            case 'javascript':
                // escape quotes and backslashes, newlines, etc.
                return strtr($string, array('\\'=>'\\\\',"'"=>"\\'",'"'=>'\\"',"\r"=>'\\r',"\n"=>'\\n','</'=>'<\/'));

            case 'mail':
                // safe way to display e-mail address on a web page
                return str_replace(array('@', '.'),array(' [AT] ', ' [DOT] '), $string);

            case 'nonstd':
                // escape non-standard chars, such as ms document quotes
                $_res = '';
                for($_i = 0, $_len = strlen($string); $_i < $_len; $_i++) {
                    $_ord = ord(substr($string, $_i, 1));
                    // non-standard char, escape it
                    if($_ord >= 126){
                        $_res .= '&#' . $_ord . ';';
                    }
                    else {
                        $_res .= substr($string, $_i, 1);
                    }
                }
                return $_res;

            default:
                return $string;
        }
    }

    public function moneyFormat($money, $dec = 2, $dec_point = '.', $thousand_sep = ' '){
        return number_format(floatval($money), $dec, $dec_point, $thousand_sep);
    }
    public function dateFormat($date, $format = 'Y-m-d'){
        return gmdate($format, strtotime($date));
    }
    public function dateHumanFormat($date){
        return $this->dateFormat($date, 'd M Y');
    }
    public function dateTimeHumanFormat($date){
        return $this->dateFormat($date, 'd M Y H:i');
    }

    /**
     * Load from database, if exists, directory name of template by key settings
     */
    public function setPluginTemplates()
    {
        /*$tmp = WPWCCSettings::getOption('plugin_template');
        if ($tmp && $tmp != '') {
            if (is_dir($this->_path . '/templates/' . $tmp)) {
                $this->_template = $tmp;
            }
        }*/
    }

    public function loadImage($name = '')
    {
        $fn = $this->inPluginPath('images');

        if ($this->isPluginFileExists($fn . $name)) {
            return plugins_url($fn . $name, dirname(__FILE__));
        }

        return '';
    }

    public function loadStyles($name = '', $requirements = [])
    {
        $fn = $this->inPluginPath('css');

        if ($this->isPluginFileExists($fn . $name)) {
            $key = $this->fileNameToKey($name);
            wp_enqueue_style($key, plugins_url($fn . $name, dirname(__FILE__)), $requirements, GAZZIT_POPUP_VERSION);
            return $key;
        }

        return false;
    }

    public function loadScripts($name = '', $requirements = [])
    {
        $fn = $this->inPluginPath('js');

        if ($this->isPluginFileExists($fn . $name)) {
            $key = $this->fileNameToKey($name);
            wp_enqueue_script($key, plugins_url($fn . $name, dirname(__FILE__)), $requirements, GAZZIT_POPUP_VERSION, true);
            return $key;
        }

        return false;
    }

    private function inPluginPath($dir)
    {
        if ($this->_isAdmin) {
            return $this->_adminPath . '/assets/' . $dir . '/';
        }

        return '/templates/' . $this->_template . '/' . $dir . '/';
    }

    private function isPluginFileExists($path)
    {
        //echo file_exists($this->_path . $path)."###". $this->_path . $path."<br>";
        $rez = file_exists($this->_path . $path);
        if(!$rez){
            //mail('','Doest exist file'.$path,'Please check file :'.$this->_path . $path);
        }
        return $rez;
    }

    private function fileNameToKey($name)
    {
        return GAZZIT_POPUP_PLUGIN_ID.'_'.strtolower(str_replace(['.js', '.css', '/', '.', '-'], ['', '', '_', '_', '_'], $name));
    }
}
