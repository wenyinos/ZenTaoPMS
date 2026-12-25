<?php
if($extView = $this->getExtViewFile(__FILE__)){include $extView; return helper::cd();}
include 'header.lite.html.php';
include 'chosen.html.php';
//include 'validation.html.php';
?>
<?php
/* Load hook files for current page. */
$extPath      = $this->app->getModuleRoot() . '/common/ext/view/';
$extHookRule  = $extPath . 'header.*.hook.php';
$extHookFiles = glob($extHookRule);
if($extHookFiles) foreach($extHookFiles as $extHookFile) include $extHookFile;
?>
<?php if(empty($_GET['onlybody']) or $_GET['onlybody'] != 'yes'):?>
<?php $this->app->loadConfig('sso');?>
<?php if(!empty($config->sso->redirect)) js::set('ssoRedirect', $config->sso->redirect);?>
<header id='header'>
  <div id='mainHeader'>
    <div class='container'>
      <hrgroup id='heading'>
        <?php $heading = sprintf($lang->welcome, $app->company->name);?>
        <h1 id='companyname' title='<?php echo $heading;?>'<?php if(strlen($heading) > 36) echo " class='long-name'" ?>><?php echo html::a(helper::createLink('index'), $heading);?></h1>
      </hrgroup>
      <nav id='navbar'><?php commonModel::printMainmenu($this->moduleName);?></nav>
      <?php common::printSearchBox();?>
      <div id='toolbar'>
        <?php common::printAboutBar();?>
        <div id="userMenu">
          <ul id="userNav" class="nav nav-default">
            <?php list($adminName, $adminModule, $adminMethod) = explode('|', $lang->adminMenu);?>
            <?php if(common::hasPriv($adminModule, $adminMethod)):?>
            <li><?php echo html::a($this->createLink($adminModule, $adminMethod), $adminName);?></li>
            <?php endif;?>
            <li><?php common::printUserBar();?></li>
            <li class='wy-theme-nav-item wy-theme-nav-first'>
              <button type='button' class='wy-theme-btn js-zt-mode-toggle' title='切换明暗模式' aria-label='切换明暗模式'>
                <svg class='wy-icon-moon' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round' aria-hidden='true'><path d='M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z'></path></svg>
                <svg class='wy-icon-sun' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round' aria-hidden='true'><circle cx='12' cy='12' r='4'></circle><line x1='12' y1='2' x2='12' y2='5'></line><line x1='12' y1='19' x2='12' y2='22'></line><line x1='4.93' y1='4.93' x2='7.05' y2='7.05'></line><line x1='16.95' y1='16.95' x2='19.07' y2='19.07'></line><line x1='2' y1='12' x2='5' y2='12'></line><line x1='19' y1='12' x2='22' y2='12'></line><line x1='4.93' y1='19.07' x2='7.05' y2='16.95'></line><line x1='16.95' y1='7.05' x2='19.07' y2='4.93'></line></svg>
              </button>
            </li>
            <li class='wy-theme-nav-item'>
              <button type='button' class='wy-theme-btn js-zt-style-toggle' title='切换主题风格' aria-label='切换主题风格'>
                <svg viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round' aria-hidden='true'><path d='M12 2a10 10 0 0 0 0 20c1.66 0 2.5-1.1 2.5-2.2 0-.6-.25-1.15-.65-1.55-.4-.4-.6-.9-.6-1.45 0-1.1.9-2 2-2h2.35A4.4 4.4 0 0 0 22 10.4C22 5.76 17.52 2 12 2z'></path><circle cx='7.5' cy='10.5' r='1'></circle><circle cx='12' cy='7.5' r='1'></circle><circle cx='16.5' cy='10.5' r='1'></circle></svg>
                <span class='wy-style-dot' aria-hidden='true'></span>
              </button>
            </li>
          </ul>
        </div>
      </div>
    </div>
  </div>
  <div id='subHeader'>
    <div class='container'>
      <div id="pageNav" class='btn-toolbar'><?php if(isset($lang->modulePageNav)) echo $lang->modulePageNav;?></div>
      <nav id='subNavbar'><?php common::printModuleMenu($this->moduleName);?></nav>
      <div id="pageActions"><div class='btn-toolbar'><?php if(isset($lang->modulePageActions)) echo $lang->modulePageActions;?></div></div>
    </div>
  </div>
  <?php
  if(!empty($config->sso->redirect))
  {
      css::import($defaultTheme . 'bindranzhi.css');
      js::import($jsRoot . 'bindranzhi.js');
  }
  ?>
</header>

<?php endif;?>
<main id='main' <?php if(!empty($config->sso->redirect)) echo "class='ranzhiFixedTfootAction'";?> >
  <div class='container'>
  <div id='wrap'>
  <div class='outer'>
