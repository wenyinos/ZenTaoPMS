<?php
/**
 * The copyDoc view file of doc module of ZenTaoPMS (WenYinOS community build).
 *
 * @copyright   Copyright 2009-2015 青岛易软天创网络科技有限公司(QingDao Nature Easy Soft Network Technology Co,LTD, www.cnezsoft.com)
 * @license     ZPL (http://zpl.pub/page/zplv12.html)
 * @package     doc
 */
?>
<?php include '../../common/view/header.lite.html.php';?>
<?php include '../../common/view/chosen.html.php';?>
<div class='modal-dialog'>
  <div class='modal-content'>
    <form class='load-indicator main-form form-ajax' method='post' id='copyDocForm'>
      <div class='modal-header'>
        <button type='button' class='close' data-dismiss='modal' onclick='if(window.parent && window.parent.$.closeModal) window.parent.$.closeModal();'><span aria-hidden='true'>×</span><span class='sr-only'>X</span></button>
        <h4 class='modal-title'><?php echo $lang->doc->copyDoc;?></h4>
      </div>
      <div class='modal-body'>
        <table class='table table-form'>
          <tr>
            <th class='w-90px'><?php echo $lang->doc->lib;?></th>
            <td><?php echo html::select('lib', $libs, $libID, "class='form-control chosen' onchange='loadModules(this.value)'");?></td>
          </tr>
          <tr>
            <th><?php echo $lang->doc->module;?></th>
            <td><div id='moduleBox'><?php echo html::select('module', array('0' => '/'), 0, "class='form-control chosen'");?></div></td>
          </tr>
          <tr>
            <td colspan='2'><span class='text-muted'><?php echo $lang->doc->copyTip;?></span></td>
          </tr>
        </table>
      </div>
      <div class='modal-footer'>
        <?php echo html::submitButton('', '', 'btn btn-primary');?>
        <button type='button' class='btn btn-default' data-dismiss='modal' onclick='if(window.parent && window.parent.$.closeModal) window.parent.$.closeModal();'><?php echo $lang->cancel;?></button>
      </div>
    </form>
  </div>
</div>
<script>
function loadModules(libID)
{
    $.get(createLink('doc', 'ajaxGetModules', 'libID=' + libID), function(data)
    {
        $('#moduleBox').html(data);
        $('#moduleBox select').chosen();
    });
}
$(function()
{
    loadModules($('#copyDocForm select[name=lib]').val());
});
</script>
<?php include '../../common/view/footer.lite.html.php';?>
