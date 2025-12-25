<?php
class Payment4Helper {
    public static function lang($string) {
        $default_language = \WHMCS\Config\Setting::getValue('Language');
		$user_language = isset($_SESSION['Language']) ? $_SESSION['Language'] : $default_language;
		
		$file  = __DIR__."/lang/{$user_language}.php";
		if(file_exists($file))
		    $langs = include $file;
		else
		    $langs = include __DIR__."/lang/english.php";

		if(isset($langs[$string]))
		    $string = $langs[$string];

        return $string;
    }
}