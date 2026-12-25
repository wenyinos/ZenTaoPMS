<?php if($extView = $this->getExtViewFile(__FILE__)){include $extView; return helper::cd();}?>
<?php
$webRoot      = $this->app->getWebRoot();
$jsRoot       = $webRoot . "js/";
$themeRoot    = $webRoot . "theme/";
$defaultTheme = $webRoot . 'theme/default/';
$langTheme    = $themeRoot . 'lang/' . $app->getClientLang() . '.css';
$clientTheme  = $this->app->getClientTheme();
/* 兼容历史主题名，映射到新的四套正交明暗风格（purple/ocean/forest/amber）。 */
$legacyStyleMap = array('wenyin' => 'purple', 'lightblue' => 'ocean', 'blackberry' => 'purple', 'default' => 'purple');
$validStyles    = array('purple', 'ocean', 'forest', 'amber');
$defaultStyle   = strtolower((string)$config->default->theme);
if(isset($legacyStyleMap[$defaultStyle])) $defaultStyle = $legacyStyleMap[$defaultStyle];
if(!in_array($defaultStyle, $validStyles)) $defaultStyle = 'purple';

$cookieStyle = strtolower((string)$this->cookie->theme);
if(isset($legacyStyleMap[$cookieStyle])) $cookieStyle = $legacyStyleMap[$cookieStyle];
if(!in_array($cookieStyle, $validStyles)) $cookieStyle = '';
$clientThemeName = $cookieStyle ? $cookieStyle : $defaultStyle;

$clientLang = $this->cookie->lang;
if(!isset($config->langs[$clientLang])) $clientLang = $config->default->lang;
$onlybody   = zget($_GET, 'onlybody', 'no');
$wwwRoot    = $this->app->getWwwRoot();
$themeCssTs = file_exists($wwwRoot . 'theme/wenyin-themes.css') ? filemtime($wwwRoot . 'theme/wenyin-themes.css') : 0;
$themeJsTs  = file_exists($wwwRoot . 'js/wenyin-themes.js') ? filemtime($wwwRoot . 'js/wenyin-themes.js') : 0;
?>
<!DOCTYPE html>
<html lang='<?php echo $app->getClientLang();?>' data-style='<?php echo $clientThemeName;?>' data-theme='light'>
<head>
  <meta charset='utf-8'>
  <meta http-equiv='X-UA-Compatible' content='IE=edge'>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="renderer" content="webkit">
  <meta name="theme-color" content="#fcfafd">
  <script>
  (function(){
    var cfg = <?php echo json_encode(array(
        'defaultStyle' => $defaultStyle,
        'cookieStyle'  => $cookieStyle,
        'cookieLife'   => $config->cookieLife,
        'webRoot'      => $config->webRoot,
    ));?>;
    window.__ZT_THEME_CFG__ = cfg;
    var map = {wenyin:'purple',lightblue:'ocean',blackberry:'purple','default':'purple'};
    var valid = {purple:1,ocean:1,forest:1,amber:1};
    var metaColors = {
      purple:{light:'#fcfafd',dark:'#120d1d'},
      ocean:{light:'#f5f8fc',dark:'#0b1220'},
      forest:{light:'#f4faf7',dark:'#0c1713'},
      amber:{light:'#faf7f2',dark:'#171411'}
    };
    var mode = 'light', style = cfg.cookieStyle || cfg.defaultStyle || 'purple';
    try {
      var savedMode = localStorage.getItem('wenyin-theme');
      if(savedMode === 'dark' || savedMode === 'light') mode = savedMode;
      else if(window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) mode = 'dark';
      var savedStyle = localStorage.getItem('wenyin-style');
      if(savedStyle) {
        savedStyle = String(savedStyle).toLowerCase();
        if(map[savedStyle]) savedStyle = map[savedStyle];
        if(valid[savedStyle]) style = savedStyle;
      }
    } catch(e) {}
    if(!valid[style]) style = 'purple';
    var root = document.documentElement;
    root.setAttribute('data-theme', mode);
    root.setAttribute('data-style', style);
    var meta = document.querySelector('meta[name="theme-color"]');
    if(meta && metaColors[style]) meta.setAttribute('content', metaColors[style][mode]);
  })();
  </script>
  <?php
  echo html::title($title . ' - ' . $lang->zentaoPMS);
  js::exportConfigVars();
  echo '<script>config.onlybody = "' . $onlybody . '";</script>';
  if($config->debug)
  {
      $timestamp = time();
      js::import($jsRoot . 'jquery/lib.js');
      js::import($jsRoot . 'zui/min.js?t=' . $timestamp);
      js::import($jsRoot . 'my.full.js?t=' . $timestamp);
      js::import($jsRoot . 'compat.js?t=' . $timestamp);
      js::import($jsRoot . 'wenyin-themes.js?t=' . $timestamp);

      css::import($themeRoot . 'zui/css/min.css?t=' . $timestamp);
      css::import($defaultTheme . 'style.css?t=' . $timestamp);
      css::import($langTheme);
      css::import($defaultTheme . 'compat.css?t=' . $timestamp);
  }
  else
  {
      /* 兼容层与主题层均用文件修改时间作缓存指纹，避免固定版本号导致旧缓存。 */
      $baseCssFile   = $wwwRoot . 'theme/default/base.css';
      $baseCssTs     = file_exists($baseCssFile) ? filemtime($baseCssFile) : 0;
      $compatCssFile = $wwwRoot . 'theme/default/compat.css';
      $compatCssTs   = file_exists($compatCssFile) ? filemtime($compatCssFile) : 0;
      $compatJsFile  = $wwwRoot . 'js/compat.js';
      $compatJsTs    = file_exists($compatJsFile) ? filemtime($compatJsFile) : 0;

      js::import($jsRoot . 'all.js');
      js::import($jsRoot . 'compat.js?t=' . $compatJsTs);
      js::import($jsRoot . 'wenyin-themes.js?t=' . $themeJsTs);
      if(file_exists($baseCssFile))
      {
          css::import($defaultTheme . 'base.css?t=' . $baseCssTs);
      }
      else
      {
          css::import($defaultTheme . 'lightblue.css');
      }
      css::import($defaultTheme . 'compat.css?t=' . $compatCssTs);
  }

  if(!defined('IN_INSTALL') and commonModel::isTutorialMode())
  {
      $wizardModule   = defined('WIZARD_MODULE') ? WIZARD_MODULE : $this->moduleName;
      $wizardMethod   = defined('WIZARD_METHOD') ? WIZARD_METHOD : $this->methodName;
      $requiredFields = '';
      if(isset($config->$wizardModule->$wizardMethod->requiredFields)) $requiredFields = str_replace(' ', '', $config->$wizardModule->$wizardMethod->requiredFields);
      echo "<script>window.TUTORIAL = {'module': '$wizardModule', 'method': '$wizardMethod', tip: '$lang->tutorialConfirm'}; if(config) config.requiredFields = '$requiredFields'; </script>";
  }

  if(isset($pageCSS)) css::internal($pageCSS);

  /* 正交明暗主题层：置于 $pageCSS 之后、mobile.css 之前，确保 4 套风格 × 日/夜能干净覆盖基座、compat.css 与模块样式。 */
  css::import($themeRoot . 'wenyin-themes.css?t=' . $themeCssTs);

  /* 移动端模板层：置于主题层之后，确保窄屏规则能覆盖桌面与页面级样式；header.html.php 的 hook 由常量保护，不会重复输出。 */
  $mobileHookFile = $this->app->getModuleRoot() . '/common/ext/view/header.mobile.hook.php';
  if(file_exists($mobileHookFile)) include $mobileHookFile;

  echo html::favicon($webRoot . 'favicon.ico');
  ?>
<!--[if lt IE 9]>
<?php
js::import($jsRoot . 'html5shiv/min.js');
js::import($jsRoot . 'respond/min.js');
?>
<![endif]-->
<!--[if lt IE 10]>
<?php js::import($jsRoot . 'jquery/placeholder/min.js'); ?>
<![endif]-->
</head>
<body>
