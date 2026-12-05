<?php echo $header; ?>
<div id="content">
	<div class="breadcrumb">
		<?php foreach ($breadcrumbs as $breadcrumb) { ?>
		<a href="<?php echo $breadcrumb['href']; ?>"><?php echo $breadcrumb['text']; ?></a>
		<?php echo $breadcrumb['separator']; ?>
		<?php } ?>
	</div>

	<?php if (isset($success)) { ?>
	<div class="alert alert-success alert-dismissible">
		<button type="button" class="close" data-dismiss="alert">&times;</button>
		<i class="fa fa-check-circle"></i> <?php echo $success; ?>
	</div>
	<?php } ?>

	<?php if (isset($error)) { ?>
	<div class="alert alert-danger alert-dismissible">
		<button type="button" class="close" data-dismiss="alert">&times;</button>
		<i class="fa fa-exclamation-circle"></i> <?php echo $error; ?>
	</div>
	<?php } ?>

	<div class="panel panel-default">
		<div class="panel-heading">
			<h3 class="panel-title"><i class="fa fa-list"></i> <?php echo $heading_title; ?></h3>
		</div>
		<div class="panel-body">
			<div class="well">
				<a href="<?php echo $add; ?>" class="btn btn-primary">
					<i class="fa fa-plus"></i> <?php echo $button_add; ?>
				</a>
			</div>

			<?php if (!empty($items)) { ?>
			<div class="table-responsive">
				<table class="table table-bordered table-hover">
					<thead>
						<tr>
							<td class="text-left" style="width: 1px;">#</td>
							<td class="text-left"><?php echo $column_title; ?></td>
							<td class="text-left"><?php echo $column_before_image; ?></td>
							<td class="text-left"><?php echo $column_after_image; ?></td>
							<td class="text-left"><?php echo $column_status; ?></td>
							<td class="text-right"><?php echo $column_action; ?></td>
						</tr>
					</thead>
					<tbody>
						<?php foreach ($items as $item) { ?>
						<tr>
							<td class="text-left"><?php echo $item['xd_before_after_id']; ?></td>
							<td class="text-left"><?php echo $item['title']; ?></td>
							<td class="text-left">
								<?php if ($item['before_image']) { ?>
								<a href="<?php echo $this->model_tool_image->resize($item['before_image'], 50, 50); ?>" target="_blank">
									<img src="<?php echo $this->model_tool_image->resize($item['before_image'], 50, 50); ?>" alt="" style="height: 50px;" />
								</a>
								<?php } ?>
							</td>
							<td class="text-left">
								<?php if ($item['after_image']) { ?>
								<a href="<?php echo $this->model_tool_image->resize($item['after_image'], 50, 50); ?>" target="_blank">
									<img src="<?php echo $this->model_tool_image->resize($item['after_image'], 50, 50); ?>" alt="" style="height: 50px;" />
								</a>
								<?php } ?>
							</td>
							<td class="text-left"><?php echo $item['status']; ?></td>
							<td class="text-right">
								<a href="<?php echo $item['edit']; ?>" class="btn btn-primary btn-xs">
									<i class="fa fa-pencil"></i> <?php echo $text_edit; ?>
								</a>
								<a href="<?php echo $item['delete']; ?>" class="btn btn-danger btn-xs" onclick="return confirm('<?php echo $text_delete; ?>');">
									<i class="fa fa-trash"></i> <?php echo $text_delete; ?>
								</a>
							</td>
						</tr>
						<?php } ?>
					</tbody>
				</table>
			</div>
			<?php } else { ?>
			<p><?php echo $text_no_results; ?></p>
			<?php } ?>
		</div>
	</div>
</div>
<?php echo $footer; ?>
