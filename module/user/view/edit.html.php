<?php
/**
 * The edit view of user module of ZenTaoPMS.
 *
 * @copyright   Copyright 2009-2015 青岛易软天创网络科技有限公司(QingDao Nature Easy Soft Network Technology Co,LTD, www.cnezsoft.com)
 * @license     ZPL (http://zpl.pub/page/zplv12.html)
 * @author      Chunsheng Wang <chunsheng@cnezsoft.com>
 * @package     user
 * @version     $Id: edit.html.php 4728 2013-05-03 06:14:34Z chencongzhi520@gmail.com $
 * @link        http://www.zentao.net
 */
?>
<?php include '../../common/view/header.html.php';?>
<?php include '../../common/view/datepicker.html.php';?>
<?php js::import($jsRoot . 'md5.js');?>
<div id="mainContent" class="main-content">
  <div class="center-block">
    <div class="main-header">
      <h2>
        <span class="label label-id"><?php echo $user->id;?></span>
        <strong><?php if(!common::printLink('user', 'view', "account=$user->account", $user->realname)) echo $user->realname;?> <small>(<?php echo $user->account;?>)</small></strong>
        <small><?php echo $lang->arrow . $lang->user->edit;?></small>
      </h2>
    </div>
    <form class="load-indicator main-form form-ajax" id="createForm" method="post" target='hiddenwin'>
      <table align='center' class="table table-form">
        <caption class='text-left text-muted'><?php echo $lang->user->basicInfo;?></caption>
        <?php
        $avatarUrl = commonModel::getAvatarUrl(isset($user->avatar) ? $user->avatar : '');
        $hasCustomAvatar = !empty($user->avatar) && strpos($avatarUrl, 'default-avatar.svg') === false;
        $isSelfEdit = (isset($app->user->id) && (int)$app->user->id === (int)$user->id);
        ?>
        <tr>
          <th class='w-90px'><?php echo $lang->user->avatar;?></th>
          <td colspan='3'>
            <div class='wy-avatar-panel wy-avatar-panel-inline'>
              <img class='wy-avatar-preview<?php if($isSelfEdit) echo ' js-current-user-avatar';?>' id='wyUserAvatarPreview' src='<?php echo $avatarUrl;?>' alt='' />
              <div class='wy-avatar-meta'>
                <div class='wy-avatar-actions'>
                  <input type='file' id='wyUserAvatarInput' accept='image/jpeg,image/png,image/webp,image/gif' style='display:none;' />
                  <button type='button' class='btn btn-sm btn-secondary' id='wyUserAvatarBtn'><?php echo $lang->user->uploadAvatar;?></button>
                  <button type='button' class='btn btn-sm' id='wyUserAvatarReset' <?php if(!$hasCustomAvatar) echo "style='display:none;'";?>><?php echo $lang->user->resetAvatar;?></button>
                  <span class='wy-avatar-msg text-muted' id='wyUserAvatarMsg'></span>
                </div>
                <div class='wy-avatar-tip text-muted'><?php echo $lang->user->avatarTip;?></div>
              </div>
            </div>
            <script>
            (function(){
              var input = document.getElementById('wyUserAvatarInput');
              var btn   = document.getElementById('wyUserAvatarBtn');
              var reset = document.getElementById('wyUserAvatarReset');
              var prev  = document.getElementById('wyUserAvatarPreview');
              var msg   = document.getElementById('wyUserAvatarMsg');
              var isSelf = <?php echo $isSelfEdit ? 'true' : 'false';?>;
              function syncAll(url) {
                prev.src = url;
                if(!isSelf) return;
                var imgs = document.querySelectorAll('.js-current-user-avatar');
                for(var i = 0; i < imgs.length; i++) imgs[i].src = url;
              }
              btn.addEventListener('click', function(){ input.click(); });
              input.addEventListener('change', function(){
                if(!input.files || !input.files[0]) return;
                if(input.files[0].size > 2 * 1024 * 1024) { msg.textContent = '图片不能超过 2MB'; return; }
                msg.textContent = '上传中...';
                var fd = new FormData();
                fd.append('avatar', input.files[0]);
                fetch(<?php echo json_encode($this->createLink('user', 'ajaxUploadAvatar', "userID=$user->id"));?>, {method:'POST', body:fd, credentials:'same-origin'})
                  .then(function(r){ return r.json(); })
                  .then(function(res){
                    if(res && res.result === 'success') {
                      syncAll(res.url + (res.url.indexOf('?') < 0 ? '?t=' : '&t=') + Date.now());
                      reset.style.display = '';
                      msg.textContent = '已更新';
                    } else { msg.textContent = (res && res.message) || '上传失败'; }
                  }).catch(function(){ msg.textContent = '网络错误，请重试'; });
                input.value = '';
              });
              reset.addEventListener('click', function(){
                msg.textContent = '处理中...';
                fetch(<?php echo json_encode($this->createLink('user', 'ajaxResetAvatar', "userID=$user->id"));?>, {method:'POST', credentials:'same-origin'})
                  .then(function(r){ return r.json(); })
                  .then(function(res){
                    if(res && res.result === 'success') {
                      syncAll(res.url);
                      reset.style.display = 'none';
                      msg.textContent = '已恢复默认头像';
                    } else { msg.textContent = (res && res.message) || '操作失败'; }
                  }).catch(function(){ msg.textContent = '网络错误，请重试'; });
              });
            })();
            </script>
          </td>
        </tr>
        <tr>
          <th class='w-90px'><?php echo $lang->user->realname;?></th>
          <td class='w-p40'><?php echo html::input('realname', $user->realname, "class='form-control' autocomplete='off'");?></td>
          <th class='w-90px'><?php echo $lang->user->join;?></th>
          <td><?php echo html::input('join', formatTime($user->join), "class='form-control form-date'");?></td>  
        </tr>
        <tr>
          <th class='w-90px'><?php echo $lang->user->dept;?></th>
          <td class='w-p40'><?php echo html::select('dept', $depts, $user->dept, "class='form-control chosen'");?></td>
          <th><?php echo $lang->user->role;?></th>
          <td><?php echo html::select('role', $lang->user->roleList, $user->role, "class='form-control'");?></td>
        </tr>
        <tr>
          <th><?php echo $lang->group->priv;?></th>
          <td colspan='3'><?php echo html::select('groups[]', $groups, $userGroups, 'size=3 multiple=multiple class="form-control chosen"');?></td>
        </tr>
        <tr>
          <th><?php echo $lang->user->gender;?></th>
          <td colspan="3"><?php echo html::radio('gender', (array)$lang->user->genderList, $user->gender);?></td>
        </tr>
      </table>
      <table align='center' class='table table-form'>
        <caption class='text-left text-muted'><?php echo $lang->user->accountInfo;?></caption>
        <tr>
          <th class='w-90px'><?php echo $lang->user->account;?></th>
          <td class='w-p40'><?php echo html::input('account', $user->account, "class='form-control' autocomplete='off'");?></td>
          <th class='w-90px'><?php echo $lang->user->email;?></th>
          <td>
            <?php echo html::input('email', $user->email, "class='form-control' autocomplete='off'");?>
            <input type='text' style="display:none"> <!-- Disable input account by browser automatically. -->
          </td>
        </tr>
        <tr>
          <th><?php echo $lang->user->password;?></th>
          <td>
            <input type='password' style="display:none"> <!-- Disable input password by browser automatically. -->
            <span class='input-group'>
              <?php echo html::password('password1', '', "class='form-control disabled-ie-placeholder' autocomplete='off' onmouseup='checkPassword(this.value)' onkeyup='checkPassword(this.value)' placeholder='" . (!empty($config->safe->mode) ? $lang->user->placeholder->passwordStrength[$config->safe->mode] : '') . "'");?>
              <span class='input-group-addon' id='passwordStrength'></span>
            </span>
          </td>
          <th><?php echo $lang->user->password2;?></th>
          <td><?php echo html::password('password2', '', "class='form-control' autocomplete='off'");?></td>
        </tr>
        <tr>
          <th><?php echo $lang->user->commiter;?></th>
          <td><?php echo html::input('commiter', $user->commiter, "class='form-control' autocomplete='off'");?></td>
        </tr>
      </table>
      <table align='center' class='table table-form'>
        <caption class='text-left text-muted'><?php echo $lang->user->contactInfo;?></caption>
        <tr>
          <th class='w-90px'><?php echo $lang->user->skype;?></th>
          <td class='w-p40'><?php echo html::input('skype', $user->skype, "class='form-control' autocomplete='off'");?></td>
          <th class='w-90px'><?php echo $lang->user->qq;?></th>
          <td><?php echo html::input('qq', $user->qq, "class='form-control' autocomplete='off'");?></td>
        </tr>
        <tr>
          <th><?php echo $lang->user->yahoo;?></th>
          <td><?php echo html::input('yahoo', $user->yahoo, "class='form-control' autocomplete='off'");?></td>
          <th><?php echo $lang->user->gtalk;?></th>
          <td><?php echo html::input('gtalk', $user->gtalk, "class='form-control' autocomplete='off'");?></td>
        </tr>
        <tr>
          <th><?php echo $lang->user->wangwang;?></th>
          <td><?php echo html::input('wangwang', $user->wangwang, "class='form-control' autocomplete='off'");?></td>
          <th><?php echo $lang->user->mobile;?></th>
          <td><?php echo html::input('mobile', $user->mobile, "class='form-control' autocomplete='off'");?></td>
        </tr>
        <tr>
          <th><?php echo $lang->user->phone;?></th>
          <td><?php echo html::input('phone', $user->phone, "class='form-control' autocomplete='off'");?></td>
          <th><?php echo $lang->user->address;?></th>
          <td><?php echo html::input('address', $user->address, "class='form-control' autocomplete='off'");?></td>
        </tr>
        <tr>
          <th><?php echo $lang->user->zipcode;?></th>
          <td><?php echo html::input('zipcode', $user->zipcode, "class='form-control' autocomplete='off'");?></td>
        </tr>
      </table>
      <table align='center' class='table table-form'>
        <caption class='text-left text-muted'><?php echo $lang->user->verify;?></caption>
        <tr>
          <th class='w-verifyPassword'><?php echo $lang->user->verifyPassword;?></th>
          <td>
            <div class="required required-wrapper"></div>
            <?php echo html::password('verifyPassword', '', "class='form-control disabled-ie-placeholder' autocomplete='off' placeholder='{$lang->user->placeholder->verify}'");?>
          </td>
        </tr>
        <tr>
          <td colspan='2' class='text-center form-actions'>
            <?php echo html::submitButton('', '', 'btn btn-wide btn-primary');?>
            <?php echo html::backButton('', '', 'btn btn-wide');?>
          </td>
        </tr>
      </table>
    </form>
    <?php echo html::hidden('verifyRand', $rand);?>
  </div>
</div>
<?php js::set('passwordStrengthList', $lang->user->passwordStrengthList)?>
<?php include '../../common/view/footer.html.php';?>
