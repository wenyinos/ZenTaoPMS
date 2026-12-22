</div><?php /* end '.outer' in 'header.html.php'. */ ?>
</div></div><?php /* end '#wrap'/'.container' in 'header.html.php'. */ ?>
<script>$.initSidebar()</script>
<?php if($extView = $this->getExtViewFile(__FILE__)){include $extView; return helper::cd();}?>

<iframe frameborder='0' name='hiddenwin' id='hiddenwin' scrolling='no' class='debugwin hidden'></iframe>

<?php if($onlybody == 'yes'):?></main><?php endif;?>
<?php if($onlybody != 'yes'):?>
</main><?php /* end '#main' in 'header.html.php'. */ ?>
<footer id='footer'>
  <div class="container">
    <?php commonModel::printBreadMenu($this->moduleName, isset($position) ? $position : ''); ?>
    <div id='poweredBy'>
      <a href='https://github.com/wenyinos/ZenTaoPMS' target='_blank' rel='noopener noreferrer'><i class='icon-zentao'></i> <?php echo $lang->zentaoPMS . $config->version;?> · WenYinOS</a>
      <span class='text-muted'>(<?php echo $lang->unofficial;?>)</span> &nbsp;
      <?php commonModel::printNotifyLink();?>
    </div>
  </div>
</footer>
<div id="noticeBox"><?php echo $this->loadModel('score')->getNotice(); ?></div>
<?php
/* Security notice: remind admin to remove install.php and upgrade.php (hide physical path). */
$wwwRoot  = $this->app->getWwwRoot();
$fileList = array();
if(!empty($this->app->user->admin))
{
    if(file_exists($wwwRoot . 'install.php')) $fileList[] = 'install.php';
    if(file_exists($wwwRoot . 'upgrade.php')) $fileList[] = 'upgrade.php';
}
if(!empty($fileList)):?>
<div id='securityNotice' class='alert alert-warning with-icon' style='position:fixed;left:50%;bottom:20px;margin-left:-260px;width:520px;z-index:9999;box-shadow:0 4px 12px rgba(0,0,0,.15);'>
  <i class='icon-info-sign'></i>
  <div class='content'>
    <strong>安全提示：</strong>为保障站点安全，建议删除 Web 根目录下的 <code><?php echo implode('</code>、<code>', $fileList);?></code> 文件。测试环境可暂不删除。
    <div class='text-right' style='margin-top:8px;'>
      <button type='button' class='btn btn-sm btn-primary' onclick="$('#securityNotice').remove()">知道了</button>
    </div>
  </div>
</div>
<?php endif;?>
<script>
<?php if(!isset($config->global->browserNotice)):?>
browserNotice = '<?php echo $lang->browserNotice?>'
function ajaxIgnoreBrowser(){$.get(createLink('misc', 'ajaxIgnoreBrowser'));}
$(function(){showBrowserNotice()});
<?php endif;?>

/* Alert get message. */
$(function()
{
    var windowBlur = false;
    if(window.Notification)
    {
        window.addEventListener('blur',  function(){windowBlur = true;});
        window.addEventListener('focus', function(){windowBlur = false;});
    }
    setInterval(function()
    {
        $.get(createLink('message', 'ajaxGetMessage', "windowBlur=" + (windowBlur ? '1' : '0')), function(data)
        {
           if(!windowBlur)
            {
                $('#noticeBox').append(data);
                adjustNoticePosition();
            }
            else
            {
                if(data)
                {
                    if(typeof data == 'string') data = $.parseJSON(data);
                    if(typeof data.message == 'string') notifyMessage(data.message);
                }
            }
        });
    }, 60 * 1000);
})

<?php if(!isset($config->global->novice) and $this->loadModel('tutorial')->checkNovice() and $config->global->flow == 'full'):?>
novice = confirm('<?php echo $lang->tutorial->novice?>');
$.get(createLink('tutorial', 'ajaxSaveNovice', 'novice=' + (novice ? 'true' : 'false')), function()
{
    if(novice) location.href=createLink('tutorial', 'index');
});
<?php endif;?>

<?php if(!empty($this->config->sso->redirect)):?>
<?php
$ranzhiAddr = $this->config->sso->addr;
$ranzhiURL  = substr($ranzhiAddr, 0, strrpos($ranzhiAddr, '/sys/'));
?>
<?php if(!empty($ranzhiURL)):?>
$(function(){ redirect('<?php echo $ranzhiURL?>', '<?php echo $this->config->sso->code?>'); });
<?php endif;?>
<?php endif;?>
</script>

<?php endif;?>
<?php
if($this->loadModel('cron')->runable()) js::execute('startCron()');
if(isset($pageJS)) js::execute($pageJS);  // load the js for current page.

/* Load hook files for current page. */
$extPath      = $this->app->getModuleRoot() . '/common/ext/view/';
$extHookRule  = $extPath . 'footer.*.hook.php';
$extHookFiles = glob($extHookRule);
if($extHookFiles) foreach($extHookFiles as $extHookFile) include $extHookFile;
?>
</body>
</html>
