<?php echo $header; ?>
<div id="content">
	<div class="breadcrumb">
		<?php foreach ($breadcrumbs as $breadcrumb) { ?>
		<a href="<?php echo $breadcrumb['href']; ?>"><?php echo $breadcrumb['text']; ?></a>
		<?php echo $breadcrumb['separator']; ?>
		<?php } ?>
	</div>

	<?php if (!empty($error)) { ?>
	<div class="alert alert-danger alert-dismissible">
		<button type="button" class="close" data-dismiss="alert">&times;</button>
		<i class="fa fa-exclamation-circle"></i>
		<?php foreach ($error as $err) { ?>
		<?php echo $err; ?><br />
		<?php } ?>
	</div>
	<?php } ?>

	<div class="panel panel-default">
		<div class="panel-heading">
			<h3 class="panel-title"><i class="fa fa-pencil"></i> <?php echo $text_add; ?></h3>
		</div>
		<div class="panel-body">
			<form action="<?php echo $action; ?>" method="post" enctype="multipart/form-data" class="form-horizontal">
				<div class="form-group">
					<label class="col-sm-2 control-label"><?php echo $entry_title; ?></label>
					<div class="col-sm-10">
						<input type="text" name="title" value="<?php echo isset($title) ? $title : ''; ?>" class="form-control" placeholder="<?php echo $entry_title; ?>" required />
					</div>
				</div>

				<div class="form-group">
					<label class="col-sm-2 control-label"><?php echo $entry_description; ?></label>
					<div class="col-sm-10">
						<textarea name="description" class="form-control" rows="4" placeholder="<?php echo $entry_description; ?>"><?php echo isset($description) ? $description : ''; ?></textarea>
					</div>
				</div>

				<div class="form-group">
					<label class="col-sm-2 control-label"><?php echo $entry_before_image; ?></label>
					<div class="col-sm-10">
						<div class="input-group">
							<input type="text" name="before_image" id="before_image" class="form-control" value="<?php echo isset($before_image) ? $before_image : ''; ?>" placeholder="<?php echo $entry_before_image; ?>" required />
							<span class="input-group-btn">
								<button type="button" class="btn btn-default" onclick="uploadImage('before_image');">
									<i class="fa fa-upload"></i> <?php echo $text_add; ?>
								</button>
							</span>
						</div>
						<div id="before_image_preview">
							<?php if (isset($before_image) && $before_image) { ?>
							<img src="<?php echo $this->model_tool_image->resize($before_image, 200, 200); ?>" alt="" style="max-width: 200px; max-height: 200px; margin-top: 10px;" />
							<?php } ?>
						</div>
					</div>
				</div>

				<div class="form-group">
					<label class="col-sm-2 control-label"><?php echo $entry_after_image; ?></label>
					<div class="col-sm-10">
						<div class="input-group">
							<input type="text" name="after_image" id="after_image" class="form-control" value="<?php echo isset($after_image) ? $after_image : ''; ?>" placeholder="<?php echo $entry_after_image; ?>" required />
							<span class="input-group-btn">
								<button type="button" class="btn btn-default" onclick="uploadImage('after_image');">
									<i class="fa fa-upload"></i> <?php echo $text_add; ?>
								</button>
							</span>
						</div>
						<div id="after_image_preview">
							<?php if (isset($after_image) && $after_image) { ?>
							<img src="<?php echo $this->model_tool_image->resize($after_image, 200, 200); ?>" alt="" style="max-width: 200px; max-height: 200px; margin-top: 10px;" />
							<?php } ?>
						</div>
					</div>
				</div>

				<div class="form-group">
					<label class="col-sm-2 control-label"><?php echo $entry_sort_order; ?></label>
					<div class="col-sm-10">
						<input type="number" name="sort_order" value="<?php echo isset($sort_order) ? $sort_order : 0; ?>" class="form-control" />
					</div>
				</div>

				<div class="form-group">
					<label class="col-sm-2 control-label"><?php echo $entry_status; ?></label>
					<div class="col-sm-10">
						<select name="status" class="form-control">
							<option value="1" <?php echo (isset($status) && $status == 1) ? 'selected' : ''; ?>><?php echo $text_enabled; ?></option>
							<option value="0" <?php echo (isset($status) && $status == 0) ? 'selected' : ''; ?>><?php echo $text_disabled; ?></option>
						</select>
					</div>
				</div>

				<div class="form-group">
					<div class="col-sm-offset-2 col-sm-10">
						<button type="submit" class="btn btn-primary">
							<i class="fa fa-save"></i> <?php echo $button_save; ?>
						</button>
						<a href="<?php echo $button_cancel; ?>" class="btn btn-default">
							<i class="fa fa-times"></i> <?php echo $button_cancel; ?>
						</a>
					</div>
				</div>
			</form>
		</div>
	</div>
</div>

<script type="text/javascript">
function uploadImage(fieldId) {
	var input = document.createElement('input');
	input.type = 'file';
	input.accept = 'image/*';

	input.onchange = function(e) {
		var file = e.target.files[0];
		var formData = new FormData();
		formData.append('file', file);

		$.ajax({
			url: '<?php echo $upload; ?>',
			type: 'POST',
			data: formData,
			processData: false,
			contentType: false,
			dataType: 'json',
			success: function(json) {
				if (json.success) {
					$('#' + fieldId).val(json.image);
					location.reload();
				} else if (json.error) {
					alert(json.error);
				}
			},
			error: function() {
				alert('Upload failed');
			}
		});
	};

	input.click();
}
</script>

<?php echo $footer; ?>
