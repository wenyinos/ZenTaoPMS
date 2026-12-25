<?php
/**
 * The profile view file of my module of ZenTaoPMS.
 *
 * @copyright   Copyright 2009-2015 青岛易软天创网络科技有限公司(QingDao Nature Easy Soft Network Technology Co,LTD, www.cnezsoft.com)
 * @license     ZPL (http://zpl.pub/page/zplv12.html)
 * @author      Chunsheng Wang <chunsheng@cnezsoft.com>
 * @package     my
 * @version     $Id: profile.html.php 4694 2013-05-02 01:40:54Z chencongzhi520@gmail.com $
 * @link        http://www.zentao.net
 */
?>
<?php include '../../common/view/header.html.php';?>
<?php if(!isonlybody()):?>
<style>
.main-content{width: 600px; margin: 0 auto;}
</style>
<?php endif;?>
<div id='mainContent' class='main-content'>
  <div class='main-header'>
    <h2><?php echo html::icon($lang->icons['user']);?> <?php echo $lang->my->profile;?></h2>
    <div class='actions pull-right'>
      <?php echo html::a($this->createLink('my', 'editprofile'), $lang->user->editProfile, '_top', "class='btn btn-primary'");?>
    </div>
  </div>
  <?php
  $avatarUrl = commonModel::getAvatarUrl(isset($user->avatar) ? $user->avatar : '');
  $hasCustomAvatar = !empty($user->avatar) && strpos($avatarUrl, 'default-avatar.svg') === false;
  ?>
  <div class='wy-avatar-panel'>
    <img class='wy-avatar-preview js-current-user-avatar' id='wyProfileAvatarPreview' src='<?php echo $avatarUrl;?>' alt='' />
    <div class='wy-avatar-meta'>
      <div class='wy-avatar-actions'>
        <input type='file' id='wyProfileAvatarInput' accept='image/jpeg,image/png,image/webp,image/gif' style='display:none;' />
        <button type='button' class='btn btn-sm btn-secondary' id='wyProfileAvatarBtn'><?php echo $lang->user->uploadAvatar;?></button>
        <button type='button' class='btn btn-sm' id='wyProfileAvatarReset' <?php if(!$hasCustomAvatar) echo "style='display:none;'";?>><?php echo $lang->user->resetAvatar;?></button>
        <span class='wy-avatar-msg text-muted' id='wyProfileAvatarMsg'></span>
      </div>
      <div class='wy-avatar-tip text-muted'><?php echo $lang->user->avatarTip;?></div>
    </div>
  </div>
  <script>
  (function(){
    var input = document.getElementById('wyProfileAvatarInput');
    var btn   = document.getElementById('wyProfileAvatarBtn');
    var reset = document.getElementById('wyProfileAvatarReset');
    var prev  = document.getElementById('wyProfileAvatarPreview');
    var msg   = document.getElementById('wyProfileAvatarMsg');
    function syncAll(url) {
      prev.src = url;
      var docs = [document];
      try { if(window.parent && window.parent !== window && window.parent.document) docs.push(window.parent.document); } catch(e) {}
      for(var d = 0; d < docs.length; d++) {
        var imgs = docs[d].querySelectorAll('.js-current-user-avatar');
        for(var i = 0; i < imgs.length; i++) imgs[i].src = url;
      }
    }
    btn.addEventListener('click', function(){ input.click(); });
    input.addEventListener('change', function(){
      if(!input.files || !input.files[0]) return;
      if(input.files[0].size > 2 * 1024 * 1024) { msg.textContent = '图片不能超过 2MB'; return; }
      msg.textContent = '上传中...';
      var fd = new FormData();
      fd.append('avatar', input.files[0]);
      fetch(<?php echo json_encode($this->createLink('my', 'ajaxUploadAvatar'));?>, {method:'POST', body:fd, credentials:'same-origin'})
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
      fetch(<?php echo json_encode($this->createLink('my', 'ajaxResetAvatar'));?>, {method:'POST', credentials:'same-origin'})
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
  <table class='table table-borderless table-data'>
    <tr>
      <th class='rowhead w-100px'><?php echo $lang->user->dept;?></th>
      <td>
      <?php
      if(empty($deptPath))
      {
          echo "/";
      }
      else
      {
          foreach($deptPath as $key => $dept)
          {
              if($dept->name) echo $dept->name;
              if(isset($deptPath[$key + 1])) echo $lang->arrow;
          }
      }
      ?>
      </td>
    </tr>
    <tr>
      <th><?php echo $lang->user->account;?></th>
      <td><?php echo $user->account;?></td>
    </tr>
    <tr>
      <th><?php echo $lang->user->realname;?></th>
      <td><?php echo $user->realname;?></td>
    </tr>
    <tr>
      <th><?php echo $lang->user->role;?></th>
      <td><?php echo $lang->user->roleList[$user->role];?></td>
    </tr>
    <tr>
      <th><?php echo $lang->group->priv;?></th>
      <td><?php foreach($groups as $group) echo $group->name . ' '; ?></td>
    </tr>
    <tr>
      <th><?php echo $lang->user->commiter;?></th>
      <td><?php echo $user->commiter;?></td>
    </tr>
    <tr>
      <th><?php echo $lang->user->email;?></th>
      <td><?php echo $user->email;?></td>
    </tr>
    <tr> 
      <th><?php echo $lang->user->join;?></th>
      <td><?php echo formatTime($user->join);?></td>
    </tr>
    <tr>
      <th><?php echo $lang->user->visits;?></th>
      <td><?php echo $user->visits;?></td>
    </tr>
    <tr>
      <th><?php echo $lang->user->ip;?></th>
      <td><?php echo $user->ip;?></td>
    </tr>
    <tr>
      <th><?php echo $lang->user->last;?></th>
      <td><?php echo $user->last;?></td>
    </tr>
    <tr>
      <th><?php echo $lang->user->skype;?></th>
      <td><?php if($user->skype) echo html::a("callto://$user->skype", $user->skype);?></td>
    </tr>  
    <tr>
      <th><?php echo $lang->user->qq;?></th>
      <td><?php if($user->qq) echo html::a("tencent://message/?uin=$user->qq", $user->qq);?></td>
    </tr>  
    <tr>
      <th><?php echo $lang->user->yahoo;?></th>
      <td><?php echo $user->yahoo;?></td>
    </tr>
    <tr>
      <th><?php echo $lang->user->gtalk;?></th>
      <td><?php echo $user->gtalk;?></td>
    </tr>  
    <tr>
      <th><?php echo $lang->user->wangwang;?></th>
      <td><?php echo $user->wangwang;?></td>
    </tr>  
    <tr>
      <th><?php echo $lang->user->mobile;?></th>
      <td><?php echo $user->mobile;?></td>
    </tr>
     <tr>
      <th><?php echo $lang->user->phone;?></th>
      <td><?php echo $user->phone;?></td>
    </tr>  
    <tr>
      <th><?php echo $lang->user->address;?></th>
      <td><?php echo $user->address;?></td>
    </tr>  
    <tr>
      <th><?php echo $lang->user->zipcode;?></th>
      <td><?php echo $user->zipcode;?></td>
    </tr>
    <?php if($user->ranzhi):?>
    <tr>
      <th><?php echo $lang->user->ranzhi;?></th>
      <td>
        <?php echo $user->ranzhi . ' ';?>
        <?php if(common::hasPriv('my', 'unbind')) echo html::a($this->createLink('my', 'unbind'), "<i class='icon-unlink'></i>", 'hiddenwin', "class='bin-icon' title='{$lang->user->unbind}'");?>
      </td>
    </tr>
    <?php endif;?>
  </table>
</div>
<?php include '../../common/view/footer.html.php';?>
