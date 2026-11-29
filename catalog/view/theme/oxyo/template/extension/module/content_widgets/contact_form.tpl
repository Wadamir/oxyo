<div class="contact_form">
<form class="form-horizontal" id="mail_form<?php echo $module; ?>">
<div class="form-group">
  <div class="col-sm-12">
  <label><?php echo $oxyo_text_name; ?></label>
    <input type="text" name="name" value="" class="form-control" />
  </div>
</div>
<div class="form-group required">
  <div class="col-sm-12">
    <label><?php echo $oxyo_text_telephone; ?></label>
      <input type="text" name="telephone" value="" class="form-control" />
  </div>
</div>
<?php if (!empty($oxyo_agree_text)) { ?>
<div class="form-group required">
  <div class="col-sm-12">
    <div class="form-check">
      <input type="checkbox" name="agree" value="1" class="form-check-input" id="agree<?php echo $module; ?>" />
      <label class="form-check-label" for="agree<?php echo $module; ?>"><?php echo $oxyo_agree_text; ?></label>
    </div>
  </div>
</div>
<?php } ?>
<div class="form-group">
<div class="col-sm-12">
  <button type="button" class="btn btn-contrast" onclick="contact_form_send(<?php echo $module; ?>);"><?php echo $oxyo_text_submit; ?></button>
  </div>
</div>
<div class="respond"></div>
</form>
</div>